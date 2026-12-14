<?php

namespace App\Services\Gateways;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** SSLCommerz v4 hosted payment page. */
class SslcommerzGateway
{
    private function host(): string
    {
        return config('payments.sslcommerz.sandbox') ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }

    public function enabled(): bool
    {
        return filled(config('payments.sslcommerz.store_id'));
    }

    public function initiate(array $data): string
    {
        $c = config('payments.sslcommerz');
        $res = Http::asForm()->post($this->host().'/gwprocess/v4/api.php', array_merge([
            'store_id' => $c['store_id'],
            'store_passwd' => $c['store_password'],
            'currency' => 'BDT',
            'shipping_method' => 'NO',
            'product_category' => 'Hosting',
            'product_profile' => 'non-physical-goods',
            'cus_country' => 'Bangladesh',
        ], $data))->json();
        if (($res['status'] ?? '') !== 'SUCCESS' || empty($res['GatewayPageURL'])) {
            throw new RuntimeException('SSLCommerz error: '.($res['failedreason'] ?? json_encode($res)));
        }

        return $res['GatewayPageURL'];
    }

    public function validate(string $valId): array
    {
        $c = config('payments.sslcommerz');

        return Http::get($this->host().'/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => $c['store_id'],
            'store_passwd' => $c['store_password'],
            'format' => 'json',
        ])->json() ?? [];
    }
}
