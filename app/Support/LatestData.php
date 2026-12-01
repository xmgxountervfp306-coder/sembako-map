<?php

namespace App\Support;

use App\Models\Price;
use App\Models\Stock;
use Illuminate\Support\Collection;

class LatestData
{
    /** Harga terbaru per pasar & komoditas, dengan kunci "market_id:commodity_id". */
    public static function prices(array $commodityIds): Collection
    {
        return Price::whereIn('commodity_id', $commodityIds)
            ->orderByDesc('recorded_at')->orderByDesc('id')->get()
            ->unique(fn ($p) => $p->market_id.':'.$p->commodity_id)
            ->keyBy(fn ($p) => $p->market_id.':'.$p->commodity_id);
    }

    /** Stok per pasar & komoditas, dengan kunci "market_id:commodity_id". */
    public static function stocks(array $commodityIds): Collection
    {
        return Stock::whereIn('commodity_id', $commodityIds)->get()
            ->keyBy(fn ($s) => $s->market_id.':'.$s->commodity_id);
    }
}
