<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const HOSTING = 'hosting';

    public const SMS = 'sms';

    /** @var array<string, string> type => label */
    public const TYPES = [
        self::HOSTING => 'হোস্টিং',
        'website' => 'ওয়েবসাইট',
        self::SMS => 'Bulk SMS',
        'domain' => 'ডোমেইন',
        'service' => 'অন্যান্য সার্ভিস',
    ];

    protected $fillable = ['name', 'type', 'module', 'server_id', 'package_name', 'description', 'price_monthly', 'price_yearly', 'setup_fee', 'requires_domain', 'active', 'sort'];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'setup_fee' => 'decimal:2',
            'requires_domain' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /** @return array<string, float> available cycle => price */
    public function cycles(): array
    {
        $c = [];
        if ($this->price_monthly !== null) {
            $c['monthly'] = (float) $this->price_monthly;
        }
        if ($this->price_yearly !== null) {
            $c['yearly'] = (float) $this->price_yearly;
        }

        return $c;
    }
}
