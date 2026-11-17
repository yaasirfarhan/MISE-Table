<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.9 dan 8.12: data menu, stok, waktu masak, ketersediaan, ringkasan rating.
// Menu lama dinonaktifkan lewat kolom tersedia, bukan dihapus.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapak_id')->constrained('lapak')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->string('kategori', 50)->nullable();
            $table->unsignedInteger('harga'); // rupiah, bilangan bulat
            $table->unsignedInteger('stok')->default(0); // unsigned: stok tidak bisa minus
            $table->unsignedSmallInteger('waktu_masak_menit')->default(10);
            $table->boolean('tersedia')->default(true);
            $table->decimal('rating_rata', 3, 2)->default(0);
            $table->unsignedInteger('jumlah_rating')->default(0);
            $table->timestamps();

            $table->index(['lapak_id', 'tersedia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu');
    }
};
