<?php

use Illuminate\Support\Facades\Route;

// UTS: fokus back-end/API. Antarmuka web (Blade/Bootstrap) dikembangkan pada tahap UAS.
Route::get('/', fn () => response()->json([
    'app' => 'Peta Harga & Stok Sembako',
    'docs' => 'Lihat README.md dan postman/sembako-api.postman_collection.json',
]));
