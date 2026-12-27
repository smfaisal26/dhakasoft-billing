<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = ['invoice_id', 'service_id', 'domain_id', 'domain_action', 'domain_years', 'description', 'quantity', 'rate', 'amount', 'period_start', 'period_end', 'sms_topup', 'sms_pack'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'rate' => 'decimal:4', 'amount' => 'decimal:2', 'period_start' => 'date', 'period_end' => 'date', 'sms_topup' => 'boolean'];
    }

    /** Quantity without trailing zeros, such as 5000 or 1.5. */
    public function quantityLabel(): string
    {
        return rtrim(rtrim(number_format((float) ($this->quantity ?? 1), 2), '0'), '.');
    }

    /** Price of one unit. Shows up to four decimals, because an SMS can cost a fraction of a taka. */
    public function rateLabel(): string
    {
        $rate = (float) ($this->rate ?? $this->amount);
        [$whole, $decimals] = explode('.', number_format(abs($rate), 4));

        return ($rate < 0 ? '-' : '').Setting::get('currency_symbol').$whole.'.'.str_pad(rtrim($decimals, '0'), 2, '0');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
