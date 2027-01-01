<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TldPrice;
use App\Models\User;
use App\Services\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OfferTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://example.com';

    private const PANEL = 'https://billing.example.com';

    private User $client;

    private Product $hosting;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed();
        config(['app.url' => self::PANEL, 'app.website_url' => self::SITE]);
        Carbon::setTestNow('2027-01-02 10:00:00');
        $this->client = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'phone' => '01711111111', 'password' => 'password123']);
        $this->hosting = Product::create(['name' => 'Basic Hosting', 'type' => 'hosting', 'description' => '5 GB NVMe SSD', 'price_yearly' => 2000, 'setup_fee' => 0, 'active' => true]);
        TldPrice::where('tld', 'com')->update(['register_price' => 1770, 'renew_price' => 1900]);
        Setting::put(['offer_active' => '1', 'offer_price' => '2027', 'offer_ends_on' => '2027-01-15', 'offer_product_id' => (string) $this->hosting->id]);
    }

    public function test_the_website_shows_the_offer_until_its_last_day_ends(): void
    {
        $this->get(self::SITE.'/new-year-offer')->assertOk()->assertSee('৳2,027')->assertSee('৳3,770')->assertSee('You save ৳1,743')->assertSee('৳3,900')->assertSee('5 GB NVMe SSD');
        $this->get(self::SITE.'/new-year-offer')->assertSee('images/logo.png')->assertDontSee('<nav', false)->assertDontSee('<footer', false)->assertDontSee(route('login'));
        $this->get(self::SITE)->assertSee('<nav', false)->assertSee('<footer', false)->assertSee(self::SITE.'/new-year-offer');
        $this->get(self::SITE.'/sitemap.xml')->assertSee(self::SITE.'/new-year-offer');

        Carbon::setTestNow('2027-01-15 23:59:00');
        $this->get(self::SITE)->assertSee('New Year Offer');

        Carbon::setTestNow('2027-01-16 00:00:01');
        $this->get(self::SITE)->assertDontSee('New Year Offer');
        $this->get(self::SITE.'/new-year-offer')->assertOk()->assertSee('not running now')->assertSee('noindex')->assertDontSee('৳2,027');
        $this->actingAs($this->client)->post(self::PANEL.'/client/offer', ['domain' => 'rahimshop.com'])->assertRedirect();
        $this->assertSame(0, Invoice::count());
    }

    public function test_an_order_costs_the_offer_price_and_renews_at_the_regular_prices(): void
    {
        $this->actingAs($this->client)->post(self::PANEL.'/client/offer', ['domain' => 'https://www.RahimShop.com/'])->assertRedirect(route('client.invoices.show', Invoice::sole()));

        $invoice = Invoice::sole();
        $this->assertEquals(2027, (float) $invoice->total);
        $this->assertSame('rahimshop.com', Domain::sole()->domain);
        $this->assertSame('rahimshop.com', Service::sole()->domain);

        app(Billing::class)->markInvoicePaid($invoice);
        $this->assertSame('active', Service::sole()->status);
        $this->assertSame('2028-01-02', Service::sole()->next_due_date->toDateString());
        Domain::sole()->update(['status' => 'active', 'expiry_date' => '2028-01-02']); // registered by hand, as no registrar is set here

        Carbon::setTestNow('2027-12-30 10:00:00');
        app(Billing::class)->runDaily();
        $this->assertEqualsCanonicalizing([1900.0, 2000.0], Invoice::whereKeyNot($invoice->id)->pluck('total')->map(fn ($total): float => (float) $total)->all());
    }

    public function test_a_visitor_checks_a_name_first_and_returns_to_it_after_login(): void
    {
        $this->get(self::SITE.'/new-year-offer/order?domain=rahimshop')->assertRedirect(self::PANEL.'/new-year-offer/order?domain=rahimshop');
        $page = self::PANEL.'/new-year-offer/order?domain=rahimshop';
        $this->get($page)->assertOk()->assertSee('rahimshop.com')->assertSee('Log In or Register to Order');
        $this->from($page)->post(self::PANEL.'/client/offer', ['domain' => 'rahimshop.com'])->assertRedirect(route('login'));
        $this->post(self::PANEL.'/login', ['email' => 'rahim@test.com', 'password' => 'password123'])->assertRedirect($page);
    }

    public function test_names_that_are_taken_ordered_or_not_com_are_refused(): void
    {
        config(['registrar.driver' => 'logicboxes', 'registrar.logicboxes' => ['test_mode' => true, 'reseller_id' => '123', 'api_key' => 'KEY']]);
        Http::fake(['test.httpapi.com/api/domains/available.json*' => Http::response(['takenshop.com' => ['status' => 'regthroughothers']])]);
        Domain::create(['user_id' => $this->client->id, 'domain' => 'ordered.com', 'status' => 'pending', 'recurring_amount' => 1900]);

        foreach (['takenshop.com' => 'is already registered', 'ordered.com' => 'has already been ordered', 'rahim.net' => 'Enter a .com name', 'rahim.com.bd' => 'Enter a .com name', '-rahim' => 'Enter a .com name'] as $name => $message) {
            $this->get(self::PANEL.'/new-year-offer/order?domain='.$name)->assertOk()->assertSee($message)->assertDontSee('Register to Order');
        }
        foreach (['takenshop.com', 'ordered.com', 'rahim.net'] as $name) {
            $this->actingAs($this->client)->post(self::PANEL.'/client/offer', ['domain' => $name])->assertRedirect(route('offer.order', ['domain' => $name]));
        }
        $this->assertSame(0, Invoice::count());
    }

    public function test_an_admin_changes_the_offer_and_turns_it_off(): void
    {
        $this->actingAs(User::where('role', 'admin')->first());
        $form = ['offer_price' => '2500', 'offer_ends_on' => '2027-01-31', 'offer_product_id' => $this->hosting->id];
        $this->get(self::PANEL.'/admin/offer')->assertOk()->assertSee('2027-01-15');
        $this->post(self::PANEL.'/admin/offer', $form + ['offer_active' => '1'])->assertSessionHas('ok');
        $this->get(self::SITE.'/new-year-offer')->assertSee('৳2,500')->assertSee('31 January 2027');

        $this->post(self::PANEL.'/admin/offer', ['offer_price' => '4000'] + $form + ['offer_active' => '1'])->assertSessionHas('err');
        $this->post(self::PANEL.'/admin/offer', $form)->assertSessionHas('ok');
        $this->get(self::SITE.'/new-year-offer')->assertSee('not running now');
    }
}
