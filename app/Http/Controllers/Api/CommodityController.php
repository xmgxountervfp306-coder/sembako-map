<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommodityRequest;
use App\Models\Commodity;
use App\Models\Price;
use Illuminate\Http\Request;

class CommodityController extends Controller
{
    public function index(Request $request)
    {
        $q = Commodity::with('category:id,name')
            ->when($request->category_id, fn ($q, $v) => $q->where('category_id', $v))
            ->when($request->search, fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->orderBy('name');

        return response()->json($q->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function show(Commodity $commodity)
    {
        return response()->json(['data' => $commodity->load('category:id,name')]);
    }

    public function store(CommodityRequest $request)
    {
        $commodity = Commodity::create($request->validated());
        return response()->json(['message' => 'Komoditas dibuat.', 'data' => $commodity->load('category:id,name')], 201);
    }

    public function update(CommodityRequest $request, Commodity $commodity)
    {
        $commodity->update($request->validated());
        return response()->json(['message' => 'Komoditas diperbarui.', 'data' => $commodity->load('category:id,name')]);
    }

    public function destroy(Commodity $commodity)
    {
        $commodity->delete();
        return response()->noContent();
    }

    /** Publik: bandingkan harga terbaru komoditas di semua pasar. */
    public function compare(Commodity $commodity)
    {
        $latest = Price::with('market.region:id,name')
            ->where('commodity_id', $commodity->id)
            ->whereHas('market', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('recorded_at')->orderByDesc('id')
            ->get()->unique('market_id')->sortBy('price')->values();

        $rows = $latest->map(fn ($p) => [
            'market_id' => $p->market_id,
            'market' => $p->market->name,
            'region' => $p->market->region->name,
            'price' => (float) $p->price,
            'recorded_at' => $p->recorded_at->toDateString(),
            'above_reference' => $p->is_above_reference,
        ]);

        return response()->json([
            'commodity' => $commodity->only(['id', 'name', 'unit', 'reference_price']),
            'summary' => [
                'markets_reporting' => $rows->count(),
                'min' => $rows->min('price'),
                'max' => $rows->max('price'),
                'avg' => $rows->isEmpty() ? null : round($rows->avg('price'), 2),
                'cheapest_market' => $rows->first()['market'] ?? null,
                'most_expensive_market' => $rows->last()['market'] ?? null,
            ],
            'data' => $rows,
        ]);
    }

    /** Publik: tren harga harian (rata-rata, min, maks). */
    public function trend(Request $request, Commodity $commodity)
    {
        $request->validate([
            'days' => ['nullable', 'integer', 'between:1,90'],
            'market_id' => ['nullable', 'integer', 'exists:markets,id'],
        ]);
        $days = $request->integer('days', 30);

        $rows = Price::where('commodity_id', $commodity->id)
            ->whereDate('recorded_at', '>=', now()->subDays($days)->toDateString())
            ->when($request->market_id, fn ($q, $v) => $q->where('market_id', $v))
            ->selectRaw('recorded_at as date, ROUND(AVG(price),2) as avg_price, MIN(price) as min_price, MAX(price) as max_price, COUNT(*) as samples')
            ->groupBy('recorded_at')->orderBy('recorded_at')->get();

        return response()->json([
            'commodity' => $commodity->only(['id', 'name', 'unit', 'reference_price']),
            'days' => $days,
            'data' => $rows,
        ]);
    }
}
