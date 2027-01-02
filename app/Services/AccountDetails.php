<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Services\Sms\NoticeSms;
use App\Services\Sms\PhoneNumber;

/**
 * Tells a client the login of the account that the admin has made for them, by email and SMS. The password is
 * left out on purpose: the admin passes it on.
 */
class AccountDetails
{
    public function __construct(private Billing $billing, private NoticeSms $sms) {}

    /** @return array{email: bool, sms: ?bool} whether each went out; sms is null without a correct mobile number */
    public function send(User $client): array
    {
        $company = Setting::get('company_name');
        $login = route('login');
        $phone = PhoneNumber::normalize($client->phone);

        $email = $this->billing->notify($client, "Your {$company} account is ready",
            "Dear {$client->name},\n\nYour account has been created.\n\n== Account details ==\nName: {$client->name}\n"
            .($client->company ? "Company: {$client->company}\n" : '')
            .($client->phone ? "Mobile: {$client->phone}\n" : '')
            ."\n== Login ==\nURL: {$login}\nEmail: {$client->email}\nPassword: {$company} will give it to you separately\n"
            ."\nPlease change your password after the first login: ".route('client.profile'));

        // English and without the name: a Bangla letter would make it cost more SMS.
        $sms = $phone ? $this->sms->send($phone, "Your {$company} account is ready.\nLogin: {$login}\nEmail: {$client->email}\nWe will give you the password separately.") : null;

        return ['email' => $email, 'sms' => $sms];
    }
}
