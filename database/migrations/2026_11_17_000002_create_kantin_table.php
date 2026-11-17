<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.4, 8.5, A-03: identitas kantin, jam operasional, batas bayar grup, izin talangan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kantin', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('lokasi')->nullable();
            $table->time('jam_buka')->default('07:00');
            $table->time('jam_tutup')->default('16:00');
            // Rentang 5–30 menit divalidasi di Form Request, bawaan 10 menit.
            $table->unsignedTinyInteger('batas_bayar_menit')->default(10);
            $table->boolean('izinkan_talangan')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kantin');
    }
};
