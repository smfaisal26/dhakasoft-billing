<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TldPrice extends Model
{
    protected $fillable = ['tld', 'register_price', 'renew_price', 'transfer_price', 'auto_register', 'active', 'sort'];

    protected function casts(): array
    {
        return [
            'register_price' => 'decimal:2',
            'renew_price' => 'decimal:2',
            'transfer_price' => 'decimal:2',
            'auto_register' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /**
     * Longest matching active TLD for a domain ("shop.com.bd" matches "com.bd" before "bd").
     */
    public static function forDomain(string $domain): ?self
    {
        $parts = explode('.', strtolower($domain));
        for ($i = 1; $i < count($parts); $i++) {
            $tld = implode('.', array_slice($parts, $i));
            if ($price = static::where('tld', $tld)->where('active', true)->first()) {
                return $price;
            }
        }

        return null;
    }
}
