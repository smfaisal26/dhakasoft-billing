<?php

namespace App\Services\Sms;

use App\Models\Setting;
use App\Models\User;

/**
 * What one SMS costs an account.
 */
class SmsRates
{
    /** A sender with letters is a brand name (masking), which has its own rate. */
    public static function isMasking(?string $sender): bool
    {
        return $sender !== null && preg_match('/[A-Za-z]/', $sender) === 1;
    }

    /**
     * Rate per SMS part in SmsMoney units, or null when none is set. An account's own rate wins over the
     * default for its kind. A reseller's client never pays less than the reseller does, so that the
     * difference, which goes to the reseller, cannot be negative.
     */
    public static function perPart(User $user, bool $masking): ?int
    {
        $own = $masking ? $user->sms_masking_rate : $user->sms_rate;
        if ($reseller = $user->smsParent) {
            $floor = self::perPart($reseller, $masking);

            return $floor === null ? null : max((int) $own, $floor);
        }

        return $own ?: (self::default($user->sms_role, $masking) ?: null);
    }

    /** The rate this account gets when it has none of its own. */
    public static function shared(User $user, bool $masking): string
    {
        return self::label((clone $user)->forceFill(['sms_rate' => null, 'sms_masking_rate' => null]), $masking);
    }

    public static function default(string $role, bool $masking): int
    {
        return SmsMoney::toUnits((string) Setting::get("sms_rate_{$role}".($masking ? '_masking' : '')) ?: 0);
    }

    public static function label(User $user, bool $masking): string
    {
        $rate = self::perPart($user, $masking);

        return $rate === null ? 'বসানো হয়নি' : SmsMoney::format($rate);
    }
}
