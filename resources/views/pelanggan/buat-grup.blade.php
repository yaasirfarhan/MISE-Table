{{-- [DANI · Tugas 3 · M-02] Buat grup. Dua keadaan: formulir (grup null) dan undangan (grup sudah dibuat).
     Pola tampilan mengikuti M-06 (HP) dan panduan PRD §12: header navy, kartu putih, satu tombol oranye. --}}
@extends('layouts.pelanggan')

@section('judul', 'Buat grup')

@section('header')
    @if ($grup)
        <x-header-pelanggan lebar="max-w-lg" judul="Bagikan grup" keterangan="Bagikan kode, tautan, atau QR ke temanmu."
            :kembali="route('grup.keranjang', $grup->kode)" />
    @else
        <x-header-pelanggan lebar="max-w-lg" judul="Buat keranjang grup"
            keterangan="Pesan bareng teman satu meja. Tiap orang pilih menu dari HP sendiri dan bayar bagiannya masing-masing tanpa ribet kalkulator."
            :kembali="route('beranda')" />
    @endif
@endsection

@section('konten')
<div class="mx-auto mt-4 max-w-lg pb-8">

@if (! $grup)
    {{-- ===== Keadaan 1: formulir pembuat (frame Figma M-02) =====
         Kode grup sudah terlihat sejak awal, tapi baru aktif setelah tombol "Mulai" ditekan. --}}
    <section>
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wide text-navy-900">Kode meja / sesi</p>
            <span class="text-[11px] font-semibold text-oranye">Aktif setelah grup dibuat</span>
        </div>
        <div class="mt-2 grid grid-cols-6 gap-2" aria-label="Kode grup {{ $kodeDraf }}">
            @foreach (str_split($kodeDraf) as $huruf)
                <span class="grid h-14 place-items-center rounded-xl bg-white font-mono text-2xl font-bold text-navy-900 ring-1 ring-garis">{{ $huruf }}</span>
            @endforeach
        </div>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <p class="flex items-center gap-1.5 text-[11px] text-teks-sekunder">
                <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
                Kode 6 karakter, huruf besar dan angka.
            </p>
            <div class="flex gap-2">
                <button type="button" data-salin="{{ $kodeDraf }}" data-label="Kode tersalin"
                        class="flex items-center gap-1.5 rounded-full bg-isian px-3 py-1.5 text-[11px] font-semibold text-navy-900">
                    <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/></svg>
                    <span>Salin kode</span>
                </button>
                <button type="button" data-salin="{{ $tautan }}" data-label="Link tersalin"
                        class="flex items-center gap-1.5 rounded-full bg-isian px-3 py-1.5 text-[11px] font-semibold text-navy-900">
                    <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
                    <span>Bagikan link</span>
                </button>
            </div>
        </div>
    </section>

    <form method="POST" action="{{ route('grup.simpan') }}" data-keadaan="form"
          x-data="dataDiri(@js(['nama' => old('nama', ''), 'email' => old('email', '')]))" @submit="simpan($event)"
          class="mt-5 flex flex-col gap-4">
        @csrf

        <section class="rounded-2xl bg-white p-4 ring-1 ring-garis">
            <h2 class="text-sm font-bold text-navy-900">Data pembuat grup</h2>

            <label for="nama" class="mt-3 block text-xs font-semibold text-navy-900">Nama kamu (pembuat grup)</label>
            <div class="relative mt-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-teks-sekunder" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                <input id="nama" name="nama" type="text" x-model="nama" maxlength="60" required autocomplete="name"
                       class="w-full rounded-xl border-0 bg-latar-2 p-3 pl-9 text-sm text-navy-900 ring-1 ring-garis placeholder:text-teks-redup" placeholder="Nama kamu">
            </div>
            <p class="mt-1 text-[11px] text-teks-sekunder">Nama ini terlihat di keranjang meja dan nota pesanan.</p>
            @error('nama') <p class="mt-1 text-[11px] font-semibold text-merah">{{ $message }}</p> @enderror

            <label for="email" class="mt-4 block text-xs font-semibold text-navy-900">Email kamu</label>
            <div class="relative mt-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-teks-sekunder" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input id="email" name="email" type="email" x-model="email" maxlength="120" required autocomplete="email"
                       class="w-full rounded-xl border-0 bg-latar-2 p-3 pl-9 text-sm text-navy-900 ring-1 ring-garis placeholder:text-teks-redup" placeholder="nama@email.com">
            </div>
            <p class="mt-1 text-[11px] text-teks-sekunder">Untuk struk digital dan link darurat jika browser tertutup.</p>
            @error('email') <p class="mt-1 text-[11px] font-semibold text-merah">{{ $message }}</p> @enderror
        </section>

        {{-- Talangan: hanya bisa dipilih jika kantin mengizinkan (PRD 8.5) --}}
        <section class="rounded-2xl bg-white p-4 ring-1 ring-garis">
            <h2 class="text-sm font-bold text-navy-900">Pengaturan sesi meja</h2>
            @if ($kantin->izinkan_talangan)
                <label for="talangan" class="mt-3 flex cursor-pointer items-start gap-3 rounded-xl bg-latar-2 p-3">
                    <input id="talangan" name="talangan" type="checkbox" value="1" @checked(old('talangan'))
                           class="mt-0.5 size-5 shrink-0 rounded border-garis-tegas accent-navy-800">
                    <span>
                        <span class="block text-sm font-bold text-navy-900">Izinkan talangi pesanan</span>
                        <span class="block text-[11px] text-teks-sekunder">Bila ada teman yang terlambat bayar, kamu dapat menalangi sisa tagihan mereka agar pesanan meja lekas dimasak. Pilihan ini tidak bisa diubah setelah grup dibuat.</span>
                    </span>
                </label>
            @else
                <p class="mt-3 flex items-start gap-2 rounded-xl bg-latar-2 p-3 text-[11px] text-teks-sekunder">
                    <span class="mt-px"><svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg></span>
                    Talangan tidak tersedia di kantin ini. Setiap anggota membayar tagihannya sendiri.
                </p>
            @endif
        </section>

        <button type="submit" :disabled="kirim"
                class="flex w-full items-center justify-center gap-2 rounded-full bg-navy-900 px-4 py-3.5 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50">
            Mulai keranjang grup <span aria-hidden="true">→</span>
        </button>
    </form>

    <p class="mt-3 text-center text-[11px] text-teks-sekunder">
        Maksimal {{ \App\Models\KeranjangGrup::MAKS_ANGGOTA }} anggota. Grup ditutup otomatis jika belum checkout dalam {{ \App\Models\KeranjangGrup::MASA_BERLAKU_MENIT }} menit.
    </p>
    <p class="mt-2 text-center text-xs text-teks-sekunder">
        Sudah punya kode? <a href="{{ route('grup.gabung') }}" class="font-bold text-navy-800 underline">Gabung grup</a>
    </p>
