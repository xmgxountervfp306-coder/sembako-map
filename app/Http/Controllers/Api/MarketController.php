<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarketRequest;
use App\Models\Market;
use Illuminate\Http\Request;

class MarketController extends Controller
{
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
        $market = Market::create($request->validated());
        return response()->json(['message' => 'Pasar dibuat.', 'data' => $market->load('region:id,name')], 201);
    }

    public function update(MarketRequest $request, Market $market)
    {
        $market->update($request->validated());
        return response()->json(['message' => 'Pasar diperbarui.', 'data' => $market->load('region:id,name')]);
    }

    public function destroy(Market $market)
    {
        if ($market->prices()->exists()) {
            return response()->json(['message' => 'Pasar memiliki riwayat harga. Nonaktifkan pasar (is_active=false) alih-alih menghapus.'], 409);
        }
        $market->delete();
        return response()->noContent();
    }
}
