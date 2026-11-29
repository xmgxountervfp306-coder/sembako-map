<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = ['name', 'city'];

    public function markets(): HasMany
    {
        return $this->hasMany(Market::class);
    }
}
