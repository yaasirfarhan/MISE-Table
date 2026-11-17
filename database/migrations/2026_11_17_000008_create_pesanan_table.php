<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 7, 8.2, 8.8, 8.11: satu pesanan (online solo, online grup, atau kasir).
// Nomor antrean mulai dari 1 setiap hari per kantin dan dipakai bersama online + kasir.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kantin_id')->constrained('kantin')->cascadeOnDelete();
            $table->foreignId('keranjang_grup_id')->nullable()->constrained('keranjang_grup')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete(); // penjual, khusus kasir
            $table->enum('sumber', ['online', 'kasir']);
            $table->enum('jenis', ['solo', 'grup'])->default('solo');
            $table->string('nomor_transaksi', 30)->unique(); // MT-20261117-0001
            $table->date('tanggal');
            $table->unsignedSmallInteger('nomor_antrean')->nullable(); // diisi saat pesanan diteruskan
            $table->string('token_akses', 64)->nullable()->unique(); // link status dan rating pelanggan
            $table->string('nama_pemesan', 100)->nullable(); // wajib untuk online, opsional untuk kasir
            $table->string('email_pemesan')->nullable();
            $table->unsignedInteger('total');
            $table->enum('status', ['menunggu_bayar', 'diteruskan', 'batal'])->default('menunggu_bayar');
            $table->timestamp('batas_bayar')->nullable();
            $table->timestamp('diteruskan_pada')->nullable();
            $table->timestamps();

            $table->unique(['kantin_id', 'tanggal', 'nomor_antrean']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
