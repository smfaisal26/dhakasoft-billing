<?php

namespace App\Services\Sms;

use App\Models\Setting;

/**
 * Hours of the day in which promotional SMS may go out.
 */
class PromoWindow
{
    public static function isOpen(): bool
    {
        $hour = now('Asia/Dhaka')->hour;

        return $hour >= (int) Setting::get('sms_promo_start') && $hour < (int) Setting::get('sms_promo_end');
    }

    public static function label(): string
    {
        return sprintf('%02d:00 - %02d:00', (int) Setting::get('sms_promo_start'), (int) Setting::get('sms_promo_end'));
    }
}
