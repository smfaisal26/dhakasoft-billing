<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Mobile-banking and bank accounts that clients can pay into by hand.
 * Only methods with an account number in Settings are offered.
 */
class ManualPaymentMethods
{
    /** @var array<string, array{label: string, color: string}> */
    public const METHODS = [
        'bkash' => ['label' => 'bKash', 'color' => 'bg-pink-600'],
        'nagad' => ['label' => 'Nagad', 'color' => 'bg-orange-600'],
        'rocket' => ['label' => 'Rocket', 'color' => 'bg-purple-700'],
    ];

    /** @var array<string, string> account type => what the client must do in the app */
    public const TYPES = [
        'personal' => 'Send Money',
        'agent' => 'Cash Out',
        'merchant' => 'Payment',
    ];

    /**
     * @return array<string, array{key: string, label: string, color: string, number: string, type: string, action: string}>
     */
    public static function available(): array
    {
        $methods = [];
        foreach (self::METHODS as $key => $meta) {
            $number = trim((string) Setting::get($key.'_manual_number'));
            if ($number === '') {
                continue;
            }
            $type = Setting::get($key.'_manual_type') ?: 'personal';
            $methods[$key] = $meta + [
                'key' => $key,
                'number' => $number,
                'type' => ucfirst($type),
                'action' => self::TYPES[$type] ?? 'Send Money',
            ];
        }
        if (filled(Setting::get('bank_details'))) {
            $methods['bank'] = ['key' => 'bank', 'label' => 'Bank', 'color' => 'bg-slate-700', 'number' => '', 'type' => '', 'action' => 'Bank Transfer'];
        }

        return $methods;
    }
}
