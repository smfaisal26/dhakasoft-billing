<?php

namespace App\Models;

use App\Services\ClientMenu;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'company', 'address', 'status'];

    protected $attributes = ['sms_role' => 'client', 'sms_balance' => 0, 'sms_active' => true];

    protected $hidden = ['password', 'remember_token', 'sms_api_key', 'sms_api_key_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'sms_balance' => 'integer',
            'sms_rate' => 'integer',
            'sms_masking_rate' => 'integer',
            'sms_active' => 'boolean',
            'sms_api_key' => 'encrypted',
            'sms_menu' => 'boolean',
            'hidden_menus' => 'array',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function canUseSms(): bool
    {
        return $this->sms_active && $this->status === 'active' && ($this->smsParent === null || $this->smsParent->canUseSms());
    }

    /**
     * Whether BULK SMS is open to this account. The admin's choice for the account wins, then the one for its
     * reseller, then the general setting.
     */
    public function hasSmsMenu(): bool
    {
        return $this->isAdmin() || ($this->sms_menu ?? $this->smsParent?->hasSmsMenu() ?? Setting::get('sms_enabled') === '1');
    }

    /** Whether this account gets a client panel menu: the admin's choice for the account, else the one for everyone. */
    public function hasMenu(string $key): bool
    {
        if (! isset(ClientMenu::items()[$key])) {
            return false;
        }
        if ($key === ClientMenu::SMS) {
            return $this->hasSmsMenu();
        }

        // Packages are not for a reseller's client, and the SMS site has nothing else to order.
        if ($key === 'order' && config('app.sms_only') && $this->sms_parent_id !== null) {
            return false;
        }

        return $this->isAdmin() || ! in_array($key, $this->hidden_menus ?? ClientMenu::hiddenByDefault(), true);
    }

    public function hasOwnMenus(): bool
    {
        return $this->hidden_menus !== null || $this->sms_menu !== null;
    }

    /** The admin page with an account's SMS balance and rate. The SMS site shows them on the client page itself. */
    public static function smsAdminRoute(): string
    {
        return config('app.sms_only') ? 'admin.clients.show' : 'admin.sms.customers.show';
    }

    public function isSmsReseller(): bool
    {
        return $this->sms_role === 'reseller';
    }

    /** The reseller this account belongs to. */
    public function smsParent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sms_parent_id');
    }

    public function smsClients(): HasMany
    {
        return $this->hasMany(self::class, 'sms_parent_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
