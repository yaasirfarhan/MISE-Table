{{-- [MAGFIRAH · Tugas 2 · M-08] Isi halaman status: satu kartu per lapak.
     Dipakai halaman penuh dan route polling. Data diambil dari PelacakPesanan.
     QR selalu digambar ulang dari kode_ambil di database, jadi tetap sama setelah refresh (PRD 8.8). --}}
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $namaLangkah = ['Diterima', 'Dimasak', 'Siap', 'Selesai'];
    $pill = [
        'menunggu_bayar' => ['Menunggu bayar', 'bg-[#FEF3C7] text-[#B45309]'],
        'diterima' => ['Diterima', 'bg-biru-muda text-[#1D4ED8]'],
        'dimasak' => ['Dimasak', 'bg-[#1D4ED8] text-white'],
        'siap' => ['Siap diambil', 'bg-[#15803D] text-white'],
        'selesai' => ['Sudah diambil', 'bg-isian text-teks-sekunder'],
        'batal' => ['Dibatalkan', 'bg-oranye-muda text-merah'],
    ];
    // Tanda perubahan: browser hanya mengganti isi bila tanda ini berbeda dari sebelumnya.
    $tanda = md5($bagian->toJson().'|'.$pesanan->status.'|'.($pesanan->nomor_antrean ?? ''));
@endphp

