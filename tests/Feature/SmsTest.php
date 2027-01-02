<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SmsBlock;
use App\Models\SmsCampaign;
use App\Models\SmsGateway;
use App\Models\SmsGroup;
use App\Models\SmsMessage;
use App\Models\SmsSenderId;
use App\Models\SmsTransaction;
use App\Models\User;
use App\Services\Billing;
use App\Services\Sms\MessageParts;
use App\Services\Sms\PhoneNumber;
use App\Services\Sms\SmsDispatcher;
use App\Services\Sms\SmsMoney;
use App\Services\Sms\SmsWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmsTest extends TestCase
{
    use RefreshDatabase;

    private const ALPHA_SEND = 'https://api.sms.net.bd/sendsms';

    private User $client;

    private SmsGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->travelTo('2026-12-26 12:00:00');
        Setting::put(['sms_enabled' => '1', 'company_email' => 'boss@test.com', 'sms_rate_client' => '1', 'sms_rate_client_masking' => '2', 'sms_rate_reseller' => '1', 'sms_rate_reseller_masking' => '2']);
        $this->client = $this->makeUser('Rahim');
        $this->gateway = SmsGateway::create(['name' => 'Alpha', 'driver' => 'alpha', 'config' => ['api_key' => 'SECRET'], 'is_default' => true, 'active' => true]);
    }

    private function makeUser(string $name, int $taka = 0, array $attributes = []): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill($attributes)->save();
        if ($taka) {
            app(SmsWallet::class)->change($user, SmsMoney::toUnits($taka), 'adjust', 'test');
        }

        return $user->fresh();
    }

    private function fund(int $taka): void
    {
        app(SmsWallet::class)->change($this->client, SmsMoney::toUnits($taka), 'adjust', 'test');
    }

    private function send(array $data = []): TestResponse
    {
        return $this->actingAs($this->client)->post(route('client.sms.send'), $data + [
            'token' => (string) Str::uuid(), 'type' => 'transactional', 'numbers' => '01711111111', 'message' => 'Hello',
        ]);
    }

    private function assertBalance(float $taka, User $user): void
    {
        $this->assertSame(SmsMoney::toUnits($taka), $user->fresh()->sms_balance);
    }

    private function fakeAlpha(array $answer = ['error' => 0, 'msg' => 'ok', 'data' => ['request_id' => 77]]): void
    {
        Http::fake([self::ALPHA_SEND => Http::response($answer)]);
    }

    /** @return string of $count different numbers */
    private function numbers(int $count): string
    {
        return implode("\n", array_map(fn (int $i) => '0171'.str_pad((string) $i, 7, '0', STR_PAD_LEFT), range(1, $count)));
    }

    #[DataProvider('phoneNumbers')]
    public function test_phone_numbers_are_normalized(string $raw, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($raw));
    }

    public static function phoneNumbers(): array
    {
        return [
            'local' => ['01712-345678', '8801712345678'],
            'international' => ['+880 1712 345678', '8801712345678'],
            'excel dropped the zero' => ['1712345678', '8801712345678'],
            'bangla digits' => ['০১৭১২৩৪৫৬৭৮', '8801712345678'],
            'too short' => ['0171234567', null],
            'not a mobile' => ['01212345678', null],
        ];
    }

    #[DataProvider('messageLengths')]
    public function test_message_parts(string $text, int $parts): void
    {
        $this->assertSame($parts, MessageParts::count($text));
    }

    public static function messageLengths(): array
    {
        return [
            'english one' => [str_repeat('a', 160), 1],
            'english two' => [str_repeat('a', 161), 2],
            'english three' => [str_repeat('a', 307), 3],
            'bracket counts double' => [str_repeat('a', 159).'[', 2],
            'bangla one' => [str_repeat('ক', 70), 1],
            'bangla two' => [str_repeat('ক', 71), 2],
            'emoji counts double' => [str_repeat('ক', 69).'😀', 2],
        ];
    }

    public function test_paid_topup_invoice_adds_money_once(): void
    {
        $this->actingAs($this->client)->post(route('client.sms.topup.store'), ['amount' => 50])->assertSessionHasErrors('amount');
        $this->actingAs($this->client)->post(route('client.sms.topup.store'), ['amount' => 500])->assertRedirect();
        $this->actingAs($this->client)->post(route('client.sms.topup.store'), ['amount' => 500]);
        $invoice = Invoice::sole();
        $this->assertSame(0, $this->client->fresh()->sms_balance);

        app(Billing::class)->markInvoicePaid($invoice);
        app(Billing::class)->markInvoicePaid($invoice);

        $this->assertBalance(500, $this->client);
    }

    public function test_paid_manual_invoice_adds_only_its_bulk_sms_lines_once(): void
    {
        $this->actingAs($this->admin())->post(route('admin.invoices.store'), ['user_id' => $this->client->id, 'due_date' => '2026-12-30', 'items' => [
            ['description' => 'Bulk SMS', 'quantity' => '2500', 'rate' => '0.40', 'sms_topup' => '1'],
            ['description' => 'Bulk SMS setup', 'rate' => 300],
        ]])->assertSessionHasNoErrors();
        $invoice = Invoice::sole();
        $pay = fn (int $amount) => $this->post(route('admin.invoices.pay', $invoice), ['amount' => $amount, 'method' => 'Cash']);

        $pay(500);
        $this->assertBalance(0, $this->client);
        $pay(800);
        $this->assertBalance(1000, $this->client);
        $pay(1300)->assertStatus(422);
        app(Billing::class)->markInvoicePaid($invoice);

        $this->assertBalance(1000, $this->client);
        $this->assertSame(1, SmsTransaction::where('user_id', $this->client->id)->count());
    }

    public function test_sms_product_adds_the_discounted_price_on_order_and_renewal(): void
    {
        $product = Product::create(['name' => 'SMS 500', 'type' => Product::SMS, 'price_monthly' => 500, 'setup_fee' => 100, 'requires_domain' => false, 'active' => true]);
        $coupon = Coupon::factory()->create(['type' => 'percent', 'value' => 20, 'applies_to' => 'all', 'recurring' => true]);
        $billing = app(Billing::class);

        $billing->markInvoicePaid($billing->placeOrder($this->client, $product, 'monthly', null, $coupon));
        $this->assertBalance(400, $this->client);

        $this->travelTo('2027-01-26 12:00:00');
        $billing->runDaily();
        $billing->markInvoicePaid(Invoice::latest('id')->first());
        $this->assertBalance(800, $this->client);
    }

    public function test_free_sms_order_adds_nothing(): void
    {
        $product = Product::create(['name' => 'SMS 500', 'type' => Product::SMS, 'price_monthly' => 500, 'requires_domain' => false, 'active' => true]);
        $coupon = Coupon::factory()->create(['type' => 'percent', 'value' => 100, 'applies_to' => 'all']);

        $invoice = app(Billing::class)->placeOrder($this->client, $product, 'monthly', null, $coupon);

        $this->assertSame('paid', $invoice->status);
        $this->assertBalance(0, $this->client);
    }

    /** @param  array<string, mixed>  $attributes */
    private function pack(array $attributes = []): Product
    {
        return Product::create($attributes + ['name' => 'Super Pack', 'type' => Product::SMS, 'price_once' => 125000, 'sms_rate' => 0.25, 'sms_validity' => '3 Years (Carry Forward)', 'description' => 'No Hidden Charge: All Included', 'requires_domain' => false, 'active' => true]);
    }

    public function test_admin_creates_a_package_and_the_store_shows_its_card(): void
    {
        $form = ['name' => 'Super Pack', 'type' => 'sms', 'price_once' => '125000', 'sms_rate' => '0.25', 'sms_masking' => '0', 'sms_validity' => '3 Years (Carry Forward)', 'description' => 'No Hidden Charge: All Included', 'active' => '1'];
        $this->actingAs($this->admin())->post(route('admin.products.store'), ['sms_rate' => ''] + $form)->assertSessionHasErrors('sms_rate');
        $this->actingAs($this->admin())->post(route('admin.products.store'), $form)->assertRedirect(route('admin.products'));
        $this->actingAs($this->admin())->get(route('admin.products'))->assertOk()->assertSee('500,000 SMS');

        $this->actingAs($this->client)->get(route('home'))->assertOk()->assertSeeInOrder(['Super Pack', 'non-masking', '0.25', '/sms', '125,000', '500,000', '3 Years (Carry Forward)', 'No Hidden Charge', 'All Included']);
        $this->get(route('client.sms.topup'))->assertOk()->assertSee('কত টাকা যোগ করবেন')->assertDontSee('Super Pack');
    }

    public function test_store_groups_products_under_headings(): void
    {
        $this->actingAs($this->client)->get(route('home'))->assertOk()->assertDontSee('Hosting প্যাকেজ')->assertSee('এখনো কোনো প্রোডাক্ট নেই');

        $this->pack();
        Product::create(['name' => 'Shop Site', 'type' => 'website', 'price_yearly' => 9000, 'active' => true]);
        Product::create(['name' => 'Basic Plan', 'type' => Product::HOSTING, 'price_monthly' => 200, 'active' => true]);

        $this->get(route('home'))->assertOk()->assertSeeInOrder(['Hosting প্যাকেজ', 'Basic Plan', 'Bulk SMS প্যাকেজ', 'Super Pack', 'অন্যান্য সার্ভিস', 'Shop Site'])
            ->assertSee(route('packages', 'hosting'))->assertSee(route('packages', 'bulk-sms'));
        auth()->logout();
        $this->get('/hosting')->assertOk()->assertSee('Basic Plan')->assertDontSee('Super Pack')->assertDontSee('Shop Site');
        $this->get('/bulk-sms')->assertOk()->assertSee('Super Pack')->assertDontSee('Basic Plan')->assertDontSee('Shop Site');
        $this->get('/unknown')->assertNotFound();
    }

    public function test_paid_package_adds_the_money_once_and_gives_its_rate(): void
    {
        $pack = $this->pack();
        $this->actingAs($this->client)->get(route('client.order', $pack))->assertOk();
        $this->post(route('client.order.store', $pack), ['billing_cycle' => 'once'])->assertRedirect(route('client.invoices.show', $invoice = Invoice::sole()));
        $this->assertDatabaseCount('services', 0);
        $this->assertNull($this->client->fresh()->sms_rate);
        $this->assertNotSame($invoice->id, app(Billing::class)->orderSmsTopup($this->client, 125000)->id);

        $pack->update(['sms_rate' => 0.9]);
        app(Billing::class)->markInvoicePaid($invoice);
        app(Billing::class)->markInvoicePaid($invoice->fresh());

        $this->assertBalance(125000, $this->client);
        $this->assertSame([SmsMoney::toUnits('0.25'), null], [$this->client->fresh()->sms_rate, $this->client->fresh()->sms_masking_rate]);
    }

    public function test_package_never_raises_a_rate_and_masking_has_its_own(): void
    {
        $this->client->forceFill(['sms_rate' => SmsMoney::toUnits('0.2')])->save();
        $billing = app(Billing::class);

        $billing->markInvoicePaid($billing->placeOrder($this->client, $this->pack(), 'once', null));
        $billing->markInvoicePaid($billing->placeOrder($this->client, $this->pack(['sms_rate' => 0.6, 'sms_masking' => true]), 'once', null));

        $this->assertSame([SmsMoney::toUnits('0.2'), SmsMoney::toUnits('0.6')], [$this->client->fresh()->sms_rate, $this->client->fresh()->sms_masking_rate]);
    }

    public function test_admin_orders_a_package_but_a_resellers_client_cannot_have_one(): void
    {
        $pack = $this->pack();
        $order = fn (User $user) => $this->actingAs($this->admin())->post(route('admin.clients.services.store', $user), ['product_id' => $pack->id, 'billing_cycle' => 'monthly']);
        $order($this->client)->assertSessionHas('ok');

        $reseller = $this->makeUser('Reseller', 0, ['sms_role' => 'reseller']);
        $child = $this->makeUser('Child', 0, ['sms_parent_id' => $reseller->id]);
        $order($child)->assertSessionHas('err');
        $this->actingAs($child)->get(route('home'))->assertOk()->assertDontSee('Super Pack');
        $this->actingAs($child)->post(route('client.order.store', $pack), ['billing_cycle' => 'once'])->assertNotFound();
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_topup_does_not_reuse_an_invoice_with_other_lines(): void
    {
        $billing = app(Billing::class);
        $mixed = $billing->createInvoice($this->client, [
            ['description' => 'Hosting', 'amount' => 400],
            ['description' => 'Bulk SMS', 'amount' => 100, 'sms_topup' => true],
        ], today());

        $this->assertNotSame($mixed->id, $billing->orderSmsTopup($this->client, 500)->id);
    }

    public function test_admin_adds_and_takes_money(): void
    {
        $change = fn (string $amount, string $direction) => $this->actingAs($this->admin())->post(route('admin.sms.customers.balance', $this->client), ['amount' => $amount, 'direction' => $direction]);

        $change('100.50', 'add')->assertSessionHas('ok');
        $change('0.50', 'take')->assertSessionHas('ok');
        $change('101', 'take')->assertSessionHas('err');

        $this->assertBalance(100, $this->client);
    }

    public function test_cost_follows_the_rate_length_and_own_rate(): void
    {
        $this->fakeAlpha();
        $this->fund(10);
        Setting::put(['sms_rate_client' => '0.375']);

        $this->send(['message' => str_repeat('ক', 71)]);
        $this->assertBalance(9.25, $this->client);

        $this->actingAs($this->admin())->post(route('admin.sms.customers.update', $this->client), ['sms_role' => 'client', 'rate_mode' => 'own', 'sms_rate' => '0.25'])->assertSessionHasNoErrors();
        $this->client->refresh();
        $this->send();
        $this->assertBalance(9, $this->client);

        $this->actingAs($this->admin())->post(route('admin.sms.customers.update', $this->client), ['sms_role' => 'client', 'rate_mode' => 'own', 'sms_rate' => ''])->assertSessionHasErrors('sms_rate');
        $this->actingAs($this->admin())->post(route('admin.sms.customers.update', $this->client), ['sms_role' => 'client', 'rate_mode' => 'default', 'sms_rate' => '0.25'])->assertSessionHasNoErrors();
        $this->assertNull($this->client->fresh()->sms_rate);
    }

    public function test_nothing_is_sent_before_a_rate_is_set(): void
    {
        $this->fund(10);
        Setting::put(['sms_rate_client' => null]);

        $this->send()->assertSessionHas('err');

        $this->assertSame(0, SmsCampaign::count());
        $this->assertBalance(10, $this->client);
    }

    public function test_reseller_earns_the_difference_only_on_used_sms(): void
    {
        Http::fake([self::ALPHA_SEND => fn (Request $r) => Http::response($r['to'] === '8801711111111' ? ['error' => 0, 'data' => ['request_id' => 1]] : ['error' => 416, 'msg' => 'bad'])]);
        $reseller = $this->makeUser('Seller', 100, ['sms_role' => 'reseller', 'sms_rate' => SmsMoney::toUnits(0.6)]);
        $this->client->forceFill(['sms_parent_id' => $reseller->id, 'sms_rate' => SmsMoney::toUnits(0.9)])->save();
        $this->fund(10);

        $this->send(['numbers' => '01711111111,01811111111']);

        $this->assertBalance(9.1, $this->client);
        $this->assertBalance(100.3, $reseller);

        $reseller->forceFill(['sms_rate' => SmsMoney::toUnits(2)])->save(); // now above the client's own rate
        $this->client->refresh();
        $this->send();
        $this->assertBalance(7.1, $this->client);
        $this->assertBalance(100.3, $reseller);
    }

    public function test_small_send_goes_out_at_once_with_names_and_charges_the_balance(): void
    {
        $this->fakeAlpha();
        $this->fund(10);

        $file = UploadedFile::fake()->createWithContent('list.csv', "01711111111, Karim\n");
        $this->send(['numbers' => "+8801811111111, Rahim\n01711111111\n0123", 'file' => $file, 'message' => 'Hi {name}'])->assertRedirect()->assertSessionHasNoErrors();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['to'] === '8801711111111' && $r['msg'] === 'Hi Karim');
        Http::assertSent(fn (Request $r) => $r['to'] === '8801811111111' && $r['msg'] === 'Hi');
        $this->assertBalance(8, $this->client);
        $this->assertSame('completed', SmsCampaign::sole()->status);
        $this->assertSame(['sent'], SmsMessage::distinct()->pluck('status')->all());
    }

    public function test_the_number_box_takes_at_most_fifty_numbers_but_a_file_can_hold_more(): void
    {
        $this->fakeAlpha();
        $this->fund(200);

        $this->send(['numbers' => $this->numbers(51)])->assertSessionHas('err')->assertSessionHasInput('numbers');
        $this->assertSame(0, SmsCampaign::count());

        $this->send(['numbers' => $this->numbers(50)."\n01710000001"])->assertSessionMissing('err');
        $this->send(['numbers' => '', 'file' => UploadedFile::fake()->createWithContent('list.csv', $this->numbers(51))])->assertSessionMissing('err');
        $this->assertSame([50, 51], SmsCampaign::orderBy('id')->pluck('total')->all());
    }

    public function test_send_is_refused_without_enough_balance(): void
    {
        $this->fund(1);

        $this->send(['numbers' => '01711111111,01811111111'])->assertSessionHas('err');

        $this->assertBalance(1, $this->client);
        $this->assertSame(0, SmsCampaign::count());
    }

    public function test_double_submit_sends_once(): void
    {
        $this->fakeAlpha();
        $this->fund(10);
        $token = (string) Str::uuid();

        $this->send(['token' => $token]);
        $this->send(['token' => $token]);

        Http::assertSentCount(1);
        $this->assertBalance(9, $this->client);
    }

    public function test_rejected_message_is_refunded(): void
    {
        $this->fakeAlpha(['error' => 416, 'msg' => 'No valid number found']);
        $this->fund(5);

        $this->send();

        $this->assertSame('failed', SmsMessage::sole()->status);
        $this->assertBalance(5, $this->client);
    }

    public function test_message_without_an_answer_is_neither_resent_nor_refunded(): void
    {
        $attempts = 0;
        Http::fake([self::ALPHA_SEND => function () use (&$attempts) {
            $attempts++;

            return Http::failedConnection('cURL error 28: Operation timed out');
        }]);
        $this->fund(5);

        $this->send();
        app(SmsDispatcher::class)->run(2);

        $this->assertSame(1, $attempts);
        $this->assertSame('unknown', SmsMessage::sole()->status);
        $this->assertBalance(4, $this->client);
    }

    public function test_empty_gateway_account_pauses_sending_and_keeps_the_queue(): void
    {
        Http::fake([self::ALPHA_SEND => Http::sequence()->push(['error' => 417, 'msg' => 'Insufficient balance'])->push(['error' => 0, 'data' => ['request_id' => 1]])]);
        $this->fund(5);

        $this->send();
        $this->assertSame('queued', SmsMessage::sole()->status);
        $this->assertNotNull($this->gateway->fresh()->paused_reason);
        app(SmsDispatcher::class)->run(2);
        Http::assertSentCount(1);

        $this->actingAs($this->admin())->post(route('admin.sms.gateways.resume', $this->gateway));
        $this->artisan('sms:send')->assertSuccessful();

        $this->assertSame('sent', SmsMessage::sole()->status);
        $this->assertBalance(4, $this->client);
    }

    public function test_large_campaign_is_sent_by_cron(): void
    {
        $this->fakeAlpha();
        $this->fund(100);

        $this->send(['numbers' => $this->numbers(45)]);
        Http::assertNothingSent();
        $this->artisan('sms:send')->assertSuccessful();

        Http::assertSentCount(45);
        $this->assertSame('completed', SmsCampaign::sole()->status);
    }

    public function test_scheduled_campaign_waits_and_can_be_cancelled_with_refund(): void
    {
        $this->fakeAlpha();
        $this->fund(10);
        $this->send(['scheduled_at' => '2026-12-26 15:00', 'name' => 'Later']);
        $this->send(['scheduled_at' => '2026-12-26 15:00', 'name' => 'Never']);

        $this->artisan('sms:send');
        Http::assertNothingSent();
        $this->actingAs($this->client)->post(route('client.sms.campaigns.cancel', SmsCampaign::firstWhere('name', 'Never')))->assertSessionHas('ok');
        $this->assertBalance(9, $this->client);

        $this->travelTo('2026-12-26 15:01:00');
        $this->artisan('sms:send');
        Http::assertSentCount(1);
        $this->assertSame('completed', SmsCampaign::firstWhere('name', 'Later')->status);
    }

    public function test_promotional_sms_waits_for_the_allowed_hours(): void
    {
        $this->fakeAlpha();
        $this->fund(10);
        $this->travelTo('2026-12-26 22:30:00');

        $this->send(['type' => 'promotional']);
        $this->artisan('sms:send');
        Http::assertNothingSent();

        $this->travelTo('2026-12-27 09:00:00');
        $this->artisan('sms:send');
        Http::assertSentCount(1);
    }

    public function test_only_own_approved_sender_ids_work_and_brand_names_cost_more(): void
    {
        $this->fakeAlpha();
        $this->fund(10);
        SmsSenderId::create(['user_id' => $this->client->id, 'sender' => 'RAHIM', 'status' => 'pending']);
        SmsSenderId::create(['user_id' => $this->makeUser('Other')->id, 'sender' => 'OTHER', 'status' => 'approved']);

        $this->send(['sender' => 'RAHIM'])->assertSessionHas('err');
        $this->send(['sender' => 'OTHER'])->assertSessionHas('err');
        $this->actingAs($this->admin())->post(route('admin.sms.senders.update', SmsSenderId::firstWhere('sender', 'RAHIM')), ['status' => 'approved'])->assertSessionHas('ok');
        $this->send(['sender' => 'RAHIM'])->assertSessionHas('ok');

        Http::assertSent(fn (Request $r) => $r['sender_id'] === 'RAHIM');
        $this->assertBalance(8, $this->client);
    }

    public function test_blocked_numbers_and_words_are_refused(): void
    {
        $this->fund(10);
        Setting::put(['sms_blocked_words' => 'casino, জুয়া']);
        SmsBlock::create(['user_id' => null, 'phone' => '8801711111111']);
        SmsBlock::create(['user_id' => $this->client->id, 'phone' => '8801811111111']);

        $this->send(['numbers' => '01711111111,01811111111'])->assertSessionHas('err');
        $this->send(['numbers' => '01911111111', 'message' => 'Best CASINO'])->assertSessionHas('err');

        $this->assertSame(0, SmsCampaign::count());
    }

    public function test_group_import_and_send_to_group(): void
    {
        $this->fakeAlpha();
        $this->fund(10);
        $this->actingAs($this->client)->post(route('client.sms.groups.store'), ['name' => 'VIP']);
        $group = SmsGroup::sole();
        $csv = UploadedFile::fake()->createWithContent('list.csv', "\xEF\xBB\xBFname,phone\nKarim,1711111111\nSalma,01811111111\n");

        $this->actingAs($this->client)->post(route('client.sms.groups.import', $group), ['file' => $csv])->assertSessionHas('ok');
        $this->actingAs($this->client)->post(route('client.sms.groups.import', $group), ['numbers' => '01711111111']);
        $this->send(['numbers' => '', 'groups' => [$group->id], 'message' => 'Dear {name}'])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['Dear Karim', 'Dear Salma'], SmsMessage::pluck('body')->all());
    }

    public function test_reseller_moves_money_to_and_from_own_clients_only(): void
    {
        $reseller = $this->makeUser('Seller', 100, ['sms_role' => 'reseller']);
        $this->actingAs($reseller)->post(route('client.sms.reseller.store'), ['name' => 'Shop', 'email' => 'shop@test.com', 'phone' => '01711111111', 'password' => 'password123', 'sms_rate' => '0.5'])->assertSessionHasErrors('sms_rate');
        $this->actingAs($reseller)->post(route('client.sms.reseller.store'), ['name' => 'Shop', 'email' => 'shop@test.com', 'phone' => '01711111111', 'password' => 'password123', 'sms_rate' => '1.5'])->assertSessionHasNoErrors();
        $shop = User::firstWhere('email', 'shop@test.com');

        $transfer = fn (User $to, int $amount, string $direction) => $this->actingAs($reseller->fresh())->post(route('client.sms.reseller.transfer', $to), ['amount' => $amount, 'direction' => $direction]);
        $transfer($shop, 60, 'give')->assertSessionHas('ok');
        $transfer($shop, 50, 'give')->assertSessionHas('err');
        $transfer($shop, 61, 'take')->assertSessionHas('err');
        $transfer($shop, 10, 'take')->assertSessionHas('ok');
        $transfer($this->client, 1, 'give')->assertNotFound();

        $this->assertBalance(50, $reseller);
        $this->assertBalance(50, $shop);
        $this->assertSame(SmsMoney::toUnits(100), (int) SmsTransaction::sum('amount'));
        $this->actingAs($shop)->get(route('client.sms.reseller'))->assertNotFound();
        $this->actingAs($reseller->fresh())->get(route('client.sms.reseller.show', $shop))->assertOk();
    }

    public function test_client_stops_when_their_reseller_is_disabled(): void
    {
        $reseller = $this->makeUser('Seller', 0, ['sms_role' => 'reseller', 'sms_active' => false]);
        $this->fund(5);
        $this->client->forceFill(['sms_parent_id' => $reseller->id])->save();

        $this->send()->assertSessionHas('err');

        $this->assertSame(0, SmsCampaign::count());
    }

    public function test_clients_cannot_open_each_others_records(): void
    {
        $this->fund(5);
        $this->send(['scheduled_at' => '2026-12-26 15:00']);
        $campaign = SmsCampaign::sole();
        $group = SmsGroup::create(['user_id' => $this->client->id, 'name' => 'Mine']);
        $other = $this->makeUser('Other', 5);

        $this->actingAs($other)->get(route('client.sms.campaigns.show', $campaign))->assertNotFound();
        $this->actingAs($other)->get(route('client.sms.campaigns.export', $campaign))->assertNotFound();
        $this->actingAs($other)->post(route('client.sms.campaigns.cancel', $campaign))->assertNotFound();
        $this->actingAs($other)->get(route('client.sms.groups.show', $group))->assertNotFound();
        $this->actingAs($other)->post(route('client.sms.send'), ['token' => (string) Str::uuid(), 'type' => 'transactional', 'groups' => [$group->id], 'message' => 'x'])->assertSessionHasErrors('groups.0');
        $this->actingAs($other)->get(route('admin.sms.index'))->assertForbidden();
    }

    public function test_api_sends_reports_and_checks_the_key(): void
    {
        $this->fakeAlpha();
        $this->fund(5);
        $this->actingAs($this->client)->post(route('client.sms.api.key'))->assertSessionHas('ok');
        $key = $this->client->fresh()->sms_api_key;
        $this->assertNotSame($key, $this->client->fresh()->getRawOriginal('sms_api_key'));
        foreach (range(1, 2) as $visit) {
            $this->actingAs($this->client->fresh())->get(route('client.sms.api'))->assertOk()->assertSee($key);
        }
        auth()->logout();

        $this->postJson(route('api.sms.send'), ['to' => '01711111111', 'message' => 'x'])->assertUnauthorized();
        $this->postJson(route('api.sms.send').'?api_key='.$key, ['to' => '01711111111', 'message' => 'x'])->assertUnauthorized();
        $id = $this->withToken($key)->postJson(route('api.sms.send'), ['to' => ['01711111111', '01811111111'], 'message' => 'OTP 1234'])
            ->assertOk()->assertJson(['success' => true, 'recipients' => 2, 'cost' => 2, 'balance' => 3])->json('id');
        $this->withToken($key)->getJson(route('api.sms.report', $id))->assertOk()->assertJsonPath('messages.0.status', 'sent');
        $this->withToken($key)->postJson(route('api.sms.send'), ['to' => 'abc', 'message' => 'x'])->assertUnprocessable();

        Setting::put(['sms_enabled' => '0']);
        $this->withToken($key)->getJson(route('api.sms.balance'))->assertForbidden();
    }

    public function test_one_link_api_sends_by_get_and_post(): void
    {
        $this->fakeAlpha();
        $this->fund(5);
        $this->client->forceFill(['sms_api_key_hash' => hash('sha256', 'ds_key')])->save();
        $query = ['apikey' => 'ds_key', 'msisdn' => '01711111111', 'smstext' => 'OTP 1234'];
        $link = fn (array $change = []): string => route('sms.link', $change + $query);

        $this->get($link(['apikey' => 'wrong']))->assertUnauthorized();
        $this->get($link(['smstext' => '']))->assertUnprocessable()->assertJsonValidationErrors('smstext');
        $this->get($link(['sender' => 'NOTMINE']))->assertUnprocessable()->assertJson(['success' => false]);
        $this->head($link())->assertStatus(405);
        $this->assertSame(0, SmsCampaign::count());

        $this->get($link(['msisdn' => '01711111111,01811111111']))->assertOk()->assertJson(['success' => true, 'recipients' => 2, 'cost' => 2, 'balance' => 3]);
        $this->post(route('sms.link'), $query)->assertOk()->assertJson(['success' => true, 'recipients' => 1, 'balance' => 2]);
        $this->assertSame(['OTP 1234', 'OTP 1234'], SmsCampaign::pluck('message')->all());
    }

    public function test_menu_is_hidden_from_clients_until_enabled(): void
    {
        Setting::put(['sms_enabled' => '0']);

        $this->actingAs($this->client)->get(route('client.sms.index'))->assertNotFound();
        $this->actingAs($this->client)->get(route('client.dashboard'))->assertOk()->assertDontSee('BULK SMS');
        $this->actingAs($this->admin())->get(route('client.sms.index'))->assertOk();
    }

    public function test_admin_gives_or_hides_the_menu_per_client(): void
    {
        $key = 'sms_test_key';
        $this->client->forceFill(['sms_api_key_hash' => hash('sha256', $key)])->save();
        $other = $this->makeUser('Other', 0);
        Setting::put(['sms_enabled' => '0']);

        $this->actingAs($this->admin())->post(route('admin.sms.customers.menu', $this->client), ['menu' => 'on'])->assertSessionHas('ok');
        $this->actingAs($this->client->fresh())->get(route('client.sms.index'))->assertOk();
        $this->actingAs($other)->get(route('client.sms.index'))->assertNotFound();

        Setting::put(['sms_enabled' => '1']);
        $this->actingAs($this->admin())->post(route('admin.sms.customers.menu', $this->client), ['menu' => 'off'])->assertSessionHas('ok');
        $this->actingAs($this->client->fresh())->get(route('client.dashboard'))->assertOk()->assertDontSee(route('client.sms.index'));
        $this->actingAs($this->client->fresh())->get(route('client.sms.index'))->assertNotFound();
        $this->withToken($key)->getJson(route('api.sms.balance'))->assertForbidden();
        $this->actingAs($other)->get(route('client.sms.index'))->assertOk();
    }

    public function test_clients_of_a_reseller_follow_the_resellers_menu(): void
    {
        Setting::put(['sms_enabled' => '0']);
        $reseller = $this->makeUser('Seller', 0, ['sms_role' => 'reseller', 'sms_menu' => true]);
        $this->client->forceFill(['sms_parent_id' => $reseller->id])->save();

        $this->assertTrue($this->client->fresh()->hasSmsMenu());
    }

    public function test_admin_adds_and_refunds_balance(): void
    {
        $url = route('admin.sms.customers.balance', $this->client);

        $this->actingAs($this->admin())->post($url, ['amount' => 500, 'direction' => 'add'])->assertSessionHas('ok');
        $this->actingAs($this->admin())->post($url, ['amount' => 200, 'direction' => 'take'])->assertSessionHas('ok');
        $this->actingAs($this->admin())->post($url, ['amount' => 301, 'direction' => 'take'])->assertSessionHas('err');

        $this->assertBalance(300, $this->client);
        $this->assertSame(['ব্যালান্স যোগ', 'ব্যালান্স রিফান্ড'], SmsTransaction::orderBy('id')->pluck('description')->all());
    }

    public function test_admin_sets_up_gateway_with_only_key_senders_and_pasted_url(): void
    {
        Http::fake(['https://smsapi.fastsmsbd.com/*' => Http::response(['response' => [['status' => 0, 'id' => 296334, 'msisdn' => '8801711111111']]])]);
        $this->fund(5);
        $store = route('admin.sms.gateways.store');
        $form = ['api_key' => 'MYKEY', 'senders' => "+8809640910920\n8809640910921, DHAKA SOFT", 'url' => 'https://smsapi.fastsmsbd.com/smsapiv3?apikey=(APIKEY)&sender=(Approved Sender ID)&msisdn=(CONTACT NUMBER)&smstext=(Message Content)'];

        $this->actingAs($this->admin())->post($store, ['api_key' => ''] + $form)->assertSessionHasErrors('api_key');
        $this->actingAs($this->admin())->post($store, ['senders' => ''] + $form)->assertSessionHasErrors('senders');
        $this->actingAs($this->admin())->post($store, ['url' => 'https://unknown.example.com/send'] + $form)->assertSessionHasErrors('url');
        $this->actingAs($this->admin())->post($store, $form)->assertRedirect(route('admin.sms.gateways'));

        $gateway = SmsGateway::default();
        $this->assertSame(['smsapiv3', 'FastSMSBD', '8809640910920'], [$gateway->driver, $gateway->name, $gateway->default_sender]);
        $this->assertSame(['8809640910920', '8809640910921', 'DHAKA SOFT'], $gateway->senderIds());
        $this->assertSame('https://smsapi.fastsmsbd.com/smsapiv3', $gateway->config['url']);
        $this->actingAs($this->admin())->get(route('admin.sms.gateways.edit', $gateway))->assertOk()->assertDontSee('MYKEY');
        $this->actingAs($this->admin())->post(route('admin.sms.gateways.update', $gateway), ['api_key' => '', 'active' => 1, 'is_default' => 1] + $form)->assertSessionHasNoErrors();

        $this->send(['message' => 'বাংলা', 'sender' => '8809640910921']);
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r->data() === ['apikey' => 'MYKEY', 'sender' => '8809640910921', 'msisdn' => '8801711111111', 'smstext' => 'বাংলা', 'smsformat' => 8]);
        $this->assertSame(['sent', '296334'], [SmsMessage::sole()->status, SmsMessage::sole()->reference]);
        $this->actingAs($this->client)->get(route('client.sms.compose'))->assertSeeInOrder(['8809640910920</option>', '8809640910921</option>'], false)->assertDontSee('সাধারণ নম্বর থেকে')->assertDontSee('DHAKA SOFT</option>', false);
        $gateway->update(['default_sender' => '8809640910921']);
        $this->get(route('client.sms.compose'))->assertSeeInOrder(['8809640910921</option>', '8809640910920</option>'], false);
        $gateway->update(['default_sender' => 'DHAKA SOFT']); // a brand the client cannot pick by name
        $this->get(route('client.sms.compose'))->assertSee('সাধারণ নম্বর থেকে');
        $this->send(['sender' => 'DHAKA SOFT'])->assertSessionHas('err');
    }

    public function test_changing_the_gateway_company_asks_for_a_new_key(): void
    {
        $edit = ['senders' => '8809617000000', 'url' => 'https://bulksmsbd.net/api/smsapi', 'active' => 1, 'is_default' => 1];

        $this->actingAs($this->admin())->post(route('admin.sms.gateways.update', $this->gateway), $edit)->assertSessionHasErrors('api_key');
        $this->actingAs($this->admin())->post(route('admin.sms.gateways.update', $this->gateway), ['api_key' => 'NEW'] + $edit)->assertSessionHasNoErrors();

        $this->assertSame(['bulksmsbd', 'NEW'], [$this->gateway->fresh()->driver, $this->gateway->fresh()->config['api_key']]);
    }

    public function test_smsapiv3_answers_are_understood(): void
    {
        $answers = [0 => 'sent', 106 => 'halt', 1000 => 'halt', 102 => 'failed', 105 => 'failed', 3300 => 'unknown', 999 => 'unknown'];
        $sequence = Http::sequence();
        foreach (array_keys($answers) as $code) {
            $sequence->push(['response' => [['status' => $code, 'id' => 1, 'msisdn' => '8801711111111']]]);
        }
        Http::fake(['*' => $sequence->push('<html>busy</html>', 200)]);
        $driver = (new SmsGateway(['driver' => 'smsapiv3', 'config' => ['api_key' => 'K']]))->driver();

        $statuses = array_map(fn () => $driver->send([['phone' => '8801711111111', 'body' => 'Hello']], '8809640910920')[0]->status, range(0, count($answers)));

        $this->assertSame([...array_values($answers), 'unknown'], $statuses);
        Http::assertSent(fn (Request $r) => ! isset($r['smsformat']));
    }

    public function test_gateway_set_up_field_by_field_still_sends_and_can_be_saved(): void
    {
        Http::fake(['https://sms.example.com/*' => Http::sequence()->push(['status' => 'success'])->push(['status' => 'error', 'key' => 'MYKEY'])]);
        $this->fund(5);
        $this->gateway->update(['name' => 'My API', 'driver' => 'custom', 'config' => ['api_key' => 'MYKEY', 'url' => 'https://sms.example.com/send', 'method' => 'JSON', 'params' => "token={api_key}\nto={to_local}\ntext={message}", 'success_text' => '"status": "success"']]);
        $this->actingAs($this->admin())->post(route('admin.sms.gateways.update', $this->gateway), ['senders' => '8809640910920', 'url' => 'https://sms.example.com/send', 'active' => 1, 'is_default' => 1])->assertSessionHasNoErrors();

        $this->send(['message' => 'বাংলা']);
        $this->send();

        Http::assertSent(fn (Request $r) => $r->isJson() && $r->data() === ['token' => 'MYKEY', 'to' => '01711111111', 'text' => 'বাংলা']);
        $this->assertSame(['sent', 'failed'], SmsMessage::orderBy('id')->pluck('status')->all());
        $this->assertStringNotContainsString('MYKEY', SmsMessage::latest('id')->first()->error);
    }

    public function test_bulksmsbd_answers_are_understood(): void
    {
        Http::fake(['https://bulksmsbd.net/api/smsapi' => Http::sequence()->push(['response_code' => 202, 'message_id' => 9])->push(['response_code' => 1001, 'error_message' => 'Invalid Number'])->push(['response_code' => 1007])]);
        $driver = (new SmsGateway(['driver' => 'bulksmsbd', 'config' => ['api_key' => 'K']]))->driver();

        $statuses = array_map(fn () => $driver->send([['phone' => '8801711111111', 'body' => 'x']], '8809617000000')[0]->status, range(1, 3));

        $this->assertSame(['sent', 'failed', 'halt'], $statuses);
        Http::assertSent(fn (Request $r) => $r['number'] === '8801711111111' && $r['senderid'] === '8809617000000');
    }

    public function test_demoted_reseller_releases_clients(): void
    {
        $reseller = $this->makeUser('Seller', 0, ['sms_role' => 'reseller']);
        $this->client->forceFill(['sms_parent_id' => $reseller->id])->save();

        $this->actingAs($this->admin())->post(route('admin.sms.customers.update', $reseller), ['sms_role' => 'client', 'rate_mode' => 'default'])->assertSessionHas('ok');

        $this->assertNull($this->client->fresh()->sms_parent_id);
    }

    public function test_reports_show_the_number_each_sms_went_to(): void
    {
        $this->fakeAlpha();
        $this->fund(5);
        $this->send(['numbers' => '01711111111']);
        $this->send(['numbers' => "01822222222\n01933333333\n01644444444"]);
        $pages = [[$this->client, route('client.sms.campaigns')], [$this->admin(), route('admin.sms.campaigns')]];

        foreach ($pages as [$user, $url]) {
            $this->actingAs($user)->get($url)->assertOk()
                ->assertSeeInOrder(['8801822222222', 'আরও 2টি নম্বর দেখুন', '8801711111111'])
                ->assertDontSee('8801933333333')->assertDontSee('আরও 0টি');
        }
    }

    public function test_every_sms_page_opens(): void
    {
        $this->fakeAlpha();
        $this->fund(5);
        $this->send();
        $campaign = SmsCampaign::sole();
        $admin = $this->admin();
        foreach (['index', 'compose', 'campaigns', 'groups', 'templates', 'senders', 'topup', 'api'] as $page) {
            $this->actingAs($this->client)->get(route("client.sms.{$page}"))->assertOk();
        }
        $this->actingAs($this->client)->get(route('client.sms.campaigns.show', $campaign))->assertOk();
        $this->assertStringContainsString('8801711111111', $this->actingAs($this->client)->get(route('client.sms.campaigns.export', $campaign))->streamedContent());
        foreach (['index', 'campaigns', 'customers', 'senders', 'gateways', 'gateways.create', 'blocks', 'settings'] as $page) {
            $this->actingAs($admin)->get(route("admin.sms.{$page}"))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.sms.campaigns.show', $campaign))->assertOk();
        $this->actingAs($admin)->get(route('admin.sms.customers.show', $this->client))->assertOk();
    }

    private function admin(): User
    {
        return User::firstWhere('role', 'admin') ?? User::factory()->create(['role' => 'admin']);
    }
}
