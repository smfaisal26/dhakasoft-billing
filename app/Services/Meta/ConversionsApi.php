<?php

namespace App\Services\Meta;

use App\Models\MetaEvent;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Sends the stored events to Meta's Conversions API. */
class ConversionsApi
{
    private const URL = 'https://graph.facebook.com/v26.0/';

    private const BATCH = 200;

    /** Meta refuses a whole batch when one of its events is more than 7 days old. */
    private const KEEP_TRYING_DAYS = 6;

    /** @return int the number of events sent */
    public function run(): int
    {
        MetaEvent::where('created_at', '<', now()->subDays(7))->delete();
        MetaEvent::where('status', 'pending')->where('created_at', '<', now()->subDays(self::KEEP_TRYING_DAYS))
            ->update(['status' => 'failed', 'payload' => null]);
        if (! MetaTracking::serverEnabled()) {
            return 0;
        }

        $sent = 0;
        $stopAt = now()->addSeconds(45);
        while (now()->lt($stopAt)) {
            $events = MetaEvent::where('status', 'pending')->orderBy('id')->limit(self::BATCH)->get();
            if ($events->isEmpty()) {
                break;
            }
            $problem = $this->deliver($events);
            if ($problem && ! $problem['retry'] && $events->count() > 1) {
                // One bad event fails the whole batch. Sent one by one, only that one is lost; Meta drops the repeats.
                foreach ($events as $event) {
                    $problem = $this->deliver(collect([$event]));
                    $sent += $problem ? 0 : 1;
                    if ($problem && $problem['retry']) {
                        return $sent;
                    }
                }

                continue;
            }
            if ($problem && $problem['retry']) {
                break; // a wrong token or a network fault: the events wait for the next minute
            }
            $sent += $problem ? 0 : $events->count();
        }

        return $sent;
    }

    /** Sends one event that only shows under "Test events" in Events Manager. Returns Meta's error, or null. */
    public function test(string $code, string $ip, string $userAgent): ?string
    {
        return $this->post([[
            'event_name' => 'PageView',
            'event_time' => now()->timestamp,
            'event_id' => (string) Str::uuid(),
            'action_source' => 'website',
            'event_source_url' => config('app.website_url') ?: config('app.url'),
            'user_data' => ['client_ip_address' => $ip, 'client_user_agent' => $userAgent],
        ]], ['test_event_code' => $code])['error'] ?? null;
    }

    /**
     * @param  Collection<int, MetaEvent>  $events
     * @return array{error: string, retry: bool}|null
     */
    private function deliver(Collection $events): ?array
    {
        $problem = $this->post($events->pluck('payload')->all());
        MetaEvent::whereKey($events->pluck('id'))->update(match (true) {
            $problem === null => ['status' => 'sent', 'sent_at' => now(), 'payload' => null, 'error' => null],
            ! $problem['retry'] && $events->count() === 1 => ['status' => 'failed', 'payload' => null, 'error' => $problem['error']],
            default => ['error' => $problem['error']],
        });

        return $problem;
    }

    /**
     * @param  list<array<string, mixed>>  $events
     * @param  array<string, string>  $extra
     * @return array{error: string, retry: bool}|null
     */
    private function post(array $events, array $extra = []): ?array
    {
        try {
            // The token goes in the body, so that it never ends up in an error message with the address.
            $response = Http::timeout(15)->connectTimeout(5)->asJson()
                ->post(self::URL.MetaTracking::pixelId().'/events', ['data' => $events, 'access_token' => MetaTracking::accessToken()] + $extra);
        } catch (ConnectionException) {
            return ['error' => 'Could not reach Facebook.', 'retry' => true];
        }
        if ($response->successful()) {
            return null;
        }
        $message = $response->json('error.error_user_msg') ?: $response->json('error.message') ?: 'HTTP '.$response->status();

        return [
            'error' => Str::limit((string) $message, 450),
            // Code 100 is a fault in the events, except with subcode 33: the Pixel ID is wrong or closed to the token.
            'retry' => $response->json('error.code') !== 100 || $response->json('error.error_subcode') === 33,
        ];
    }
}
