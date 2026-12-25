<?php

namespace App\Models;

use App\Services\Sms\Gateways\AlphaGateway;
use App\Services\Sms\Gateways\BulkSmsBdGateway;
use App\Services\Sms\Gateways\CustomGateway;
use App\Services\Sms\Gateways\GatewayDriver;
use App\Services\Sms\Gateways\TestGateway;
use Illuminate\Database\Eloquent\Model;

class SmsGateway extends Model
{
    public const DRIVERS = [
        'custom' => 'অন্য যেকোনো API (নিজে সেট করুন)',
        'bulksmsbd' => 'BulkSMSBD (bulksmsbd.net)',
        'alpha' => 'Alpha SMS (sms.net.bd)',
        'test' => 'টেস্ট মোড (আসল SMS যাবে না)',
    ];

    protected $fillable = ['name', 'driver', 'config', 'default_sender', 'is_default', 'active', 'paused_reason'];

    protected $hidden = ['config'];

    protected function casts(): array
    {
        return ['config' => 'encrypted:array', 'is_default' => 'boolean', 'active' => 'boolean'];
    }

    public static function default(): ?self
    {
        return static::where('active', true)->where('is_default', true)->first();
    }

    public function isReady(): bool
    {
        return $this->active && $this->paused_reason === null;
    }

    public function driver(): GatewayDriver
    {
        $config = $this->config ?? [];

        return match ($this->driver) {
            'bulksmsbd' => new BulkSmsBdGateway($config),
            'alpha' => new AlphaGateway($config),
            'custom' => new CustomGateway($config),
            'test' => new TestGateway,
        };
    }
}
