<?php

namespace App\Services\Provisioning;

use App\Models\Server;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for WHM API 1 (json-api) using an API token.
 */
class WhmApi
{
    public function __construct(private Server $server) {}

    /**
     * Call a WHM API 1 function and return its `data` section.
     *
     * @param  array<string, scalar|null>  $params
     * @return array<string, mixed>
     *
     * @throws ProvisioningException
     */
    public function call(string $function, array $params = []): array
    {
        $request = Http::timeout(120)
            ->acceptJson()
            ->withHeaders(['Authorization' => 'whm '.$this->server->username.':'.$this->server->api_token]);
        if (! $this->server->verify_ssl) {
            $request = $request->withoutVerifying();
        }

        try {
            $response = $request->get($this->server->whmUrl().'/json-api/'.$function, ['api.version' => 1] + $params);
        } catch (\Throwable $e) {
            throw new ProvisioningException("WHM connection failed: {$e->getMessage()}", previous: $e);
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new ProvisioningException('WHM rejected the API token (HTTP '.$response->status().').');
        }

        $body = $response->json();
        if (! is_array($body) || ! isset($body['metadata'])) {
            throw new ProvisioningException('Unexpected WHM response (HTTP '.$response->status().').');
        }
        if ((int) ($body['metadata']['result'] ?? 0) !== 1) {
            throw new ProvisioningException('WHM '.$function.': '.($body['metadata']['reason'] ?? 'unknown error'));
        }

        return $body['data'] ?? [];
    }

    public function version(): string
    {
        return (string) ($this->call('version')['version'] ?? 'unknown');
    }

    /**
     * @return list<string>
     */
    public function packages(): array
    {
        return array_values(array_map(fn (array $p): string => (string) $p['name'], $this->call('listpkgs')['pkg'] ?? []));
    }

    /**
     * @return array<string, mixed>
     */
    public function createAccount(string $username, string $domain, string $password, string $package, string $email): array
    {
        return $this->call('createacct', [
            'username' => $username,
            'domain' => $domain,
            'password' => $password,
            'plan' => $package,
            'contactemail' => $email,
        ]);
    }

    public function suspend(string $username, string $reason): void
    {
        $this->call('suspendacct', ['user' => $username, 'reason' => $reason]);
    }

    public function unsuspend(string $username): void
    {
        $this->call('unsuspendacct', ['user' => $username]);
    }

    public function terminate(string $username): void
    {
        $this->call('removeacct', ['username' => $username]);
    }

    public function changePackage(string $username, string $package): void
    {
        $this->call('changepackage', ['user' => $username, 'pkg' => $package]);
    }

    public function changePassword(string $username, string $password): void
    {
        $this->call('passwd', ['user' => $username, 'password' => $password]);
    }
}
