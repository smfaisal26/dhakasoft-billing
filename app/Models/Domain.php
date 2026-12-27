<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Domain extends Model
{
    protected $fillable = ['user_id', 'domain', 'status', 'years', 'recurring_amount', 'custom_renew_price', 'registration_date', 'expiry_date', 'auto_renew', 'auto_register', 'nameservers', 'registrar', 'registrar_order_id', 'coupon_id'];

    protected function casts(): array
    {
        return [
            'recurring_amount' => 'decimal:2',
            'custom_renew_price' => 'decimal:2',
            'registration_date' => 'date',
            'expiry_date' => 'date',
            'auto_renew' => 'boolean',
            'auto_register' => 'boolean',
            'registrar_auto_renew' => 'boolean',
            'nameservers' => 'array',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function sld(): string
    {
        return Str::before($this->domain, '.');
    }

    public function tld(): string
    {
        return Str::after($this->domain, '.');
    }

    /** Renewal price per year from the extension list, or the one at the time of the order when the extension is gone. */
    public function listRenewPrice(): float
    {
        return (float) (TldPrice::forDomain($this->domain)?->renew_price ?? $this->recurring_amount);
    }

    /** What the client pays per year to renew: the price the admin set for this domain, else the list price. */
    public function renewPrice(): float
    {
        return $this->custom_renew_price !== null ? (float) $this->custom_renew_price : $this->listRenewPrice();
    }

    public function log(string $message, bool $ok = true): void
    {
        $lines = array_slice(array_filter(explode("\n", (string) $this->registrar_log)), -49);
        $lines[] = '['.now()->format('Y-m-d H:i').'] '.($ok ? 'OK' : 'ERROR').' '.$message;
        $this->forceFill(['registrar_log' => implode("\n", $lines)])->save();
    }
}
