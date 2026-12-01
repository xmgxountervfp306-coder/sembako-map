<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesMarket;
use App\Http\Controllers\Controller;
use App\Http\Requests\MarketRequest;
use App\Models\Market;
use App\Support\Geo;
use App\Support\LatestData;
use Illuminate\Http\Request;

class MarketController extends Controller
{
    use AuthorizesMarket;

    public function index(Request $request)
    {
        $q = Market::with(['region:id,name', 'manager:id,name'])
            ->when($request->region_id, fn ($q, $v) => $q->where('region_id', $v))
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->search, fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->orderBy('name');

        return response()->json($q->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function show(Market $market)
    {
        return response()->json(['data' => $market->load([
            'region:id,name,city', 'manager:id,name', 'stocks.commodity:id,name,unit',
        ])]);
    }

    public function store(MarketRequest $request)
    {
        $data = $request->validated();
        if (! $request->user()->isAdmin()) {
            $data['user_id'] = $request->user()->id; // penjual hanya membuat toko miliknya sendiri
        }
        $market = Market::create($data);
        return response()->json(['message' => 'Pasar dibuat.', 'data' => $market->load('region:id,name')], 201);
    }

    public function update(MarketRequest $request, Market $market)
    {
        $this->authorizeMarket($request, $market);
        $data = $request->validated();
        if (! $request->user()->isAdmin()) {
            unset($data['user_id']); // hanya admin yang boleh memindahkan pengelola
        }
        $market->update($data);
        return response()->json(['message' => 'Pasar diperbarui.', 'data' => $market->load('region:id,name')]);
    }

    public function destroy(Request $request, Market $market)
    {
        $this->authorizeMarket($request, $market);
        if ($market->prices()->exists()) {
            return response()->json(['message' => 'Pasar memiliki riwayat harga. Nonaktifkan pasar (is_active=false) alih-alih menghapus.'], 409);
        }
        $market->delete();
        return response()->noContent();
    }

    /** Publik: cari toko/pasar terdekat dari koordinat pengguna, lengkap dengan tautan rute. */
    public function nearby(Request $request)
    {
        $v = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
            'q' => ['nullable', 'string', 'max:100'],
            'commodity_id' => ['nullable', 'integer', 'exists:commodities,id'],
            'sort' => ['nullable', 'in:distance,price'],
        ]);

        $radius = (float) ($v['radius_km'] ?? 10);
        $cid = $v['commodity_id'] ?? null;
        $prices = $cid ? LatestData::prices([$cid]) : collect();
        $stocks = $cid ? LatestData::stocks([$cid]) : collect();

        $rows = Market::with('region:id,name')->where('is_active', true)
            ->when($v['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$s}%")->orWhere('address', 'like', "%{$s}%")
                ->orWhereHas('region', fn ($r) => $r->where('name', 'like', "%{$s}%"))))
            ->get()
            ->map(function (Market $m) use ($v, $cid, $prices, $stocks) {
                $key = $m->id.':'.$cid;
                $p = $prices->get($key);
                $s = $stocks->get($key);

                return [
                    'id' => $m->id, 'name' => $m->name, 'type' => $m->type,
                    'region' => $m->region->name, 'address' => $m->address,
                    'latitude' => $m->latitude, 'longitude' => $m->longitude,
                    'distance_km' => Geo::distanceKm($v['lat'], $v['lng'], $m->latitude, $m->longitude),
                    'route_url' => Geo::routeUrl($v['lat'], $v['lng'], $m->latitude, $m->longitude),
                    'latest_price' => $p ? (float) $p->price : null,
                    'stock_status' => $s?->status,
                    'stock_quantity' => $s ? (float) $s->quantity : null,
                ];
            })
            ->filter(fn ($r) => $r['distance_km'] <= $radius);

        $rows = ($v['sort'] ?? 'distance') === 'price'
            ? $rows->sortBy(fn ($r) => $r['latest_price'] ?? PHP_INT_MAX)
            : $rows->sortBy('distance_km');
        $rows = $rows->values();

        return response()->json([
            'origin' => ['lat' => (float) $v['lat'], 'lng' => (float) $v['lng']],
            'radius_km' => $radius,
            'count' => $rows->count(),
            'nearest' => $rows->sortBy('distance_km')->first(),
            'data' => $rows,
        ]);
    }
}
