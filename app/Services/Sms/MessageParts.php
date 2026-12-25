<?php

namespace App\Services\Sms;

/**
 * Counts how many SMS a text is billed as. The compose page repeats this in JavaScript for its live counter.
 */
class MessageParts
{
    private const GSM = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    private const GSM_EXTENDED = '^{}\\[~]|€';

    public static function count(string $text): int
    {
        $length = 0;
        $unicode = false;
        foreach (mb_str_split($text) as $char) {
            if (mb_strpos(self::GSM, $char) !== false) {
                $length++;
            } elseif (mb_strpos(self::GSM_EXTENDED, $char) !== false) {
                $length += 2;
            } else {
                $unicode = true;
                break;
            }
        }
        if ($unicode) {
            $length = intdiv(strlen(mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')), 2);

            return $length <= 70 ? 1 : (int) ceil($length / 67);
        }

        return $length <= 160 ? 1 : (int) ceil($length / 153);
    }

    /** Whether the text needs the Unicode format, as Bangla does. */
    public static function isUnicode(string $text): bool
    {
        foreach (mb_str_split($text) as $char) {
            if (mb_strpos(self::GSM.self::GSM_EXTENDED, $char) === false) {
                return true;
            }
        }

        return false;
    }
}
