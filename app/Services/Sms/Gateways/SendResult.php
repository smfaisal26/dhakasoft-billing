<?php

namespace App\Services\Sms\Gateways;

/**
 * What a gateway said about one SMS.
 */
class SendResult
{
    /**
     * @param  string  $status  sent | failed | unknown | halt. "unknown" means the SMS may have gone out, so it is
     *                          neither resent nor refunded. "halt" means the gateway account itself has a problem
     *                          (no balance, wrong key), so the SMS stays queued and the gateway is paused.
     */
    public function __construct(public string $status, public ?string $reference = null, public ?string $error = null) {}

    public static function sent(?string $reference = null): self
    {
        return new self('sent', $reference);
    }

    public static function failed(string $error): self
    {
        return new self('failed', null, $error);
    }

    public static function unknown(string $error): self
    {
        return new self('unknown', null, $error);
    }

    public static function halt(string $error): self
    {
        return new self('halt', null, $error);
    }
}
