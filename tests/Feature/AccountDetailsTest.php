<?php

namespace Tests\Feature;

use App\Models\SmsGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The email and SMS with the login that a client gets when the admin makes their account. */
class AccountDetailsTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://sms.example.com';

    private const GATEWAY = 'https://api.sms.net.bd/sendsms';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function createClient(array $data = []): TestResponse
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.clients.store'), $data + [
            'name' => 'রহিম', 'email' => 'rahim@test.com', 'phone' => '01711-111111', 'status' => 'active', 'password' => 'Secret#123',
        ])->assertSessionHasNoErrors();
    }

    private function makeGateway(): void
    {
        SmsGateway::create(['name' => 'Alpha', 'driver' => 'alpha', 'config' => ['api_key' => 'KEY'], 'default_sender' => '8809600000000', 'is_default' => true, 'active' => true]);
    }

    /** @return list<string> */
    private function mailTexts(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()->map(fn ($mail) => $mail->getOriginalMessage()->getTextBody())->all();
    }

    public function test_a_new_client_gets_the_login_by_email_and_sms(): void
    {
        $this->makeGateway();
        Http::fake([self::GATEWAY => Http::response(['error' => 0, 'data' => ['request_id' => 7]])]);

        $this->createClient()->assertSessionMissing('err')->assertSessionHas('ok', fn (string $text) => str_contains($text, 'ইমেইলে ও SMS-এ'));

        $mails = $this->mailTexts();
        $this->assertCount(1, $mails);
        foreach ([route('login'), 'rahim@test.com'] as $detail) {
            $this->assertStringContainsString($detail, $mails[0]);
        }
        $this->assertStringNotContainsString('Secret#123', $mails[0]);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r): bool => $r['to'] === '8801711111111' && $r['sender_id'] === '8809600000000'
            && str_contains($r['msg'], route('login')) && str_contains($r['msg'], 'rahim@test.com') && ! str_contains($r['msg'], 'Secret#123'));
    }

    public function test_nothing_is_sent_for_an_edit_or_an_inactive_client(): void
    {
        $this->makeGateway();
        $this->createClient(['status' => 'inactive']);
        $client = User::where('email', 'rahim@test.com')->sole();
        $this->post(route('admin.clients.update', $client), ['name' => 'Rahim', 'email' => 'rahim@test.com', 'phone' => '01711111111', 'status' => 'active', 'password' => 'Another#123'])->assertSessionHasNoErrors();

        $this->assertSame([], $this->mailTexts());
        Http::assertNothingSent();
    }

    public function test_a_client_without_a_mobile_number_gets_only_the_email(): void
    {
        $this->makeGateway();
        $this->createClient(['phone' => ''])->assertSessionMissing('err');

        $this->assertCount(1, $this->mailTexts());
        Http::assertNothingSent();
    }

    public function test_the_client_is_saved_and_the_admin_told_when_sending_fails(): void
    {
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('down'));

        $this->createClient()->assertSessionHas('err', fn (string $text) => str_contains($text, 'ইমেইল ও SMS'));

        $this->assertDatabaseHas('users', ['email' => 'rahim@test.com']);
    }

    public function test_the_billing_site_sends_the_sms_through_the_sms_site(): void
    {
        $this->makeGateway();
        config(['app.sms_url' => self::SITE, 'app.sms_notice_key' => 'SHARED']);
        Http::fake([self::SITE.'/api/v1/notice' => Http::sequence()->push(['success' => true])->push(['success' => false])]);

        $this->createClient()->assertSessionMissing('err');
        $this->createClient(['email' => 'karim@test.com'])->assertSessionHas('err');

        Http::assertSent(fn (Request $r): bool => $r->hasHeader('Authorization', 'Bearer SHARED') && $r['to'] === '8801711111111' && str_contains($r['message'], 'rahim@test.com') && ! str_contains($r['message'], 'Secret#123'));
    }

    public function test_the_sms_site_sends_only_for_the_shared_key(): void
    {
        $this->makeGateway();
        Http::fake([self::GATEWAY => Http::response(['error' => 0, 'data' => ['request_id' => 7]])]);
        $send = fn (string $key) => $this->withToken($key)->postJson('/api/v1/notice', ['to' => '01711111111', 'message' => 'Hi']);

        config(['app.sms_notice_key' => 'SHARED']);
        $send('SHARED')->assertNotFound();
        config(['app.sms_only' => true, 'app.sms_notice_key' => null]);
        $send('')->assertNotFound();
        config(['app.sms_notice_key' => 'SHARED']);
        $send('WRONG')->assertUnauthorized();
        Http::assertNothingSent();

        $send('SHARED')->assertOk()->assertExactJson(['success' => true]);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('sms_messages', 0);
    }
}
