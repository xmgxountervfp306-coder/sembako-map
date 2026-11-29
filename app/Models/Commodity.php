<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Commodity extends Model
{
    protected $fillable = ['category_id', 'name', 'unit', 'reference_price', 'description'];

    protected function casts(): array
    {
        return ['reference_price' => 'decimal:2'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    public function markets(): BelongsToMany
    {
        return $this->belongsToMany(Market::class, 'stocks')
            ->withPivot(['quantity', 'min_threshold', 'status'])->withTimestamps();
    }
}
