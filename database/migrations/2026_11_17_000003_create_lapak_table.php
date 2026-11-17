<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.10: nomor unik per kantin, nama lapak jadi satu sumber untuk semua halaman,
// satu akun penjual terhubung ke satu lapak.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kantin_id')->constrained('kantin')->cascadeOnDelete();
            $table->foreignId('penjual_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('nomor');
            $table->string('nama', 100);
            $table->enum('status', ['buka', 'tutup'])->default('buka');
            $table->timestamps();

            $table->unique(['kantin_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapak');
    }
};
