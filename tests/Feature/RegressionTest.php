<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ClientLoginController;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Server;
use App\Models\Service;
use App\Models\Setting;
use App\Models\SmsCampaign;
use App\Models\SmsContact;
use App\Models\SmsGateway;
use App\Models\SmsGroup;
use App\Models\TldPrice;
use App\Models\User;
use App\Services\Sms\SmsWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed();
        $this->admin = User::where('role', 'admin')->first();
        $this->client = User::factory()->create(['name' => 'Rahim', 'phone' => '01711111111']);
    }

    private function invoice(float $total = 100): Invoice
    {
        return Invoice::create(['user_id' => $this->client->id, 'number' => 'T-'.uniqid(), 'status' => 'unpaid', 'issue_date' => today(), 'due_date' => today(), 'subtotal' => $total, 'total' => $total]);
    }

    public function test_income_chart_shows_six_different_months_at_the_end_of_a_long_month(): void
    {
        $this->travelTo('2026-12-31 12:00:00');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Jul 26', 'Aug 26', 'Sep 26', 'Oct 26', 'Nov 26', 'Dec 26']);
    }

    public function test_income_chart_counts_the_oldest_month_in_full(): void
    {
        $this->travelTo('2026-07-31 12:00:00');
        $payment = Payment::create(['invoice_id' => $this->invoice()->id, 'user_id' => $this->client->id, 'gateway' => 'manual', 'amount' => 4321, 'status' => 'completed']);
        Payment::whereKey($payment->id)->update(['updated_at' => '2026-02-10 10:00:00']);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->assertSee('4,321.00');
    }

    public function test_a_cleared_setting_stays_empty(): void
    {
        Setting::put(['company_email' => null]);

        $this->assertSame('', Setting::get('company_email'));
        $this->assertSame('INV-', Setting::get('invoice_prefix'));
    }

    public function test_manual_invoice_total_cannot_be_negative_and_a_zero_total_is_settled(): void
    {
        $data = fn (int $discount): array => ['user_id' => $this->client->id, 'due_date' => today()->toDateString(), 'items' => [
            ['description' => 'Work', 'rate' => 100], ['description' => 'Discount', 'rate' => $discount],
        ]];

        $this->actingAs($this->admin)->post(route('admin.invoices.store'), $data(-150))->assertSessionHasErrors('items');
        $this->assertSame(0, Invoice::count());

        $this->post(route('admin.invoices.store'), $data(-100))->assertSessionHasNoErrors();
        $this->assertSame('paid', Invoice::sole()->status);
    }

    public function test_a_deactivated_client_is_signed_out(): void
    {
        $this->client->update(['status' => 'inactive']);

        $this->actingAs($this->client)->get(route('client.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_an_admin_can_still_open_a_deactivated_clients_panel(): void
    {
        $this->client->update(['status' => 'inactive']);

        $this->actingAs($this->client)->withSession([ClientLoginController::SESSION_KEY => $this->admin->id])
            ->get(route('client.dashboard'))->assertOk();
    }

    public function test_a_terminated_hosting_account_can_be_created_again(): void
    {
        Http::fake(['whm.test:2087/*' => Http::response(['metadata' => ['result' => 1, 'reason' => 'OK'], 'data' => []])]);
        $server = Server::create(['name' => 'BD1', 'hostname' => 'whm.test', 'username' => 'root', 'api_token' => 'TOKEN']);
        $product = Product::where('name', 'Business Hosting')->first();
        $product->update(['module' => 'cpanel', 'server_id' => $server->id]);
        $service = Service::create(['user_id' => $this->client->id, 'product_id' => $product->id, 'domain' => 'rahim.com', 'billing_cycle' => 'monthly', 'price' => 299, 'status' => 'pending']);

        foreach (['create', 'terminate', 'create'] as $action) {
            $this->actingAs($this->admin)->post(route('admin.services.module', $service), ['action' => $action])->assertSessionHas('ok');
        }

        $this->assertCount(2, Http::recorded(fn ($request) => str_contains($request->url(), 'createacct')));
        $this->assertSame('active', $service->fresh()->status);
    }

    #[DataProvider('unsellableDomains')]
    public function test_only_a_name_directly_under_an_extension_can_be_ordered(string $name): void
    {
        $this->actingAs($this->client)->post(route('client.domains.order'), ['domain' => $name, 'years' => 1])->assertStatus(422);
        $this->assertSame(0, Domain::count());
    }

    /** @return array<string, array{0: string}> */
    public static function unsellableDomains(): array
    {
        return ['www' => ['www.rahim.com'], 'subdomain' => ['shop.rahim.com.bd']];
    }

    public function test_a_paid_domain_whose_registration_failed_cannot_be_ordered_again(): void
    {
        Domain::create(['user_id' => $this->client->id, 'domain' => 'rahim.com', 'status' => 'failed', 'recurring_amount' => 1650]);

        $this->actingAs(User::factory()->create())->post(route('client.domains.order'), ['domain' => 'rahim.com', 'years' => 1])->assertSessionHas('err');
        $this->assertSame(1, Domain::count());
    }

    public function test_domain_search_survives_a_malformed_query(): void
    {
        $this->get('/domains?q[]=rahim')->assertOk();
    }

    public function test_renaming_an_extension_to_an_existing_one_is_refused(): void
    {
        $net = TldPrice::where('tld', 'net')->first();

        $this->actingAs($this->admin)->post(route('admin.tlds.update', $net), ['tld' => '.COM', 'register_price' => 1, 'renew_price' => 1])->assertSessionHasErrors('tld');
        $this->assertSame('net', $net->fresh()->tld);
    }

    public function test_hosting_order_accepts_a_pasted_address(): void
    {
        $product = Product::where('name', 'Business Hosting')->first();

        $this->actingAs($this->client)->post(route('client.order.store', $product), ['billing_cycle' => 'monthly', 'domain' => 'https://www.rahim.com/shop?a=1'])->assertSessionHasNoErrors();
        $this->assertSame('rahim.com', Service::sole()->domain);
    }

    public function test_bkash_timeout_on_execute_is_settled_by_the_status_query(): void
    {
        config(['payments.bkash.app_key' => 'KEY']);
        $invoice = $this->invoice();
        Payment::create(['invoice_id' => $invoice->id, 'user_id' => $this->client->id, 'gateway' => 'bkash', 'reference' => 'PAY1', 'amount' => 100, 'status' => 'pending']);
        Http::fake([
            '*/token/grant' => Http::response(['id_token' => 'TOKEN']),
            '*/execute' => Http::failedConnection(),
            '*/payment/status' => Http::response(['transactionStatus' => 'Completed', 'amount' => '100.00', 'trxID' => 'TRX1']),
        ]);

        $this->get(route('pay.bkash.callback', ['paymentID' => 'PAY1', 'status' => 'success']))->assertSessionHas('ok');
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_an_unreachable_payment_gateway_leaves_the_payment_pending(): void
    {
        config(['payments.bkash.app_key' => 'KEY']);
        $invoice = $this->invoice();
        foreach (['bkash' => 'PAY1', 'sslcommerz' => 'SSL1'] as $gateway => $reference) {
            Payment::create(['invoice_id' => $invoice->id, 'user_id' => $this->client->id, 'gateway' => $gateway, 'reference' => $reference, 'amount' => 100, 'status' => 'pending']);
        }
        Http::fake(['*' => Http::failedConnection()]);

        $this->get(route('pay.bkash.callback', ['paymentID' => 'PAY1', 'status' => 'success']))->assertRedirect(route('client.invoices.show', $invoice))->assertSessionHas('err');
        $this->post(route('pay.ssl.return'), ['tran_id' => 'SSL1', 'val_id' => 'V1'])->assertRedirect(route('client.invoices.show', $invoice))->assertSessionHas('err');
        $this->assertSame(2, Payment::where('status', 'pending')->count());
    }

    public function test_api_schedule_with_a_time_zone_is_kept_in_dhaka_time(): void
    {
        $this->travelTo('2026-12-26 12:00:00');
        Setting::put(['sms_enabled' => '1', 'sms_rate_client' => '1']);
        SmsGateway::create(['name' => 'Test', 'driver' => 'test', 'is_default' => true, 'active' => true]);
        app(SmsWallet::class)->change($this->client, 100000, 'adjust', 'test');
        $this->client->forceFill(['sms_api_key_hash' => hash('sha256', 'ds_key')])->save();

        foreach (['2026-12-27T04:00:00Z', '2026-12-27 10:00'] as $schedule) {
            $this->withToken('ds_key')->postJson(route('api.sms.send'), ['to' => '01712345678', 'message' => 'Hi', 'schedule' => $schedule])->assertOk();
        }

        $this->assertSame(['2026-12-27 10:00:00', '2026-12-27 10:00:00'], SmsCampaign::all()->map(fn ($c) => $c->scheduled_at->format('Y-m-d H:i:s'))->all());
    }

    #[DataProvider('contactFiles')]
    public function test_contact_files_in_any_excel_encoding_are_read(string $contents, string $name): void
    {
        Setting::put(['sms_enabled' => '1']);
        $group = SmsGroup::create(['user_id' => $this->client->id, 'name' => 'Customers']);

        $this->actingAs($this->client)->post(route('client.sms.groups.import', $group), ['file' => UploadedFile::fake()->createWithContent('c.csv', $contents)])->assertSessionHas('ok');

        $contact = SmsContact::sole();
        $this->assertSame([$name, '8801712345678'], [$contact->name, $contact->phone]);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function contactFiles(): array
    {
        return [
            'UTF-8 with a byte order mark' => ["\xEF\xBB\xBFRahim,01712345678\r\n", 'Rahim'],
            'ANSI' => ["Jos\xE9,01712345678\r\n", 'José'],
            'Unicode text' => ["\xFF\xFE".mb_convert_encoding("রহিম\t01712345678\r\n", 'UTF-16LE', 'UTF-8'), 'রহিম'],
        ];
    }

    public function test_request_limits_count_each_visitor_behind_cloudflare_and_ignore_a_faked_address(): void
    {
        $limitLeft = fn (string $server, string $visitor): string => $this->withServerVariables(['REMOTE_ADDR' => $server])
            ->withHeaders(['X-Forwarded-For' => $visitor])->get('/domains')->assertOk()->headers->get('X-RateLimit-Remaining');

        $this->assertSame('29', $limitLeft('172.64.0.1', '203.0.113.1'));
        $this->assertSame('29', $limitLeft('172.64.0.1', '203.0.113.2'));
        $this->assertSame('29', $limitLeft('198.51.100.7', '203.0.113.3'));
        $this->assertSame('28', $limitLeft('198.51.100.7', '203.0.113.4'));
    }
}
