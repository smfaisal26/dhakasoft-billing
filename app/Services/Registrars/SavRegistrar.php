<?php

namespace App\Services\Registrars;

use App\Models\Domain;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sav.com Domains API v1. It manages domains already in the Sav account (nameservers,
 * auto-renewal, listing) but cannot register or renew, so those stay manual. Availability
 * is checked through public RDAP instead.
 */
class SavRegistrar implements Registrar
{
    private const BASE_URL = 'https://api.sav.com/domains_api_v1/';

    /** @var array<int, array<string, mixed>>|null */
    private ?array $activeDomains = null;

    public function name(): string
    {
        return 'sav';
    }

    public function supportsRegistration(): bool
    {
        return false;
    }

    /**
     * @param  array<string, scalar>  $params
     * @return array<mixed>
     */
    private function call(string $endpoint, array $params = []): array
    {
        try {
            $response = Http::timeout(60)->acceptJson()
                ->withHeaders(['APIKEY' => (string) config('registrar.sav.api_key')])
                ->get(self::BASE_URL.$endpoint, $params);
        } catch (\Throwable $e) {
            throw new RegistrarException('Sav connection failed: '.$e->getMessage(), previous: $e);
        }

        $body = $response->json();
        if ($response->status() === 401) {
            throw new RegistrarException('Sav: unauthorized (check the API key and that the server IP is whitelisted).');
        }
        if (! $response->successful() || ! is_array($body) || isset($body['error_message']) || ($body['status'] ?? null) === 'error') {
            $message = is_array($body) ? ($body['error_message'] ?? $body['message'] ?? null) : null;
            throw new RegistrarException('Sav: '.($message ?? 'HTTP '.$response->status().' '.Str::limit(trim($response->body()), 200)));
        }

        return $body;
    }

    public function check(array $domains): array
    {
        $result = [];
        foreach ($domains as $name) {
            try {
                $status = Http::timeout(10)->acceptJson()->get('https://rdap.org/domain/'.rawurlencode($name))->status();
                $result[$name] = match (true) {
                    $status === 404 => true,
                    $status === 200 => false,
                    default => null,
                };
            } catch (\Throwable) {
                $result[$name] = null;
            }
        }

        return $result;
    }

    public function register(Domain $domain, int $years, array $nameservers): string
    {
        throw new RegistrarException('Sav API cannot register domains; buy it on sav.com.');
    }

    public function renew(Domain $domain, int $years): void
    {
        throw new RegistrarException('Sav API cannot renew domains; Sav auto-renewal handles it.');
    }

    /**
     * Find the domain in the account listing. Field names are matched loosely because Sav
     * does not publish an example response.
     *
     * @return array<string, mixed>
     */
    private function find(Domain $domain): array
    {
        if ($this->activeDomains === null) {
            $body = $this->call('get_active_domains_in_account');
            $list = $body['domains'] ?? $body['data'] ?? $body['response'] ?? $body;
            $this->activeDomains = array_values(array_filter((array) $list, 'is_array'));
        }
        foreach ($this->activeDomains as $row) {
            if (in_array(strtolower($domain->domain), array_map(fn ($v) => is_string($v) ? strtolower($v) : null, $row), true)) {
                return $row;
            }
        }

        throw new RegistrarException("Sav: {$domain->domain} is not in the Sav account.");
    }

    public function details(Domain $domain): array
    {
        $row = $this->find($domain);
        $expiry = null;
        $nameservers = [];
        foreach ($row as $key => $value) {
            $key = strtolower((string) $key);
            if ($expiry === null && is_string($value) && Str::contains($key, ['expir', 'expire'])) {
                try {
                    $expiry = Carbon::parse($value);
                } catch (\Throwable) {
                    $expiry = null;
                }
            }
            if (Str::contains($key, 'nameserver') && is_array($value)) {
                $nameservers = array_merge($nameservers, array_filter($value, 'is_string'));
            } elseif (preg_match('/^(ns_?\d|nameserver_?\d)$/', $key) && is_string($value) && $value !== '') {
                $nameservers[] = $value;
            }
        }

        return ['expiry' => $expiry, 'nameservers' => array_values(array_unique($nameservers)), 'status' => isset($row['status']) ? (string) $row['status'] : 'active'];
    }

    public function setNameservers(Domain $domain, array $nameservers): void
    {
        $params = ['domain_name' => $domain->domain];
        foreach (array_values($nameservers) as $i => $ns) {
            $params['ns_'.($i + 1)] = $ns;
        }
        $this->call('update_domain_nameservers', $params);
    }

    public function setAutoRenew(Domain $domain, bool $enabled): void
    {
        $this->call('update_domain_auto_renewal', ['domain_name' => $domain->domain, 'enabled' => $enabled ? 1 : 0]);
    }

    public function eppCode(Domain $domain): string
    {
        throw new RegistrarException('Sav API does not give EPP codes; get it from the sav.com dashboard.');
    }
}
