<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.9 dan 12: salinan nama dan harga menu (perubahan harga tidak mengubah transaksi lama),
// pemilik item untuk split bill, penanda batal dan stok dikembalikan agar tidak dobel.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_lapak_id')->constrained('pesanan_lapak')->cascadeOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained('menu')->nullOnDelete();
            $table->foreignId('anggota_grup_id')->nullable()->constrained('anggota_grup')->nullOnDelete();
            $table->string('nama_menu', 100);
            $table->unsignedInteger('harga_satuan');
            $table->unsignedSmallInteger('jumlah');
            $table->unsignedInteger('subtotal');
            $table->string('catatan', 120)->nullable();
            $table->boolean('dibatalkan')->default(false);
            $table->boolean('stok_dikembalikan')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_pesanan');
    }
};
