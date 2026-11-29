<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesMarket;
use App\Http\Controllers\Controller;
use App\Http\Requests\StockRequest;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Stock;
use Illuminate\Http\Request;

class StockController extends Controller
{
    use AuthorizesMarket;

    public function index(Request $request)
    {
        $ids = $this->scopedMarketIds($request);

        $q = Stock::with(['market:id,name', 'commodity:id,name,unit'])
            ->when($ids !== null, fn ($q) => $q->whereIn('market_id', $ids))
            ->when($request->market_id, fn ($q, $v) => $q->where('market_id', $v))
            ->when($request->commodity_id, fn ($q, $v) => $q->where('commodity_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('market_id')->orderBy('commodity_id');

        return response()->json($q->paginate(min($request->integer('per_page', 15), 100)));
    }

    /** Daftar stok menipis/kosong untuk peringatan dini. */
    public function critical(Request $request)
    {
        $ids = $this->scopedMarketIds($request);

        $rows = Stock::with(['market:id,name', 'commodity:id,name,unit'])
            ->whereIn('status', ['menipis', 'kosong'])
            ->when($ids !== null, fn ($q) => $q->whereIn('market_id', $ids))
            ->orderByRaw("FIELD(status,'kosong','menipis')")->get();

        return response()->json(['count' => $rows->count(), 'data' => $rows]);
    }

    /** Buat atau perbarui stok satu komoditas di satu pasar. */
    public function upsert(StockRequest $request, Market $market, Commodity $commodity)
    {
        $this->authorizeMarket($request, $market);

        $stock = Stock::firstOrNew(['market_id' => $market->id, 'commodity_id' => $commodity->id]);
        $stock->fill(array_filter($request->validated(), fn ($v) => $v !== null));
        $stock->updated_by = $request->user()->id;
        $stock->save();

        return response()->json([
            'message' => 'Stok disimpan.',
            'data' => $stock->load('commodity:id,name,unit'),
        ], $stock->wasRecentlyCreated ? 201 : 200);
    }
}
