<?php

namespace App\Services\Gateways;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** bKash Tokenized Checkout (v1.2.0-beta). */
class BkashGateway
{
    private function base(): string
    {
        return config('payments.bkash.sandbox')
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout';
    }

    public function enabled(): bool
    {
        return filled(config('payments.bkash.app_key'));
    }

    private function token(): string
    {
        return Cache::remember('bkash_id_token', 3000, function () {
            $c = config('payments.bkash');
            $res = Http::acceptJson()->withHeaders(['username' => $c['username'], 'password' => $c['password']])
                ->post($this->base().'/token/grant', ['app_key' => $c['app_key'], 'app_secret' => $c['app_secret']])->json();
            if (empty($res['id_token'])) {
                throw new RuntimeException('bKash token error: '.($res['statusMessage'] ?? json_encode($res)));
            }

            return $res['id_token'];
        });
    }

    private function client()
    {
        return Http::acceptJson()->withHeaders(['Authorization' => $this->token(), 'X-APP-Key' => config('payments.bkash.app_key')]);
    }

    /** @return array{paymentID: string, bkashURL: string} */
    public function create(float $amount, string $invoiceNumber, string $payerRef, string $callbackUrl): array
    {
        $res = $this->client()->post($this->base().'/create', [
            'mode' => '0011',
            'payerReference' => $payerRef,
            'callbackURL' => $callbackUrl,
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $invoiceNumber,
        ])->json();
        if (empty($res['bkashURL'])) {
            throw new RuntimeException('bKash create error: '.($res['statusMessage'] ?? json_encode($res)));
        }

        return $res;
    }

    public function execute(string $paymentId): array
    {
        try {
            $res = $this->client()->post($this->base().'/execute', ['paymentID' => $paymentId])->json();
        } catch (ConnectionException) {
            $res = null;
        }
        if (! isset($res['transactionStatus'])) {
            // execute may time out on bKash side; fall back to query
            $res = $this->client()->post($this->base().'/payment/status', ['paymentID' => $paymentId])->json();
        }

        return $res ?? [];
    }
}
