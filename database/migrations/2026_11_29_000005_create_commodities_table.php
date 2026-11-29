<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('commodities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name', 100)->unique();
            $t->string('unit', 20)->default('kg');
            $t->decimal('reference_price', 12, 2)->nullable(); // harga acuan (HET/HAP), null bila tidak ada
            $t->string('description', 500)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('commodities'); }
};
