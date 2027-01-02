<?php

namespace App\Models;

use App\Services\Sms\SmsMoney;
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

    /** @return array<string, string> the types this installation sells */
    public static function types(): array
    {
        if (config('app.sms_only')) {
            return [self::SMS => self::TYPES[self::SMS]];
        }

        return config('app.sms_url') ? array_diff_key(self::TYPES, [self::SMS => '']) : self::TYPES;
    }

    protected $fillable = ['name', 'type', 'module', 'server_id', 'package_name', 'description', 'price_monthly', 'price_yearly', 'price_once', 'setup_fee', 'requires_domain', 'active', 'sort', 'sms_rate', 'sms_masking', 'sms_validity'];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'price_once' => 'decimal:2',
            'setup_fee' => 'decimal:2',
            'sms_rate' => 'decimal:4',
            'sms_masking' => 'boolean',
            'requires_domain' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /** A Bulk SMS package is paid once and has its own rate per SMS. Older Bulk SMS products renew instead. */
    public function isSmsPack(): bool
    {
        return $this->type === self::SMS && (float) $this->sms_rate > 0 && $this->price_once !== null;
    }

    /**
     * A reseller's client gets SMS balance from the reseller, so packages are not for them.
     * Once SMS has its own site, nobody can buy SMS here.
     */
    public function isOpenTo(?User $user): bool
    {
        if ($this->type === self::SMS && config('app.sms_url')) {
            return false;
        }

        return ! $this->isSmsPack() || $user?->sms_parent_id === null;
    }

    /** How many SMS the recharge amount buys at the package's rate. */
    public function smsQuantity(): int
    {
        return intdiv(SmsMoney::toUnits((string) $this->price_once), SmsMoney::toUnits((string) $this->sms_rate));
    }

    public function smsRateLabel(): string
    {
        return SmsMoney::format(SmsMoney::toUnits((string) $this->sms_rate));
    }

    public function smsKind(): string
    {
        return $this->sms_masking ? 'masking' : 'non-masking';
    }

    /**
     * The description as rows of a package card. "Label: value" lines become a label and a value.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function descriptionRows(): array
    {
        $lines = array_filter(array_map('trim', explode("\n", (string) $this->description)), 'filled');

        return array_values(array_map(fn (string $line): array => array_map('trim', explode(':', $line, 2)) + [1 => ''], $lines));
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
        if ($this->isSmsPack()) {
            return ['once' => (float) $this->price_once];
        }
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
