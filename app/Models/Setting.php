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
        'support_email' => '',
        'currency' => 'BDT',
        'currency_symbol' => '৳',
        'invoice_prefix' => 'INV-',
        'invoice_days_before_due' => '7',
        'reminder_days_before_due' => '3',
        'suspend_days_after_due' => '5',
        'bkash_manual_number' => '',
        'bkash_manual_type' => 'personal',
        'nagad_manual_number' => '',
        'nagad_manual_type' => 'personal',
        'rocket_manual_number' => '',
        'rocket_manual_type' => 'personal',
        'bank_details' => '',
        'manual_payment_instructions' => 'টাকা পাঠানোর পর Transaction ID আর যে নম্বর থেকে পাঠিয়েছেন সেটা নিচের ফর্মে দিন। যাচাই হলেই সার্ভিস চালু হবে বা ব্যালান্স যোগ হবে।',
        'client_hidden_menus' => '[]',
        'meta_pixel_id' => '',
        'meta_access_token' => '', // encrypted
        'offer_active' => '0',
        'offer_price' => '2027',
        'offer_ends_on' => '2027-01-15',
        'offer_product_id' => '',
        'sms_enabled' => '0',
        'sms_rate_client' => '',
        'sms_rate_client_masking' => '',
        'sms_rate_reseller' => '',
        'sms_rate_reseller_masking' => '',
        'sms_min_topup' => '100',
        'sms_promo_start' => '9',
        'sms_promo_end' => '21',
        'sms_blocked_words' => '',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all());

        // A setting the admin has cleared is saved as null and stays empty instead of going back to its default.
        return array_key_exists($key, $all) ? (string) $all[$key] : $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        Cache::forget('settings');
    }
}
