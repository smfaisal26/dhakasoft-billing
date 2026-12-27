<?php

namespace App\Services;

/**
 * Spells a taka amount in English with lakh and crore, as money receipts in Bangladesh do.
 */
class AmountInWords
{
    private const ONES = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];

    private const TENS = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

    private const UNITS = [10000000 => 'crore', 100000 => 'lakh', 1000 => 'thousand', 100 => 'hundred'];

    public static function taka(float|string $amount): string
    {
        $paisa = (int) round((float) $amount * 100);
        $words = (self::number(intdiv($paisa, 100)) ?: 'zero').' taka';
        if ($paisa % 100 > 0) {
            $words .= ' and '.self::number($paisa % 100).' paisa';
        }

        return ucfirst($words).' only';
    }

    private static function number(int $number): string
    {
        foreach (self::UNITS as $value => $unit) {
            if ($number >= $value) {
                return trim(self::number(intdiv($number, $value)).' '.$unit.' '.self::number($number % $value));
            }
        }

        return $number < 20 ? self::ONES[$number] : trim(self::TENS[intdiv($number, 10)].'-'.self::ONES[$number % 10], '-');
    }
}