<div data-status-root
     data-tanda="{{ $tanda }}"
     data-selesai="{{ $selesai ? 1 : 0 }}"
     data-antrean="{{ $pesanan->nomor_antrean }}"
     data-judul="{{ $judul }}"
     data-keterangan="{{ $keterangan }}"
     {{-- Satu lapak: satu kolom penuh. Dua lapak atau lebih: dua kolom di layar lebar. --}}
     @class(['grid gap-4', 'md:grid-cols-2 md:items-start' => $bagian->count() > 1])>

    {{-- [MAGFIRAH · M-08] Pesanan belum dibayar --}}
    @if ($menunggu_bayar)
        <div class="rounded-2xl bg-[#FEF3C7] p-4 text-xs text-[#B45309] md:col-span-2">
            <p class="font-bold">Menunggu pembayaran</p>
            <p class="mt-1">Selesaikan pembayaran QRIS agar pesananmu diteruskan ke lapak. Nomor antrean muncul setelah pembayaran lunas.</p>
            @if (Route::has('pembayaran.show'))
                <a href="{{ route('pembayaran.show', $token) }}"
                   class="mt-3 inline-block rounded-xl bg-oranye px-4 py-2 text-sm font-bold text-white">Lanjut bayar</a>
            @endif
        </div>
    @endif

    {{-- [MAGFIRAH · M-08] Pesanan batal (pembayaran tidak selesai) --}}
    @if ($pesanan->status === 'batal')
        <div role="alert" class="rounded-2xl bg-oranye-muda p-4 text-xs font-semibold text-merah md:col-span-2">
            Pesanan ini dibatalkan karena pembayaran tidak selesai. Kamu bisa memesan lagi dari menu.
        </div>
    @endif

    {{-- [MAGFIRAH · M-08] Satu kartu per lapak: status, QR, dan item --}}
    @foreach ($bagian as $b)
        @php
            $kunciPill = $b['sudah_diambil'] ? 'selesai' : $b['status'];
            [$labelPill, $kelasPill] = $pill[$kunciPill];
        @endphp
        <section class="rounded-2xl bg-white p-4 ring-1 ring-garis">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-teks-redup">Lapak {{ $b['lapak_nomor'] }}</p>
                    <h2 class="truncate text-base font-extrabold text-navy-900">{{ $b['lapak_nama'] }}</h2>
                </div>
                <span class="shrink-0 rounded-full px-3 py-1 text-[11px] font-bold {{ $kelasPill }}">{{ $labelPill }}</span>
            </div>

            {{-- Diterima / Dimasak: langkah proses dan perkiraan siap --}}
            @if (in_array($b['status'], ['diterima', 'dimasak'], true) && ! $b['sudah_diambil'])
                <div class="mt-3 rounded-xl bg-latar-2 p-3">
                    <ol class="relative flex">
                        <div class="absolute left-[12.5%] right-[12.5%] top-3 h-0.5 bg-garis-tegas" aria-hidden="true">
                            <div class="h-full bg-[#15803D]" style="width: {{ min(100, max(0, $b['langkah'] / 3 * 100)) }}%"></div>
                        </div>
                        @foreach ($namaLangkah as $i => $nama)
                            @php $lewat = $i < $b['langkah']; $kini = $i === $b['langkah']; @endphp
                            <li class="relative z-10 flex flex-1 flex-col items-center gap-1">
                                <span @class([
                                    'grid size-6 place-items-center rounded-full text-[10px] font-bold',
                                    'bg-[#15803D] text-white' => $lewat,
                                    'border-4 border-[#1D4ED8] bg-white text-[#1D4ED8]' => $kini,
                                    'bg-isian text-teks-redup' => ! $lewat && ! $kini,
                                ])>{{ $lewat ? '✓' : ($kini ? '' : $i + 1) }}</span>
                                <span @class(['text-[10px] font-semibold', 'text-navy-900' => $lewat || $kini, 'text-teks-redup' => ! $lewat && ! $kini])>{{ $nama }}</span>
                            </li>
                        @endforeach
                    </ol>

                    @if ($b['perkiraan'])
                        <p class="mt-3 flex items-center justify-between text-xs">
                            <span class="font-bold text-[#1D4ED8]">Perkiraan siap {{ $b['perkiraan']->format('H.i') }}</span>
                            <span class="text-teks-sekunder">Antrean lapak: {{ $b['antrean_lapak'] }} pesanan</span>
                        </p>
                    @endif
                </div>
            @endif

            {{-- Siap: QR dan kode pengambilan --}}
            @if ($b['status'] === 'siap' && ! $b['sudah_diambil'])
                <div class="mt-3 rounded-xl bg-latar-2 p-4 text-center">
                    <div class="mx-auto w-44 rounded-xl bg-white p-3">{!! \App\Support\QrSvg::dari($b['kode_ambil'], 200) !!}</div>
                    <p class="mt-3 text-[10px] font-bold uppercase tracking-wide text-teks-redup">Kode pengambilan singkat</p>
                    <p class="font-mono text-2xl font-bold tracking-[0.35em] text-navy-900">{{ $b['kode_ambil'] }}</p>
                </div>
                <p class="mt-2 text-center text-xs text-teks-sekunder">
                    Tunjukkan QR ini ke kasir atau pramusaji <strong>Lapak {{ $b['lapak_nomor'] }}</strong> saat namamu dipanggil.
                </p>
            @endif

            {{-- Diterima/Dimasak: QR belum ada --}}
            @if (in_array($b['status'], ['diterima', 'dimasak'], true) && ! $b['sudah_diambil'])
                <div class="mt-3 rounded-xl bg-latar-2 p-4 text-center text-xs font-semibold text-teks-sekunder">
                    QR muncul saat pesanan siap
                </div>
            @endif

            {{-- Sudah diambil --}}
            @if ($b['sudah_diambil'])
                <p class="mt-3 rounded-xl bg-[#DCFCE7] p-3 text-center text-xs font-bold text-[#15803D]">Sudah diambil. Selamat menikmati!</p>
            @endif

            {{-- Dibatalkan oleh penjual --}}
            @if ($b['status'] === 'batal' && $pesanan->status !== 'batal')
                <div role="alert" class="mt-3 rounded-xl bg-oranye-muda p-3 text-xs text-merah">
                    <p class="font-bold">Pesanan di lapak ini dibatalkan.</p>
                    @if ($b['alasan_batal'])<p class="mt-0.5">Alasan: {{ $b['alasan_batal'] }}</p>@endif
                    @if ($pesanan->status === 'diteruskan')
                        <p class="mt-0.5">Pengembalian dana diurus manual oleh pihak kantin.</p>
                    @endif
                </div>
            @endif

            {{-- Item pesanan di lapak ini --}}
            <ul class="mt-3 space-y-2">
                @foreach ($b['items'] as $item)
                    <li class="flex items-start gap-3 rounded-xl bg-latar-2 px-3 py-2">
                        <span class="rounded-md bg-white px-1.5 py-0.5 font-mono text-[11px] font-bold">{{ $item['jumlah'] }}×</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-navy-900">{{ $item['nama'] }}</p>
                            @if ($item['catatan'])<p class="text-[11px] text-teks-sekunder">{{ $item['catatan'] }}</p>@endif
                        </div>
                        <span class="font-mono text-sm font-bold text-navy-900">{{ $rp($item['subtotal']) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    {{-- [MAGFIRAH · M-08] Setelah ada bagian yang diambil: arahkan ke rating (M-09, Prompt 4) --}}
    @if ($bagian->contains(fn ($b) => $b['status'] === 'selesai') && Route::has('rating.show'))
        <a href="{{ route('rating.show', $token) }}"
           class="rounded-xl bg-oranye px-4 py-3 text-center text-sm font-bold text-white md:col-span-2">Beri rating makananmu</a>
    @endif
</div>