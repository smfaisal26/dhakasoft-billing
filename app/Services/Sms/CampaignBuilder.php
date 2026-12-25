<?php

namespace App\Services\Sms;

use App\Models\Setting;
use App\Models\SmsBlock;
use App\Models\SmsCampaign;
use App\Models\SmsGateway;
use App\Models\SmsMessage;
use App\Models\SmsSenderId;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turns a message and a list of numbers into a paid, queued campaign.
 */
class CampaignBuilder
{
    public const MAX_RECIPIENTS = 20000;

    public const MAX_PARTS = 10;

    public function __construct(private SmsWallet $wallet) {}

    /**
     * @param  array{name: string, message: string, type: string, sender?: ?string, scheduled_at?: mixed, source?: string, token?: ?string}  $data
     * @param  array<string, string>  $recipients  phone (8801...) => name
     */
    public function create(User $user, array $data, array $recipients): SmsCampaign
    {
        if (! $user->canUseSms()) {
            throw new SmsException('আপনার SMS অ্যাকাউন্ট বন্ধ আছে। সাপোর্টে যোগাযোগ করুন।');
        }
        $token = $data['token'] ?? null;
        if ($token && ($existing = SmsCampaign::where('user_id', $user->id)->where('token', $token)->first())) {
            return $existing;
        }

        [$gateway, $sender] = $this->route($user, $data['sender'] ?? null);
        $recipients = $this->withoutBlocked($user, $recipients);
        if (! $recipients) {
            throw new SmsException('কোনো সঠিক মোবাইল নম্বর পাওয়া যায়নি।');
        }
        if (count($recipients) > self::MAX_RECIPIENTS) {
            throw new SmsException('একবারে সর্বোচ্চ '.number_format(self::MAX_RECIPIENTS).' নম্বরে পাঠানো যায়।');
        }

        $masking = SmsRates::isMasking($sender);
        $rate = SmsRates::perPart($user, $masking);
        if ($rate === null) {
            throw new SmsException('আপনার অ্যাকাউন্টে SMS-এর রেট এখনো বসানো হয়নি। সাপোর্টে যোগাযোগ করুন।');
        }
        $reseller = $user->smsParent;
        $margin = $reseller ? $rate - (int) SmsRates::perPart($reseller, $masking) : 0;
        $rows = $this->render($data['message'], $recipients, $rate);
        $total = array_sum(array_column($rows, 'cost'));

        return DB::transaction(function () use ($user, $data, $gateway, $sender, $rows, $total, $token, $reseller, $margin) {
            // Locking the account first makes a double click wait here, then find the first campaign.
            User::lockForUpdate()->findOrFail($user->id);
            if ($token && ($existing = SmsCampaign::where('user_id', $user->id)->where('token', $token)->first())) {
                return $existing;
            }
            $campaign = SmsCampaign::create([
                'user_id' => $user->id,
                'gateway_id' => $gateway->id,
                'token' => $token,
                'name' => $data['name'],
                'sender' => $sender,
                'type' => $data['type'],
                'source' => $data['source'] ?? 'web',
                'message' => $data['message'],
                'status' => 'pending',
                'total' => count($rows),
                'cost' => $total,
                'reseller_id' => $reseller?->id,
                'margin' => $margin,
                'scheduled_at' => $data['scheduled_at'] ?? null,
            ]);
            $this->wallet->change($user, -$total, 'send', "{$campaign->name} (".count($rows).' নম্বর)', ['campaign_id' => $campaign->id]);
            foreach (array_chunk($rows, 500) as $chunk) {
                SmsMessage::insert(array_map(fn (array $row) => $row + ['campaign_id' => $campaign->id, 'status' => 'queued'], $chunk));
            }

            return $campaign;
        });
    }

    /** @return array{0: SmsGateway, 1: ?string} */
    private function route(User $user, ?string $sender): array
    {
        $gateway = SmsGateway::default();
        if (filled($sender)) {
            $approved = SmsSenderId::with('gateway')->where('user_id', $user->id)->where('sender', $sender)->where('status', 'approved')->first();
            if ($approved) {
                $gateway = $approved->gateway?->active ? $approved->gateway : $gateway;
                $sender = $approved->sender;
            } elseif (! in_array($sender, $gateway?->senderIdsFor($user) ?? [], true)) {
                throw new SmsException('এই Sender ID অনুমোদিত নয়।');
            }
        }
        if (! $gateway) {
            throw new SmsException('SMS পাঠানো এখন বন্ধ আছে। একটু পরে চেষ্টা করুন।');
        }

        return [$gateway, filled($sender) ? $sender : ($gateway->default_sender ?: null)];
    }

    /**
     * @param  array<string, string>  $recipients
     * @return array<string, string>
     */
    private function withoutBlocked(User $user, array $recipients): array
    {
        $blocked = SmsBlock::where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))->pluck('phone')->flip()->all();

        return array_diff_key($recipients, $blocked);
    }

    /**
     * @param  array<string, string>  $recipients
     * @return list<array{phone: string, body: string, parts: int, cost: int}>
     */
    private function render(string $message, array $recipients, int $rate): array
    {
        $rows = [];
        $parts = [];
        foreach ($recipients as $phone => $name) {
            $body = trim(strtr($message, ['{name}' => $name, '{phone}' => substr((string) $phone, 2)]));
            if (! isset($parts[$body])) {
                $this->checkBody($body);
                $parts[$body] = MessageParts::count($body);
            }
            $rows[] = ['phone' => (string) $phone, 'body' => $body, 'parts' => $parts[$body], 'cost' => $parts[$body] * $rate];
        }

        return $rows;
    }

    private function checkBody(string $body): void
    {
        if ($body === '') {
            throw new SmsException('মেসেজ খালি রাখা যাবে না।');
        }
        if (MessageParts::count($body) > self::MAX_PARTS) {
            throw new SmsException('মেসেজ বেশি বড়। সর্বোচ্চ '.self::MAX_PARTS.' SMS-এর সমান লেখা যাবে।');
        }
        foreach (preg_split('/[,\r\n]+/', (string) Setting::get('sms_blocked_words')) ?: [] as $word) {
            if (($word = trim($word)) !== '' && mb_stripos($body, $word) !== false) {
                throw new SmsException("মেসেজে \"{$word}\" শব্দটা ব্যবহার করা যাবে না।");
            }
        }
    }
}
