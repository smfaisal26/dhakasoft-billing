<?php

namespace App\Services\Registrars;

use App\Models\Domain;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * LogicBoxes HTTP API, used by ResellerClub, ResellerCamp and other white-label resellers.
 */
class LogicBoxesRegistrar implements Registrar
{
    public function name(): string
    {
        return 'logicboxes';
    }

    public function supportsRegistration(): bool
    {
        return true;
    }

    /**
     * Renewals are placed by billing through renew(), so the registrar's own auto-renewal stays off.
     */
    public function setAutoRenew(Domain $domain, bool $enabled): void {}

    private function baseUrl(): string
    {
        return config('registrar.logicboxes.test_mode') ? 'https://test.httpapi.com/api/' : 'https://httpapi.com/api/';
    }

    /**
     * Send a request. Parameters with list values are repeated (ns=a&ns=b), as the API expects.
     *
     * @param  array<string, scalar|list<scalar>|null>  $params
     * @return array<mixed>|scalar
     */
    private function call(string $method, string $path, array $params = []): mixed
    {
        $params = ['auth-userid' => config('registrar.logicboxes.reseller_id'), 'api-key' => config('registrar.logicboxes.api_key')] + $params;
        $pairs = [];
        foreach ($params as $key => $value) {
            foreach ((array) $value as $v) {
                if ($v !== null) {
                    $pairs[] = rawurlencode($key).'='.rawurlencode(is_bool($v) ? ($v ? 'true' : 'false') : (string) $v);
                }
            }
        }
        $query = implode('&', $pairs);

        try {
            $response = $method === 'GET'
                ? Http::timeout(60)->acceptJson()->get($this->baseUrl().$path.'?'.$query)
                : Http::timeout(90)->acceptJson()->withBody($query, 'application/x-www-form-urlencoded')->post($this->baseUrl().$path);
        } catch (\Throwable $e) {
            throw new RegistrarException('Registrar connection failed: '.$e->getMessage(), previous: $e);
        }

        $body = $response->json();
        if ($body === null) {
            $body = trim($response->body());
        }
        if (is_array($body) && (($body['status'] ?? null) === 'ERROR' || isset($body['error']))) {
            throw new RegistrarException('Registrar: '.($body['message'] ?? $body['error'] ?? 'unknown error'));
        }
        if (! $response->successful()) {
            throw new RegistrarException('Registrar HTTP '.$response->status().': '.Str::limit(is_string($body) ? $body : json_encode($body), 200));
        }

        return $body;
    }

    public function check(array $domains): array
    {
        $groups = [];
        foreach ($domains as $domain) {
            $groups[Str::before($domain, '.')][] = Str::after($domain, '.');
        }
        $result = [];
        foreach ($groups as $sld => $tlds) {
            $data = $this->call('GET', 'domains/available.json', ['domain-name' => $sld, 'tlds' => array_values(array_unique($tlds))]);
            foreach ($tlds as $tld) {
                $status = $data["{$sld}.{$tld}"]['status'] ?? null;
                $result["{$sld}.{$tld}"] = $status === null ? null : $status === 'available';
            }
        }

        return $result;
    }

    public function register(Domain $domain, int $years, array $nameservers): string
    {
        $customerId = $this->customerId($domain->user);
        $contactId = $this->contactId($domain->user, $customerId);

        $data = $this->call('POST', 'domains/register.json', [
            'domain-name' => $domain->domain,
            'years' => $years,
            'ns' => $nameservers,
            'customer-id' => $customerId,
            'reg-contact-id' => $contactId,
            'admin-contact-id' => $contactId,
            'tech-contact-id' => $contactId,
            'billing-contact-id' => $contactId,
            'invoice-option' => 'NoInvoice',
            'auto-renew' => false,
            'protect-privacy' => false,
        ]);
        $orderId = (string) ($data['entityid'] ?? '');
        if ($orderId === '' || ($data['status'] ?? '') === 'Failed') {
            throw new RegistrarException('Registration failed: '.($data['actionstatusdesc'] ?? json_encode($data)));
        }

        return $orderId;
    }

