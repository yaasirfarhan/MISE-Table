{{-- [DANI · Tugas 3 · M-02] Buat grup. Dua keadaan: formulir (grup null) dan undangan (grup sudah dibuat).
     Pola tampilan mengikuti M-06 (HP) dan panduan PRD §12: header navy, kartu putih, satu tombol oranye. --}}
@extends('layouts.pelanggan')

@section('judul', 'Buat grup')

@section('header')
    @if ($grup)
        <x-header-pelanggan judul="Grup siap" keterangan="Bagikan kode, tautan, atau QR ke temanmu."
            :kembali="route('beranda')" />
    @else
        <x-header-pelanggan judul="Buat grup" keterangan="Pesan bareng teman, bayar masing-masing."
            :kembali="route('beranda')" />
    @endif
@endsection

@section('konten')
<div class="mx-auto mt-4 max-w-lg pb-8">

@if (! $grup)
    {{-- ===== Keadaan 1: formulir pembuat ===== --}}
    <form method="POST" action="{{ route('grup.simpan') }}" data-keadaan="form"
          x-data="dataDiri(@js(['nama' => old('nama', ''), 'email' => old('email', '')]))" @submit="simpan($event)"
          class="rounded-2xl bg-white p-4 ring-1 ring-garis">
        @csrf

        <label for="nama" class="block text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Nama</label>
        <input id="nama" name="nama" type="text" x-model="nama" maxlength="60" required autocomplete="name"
               class="mt-1 w-full rounded-xl border-0 bg-isian p-3 text-sm text-navy-900 placeholder:text-teks-redup" placeholder="Nama kamu">
        <p class="mt-1 text-[11px] text-teks-sekunder">Tampil ke anggota grup</p>
        @error('nama') <p class="mt-1 text-[11px] font-semibold text-merah">{{ $message }}</p> @enderror

        <label for="email" class="mt-4 block text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Email</label>
        <input id="email" name="email" type="email" x-model="email" maxlength="120" required autocomplete="email"
               class="mt-1 w-full rounded-xl border-0 bg-isian p-3 text-sm text-navy-900 placeholder:text-teks-redup" placeholder="nama@email.com">
        <p class="mt-1 text-[11px] text-teks-sekunder">Struk dan link rating dikirim ke sini</p>
        @error('email') <p class="mt-1 text-[11px] font-semibold text-merah">{{ $message }}</p> @enderror

        {{-- Talangan: hanya bisa dipilih jika kantin mengizinkan (PRD 8.5) --}}
        <div class="mt-5 border-t border-garis pt-4">
            @if ($kantin->izinkan_talangan)
                <label for="talangan" class="flex cursor-pointer items-start gap-3">
                    <input id="talangan" name="talangan" type="checkbox" value="1" @checked(old('talangan'))
                           class="mt-0.5 size-5 shrink-0 rounded border-garis-tegas accent-navy-800">
                    <span>
                        <span class="block text-sm font-bold text-navy-900">Izinkan talangan</span>
                        <span class="block text-[11px] text-teks-sekunder">Kamu bisa membayarkan tagihan anggota yang belum bayar. Pilihan ini tidak bisa diubah setelah grup dibuat.</span>
                    </span>
                </label>
            @else
                <p class="flex items-start gap-2 text-[11px] text-teks-sekunder">
                    <span aria-hidden="true">ⓘ</span>
                    Talangan tidak tersedia di kantin ini. Setiap anggota membayar tagihannya sendiri.
                </p>
            @endif
        </div>

        <button type="submit" :disabled="kirim"
                class="mt-5 w-full rounded-full bg-navy-900 px-4 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50">
            Buat grup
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
        @else
            <div role="status" class="mb-3 rounded-xl bg-green-50 px-3 py-2 text-xs font-semibold text-green-700">Grup berhasil dibuat.</div>
        @endif

        {{-- Kode undangan --}}
        <section class="rounded-2xl bg-white p-4 text-center ring-1 ring-garis">
            <p class="text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Kode undangan</p>
            <p class="mt-2 font-mono text-4xl font-bold tracking-[0.3em] text-navy-900" aria-label="Kode grup {{ implode(' ', str_split($grup->kode)) }}">{{ $grup->kode }}</p>
            <button type="button" @click="salin(@js($grup->kode), 'kode')"
                    class="mt-3 rounded-xl bg-navy-800 px-4 py-2 text-xs font-bold text-teks-di-gelap">
                <span x-text="disalin === 'kode' ? 'Kode disalin ✓' : 'Salin kode'">Salin kode</span>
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
                    <span x-text="disalin === 'tautan' ? 'Tautan disalin ✓' : 'Salin tautan'">Salin tautan</span>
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
           class="mt-4 block w-full rounded-xl bg-oranye px-4 py-3 text-center text-sm font-bold text-white">
            Mulai grup
        </a>
    </div>
@endif

</div>
@endsection

@push('scripts')
    @include('pelanggan.partials.skrip-data-diri')
@endpush
