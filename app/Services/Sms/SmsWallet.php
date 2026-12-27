<?php

namespace App\Services\Sms;

use App\Models\Invoice;
use App\Models\SmsTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SmsWallet
{
    /**
     * The only place that changes a balance, so every change has a line in the ledger.
     *
     * @param  array<string, mixed>  $links  campaign_id or invoice_item_id
     * @param  int  $amount  in SmsMoney units, negative to take money out
     */
    public function change(User $user, int $amount, string $type, string $description, array $links = []): void
    {
        if ($amount === 0) {
            return;
        }
        DB::transaction(function () use ($user, $amount, $type, $description, $links) {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $balance = $locked->sms_balance + $amount;
            if ($balance < 0) {
                throw new SmsException('পর্যাপ্ত ব্যালান্স নেই। লাগবে '.SmsMoney::format(-$amount).', আছে '.SmsMoney::format($locked->sms_balance).'।');
            }
            $locked->forceFill(['sms_balance' => $balance])->save();
            SmsTransaction::create(['user_id' => $user->id, 'type' => $type, 'amount' => $amount, 'balance_after' => $balance, 'description' => $description] + $links);
            $user->setAttribute('sms_balance', $balance)->syncOriginalAttribute('sms_balance');
        });
    }

    /**
     * Move money between a reseller and one of their clients. A negative amount takes them back.
     */
    public function transfer(User $reseller, User $client, int $amount): void
    {
        DB::transaction(function () use ($reseller, $client, $amount) {
            // Lock both rows in a fixed order so two opposite transfers cannot deadlock.
            User::whereIn('id', [$reseller->id, $client->id])->orderBy('id')->lockForUpdate()->get();
            $this->change($reseller, -$amount, 'transfer', ($amount > 0 ? 'ক্লায়েন্টকে দেওয়া: ' : 'ক্লায়েন্ট থেকে ফেরত: ').$client->name);
            $this->change($client, $amount, 'transfer', $amount > 0 ? 'রিসেলারের কাছ থেকে পাওয়া' : 'রিসেলার ফেরত নিয়েছেন');
        });
    }

    /** Add the Bulk SMS money of a paid invoice, once, and give the client the rate of a package on it. */
    public function applyTopup(Invoice $invoice): void
    {
        $lines = $invoice->items()->where('sms_topup', true)->orderBy('id')->pluck('id');
        if ($lines->isEmpty() || SmsTransaction::whereIn('invoice_item_id', $lines)->exists()) {
            return;
        }
        $this->change($invoice->user, SmsMoney::toUnits($invoice->smsTopupAmount()), 'topup', "ইনভয়েস {$invoice->number}", ['invoice_item_id' => $lines->first()]);
        foreach ($invoice->items()->whereNotNull('sms_pack')->get() as $item) {
            $this->applyPackRate($invoice->user, SmsMoney::toUnits($item->rate), $item->sms_pack === 'masking');
        }
    }

    /** A package only ever lowers the rate, so money already in the balance keeps buying as many SMS. */
    private function applyPackRate(User $user, int $rate, bool $masking): void
    {
        $current = SmsRates::perPart($user, $masking);
        if ($current === null || $rate < $current) {
            $user->forceFill([$masking ? 'sms_masking_rate' : 'sms_rate' => $rate])->save();
        }
    }
}
