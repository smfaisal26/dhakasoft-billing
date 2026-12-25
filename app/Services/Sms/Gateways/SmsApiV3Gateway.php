<?php

namespace App\Services\Sms\Gateways;

use App\Services\Sms\MessageParts;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * The "smsapiv3" platform used by FastSMSBD and several other Bangladeshi companies, each on its own address.
 * Documented at https://sms.automas.com.bd/api.
 */
class SmsApiV3Gateway extends HttpGateway
{
    public const DEFAULT_URL = 'https://smsapi.fastsmsbd.com/smsapiv3';

    /** Codes about the account rather than about one SMS. */
    private const ACCOUNT_ERRORS = [
        103 => 'অ্যাকাউন্ট যাচাই হয়নি', 104 => 'অ্যাকাউন্ট পাওয়া যায়নি', 106 => 'API key ভুল', 107 => 'অ্যাকাউন্ট বন্ধ',
        108 => 'সার্ভারের IP হোয়াইটলিস্ট করা নেই', 109 => 'API ব্যবহারের অনুমতি নেই', 1000 => 'গেটওয়েতে ব্যালান্স শেষ',
    ];

    private const MESSAGE_ERRORS = [
        101 => 'মেসেজের দৈর্ঘ্য ঠিক নেই', 102 => 'Sender ID ঠিক নেই বা অনুমোদিত নয়', 105 => 'মোবাইল নম্বর ঠিক নেই',
        110 => 'নম্বরটা DND তালিকায় আছে', 111 => 'মেসেজে নিষিদ্ধ শব্দ আছে', 2300 => 'এই নম্বরে পাঠানোর পথ নেই', 2400 => 'এই নম্বরে পাঠানোর অনুমতি নেই',
        2000 => 'অপারেটর এখন বন্ধ', 3000 => 'অপারেটর এখন বন্ধ', 4000 => 'অপারেটর এখন বন্ধ',
    ];

    protected function request(PendingRequest $http, string $phone, string $body, ?string $sender): mixed
    {
        return $http->get((string) ($this->config['url'] ?? self::DEFAULT_URL), [
            'apikey' => (string) ($this->config['api_key'] ?? ''),
            'sender' => (string) $sender,
            'msisdn' => $phone,
            'smstext' => $body,
        ] + (MessageParts::isUnicode($body) ? ['smsformat' => 8] : []));
    }

    protected function interpret(Response $response): SendResult
    {
        $code = $response->json('response.0.status');
        if (! is_numeric($code)) {
            return SendResult::unknown('SMS API: HTTP '.$response->status());
        }
        $code = (int) $code;
        if ($code === 0) {
            return SendResult::sent((string) $response->json('response.0.id'));
        }
        if (isset(self::ACCOUNT_ERRORS[$code])) {
            return SendResult::halt("SMS API {$code}: ".self::ACCOUNT_ERRORS[$code]);
        }

        // Anything undocumented, and 3300 (system error), may still have gone out.
        return isset(self::MESSAGE_ERRORS[$code])
            ? SendResult::failed("SMS API {$code}: ".self::MESSAGE_ERRORS[$code])
            : SendResult::unknown("SMS API {$code}: গেটওয়ের সমস্যা");
    }

    public function balance(): ?string
    {
        return null;
    }
}
