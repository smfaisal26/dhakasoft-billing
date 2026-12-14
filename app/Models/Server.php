<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    protected $fillable = ['name', 'hostname', 'port', 'username', 'api_token', 'verify_ssl', 'nameserver1', 'nameserver2', 'max_accounts', 'active'];

    protected $hidden = ['api_token'];

    protected function casts(): array
    {
        return [
            'api_token' => 'encrypted',
            'verify_ssl' => 'boolean',
            'active' => 'boolean',
            'port' => 'integer',
            'max_accounts' => 'integer',
        ];
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function isFull(): bool
    {
        return $this->max_accounts > 0
            && $this->services()->whereIn('status', ['active', 'suspended'])->count() >= $this->max_accounts;
    }

    public function whmUrl(): string
    {
        return 'https://'.$this->hostname.':'.$this->port;
    }

    public function cpanelUrl(): string
    {
        return 'https://'.$this->hostname.':2083';
    }
}
