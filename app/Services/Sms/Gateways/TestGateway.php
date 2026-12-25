<?php

namespace App\Services\Sms\Gateways;

/**
 * Accepts everything and sends nothing, for trying out the system.
 */
class TestGateway implements GatewayDriver
{
    public function send(array $messages, ?string $sender): array
    {
        return array_map(fn () => SendResult::sent('TEST'), $messages);
    }

    public function balance(): ?string
    {
        return null;
    }
}
