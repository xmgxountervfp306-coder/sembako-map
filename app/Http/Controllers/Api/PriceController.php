<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesMarket;
use App\Http\Controllers\Controller;
use App\Http\Requests\PriceRequest;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use Illuminate\Http\Request;

class PriceController extends Controller
{
    use AuthorizesMarket;

    public function index(Request $request)
    {
        $ids = $this->scopedMarketIds($request);

        $q = Price::with(['market:id,name', 'commodity:id,name,unit'])
            ->orderByDesc('recorded_at')->orderByDesc('id')
            ->when($ids !== null, fn ($q) => $q->whereIn('market_id', $ids))
            ->when($request->market_id, fn ($q, $v) => $q->where('market_id', $v))
            ->when($request->commodity_id, fn ($q, $v) => $q->where('commodity_id', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('recorded_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('recorded_at', '<=', $v))
            ->when($request->boolean('above_reference'), fn ($q) => $q->where('is_above_reference', true));

        return response()->json($q->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function show(Request $request, Price $price)
    {
        $this->authorizeMarket($request, $price->market);
        return response()->json(['data' => $price->load(['market:id,name', 'commodity:id,name,unit', 'recorder:id,name'])]);
    }

    public function store(PriceRequest $request)
    {
        $market = Market::findOrFail($request->market_id);
        $this->authorizeMarket($request, $market);

        if (! $market->is_active) {
            return response()->json(['message' => 'Pasar nonaktif, harga tidak dapat dicatat.'], 422);
        }

        $commodity = Commodity::findOrFail($request->commodity_id);
        $date = $request->input('recorded_at', now()->toDateString());

        if (Price::where(['market_id' => $market->id, 'commodity_id' => $commodity->id])->whereDate('recorded_at', $date)->exists()) {
            return response()->json(['message' => 'Harga komoditas ini pada pasar dan tanggal tersebut sudah ada. Gunakan PUT untuk mengubah.'], 409);
        }

        $price = Price::create([
            'market_id' => $market->id,
            'commodity_id' => $commodity->id,
            'recorded_by' => $request->user()->id,
            'price' => $request->price,
            'recorded_at' => $date,
            'source' => 'petugas',
            'note' => $request->note,
            'is_above_reference' => Price::exceeds($commodity, $request->price),
        ]);

        return response()->json([
            'message' => 'Harga dicatat.',
            'data' => $price->load(['market:id,name', 'commodity:id,name,unit']),
        ], 201);
    }

    public function update(PriceRequest $request, Price $price)
    {
        $this->authorizeMarket($request, $price->market);

        $price->update([
            'price' => $request->price,
            'note' => $request->input('note', $price->note),
            'is_above_reference' => Price::exceeds($price->commodity, $request->price),
        ]);

        return response()->json(['message' => 'Harga diperbarui.', 'data' => $price]);
    }

    public function destroy(Request $request, Price $price)
    {
        $this->authorizeMarket($request, $price->market);
        $price->delete();
        return response()->noContent();
    }
}
