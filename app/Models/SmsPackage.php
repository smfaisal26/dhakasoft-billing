<?php

namespace App\Models;

use Database\Factories\SmsPackageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmsPackage extends Model
{
    /** @use HasFactory<SmsPackageFactory> */
    use HasFactory;

    protected $fillable = ['name', 'audience', 'credits', 'price', 'active', 'sort'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'active' => 'boolean', 'credits' => 'integer'];
    }

    public function rate(): float
    {
        return $this->credits > 0 ? round((float) $this->price / $this->credits, 3) : 0;
    }
}
