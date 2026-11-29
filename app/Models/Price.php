<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Price extends Model
{
    protected $fillable = [
        'market_id', 'commodity_id', 'recorded_by', 'price', 'recorded_at',
        'source', 'note', 'is_above_reference',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'recorded_at' => 'date:Y-m-d',
            'is_above_reference' => 'boolean',
        ];
    }

    /** Aturan bisnis: tandai harga yang melampaui harga acuan (HET/HAP). */
    public static function exceeds(Commodity $commodity, float|string $price): bool
    {
        return $commodity->reference_price !== null && (float) $price > (float) $commodity->reference_price;
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
