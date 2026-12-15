<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = ['user_id', 'product_id', 'server_id', 'domain', 'billing_cycle', 'price', 'status', 'next_due_date', 'admin_notes', 'coupon_id'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'next_due_date' => 'date'];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function cpanelPassword(): ?string
    {
        try {
            return $this->password ? decrypt($this->password) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function addCycle(CarbonInterface $date): CarbonInterface
    {
        return $this->billing_cycle === 'yearly' ? $date->copy()->addYearNoOverflow() : $date->copy()->addMonthNoOverflow();
    }

    public function label(): string
    {
        return $this->product->name.($this->domain ? ' ('.$this->domain.')' : '');
    }
}
