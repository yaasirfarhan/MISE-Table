{{-- [MAGFIRAH · Tugas 2 · M-04] Halaman Keranjang solo (frame M-04 HP dan Desktop). --}}
@extends('layouts.pelanggan')

@section('judul', 'Keranjang')

@section('header')
    <x-header-pelanggan judul="Keranjang"
        :keterangan="$jumlahLapak ? 'Pesanan dari '.$jumlahLapak.' lapak. Ambil di masing-masing lapak.' : 'Keranjangmu masih kosong.'"
        :kembali="route('beranda')" />
@endsection

@section('konten')
@php $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'); @endphp

@if ($kelompok->isEmpty())
    {{-- [MAGFIRAH · M-04] Keranjang kosong --}}
    <div class="mt-6 rounded-2xl bg-white p-6 text-center ring-1 ring-garis">
        <p class="text-sm font-bold text-navy-900">Belum ada menu di keranjang</p>
        <p class="mt-1 text-xs text-teks-sekunder">Pilih menu dari lapak mana saja, lalu bayar sekali.</p>
        <a href="{{ route('beranda') }}" class="mt-4 inline-block rounded-xl bg-oranye px-4 py-2 text-sm font-bold text-white">Lihat menu</a>
    </div>
@else
<div x-data="keranjang({!! \Illuminate\Support\Js::from(['nama' => old('nama', ''), 'email' => old('email', '')]) !!})" class="mt-4 pb-24 md:pb-10">

    {{-- [MAGFIRAH · M-04] Pesan dari server --}}
    @if (session('status'))
        <div role="status" class="mb-3 rounded-xl bg-[#15803D] px-3 py-2 text-xs font-semibold text-white">{{ session('status') }}</div>
    @endif
    @if ($errors->has('jumlah'))
        <div role="alert" class="mb-3 rounded-xl bg-oranye-muda px-3 py-2 text-xs font-semibold text-merah">{{ $errors->first('jumlah') }}</div>
    @endif
        {{-- [MAGFIRAH · M-04] Pesan penolakan checkout (stok berubah, lapak tutup, keranjang kosong) --}}
    @foreach (array_merge($errors->get('checkout'), $errors->get('keranjang')) as $galat)
        <div role="alert" class="mb-2 rounded-xl bg-oranye-muda px-3 py-2 text-xs font-semibold text-merah">{{ $galat }}</div>
    @endforeach

    <div class="grid gap-4 md:grid-cols-[1fr_340px] md:items-start">

        {{-- ===== Kolom kiri: item per lapak + data pemesan ===== --}}
        <div>
            <div class="flex justify-end">
                <button type="button" @click="ubah = !ubah" class="text-xs font-bold text-oranye" x-text="ubah ? 'Selesai' : 'Ubah'">Ubah</button>
            </div>

            {{-- [MAGFIRAH · M-04] Satu kartu per lapak --}}
            @foreach ($kelompok as $g)
                <section class="mt-2 rounded-2xl bg-white p-4 ring-1 ring-garis">
                    <h2 class="flex items-center gap-2 text-sm font-extrabold text-navy-900">
                        <span class="grid size-6 place-items-center rounded-full bg-isian text-[11px] font-bold">{{ $g['lapak']->nomor }}</span>
                        Lapak {{ $g['lapak']->nomor }} · {{ $g['lapak']->nama }}
                    </h2>

                    <ul class="mt-2 divide-y divide-garis">
                        @foreach ($g['baris'] as $b)
                            @php
                                $m = $b['menu'];
                                $masalah = $m->alasan_tidak_bisa
                                    ?: ($b['jumlah'] > $m->stok ? 'Stok tinggal '.$m->stok.' porsi' : null);
                            @endphp
                            <li class="flex gap-3 py-3">
                                <a href="{{ route('menu.show', $m) }}" class="size-14 shrink-0 overflow-hidden rounded-xl bg-isian">
                                    @if ($m->foto_url)
                                        <img src="{{ $m->foto_url }}" alt="{{ $m->nama }}" loading="lazy" class="size-full object-cover">
                                    @else
                                        <div class="grid size-full place-items-center text-lg font-extrabold text-teks-redup/40">
                                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($m->nama, 0, 1)) }}
                                        </div>
                                    @endif
                                </a>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-navy-900">{{ $m->nama }}</p>
                                    @if ($b['catatan'] !== '')
                                        <p class="text-xs italic text-teks-sekunder">{{ $b['catatan'] }}</p>
                                    @endif
                                    <p class="mt-0.5 font-mono text-sm font-bold text-navy-900">{{ $rp($m->harga) }}</p>
                                    @if ($masalah)
                                        <p class="mt-1 text-[11px] font-semibold text-merah">{{ $masalah }}. Kurangi atau hapus dulu.</p>
                                    @endif
                                </div>

                                <div class="flex flex-col items-end justify-between">
                                    {{-- [MAGFIRAH · M-04] Ubah jumlah. Jumlah 1 lalu "−" = hapus baris. --}}
                                    <div class="flex items-center rounded-full bg-isian text-sm font-bold">
                                        <form method="POST" action="{{ route('keranjang.ubah', $b['kunci']) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="jumlah" value="{{ $b['jumlah'] - 1 }}">
                                            <button type="submit" class="grid size-8 place-items-center" aria-label="Kurangi {{ $m->nama }}">−</button>
                                        </form>
                                        <span class="w-6 text-center font-mono">{{ $b['jumlah'] }}</span>
                                        <form method="POST" action="{{ route('keranjang.ubah', $b['kunci']) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="jumlah" value="{{ $b['jumlah'] + 1 }}">
                                            <button type="submit" @disabled($b['jumlah'] >= min(20, $m->stok))
                                                    class="grid size-8 place-items-center disabled:opacity-30" aria-label="Tambah {{ $m->nama }}">+</button>
                                        </form>
                                    </div>

                                    {{-- Tombol hapus muncul di mode "Ubah" --}}
                                    <form x-show="ubah" x-cloak method="POST" action="{{ route('keranjang.hapus', $b['kunci']) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-[11px] font-bold text-merah">Hapus</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @if ($jumlahLapak > 1)
                <p class="mt-3 flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-xs text-teks-sekunder ring-1 ring-garis">
                    <span class="mt-px"><svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg></span>
                    Pesananmu dibagi otomatis ke {{ $jumlahLapak }} lapak. Ambil di masing-masing lapak.
                </p>
            @endif

            {{-- [MAGFIRAH · M-04] Data pemesan. Harga/total tidak ikut dikirim: dihitung ulang di server. --}}
            <h2 class="mt-5 text-sm font-extrabold text-navy-900">Data pemesan</h2>
            <form id="form-bayar" method="POST" action="{{ route('keranjang.bayar') }}" @submit="simpan($event)"
                  class="mt-2 rounded-2xl bg-white p-4 ring-1 ring-garis">
                @csrf
                <label for="nama" class="block text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Nama</label>
                <input id="nama" name="nama" type="text" x-model="nama" maxlength="60" required autocomplete="name"
                       class="mt-1 w-full rounded-xl border-0 bg-isian p-3 text-sm text-navy-900 placeholder:text-teks-redup" placeholder="Nama kamu">
                <p class="mt-1 text-[11px] text-teks-sekunder">Dipanggil saat ambil pesanan</p>
                @error('nama') <p class="mt-1 text-[11px] font-semibold text-merah">{{ $message }}</p> @enderror

                <label for="email" class="mt-4 block text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Email</label>
                <input id="email" name="email" type="email" x-model="email" maxlength="120" required autocomplete="email"
                       class="mt-1 w-full rounded-xl border-0 bg-isian p-3 text-sm text-navy-900 placeholder:text-teks-redup" placeholder="nama@email.com">
                <p class="mt-1 text-[11px] text-teks-sekunder">Struk dan link rating dikirim ke sini</p>
                @error('email') <p class="mt-1 text-[11px] font-semibold text-merah">{{ $message }}</p> @enderror
            </form>
        </div>

        {{-- ===== Kolom kanan: rincian pembayaran ===== --}}
        <aside class="md:sticky md:top-4">
            <div class="rounded-2xl bg-white p-4 ring-1 ring-garis">
                <h2 class="text-sm font-extrabold text-navy-900">Rincian Pembayaran</h2>
                <div class="mt-3 flex items-center justify-between text-sm text-teks-sekunder">
                    <span>Subtotal ({{ $jumlahItem }} item)</span>
                    <span class="font-mono">{{ $rp($total) }}</span>
                </div>
                <div class="mt-3 flex items-center justify-between border-t border-garis pt-3">
                    <span class="text-sm font-bold text-navy-900">Total Pembayaran</span>
                    <span class="font-mono text-lg font-bold text-navy-900">{{ $rp($total) }}</span>
                </div>

                {{-- Tombol di desktop (di HP memakai bar bawah). Satu tombol oranye per halaman. --}}
                <button type="submit" form="form-bayar" :disabled="kirim || {{ $adaMasalah ? 'true' : 'false' }}"
                        class="mt-4 hidden w-full rounded-xl bg-oranye px-4 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50 md:block">
                    Bayar dengan QRIS
                </button>
                @if ($adaMasalah)
                    <p class="mt-2 hidden text-[11px] font-semibold text-merah md:block">Perbaiki item bertanda merah agar bisa membayar.</p>
                @endif
            </div>
        </aside>
    </div>

    {{-- [MAGFIRAH · M-04] Bar bawah khusus HP: total dan tombol bayar --}}
    <div class="fixed inset-x-0 bottom-0 z-30 rounded-t-3xl bg-navy-900 px-4 py-3 md:hidden">
        <div class="mx-auto flex max-w-xl items-center justify-between gap-3 text-teks-di-gelap">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-wide text-teks-redup">Total</p>
                <p class="font-mono text-base font-bold">{{ $rp($total) }}</p>
            </div>
            <button type="submit" form="form-bayar" :disabled="kirim || {{ $adaMasalah ? 'true' : 'false' }}"
                    class="rounded-xl bg-oranye px-4 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50">
                Bayar dengan QRIS
            </button>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    // [MAGFIRAH · M-04] Komponen Alpine 'keranjang': mode Ubah, isi nama/email dari perangkat,
    // dan mencegah tombol bayar ditekan dua kali.
    document.addEventListener('alpine:init', () => {
        Alpine.data('keranjang', (awal) => ({
            ubah: false,
            kirim: false,
            nama: awal.nama,
            email: awal.email,

            init() {
                // PRD 8.2: nama dan email boleh disimpan di perangkat untuk mengisi formulir berikutnya.
                try {
                    const d = JSON.parse(localStorage.getItem('mise.dataPemesan') || 'null');
                    if (d) {
                        if (!this.nama) this.nama = d.nama || '';
                        if (!this.email) this.email = d.email || '';
                    }
                } catch (e) {}
                // Tombol "kembali" browser: buka kunci tombol bayar lagi.
                window.addEventListener('pageshow', () => { this.kirim = false; });
            },

            simpan(e) {
                if (this.kirim) { e.preventDefault(); return; }
                this.kirim = true;
                try {
                    localStorage.setItem('mise.dataPemesan', JSON.stringify({ nama: this.nama, email: this.email }));
                } catch (err) {}
            },
        }));
    });
</script>
@endpush