<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = ['user_id', 'number', 'status', 'issue_date', 'due_date', 'subtotal', 'total', 'paid_at', 'reminded_at', 'notes'];

    protected $hidden = ['meta_visitor'];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'reminded_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'meta_visitor' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Taka this invoice adds to the client's SMS balance when it is paid: its Bulk SMS lines less
     * their discounts, and never more than the client pays for the whole invoice.
     */
    public function smsTopupAmount(): float
    {
        return round(max(0, min((float) $this->items->where('sms_topup', true)->sum('amount'), (float) $this->total)), 2);
    }

    /**
     * A money receipt exists once money has been received in full. Fully discounted invoices are
     * paid without any money, so they have none.
     */
    public function hasReceipt(): bool
    {
        return $this->status === 'paid' && (float) $this->total > 0;
    }

    public function receiptNumber(): string
    {
        return 'MR-'.$this->paid_at->format('Y').'-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'unpaid' && $this->due_date->isPast() && ! $this->due_date->isToday();
    }
}
