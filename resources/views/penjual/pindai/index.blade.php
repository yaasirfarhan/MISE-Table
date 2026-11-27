@extends('layouts.penjual')

@section('judul', 'Pindai QR')

@section('konten')
@use('App\Services\PindaiKodeService', 'Hasil')
@php
    $ikon = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"';
    $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $p = $bagian?->pesanan;

    // Isi kartu peringatan untuk setiap hasil selain "cocok".
    $peringatan = match ($hasil) {
        Hasil::TIDAK_DITEMUKAN => ['merah', 'Kode tidak ditemukan', 'TIDAK DIKENAL',
            "Tidak ada pesanan dengan kode {$kode}. Periksa lagi 6 karakter kode dari pelanggan."],
        Hasil::SALAH_LAPAK => ['merah', 'Salah lapak', 'KODE LAPAK TIDAK COCOK',
            "Kode ini milik <b class=\"underline decoration-[#b91c1c]\">Lapak {$bagian?->lapak?->nomor} · " . e($bagian?->lapak?->nama) . '</b>. Minta pelanggan mengambil di lapak tersebut.'],
        Hasil::SUDAH_DIPAKAI => ['amber', 'Kode sudah digunakan', 'SUDAH DIPAKAI',
            'Pesanan ini sudah selesai diambil pukul <b class="text-navy-900">' . ($bagian?->kode_dipakai_pada ?? $bagian?->selesai_pada)?->format('H.i') . '</b> (' . ($bagian?->kode_dipakai_pada ?? $bagian?->selesai_pada)?->locale('id')->diffForHumans() . ').'],
        Hasil::BELUM_SIAP => ['amber', 'Pesanan belum siap', strtoupper((string) $bagian?->status),
            "Pesanan #{$p?->nomor_antrean} masih berstatus <b class=\"text-navy-900\">{$bagian?->status}</b>. Tandai siap dulu di halaman Pesanan masuk."],
        Hasil::BATAL => ['merah', 'Pesanan dibatalkan', 'BATAL',
            'Pesanan ini sudah dibatalkan' . ($bagian?->alasan_batal ? ': <i>' . e($bagian->alasan_batal) . '</i>' : '.')],
        default => null,
    };
    $warnaPeringatan = [
        'merah' => ['bg-[#fef2f2] border-[rgba(185,28,28,0.4)]', 'bg-[rgba(185,28,28,0.15)] text-[#b91c1c]', 'text-[#991b1b]', 'text-[#b91c1c]', 'text-[#7f1d1d]'],
        'amber' => ['bg-[#fffbeb] border-[#b45309]', 'bg-[rgba(180,83,9,0.15)] text-[#b45309]', 'text-[#92400e]', 'text-[#b45309]', 'text-[#78350f]'],
    ];
