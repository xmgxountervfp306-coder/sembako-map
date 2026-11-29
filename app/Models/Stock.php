<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    protected $fillable = ['market_id', 'commodity_id', 'updated_by', 'quantity', 'min_threshold', 'status', 'citizen_status', 'citizen_status_at'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'min_threshold' => 'decimal:2', 'citizen_status_at' => 'datetime'];
    }

    /** Aturan bisnis: status stok dihitung otomatis dari jumlah dan ambang minimum. */
    public static function statusFor(float|string $quantity, float|string $threshold): string
    {
        if ((float) $quantity <= 0) {
            return 'kosong';
        }
        return (float) $quantity <= (float) $threshold ? 'menipis' : 'aman';
    }

    protected static function booted(): void
    {
        static::saving(function (Stock $s) {
            $s->min_threshold ??= 50;
            $s->status = self::statusFor($s->quantity ?? 0, $s->min_threshold);
        });
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }
}
