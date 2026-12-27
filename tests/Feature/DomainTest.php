<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\TldPrice;
use App\Models\User;
use App\Services\Billing;
use App\Services\Registrars\DomainManager;
use App\Services\Registrars\NameSiloRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DomainTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed();
        $this->client = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'phone' => '01711111111', 'password' => 'password123']);
    }

    private function enableLogicBoxes(): void
    {
        config(['registrar.driver' => 'logicboxes', 'registrar.logicboxes' => ['test_mode' => true, 'reseller_id' => '123', 'api_key' => 'KEY']]);
    }

    private function orderAndPay(string $name = 'rahimshop.com', int $years = 1): Domain
    {
        $this->actingAs($this->client)->post(route('client.domains.order'), ['domain' => $name, 'years' => $years])->assertRedirect();
        app(Billing::class)->markInvoicePaid(Invoice::latest('id')->first());

        return Domain::where('domain', $name)->first();
    }

    public function test_tld_matching_prefers_longest_suffix(): void
    {
        $this->assertSame('com.bd', TldPrice::forDomain('shop.com.bd')->tld);
        $this->assertSame('com', TldPrice::forDomain('shop.com')->tld);
        $this->assertNull(TldPrice::forDomain('shop.unknown'));
    }

    public function test_search_shows_availability_from_registrar(): void
    {
        $this->enableLogicBoxes();
        Http::fake(['test.httpapi.com/api/domains/available.json*' => Http::response([
            'rahimshop.com' => ['status' => 'regthroughothers'],
            'rahimshop.net' => ['status' => 'available'],
        ])]);
        $this->get(route('domains.search', ['q' => 'rahimshop.com']))->assertOk()
            ->assertSee('Already registered')->assertSee('✓ Available');
    }

    public function test_paid_order_registers_domain_through_logicboxes(): void
    {
        $this->enableLogicBoxes();
        Http::fake([
            'test.httpapi.com/api/customers/details.json*' => Http::response(['status' => 'ERROR', 'message' => 'not found'], 500),
            'test.httpapi.com/api/customers/signup.json' => Http::response('555'),
            'test.httpapi.com/api/contacts/add.json' => Http::response('777'),
            'test.httpapi.com/api/domains/register.json' => Http::response(['entityid' => '9001', 'status' => 'Success']),
            'test.httpapi.com/api/domains/details.json*' => Http::response(['endtime' => (string) now()->addYears(2)->timestamp, 'ns1' => 'ns1.dhakasoftbd.com']),
        ]);
        $domain = $this->orderAndPay('rahimshop.com', 2);

        $this->assertEquals(3100, (float) Invoice::first()->total);
        $this->assertSame('active', $domain->status);
        $this->assertSame('9001', $domain->registrar_order_id);
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'domains/register.json')
            && str_contains($r->body(), 'domain-name=rahimshop.com') && str_contains($r->body(), 'years=2')
            && str_contains($r->body(), 'reg-contact-id=777') && str_contains($r->body(), 'invoice-option=NoInvoice'));
    }

    public function test_registrar_error_marks_failed_without_breaking_payment(): void
    {
        $this->enableLogicBoxes();
        Http::fake([
            'test.httpapi.com/api/customers/details.json*' => Http::response(['customerid' => '555']),
            'test.httpapi.com/api/contacts/add.json' => Http::response('777'),
            'test.httpapi.com/api/domains/register.json' => Http::response(['status' => 'ERROR', 'message' => 'Insufficient funds'], 500),
        ]);
        $domain = $this->orderAndPay();

        $this->assertSame('paid', Invoice::first()->status);
        $this->assertSame('failed', $domain->status);
        $this->assertStringContainsString('Insufficient funds', $domain->registrar_log);
    }

    public function test_without_registrar_admin_registers_manually(): void
    {
        $domain = $this->orderAndPay('rahimshop.com.bd');

        $this->assertSame('pending', $domain->status);
        $this->assertFalse($domain->auto_register);
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get(route('admin.domains.show', $domain))->assertOk();
        $this->actingAs($admin)->post(route('admin.domains.update', $domain), ['status' => 'active', 'expiry_date' => '2027-12-15'])->assertRedirect();
        $this->assertSame('active', $domain->fresh()->status);
    }

    public function test_renewal_invoice_created_before_expiry_and_payment_extends(): void
    {
        Carbon::setTestNow('2026-12-15');
        $domain = Domain::create(['user_id' => $this->client->id, 'domain' => 'old.com', 'status' => 'active', 'recurring_amount' => 1650, 'expiry_date' => '2027-01-10']);

        $this->assertSame(1, app(Billing::class)->runDaily(Carbon::parse('2026-12-15'))['invoices']);
        $this->assertSame(0, app(Billing::class)->runDaily(Carbon::parse('2026-12-16'))['invoices']);
        $invoice = Invoice::latest('id')->first();
        $this->assertEquals(1650, (float) $invoice->total);

        app(Billing::class)->markInvoicePaid($invoice);
        $this->assertSame('2028-01-10', $domain->fresh()->expiry_date->toDateString());

        app(Billing::class)->runDaily(Carbon::parse('2028-01-11'));
        $this->assertSame('expired', $domain->fresh()->status);
    }

    public function test_renewal_uses_the_price_set_for_the_domain_and_else_the_list_price(): void
    {
        Carbon::setTestNow('2026-12-15');
        $admin = User::where('role', 'admin')->first();
        $domain = Domain::create(['user_id' => $this->client->id, 'domain' => 'old.com', 'status' => 'active', 'recurring_amount' => 1500, 'expiry_date' => '2027-01-10']);
        $form = ['status' => 'active', 'expiry_date' => '2027-01-10', 'auto_renew' => 1];

        $this->actingAs($this->client)->get(route('client.domains.show', $domain))->assertSee('1,650.00');
        $this->actingAs($admin)->post(route('admin.domains.update', $domain), $form + ['custom_renew_price' => ''])->assertSessionHasNoErrors();
        $this->assertSame(1650.0, $domain->fresh()->renewPrice());

        $this->post(route('admin.domains.update', $domain), $form + ['custom_renew_price' => 1900])->assertSessionHasNoErrors();
        $this->actingAs($this->client)->get(route('client.domains.show', $domain))->assertSee('1,900.00');
        app(Billing::class)->runDaily(Carbon::today());
        $this->assertEquals(1900, (float) Invoice::sole()->total);
    }

    public function test_client_pages_and_ownership(): void
    {
        $domain = $this->orderAndPay('rahimshop.com.bd');
        $domain->update(['status' => 'active']);
        $this->actingAs($this->client)->get(route('client.domains'))->assertOk()->assertSee('rahimshop.com.bd');
        $this->actingAs($this->client)->get(route('client.domains.show', $domain))->assertOk();
        $this->actingAs($this->client)->post(route('client.domains.nameservers', $domain), ['ns' => ['ns1.cloudflare.com', 'ns2.cloudflare.com', '', '']])->assertRedirect();
        $this->assertSame(['ns1.cloudflare.com', 'ns2.cloudflare.com'], $domain->fresh()->nameservers);

        $other = User::create(['name' => 'X', 'email' => 'x@test.com', 'password' => 'password123']);
        $this->actingAs($other)->get(route('client.domains.show', $domain))->assertNotFound();
        $this->actingAs($this->client)->post(route('client.domains.order'), ['domain' => 'rahimshop.com.bd', 'years' => 1])->assertSessionHas('err');

        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get(route('admin.domains'))->assertOk();
        $this->actingAs($admin)->get(route('admin.tlds'))->assertOk()->assertSee('com.bd');
        $this->actingAs($admin)->post(route('admin.tlds.store'), ['tld' => '.shop', 'register_price' => 500, 'renew_price' => 2500, 'active' => 1])->assertRedirect();
        $this->assertNotNull(TldPrice::where('tld', 'shop')->first());
    }

    public function test_sav_paid_order_waits_for_manual_purchase_and_admin_activation_links_it(): void
    {
        config(['registrar.driver' => 'sav', 'registrar.sav.api_key' => 'SAVKEY']);
        Http::fake([
            'rdap.org/*' => Http::response([], 404),
            'api.sav.com/*' => Http::response(['status' => 'success']),
        ]);
        $this->get(route('domains.search', ['q' => 'rahimshop']))->assertOk();
        $domain = $this->orderAndPay('rahimshop.com');

        $this->assertSame('pending', $domain->status);
        $this->assertStringContainsString('by hand', $domain->registrar_log);

        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get(route('admin.domains.show', $domain))->assertOk()->assertDontSee('রেজিস্টার</button>', false);
        $this->actingAs($admin)->post(route('admin.domains.update', $domain), ['status' => 'active', 'expiry_date' => now()->addYear()->toDateString()])->assertRedirect();

        $domain->refresh();
        $this->assertSame('sav', $domain->registrar);
        $this->assertTrue($domain->registrar_auto_renew);
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'update_domain_auto_renewal') && str_contains($r->url(), 'enabled=1') && $r->hasHeader('APIKEY', 'SAVKEY'));

        $this->actingAs($this->client)->post(route('client.domains.nameservers', $domain), ['ns' => ['ns1.cloudflare.com', 'ns2.cloudflare.com']])->assertRedirect();
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'update_domain_nameservers') && str_contains($r->url(), 'ns_2=ns2.cloudflare.com'));
    }

    public function test_sav_auto_renew_turns_off_when_unpaid_and_back_on_after_payment(): void
    {
        config(['registrar.driver' => 'sav', 'registrar.sav.api_key' => 'SAVKEY']);
        Http::fake(['api.sav.com/*' => Http::response(['status' => 'success'])]);
        Carbon::setTestNow('2027-01-05');
        $domain = Domain::create(['user_id' => $this->client->id, 'domain' => 'old.com', 'status' => 'active', 'recurring_amount' => 1650, 'expiry_date' => '2027-01-10', 'registrar' => 'sav']);
        $domain->forceFill(['registrar_auto_renew' => true])->save();

        app(Billing::class)->runDaily(Carbon::parse('2027-01-05'));
        $this->assertFalse($domain->fresh()->registrar_auto_renew);
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'enabled=0'));

        app(Billing::class)->markInvoicePaid(Invoice::latest('id')->first());
        $domain->refresh();
        $this->assertSame('2028-01-10', $domain->expiry_date->toDateString());
        $this->assertTrue($domain->registrar_auto_renew);
    }

    public function test_sav_unauthorized_is_logged_not_thrown(): void
    {
        config(['registrar.driver' => 'sav', 'registrar.sav.api_key' => 'SAVKEY']);
        Http::fake(['api.sav.com/*' => Http::response(['error_message' => 'bad key'], 401)]);
        $domain = Domain::create(['user_id' => $this->client->id, 'domain' => 'old.com', 'status' => 'active', 'recurring_amount' => 1650, 'expiry_date' => now()->addYear(), 'registrar' => 'sav']);

        app(DomainManager::class)->applyAutoRenew($domain);

        $this->assertNull($domain->fresh()->registrar_auto_renew);
        $this->assertStringContainsString('whitelisted', $domain->fresh()->registrar_log);
    }

    public function test_namesilo_checks_registers_and_renews(): void
    {
        config(['registrar.driver' => 'namesilo', 'registrar.namesilo.api_key' => 'NSKEY']);
        Http::fake([
            'www.namesilo.com/api/checkRegisterAvailability*' => Http::response(['reply' => ['code' => 300, 'detail' => 'success', 'available' => [['domain' => 'rahimshop.com', 'price' => 13.95]], 'unavailable' => ['rahimshop.net']]]),
            'www.namesilo.com/api/getDomainInfo*' => Http::response(['reply' => ['code' => 300, 'expires' => now()->addYear()->toDateString(), 'status' => 'Active', 'nameservers' => [['position' => 1, 'nameserver' => 'ns1.dhakasoftbd.com']]]]),
            'www.namesilo.com/api/*' => Http::response(['reply' => ['code' => 300, 'detail' => 'success']]),
        ]);
        $this->get(route('domains.search', ['q' => 'rahimshop']))->assertOk();
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'checkRegisterAvailability') && str_contains($r->url(), 'key=NSKEY'));

        $domain = $this->orderAndPay('rahimshop.com');
        $this->assertSame('active', $domain->status);
        $this->assertSame('namesilo', $domain->registrar);
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'registerDomain') && str_contains($r->url(), 'domain=rahimshop.com') && str_contains($r->url(), 'private=1'));

        $this->assertTrue(app(DomainManager::class)->renew($domain->fresh(), 1));
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'renewDomain') && str_contains($r->url(), 'years=1'));
    }

    public function test_namesilo_error_code_marks_registration_failed(): void
    {
        config(['registrar.driver' => 'namesilo', 'registrar.namesilo.api_key' => 'NSKEY']);
        Http::fake(['www.namesilo.com/api/*' => Http::response(['reply' => ['code' => 261, 'detail' => 'Domain unavailable for registration.']])]);
        $domain = $this->orderAndPay('rahimshop.com');

        $this->assertSame('failed', $domain->status);
        $this->assertStringContainsString('NameSilo 261', $domain->registrar_log);
    }

    public function test_namesilo_availability_handles_single_item_shapes(): void
    {
        config(['registrar.driver' => 'namesilo', 'registrar.namesilo.api_key' => 'NSKEY']);
        Http::fake(['www.namesilo.com/api/*' => Http::response(['reply' => [
            'code' => 300,
            'available' => ['domain' => ['domain' => 'free-one.com', 'price' => 12]],
            'unavailable' => ['domain' => 'google.com'],
        ]])]);

        $result = (new NameSiloRegistrar)->check(['free-one.com', 'google.com', 'other.net']);

        $this->assertSame(['free-one.com' => true, 'google.com' => false, 'other.net' => null], $result);
    }

    public function test_paying_twice_renews_only_once(): void
    {
        Carbon::setTestNow('2026-12-15');
        $domain = Domain::create(['user_id' => $this->client->id, 'domain' => 'old.com', 'status' => 'active', 'recurring_amount' => 1650, 'expiry_date' => '2027-01-10']);
        app(Billing::class)->runDaily(Carbon::parse('2026-12-15'));
        $invoice = Invoice::latest('id')->first();

        app(Billing::class)->markInvoicePaid($invoice);
        app(Billing::class)->markInvoicePaid($invoice->fresh());

        $this->assertSame('2028-01-10', $domain->fresh()->expiry_date->toDateString());
    }

    public function test_taken_domain_cannot_be_ordered(): void
    {
        config(['registrar.driver' => 'namesilo', 'registrar.namesilo.api_key' => 'NSKEY']);
        Http::fake(['www.namesilo.com/api/*' => Http::response(['reply' => ['code' => 300, 'unavailable' => ['domain' => 'google.com']]])]);

        $this->actingAs($this->client)->post(route('client.domains.order'), ['domain' => 'google.com', 'years' => 1])->assertSessionHas('err');

        $this->assertSame(0, Domain::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_cancelling_unpaid_order_frees_the_domain(): void
    {
        $this->actingAs($this->client)->post(route('client.domains.order'), ['domain' => 'rahimshop.com.bd', 'years' => 1]);
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->post(route('admin.invoices.cancel', Invoice::first()))->assertRedirect();

        $this->assertSame('cancelled', Domain::first()->status);
        $this->actingAs($this->client)->post(route('client.domains.order'), ['domain' => 'rahimshop.com.bd', 'years' => 1])->assertSessionMissing('err');
        $this->assertSame(2, Domain::count());
    }

    public function test_manual_extensions_are_not_checked_at_the_registrar(): void
    {
        config(['registrar.driver' => 'namesilo', 'registrar.namesilo.api_key' => 'NSKEY']);
        Http::fake(['www.namesilo.com/api/*' => Http::response(['reply' => ['code' => 300, 'unavailable' => ['domain' => 'rahimshop.com'], 'invalid' => ['domain' => 'rahimshop.com.bd']]])]);

        $this->actingAs($this->client)->post(route('client.domains.order'), ['domain' => 'rahimshop.com.bd', 'years' => 1])->assertSessionMissing('err');
        $this->assertSame(1, Domain::count());
        Http::assertNothingSent();
    }
}
