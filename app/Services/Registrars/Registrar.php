<?php

namespace App\Services\Registrars;

use App\Models\Domain;
use Carbon\CarbonInterface;

interface Registrar
{
    public function name(): string;

    /**
     * Whether register() and renew() work through the API; when false they stay manual.
     */
    public function supportsRegistration(): bool;

    /**
     * @param  list<string>  $domains
     * @return array<string, bool|null> domain => available (null when unknown)
     */
    public function check(array $domains): array;

    /**
     * Register the domain for its owner and return the registrar's order id.
     *
     * @param  list<string>  $nameservers
     */
    public function register(Domain $domain, int $years, array $nameservers): string;

    public function renew(Domain $domain, int $years): void;

    /**
     * @return array{expiry: ?CarbonInterface, nameservers: list<string>, status: ?string}
     */
    public function details(Domain $domain): array;

    /**
     * @param  list<string>  $nameservers
     */
    public function setNameservers(Domain $domain, array $nameservers): void;

    public function eppCode(Domain $domain): string;

    /**
     * Turn the registrar's own auto-renewal on or off.
     */
    public function setAutoRenew(Domain $domain, bool $enabled): void;
}
