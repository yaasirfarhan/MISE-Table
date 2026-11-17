<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.7 dan 8.8: status disimpan per lapak, satu QR/kode ambil per bagian lapak,
// kode sekali pakai. Kolom waktu dipakai untuk rekap per jam dan perkiraan siap.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan_lapak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('lapak_id')->constrained('lapak')->restrictOnDelete();
            $table->unsignedInteger('subtotal');
            $table->enum('status', ['menunggu_bayar', 'diterima', 'dimasak', 'siap', 'selesai', 'batal'])
                ->default('menunggu_bayar');
            $table->char('kode_ambil', 6)->unique();
            $table->timestamp('kode_dipakai_pada')->nullable();
            $table->string('alasan_batal')->nullable();
            $table->timestamp('diterima_pada')->nullable();
            $table->timestamp('dimasak_pada')->nullable();
            $table->timestamp('siap_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->timestamps();

            $table->unique(['pesanan_id', 'lapak_id']);
            $table->index(['lapak_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_lapak');
    }
};
