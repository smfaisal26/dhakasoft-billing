<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Services\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed();
        $this->client = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'phone' => '01711111111', 'password' => 'password123']);
        $this->product = Product::where('name', 'Business Hosting')->first();
        $this->product->update(['setup_fee' => 0]);
    }

    private function orderHosting(array $extra = []): TestResponse
    {
        return $this->actingAs($this->client)->post(route('client.order', $this->product), ['billing_cycle' => 'monthly', 'domain' => 'rahimshop.com'] + $extra);
    }

    public function test_percent_coupon_discounts_first_invoice_and_counts_use(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'EID20', 'value' => 20]);

        $this->orderHosting(['coupon' => 'eid20'])->assertRedirect();

        $invoice = Invoice::first();
        $price = (float) $this->product->price_monthly;
        $this->assertEquals(round($price * 0.8, 2), (float) $invoice->total);
        $this->assertSame(1, $coupon->fresh()->uses);
        $this->assertNull(Service::first()->coupon_id);
    }

    public function test_invalid_expired_or_used_up_coupons_are_refused(): void
    {
        Coupon::factory()->create(['code' => 'OLD', 'expires_at' => now()->subDay()]);
        Coupon::factory()->create(['code' => 'ONCE', 'max_uses' => 1, 'uses' => 1]);
        Coupon::factory()->create(['code' => 'DOMONLY', 'applies_to' => 'domain']);

        foreach (['NOPE', 'OLD', 'ONCE', 'DOMONLY'] as $code) {
            $this->orderHosting(['coupon' => $code])->assertSessionHasErrors('coupon');
        }
        $this->assertSame(0, Invoice::count());
    }

    public function test_recurring_coupon_discounts_renewals_and_free_invoice_is_paid(): void
    {
        Carbon::setTestNow('2026-01-01');
        $coupon = Coupon::factory()->recurring()->create(['code' => 'FREE', 'value' => 100]);

        $this->orderHosting(['coupon' => 'FREE'])->assertRedirect();
        $service = Service::first();
        $this->assertSame('paid', Invoice::first()->status);
        $this->assertSame('active', $service->status);
        $this->assertSame($coupon->id, $service->coupon_id);

        app(Billing::class)->runDaily(Carbon::parse('2026-01-28'));
        $renewal = Invoice::latest('id')->first();
        $this->assertNotSame(Invoice::first()->id, $renewal->id);
        $this->assertEquals(0, (float) $renewal->total);
        $this->assertSame('paid', $renewal->status);
    }

    public function test_fixed_coupon_on_domain_order_never_goes_below_zero(): void
    {
        Coupon::factory()->fixed(5000)->create(['code' => 'BIG', 'applies_to' => 'domain']);

        $this->actingAs($this->client)->post(route('client.domains.order'), ['domain' => 'rahimshop.com.bd', 'years' => 1, 'coupon' => 'BIG'])->assertRedirect();

        $invoice = Invoice::first();
        $this->assertEquals(0, (float) $invoice->total);
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(1, Domain::count());
    }

    public function test_admin_manages_coupons(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get(route('admin.coupons'))->assertOk();
        $this->actingAs($admin)->get(route('admin.coupons.create'))->assertOk();
        $this->actingAs($admin)->post(route('admin.coupons.store'), ['code' => 'new10', 'type' => 'percent', 'value' => 10, 'applies_to' => 'all', 'active' => 1])->assertRedirect(route('admin.coupons'));

        $coupon = Coupon::where('code', 'NEW10')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.coupons.edit', $coupon))->assertOk()->assertSee('NEW10');
        $this->actingAs($admin)->post(route('admin.coupons.store'), ['code' => 'BAD', 'type' => 'percent', 'value' => 150, 'applies_to' => 'all'])->assertSessionHasErrors('value');
        $this->actingAs($this->client)->get(route('client.order', $this->product))->assertSee('কুপন কোড');
        $this->actingAs($admin)->post(route('admin.coupons.delete', $coupon))->assertRedirect();
        $this->assertSame(0, Coupon::count());
    }
}
