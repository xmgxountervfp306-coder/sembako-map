<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commodity;
use App\Models\Market;
use App\Support\LatestData;
use Illuminate\Http\Request;

class CheapMarketController extends Controller
{
    /**
     * Publik: peringkat pasar paling murah.
     * Indeks harga = rata-rata (harga pasar / rata-rata harga semua pasar) per komoditas.
     * Indeks < 1 berarti lebih murah dari rata-rata.
     */
    public function index(Request $request)
    {
        $v = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'commodity_id' => ['nullable', 'integer', 'exists:commodities,id'],
            'limit' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $ids = Commodity::query()
            ->when($v['category_id'] ?? null, fn ($q, $x) => $q->where('category_id', $x))
            ->when($v['commodity_id'] ?? null, fn ($q, $x) => $q->where('id', $x))
            ->pluck('id')->all();

        $markets = Market::with('region:id,name')->where('is_active', true)->get()->keyBy('id');
        $latest = LatestData::prices($ids)->filter(fn ($p) => $markets->has($p->market_id));

        // Rata-rata harga per komoditas, hanya bila minimal 2 pasar melapor.
        $avg = $latest->groupBy('commodity_id')
            ->map(fn ($g) => $g->count() >= 2 ? (float) $g->avg('price') : null)->filter();

        $rows = $latest->filter(fn ($p) => $avg->has($p->commodity_id))
            ->groupBy('market_id')
            ->map(function ($g, $mid) use ($avg, $markets) {
                $idx = $g->avg(fn ($p) => (float) $p->price / $avg[$p->commodity_id]);
                $pct = round(($idx - 1) * 100, 1);
                $m = $markets[$mid];

                return [
                    'market_id' => $m->id, 'market' => $m->name, 'region' => $m->region->name, 'type' => $m->type,
                    'latitude' => $m->latitude, 'longitude' => $m->longitude,
                    'price_index' => round($idx, 3), 'percent_vs_average' => $pct,
                    'label' => abs($pct).'% '.($pct <= 0 ? 'lebih murah' : 'lebih mahal').' dari rata-rata',
                    'commodities_compared' => $g->count(),
                    'above_reference_count' => $g->where('is_above_reference', true)->count(),
                ];
            })
            ->sortBy('price_index')->values()->take($v['limit'] ?? 10);

        return response()->json(['count' => $rows->count(), 'data' => $rows]);
    }
}
