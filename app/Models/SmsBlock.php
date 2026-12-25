<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsBlock extends Model
{
    protected $fillable = ['user_id', 'phone', 'reason'];
}
