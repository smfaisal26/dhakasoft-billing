<?php

namespace App\Services\Sms;

use App\Models\Setting;
use App\Models\SmsCampaign;
use App\Models\SmsGateway;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Billing;
use App\Services\Sms\Gateways\SendResult;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sends queued messages. Runs from cron every minute; small campaigns are also sent straight away.
 */
class SmsDispatcher
{
    /** Requests sent to the gateway at the same time. */
    private const CHUNK = 20;

    /** Campaigns up to this size go out during the request, so a one-time code does not wait for cron. */
    public const INSTANT_LIMIT = 10;

    public function __construct(private SmsWallet $wallet, private Billing $billing) {}

    /** Work through due campaigns in turn, so that a big one does not hold up the small ones. */
    public function run(int $seconds = 45): int
    {
        $this->settleAbandoned();
        $stopAt = microtime(true) + $seconds;
        $handled = 0;
        do {
            $before = $handled;
            foreach (SmsCampaign::due()->orderBy('id')->pluck('id') as $id) {
                if (microtime(true) >= $stopAt) {
                    return $handled;
                }
                $handled += $this->sendChunk($id);
            }
        } while ($handled > $before);

        return $handled;
    }

    public function sendNowIfSmall(SmsCampaign $campaign): void
    {
        if ($campaign->total <= self::INSTANT_LIMIT && SmsCampaign::due()->whereKey($campaign->id)->exists()) {
            $this->sendChunk($campaign->id);
        }
    }

    /** Stop a campaign and give back the money for everything that has not gone out. */
    public function cancel(SmsCampaign $campaign): void
    {
        DB::transaction(function () use ($campaign) {
            $campaign = SmsCampaign::with('user')->lockForUpdate()->findOrFail($campaign->id);
            if (! $campaign->isOpen()) {
                throw new SmsException('এই ক্যাম্পেইন আর বাতিল করা যাবে না।');
            }
            $campaign->update(['status' => 'cancelled', 'completed_at' => now()]);
            $this->cancelQueued($campaign);
        });
    }

    private function cancelQueued(SmsCampaign $campaign): void
    {
        $queued = $campaign->messages()->where('status', 'queued')->lockForUpdate()->get(['id', 'cost']);
        foreach ($queued->pluck('id')->chunk(500) as $ids) {
            SmsMessage::whereIn('id', $ids)->update(['status' => 'cancelled']);
        }
        $this->wallet->change($campaign->user, (int) $queued->sum('cost'), 'refund', "বাতিল: {$campaign->name}", ['campaign_id' => $campaign->id]);
    }

    /** @return int messages that got a final answer */
    private function sendChunk(int $campaignId): int
    {
        $campaign = SmsCampaign::with('gateway')->find($campaignId);
        if (! $campaign?->gateway?->isReady()) {
            return 0;
        }
        $messages = $this->claim($campaign);
        if ($messages->isEmpty()) {
            $this->completeIfDone($campaign);

            return 0;
        }

        try {
            $results = $campaign->gateway->driver()->send(
                $messages->mapWithKeys(fn (SmsMessage $m) => [$m->id => ['phone' => $m->phone, 'body' => $m->body]])->all(),
                $campaign->sender,
            );
        } catch (\Throwable $e) {
            Log::error('SMS gateway error: '.$e->getMessage());
            $results = [];
        }

        $handled = $this->record($campaign, $messages, $results);
        $this->pauseOnTrouble($campaign->gateway, $messages, $results);
        $this->completeIfDone($campaign);

        return $handled;
    }

    /** @return Collection<int, SmsMessage> */
    private function claim(SmsCampaign $campaign): Collection
    {
        return DB::transaction(function () use ($campaign) {
            $locked = SmsCampaign::lockForUpdate()->find($campaign->id);
            if (! $locked?->isOpen()) {
                return new Collection;
            }
            $messages = SmsMessage::where('campaign_id', $campaign->id)->where('status', 'queued')->orderBy('id')->limit(self::CHUNK)->lockForUpdate()->get();
            if ($messages->isNotEmpty()) {
                SmsMessage::whereIn('id', $messages->modelKeys())->update(['status' => 'sending', 'attempted_at' => now()]);
                $locked->update(['status' => 'sending']);
            }

            return $messages;
        });
    }

