<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TldPrice;
use App\Models\User;
use App\Services\Meta\MetaTracking;
use App\Services\Provisioning\Provisioner;
use App\Services\Registrars\DomainManager;
use App\Services\Sms\SmsWallet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class Billing
{
    public function __construct(private Provisioner $provisioner, private DomainManager $domains, private SmsWallet $smsWallet, private MetaTracking $meta) {}

    public static function money(float|string|null $amount): string
    {
        return ((float) $amount < 0 ? '-' : '').Setting::get('currency_symbol').number_format(abs((float) $amount), 2);
    }

    public function nextInvoiceNumber(): string
    {
        $prefix = Setting::get('invoice_prefix');
        $last = Invoice::query()->max('id') ?? 0;

        return $prefix.now()->format('Y').'-'.str_pad((string) ($last + 1), 5, '0', STR_PAD_LEFT);
    }

    /** Create a pending service plus its first invoice. */
    public function placeOrder(User $user, Product $product, string $cycle, ?string $domain, ?Coupon $coupon = null): Invoice
    {
        $cycles = $product->cycles();
        abort_unless(isset($cycles[$cycle]), 422, 'Invalid billing cycle');
        if ($product->isSmsPack()) {
            return $this->orderSmsPack($user, $product);
        }

        $invoice = DB::transaction(function () use ($user, $product, $cycle, $domain, $cycles, $coupon) {
            // Re-read under a lock so two orders cannot both take a coupon's last use.
            $coupon = $coupon ? Coupon::lockForUpdate()->find($coupon->id) : null;
            if ($coupon && ! $coupon->isUsableFor('hosting')) {
                $coupon = null;
            }
            $today = Carbon::today();
            $service = Service::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'domain' => $domain,
                'billing_cycle' => $cycle,
                'price' => $cycles[$cycle],
                'status' => 'pending',
                'next_due_date' => $today,
                'coupon_id' => $coupon?->recurring ? $coupon->id : null,
            ]);

            $items = [[
                'service_id' => $service->id,
                'description' => $service->label().' - '.ucfirst($cycle).' ('.$today->format('d/m/Y').' - '.$service->addCycle($today)->format('d/m/Y').')',
                'amount' => $cycles[$cycle],
                'period_start' => $today,
                'period_end' => $service->addCycle($today),
                'sms_topup' => $product->type === Product::SMS,
            ]];
            if ($coupon && ($line = $coupon->invoiceItem((float) $cycles[$cycle]))) {
                $items[] = $line + ['sms_topup' => $product->type === Product::SMS];
                $coupon->increment('uses');
            }
            if ((float) $product->setup_fee > 0) {
                $items[] = ['service_id' => null, 'description' => $product->name.' - Setup Fee', 'amount' => $product->setup_fee];
            }

            return $this->createInvoice($user, $items, $today);
        });

        return $this->settleIfFree($invoice);
    }

    /**
     * A fully discounted invoice has nothing to pay, so it is marked paid straight away.
     */
    public function settleIfFree(Invoice $invoice): Invoice
    {
        if ($invoice->status === 'unpaid' && (float) $invoice->total <= 0) {
            $this->markInvoicePaid($invoice);
        }

        return $invoice->fresh();
    }

    /**
     * Create a pending domain plus its registration invoice.
     *
     * @param  list<string>|null  $nameservers
     */
    public function orderDomain(User $user, string $domainName, int $years, ?array $nameservers = null, ?Coupon $coupon = null): Invoice
    {
        $domainName = strtolower(trim($domainName));
        $price = TldPrice::forDomain($domainName);
        abort_unless($price, 422, 'This domain extension is not available.');

        $invoice = DB::transaction(function () use ($user, $domainName, $years, $nameservers, $price, $coupon) {
            // Re-read under a lock so two orders cannot both take a coupon's last use.
            $coupon = $coupon ? Coupon::lockForUpdate()->find($coupon->id) : null;
            if ($coupon && ! $coupon->isUsableFor('domain')) {
                $coupon = null;
            }
            $domain = Domain::create([
                'user_id' => $user->id,
                'domain' => $domainName,
                'status' => 'pending',
                'years' => $years,
                'recurring_amount' => $price->renew_price,
                'auto_register' => $price->auto_register,
                'nameservers' => $nameservers ?: null,
                'coupon_id' => $coupon?->recurring ? $coupon->id : null,
            ]);
            $amount = round((float) $price->register_price * $years, 2);
            $items = [[
                'domain_id' => $domain->id,
                'domain_action' => 'register',
                'domain_years' => $years,
                'description' => "Domain Registration - {$domainName} ({$years} year".($years > 1 ? 's' : '').')',
                'amount' => $amount,
            ]];
            if ($coupon && ($line = $coupon->invoiceItem($amount))) {
                $items[] = $line;
                $coupon->increment('uses');
            }

            return $this->createInvoice($user, $items, Carbon::today());
        });

        return $this->settleIfFree($invoice);
    }

    /** Create a pending .com domain and a pending hosting service, with one invoice at the offer's price. */
    public function orderOffer(User $user, NewYearOffer $offer, string $domainName): Invoice
    {
        return DB::transaction(function () use ($user, $offer, $domainName): Invoice {
            $today = Carbon::today();
            $domain = Domain::create([
                'user_id' => $user->id,
                'domain' => $domainName,
                'status' => 'pending',
                'years' => 1,
                'recurring_amount' => $offer->tld->renew_price,
                'auto_register' => $offer->tld->auto_register,
            ]);
            // The regular price is kept on the service, so that the next year renews at it.
            $service = Service::create([
                'user_id' => $user->id,
                'product_id' => $offer->product->id,
                'domain' => $domainName,
                'billing_cycle' => 'yearly',
                'price' => $offer->product->price_yearly,
                'status' => 'pending',
                'next_due_date' => $today,
            ]);

            return $this->createInvoice($user, [
                [
                    'domain_id' => $domain->id,
                    'domain_action' => 'register',
                    'domain_years' => 1,
                    'description' => "Domain Registration - {$domainName} (1 year)",
                    'amount' => $offer->tld->register_price,
                ],
                [
                    'service_id' => $service->id,
                    'description' => $service->label().' - Yearly ('.$today->format('d/m/Y').' - '.$service->addCycle($today)->format('d/m/Y').')',
                    'amount' => $offer->product->price_yearly,
                    'period_start' => $today,
                    'period_end' => $service->addCycle($today),
                ],
                ['description' => NewYearOffer::TITLE.' - Discount', 'amount' => -$offer->saving()],
            ], $today);
        });
    }

    /** Invoice for a Bulk SMS package. Paying it adds the money and gives the client the package's rate. */
    private function orderSmsPack(User $user, Product $product): Invoice
    {
        abort_if($user->sms_parent_id !== null, 422, 'This client gets SMS balance from their reseller.');

        return $this->createInvoice($user, [[
            'description' => "{$product->name} - Bulk SMS ({$product->smsKind()})",
            'quantity' => round((float) $product->price_once / (float) $product->sms_rate, 2),
            'rate' => $product->sms_rate,
            'amount' => $product->price_once,
            'sms_topup' => true,
            'sms_pack' => $product->smsKind(),
        ]], Carbon::today());
    }

    /** Invoice that adds money to the client's SMS balance when it is paid. */
    public function orderSmsTopup(User $user, float $amount): Invoice
    {
        $open = Invoice::where('user_id', $user->id)->where('status', 'unpaid')->where('total', $amount)
            ->whereHas('items', fn ($q) => $q->where('sms_topup', true))
            ->whereDoesntHave('items', fn ($q) => $q->where('sms_topup', false)->orWhereNotNull('service_id')->orWhereNotNull('sms_pack'))->first();

        return $open ?? $this->createInvoice($user, [['sms_topup' => true, 'description' => 'Bulk SMS balance', 'amount' => $amount]], Carbon::today());
    }

    /** @param array<int, array<string, mixed>> $items */
    public function createInvoice(User $user, array $items, Carbon $dueDate, ?string $notes = null): Invoice
    {
        return DB::transaction(function () use ($user, $items, $dueDate, $notes) {
            $total = array_sum(array_map(fn ($i) => (float) $i['amount'], $items));
            $invoice = Invoice::create([
                'user_id' => $user->id,
                'number' => 'TMP-'.uniqid(),
                'status' => 'unpaid',
                'issue_date' => Carbon::today(),
                'due_date' => $dueDate,
                'subtotal' => $total,
                'total' => $total,
                'notes' => $notes,
            ]);
            $invoice->update(['number' => Setting::get('invoice_prefix').now()->format('Y').'-'.str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT)]);
            $invoice->items()->createMany($items);
            $this->notify($user, 'New invoice '.$invoice->number,
                "Dear {$user->name},\n\nA new invoice {$invoice->number} for ".self::money($total)." has been generated. Due date: {$dueDate->format('d M Y')}.\n\nPay online: ".route('client.invoices.show', $invoice));

            return $invoice;
        });
    }

    /**
     * Record a completed payment and apply it to the invoice (idempotent). Marking the invoice
     * paid runs after the payment is committed, so registrar and server calls never happen
     * inside a database transaction.
     *
     * @param  array<string, mixed>  $meta
     */
    public function completePayment(Payment $payment, ?string $trxId = null, array $meta = []): void
    {
        $invoice = DB::transaction(function () use ($payment, $trxId, $meta): ?Invoice {
            $payment = Payment::lockForUpdate()->find($payment->id);
            if ($payment->status === 'completed') {
                return null;
            }
            $payment->update([
                'status' => 'completed',
                'trx_id' => $trxId ?? $payment->trx_id,
                'meta' => array_merge($payment->meta ?? [], $meta),
            ]);
            // Locked, so that two part payments approved at once cannot both miss the other's amount.
            $invoice = Invoice::lockForUpdate()->find($payment->invoice_id);
            $paid = $invoice->payments()->where('status', 'completed')->sum('amount');

            return $invoice->status === 'unpaid' && $paid + 0.001 >= (float) $invoice->total ? $invoice : null;
        });

        if ($invoice) {
            $this->markInvoicePaid($invoice);
        }
    }

    public function markInvoicePaid(Invoice $invoice): void
    {
        /** @var array<int, array{0: Service, 1: string}> $changed */
        $changed = [];
        $claimed = DB::transaction(function () use ($invoice, &$changed): bool {
            // Only one caller may move the invoice to paid, so a double click or a repeated
            // gateway callback never registers, renews or provisions twice.
            if (Invoice::whereKey($invoice->id)->where('status', '!=', 'paid')->update(['status' => 'paid', 'paid_at' => now()]) === 0) {
                return false;
            }
            $invoice->refresh();
            foreach ($invoice->items()->whereNotNull('service_id')->with('service')->get() as $item) {
                $service = $item->service;
                if (! $service || $service->status === 'cancelled') {
                    continue;
                }
                $updates = [];
                if ($item->period_end && (! $service->next_due_date || $item->period_end->gt($service->next_due_date))) {
                    $updates['next_due_date'] = $item->period_end;
                }
                if (in_array($service->status, ['pending', 'suspended'], true)) {
                    $changed[] = [$service, $service->status];
                    $updates['status'] = 'active';
                }
                $service->update($updates);
            }

            if (! config('app.sms_url')) {
                $this->smsWallet->applyTopup($invoice);
            }

            return true;
        });
        if (! $claimed) {
            return;
        }
        $this->meta->paid($invoice);
        if (config('app.sms_url') && ($amount = $invoice->smsTopupAmount()) > 0) {
            $this->notifyAddress((string) Setting::get('company_email'), 'SMS balance to add - '.$invoice->number, "Invoice {$invoice->number} of {$invoice->user->name} ({$invoice->user->email}) is paid. Add ".self::money($amount).' to the SMS balance of this client at '.config('app.sms_url').'/admin/sms/customers');
        }

        foreach ($invoice->items()->whereNotNull('domain_id')->with('domain.user')->get() as $item) {
            $domain = $item->domain;
            if (! $domain || $domain->status === 'cancelled') {
                continue;
            }
            $years = max(1, (int) $item->domain_years);
            if ($item->domain_action === 'register' && in_array($domain->status, ['pending', 'failed'], true)) {
                $this->domains->register($domain, $years);
            } elseif ($item->domain_action === 'renew') {
                $this->domains->renew($domain, $years);
            }
        }

        // Server calls happen outside the DB transaction so a slow or failed server never blocks the payment.
        foreach ($changed as [$service, $previous]) {
            $service->load('product.server', 'server', 'user');
            if ($previous === 'pending' && $this->provisioner->create($service)) {
                $this->sendWelcome($service->fresh(['server', 'user', 'product']), $invoice);
            } elseif ($previous === 'suspended') {
                $this->provisioner->unsuspend($service);
            }
        }

        $this->notify($invoice->user, 'Payment received - '.$invoice->number,
            "Dear {$invoice->user->name},\n\nThank you! We received payment for invoice {$invoice->number} (".self::money($invoice->total).').'
            .($invoice->hasReceipt() ? "\n\nDownload your money receipt: ".route('client.invoices.receipt', $invoice) : ''));
    }

    /**
     * Email the client everything they need for a new hosting account: cPanel login, nameservers,
     * client area login and the paid invoice.
     */
    public function sendWelcome(Service $service, ?Invoice $invoice = null): void
    {
        if (! $service->username || ! $service->server) {
            return;
        }
        $user = $service->user;
        $ns = array_filter([$service->server->nameserver1, $service->server->nameserver2]);
        $body = "Dear {$user->name},\n\nYour hosting account for {$service->domain} is ready.\n\n"
            ."== cPanel login ==\nURL: {$service->server->cpanelUrl()}\nUsername: {$service->username}\nPassword: {$service->cpanelPassword()}\n"
            .($ns ? "\n== Nameservers ==\nPoint your domain to:\n".implode("\n", $ns)."\n" : '')
            ."\n== Client area (billing) ==\nURL: ".route('login')."\nEmail: {$user->email}\nPassword: the one you chose when you registered\n"
            .'Service details: '.route('client.services.show', $service)."\n";
        if ($invoice) {
            $body .= "\n== Invoice ==\nInvoice {$invoice->number} - ".self::money($invoice->total)." - PAID\n".route('client.invoices.show', $invoice)."\n";
        }
        $body .= "\nPlease keep this email safe and change your cPanel password after first login.";

        $this->notify($user, 'Your hosting account is ready - '.$service->domain, $body);
    }

    /** Daily cron: renewal invoices, reminders, suspensions. Returns counts. */
    public function runDaily(?Carbon $today = null): array
    {
        $today ??= Carbon::today();
        $stats = ['invoices' => 0, 'reminders' => 0, 'suspended' => 0];

        // 1. Renewal invoices
        $horizon = $today->copy()->addDays((int) Setting::get('invoice_days_before_due'));
        $services = Service::with(['product', 'user', 'coupon'])
            ->whereIn('status', ['active', 'suspended'])
            ->whereDate('next_due_date', '<=', $horizon)
            ->get();
        foreach ($services as $service) {
            $start = $service->next_due_date;
            $exists = $service->invoiceItems()->whereDate('period_start', $start)
                ->whereHas('invoice', fn ($q) => $q->where('status', '!=', 'cancelled'))->exists();
            if ($exists) {
                continue;
            }
            $end = $service->addCycle($start);
            $items = [[
                'service_id' => $service->id,
                'description' => $service->label().' - Renewal ('.$start->format('d/m/Y').' - '.$end->format('d/m/Y').')',
                'amount' => $service->price,
                'period_start' => $start,
                'period_end' => $end,
                'sms_topup' => $service->product->type === Product::SMS,
            ]];
            if ($service->coupon?->active && ($line = $service->coupon->invoiceItem((float) $service->price))) {
                $items[] = $line + ['sms_topup' => $service->product->type === Product::SMS];
            }
            $this->settleIfFree($this->createInvoice($service->user, $items, $start->copy()));
            $stats['invoices']++;
        }

        // 1b. Domain renewal invoices and expiry
        $domainHorizon = $today->copy()->addDays((int) config('registrar.renew_days_before'));
        $dueDomains = Domain::with('user', 'coupon')->whereIn('status', ['active', 'expired'])->where('auto_renew', true)
            ->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', $domainHorizon)
            ->whereDate('expiry_date', '>=', $today->copy()->subDays(30))->get();
        foreach ($dueDomains as $domain) {
            $exists = $domain->invoiceItems()->where('domain_action', 'renew')->whereDate('period_start', $domain->expiry_date)
                ->whereHas('invoice', fn ($q) => $q->where('status', '!=', 'cancelled'))->exists();
            if ($exists) {
                continue;
            }
            $amount = $domain->renewPrice();
            $items = [[
                'domain_id' => $domain->id,
                'domain_action' => 'renew',
                'domain_years' => 1,
                'period_start' => $domain->expiry_date,
                'period_end' => $domain->expiry_date->copy()->addYear(),
                'description' => "Domain Renewal - {$domain->domain} (1 year, expires {$domain->expiry_date->format('d/m/Y')})",
                'amount' => $amount,
            ]];
            if ($domain->coupon?->active && ($line = $domain->coupon->invoiceItem($amount))) {
                $items[] = $line;
            }
            $this->settleIfFree($this->createInvoice($domain->user, $items, $domain->expiry_date->copy()));
            $stats['invoices']++;
        }
        Domain::where('status', 'active')->whereDate('expiry_date', '<', $today)->update(['status' => 'expired']);
        $this->domains->applyAutoRenewAll();

        // 2. Reminders (due soon or overdue, at most once every 3 days)
        $remindHorizon = $today->copy()->addDays((int) Setting::get('reminder_days_before_due'));
        $invoices = Invoice::with('user')->where('status', 'unpaid')
            ->whereDate('due_date', '<=', $remindHorizon)
            ->where(fn ($q) => $q->whereNull('reminded_at')->orWhere('reminded_at', '<=', now()->subDays(3)))
            ->get();
        foreach ($invoices as $invoice) {
            $state = $invoice->due_date->lt($today) ? 'is OVERDUE' : 'is due on '.$invoice->due_date->format('d M Y');
            $this->notify($invoice->user, 'Payment reminder - '.$invoice->number,
                "Dear {$invoice->user->name},\n\nInvoice {$invoice->number} (".self::money($invoice->total).") {$state}.\n\nPay now: ".route('client.invoices.show', $invoice));
            $invoice->update(['reminded_at' => now()]);
            $stats['reminders']++;
        }

        // 3. Suspend overdue services
        $cutoff = $today->copy()->subDays((int) Setting::get('suspend_days_after_due'));
        $overdue = Service::with('user')->where('status', 'active')
            ->whereHas('invoiceItems.invoice', fn ($q) => $q->where('status', 'unpaid')->whereDate('due_date', '<', $cutoff))
            ->get();
        foreach ($overdue as $service) {
            $service->update(['status' => 'suspended']);
            $this->provisioner->suspend($service->load('product', 'server'));
            $this->notify($service->user, 'Service suspended - '.$service->label(),
                "Dear {$service->user->name},\n\nYour service {$service->label()} has been suspended due to an overdue invoice. Please pay to reactivate it.");
            $stats['suspended']++;
        }

        return $stats;
    }

    /** @return bool whether the mail was handed over to the mail server */
    public function notify(User $user, string $subject, string $body): bool
    {
        return $this->notifyAddress($user->email, $subject, $body, $user->name);
    }

    public function notifyAddress(string $email, string $subject, string $body, ?string $name = null): bool
    {
        try {
            Mail::raw($body."\n\n-- \n".Setting::get('company_name'), function ($m) use ($email, $name, $subject) {
                $m->to($email, $name)->subject($subject);
            });

            return true;
        } catch (\Throwable $e) {
            Log::warning('Mail failed: '.$e->getMessage());

            return false;
        }
    }
}
