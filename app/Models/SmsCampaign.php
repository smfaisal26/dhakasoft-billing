<?php

namespace App\Models;

use App\Services\Sms\PromoWindow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SmsCampaign extends Model
{
    public const STATUSES = ['pending' => 'অপেক্ষায়', 'sending' => 'যাচ্ছে', 'completed' => 'সম্পন্ন', 'cancelled' => 'বাতিল'];

    protected $fillable = ['user_id', 'gateway_id', 'token', 'name', 'sender', 'type', 'source', 'message', 'status', 'total', 'cost', 'reseller_id', 'margin', 'scheduled_at', 'completed_at'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'completed_at' => 'datetime', 'cost' => 'integer', 'margin' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The reseller who earns the margin on this campaign. */
    public function reseller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reseller_id');
    }

    public function gateway(): BelongsTo
    {
        return $this->belongsTo(SmsGateway::class, 'gateway_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SmsMessage::class, 'campaign_id');
    }

    /** Its phone number stands for the campaign in the report list. */
    public function firstMessage(): HasOne
    {
        return $this->hasOne(SmsMessage::class, 'campaign_id')->oldestOfMany();
    }

    /** Campaigns whose time has come. Promotional ones wait until the allowed hours. */
    public function scopeDue(Builder $query): void
    {
        $query->whereIn('status', ['pending', 'sending'])
            ->where(fn (Builder $q) => $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()))
            ->when(! PromoWindow::isOpen(), fn (Builder $q) => $q->where('type', '!=', 'promotional'));
    }

    public function scopeWithProgress(Builder $query): void
    {
        $query->withCount([
            'messages as sent_count' => fn (Builder $q) => $q->where('status', 'sent'),
            'messages as failed_count' => fn (Builder $q) => $q->whereIn('status', ['failed', 'unknown']),
        ]);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'sending'], true);
    }
}
