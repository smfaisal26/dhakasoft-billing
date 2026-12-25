<?php

namespace App\Services\Sms\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class BulkSmsBdGateway extends HttpGateway
{
    private const BASE_URL = 'https://bulksmsbd.net/api/';

    /** Codes about the account rather than about one SMS. */
    private const ACCOUNT_ERRORS = [
        1006 => 'ব্যালান্সের মেয়াদ নেই', 1007 => 'গেটওয়েতে ব্যালান্স শেষ', 1011 => 'API key ভুল', 1018 => 'অ্যাকাউন্ট বন্ধ',
        1019 => 'অ্যাকাউন্টের রেট বন্ধ', 1020 => 'Parent account পাওয়া যায়নি', 1021 => 'Parent account-এর রেট নেই',
        1031 => 'অ্যাকাউন্ট ভেরিফাই করা নেই', 1032 => 'সার্ভারের IP হোয়াইটলিস্ট করা নেই',
    ];

    protected function request(PendingRequest $http, string $phone, string $body, ?string $sender): mixed
    {
        return $http->asForm()->post(self::BASE_URL.'smsapi', [
            'api_key' => (string) ($this->config['api_key'] ?? ''),
            'type' => 'text',
            'number' => $phone,
            'senderid' => (string) $sender,
            'message' => $body,
        ]);
    }

    protected function interpret(Response $response): SendResult
    {
        $code = (int) $response->json('response_code');
        if ($code === 202) {
            return SendResult::sent(($id = $response->json('message_id')) ? (string) $id : null);
        }
        if (isset(self::ACCOUNT_ERRORS[$code])) {
            return SendResult::halt("BulkSMSBD {$code}: ".self::ACCOUNT_ERRORS[$code]);
        }
        $error = $this->clean("BulkSMSBD {$code}: ".($response->json('error_message') ?: 'HTTP '.$response->status()));

        return $code >= 1000 && $code < 1100 ? SendResult::failed($error) : SendResult::unknown($error);
    }

    public function balance(): ?string
    {
        $balance = Http::timeout(15)->get(self::BASE_URL.'getBalanceApi', ['api_key' => (string) ($this->config['api_key'] ?? '')])->json('balance');

        return is_scalar($balance) ? (string) $balance : null;
    }
}
