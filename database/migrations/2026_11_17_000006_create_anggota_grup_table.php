<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.3 dan 8.6: anggota dikenali lewat token di perangkatnya, maksimal 10 anggota
// (dicek di aplikasi), pembatalan bagian dicatat tanpa menghapus baris.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota_grup', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keranjang_grup_id')->constrained('keranjang_grup')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->string('email');
            $table->string('token', 64)->unique();
            $table->boolean('adalah_pembuat')->default(false);
            $table->timestamp('dibatalkan_pada')->nullable(); // Batalkan bagianku
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_grup');
    }
};