    public function renew(Domain $domain, int $years): void
    {
        $orderId = $this->orderId($domain);
        $details = $this->call('GET', 'domains/details.json', ['order-id' => $orderId, 'options' => 'OrderDetails']);
        $data = $this->call('POST', 'domains/renew.json', [
            'order-id' => $orderId,
            'years' => $years,
            'exp-date' => $details['endtime'] ?? null,
            'invoice-option' => 'NoInvoice',
        ]);
        if (($data['status'] ?? '') === 'Failed') {
            throw new RegistrarException('Renewal failed: '.($data['actionstatusdesc'] ?? json_encode($data)));
        }
    }

    public function details(Domain $domain): array
    {
        $data = $this->call('GET', 'domains/details.json', ['order-id' => $this->orderId($domain), 'options' => 'All']);
        $ns = [];
        for ($i = 1; $i <= 13; $i++) {
            if (! empty($data["ns{$i}"])) {
                $ns[] = $data["ns{$i}"];
            }
        }

        return [
            'expiry' => isset($data['endtime']) ? Carbon::createFromTimestamp((int) $data['endtime']) : null,
            'nameservers' => $ns,
            'status' => $data['currentstatus'] ?? null,
        ];
    }

    public function setNameservers(Domain $domain, array $nameservers): void
    {
        $this->call('POST', 'domains/modify-ns.json', ['order-id' => $this->orderId($domain), 'ns' => $nameservers]);
    }

    public function eppCode(Domain $domain): string
    {
        $data = $this->call('GET', 'domains/details.json', ['order-id' => $this->orderId($domain), 'options' => 'OrderDetails']);

        return (string) ($data['domsecret'] ?? throw new RegistrarException('EPP code not available for this domain.'));
    }

    private function orderId(Domain $domain): string
    {
        if ($domain->registrar_order_id) {
            return $domain->registrar_order_id;
        }
        $id = (string) $this->call('GET', 'domains/orderid.json', ['domain-name' => $domain->domain]);
        $domain->forceFill(['registrar_order_id' => $id])->save();

        return $id;
    }

    private function customerId(User $user): string
    {
        try {
            $existing = $this->call('GET', 'customers/details.json', ['username' => $user->email]);
            if (! empty($existing['customerid'])) {
                return (string) $existing['customerid'];
            }
        } catch (RegistrarException) {
            // not found: create below
        }
        [$cc, $phone] = $this->phone($user);

        return (string) $this->call('POST', 'customers/signup.json', [
            'username' => $user->email,
            'passwd' => Str::password(14, symbols: false).'a1',
            'name' => Str::limit($user->name, 60, ''),
            'company' => $user->company ?: 'N/A',
            'address-line-1' => Str::limit($user->address ?: 'Dhaka', 60, ''),
            'city' => 'Dhaka',
            'state' => 'Dhaka',
            'country' => 'BD',
            'zipcode' => '1000',
            'phone-cc' => $cc,
            'phone' => $phone,
            'lang-pref' => 'en',
        ]);
    }

    private function contactId(User $user, string $customerId): string
    {
        [$cc, $phone] = $this->phone($user);

        return (string) $this->call('POST', 'contacts/add.json', [
            'name' => Str::limit($user->name, 60, ''),
            'company' => $user->company ?: 'N/A',
            'email' => $user->email,
            'address-line-1' => Str::limit($user->address ?: 'Dhaka', 60, ''),
            'city' => 'Dhaka',
            'country' => 'BD',
            'zipcode' => '1000',
            'phone-cc' => $cc,
            'phone' => $phone,
            'customer-id' => $customerId,
            'type' => 'Contact',
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function phone(User $user): array
    {
        $digits = preg_replace('/\D/', '', (string) $user->phone);
        $digits = preg_replace('/^(880|0)/', '', $digits);

        return ['880', $digits ?: '1700000000'];
    }
}
