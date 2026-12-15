<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Domain extends Model
{
    protected $fillable = ['user_id', 'domain', 'status', 'years', 'recurring_amount', 'registration_date', 'expiry_date', 'auto_renew', 'auto_register', 'nameservers', 'registrar', 'registrar_order_id', 'coupon_id'];

    protected function casts(): array
    {
        return [
            'recurring_amount' => 'decimal:2',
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

    public function log(string $message, bool $ok = true): void
    {
        $lines = array_slice(array_filter(explode("\n", (string) $this->registrar_log)), -49);
        $lines[] = '['.now()->format('Y-m-d H:i').'] '.($ok ? 'OK' : 'ERROR').' '.$message;
        $this->forceFill(['registrar_log' => implode("\n", $lines)])->save();
    }
}