@endphp

    {{-- Judul halaman --}}
    <div class="pb-6">
        <h1 class="text-[32px] font-bold leading-10 tracking-[-0.025em]">Pindai QR Kode Ambil</h1>
        <p class="text-[15px] leading-[23px] text-teks-sekunder">Verifikasi pesanan siap serah kepada pelanggan</p>
    </div>

    @if (session('pesan'))
        <div class="mb-4 rounded-xl bg-[#ecfdf5] px-4 py-3 text-sm font-semibold text-[#065f46]">{{ session('pesan') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-[#FFDAD6] px-4 py-3 text-sm font-semibold text-merah">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 pb-12 lg:grid-cols-2">
        {{-- KIRI: kamera + input manual --}}
        <div class="flex flex-col gap-4">
            <section class="relative flex min-h-[380px] flex-col items-center justify-between overflow-hidden rounded-[20px] bg-navy-800 p-4 shadow-[0_20px_25px_-5px_rgba(0,0,0,0.1),0_8px_10px_-6px_rgba(0,0,0,0.1)]">
                {{-- Video kamera dipasang di sini oleh html5-qrcode --}}
                {{-- Lapisan luar tetap absolute; library boleh mengubah gaya #kamera di dalamnya.
                     Video dicerminkan (-scale-x-100) seperti cermin, hanya tampilannya; pembacaan QR tidak terpengaruh. --}}
                <div class="absolute inset-0 overflow-hidden">
                    <div id="kamera" class="size-full [&_video]:!h-full [&_video]:!w-full [&_video]:!object-cover [&_video]:-scale-x-100 [&_canvas]:hidden [&_img]:hidden"></div>
                </div>
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-navy-900/90 via-navy-900/0 to-navy-900/40"></div>

                <div class="relative z-10 flex w-full items-center justify-between">
                    <span class="flex items-center gap-2 rounded-full bg-navy-900/60 px-2 py-1 text-[11px] font-bold leading-[14px] tracking-[0.04em] text-latar backdrop-blur-md">
                        <span id="titik-kamera" class="size-2 rounded-full bg-teks-redup"></span>
                        Deteksi otomatis
                    </span>
                    <button type="button" id="tombol-kamera" aria-label="Nyalakan atau matikan kamera"
                            class="grid size-8 place-items-center rounded-full bg-navy-900 text-latar hover:bg-navy-900/70">
                        <svg class="size-4" {!! $ikon !!}><path d="M4 8a2 2 0 0 1 2-2h2l2-2h4l2 2h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/><circle cx="12" cy="12.5" r="3.5"/></svg>
                    </button>
                </div>

                {{-- Kotak target --}}
                <div class="pointer-events-none relative z-10 flex flex-col items-center py-2">
                    <div class="relative grid size-56 place-items-center">
                        <span class="absolute left-0 top-0 size-8 rounded-tl-lg border-l-4 border-t-4 border-oranye shadow-[0_0_12px_rgba(233,93,41,0.6)]"></span>
                        <span class="absolute right-0 top-0 size-8 rounded-tr-lg border-r-4 border-t-4 border-oranye shadow-[0_0_12px_rgba(233,93,41,0.6)]"></span>
                        <span class="absolute bottom-0 left-0 size-8 rounded-bl-lg border-b-4 border-l-4 border-oranye shadow-[0_0_12px_rgba(233,93,41,0.6)]"></span>
                        <span class="absolute bottom-0 right-0 size-8 rounded-br-lg border-b-4 border-r-4 border-oranye shadow-[0_0_12px_rgba(233,93,41,0.6)]"></span>
                        <span class="absolute inset-x-3 top-1/2 h-0.5 animate-pulse bg-gradient-to-r from-oranye/0 via-oranye to-oranye/0 shadow-[0_0_10px_#e95d29]"></span>

                        {{-- Gambar QR contoh, disembunyikan saat kamera menyala --}}
                        <div id="contoh-qr" class="flex size-40 flex-col justify-between rounded-xl bg-navy-900 p-3">
                            <div class="flex justify-between">
                                <span class="grid size-8 place-items-center rounded bg-latar"><span class="size-4 bg-navy-800"></span></span>
                                <span class="grid size-8 place-items-center rounded bg-latar"><span class="size-4 bg-navy-800"></span></span>
                            </div>
                            <svg class="mx-auto size-6 text-latar" {!! $ikon !!}><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/></svg>
                            <div class="flex justify-between">
                                <span class="grid size-8 place-items-center rounded bg-latar"><span class="size-4 bg-navy-800"></span></span>
                                <span class="grid size-8 place-items-center rounded bg-latar"><span class="size-3 bg-navy-800"></span></span>
                            </div>
                        </div>
                    </div>
                    <p class="pt-3 text-base font-semibold leading-[22px] tracking-[0.025em] text-latar">Arahkan QR pelanggan ke kamera</p>
                    <p id="status-kamera" class="text-[13px] leading-5 text-[#bcc6e2]">Tekan ikon kamera untuk mulai memindai</p>
                </div>
            </section>

            {{-- Input manual 6 karakter --}}
            <form id="form-kode" method="GET" action="{{ route('penjual.pindai.index') }}"
                  class="flex flex-col gap-3 rounded-xl bg-white p-4 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                <div class="flex items-center gap-2">
                    <span class="grid size-8 place-items-center rounded-lg bg-garis text-navy-900">
                        <svg class="size-4" {!! $ikon !!}><path d="M7 5h.01M12 5h.01M17 5h.01M7 10h.01M12 10h.01M17 10h.01M7 15h.01M12 15h.01M17 15h.01M12 20h.01"/></svg>
                    </span>
                    <div>
                        <h2 class="text-base font-semibold leading-[22px]">Kamera tidak bisa dipakai?</h2>
                        <p class="text-[13px] leading-5 text-teks-sekunder">Masukkan 6 karakter kode dari struk pelanggan</p>
                    </div>
                </div>

                <input type="hidden" name="kode" id="kode">
                <div class="flex justify-between gap-2 pt-1">
                    @for ($i = 0; $i < 6; $i++)
                        <input type="text" data-kotak maxlength="1" autocomplete="off" inputmode="text"
                               aria-label="Karakter ke-{{ $i + 1 }}" value="{{ $kode[$i] ?? '' }}"
                               class="h-14 w-12 rounded-lg bg-latar-2 text-center font-mono text-[22px] font-bold uppercase focus:outline-none focus:ring-2 focus:ring-navy-900/30">
                    @endfor
                </div>

                <div class="pt-1">
                    <button type="submit" class="flex h-11 items-center gap-1.5 rounded-full bg-navy-800 px-6 text-sm font-bold tracking-[0.01em] text-white shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]">
                        <svg class="size-3.5" {!! $ikon !!}><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        Cek kode
                    </button>
                </div>
            </form>
        </div>

        {{-- KANAN: hasil pemeriksaan --}}
        <div class="flex flex-col gap-4">
            @if ($hasil === null)
                <div class="flex flex-col items-center gap-2 rounded-xl border-2 border-dashed border-garis-tegas p-10 text-center">
                    <svg class="size-8 text-teks-redup" {!! $ikon !!}><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/></svg>
                    <p class="text-base font-semibold">Belum ada kode diperiksa</p>
                    <p class="text-[13px] text-teks-sekunder">Pindai QR atau ketik kode pengambilan. Hasilnya muncul di sini.</p>
                </div>

            @elseif ($hasil === Hasil::COCOK)
                @php
                    $bayar = $p->pembayaran->firstWhere('status', 'lunas') ?? $p->pembayaran->first();
                    $sumber = $p->sumber === 'kasir' ? 'Pesanan kasir' : ($p->jenis === 'grup' ? 'Pesanan grup' : 'Pesanan aplikasi');
                @endphp
                <section class="flex flex-col gap-3 rounded-xl border-2 border-[#15803d] bg-[#f0fdf4] p-[18px] shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]">
                    <div class="flex items-center justify-between border-b border-[#15803d] pb-2">
                        <div class="flex items-center gap-2">
                            <span class="grid size-10 place-items-center rounded-full bg-[#15803d] text-white">
                                <svg class="size-5" {!! $ikon !!}><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                            </span>
                            <div>
                                <p class="text-lg font-bold leading-[22px] text-[#15803d]">Kode {{ $kode }} cocok</p>
                                <p class="mt-1 text-[11px] font-bold leading-[14px] tracking-[0.04em] text-[#166534]">Verifikasi instan · {{ $sumber }}</p>
                            </div>
                        </div>
                        <span class="flex items-center gap-1 rounded-full bg-[#dcfce7] px-3 py-1 text-xs font-bold tracking-[0.02em] text-[#15803d]">
                            <span class="size-2 rounded-full bg-[#15803d]"></span> Siap diambil
                        </span>
                    </div>

                    <div class="flex items-start justify-between gap-3 rounded-lg bg-white p-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase leading-[14px] tracking-[0.025em] text-teks-sekunder">Pesanan pelanggan</p>
                            <p class="text-[22px] font-bold leading-7 tracking-[-0.015em]">Antrean #{{ $p->nomor_antrean }} · {{ $p->nama_pemesan ?: 'Tanpa nama' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] font-bold leading-[14px] tracking-[0.04em] text-teks-sekunder">Metode bayar</p>
                            <p class="text-xs font-bold leading-4 tracking-[0.02em]">{{ $bayar?->metode === 'qris' ? 'QRIS' : 'Tunai' }}</p>
                            <p class="text-[11px] font-semibold uppercase leading-[14px] tracking-[0.04em] {{ $bayar?->status === 'lunas' ? 'text-[#15803d]' : 'text-merah' }}">{{ $bayar?->status ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1">
                        <p class="text-xs font-semibold leading-4 tracking-[0.02em] text-teks-sekunder">Daftar pesanan yang diserahkan:</p>
                        @foreach ($bagian->item->where('dibatalkan', false) as $item)
                            <div class="flex items-center justify-between gap-3 rounded-lg bg-white p-3">
                                <div class="flex items-start gap-2">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-garis text-lg font-bold">{{ $item->jumlah }}×</span>
                                    <div class="flex flex-col gap-1">
                                        <p class="text-base font-bold leading-[22px]">{{ $item->nama_menu }}</p>
                                        @if ($item->catatan)
                                            <span class="w-fit rounded bg-oranye-muda px-2 py-0.5 text-[11px] font-semibold leading-[14px] tracking-[0.04em] text-[#390C00]">Catatan: {{ $item->catatan }}</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="shrink-0 text-sm font-bold tracking-[0.01em]">{{ $rupiah($item->subtotal) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('penjual.pindai.serahkan', $bagian) }}" class="pt-1">
                        @csrf
                        <button type="submit" class="flex h-[52px] w-full items-center justify-center gap-2 rounded-full bg-navy-800 text-sm font-bold tracking-[0.025em] text-latar shadow-[0_10px_15px_-3px_rgba(0,0,0,0.1),0_4px_6px_-4px_rgba(0,0,0,0.1)]">
                            <svg class="size-[18px]" {!! $ikon !!}><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                            Serahkan &amp; selesai
                        </button>
                    </form>
                </section>

            @else
                @php
                    [$warna, $judul, $tag, $isi] = $peringatan;
                    [$kotak, $lingkaran, $warnaJudul, $warnaTag, $warnaIsi] = $warnaPeringatan[$warna];
                @endphp
                <section class="flex items-start gap-3 rounded-xl border p-[13px] shadow-[0_1px_1px_rgba(0,0,0,0.05)] {{ $kotak }}">
                    <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-full {{ $lingkaran }}">
                        @if ($warna === 'merah')
                            <svg class="size-[17px]" {!! $ikon !!}><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/></svg>
                        @else
                            <svg class="size-[17px]" {!! $ikon !!}><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-base font-bold leading-[22px] {{ $warnaJudul }}">{{ $judul }}</p>
                            <span class="font-mono text-[11px] font-bold leading-[14px] tracking-[0.04em] {{ $warnaTag }}">{{ $tag }}</span>
                        </div>
                        <p class="text-[15px] leading-[23px] {{ $warnaIsi }}">{!! $isi !!}</p>
                        <p class="pt-1.5 font-mono text-[11px] font-bold tracking-[0.1em] {{ $warnaTag }}">KODE: {{ $kode }}</p>
                        @if ($hasil === Hasil::BELUM_SIAP)
                            <a href="{{ route('penjual.pesanan.index') }}" class="mt-2 inline-block rounded-full bg-navy-900 px-3 py-1 text-[11px] font-semibold tracking-[0.04em] text-white">Buka Pesanan masuk</a>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </div>

    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        (() => {
            const form = document.getElementById('form-kode');
            const kotak = [...document.querySelectorAll('[data-kotak]')];
            const rapikan = (t) => (t || '').toUpperCase().replace(/[^A-Z0-9]/g, '');

            // ---- Input 6 kotak: huruf besar, pindah otomatis, bisa tempel sekaligus ----
            const isiDari = (teks, mulai = 0) => {
                rapikan(teks).split('').slice(0, 6 - mulai).forEach((h, i) => { kotak[mulai + i].value = h; });
                const kosong = kotak.find((k) => !k.value);
                (kosong ?? kotak[5]).focus();
            };
            kotak.forEach((k, i) => {
                k.addEventListener('input', () => {
                    const isi = rapikan(k.value);
                    k.value = '';
                    if (isi) isiDari(isi, i);
                });
                k.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !k.value && i > 0) kotak[i - 1].focus();
                });
                k.addEventListener('paste', (e) => {
                    e.preventDefault();
                    isiDari(e.clipboardData.getData('text'), i);
                });
            });
            form.addEventListener('submit', () => {
                document.getElementById('kode').value = kotak.map((k) => k.value).join('');
            });

            // ---- Kamera: membaca QR (isinya = kode ambil) lalu mengirim form ----
            const statusEl = document.getElementById('status-kamera');
            const titik = document.getElementById('titik-kamera');
            const contoh = document.getElementById('contoh-qr');
            let pemindai = null;

            const nyalakan = async () => {
                if (typeof Html5Qrcode === 'undefined') {
                    statusEl.textContent = 'Pustaka kamera gagal dimuat. Pakai input manual.';
                    return;
                }
                pemindai = new Html5Qrcode('kamera');
                try {
                    await pemindai.start({ facingMode: 'environment' }, { fps: 10 }, (teks) => {
                        // Isi QR Mise Table = kode ambil saja (6 huruf/angka). Selain itu ditolak,
                        // misalnya QR berisi tautan "https://..." dari aplikasi lain.
                        const kode = rapikan(teks.trim());
                        if (kode.length !== 6) {
                            statusEl.textContent = 'QR terbaca, tapi bukan kode pengambilan. Coba QR lain.';
                            return; // kamera tetap menyala
                        }
                        pemindai.stop();
                        statusEl.textContent = `Kode ${kode} terbaca, memeriksa...`;
                        isiDari(kode);
                        form.requestSubmit();
                    });
                    contoh.classList.add('opacity-0');
                    titik.classList.replace('bg-teks-redup', 'bg-[#10b981]');
                    statusEl.textContent = 'Posisikan kode di dalam kotak target';
                } catch (err) {
                    pemindai = null;
                    statusEl.textContent = 'Kamera tidak tersedia atau ditolak. Pakai input manual di bawah.';
                }
            };
            const matikan = async () => {
                if (pemindai) { await pemindai.stop(); pemindai = null; }
                contoh.classList.remove('opacity-0');
                titik.classList.replace('bg-[#10b981]', 'bg-teks-redup');
                statusEl.textContent = 'Tekan ikon kamera untuk mulai memindai';
            };

            document.getElementById('tombol-kamera').addEventListener('click', () => (pemindai ? matikan() : nyalakan()));

            // Nyalakan otomatis hanya kalau belum ada hasil. Kalau sudah ada hasil, QR pelanggan
            // mungkin masih di depan kamera dan akan terbaca berulang-ulang.
            @if ($hasil === null)
                nyalakan();
            @endif
        })();
    </script>
@endsection
