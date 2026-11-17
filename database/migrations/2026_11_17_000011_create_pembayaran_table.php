<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.1, 8.4, 8.5, 8.11, 8.13: satu baris = satu tagihan.
// Solo dan kasir: satu tagihan per pesanan (anggota_grup_id kosong).
// Grup: satu tagihan per anggota yang punya item.
// Talangan: anggota_grup_id tetap pemilik, dibayar_oleh_anggota_id = pembuat grup yang membayar.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('anggota_grup_id')->nullable()->constrained('anggota_grup')->nullOnDelete();
            $table->foreignId('dibayar_oleh_anggota_id')->nullable()->constrained('anggota_grup')->nullOnDelete();
            $table->enum('metode', ['qris', 'tunai']);
            $table->unsignedInteger('jumlah');
            $table->enum('status', ['menunggu', 'lunas', 'kedaluwarsa', 'batal'])->default('menunggu');
            $table->unsignedInteger('uang_diterima')->nullable(); // khusus tunai
            $table->unsignedInteger('kembalian')->nullable(); // khusus tunai
            $table->string('midtrans_order_id', 64)->nullable()->unique(); // cegah webhook diproses dua kali
            $table->string('midtrans_transaction_id', 64)->nullable();
            $table->text('qris_string')->nullable();
            $table->timestamp('batas_bayar')->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->string('nomor_struk', 40)->nullable()->unique();
            $table->timestamp('email_terkirim_pada')->nullable();
            $table->enum('status_refund', ['tidak_perlu', 'perlu', 'selesai'])->default('tidak_perlu');
            $table->timestamps();

            // Satu anggota hanya punya satu tagihan per pesanan, jadi tidak bisa dilunasi dua kali.
            $table->unique(['pesanan_id', 'anggota_grup_id']);
            $table->index(['status', 'batas_bayar']); // dipakai command CekBatasBayar
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
