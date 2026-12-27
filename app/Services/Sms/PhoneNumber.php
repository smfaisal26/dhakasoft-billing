<?php

namespace App\Services\Sms;

class PhoneNumber
{
    private const BANGLA_DIGITS = ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'];

    /**
     * Turn any usual way of writing a Bangladeshi mobile number into 8801XXXXXXXXX, or null when it is not one.
     */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', strtr((string) $raw, self::BANGLA_DIGITS));

        return preg_match('/^(?:00)?(?:88)?0?(1[3-9]\d{8})$/', $digits, $m) ? '880'.$m[1] : null;
    }

    /** The text of an uploaded file, which Excel may save as UTF-8, "Unicode text" (UTF-16) or ANSI. */
    public static function fileText(string $contents): string
    {
        return match (true) {
            str_starts_with($contents, "\xEF\xBB\xBF") => substr($contents, 3),
            str_starts_with($contents, "\xFF\xFE") => mb_convert_encoding(substr($contents, 2), 'UTF-8', 'UTF-16LE'),
            str_starts_with($contents, "\xFE\xFF") => mb_convert_encoding(substr($contents, 2), 'UTF-8', 'UTF-16BE'),
            ! mb_check_encoding($contents, 'UTF-8') => mb_convert_encoding($contents, 'UTF-8', 'Windows-1252'),
            default => $contents,
        };
    }

    /**
     * Read numbers from free text or CSV. Each line is either a list of numbers, or a number with a name
     * in either order.
     *
     * @return array{contacts: array<string, string>, invalid: int} contacts are phone => name
     */
    public static function parseList(string $text): array
    {
        $contacts = [];
        $invalid = 0;
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $cells = array_values(array_filter(array_map(fn (string $c) => trim($c, " \t\"'"), preg_split('/[,;\t|]/', $line) ?: []), fn (string $c) => $c !== ''));
            if (! $cells) {
                continue;
            }
            $phones = [];
            $texts = [];
            foreach ($cells as $cell) {
                if ($phone = self::normalize($cell)) {
                    $phones[] = $phone;
                } elseif (preg_match('/\p{L}/u', $cell)) {
                    $texts[] = $cell;
                } else {
                    $invalid++;
                }
            }
            if (! $phones && $texts && ! preg_match('/\d{5,}/', $line)) {
                continue; // a header row such as "name,phone"
            }
            if (! $phones && $texts) {
                $invalid++;
            }
            foreach ($phones as $phone) {
                $name = count($phones) === 1 ? mb_substr($texts[0] ?? '', 0, 100) : '';
                $contacts[$phone] = $name !== '' ? $name : ($contacts[$phone] ?? '');
            }
        }

        return ['contacts' => $contacts, 'invalid' => $invalid];
    }
}
