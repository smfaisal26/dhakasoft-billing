<?php

namespace App\Services\Sms;

use App\Models\SmsGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends the company's own SMS to a client, at the company's cost. The text may hold a password, so it is never
 * saved or logged here. The billing site has no gateway of its own any more and asks the SMS site to send.
 */
class NoticeSms
{
    /** @return bool whether the SMS surely went out */
    public function send(string $phone, string $body): bool
    {
        try {
            return filled(config('app.sms_url')) ? $this->askSmsSite($phone, $body) : $this->sendHere($phone, $body);
        } catch (\Throwable $e) {
            Log::warning('Notice SMS failed: '.$e::class);

            return false;
        }
    }

    private function askSmsSite(string $phone, string $body): bool
    {
        if (blank(config('app.sms_notice_key'))) {
            Log::warning('Notice SMS failed: SMS_NOTICE_KEY is not set.');

            return false;
        }
        $answer = Http::withToken(config('app.sms_notice_key'))->acceptJson()->withoutRedirecting()->connectTimeout(8)->timeout(30)
            ->post(rtrim(config('app.sms_url'), '/').'/api/v1/notice', ['to' => $phone, 'message' => $body]);
        if ($answer->json('success') !== true) {
            Log::warning('Notice SMS failed: the SMS site answered HTTP '.$answer->status());

            return false;
        }

        return true;
    }

    private function sendHere(string $phone, string $body): bool
    {
        $gateway = SmsGateway::default();
        if (! $gateway?->isReady()) {
            Log::warning('Notice SMS failed: no gateway is ready.');

            return false;
        }
        $result = $gateway->driver()->send([['phone' => $phone, 'body' => $body]], $gateway->default_sender ?: null)[0];
        if ($result->status !== 'sent') {
            Log::warning("Notice SMS {$result->status}: ".str_replace($body, '***', (string) $result->error));
        }

        return $result->status === 'sent';
    }
}
