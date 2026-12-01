<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commodity;
use App\Models\Market;
use App\Support\Geo;
use App\Support\LatestData;
use Illuminate\Http\Request;

class CalculatorController extends Controller
{
    /** Publik: hitung total belanja per pasar, validasi kecukupan stok, dan tentukan yang termurah. */
    public function compare(Request $request)
    {
        $v = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.commodity_id' => ['required', 'integer', 'distinct', 'exists:commodities,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:10000'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
        ]);

        $items = collect($v['items']);
        $ids = $items->pluck('commodity_id')->all();
        $commodities = Commodity::whereIn('id', $ids)->get()->keyBy('id');
        $prices = LatestData::prices($ids);
        $stocks = LatestData::stocks($ids);
        $hasOrigin = isset($v['lat'], $v['lng']);

        $rows = Market::with('region:id,name')->where('is_active', true)->get()
            ->map(function (Market $m) use ($items, $commodities, $prices, $stocks, $hasOrigin, $v) {
                $lines = [];
                $total = 0.0;
                $missing = 0;
                $stockIssues = 0;

                foreach ($items as $it) {
                    $c = $commodities[$it['commodity_id']];
                    $key = $m->id.':'.$c->id;
                    $p = $prices->get($key);
                    $s = $stocks->get($key);
                    $qty = (float) $it['quantity'];
                    $unit = $p ? (float) $p->price : null;
                    $sub = $unit !== null ? round($unit * $qty, 2) : null;
                    $sufficient = $s ? ((float) $s->quantity >= $qty) : null;

                    if ($unit === null) { $missing++; } else { $total += $sub; }
                    if ($sufficient === false) { $stockIssues++; }

                    $lines[] = [
                        'commodity_id' => $c->id, 'commodity' => $c->name, 'unit' => $c->unit,
                        'quantity' => $qty, 'unit_price' => $unit, 'subtotal' => $sub,
                        'stock_available' => $s ? (float) $s->quantity : null,
                        'stock_sufficient' => $sufficient,
                    ];
                }

                $row = [
                    'market_id' => $m->id, 'market' => $m->name, 'region' => $m->region->name,
                    'total' => round($total, 2), 'complete' => $missing === 0, 'missing_items' => $missing,
                    'stock_issues' => $stockIssues, 'all_in_stock' => $stockIssues === 0, 'lines' => $lines,
                ];

                if ($hasOrigin) {
                    $row['distance_km'] = Geo::distanceKm($v['lat'], $v['lng'], $m->latitude, $m->longitude);
                    $row['route_url'] = Geo::routeUrl($v['lat'], $v['lng'], $m->latitude, $m->longitude);
                }

                return $row;
            });

        $complete = $rows->where('complete', true);
        $eligible = $complete->where('all_in_stock', true);
        $pool = $eligible->isNotEmpty() ? $eligible : $complete;
        $cheapest = $pool->sortBy('total')->first();
        $priciest = $complete->sortByDesc('total')->first();

        return response()->json([
            'summary' => [
                'items' => $items->count(),
                'markets_compared' => $rows->count(),
                'markets_complete' => $complete->count(),
                'cheapest' => $cheapest ? ['market_id' => $cheapest['market_id'], 'market' => $cheapest['market'], 'total' => $cheapest['total']] : null,
                'max_saving' => ($cheapest && $priciest) ? round($priciest['total'] - $cheapest['total'], 2) : 0,
                'note' => ($cheapest && $eligible->isEmpty())
                    ? 'Tidak ada pasar dengan stok cukup untuk semua barang; hasil termurah mengabaikan validasi stok.'
                    : null,
            ],
            'data' => $rows->sortBy([['complete', 'desc'], ['total', 'asc']])->values(),
        ]);
    }
}
