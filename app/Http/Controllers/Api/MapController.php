<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\Stock;
use Illuminate\Http\Request;

class MapController extends Controller
{
    /** Publik: GeoJSON FeatureCollection pasar, opsional dengan harga & stok satu komoditas. */
    public function index(Request $request)
    {
        $request->validate(['commodity_id' => ['nullable', 'integer', 'exists:commodities,id']]);

        $commodity = $request->filled('commodity_id') ? Commodity::findOrFail($request->commodity_id) : null;

        $prices = $commodity
            ? Price::where('commodity_id', $commodity->id)->orderByDesc('recorded_at')->orderByDesc('id')
                ->get()->unique('market_id')->keyBy('market_id')
            : collect();

        $stocks = $commodity ? Stock::where('commodity_id', $commodity->id)->get()->keyBy('market_id') : collect();

        $critical = Stock::whereIn('status', ['menipis', 'kosong'])
            ->selectRaw('market_id, COUNT(*) as c')->groupBy('market_id')->pluck('c', 'market_id');

        $features = Market::with('region:id,name')->where('is_active', true)->get()->map(function (Market $m) use ($prices, $stocks, $critical, $commodity) {
            $price = $prices->get($m->id);
            $stock = $stocks->get($m->id);

            return [
                'type' => 'Feature',
                'geometry' => ['type' => 'Point', 'coordinates' => [$m->longitude, $m->latitude]],
                'properties' => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'type' => $m->type,
                    'address' => $m->address,
                    'region' => $m->region->name,
                    'critical_stock_count' => (int) ($critical[$m->id] ?? 0),
                    'latest_price' => $price ? (float) $price->price : null,
                    'price_date' => $price?->recorded_at->toDateString(),
                    'above_reference' => $price?->is_above_reference,
                    'stock_quantity' => $stock ? (float) $stock->quantity : null,
                    'stock_status' => $stock?->status,
                    'citizen_status' => $stock?->citizen_status,
                ],
            ];
        })->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'commodity' => $commodity?->only(['id', 'name', 'unit', 'reference_price']),
            'features' => $features,
        ]);
    }
}
