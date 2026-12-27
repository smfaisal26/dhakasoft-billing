<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['invoice_id', 'user_id', 'gateway', 'reference', 'trx_id', 'amount', 'status', 'note', 'meta'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'meta' => 'array'];
    }

    /**
     * How the client paid, in words fit for a receipt: no sender number and no "(admin)" mark.
     */
    public function methodLabel(): string
    {
        return match ($this->gateway) {
            'bkash' => 'bKash',
            'sslcommerz' => 'SSLCommerz',
            default => preg_replace('/ (\(admin\)|from .*)$/', '', (string) $this->note) ?: 'Manual',
        };
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
