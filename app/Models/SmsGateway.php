<?php

namespace App\Models;

use App\Services\Sms\Gateways\AlphaGateway;
use App\Services\Sms\Gateways\BulkSmsBdGateway;
use App\Services\Sms\Gateways\CustomGateway;
use App\Services\Sms\Gateways\GatewayDriver;
use App\Services\Sms\Gateways\SmsApiV3Gateway;
use App\Services\Sms\Gateways\TestGateway;
use App\Services\Sms\SmsRates;
use Illuminate\Database\Eloquent\Model;

class SmsGateway extends Model
{
    public const DRIVERS = [
        'smsapiv3' => 'FastSMSBD',
        'custom' => 'অন্য API',
        'bulksmsbd' => 'BulkSMSBD (bulksmsbd.net)',
        'alpha' => 'Alpha SMS (sms.net.bd)',
        'test' => 'টেস্ট মোড (আসল SMS যাবে না)',
    ];

    protected $fillable = ['name', 'driver', 'config', 'default_sender', 'is_default', 'active', 'paused_reason'];

    protected $hidden = ['config'];

    protected $attributes = ['driver' => 'smsapiv3'];

    protected function casts(): array
    {
        return ['config' => 'encrypted:array', 'is_default' => 'boolean', 'active' => 'boolean'];
    }

    public static function default(): ?self
    {
        return static::where('active', true)->where('is_default', true)->first();
    }

    /** Which driver talks to the company at this address, or null when it is not a known one. */
    public static function driverFor(string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return match (true) {
            preg_match('/(^|\.)bulksmsbd\.net$/', $host) === 1 => 'bulksmsbd',
            preg_match('/(^|\.)sms\.net\.bd$/', $host) === 1 => 'alpha',
            $host !== '' && str_ends_with(strtolower(rtrim((string) parse_url($url, PHP_URL_PATH), '/')), '/smsapiv3') => 'smsapiv3',
            default => null,
        };
    }

    /**
     * Every sender ID set on this gateway, the default one first.
     *
     * @return list<string>
     */
    public function senderIds(): array
    {
        return $this->config['senders'] ?? array_values(array_filter([$this->default_sender]));
    }

    /**
     * The sender IDs an account may pick without an approval of its own. Numbers are open to all. Brand names
     * are for the admin only, so that no client can send under somebody else's name.
     *
     * @return list<string>
     */
    public function senderIdsFor(User $user): array
    {
        return $user->isAdmin() ? $this->senderIds() : array_values(array_filter($this->senderIds(), fn (string $s) => ! SmsRates::isMasking($s)));
    }

    public function isReady(): bool
    {
        return $this->active && $this->paused_reason === null;
    }

    public function driver(): GatewayDriver
    {
        $config = $this->config ?? [];

        return match ($this->driver) {
            'smsapiv3' => new SmsApiV3Gateway($config),
            'bulksmsbd' => new BulkSmsBdGateway($config),
            'alpha' => new AlphaGateway($config),
            'custom' => new CustomGateway($config),
            'test' => new TestGateway,
        };
    }
}
