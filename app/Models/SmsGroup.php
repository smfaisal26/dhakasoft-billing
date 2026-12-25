<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmsGroup extends Model
{
    protected $fillable = ['user_id', 'name'];

    public function contacts(): HasMany
    {
        return $this->hasMany(SmsContact::class, 'group_id');
    }
}
