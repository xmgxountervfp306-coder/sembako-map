<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('citizen_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('market_id')->constrained()->cascadeOnDelete();
            $t->foreignId('commodity_id')->constrained()->cascadeOnDelete();
            $t->string('reporter_name', 100);
            $t->string('reporter_contact', 100)->nullable();
            $t->decimal('reported_price', 12, 2)->nullable();
            $t->string('stock_status', 20)->nullable(); // tersedia | menipis | kosong
            $t->string('note', 255)->nullable();
            $t->string('status', 20)->default('pending'); // pending | approved | rejected
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 255)->nullable();
            $t->foreignId('price_id')->nullable()->constrained('prices')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'market_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('citizen_reports'); }
};
