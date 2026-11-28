<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// [Perbaikan] Di MariaDB/MySQL, kolom TIMESTAMP NOT NULL pertama dalam tabel otomatis diberi
// "ON UPDATE CURRENT_TIMESTAMP". Akibatnya kedaluwarsa_pada ikut berubah menjadi "sekarang"
// setiap kali baris grup diubah (misal saat dikunci), sehingga grup langsung dianggap kedaluwarsa.
// Kolom diganti ke DATETIME, yang tidak pernah berubah sendiri.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('keranjang_grup', function (Blueprint $table) {
            $table->dateTime('kedaluwarsa_pada')->change();
        });

        // Grup yang masih aktif: kembalikan batasnya ke 60 menit sejak dibuat.
        DB::table('keranjang_grup')->whereIn('status', ['terbuka', 'terkunci'])->get(['id', 'created_at'])
            ->each(fn ($g) => DB::table('keranjang_grup')->where('id', $g->id)
                ->update(['kedaluwarsa_pada' => \Illuminate\Support\Carbon::parse($g->created_at)->addMinutes(60)]));
    }

    public function down(): void
    {
        Schema::table('keranjang_grup', function (Blueprint $table) {
            $table->timestamp('kedaluwarsa_pada')->change();
        });
    }
};
