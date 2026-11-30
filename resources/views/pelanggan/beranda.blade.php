{{-- [MAGFIRAH · Tugas 2 · M-01] Halaman Beranda kantin. --}}
@extends('layouts.pelanggan')

@section('judul', $kantin->nama)

@section('header')
    <x-header-pelanggan :merek="true" :judul="$kantin->nama" keterangan="Pesan dari meja, ambil di lapak." />
@endsection

@section('konten')
@php
    // Route grup milik Dani (Tugas 3). Selama belum ada, tombol mengarah ke '#'.
    $urlBuat = Route::has('grup.buat') ? route('grup.buat') : '#';
    $urlGabung = Route::has('grup.gabung') ? route('grup.gabung') : '#';

    // Tab Favorit yang dibuka lebih dulu: yang punya isi.
    $tabAwal = ($palingLaris->isNotEmpty() || $ratingTerbaik->isEmpty()) ? 'laris' : 'rating';
@endphp

{{-- [MAGFIRAH · M-01] Wadah komponen Alpine 'beranda' (didefinisikan di bagian scripts bawah) --}}
<div x-data="beranda(@js($ringkasan + ['pesan' => session('status'), 'tab' => $tabAwal]))">

    {{-- Semua pesanan browser ini yang belum selesai (bukan hanya yang terakhir). --}}
    @if ($pesananAktif->isNotEmpty())
        <div class="mt-4">
            @include('pelanggan.partials.pesanan-aktif')
        </div>
    @endif

    {{-- Banner animasi: ringkasan cara kerja aplikasi --}}
    @include('pelanggan.partials.hero-animasi')

    {{-- [MAGFIRAH · M-01] Buat / gabung grup --}}
    <div class="mt-4 grid grid-cols-2 gap-3">
        <a href="{{ $urlBuat }}" class="flex flex-col items-start gap-3 rounded-2xl bg-navy-900 p-4 text-teks-di-gelap sm:flex-row sm:items-center">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/12">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M18 8v6M15 11h6"/></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-bold">Buat grup</span>
                <span class="block text-[11px] text-teks-di-gelap/70">Pesan bareng teman</span>
            </span>
            <span class="hidden text-lg sm:block" aria-hidden="true">›</span>
        </a>
        <a href="{{ $urlGabung }}" class="flex flex-col items-start gap-3 rounded-2xl bg-white p-4 ring-1 ring-garis sm:flex-row sm:items-center">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-isian text-navy-800">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="12" r="4"/><path d="M12 12h9M18 12v3M21 12v2"/></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-bold text-navy-900">Gabung grup</span>
                <span class="block text-[11px] text-teks-sekunder">Gabung ke grup teman kamu</span>
            </span>
            <span class="hidden text-lg text-navy-900 sm:block" aria-hidden="true">›</span>
        </a>
    </div>

    {{-- [MAGFIRAH · M-01] Favorit: Paling laris dan Rating terbaik (dari RatingService) --}}
    <section class="mt-6">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-extrabold text-navy-900">Favorit</h2>
            <div class="flex rounded-full bg-isian p-0.5 text-[11px] font-semibold">
                <button type="button" @click="tab = 'laris'"
                        :class="tab === 'laris' ? 'bg-navy-900 text-teks-di-gelap' : 'text-teks-sekunder'"
                        class="rounded-full px-3 py-1">Paling laris</button>
                <button type="button" @click="tab = 'rating'"
                        :class="tab === 'rating' ? 'bg-navy-900 text-teks-di-gelap' : 'text-teks-sekunder'"
                        class="rounded-full px-3 py-1">Rating terbaik</button>
            </div>
        </div>

        <div x-show="tab === 'laris'" class="mt-3 grid gap-3 md:grid-cols-2">
            @forelse ($palingLaris as $menu)
                @include('pelanggan.partials.kartu-favorit', ['menu' => $menu])
            @empty
                <p class="rounded-2xl bg-white p-4 text-xs text-teks-sekunder ring-1 ring-garis md:col-span-2">
                    Belum ada penjualan dalam {{ \App\Services\RatingService::HARI_PALING_LARIS }} hari terakhir.
                </p>
            @endforelse
        </div>

        <div x-show="tab === 'rating'" x-cloak class="mt-3 grid gap-3 md:grid-cols-2">
            @forelse ($ratingTerbaik as $menu)
                @include('pelanggan.partials.kartu-favorit', ['menu' => $menu])
            @empty
                <p class="rounded-2xl bg-white p-4 text-xs text-teks-sekunder ring-1 ring-garis md:col-span-2">
                    Belum ada menu yang dirating. Beri rating setelah pesananmu selesai.
                </p>
            @endforelse
        </div>
    </section>

    {{-- [MAGFIRAH · M-01] Filter lapak (chip) --}}
    <nav class="-mx-4 mt-6 flex gap-2 overflow-x-auto px-4 pb-1" aria-label="Filter lapak">
        <a href="{{ route('beranda') }}"
           @class(['shrink-0 whitespace-nowrap rounded-full px-4 py-2 text-xs font-semibold',
                   'bg-navy-900 text-teks-di-gelap' => ! $lapakAktifId,
                   'bg-white text-teks-sekunder ring-1 ring-garis' => $lapakAktifId])>Semua</a>
        @foreach ($semuaLapak as $l)
            <a href="{{ route('beranda', ['lapak' => $l->id]) }}"
               @class(['shrink-0 whitespace-nowrap rounded-full px-4 py-2 text-xs font-semibold',
                       'bg-navy-900 text-teks-di-gelap' => $lapakAktifId === (int) $l->id,
                       'bg-white text-teks-sekunder ring-1 ring-garis' => $lapakAktifId !== (int) $l->id])>
                Lapak {{ $l->nomor }} · {{ $l->nama }}
            </a>
        @endforeach
    </nav>

    {{-- [MAGFIRAH · M-01] Menu per lapak --}}
    @forelse ($daftarLapak as $lapak)
        <section class="mt-5">
            <h2 class="flex items-center gap-2 text-sm font-extrabold text-navy-900">
                <span @class(['size-2 rounded-full', 'bg-oranye' => $lapak->status === 'buka', 'bg-teks-redup' => $lapak->status !== 'buka'])></span>
                Lapak {{ $lapak->nomor }} · {{ $lapak->nama }}
                @if ($lapak->status !== 'buka')
                    <span class="rounded-full bg-isian px-2 py-0.5 text-[10px] font-semibold text-teks-sekunder">Tutup</span>
                @endif
            </h2>

            <div class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ($lapak->menu as $menu)
                    @include('pelanggan.partials.kartu-menu', ['menu' => $menu])
                @endforeach
            </div>
        </section>
    @empty
        <p class="mt-6 rounded-2xl bg-white p-4 text-sm text-teks-sekunder ring-1 ring-garis">Belum ada menu untuk ditampilkan.</p>
    @endforelse

    {{-- [MAGFIRAH · M-01] Pesan singkat (berhasil / gagal tambah ke keranjang) --}}
    <div x-show="pesan" x-cloak x-transition role="status"
         class="toast-pelanggan fixed inset-x-0 bottom-24 z-40 mx-auto w-fit max-w-[90%] rounded-full px-4 py-2 text-xs font-semibold text-white"
         :class="galat ? 'bg-merah' : 'bg-[#15803D]'" x-text="pesan"></div>

    {{-- [MAGFIRAH · M-01] Bar keranjang bawah: jumlah item dan total ikut berubah --}}
    <div x-show="jumlah > 0" x-cloak class="bar-keranjang fixed inset-x-0 bottom-0 z-30 px-4 pb-4">
        <div class="mx-auto flex max-w-xl items-center justify-between rounded-2xl bg-navy-900 px-4 py-3 text-teks-di-gelap shadow-lg">
            <div>
                <p class="text-[11px] text-teks-redup">Keranjangmu</p>
                <p class="text-sm font-bold"><span class="angka-keranjang" x-text="jumlah"></span> item · <span x-text="rupiah(total)"></span></p>
            </div>
            <a href="{{ route('keranjang.index') }}" class="rounded-xl bg-oranye px-4 py-2 text-sm font-bold text-white">Lihat keranjang →</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // [MAGFIRAH · M-01] Komponen Alpine 'beranda': keranjang bawah, tab favorit, pesanan aktif.
    document.addEventListener('alpine:init', () => {

        // Antrean permintaan keranjang. Disimpan di luar data Alpine karena Promise
        // tidak boleh dibungkus proxy reaktif Alpine.
        let rantai = Promise.resolve();
        let antre = 0;

        Alpine.data('beranda', (awal) => ({
            jumlah: awal.jumlah,
            total: awal.total,
            qty: { ...(awal.per_menu || {}) }, // porsi tiap menu di keranjang: {menu_id: n}
            tab: awal.tab,
            pesan: '',
            galat: false,

            init() {
                if (awal.pesan) this.tampil(awal.pesan, false);
            },

            rupiah(n) {
                return 'Rp ' + Number(n).toLocaleString('id-ID');
            },

            tampil(teks, galat) {
                this.pesan = teks;
                this.galat = galat;
                clearTimeout(this._timer);
                this._timer = setTimeout(() => this.pesan = '', 3000);
            },

            // Tombol + dan − memakai "optimistic update": angka di layar langsung berubah
            // saat ditekan (tidak menunggu server), lalu permintaan dikirim di belakang.
            // Permintaan diantrekan berurutan supaya urutan klik cepat tetap benar.
            // Setelah antrean kosong, angka disamakan lagi dengan jawaban server (sumber
            // kebenaran: harga & stok tetap dihitung server). Bila server menolak, angka
            // dikembalikan seperti semula dan pesan galat ditampilkan.
            tambah(menuId, ev) {
                const info = this.info(ev);
                this.ubahLokal(menuId, +1, info.harga);
                if (ev?.currentTarget && window.MiseAnimasi) window.MiseAnimasi.terbangKeKeranjang(ev.currentTarget);
                this.tampil((info.nama || 'Menu') + ' ditambahkan ke keranjang.', false);
                this.kirim(@js(route('keranjang.tambah')), { menu_id: menuId, jumlah: 1 }, menuId, -1, info.harga);
            },

            kurangi(menuId, ev) {
                if (!(this.qty[menuId] > 0)) return;
                const info = this.info(ev);
                this.ubahLokal(menuId, -1, info.harga);
                this.kirim(@js(route('keranjang.kurangi')), { menu_id: menuId }, menuId, +1, info.harga);
            },

            info(ev) {
                const el = ev?.currentTarget?.closest('.stepper');
                return { harga: Number(el?.dataset.harga || 0), nama: el?.dataset.nama || '' };
            },

            ubahLokal(menuId, delta, harga) {
                const baru = Math.max(0, (this.qty[menuId] || 0) + delta);
                this.qty = { ...this.qty, [menuId]: baru };
                this.jumlah = Math.max(0, this.jumlah + delta);
                this.total = Math.max(0, this.total + delta * harga);
                if (window.MiseAnimasi) this.$nextTick(() => window.MiseAnimasi.gulirAngka(menuId, delta > 0 ? 'naik' : 'turun'));
            },

            kirim(url, isi, menuId, deltaBatal, harga) {
                antre++;
                rantai = rantai.then(async () => {
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            },
                            body: JSON.stringify(isi),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.ubahLokal(menuId, deltaBatal, harga); // batalkan perubahan di layar
                            this.tampil(data.message || 'Gagal mengubah keranjang.', true);
                            return;
                        }
                        // Samakan dengan server hanya bila tidak ada klik lain yang masih menunggu,
                        // supaya angka tidak "loncat mundur" saat pengguna menekan cepat.
                        if (antre === 1) {
                            this.jumlah = data.jumlah_item;
                            this.total = data.total;
                            this.qty = { ...(data.per_menu || {}) };
                        }
                    } catch (e) {
                        this.ubahLokal(menuId, deltaBatal, harga);
                        this.tampil('Koneksi bermasalah. Coba lagi.', true);
                    } finally {
                        antre--;
                    }
                });
            },
        }));
    });
</script>
@endpush