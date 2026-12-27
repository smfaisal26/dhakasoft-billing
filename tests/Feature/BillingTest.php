<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Server;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $client;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('role', 'admin')->first();
        $this->client = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'phone' => '01711111111', 'password' => 'password123']);
        $this->product = Product::where('name', 'Business Hosting')->first();
        Setting::put(['bkash_manual_number' => '01711000000', 'nagad_manual_number' => '01811000000', 'company_email' => 'owner@test.com']);
    }

    private function order(string $cycle = 'monthly'): Invoice
    {
        $this->actingAs($this->client)->post(route('client.order', $this->product), ['billing_cycle' => $cycle, 'domain' => 'rahim.com'])
            ->assertRedirect();

        return Invoice::latest('id')->first();
    }

    public function test_register_and_order_creates_pending_service_and_invoice(): void
    {
        $this->post('/register', ['name' => 'Karim', 'email' => 'k@test.com', 'phone' => '01800000000', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect(route('client.dashboard'));
        $invoice = $this->order('yearly');
        $this->assertEquals(2999, (float) $invoice->total);
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('pending', Service::first()->status);
    }

    public function test_manual_payment_approval_activates_service_and_moves_due_date(): void
    {
        Carbon::setTestNow('2026-01-10');
        $invoice = $this->order();
        $this->actingAs($this->client)->post(route('client.pay.manual', $invoice), ['method' => 'bkash', 'sender' => '01999999999', 'trx_id' => 'ABC123XY', 'amount' => 299])->assertRedirect();
        $payment = Payment::first();
        $this->actingAs($this->admin)->post(route('admin.payments.approve', $payment))->assertRedirect();

        $this->assertSame('paid', $invoice->fresh()->status);
        $service = Service::first();
        $this->assertSame('active', $service->status);
        $this->assertSame('2026-02-10', $service->next_due_date->toDateString());
    }

    public function test_manual_payment_validation_duplicates_and_notifications(): void
    {
        Mail::fake();
        $invoice = $this->order();
        $submit = fn (array $data) => $this->actingAs($this->client)->post(route('client.pay.manual', $invoice), $data + ['method' => 'nagad', 'sender' => '01999999999', 'amount' => 299]);

        $submit(['trx_id' => 'NG12345678'])->assertSessionHasNoErrors();
        $submit(['trx_id' => 'ng12345678'])->assertSessionHasErrors('trx_id');
        $submit(['trx_id' => 'OK12345678', 'sender' => '12345'])->assertSessionHasErrors('sender');
        $submit(['trx_id' => 'OK12345678', 'method' => 'rocket'])->assertSessionHasErrors('method');
        $this->assertSame(1, Payment::count());
        $this->assertSame('Nagad from 01999999999', Payment::first()->note);

        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->post(route('admin.payments.reject', Payment::first()))->assertRedirect();
        $this->assertSame('rejected', Payment::first()->status);
        $submit(['trx_id' => 'NG12345678'])->assertSessionHasNoErrors();

        $this->actingAs($this->client)->get(route('client.invoices.show', $invoice))->assertSee('01711000000')->assertSee('01811000000')->assertDontSee('Rocket');
    }

    public function test_daily_run_creates_renewal_invoice_once_and_suspends_overdue(): void
    {
        Carbon::setTestNow('2026-01-10');
        $invoice = $this->order();
        app(Billing::class)->markInvoicePaid($invoice);

        // 7 days before due (2026-02-10) a renewal invoice appears, only once
        $s = app(Billing::class)->runDaily(Carbon::parse('2026-02-03'));
        $this->assertSame(1, $s['invoices']);
        $s = app(Billing::class)->runDaily(Carbon::parse('2026-02-04'));
        $this->assertSame(0, $s['invoices']);
        $renewal = Invoice::latest('id')->first();
        $this->assertSame('2026-02-10', $renewal->due_date->toDateString());

        // 5+ days overdue -> suspended
        $s = app(Billing::class)->runDaily(Carbon::parse('2026-02-16'));
        $this->assertSame(1, $s['suspended']);
        $this->assertSame('suspended', Service::first()->status);

        // paying reactivates and extends to next period
        app(Billing::class)->markInvoicePaid($renewal);
        $this->assertSame('active', Service::first()->status);
        $this->assertSame('2026-03-10', Service::first()->next_due_date->toDateString());
    }

    public function test_bkash_flow(): void
    {
        config(['payments.bkash' => ['sandbox' => true, 'app_key' => 'k', 'app_secret' => 's', 'username' => 'u', 'password' => 'p']]);
        Http::fake([
            '*/token/grant' => Http::response(['id_token' => 'tok']),
            '*/create' => Http::response(['paymentID' => 'PAY1', 'bkashURL' => 'https://bkash.test/pay']),
            '*/execute' => Http::response(['transactionStatus' => 'Completed', 'trxID' => 'TRX9', 'amount' => '299.00']),
        ]);
        $invoice = $this->order();
        $this->actingAs($this->client)->post(route('client.pay.bkash', $invoice))->assertRedirect('https://bkash.test/pay');
        $this->get(route('pay.bkash.callback', ['paymentID' => 'PAY1', 'status' => 'success']))->assertRedirect(route('client.invoices.show', $invoice));
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('TRX9', Payment::first()->trx_id);
    }

    public function test_sslcommerz_ipn_validates_with_gateway(): void
    {
        config(['payments.sslcommerz' => ['sandbox' => true, 'store_id' => 'st', 'store_password' => 'pw']]);
        $invoice = $this->order();
        Http::fake(['*/gwprocess/v4/api.php' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://ssl.test/gw'])]);
        $this->actingAs($this->client)->post(route('client.pay.ssl', $invoice))->assertRedirect('https://ssl.test/gw');
        $tran = Payment::first()->reference;

        // forged IPN with a val_id the gateway says is invalid -> not paid
        Http::fake(['*/validator/*' => Http::response(['status' => 'INVALID_TRANSACTION'])]);
        $this->post(route('pay.ssl.ipn'), ['tran_id' => $tran, 'val_id' => 'fake'])->assertOk();
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_sslcommerz_valid_payment_marks_paid(): void
    {
        config(['payments.sslcommerz' => ['sandbox' => true, 'store_id' => 'st', 'store_password' => 'pw']]);
        $invoice = $this->order();
        $p = Payment::create(['invoice_id' => $invoice->id, 'user_id' => $this->client->id, 'gateway' => 'sslcommerz', 'reference' => 'T1', 'amount' => 299]);
        Http::fake(['*/validator/*' => Http::response(['status' => 'VALID', 'tran_id' => 'T1', 'amount' => '299.00', 'bank_tran_id' => 'B1'])]);
        $this->post(route('pay.ssl.return'), ['tran_id' => 'T1', 'val_id' => 'v1'])->assertRedirect(route('client.invoices.show', $invoice));
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_clients_cannot_see_others_data_or_admin(): void
    {
        $invoice = $this->order();
        $other = User::create(['name' => 'X', 'email' => 'x@test.com', 'password' => 'password123']);
        $this->actingAs($other)->get(route('client.invoices.show', $invoice))->assertNotFound();
        $this->actingAs($other)->post(route('client.pay.manual', $invoice), ['method' => 'bkash', 'sender' => '01999999999', 'trx_id' => 'XXXXXXX', 'amount' => 1])->assertNotFound();
        $this->actingAs($this->client)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_ticket_flow(): void
    {
        $this->actingAs($this->client)->post(route('client.tickets.store'), ['subject' => 'Site down', 'department' => 'support', 'priority' => 'high', 'message' => 'Help'])->assertRedirect();
        $ticket = Ticket::first();
        $this->actingAs($this->admin)->post(route('admin.tickets.reply', $ticket), ['message' => 'Fixed'])->assertRedirect();
        $this->assertSame('answered', $ticket->fresh()->status);
        $this->assertCount(2, $ticket->replies);
    }

    public function test_visitors_and_admins_get_the_front_page_and_clients_the_order_page(): void
    {
        Setting::put(['company_phone' => '01700000000']);
        $this->get(route('home'))->assertOk()->assertSeeInOrder(['01700000000', 'Our Services', 'SEO'])
            ->assertSee(route('packages', 'hosting'))->assertSee(route('services.show', 'seo'))->assertDontSee(route('admin.dashboard'));
        $this->actingAs($this->client)->get(route('home'))->assertOk()->assertDontSee('Our Services')->assertSee('Business Hosting');
        $this->actingAs($this->admin)->get(route('home'))->assertOk()->assertSee('Our Services')->assertSee(route('admin.dashboard'));
    }

    public function test_the_public_website_is_in_english(): void
    {
        $urls = [route('home'), '/hosting', '/bulk-sms', '/domains', '/domains?q=-', route('login'), route('register'), ...array_map(fn (string $service): string => route('services.show', $service), HomeController::servicePages())];
        foreach ($urls as $url) {
            $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09E5}]/u', $this->get($url)->assertOk()->getContent(), $url);
        }
        $this->actingAs($this->client)->get('/hosting')->assertOk()->assertSee('Hosting প্যাকেজ')->assertSee('অর্ডার করুন');
    }

    public function test_website_domain_shows_the_website_and_sends_the_rest_to_billing(): void
    {
        config(['app.url' => 'https://billing.example.com', 'app.website_url' => 'https://example.com']);
        $billing = 'https://billing.example.com';

        $this->get('https://example.com')->assertOk()->assertSee('Our Services');
        foreach (['/hosting', '/domains', '/services/seo', '/sitemap.xml'] as $page) {
            $this->get("https://example.com{$page}")->assertOk();
            $this->get("https://www.example.com{$page}")->assertStatus(301)->assertRedirect("https://example.com{$page}");
        }
        foreach (['https://example.com', 'https://www.example.com'] as $website) {
            $this->get("{$website}/login")->assertRedirect("{$billing}/login");
            $this->get("{$website}/domains?q=shop.com")->assertRedirect("{$billing}/domains?q=shop.com");
            $this->get("{$website}/client/order/1")->assertRedirect("{$billing}/client/order/1");
        }

        $this->get($billing)->assertRedirect('https://example.com');
        $this->get("{$billing}/login")->assertOk();
        $this->actingAs($this->client)->get($billing)->assertOk()->assertSee('Business Hosting')->assertDontSee('Our Services');
        $this->actingAs($this->admin)->get($billing)->assertRedirect('https://example.com');
    }

    public function test_every_service_without_packages_has_a_page(): void
    {
        Product::create(['name' => 'Shop Site', 'type' => 'website', 'price_yearly' => 9000, 'active' => true]);
        foreach (HomeController::servicePages() as $service) {
            $page = $this->get(route('services.show', $service))->assertOk()->assertSee(HomeController::SERVICES[$service]['title']);
            $service === 'website-development' ? $page->assertSee('Shop Site') : $page->assertDontSee('Shop Site');
        }
        foreach (array_keys(HomeController::SERVICES) as $service) {
            $this->assertFileExists(public_path("images/services/{$service}.jpg"));
        }
        $this->get('/services/hosting')->assertNotFound();
    }

    public function test_all_pages_render(): void
    {
        $invoice = $this->order();
        $service = Service::first();
        $this->actingAs($this->client)->post(route('client.tickets.store'), ['subject' => 'Hi', 'department' => 'billing', 'priority' => 'low', 'message' => 'Q']);
        $ticket = Ticket::first();
        $this->get('/')->assertOk()->assertSee('Business Hosting');
        foreach (['client.dashboard', 'client.services', 'client.invoices', 'client.tickets', 'client.tickets.create', 'client.profile'] as $r) {
            $this->actingAs($this->client)->get(route($r))->assertOk();
        }
        $this->actingAs($this->client)->get(route('client.invoices.show', $invoice))->assertOk()->assertSee($invoice->number);
        $this->actingAs($this->client)->get(route('client.services.show', $service))->assertOk();
        $this->actingAs($this->client)->get(route('client.order', $this->product))->assertOk();
        foreach (['admin.dashboard', 'admin.clients', 'admin.clients.create', 'admin.products', 'admin.products.create', 'admin.services', 'admin.invoices', 'admin.invoices.create', 'admin.payments', 'admin.tickets', 'admin.settings'] as $r) {
            $this->actingAs($this->admin)->get(route($r))->assertOk();
        }
        $this->actingAs($this->admin)->get(route('admin.clients.show', $this->client))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.clients.edit', $this->client))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.products.edit', $this->product))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.services.show', $service))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.invoices.show', $invoice))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.tickets.show', $ticket))->assertOk();
        $this->actingAs($this->admin)->post(route('admin.cron.run'))->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.settings'), array_merge(Setting::DEFAULTS, ['company_name' => 'Test Co']))->assertRedirect();
        $this->assertSame('Test Co', Setting::get('company_name'));
        $this->actingAs($this->admin)->post(route('admin.invoices.store'), ['user_id' => $this->client->id, 'due_date' => '2026-12-31', 'items' => [['description' => 'Custom work', 'quantity' => 1, 'rate' => 500]]])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.products.store'), ['name' => 'VPS', 'type' => 'service', 'price_monthly' => 1500, 'active' => 1])->assertRedirect(route('admin.products'));
        $this->actingAs($this->admin)->post(route('admin.clients.store'), ['name' => 'New', 'email' => 'n@test.com', 'status' => 'active', 'password' => 'password123'])->assertRedirect();
    }

    public function test_custom_invoice_amount_is_quantity_times_rate(): void
    {
        $store = fn (array $item) => $this->actingAs($this->admin)->post(route('admin.invoices.store'), ['user_id' => $this->client->id, 'due_date' => '2026-12-31', 'items' => [['description' => 'Bulk SMS'] + $item, ['description' => 'Design', 'rate' => '500']]]);

        $store(['quantity' => '2501', 'rate' => '0.3755'])->assertSessionHasNoErrors();
        $invoice = Invoice::latest('id')->first();
        $this->assertSame(['939.13', '500.00'], $invoice->items->pluck('amount')->all());
        $this->assertSame('1439.13', $invoice->total);
        $this->actingAs($this->client)->get(route('client.invoices.show', $invoice))->assertSeeInOrder(['2,501', '0.3755', '939.13', '500.00', '1,439.13']);

        $store(['quantity' => '0', 'rate' => '5'])->assertSessionHasErrors('items.0.quantity');
        $store(['quantity' => '1', 'rate' => '0.12345'])->assertSessionHasErrors('items.0.rate');
    }

    public function test_items_without_a_rate_show_their_amount_as_the_rate(): void
    {
        $invoice = app(Billing::class)->createInvoice($this->client, [['description' => 'Coupon', 'amount' => -50.5]], today());
        $item = $invoice->items()->first();

        $this->assertSame('1', $item->quantityLabel());
        $this->assertSame(Billing::money(-50.5), $item->rateLabel());
    }

    public function test_only_hosting_products_keep_the_server_setup(): void
    {
        $server = Server::create(['name' => 'pro1', 'hostname' => 'pro1.test', 'username' => 'root', 'api_token' => 'token']);
        $setup = ['module' => 'cpanel', 'server_id' => $server->id, 'package_name' => 'starter', 'requires_domain' => 1, 'price_monthly' => 500, 'active' => 1, 'price_once' => 500, 'sms_rate' => 0.5, 'sms_masking' => 0];

        foreach (['hosting' => ['cpanel', $server->id, 'starter', true], 'website' => ['none', null, null, true], 'sms' => ['none', null, null, false]] as $type => $expected) {
            $this->actingAs($this->admin)->post(route('admin.products.store'), $setup + ['name' => "New {$type}", 'type' => $type])->assertRedirect(route('admin.products'));
            $product = Product::where('name', "New {$type}")->firstOrFail();
            $this->assertSame($expected, [$product->module, $product->server_id, $product->package_name, $product->requires_domain]);
        }

        $this->actingAs($this->admin)->post(route('admin.products.store'), $setup + ['name' => 'Bad', 'type' => 'unknown'])->assertSessionHasErrors('type');
    }

    public function test_sms_product_is_ordered_without_a_domain(): void
    {
        $sms = Product::create(['name' => 'SMS Service', 'type' => Product::SMS, 'price_monthly' => 500, 'requires_domain' => false, 'active' => true]);

        $this->actingAs($this->client)->get(route('client.order', $sms))->assertOk()->assertDontSee('name="domain"', false);
        $this->actingAs($this->client)->get(route('client.order', $this->product))->assertOk()->assertSee('name="domain"', false);
        $this->actingAs($this->client)->post(route('client.order.store', $sms), ['billing_cycle' => 'monthly'])->assertRedirect(route('client.invoices.show', Invoice::latest('id')->first()));
        $this->assertDatabaseHas('services', ['product_id' => $sms->id, 'domain' => null, 'status' => 'pending']);
    }

    public function test_client_ticket_emails_admin(): void
    {
        $this->actingAs($this->client)->post(route('client.tickets.store'), [
            'subject' => 'Site down', 'department' => 'support', 'priority' => 'high', 'message' => 'Help please',
        ])->assertRedirect();

        $recipients = app('mailer')->getSymfonyTransport()->messages()
            ->flatMap(fn ($sent) => array_map(fn ($address) => $address->getAddress(), $sent->getOriginalMessage()->getTo()));
        $this->assertContains('owner@test.com', $recipients->all());
    }

    public function test_footer_shows_helpline_email_and_address(): void
    {
        Setting::put(['company_phone' => '01718116133', 'support_email' => 'help@test.com', 'company_address' => 'Banasree, Rampura, Dhaka - 1219']);

        $this->get(route('login'))->assertOk()->assertSee('01718116133')->assertSee('help@test.com')->assertSee('Banasree, Rampura, Dhaka - 1219');
    }
}
