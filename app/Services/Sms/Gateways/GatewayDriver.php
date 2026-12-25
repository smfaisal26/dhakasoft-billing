<?php

namespace App\Services\Sms\Gateways;

interface GatewayDriver
{
    /**
     * Send messages, one result per key.
     *
     * @param  array<int, array{phone: string, body: string}>  $messages
     * @return array<int, SendResult>
     */
    public function send(array $messages, ?string $sender): array;

    /** Balance at the provider, or null when it cannot be read. */
    public function balance(): ?string;
}
