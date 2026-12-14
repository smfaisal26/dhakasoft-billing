<?php

namespace App\Services\Registrars;

use App\Models\Domain;
use App\Models\Server;
use Illuminate\Support\Facades\Log;

/**
 * Runs registrar actions for domains. Every action is logged on the domain and never throws,
 * so billing keeps working when the registrar is down or a domain needs manual handling.
 */
class DomainManager
{
    public function __construct(private ?Registrar $registrar = null)
    {
        $this->registrar ??= match (config('registrar.driver')) {
            'logicboxes' => filled(config('registrar.logicboxes.api_key')) ? new LogicBoxesRegistrar : null,
            default => null,
        };
    }

    public function enabled(): bool
    {
        return $this->registrar !== null;
    }

    /**
     * @param  list<string>  $domains
     * @return array<string, bool|null>
     */
    public function check(array $domains): array
    {
        if (! $this->registrar) {
            return array_fill_keys($domains, null);
        }
        try {
            return $this->registrar->check($domains);
        } catch (RegistrarException $e) {
            Log::warning('Domain availability check failed: '.$e->getMessage());

            return array_fill_keys($domains, null);
        }
    }

    /**
     * @return list<string>
     */
    public function defaultNameservers(): array
    {
        $server = Server::where('active', true)->whereNotNull('nameserver1')->first();

        return array_values(array_filter([$server?->nameserver1, $server?->nameserver2]));
    }

    public function register(Domain $domain, int $years): bool
    {
        if (! $this->registrar || ! $domain->auto_register) {
            $domain->log('register: waiting for manual registration by admin.', false);

            return false;
        }
        $ns = $domain->nameservers ?: $this->defaultNameservers();

        return $this->attempt($domain, 'register', function () use ($domain, $years, $ns): string {
            $orderId = $this->registrar->register($domain, $years, $ns);
            $domain->forceFill([
                'registrar' => $this->registrar->name(),
                'registrar_order_id' => $orderId,
                'status' => 'active',
                'nameservers' => $ns,
                'registration_date' => now()->toDateString(),
                'expiry_date' => ($domain->expiry_date ?? now())->copy()->addYears($years)->toDateString(),
            ])->save();
            $this->syncQuietly($domain);

            return "Registered for {$years} year(s), order {$orderId}.";
        });
    }

    public function renew(Domain $domain, int $years): bool
    {
        $extend = function () use ($domain, $years): void {
            $domain->forceFill([
                'status' => 'active',
                'expiry_date' => ($domain->expiry_date ?? now())->copy()->addYears($years)->toDateString(),
            ])->save();
        };
        if (! $this->registrar || ! $domain->auto_register || ! $domain->registrar) {
            $extend();
            $domain->log("renew: paid for {$years} year(s); renew it at the registrar by hand.", false);

            return false;
        }

        return $this->attempt($domain, 'renew', function () use ($domain, $years, $extend): string {
            $this->registrar->renew($domain, $years);
            $extend();
            $this->syncQuietly($domain);

            return "Renewed for {$years} year(s).";
        });
    }

    public function sync(Domain $domain): bool
    {
        return $this->onRegistered($domain, 'sync', function () use ($domain): string {
            $d = $this->registrar->details($domain);
            $domain->forceFill(array_filter([
                'expiry_date' => $d['expiry']?->toDateString(),
                'nameservers' => $d['nameservers'] ?: null,
            ]))->save();

            return 'Synced: expires '.($d['expiry']?->toDateString() ?? '?').', status '.($d['status'] ?? '?').'.';
        });
    }

    /**
     * @param  list<string>  $nameservers
     */
    public function setNameservers(Domain $domain, array $nameservers): bool
    {
        if (! $this->registrar || ! $domain->registrar) {
            $domain->forceFill(['nameservers' => $nameservers])->save();
            $domain->log('nameservers: saved locally ('.implode(', ', $nameservers).'); update at the registrar by hand.', false);

            return false;
        }

        return $this->onRegistered($domain, 'nameservers', function () use ($domain, $nameservers): string {
            $this->registrar->setNameservers($domain, $nameservers);
            $domain->forceFill(['nameservers' => $nameservers])->save();

            return 'Nameservers set to '.implode(', ', $nameservers).'.';
        });
    }

    public function eppCode(Domain $domain): ?string
    {
        if (! $this->registrar || ! $domain->registrar) {
            return null;
        }
        try {
            $code = $this->registrar->eppCode($domain);
            $domain->log('EPP code requested.');

            return $code;
        } catch (RegistrarException $e) {
            $domain->log('epp: '.$e->getMessage(), false);

            return null;
        }
    }

    private function syncQuietly(Domain $domain): void
    {
        try {
            $d = $this->registrar->details($domain);
            if ($d['expiry']) {
                $domain->forceFill(['expiry_date' => $d['expiry']->toDateString()])->save();
            }
        } catch (RegistrarException) {
            // the action itself succeeded; the expiry date estimate is good enough
        }
    }

    /**
     * @param  \Closure(): string  $action
     */
    private function onRegistered(Domain $domain, string $label, \Closure $action): bool
    {
        if (! $this->registrar || ! $domain->registrar) {
            $domain->log($label.': domain is not managed through the registrar API.', false);

            return false;
        }

        return $this->attempt($domain, $label, $action);
    }

    /**
     * @param  \Closure(): string  $action
     */
    private function attempt(Domain $domain, string $label, \Closure $action): bool
    {
        try {
            $domain->log($label.': '.$action());

            return true;
        } catch (RegistrarException $e) {
            Log::warning("Registrar {$label} failed for {$domain->domain}: {$e->getMessage()}");
            if ($label === 'register') {
                $domain->forceFill(['status' => 'failed'])->save();
            }
            $domain->log($label.': '.$e->getMessage(), false);

            return false;
        }
    }
}
