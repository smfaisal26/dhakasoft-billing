<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Server;
use App\Models\Service;
use App\Models\User;
use App\Services\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $server = Server::create(['name' => 'BD1', 'hostname' => 'whm.test', 'username' => 'root', 'api_token' => 'TOKEN123', 'nameserver1' => 'ns1.test', 'nameserver2' => 'ns2.test']);
        $this->product = Product::where('name', 'Business Hosting')->first();
        $this->product->update(['module' => 'cpanel', 'server_id' => $server->id, 'package_name' => 'root_business']);
        $this->client = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'phone' => '01711111111', 'password' => 'password123']);
    }

    private function orderAndPay(): Service
    {
        $this->actingAs($this->client)->post(route('client.order', $this->product), ['billing_cycle' => 'monthly', 'domain' => 'rahimshop.com']);
        app(Billing::class)->markInvoicePaid(Invoice::latest('id')->first());

        return Service::first()->fresh();
    }

    private function fakeWhm(int $result = 1, string $reason = 'OK'): void
    {
        Http::fake(['whm.test:2087/*' => Http::response(['metadata' => ['result' => $result, 'reason' => $reason], 'data' => []])]);
    }

    public function test_paying_first_invoice_creates_cpanel_account(): void
    {
        $this->fakeWhm();
        $service = $this->orderAndPay();

        $this->assertSame('active', $service->status);
        $this->assertSame('rahimsho', $service->username);
        $this->assertNotEmpty($service->cpanelPassword());
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), '/json-api/createacct')
            && $r['plan'] === 'root_business' && $r['domain'] === 'rahimshop.com'
            && $r->hasHeader('Authorization', 'whm root:TOKEN123'));

        $welcome = app('mailer')->getSymfonyTransport()->messages()
            ->map(fn ($sent) => $sent->getOriginalMessage())
            ->first(fn ($message): bool => str_contains((string) $message->getSubject(), 'hosting account is ready'));
        $this->assertNotNull($welcome);
        $text = $welcome->getTextBody();
        $this->assertStringContainsString($service->cpanelPassword(), $text);
        $this->assertStringContainsString(route('login'), $text);
        $this->assertStringContainsString('PAID', $text);
    }

    public function test_failed_creation_is_logged_and_does_not_break_payment(): void
    {
        $this->fakeWhm(0, 'Sorry, a group for that username already exists.');
        $service = $this->orderAndPay();

        $this->assertSame('paid', Invoice::first()->status);
        $this->assertNull($service->username);
        $this->assertStringContainsString('ERROR create: Failed: WHM createacct: Sorry', $service->provision_log);
    }

    public function test_overdue_suspends_and_payment_unsuspends_on_server(): void
    {
        Carbon::setTestNow('2026-01-10');
        $this->fakeWhm();
        $this->orderAndPay();

        app(Billing::class)->runDaily(Carbon::parse('2026-02-03'));
        app(Billing::class)->runDaily(Carbon::parse('2026-02-16'));
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), '/json-api/suspendacct') && $r['user'] === 'rahimsho');

        app(Billing::class)->markInvoicePaid(Invoice::latest('id')->first());
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), '/json-api/unsuspendacct'));
        $this->assertSame('active', Service::first()->status);
    }

    public function test_admin_module_actions_and_server_pages(): void
    {
        $this->fakeWhm();
        $service = $this->orderAndPay();
        $admin = User::where('role', 'admin')->first();

        $this->actingAs($admin)->post(route('admin.services.module', $service), ['action' => 'terminate'])->assertSessionHas('ok');
        $this->assertSame('cancelled', $service->fresh()->status);
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), '/json-api/removeacct'));

        foreach (['admin.servers', 'admin.servers.create'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.servers.edit', Server::first()))->assertOk()->assertDontSee('TOKEN123');
        $this->actingAs($admin)->get(route('admin.services.show', $service))->assertOk()->assertSee('rahimsho');
        $this->actingAs($admin)->get(route('admin.products.edit', $this->product))->assertOk();
    }

    public function test_client_sees_login_details_only_for_own_active_service(): void
    {
        $this->fakeWhm();
        $service = $this->orderAndPay();

        $this->actingAs($this->client)->get(route('client.services.show', $service))->assertOk()->assertSee('rahimsho')->assertSee('https://whm.test:2083');
        $other = User::create(['name' => 'X', 'email' => 'x@test.com', 'password' => 'password123']);
        $this->actingAs($other)->get(route('client.services.show', $service))->assertNotFound();
    }

    public function test_server_connection_test_reports_bad_token(): void
    {
        Http::fake(['whm.test:2087/*' => Http::response('Access denied', 403)]);
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->post(route('admin.servers.test', Server::first()))->assertSessionHas('err');
    }

    public function test_username_taken_on_server_retries_with_new_name(): void
    {
        Http::fake(['whm.test:2087/*' => Http::sequence()
            ->push(['metadata' => ['result' => 0, 'reason' => 'The username “rahimsho” already exists.'], 'data' => []])
            ->push(['metadata' => ['result' => 1, 'reason' => 'OK'], 'data' => []])]);

        $service = $this->orderAndPay();

        $this->assertSame('active', $service->status);
        $this->assertNotSame('rahimsho', $service->username);
        $this->assertStringStartsWith('rahimsho', $service->username);
    }

    public function test_hosting_order_normalizes_domain_and_blocks_duplicates(): void
    {
        $this->fakeWhm();
        $this->actingAs($this->client)->post(route('client.order', $this->product), ['billing_cycle' => 'monthly', 'domain' => 'https://www.RahimShop.com'])->assertRedirect();
        $this->assertSame('rahimshop.com', Service::first()->domain);

        $this->actingAs($this->client)->post(route('client.order', $this->product), ['billing_cycle' => 'monthly', 'domain' => 'rahimshop.com'])->assertSessionHasErrors('domain');
        $this->assertSame(1, Service::count());
    }
}