    /**
     * @param  Collection<int, SmsMessage>  $messages
     * @param  array<int, SendResult>  $results
     */
    private function record(SmsCampaign $campaign, Collection $messages, array $results): int
    {
        return DB::transaction(function () use ($campaign, $messages, $results) {
            $campaign = SmsCampaign::with('user')->lockForUpdate()->findOrFail($campaign->id);
            // Same lock order as a transfer between the two accounts, so they cannot deadlock.
            User::whereIn('id', array_filter([$campaign->user_id, $campaign->reseller_id]))->orderBy('id')->lockForUpdate()->get();
            $refund = 0;
            $billedParts = 0;
            $handled = 0;
            foreach ($messages as $message) {
                $result = $results[$message->id] ?? SendResult::unknown('গেটওয়ে থেকে উত্তর পাওয়া যায়নি');
                if ($result->status === 'halt') {
                    SmsMessage::whereKey($message->id)->update(['status' => 'queued']);

                    continue;
                }
                SmsMessage::whereKey($message->id)->update([
                    'status' => $result->status,
                    'reference' => $result->reference !== null ? mb_substr($result->reference, 0, 100) : null,
                    'error' => $result->error !== null ? mb_substr($result->error, 0, 250) : null,
                ]);
                $refund += $result->status === 'failed' ? $message->cost : 0;
                $billedParts += $result->status === 'failed' ? 0 : $message->parts;
                $handled++;
            }
            $this->wallet->change($campaign->user, $refund, 'refund', "ব্যর্থ SMS: {$campaign->name}", ['campaign_id' => $campaign->id]);
            $this->payMargin($campaign, $billedParts);
            if ($campaign->status === 'cancelled') {
                $this->cancelQueued($campaign); // cancelled while this chunk was at the gateway
            }

            return $handled;
        });
    }

    /**
     * Stop using a gateway whose account has a problem, instead of burning through the whole queue.
     *
     * @param  Collection<int, SmsMessage>  $messages
     * @param  array<int, SendResult>  $results
     */
    private function pauseOnTrouble(SmsGateway $gateway, Collection $messages, array $results): void
    {
        $reason = collect($results)->firstWhere('status', 'halt')?->error;
        if (! $reason && $messages->count() >= 5) {
            $noAnswer = $messages->every(fn (SmsMessage $m) => ($results[$m->id] ?? null)?->status === 'unknown' || ! isset($results[$m->id]));
            $reason = $noAnswer ? 'গেটওয়ে ঠিকমতো উত্তর দিচ্ছে না' : null;
        }
        if (! $reason || SmsGateway::whereKey($gateway->id)->whereNull('paused_reason')->update(['paused_reason' => mb_substr($reason, 0, 250)]) === 0) {
            return;
        }
        $this->billing->notifyAddress((string) Setting::get('company_email'), "SMS gateway paused - {$gateway->name}",
            "SMS sending through {$gateway->name} has stopped.\nReason: {$reason}\n\nFix the problem, then press \"আবার চালু করুন\" here: ".route('admin.sms.gateways'));
    }

    private function completeIfDone(SmsCampaign $campaign): void
    {
        SmsCampaign::whereKey($campaign->id)->whereIn('status', ['pending', 'sending'])
            ->whereDoesntHave('messages', fn ($q) => $q->whereIn('status', ['queued', 'sending']))
            ->update(['status' => 'completed', 'completed_at' => now()]);
    }

    /** Give the reseller the difference between their client's rate and their own, once an SMS is really used. */
    private function payMargin(SmsCampaign $campaign, int $parts): void
    {
        if ($campaign->reseller) {
            $this->wallet->change($campaign->reseller, $parts * $campaign->margin, 'margin', "{$campaign->user->name}: {$parts} SMS", ['campaign_id' => $campaign->id]);
        }
    }

    /** Messages left "sending" by a crashed run may have gone out, so they are closed rather than sent again. */
    private function settleAbandoned(): void
    {
        $stuck = fn () => SmsMessage::where('status', 'sending')->where('attempted_at', '<', now()->subMinutes(10));
        foreach ($stuck()->distinct()->pluck('campaign_id') as $id) {
            DB::transaction(function () use ($id, $stuck) {
                $campaign = SmsCampaign::with('user', 'reseller')->lockForUpdate()->findOrFail($id);
                $messages = $stuck()->where('campaign_id', $id)->lockForUpdate()->get(['id', 'parts']);
                SmsMessage::whereIn('id', $messages->modelKeys())->update(['status' => 'unknown', 'error' => 'পাঠানোর মাঝখানে প্রসেস বন্ধ হয়ে গেছে']);
                $this->payMargin($campaign, (int) $messages->sum('parts'));
            });
        }
    }
}
