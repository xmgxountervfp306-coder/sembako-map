<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesMarket;
use App\Http\Controllers\Controller;
use App\Models\CitizenReport;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\Stock;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use AuthorizesMarket;

    public function index(Request $request)
    {
        $ids = $this->scopedMarketIds($request);
        $scope = fn ($q) => $ids === null ? $q : $q->whereIn('market_id', $ids);

        $aboveRef = $scope(Price::with(['market:id,name', 'commodity:id,name,unit,reference_price'])
            ->where('is_above_reference', true)
            ->whereDate('recorded_at', '>=', now()->subDays(7)->toDateString()))
            ->orderByDesc('recorded_at')->limit(10)->get();

        return response()->json([
            'role' => $request->user()->role,
            'totals' => [
                'markets' => $ids === null ? Market::count() : count($ids),
                'commodities' => Commodity::count(),
                'prices_today' => $scope(Price::whereDate('recorded_at', now()->toDateString()))->count(),
            ],
            'pending_reports' => $scope(CitizenReport::where('status', 'pending'))->count(),
            'critical_stocks' => [
                'kosong' => $scope(Stock::where('status', 'kosong'))->count(),
                'menipis' => $scope(Stock::where('status', 'menipis'))->count(),
            ],
            'above_reference_last_7_days' => $aboveRef,
        ]);
    }
}
