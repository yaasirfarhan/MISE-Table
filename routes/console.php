<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// [DANI · Tugas 3] Batas bayar & grup kedaluwarsa diperiksa tiap menit (PRD 8.3–8.4).
// Di laptop jalankan: php artisan schedule:work
\Illuminate\Support\Facades\Schedule::command('pembayaran:cek-batas')->everyMinute()->withoutOverlapping();
