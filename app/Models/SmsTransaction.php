<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsTransaction extends Model
{
    public const TYPES = ['topup' => 'টাকা যোগ', 'send' => 'পাঠানো', 'refund' => 'ফেরত', 'transfer' => 'ট্রান্সফার', 'margin' => 'লাভ', 'adjust' => 'অ্যাডমিন'];

    protected $fillable = ['user_id', 'type', 'amount', 'balance_after', 'description', 'campaign_id', 'invoice_item_id'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'balance_after' => 'integer'];
    }
}
