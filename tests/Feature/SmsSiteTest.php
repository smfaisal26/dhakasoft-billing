<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SmsCampaign;
use App\Models\SmsGateway;
use App\Models\User;
use App\Services\Billing;
use App\Services\Sms\SmsMoney;
use App\Services\Sms\SmsWallet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The separate bulk SMS site, moving there, and what the billing site does afterwards. */
class SmsSiteTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://sms.example.com';

    private User $admin;

    private User $client;

    private Product $pack;

    private string $billingFolder;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->billingFolder = storage_path('framework/testing/billing-'.getmypid());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->billingFolder);
        parent::tearDown();
    }

    private function makeData(): void
    {
        Setting::put(['company_email' => 'boss@test.com', 'sms_enabled' => '1', 'sms_rate_client' => '0.5']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->client = User::factory()->create(['name' => 'Rahim']);
        $this->pack = Product::create(['name' => 'Silver', 'type' => 'sms', 'price_once' => 1000, 'sms_rate' => 0.25, 'active' => true]);
        Product::create(['name' => 'Starter Hosting', 'type' => 'hosting', 'price_yearly' => 2000, 'active' => true]);
    }

    public function test_the_sms_site_has_only_the_sms_pages(): void
    {
        $this->makeData();
        config(['app.sms_only' => true]);

        $home = $this->get('/')->assertOk()->assertSee('Bulk SMS for Your Business')->assertSee('Silver')->assertSee('/smsapiv3')->assertDontSee('Hosting');
        $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09E5}]/u', $home->getContent());
        $this->get('/bulk-sms')->assertRedirect(route('home'));
        $this->assertSame(1, substr_count($this->get('/sitemap.xml')->assertOk()->getContent(), '<loc>'));
        foreach (['/hosting', '/domains', '/blog', '/free', '/new-year-offer', '/services/seo'] as $closed) {
            $this->get($closed)->assertNotFound();
        }

        $this->actingAs($this->client);
        $this->get('/')->assertOk()->assertSee('Silver')->assertDontSee('Starter Hosting');
        $this->get('/client')->assertOk()->assertSee('SMS ব্যালান্স')->assertSee('SMS পাঠান')->assertSee('টেমপ্লেট')->assertDontSee('BULK SMS')->assertDontSee('ওভারভিউ')->assertDontSee('আমার সার্ভিস')->assertDontSee('ডোমেইন');
        $this->get('/client/services')->assertNotFound();
        $this->get('/client/sms')->assertRedirect(route('client.dashboard'));
        foreach (['/client/sms/send', '/client/invoices', '/client/tickets', '/client/profile', "/client/order/{$this->pack->id}"] as $open) {
            $this->get($open)->assertOk();
        }

        $this->actingAs($this->admin);
        $this->get('/admin')->assertOk()->assertSee('SMS প্যাকেজ')->assertSee('গেটওয়ে / API')->assertSee('কাস্টমারদের মোট ব্যালান্স')->assertDontSee('BULK SMS')->assertDontSee('ওভারভিউ')->assertDontSee('TLD দাম')->assertDontSee('সার্ভার');
        foreach (['services', 'domains', 'tlds', 'servers', 'posts', 'free', 'offer', 'pixel', 'coupons'] as $closed) {
            $this->get("/admin/{$closed}")->assertNotFound();
        }
        $this->get('/admin/sms')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/products/new')->assertOk()->assertDontSee('হোস্টিং');
        foreach (['clients', "clients/{$this->client->id}", 'products', 'menus', 'invoices/new', 'settings', 'sms/gateways', 'sms/settings'] as $open) {
            $this->get("/admin/{$open}")->assertOk();
        }
    }

    public function test_the_sms_site_has_one_client_page_for_accounts_balances_and_rates(): void
    {
        $this->makeData();
        config(['app.sms_only' => true]);
        $reseller = User::factory()->create(['name' => 'Karim Traders']);
        $page = "/admin/clients/{$reseller->id}";
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('ক্লায়েন্ট')->assertDontSee('কাস্টমার ও রিসেলার');
        $this->get('/admin/sms/customers?role=reseller')->assertRedirect('/admin/clients?role=reseller');
        $this->get("/admin/sms/customers/{$reseller->id}")->assertRedirect($page);

        $this->from($page)->post(route('admin.sms.customers.update', $reseller), ['sms_role' => 'reseller', 'rate_mode' => 'own', 'sms_rate' => '0.35'])->assertRedirect($page);
        $this->from($page)->post(route('admin.sms.customers.balance', $reseller), ['amount' => '75', 'direction' => 'add', 'note' => 'Cash in hand'])->assertRedirect($page);
        $this->client->forceFill(['sms_parent_id' => $reseller->id, 'sms_active' => false])->save();

        $this->get($page)->assertOk()->assertSee(route('admin.sms.customers.balance', $reseller))->assertSee(route('admin.sms.customers.update', $reseller))
            ->assertSee(route('admin.clients.menus', $reseller))->assertSee('75.00')->assertSee('Cash in hand')->assertSee('Rahim')->assertDontSee('SMS চালু করুন');
        $this->get('/admin/clients')->assertOk()->assertSeeInOrder(['ধরন', 'রেট', 'ব্যালান্স'])->assertSee('0.35')->assertSee($this->admin->email)->assertDontSee(route('admin.clients.delete', $this->admin));
        $this->get('/admin/clients?role=reseller')->assertOk()->assertSee('Karim Traders')->assertSee(route('admin.clients.login', $reseller))->assertDontSee($this->client->email);

        $this->get("/admin/clients/{$this->client->id}")->assertOk()->assertSee('SMS চালু করুন')->assertSee($page);
        $this->post(route('admin.sms.customers.menu', $this->client), ['menu' => 'on']);
        $this->assertTrue($this->client->fresh()->canUseSms());
        $this->get("/admin/clients/{$this->admin->id}")->assertOk()->assertSee(route('admin.sms.customers.balance', $this->admin))->assertDontSee(route('admin.clients.login', $this->admin));

        $this->post(route('admin.clients.login', $reseller))->assertRedirect(route('client.dashboard'));
        $this->get('/client')->assertOk()->assertSee('আমার ক্লায়েন্ট (রিসেলার)');
    }

    public function test_the_billing_site_sends_sms_pages_to_the_sms_site(): void
    {
        $this->makeData();
        config(['app.sms_url' => self::SITE]);

        $this->get('/bulk-sms')->assertRedirect(self::SITE);
        $this->get('/client/sms/send')->assertRedirect(self::SITE.'/client/sms/send');
        $this->actingAs($this->client);
        $this->get('/')->assertOk()->assertSee('Starter Hosting')->assertDontSee('Silver');
        $this->get('/client')->assertOk()->assertSee(self::SITE.'/client/sms');
        $this->get("/client/order/{$this->pack->id}")->assertRedirect(self::SITE);
        $this->get('/client/sms/campaigns/7')->assertRedirect(self::SITE.'/client/sms');
        $this->post('/client/sms/send', ['message' => 'Hi'])->assertRedirect(self::SITE.'/client/sms');
        $this->actingAs($this->admin)->get("/admin/sms/customers/{$this->client->id}")->assertRedirect(self::SITE.'/admin/sms');
        $this->get('/hosting')->assertOk();
    }

    public function test_sms_can_no_longer_be_sold_from_the_billing_site(): void
    {
        $this->makeData();
        config(['app.sms_url' => self::SITE]);
        $this->actingAs($this->admin);

        $this->get("/admin/clients/{$this->client->id}")->assertOk()->assertSee('Starter Hosting')->assertDontSee('Silver');
        $this->get('/admin/products')->assertOk()->assertDontSee('Silver');
        $this->post("/admin/clients/{$this->client->id}/services", ['product_id' => $this->pack->id])->assertNotFound();
        $this->post('/admin/products', ['name' => 'Gold', 'type' => 'sms', 'price_once' => 500, 'sms_rate' => 0.3, 'sms_masking' => 0])->assertSessionHasErrors('type');
        $this->assertSame(0, Invoice::count());
    }

    public function test_a_resellers_client_has_nothing_to_order_on_the_sms_site(): void
    {
        $this->makeData();
        config(['app.sms_only' => true]);
        $reseller = User::factory()->create();
        $this->client->forceFill(['sms_parent_id' => $reseller->id])->save();

        $this->actingAs($this->client)->get('/client')->assertOk()->assertDontSee('নতুন অর্ডার');
        $this->get('/')->assertRedirect(route('client.dashboard'));
        $this->actingAs($reseller)->get('/client')->assertSee('নতুন অর্ডার');
    }

    public function test_the_billing_site_no_longer_sends_sms_or_adds_balance(): void
    {
        $this->makeData();
        $gateway = SmsGateway::create(['name' => 'Test', 'driver' => 'test', 'is_default' => true, 'active' => true]);
        $campaign = SmsCampaign::create(['user_id' => $this->client->id, 'gateway_id' => $gateway->id, 'name' => 'Waiting', 'message' => 'Hi', 'total' => 1]);
        $campaign->messages()->create(['phone' => '8801711111111', 'body' => 'Hi', 'parts' => 1, 'cost' => 0]);
        $billing = app(Billing::class);
        $invoice = $billing->orderSmsTopup($this->client, 500);
        config(['app.sms_url' => self::SITE]);

        Artisan::call('sms:send');
        $billing->markInvoicePaid($invoice);

        $this->assertSame('queued', $campaign->messages()->first()->status);
        $this->assertSame(0, $this->client->fresh()->sms_balance);
        $mails = app('mailer')->getSymfonyTransport()->messages()->map(fn ($mail) => $mail->getOriginalMessage()->getSubject());
        $this->assertContains("SMS balance to add - {$invoice->number}", $mails);
    }

    public function test_old_api_links_are_passed_on_once(): void
    {
        config(['app.sms_url' => self::SITE]);
        Http::fake([self::SITE.'/*' => Http::response(['success' => false, 'message' => 'Invalid API key.'], 401)]);

        $this->get('/smsapiv3?apikey=K&msisdn=01711111111&smstext=Hi%20there')->assertStatus(401)->assertJson(['message' => 'Invalid API key.']);
        $this->post('/smsapiv3', ['apikey' => 'K', 'smstext' => 'Hi'], ['Content-Type' => 'multipart/form-data']);
        $this->call('POST', '/api/v1/sms/send', server: ['HTTP_AUTHORIZATION' => 'Bearer KEY', 'CONTENT_TYPE' => 'application/json'], content: '{"to":"01711111111"}');

        $this->call('GET', '/api/v1/sms/balance', server: ['CONTENT_TYPE' => 'application/json'], content: '{"api_key":"KEY"}');

        Http::assertSentCount(4);
        Http::assertSent(fn (Request $r): bool => $r->method() === 'GET' && $r->body() === '{"api_key":"KEY"}');
        Http::assertSent(fn (Request $r): bool => $r->method() === 'GET' && $r->url() === self::SITE.'/smsapiv3?apikey=K&msisdn=01711111111&smstext=Hi%20there');
        Http::assertSent(fn (Request $r): bool => $r->method() === 'POST' && str_ends_with($r->url(), '/smsapiv3') && $r['smstext'] === 'Hi');
        Http::assertSent(fn (Request $r): bool => $r->url() === self::SITE.'/api/v1/sms/send' && $r->hasHeader('Authorization', 'Bearer KEY') && $r->body() === '{"to":"01711111111"}');
    }

    public function test_an_unreachable_sms_site_gives_the_api_an_error(): void
    {
        config(['app.sms_url' => self::SITE]);
        Http::fake(fn () => Http::failedConnection());

        $this->get('/smsapiv3?apikey=K')->assertStatus(502)->assertJson(['success' => false]);
        Http::assertSentCount(1);
    }

    /** Makes a billing site with its own database file and key, and runs $fill in it. */
    private function billingSite(callable $fill): void
    {
        $key = 'base64:'.base64_encode(Encrypter::generateKey('AES-256-CBC'));
        File::ensureDirectoryExists("{$this->billingFolder}/storage/framework");
        File::put($database = "{$this->billingFolder}/billing.sqlite", '');
        File::put("{$this->billingFolder}/.env", "APP_KEY={$key}\nDB_CONNECTION=sqlite\nDB_DATABASE=\"{$database}\"\n");
        File::put("{$this->billingFolder}/storage/framework/down", '{}');

        $own = ['key' => config('app.key'), 'connection' => config('database.default')];
        config(['database.connections.there' => ['database' => $database] + config('database.connections.sqlite'), 'app.key' => $key]);
        $this->useSite('there');
        Artisan::call('migrate', ['--database' => 'there', '--force' => true]);
        $fill();
        config(['app.key' => $own['key']]);
        $this->useSite($own['connection']);
    }

    private function useSite(string $connection): void
    {
        config(['database.default' => $connection]);
        DB::setDefaultConnection($connection);
        cache()->forget('settings');
        $this->app->forgetInstance('encrypter');
        Crypt::clearResolvedInstances();
        Model::encryptUsing(null);
    }

    public function test_moving_takes_the_sms_clients_with_their_balances_keys_and_reports(): void
    {
        $this->billingSite(function (): void {
            $this->makeData();
            Setting::put(['sms_enabled' => '0', 'meta_pixel_id' => '123']);
            $reseller = User::factory()->create();
            $reseller->forceFill(['sms_role' => 'reseller'])->save();
            $this->client->forceFill(['sms_parent_id' => $reseller->id, 'sms_api_key' => 'KEY-1', 'sms_api_key_hash' => hash('sha256', 'KEY-1')])->save();
            app(SmsWallet::class)->change($this->client, SmsMoney::toUnits(750), 'adjust', 'start');
            User::factory()->create(['name' => 'Hosting only']);
            $gateway = SmsGateway::create(['name' => 'Main', 'driver' => 'test', 'config' => ['api_key' => 'SECRET'], 'is_default' => true, 'active' => true]);
            $campaign = SmsCampaign::create(['user_id' => $this->client->id, 'gateway_id' => $gateway->id, 'name' => 'Eid', 'message' => 'Hi', 'total' => 1, 'status' => 'completed']);
            $campaign->messages()->create(['phone' => '8801711111111', 'body' => 'Hi', 'parts' => 1, 'cost' => 2500, 'status' => 'sent']);
            $billing = app(Billing::class);
            $billing->orderSmsTopup($reseller, 300);
            $billing->createInvoice($reseller, [['description' => 'SMS', 'amount' => 50, 'sms_topup' => true], ['description' => 'Logo', 'amount' => 90]], Carbon::today());
        });
        config(['app.sms_only' => true]);
        $this->artisan('sms:move', ['from' => $this->billingFolder])->expectsOutputToContain('Open invoices with SMS that stay')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$this->admin->id, $this->client->id, $this->client->sms_parent_id], User::pluck('id')->all());
        $client = User::find($this->client->id);
        $this->assertSame([SmsMoney::toUnits(750), 'KEY-1', $this->client->sms_parent_id, $this->client->password], [$client->sms_balance, $client->sms_api_key, $client->sms_parent_id, $client->password]);
        $this->assertSame('SECRET', SmsGateway::first()->config['api_key']);
        $this->assertSame('sent', SmsCampaign::first()->messages()->first()->status);
        $this->assertSame(['Silver'], Product::pluck('name')->all());
        $this->assertSame(['SMS-', '1', '', '0.5'], [Setting::get('invoice_prefix'), Setting::get('sms_enabled'), Setting::get('meta_pixel_id'), Setting::get('sms_rate_client')]);
        $this->get('/smsapiv3?apikey=KEY-1')->assertStatus(422);

        $invoice = Invoice::sole();
        app(Billing::class)->markInvoicePaid($invoice);
        $this->assertSame(SmsMoney::toUnits(300), $invoice->user->sms_balance);
        $this->assertSame(['cancelled', 'unpaid'], DB::connection('there')->table('invoices')->orderBy('id')->pluck('status')->all());

        $this->artisan('sms:move', ['from' => $this->billingFolder])->expectsOutputToContain('already has users')->assertFailed();
    }

    public function test_moving_waits_for_maintenance_mode_and_for_sms_that_are_going_out(): void
    {
        $this->billingSite(function (): void {
            $this->makeData();
            $campaign = SmsCampaign::create(['user_id' => $this->client->id, 'name' => 'Now', 'message' => 'Hi', 'total' => 1, 'status' => 'sending']);
            $campaign->messages()->create(['phone' => '8801711111111', 'body' => 'Hi', 'parts' => 1, 'cost' => 0, 'status' => 'sending']);
        });

        $this->artisan('sms:move', ['from' => $this->billingFolder])->expectsOutputToContain('SMS_ONLY')->assertFailed();
        config(['app.sms_only' => true]);
        $this->artisan('sms:move', ['from' => $this->billingFolder])->expectsOutputToContain('still sending')->assertFailed();
        File::delete("{$this->billingFolder}/storage/framework/down");
        $this->artisan('sms:move', ['from' => $this->billingFolder])->expectsOutputToContain('maintenance mode')->assertFailed();
        $this->assertSame(0, User::count());
    }
}
