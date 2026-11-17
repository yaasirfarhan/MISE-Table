<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PRD 8.3: kode undangan 6 karakter, status grup, pilihan talangan dari pembuat,
// grup yang tidak checkout dalam 60 menit dibatalkan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keranjang_grup', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kantin_id')->constrained('kantin')->cascadeOnDelete();
            $table->char('kode', 6)->unique(); // tanpa O, 0, I, 1 (dibuat KodeGenerator)
            $table->enum('status', ['terbuka', 'terkunci', 'checkout', 'batal'])->default('terbuka');
            $table->boolean('izinkan_talangan')->default(false);
            $table->string('nomor_meja', 10)->nullable();
            $table->timestamp('kedaluwarsa_pada'); // dibuat + 60 menit
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keranjang_grup');
    }
};
