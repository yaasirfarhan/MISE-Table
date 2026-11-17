<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Item di keranjang grup sebelum checkout. Setiap item punya pemilik (anggota).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_keranjang_grup', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keranjang_grup_id')->constrained('keranjang_grup')->cascadeOnDelete();
            $table->foreignId('anggota_grup_id')->constrained('anggota_grup')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
            $table->unsignedSmallInteger('jumlah');
            $table->string('catatan', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_keranjang_grup');
    }
};
