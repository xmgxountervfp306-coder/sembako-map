<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Pivot many-to-many markets <-> commodities beserta atribut stok.
        Schema::create('stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('market_id')->constrained()->cascadeOnDelete();
            $t->foreignId('commodity_id')->constrained()->cascadeOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('quantity', 12, 2)->default(0);
            $t->decimal('min_threshold', 12, 2)->default(50);
            $t->string('status', 20)->default('aman'); // aman | menipis | kosong (dihitung otomatis)
            $t->string('citizen_status', 20)->nullable(); // info terverifikasi dari laporan warga
            $t->timestamp('citizen_status_at')->nullable();
            $t->timestamps();
            $t->unique(['market_id', 'commodity_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('stocks'); }
};
