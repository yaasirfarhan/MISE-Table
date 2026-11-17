<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.12: satu item pesanan hanya bisa dinilai satu kali.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rating', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_pesanan_id')->unique()->constrained('item_pesanan')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
            $table->unsignedTinyInteger('bintang'); // 1–5, divalidasi di Form Request
            $table->json('tag')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index('menu_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rating');
    }
};
