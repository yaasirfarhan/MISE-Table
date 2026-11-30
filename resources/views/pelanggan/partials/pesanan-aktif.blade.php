{{-- Daftar semua pesanan browser ini yang belum selesai (PesananSaya::aktif()).
     $pesananAktif: koleksi ringkasan. $tokenSekarang (opsional): pesanan yang sedang dibuka. --}}
@php
    $warna = [
        'bayar' => 'background:#fff1e6;color:#b4440f',
        'terima' => 'background:#dfe7ff;color:#1d3a8a',
        'masak' => 'background:#fef3c7;color:#92400e',
        'siap' => 'background:#dcfce7;color:#166534',
    ];
    $tokenSekarang ??= null;
@endphp
{{-- Satu pesanan: kartu selebar penuh. Dua atau lebih: dua kolom di layar lebar. --}}
<div @class(['grid gap-3', 'sm:grid-cols-2' => $pesananAktif->count() > 1])>
    @foreach ($pesananAktif as $p)
        @php $ini = $p['token'] === $tokenSekarang; @endphp
        <a href="{{ $p['url'] }}" @if ($ini) aria-current="page" @endif
           @class([
               'kartu-aktif flex items-center justify-between gap-3 rounded-2xl p-4',
               'bg-navy-900 text-white' => $ini,
               'bg-white ring-1 ring-garis' => ! $ini,
           ])>
            <div class="min-w-0">
                <p @class(['text-[10px] font-bold uppercase tracking-wide', 'text-oranye' => ! $ini, 'text-teks-di-gelap' => $ini])>
                    {{ $ini ? 'Sedang dilihat' : 'Pesanan aktif' }}
                </p>
                <p @class(['text-sm font-bold', 'text-navy-900' => ! $ini])>{{ $p['judul'] }}</p>
                <p @class(['truncate text-xs', 'text-teks-sekunder' => ! $ini, 'text-teks-di-gelap' => $ini])>{{ $p['keterangan'] }}</p>
            </div>
            <span class="shrink-0 rounded-full px-3 py-1 text-[11px] font-bold" style="{{ $warna[$p['kelas']] ?? '' }}">{{ $p['status'] }}</span>
        </a>
    @endforeach
</div>
