<?php

namespace App\Services\Sms;

use App\Models\InvoiceItem;
use App\Models\SmsTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SmsCredits
{
    /**
     * The only place that changes a balance, so every change has a line in the ledger.
     *
     * @param  array<string, mixed>  $links  campaign_id or invoice_item_id
     */
    public function change(User $user, int $credits, string $type, string $description, array $links = []): void
    {
        if ($credits === 0) {
            return;
        }
        DB::transaction(function () use ($user, $credits, $type, $description, $links) {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $balance = $locked->sms_balance + $credits;
            if ($balance < 0) {
                throw new SmsException('পর্যাপ্ত SMS ক্রেডিট নেই। লাগবে '.number_format(-$credits).', আছে '.number_format($locked->sms_balance).'।');
            }
            $locked->forceFill(['sms_balance' => $balance])->save();
            SmsTransaction::create(['user_id' => $user->id, 'type' => $type, 'credits' => $credits, 'balance_after' => $balance, 'description' => $description] + $links);
            $user->setAttribute('sms_balance', $balance)->syncOriginalAttribute('sms_balance');
        });
    }

    /**
     * Move credits between a reseller and one of their clients. A negative amount takes them back.
     */
    public function transfer(User $reseller, User $client, int $credits): void
    {
        DB::transaction(function () use ($reseller, $client, $credits) {
            // Lock both rows in a fixed order so two opposite transfers cannot deadlock.
            User::whereIn('id', [$reseller->id, $client->id])->orderBy('id')->lockForUpdate()->get();
            $this->change($reseller, -$credits, 'transfer', ($credits > 0 ? 'ক্লায়েন্টকে দেওয়া: ' : 'ক্লায়েন্ট থেকে ফেরত: ').$client->name);
            $this->change($client, $credits, 'transfer', $credits > 0 ? 'রিসেলারের কাছ থেকে পাওয়া' : 'রিসেলার ফেরত নিয়েছেন');
        });
    }

    /** Add the credits of a paid package invoice line. */
    public function applyPurchase(InvoiceItem $item, User $user, string $invoiceNumber): void
    {
        if (! $item->sms_credits || SmsTransaction::where('invoice_item_id', $item->id)->exists()) {
            return;
        }
        $this->change($user, $item->sms_credits, 'purchase', "ইনভয়েস {$invoiceNumber}", ['invoice_item_id' => $item->id]);
    }
}
