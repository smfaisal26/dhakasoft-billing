<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsMessage extends Model
{
    public const STATUSES = ['queued' => 'অপেক্ষায়', 'sending' => 'যাচ্ছে', 'sent' => 'পাঠানো হয়েছে', 'failed' => 'ব্যর্থ', 'unknown' => 'অনিশ্চিত', 'cancelled' => 'বাতিল'];

    public $timestamps = false;

    protected $fillable = ['campaign_id', 'phone', 'body', 'parts', 'credits', 'status', 'reference', 'error', 'attempted_at'];

    protected function casts(): array
    {
        return ['attempted_at' => 'datetime', 'credits' => 'integer', 'parts' => 'integer'];
    }
}
