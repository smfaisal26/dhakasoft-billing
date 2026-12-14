<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'company_name' => 'DHAKA SOFT',
        'company_address' => 'Dhaka, Bangladesh',
        'company_email' => 'billing@example.com',
        'company_phone' => '',
        'currency' => 'BDT',
        'currency_symbol' => '৳',
        'invoice_prefix' => 'INV-',
        'invoice_days_before_due' => '7',
        'reminder_days_before_due' => '3',
        'suspend_days_after_due' => '5',
        'manual_payment_instructions' => "bKash Personal: 01XXXXXXXXX (Send Money)\nBank: Your Bank Ltd, A/C 0000000000",
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        Cache::forget('settings');
    }
}
