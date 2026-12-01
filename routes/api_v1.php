<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CalculatorController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CheapMarketController;
use App\Http\Controllers\Api\CitizenReportController;
use App\Http\Controllers\Api\CommodityController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\MarketController;
use App\Http\Controllers\Api\PriceController;
use App\Http\Controllers\Api\RegionController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// ---------- PUBLIK ----------
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

Route::get('map', [MapController::class, 'index']);
Route::get('regions', [RegionController::class, 'index']);
Route::get('categories', [CategoryController::class, 'index']);
Route::get('commodities', [CommodityController::class, 'index']);
Route::get('commodities/{commodity}', [CommodityController::class, 'show'])->whereNumber('commodity');
Route::get('commodities/{commodity}/compare', [CommodityController::class, 'compare']);
Route::get('commodities/{commodity}/trend', [CommodityController::class, 'trend']);
Route::get('markets', [MarketController::class, 'index']);
Route::get('markets/nearby', [MarketController::class, 'nearby']);
Route::get('markets/{market}', [MarketController::class, 'show'])->whereNumber('market');
Route::get('markets/{market}/stocks', [StockController::class, 'byMarket'])->whereNumber('market');
Route::post('calculator/compare', [CalculatorController::class, 'compare']);
Route::get('cheap-markets', [CheapMarketController::class, 'index']);
Route::post('reports', [CitizenReportController::class, 'store'])->middleware('throttle:5,1');

// ---------- TERAUTENTIKASI (semua role) ----------
Route::middleware('auth')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    // ---------- ADMIN & PETUGAS/PENJUAL ----------
    Route::middleware('role:admin,petugas')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index']);

        Route::apiResource('prices', PriceController::class);

        Route::get('stocks', [StockController::class, 'index']);
        Route::get('stocks/critical', [StockController::class, 'critical']);
        Route::put('markets/{market}/stocks/{commodity}', [StockController::class, 'upsert']);

        Route::get('reports', [CitizenReportController::class, 'index']);
        Route::get('reports/{report}', [CitizenReportController::class, 'show']);
        Route::post('reports/{report}/approve', [CitizenReportController::class, 'approve']);
        Route::post('reports/{report}/reject', [CitizenReportController::class, 'reject']);

        // Penjual membuat/mengubah/menghapus toko miliknya; admin untuk semua toko.
        Route::apiResource('markets', MarketController::class)->only(['store', 'update', 'destroy']);
    });

    // ---------- KHUSUS ADMIN ----------
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('regions', RegionController::class)->except(['index']);
        Route::apiResource('categories', CategoryController::class)->except(['index']);
        Route::apiResource('commodities', CommodityController::class)->except(['index', 'show']);
        Route::apiResource('users', UserController::class);
    });
});
