<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('market_id')->constrained()->cascadeOnDelete();
            $t->foreignId('commodity_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('price', 12, 2);
            $t->date('recorded_at');
            $t->string('source', 20)->default('petugas'); // petugas | warga
            $t->boolean('is_above_reference')->default(false);
            $t->string('note', 255)->nullable();
            $t->timestamps();
            $t->unique(['market_id', 'commodity_id', 'recorded_at']); // satu harga per pasar/komoditas/hari
            $t->index(['commodity_id', 'recorded_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('prices'); }
};
