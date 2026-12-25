<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsContact extends Model
{
    protected $fillable = ['group_id', 'name', 'phone'];
}
