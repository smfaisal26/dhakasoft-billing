<?php

namespace App\Services\Sms;

use App\Models\Setting;

/**
 * SMS balances, costs and rates are whole numbers of 1/10000 taka, because a rate such as 0.375
 * does not fit in poisha and floats drift over thousands of messages.
 */
class SmsMoney
{
    public const UNITS = 10000;

    public static function toUnits(float|int|string $taka): int
    {
        return (int) round((float) $taka * self::UNITS);
    }

    public static function toTaka(int $units): float
    {
        return round($units / self::UNITS, 4);
    }

    /** At least two decimals, up to four when they matter: ৳12.50, ৳0.375. */
    public static function format(int $units): string
    {
        $text = preg_replace('/(\.\d\d\d*?)0+$/', '$1', number_format(abs($units) / self::UNITS, 4));

        return ($units < 0 ? '-' : '').Setting::get('currency_symbol').$text;
    }
}
