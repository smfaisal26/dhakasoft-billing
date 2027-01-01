<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An event for Meta's Conversions API. */
class MetaEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['name', 'event_id', 'payload', 'status', 'error', 'sent_at'];

    protected $attributes = ['status' => 'pending'];

    protected $hidden = ['payload'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'sent_at' => 'datetime'];
    }
}
