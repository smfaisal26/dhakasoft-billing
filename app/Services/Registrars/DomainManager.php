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
            'namesilo' => filled(config('registrar.namesilo.api_key')) ? new NameSiloRegistrar : null,
            'sav' => filled(config('registrar.sav.api_key')) ? new SavRegistrar : null,
            default => null,
        };
    }

    public function enabled(): bool
    {
        return $this->registrar !== null;
    }

    public function registrarName(): ?string
    {
        return $this->registrar?->name();
    }

    public function supportsRegistration(): bool
    {
        return (bool) $this->registrar?->supportsRegistration();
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
        if (! $this->registrar->supportsRegistration()) {
            $domain->log("register: buy it for {$years} year(s) at {$this->registrar->name()} by hand, then set it active in admin.", false);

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
        if ($this->registrar && ! $this->registrar->supportsRegistration() && $domain->registrar === $this->registrar->name()) {
            $extend();
            $domain->log("renew: paid for {$years} year(s); the registrar's auto-renewal will renew it.");
            $this->applyAutoRenew($domain);

            return true;
        }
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

    /**
     * Keep the registrar's auto-renewal on only while the client has paid past the next renewal,
     * so the registrar never renews (and charges) for an unpaid domain. Used for registrars
     * that cannot renew through the API.
     */
    public function applyAutoRenew(Domain $domain): void
    {
        if (! $this->registrar || $this->registrar->supportsRegistration() || $domain->registrar !== $this->registrar->name()) {
            return;
        }
        $wanted = $domain->status === 'active' && $domain->expiry_date !== null && $domain->expiry_date->gt(now()->addDays(7));
        if ($domain->registrar_auto_renew === $wanted) {
            return;
        }
        $this->attempt($domain, 'auto-renew', function () use ($domain, $wanted): string {
            $this->registrar->setAutoRenew($domain, $wanted);
            $domain->forceFill(['registrar_auto_renew' => $wanted])->save();

            return 'Registrar auto-renewal turned '.($wanted ? 'on' : 'off').'.';
        });
    }

    /**
     * @return int number of domains checked
     */
    public function applyAutoRenewAll(): int
    {
        if (! $this->registrar || $this->registrar->supportsRegistration()) {
            return 0;
        }
        $domains = Domain::where('registrar', $this->registrar->name())->get();
        foreach ($domains as $domain) {
            $this->applyAutoRenew($domain);
        }

        return $domains->count();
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
