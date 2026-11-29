<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesMarket;
use App\Http\Controllers\Controller;
use App\Http\Requests\CitizenReportRequest;
use App\Models\CitizenReport;
use App\Models\Market;
use App\Models\Price;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CitizenReportController extends Controller
{
    use AuthorizesMarket;

    /** Publik: warga mengirim laporan harga/stok (menunggu verifikasi). */
    public function store(CitizenReportRequest $request)
    {
        $market = Market::findOrFail($request->market_id);
        if (! $market->is_active) {
            return response()->json(['message' => 'Pasar nonaktif.'], 422);
        }

        $report = CitizenReport::create($request->validated() + ['status' => 'pending']);

        return response()->json(['message' => 'Laporan diterima dan menunggu verifikasi petugas.', 'data' => $report], 201);
    }

    public function index(Request $request)
    {
        $ids = $this->scopedMarketIds($request);

        $q = CitizenReport::with(['market:id,name', 'commodity:id,name,unit'])
            ->when($ids !== null, fn ($q) => $q->whereIn('market_id', $ids))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('id');

        return response()->json($q->paginate(min($request->integer('per_page', 15), 100)));
    }

    public function show(Request $request, CitizenReport $report)
    {
        $this->authorizeMarket($request, $report->market);
        return response()->json(['data' => $report->load(['market:id,name', 'commodity:id,name,unit', 'reviewer:id,name'])]);
    }

    /** Aturan bisnis: persetujuan laporan menghasilkan catatan harga (dan info stok) secara atomik. */
    public function approve(Request $request, CitizenReport $report)
    {
        $this->authorizeMarket($request, $report->market);

        if ($report->status !== 'pending') {
            return response()->json(['message' => 'Laporan sudah diproses sebelumnya.'], 409);
        }

        $request->validate(['review_note' => ['nullable', 'string', 'max:255']]);

        $price = DB::transaction(function () use ($request, $report) {
            $price = null;

            if ($report->reported_price !== null) {
                $price = Price::updateOrCreate(
                    [
                        'market_id' => $report->market_id,
                        'commodity_id' => $report->commodity_id,
                        'recorded_at' => now()->toDateString(),
                    ],
                    [
                        'price' => $report->reported_price,
                        'recorded_by' => $request->user()->id,
                        'source' => 'warga',
                        'note' => 'Dari laporan warga #'.$report->id,
                        'is_above_reference' => Price::exceeds($report->commodity, $report->reported_price),
                    ]
                );
            }

            if ($report->stock_status) {
                Stock::where(['market_id' => $report->market_id, 'commodity_id' => $report->commodity_id])
                    ->update(['citizen_status' => $report->stock_status, 'citizen_status_at' => now()]);
            }

            $report->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $request->input('review_note'),
                'price_id' => $price?->id,
            ]);

            return $price;
        });

        return response()->json(['message' => 'Laporan disetujui.', 'data' => $report->fresh(), 'price' => $price]);
    }

    public function reject(Request $request, CitizenReport $report)
    {
        $this->authorizeMarket($request, $report->market);

        if ($report->status !== 'pending') {
            return response()->json(['message' => 'Laporan sudah diproses sebelumnya.'], 409);
        }

        $data = $request->validate(['review_note' => ['required', 'string', 'max:255']]);

        $report->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $data['review_note'],
        ]);

        return response()->json(['message' => 'Laporan ditolak.', 'data' => $report]);
    }
}
