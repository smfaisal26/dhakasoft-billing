<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsTransaction extends Model
{
    public const TYPES = ['purchase' => 'কেনা', 'send' => 'পাঠানো', 'refund' => 'ফেরত', 'transfer' => 'ট্রান্সফার', 'adjust' => 'অ্যাডমিন'];

    protected $fillable = ['user_id', 'type', 'credits', 'balance_after', 'description', 'campaign_id', 'invoice_item_id'];

    protected function casts(): array
    {
        return ['credits' => 'integer', 'balance_after' => 'integer'];
    }
}
