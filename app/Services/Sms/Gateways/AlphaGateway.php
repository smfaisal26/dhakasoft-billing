<?php

namespace App\Services\Sms\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Alpha SMS, documented at https://sms.net.bd/api.
 */
class AlphaGateway extends HttpGateway
{
    private const BASE_URL = 'https://api.sms.net.bd/';

    /** Codes about the account rather than about one SMS. */
    private const ACCOUNT_ERRORS = [
        403 => 'অনুমতি নেই', 405 => 'API key ভুল', 410 => 'অ্যাকাউন্টের মেয়াদ শেষ', 411 => 'রিসেলার অ্যাকাউন্ট বন্ধ', 417 => 'গেটওয়েতে ব্যালান্স শেষ',
    ];

    protected function request(PendingRequest $http, string $phone, string $body, ?string $sender): mixed
    {
        return $http->asForm()->post(self::BASE_URL.'sendsms', array_filter([
            'api_key' => (string) ($this->config['api_key'] ?? ''),
            'msg' => $body,
            'to' => $phone,
            'sender_id' => $sender,
        ], fn ($v) => $v !== null && $v !== ''));
    }

    protected function interpret(Response $response): SendResult
    {
        $code = $response->json('error');
        if (! is_numeric($code)) {
            return SendResult::unknown('Alpha SMS: HTTP '.$response->status());
        }
        $code = (int) $code;
        if ($code === 0) {
            return SendResult::sent((string) $response->json('data.request_id'));
        }
        if (isset(self::ACCOUNT_ERRORS[$code])) {
            return SendResult::halt("Alpha SMS {$code}: ".self::ACCOUNT_ERRORS[$code]);
        }
        $error = $this->clean("Alpha SMS {$code}: ".$response->json('msg'));

        return $code === 409 ? SendResult::unknown($error) : SendResult::failed($error);
    }

    public function balance(): ?string
    {
        $balance = Http::timeout(15)->get(self::BASE_URL.'user/balance/', ['api_key' => (string) ($this->config['api_key'] ?? '')])->json('data.balance');

        return is_scalar($balance) ? (string) $balance : null;
    }
}
