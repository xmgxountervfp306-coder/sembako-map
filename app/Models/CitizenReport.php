<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenReport extends Model
{
    protected $fillable = [
        'market_id', 'commodity_id', 'reporter_name', 'reporter_contact', 'reported_price',
        'stock_status', 'note', 'status', 'reviewed_by', 'reviewed_at', 'review_note', 'price_id',
    ];

    protected function casts(): array
    {
        return ['reported_price' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
