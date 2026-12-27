<?php

namespace App\Services\Provisioning;

use App\Models\Server;
use App\Models\Service;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Runs cPanel/WHM actions for services whose product uses the cPanel module.
 * Every action records its outcome in the service's provision log and never throws,
 * so billing flows keep working even if a server is unreachable.
 */
class Provisioner
{
    /** @var \Closure(Server): WhmApi */
    private \Closure $apiFactory;

    public function __construct(?\Closure $apiFactory = null)
    {
        $this->apiFactory = $apiFactory ?? fn (Server $server): WhmApi => new WhmApi($server);
    }

    public function api(Server $server): WhmApi
    {
        return ($this->apiFactory)($server);
    }

    public function handles(Service $service): bool
    {
        return $service->product?->module === 'cpanel';
    }

    public function create(Service $service): bool
    {
        if (! $this->handles($service)) {
            return false;
        }
        if ($service->username && $service->server_id) {
            return $this->log($service, 'create', 'Skipped: account already exists ('.$service->username.').', true);
        }
        if (! $service->domain) {
            return $this->log($service, 'create', 'Failed: service has no domain.', false);
        }

        $server = $this->pickServer($service);
        if (! $server) {
            return $this->log($service, 'create', 'Failed: no active server with free capacity.', false);
        }

        $username = $this->makeUsername($service->domain);
        $password = $this->makePassword();
        $package = $service->product->package_name ?: 'default';

        return $this->attempt($service, 'create', function () use ($service, $server, $username, $password, $package): string {
            try {
                $this->api($server)->createAccount($username, $service->domain, $password, $package, $service->user->email);
            } catch (ProvisioningException $e) {
                // The username may belong to an account made outside billing; try once with a random suffix.
                if (! preg_match('/user ?name|exists|reserved|taken/i', $e->getMessage()) || preg_match('/domain/i', $e->getMessage())) {
                    throw $e;
                }
                $username = substr($username, 0, 8).Str::lower(Str::random(4));
                $this->api($server)->createAccount($username, $service->domain, $password, $package, $service->user->email);
            }
            $service->forceFill(['server_id' => $server->id, 'username' => $username, 'password' => encrypt($password)])->save();

            return "Created {$username} on {$server->name} (package {$package}).";
        });
    }

    public function suspend(Service $service, string $reason = 'Overdue invoice'): bool
    {
        return $this->onAccount($service, 'suspend', function (WhmApi $api) use ($service, $reason): string {
            $api->suspend($service->username, $reason);

            return 'Suspended: '.$reason;
        });
    }

    public function unsuspend(Service $service): bool
    {
        return $this->onAccount($service, 'unsuspend', function (WhmApi $api) use ($service): string {
            $api->unsuspend($service->username);

            return 'Unsuspended.';
        });
    }

    public function terminate(Service $service): bool
    {
        return $this->onAccount($service, 'terminate', function (WhmApi $api) use ($service): string {
            $api->terminate($service->username);
            // Without the old login, the service can get a new account later.
            $service->forceFill(['server_id' => null, 'username' => null, 'password' => null])->save();

            return 'Account removed from server.';
        });
    }

    public function changePackage(Service $service): bool
    {
        return $this->onAccount($service, 'change package', function (WhmApi $api) use ($service): string {
            $package = $service->product->package_name ?: 'default';
            $api->changePackage($service->username, $package);

            return 'Package changed to '.$package.'.';
        });
    }

    public function resetPassword(Service $service): bool
    {
        return $this->onAccount($service, 'reset password', function (WhmApi $api) use ($service): string {
            $password = $this->makePassword();
            $api->changePassword($service->username, $password);
            $service->forceFill(['password' => encrypt($password)])->save();

            return 'Password reset.';
        });
    }

    /**
     * @param  \Closure(WhmApi): string  $action
     */
    private function onAccount(Service $service, string $label, \Closure $action): bool
    {
        if (! $this->handles($service)) {
            return false;
        }
        if (! $service->username || ! $service->server) {
            return $this->log($service, $label, 'Failed: no cPanel account linked to this service.', false);
        }

        return $this->attempt($service, $label, fn (): string => $action($this->api($service->server)));
    }

    /**
     * @param  \Closure(): string  $action
     */
    private function attempt(Service $service, string $label, \Closure $action): bool
    {
        try {
            return $this->log($service, $label, $action(), true);
        } catch (ProvisioningException $e) {
            Log::warning("Provisioning {$label} failed for service {$service->id}: {$e->getMessage()}");

            return $this->log($service, $label, 'Failed: '.$e->getMessage(), false);
        }
    }

    private function log(Service $service, string $label, string $message, bool $ok): bool
    {
        $line = '['.now()->format('Y-m-d H:i').'] '.($ok ? 'OK' : 'ERROR').' '.$label.': '.$message;
        $lines = array_slice(array_filter(explode("\n", (string) $service->provision_log)), -49);
        $lines[] = $line;
        $service->forceFill(['provision_log' => implode("\n", $lines)])->save();

        return $ok;
    }

    private function pickServer(Service $service): ?Server
    {
        $preferred = $service->product->server;
        if ($preferred && $preferred->active && ! $preferred->isFull()) {
            return $preferred;
        }

        return Server::where('active', true)->withCount(['services' => fn ($q) => $q->whereIn('status', ['active', 'suspended'])])
            ->orderBy('services_count')->get()->first(fn (Server $s): bool => ! $s->isFull());
    }

    /**
     * cPanel usernames: lowercase, start with a letter, at most 16 characters, unique.
     */
    public function makeUsername(string $domain): string
    {
        $base = preg_replace('/[^a-z0-9]/', '', strtolower(Str::before($domain, '.')));
        $base = ltrim($base, '0123456789');
        if ($base === '' || str_starts_with($base, 'test')) {
            $base = 'u'.$base;
        }
        $base = substr($base, 0, 8);
        $username = $base;
        while (Service::where('username', $username)->exists()) {
            $username = $base.Str::lower(Str::random(4));
        }

        return $username;
    }

    private function makePassword(): string
    {
        return Str::password(16, symbols: false).'@'.random_int(10, 99);
    }
}
