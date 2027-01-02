<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MetaEvent;
use App\Models\Product;
use App\Models\Setting;
use App\Models\TldPrice;
use App\Models\User;
use App\Services\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetaPixelTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://example.com';

    private const PANEL = 'https://billing.example.com';

    private const TOKEN = 'EAABtesttoken123';

    private const BROWSER = 'Mozilla/5.0 (Linux; Android 15) Chrome/140.0';

    private User $admin;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed();
        config(['app.url' => self::PANEL, 'app.website_url' => self::SITE]);
        Carbon::setTestNow('2027-01-02 10:00:00');
        $this->admin = User::where('role', 'admin')->firstOrFail();
        $this->client = User::create(['name' => 'Abdur Rahim', 'email' => 'Rahim@Test.com', 'phone' => '01711-111111', 'password' => 'password123']);
        $hosting = Product::create(['name' => 'Basic Hosting', 'type' => 'hosting', 'price_yearly' => 2000, 'setup_fee' => 0, 'active' => true]);
        TldPrice::where('tld', 'com')->update(['register_price' => 1770, 'renew_price' => 1900]);
        Setting::put([
            'offer_active' => '1', 'offer_price' => '2027', 'offer_ends_on' => '2027-01-15', 'offer_product_id' => (string) $hosting->id,
            'meta_pixel_id' => '123456789012345', 'meta_access_token' => Crypt::encryptString(self::TOKEN),
        ]);
        $this->withHeader('User-Agent', self::BROWSER);
    }

    public function test_nothing_is_tracked_until_a_pixel_is_set(): void
    {
        Setting::put(['meta_pixel_id' => '']);

        $this->get(self::SITE.'/new-year-offer?fbclid=abc')->assertOk()->assertDontSee('fbq(', false)->assertCookieMissing('_fbc');
        $this->assertSame(0, MetaEvent::count());
    }

    public function test_the_browser_and_the_server_report_a_visit_with_the_same_id(): void
    {
        $page = $this->get(self::SITE.'/new-year-offer')->assertOk()->assertSee("fbq('init', \"123456789012345\")", false);

        $this->assertSame(['PageView', 'ViewContent'], MetaEvent::orderBy('id')->pluck('name')->all());
        foreach (MetaEvent::all() as $event) {
            $page->assertSee('{eventID: "'.$event->event_id.'"}', false);
        }
        $view = MetaEvent::firstWhere('name', 'ViewContent')->payload;
        $this->assertEquals(['content_name' => 'New Year Offer 2027', 'value' => 2027, 'currency' => 'BDT'], $view['custom_data']);
        $this->assertSame(self::BROWSER, $view['user_data']['client_user_agent']);
        $this->assertSame(self::SITE.'/new-year-offer', $view['event_source_url']);
    }

    public function test_an_ad_click_follows_the_client_to_the_paid_invoice(): void
    {
        $cookie = $this->get(self::SITE.'/new-year-offer?fbclid=AdClick_1')->assertCookie('_fbc', encrypted: false)->getCookie('_fbc', false);
        $this->assertSame('example.com', $cookie->getDomain());
        $this->assertFalse($cookie->isHttpOnly());
        $this->assertStringEndsWith('.AdClick_1', $cookie->getValue());

        $this->actingAs($this->client)->withUnencryptedCookie('_fbc', $cookie->getValue())
            ->post(self::PANEL.'/client/offer', ['domain' => 'rahimshop.com'])->assertRedirect();
        $invoice = Invoice::sole();
        $this->get(self::PANEL."/client/invoices/{$invoice->id}")->assertSee('"InitiateCheckout"', false)->assertSee('order-'.$invoice->id, false);
        $this->get(self::PANEL."/client/invoices/{$invoice->id}")->assertDontSee('fbq(', false);
        $this->assertSame(0, MetaEvent::where('name', 'Purchase')->count());

        $this->actingAs($this->admin)->post(self::PANEL."/admin/invoices/{$invoice->id}/pay", ['amount' => 2027, 'method' => 'bKash'])->assertRedirect();
        app(Billing::class)->markInvoicePaid($invoice->fresh());

        $purchase = MetaEvent::where('name', 'Purchase')->sole()->payload;
        $this->assertEquals(2027, $purchase['custom_data']['value']);
        $this->assertSame($cookie->getValue(), $purchase['user_data']['fbc']);
        $this->assertSame([hash('sha256', 'rahim@test.com')], $purchase['user_data']['em']);
        $this->assertSame([hash('sha256', '8801711111111')], $purchase['user_data']['ph']);
        $this->assertStringNotContainsStringIgnoringCase('rahim@test.com', json_encode($purchase));
        $this->assertNull($invoice->fresh()->meta_visitor);
    }

    public function test_invoices_that_no_visitor_ordered_are_not_purchases(): void
    {
        $billing = app(Billing::class);
        $billing->markInvoicePaid($billing->createInvoice($this->client, [['description' => 'Renewal', 'amount' => 500]], Carbon::today()));

        $this->assertSame(0, MetaEvent::count());
    }

    public function test_registration_is_reported_on_the_next_page(): void
    {
        $this->post(self::PANEL.'/register', ['name' => 'Karim', 'email' => 'karim@test.com', 'phone' => '01811111111', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertRedirect();

        $event = MetaEvent::where('name', 'CompleteRegistration')->sole();
        $this->get(self::PANEL.'/client')->assertOk()->assertSee($event->event_id, false);
    }

    public function test_admins_bots_and_prefetched_pages_are_not_counted_by_the_server(): void
    {
        $this->actingAs($this->admin)->get(self::SITE.'/new-year-offer')->assertOk()->assertDontSee('fbq(', false);
        $this->get(self::PANEL.'/admin')->assertOk()->assertDontSee('fbq(', false);
        $this->post(self::PANEL."/admin/clients/{$this->client->id}/login");
        $this->post(self::PANEL.'/client/offer', ['domain' => 'rahimshop.com'])->assertRedirect();
        $this->assertNull(Invoice::sole()->meta_visitor);
        auth()->logout();
        $this->flushSession();

        $this->get(self::SITE.'/hosting', ['User-Agent' => 'facebookexternalhit/1.1'])->assertOk();
        $this->get(self::SITE.'/hosting', ['Sec-Purpose' => 'prefetch'])->assertOk()->assertSee('fbq', false);

        $this->assertSame(0, MetaEvent::count());
    }

    public function test_events_are_sent_once_and_their_personal_data_is_removed(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 2])]);
        $this->get(self::SITE.'/new-year-offer');

        $this->artisan('meta:send')->assertSuccessful();
        $this->artisan('meta:send')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/123456789012345/events')
            && $request['access_token'] === self::TOKEN && count($request['data']) === 2);
        $this->assertSame(2, MetaEvent::where('status', 'sent')->whereNull('payload')->count());
    }

    public function test_events_wait_while_facebook_refuses_the_token_or_is_down(): void
    {
        $this->get(self::SITE.'/new-year-offer');
        Http::fakeSequence('graph.facebook.com/*')
            ->push(['error' => ['code' => 190, 'message' => 'Invalid OAuth access token.']], 400)
            ->pushFailedConnection()
            ->push(['events_received' => 2]);

        $this->artisan('meta:send');
        $this->assertSame(2, MetaEvent::where('status', 'pending')->where('error', 'Invalid OAuth access token.')->count());
        $this->artisan('meta:send');
        $this->assertSame(2, MetaEvent::where('status', 'pending')->count());
        $this->artisan('meta:send');
        $this->assertSame(2, MetaEvent::where('status', 'sent')->whereNull('error')->count());
    }

    public function test_one_bad_event_does_not_hold_back_the_others(): void
    {
        $this->get(self::SITE.'/new-year-offer');
        $bad = ['error' => ['code' => 100, 'message' => 'Invalid parameter']];
        Http::fakeSequence('graph.facebook.com/*')->push($bad, 400)->push($bad, 400)->push(['events_received' => 1]);

        $this->artisan('meta:send');

        $this->assertSame(['failed', 'sent'], MetaEvent::orderBy('id')->pluck('status')->all());
    }

    public function test_old_events_are_dropped_because_they_would_fail_the_whole_batch(): void
    {
        $this->get(self::SITE.'/new-year-offer');
        Carbon::setTestNow(now()->addDays(6)->addHour());

        $this->artisan('meta:send')->assertSuccessful();

        $this->assertSame(2, MetaEvent::where('status', 'failed')->count());
    }

    public function test_the_admin_saves_the_pixel_and_never_sees_the_token_again(): void
    {
        $this->actingAs($this->client)->get(self::PANEL.'/admin/pixel')->assertForbidden();
        $token = 'EAAB'.str_repeat('x1', 60);
        $this->actingAs($this->admin)->post(self::PANEL.'/admin/pixel', ['meta_pixel_id' => '999999999999999', 'meta_access_token' => $token])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString($token, Setting::find('meta_access_token')->value);
        $this->get(self::PANEL.'/admin/pixel')->assertOk()->assertSee('999999999999999')->assertDontSee($token);

        $this->post(self::PANEL.'/admin/pixel', ['meta_pixel_id' => '999999999999999', 'meta_access_token' => '']);
        $this->assertSame($token, Crypt::decryptString(Setting::get('meta_access_token')));
        $this->post(self::PANEL.'/admin/pixel', ['meta_pixel_id' => "1');alert(1)"])->assertSessionHasErrors('meta_pixel_id');

        $this->get(self::PANEL.'/admin/pixel')->assertDontSee('type="password"', false); // the browser would fill in the admin's password
        $this->post(self::PANEL.'/admin/pixel', ['meta_pixel_id' => '999999999999999', 'meta_access_token' => 'MyPassword123'])->assertSessionHasErrors('meta_access_token');

        $this->post(self::PANEL.'/admin/pixel', ['meta_pixel_id' => '']);
        $this->assertSame('', Setting::get('meta_access_token'));
    }

    public function test_the_admin_can_send_a_test_event(): void
    {
        Http::fakeSequence('graph.facebook.com/*')->push(['events_received' => 1])->push(['error' => ['code' => 190, 'message' => 'Token expired']], 400);

        $this->actingAs($this->admin)->post(self::PANEL.'/admin/pixel/test', ['test_event_code' => 'TEST123'])->assertSessionHas('ok');
        Http::assertSent(fn (Request $request): bool => $request['test_event_code'] === 'TEST123');
        $this->post(self::PANEL.'/admin/pixel/test', ['test_event_code' => 'TEST123'])->assertSessionHas('err', 'Facebook নেয়নি: Token expired');
    }
}
