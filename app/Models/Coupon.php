<?php

namespace App\Models;

use App\Services\Billing;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected $fillable = ['code', 'type', 'value', 'applies_to', 'recurring', 'max_uses', 'uses', 'expires_at', 'active'];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'recurring' => 'boolean',
            'expires_at' => 'date',
            'active' => 'boolean',
        ];
    }

    /**
     * Find a coupon a client may use now for the given kind of order ("hosting" or "domain").
     */
    public static function findUsable(?string $code, string $kind): ?self
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return null;
        }
        $coupon = static::where('code', $code)->first();

        return $coupon && $coupon->isUsableFor($kind) ? $coupon : null;
    }

    public function isUsableFor(string $kind): bool
    {
        return $this->active
            && in_array($this->applies_to, ['all', $kind], true)
            && ($this->expires_at === null || $this->expires_at->endOfDay()->isFuture())
            && ($this->max_uses === null || $this->uses < $this->max_uses);
    }

    /**
     * Discount for an amount, never more than the amount itself.
     */
    public function discountFor(float $amount): float
    {
        $discount = $this->type === 'percent' ? $amount * (float) $this->value / 100 : (float) $this->value;

        return round(min(max($discount, 0), $amount), 2);
    }

    public function label(): string
    {
        return $this->type === 'percent' ? rtrim(rtrim((string) $this->value, '0'), '.').'%' : Billing::money($this->value);
    }

    /**
     * Invoice line for this coupon against the given amount, or null when it gives nothing.
     *
     * @return array{description: string, amount: float}|null
     */
    public function invoiceItem(float $amount): ?array
    {
        $discount = $this->discountFor($amount);

        return $discount > 0 ? ['description' => "Coupon {$this->code} ({$this->label()} off)", 'amount' => -$discount] : null;
    }
}