@else
    {{-- ===== Keadaan 2: undangan (kode, tautan, QR) ===== --}}
    <div data-keadaan="undangan" x-data="salinUndangan(@js($grup->kode), @js($tautan))">

        @if (! $grup->bisaDigabungi())
            <div role="alert" class="mb-3 rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">
                Grup ini sudah ditutup. Kode di bawah tidak bisa dipakai bergabung lagi.
            </div>
        @elseif (session('status'))
            <div role="status" class="mb-3 rounded-xl bg-green-700 px-3 py-2 text-xs font-semibold text-white">{{ session('status') }}</div>
        @endif

        {{-- Kode undangan --}}
        <section class="rounded-2xl bg-white p-4 text-center ring-1 ring-garis">
            <p class="text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Kode undangan</p>
            <p class="mt-2 font-mono text-4xl font-bold tracking-[0.3em] text-navy-900" aria-label="Kode grup {{ implode(' ', str_split($grup->kode)) }}">{{ $grup->kode }}</p>
            <button type="button" @click="salin(@js($grup->kode), 'kode')"
                    class="mt-3 rounded-xl bg-navy-800 px-4 py-2 text-xs font-bold text-teks-di-gelap">
                <span x-text="disalin === 'kode' ? 'Kode disalin' : 'Salin kode'">Salin kode</span>
            </button>
        </section>

        {{-- Tautan dan QR --}}
        <section class="mt-3 rounded-2xl bg-white p-4 ring-1 ring-garis">
            <p class="text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Tautan undangan</p>
            <input type="text" readonly value="{{ $tautan }}" aria-label="Tautan undangan" @focus="$event.target.select()"
                   class="mt-1 w-full rounded-xl border-0 bg-isian p-3 font-mono text-xs text-navy-900">
            <div class="mt-3 flex gap-2">
                <button type="button" @click="salin(@js($tautan), 'tautan')"
                        class="flex-1 rounded-xl bg-navy-800 px-4 py-2 text-xs font-bold text-teks-di-gelap">
                    <span x-text="disalin === 'tautan' ? 'Tautan disalin' : 'Salin tautan'">Salin tautan</span>
                </button>
                <button type="button" x-show="bisaBagi" x-cloak @click="bagi()"
                        class="rounded-xl bg-isian px-4 py-2 text-xs font-bold text-navy-900">Bagikan</button>
            </div>

            <div class="mx-auto mt-4 w-44 rounded-xl bg-white p-2 ring-1 ring-garis">
                {!! $qr !!}
            </div>
            <p class="mt-2 text-center text-[11px] text-teks-sekunder">Pindai untuk bergabung</p>
        </section>

        {{-- Pilihan talangan (tidak berubah setelah grup dibuat) --}}
        <section class="mt-3 flex items-center justify-between rounded-2xl bg-white p-4 ring-1 ring-garis">
            <div>
                <p class="text-sm font-bold text-navy-900">Talangan</p>
                <p class="text-[11px] text-teks-sekunder">
                    @if ($grup->izinkan_talangan)
                        Pembuat grup boleh membayarkan tagihan anggota.
                    @elseif ($kantin->izinkan_talangan)
                        Tidak diaktifkan untuk grup ini.
                    @else
                        Tidak tersedia di kantin ini.
                    @endif
                </p>
            </div>
            <span class="rounded-full px-3 py-1 text-[11px] font-bold {{ $grup->izinkan_talangan ? 'bg-green-50 text-green-700' : 'bg-isian text-teks-sekunder' }}">
                {{ $grup->izinkan_talangan ? 'Aktif' : 'Nonaktif' }}
            </span>
        </section>

        <p class="mt-3 text-center text-[11px] text-teks-sekunder">
            Maksimal {{ \App\Models\KeranjangGrup::MAKS_ANGGOTA }} anggota. Grup ditutup otomatis jika belum checkout dalam {{ \App\Models\KeranjangGrup::MASA_BERLAKU_MENIT }} menit.
        </p>

        <a href="{{ route('grup.keranjang', $grup->kode) }}"
           class="mt-4 block w-full rounded-full bg-navy-900 px-4 py-3 text-center text-sm font-bold text-white">
            ← Kembali ke keranjang grup
        </a>
    </div>
@endif

</div>
@endsection

@push('scripts')
    @include('pelanggan.partials.skrip-data-diri')
    <script>
        // Tombol Salin kode / Bagikan link di formulir: salin ke clipboard, atau buka menu bagikan HP.
        document.addEventListener('click', async (e) => {
            const b = e.target.closest('[data-salin]');
            if (!b || b.closest('[data-keadaan="undangan"]')) return;
            const teks = b.dataset.salin;
            try {
                if (teks.startsWith('http') && navigator.share) {
                    await navigator.share({ title: 'Gabung grup Mise Table', url: teks });
                    return;
                }
                await navigator.clipboard.writeText(teks);
                const label = b.querySelector('span');
                const awal = label.textContent;
                label.textContent = b.dataset.label;
                setTimeout(() => { label.textContent = awal; }, 1500);
            } catch (_) {}
        });
    </script>
@endpush
