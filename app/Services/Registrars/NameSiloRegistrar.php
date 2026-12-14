<?php

namespace App\Services\Registrars;

use App\Models\Domain;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * NameSilo API (https://www.namesilo.com/api-reference). Domains are registered under the
 * account's default contact with free WHOIS privacy; billing places renewals itself, so
 * NameSilo's own auto-renewal stays off.
 */
class NameSiloRegistrar implements Registrar
{
    private const BASE_URL = 'https://www.namesilo.com/api/';

    public function name(): string
    {
        return 'namesilo';
    }

    public function supportsRegistration(): bool
    {
        return true;
    }

    /**
     * @param  array<string, scalar>  $params
     * @param  list<int>  $okCodes
     * @return array<string, mixed> the reply section
     */
    private function call(string $operation, array $params = [], array $okCodes = [300]): array
    {
        try {
            $response = Http::timeout(90)->acceptJson()->get(self::BASE_URL.$operation, [
                'version' => 1,
                'type' => 'json',
                'key' => (string) config('registrar.namesilo.api_key'),
            ] + $params);
        } catch (\Throwable $e) {
            throw new RegistrarException('NameSilo connection failed: '.$e->getMessage(), previous: $e);
        }

        $reply = $response->json('reply');
        if (! $response->successful() || ! is_array($reply)) {
            throw new RegistrarException('NameSilo HTTP '.$response->status().': '.Str::limit(trim($response->body()), 200));
        }
        if (! in_array((int) ($reply['code'] ?? 0), $okCodes, true)) {
            throw new RegistrarException('NameSilo '.($reply['code'] ?? '?').': '.($reply['detail'] ?? 'unknown error'));
        }

        return $reply;
    }

    public function check(array $domains): array
    {
        $reply = $this->call('checkRegisterAvailability', ['domains' => implode(',', $domains)]);
        $available = $this->domainNames($reply['available'] ?? []);
        $taken = array_merge($this->domainNames($reply['unavailable'] ?? []), $this->domainNames($reply['invalid'] ?? []));

        $result = [];
        foreach ($domains as $name) {
            $key = strtolower($name);
            $result[$name] = in_array($key, $available, true) ? true : (in_array($key, $taken, true) ? false : null);
        }

        return $result;
    }

    /**
     * Pull domain names out of an availability group. NameSilo sends a list of rows, or for a
     * single entry an object wrapped as {"domain": row-or-name}.
     *
     * @return list<string>
     */
    private function domainNames(mixed $group): array
    {
        if (is_array($group) && ! array_is_list($group) && array_key_exists('domain', $group) && (is_array($group['domain']) || count($group) === 1)) {
            $group = $group['domain'];
        }
        $names = [];
        foreach ($this->asList($group) as $row) {
            $name = is_array($row) ? ($row['domain'] ?? null) : $row;
            if (is_string($name) && $name !== '') {
                $names[] = strtolower($name);
            }
        }

        return $names;
    }

    /**
     * NameSilo returns a single item as an object and several as a list.
     *
     * @return list<mixed>
     */
    private function asList(mixed $value): array
    {
        if (! is_array($value)) {
            return $value === null || $value === '' ? [] : [$value];
        }

        return array_is_list($value) ? $value : [$value];
    }

    public function register(Domain $domain, int $years, array $nameservers): string
    {
        $this->call('registerDomain', ['domain' => $domain->domain, 'years' => $years, 'private' => 1, 'auto_renew' => 0]);
        if (count($nameservers) >= 2) {
            try {
                $this->setNameservers($domain, $nameservers);
            } catch (RegistrarException $e) {
                $domain->log('nameservers after register: '.$e->getMessage(), false);
            }
        }

        return $domain->domain;
    }

    public function renew(Domain $domain, int $years): void
    {
        $this->call('renewDomain', ['domain' => $domain->domain, 'years' => $years]);
    }

    public function details(Domain $domain): array
    {
        $reply = $this->call('getDomainInfo', ['domain' => $domain->domain]);
        $nameservers = [];
        foreach ($this->asList($reply['nameservers'] ?? []) as $ns) {
            if (is_array($ns) && isset($ns['nameserver'])) {
                foreach ($this->asList($ns['nameserver']) as $inner) {
                    $nameservers[] = is_array($inner) ? (string) ($inner['nameserver'] ?? $inner['_text'] ?? '') : (string) $inner;
                }
            } elseif (is_string($ns)) {
                $nameservers[] = $ns;
            }
        }

        return [
            'expiry' => filled($reply['expires'] ?? null) ? Carbon::parse($reply['expires']) : null,
            'nameservers' => array_values(array_filter($nameservers)),
            'status' => isset($reply['status']) ? (string) $reply['status'] : null,
        ];
    }

    public function setNameservers(Domain $domain, array $nameservers): void
    {
        $params = ['domain' => $domain->domain];
        foreach (array_values($nameservers) as $i => $ns) {
            $params['ns'.($i + 1)] = $ns;
        }
        $this->call('changeNameServers', $params);
    }

    public function setAutoRenew(Domain $domain, bool $enabled): void
    {
        $this->call($enabled ? 'addAutoRenewal' : 'removeAutoRenewal', ['domain' => $domain->domain]);
    }

    /**
     * NameSilo emails the code to the registrant contact (the account owner) instead of returning it.
     */
    public function eppCode(Domain $domain): string
    {
        $this->call('retrieveAuthCode', ['domain' => $domain->domain]);

        throw new RegistrarException('NameSilo emailed the EPP code to the account owner; forward it to the client.');
    }
}
