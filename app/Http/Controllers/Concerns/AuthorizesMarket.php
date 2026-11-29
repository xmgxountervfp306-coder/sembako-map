<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Market;
use Illuminate\Http\Request;

trait AuthorizesMarket
{
    /** Admin boleh semua pasar; petugas hanya pasar yang dikelolanya. */
    protected function authorizeMarket(Request $request, Market $market): void
    {
        $user = $request->user();
        if (! $user->isAdmin() && $market->user_id !== $user->id) {
            abort(403, 'Anda tidak berwenang mengelola data pasar ini.');
        }
    }

    /** Id pasar yang boleh diakses, atau null jika admin (semua). */
    protected function scopedMarketIds(Request $request): ?array
    {
        $user = $request->user();
        return $user->isAdmin() ? null : $user->managedMarkets()->pluck('id')->all();
    }
}
