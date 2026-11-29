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

    {{-- [MAGFIRAH · M-01] Kartu Pesanan aktif. Dibaca dari localStorage; ditulis oleh halaman M-08. --}}
    <template x-if="pesananAktif">
        <a :href="pesananAktif.url" class="kartu-aktif mt-4 flex items-center justify-between rounded-2xl bg-white p-4 ring-1 ring-garis">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wide text-oranye">Pesanan aktif</p>
                <p class="text-sm font-bold text-navy-900"
                    x-text="pesananAktif.antrean ? 'Antrean #' + pesananAktif.antrean : 'Menunggu pembayaran'"></p>
            </div>
            <span class="text-xs font-semibold text-navy-800">Lihat status →</span>
        </a>
    </template>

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

        // Kontrak dengan halaman M-08 (status pesanan): M-08 menyimpan
        //   localStorage['mise.pesananAktif'] = JSON {url:'/pesanan/<token>', antrean:42, disimpan:Date.now()}
        // Data lebih dari 24 jam atau url di luar /pesanan/ dibuang (cegah tautan palsu).
        const bacaPesananAktif = () => {
            try {
                const d = JSON.parse(localStorage.getItem('mise.pesananAktif') || 'null');
                if (!d) return null;
                const umur = Date.now() - Number(d.disimpan || 0);
                if (typeof d.url !== 'string' || !d.url.startsWith('/pesanan/') || umur > 24 * 3600 * 1000) {
                    localStorage.removeItem('mise.pesananAktif');
                    return null;
                }
                return d;
            } catch (e) {
                return null;
            }
        };

        Alpine.data('beranda', (awal) => ({
            jumlah: awal.jumlah,
            total: awal.total,
            qty: { ...(awal.per_menu || {}) }, // porsi tiap menu di keranjang: {menu_id: n}
            tab: awal.tab,
            pesananAktif: null,
            pesan: '',
            galat: false,
            sibuk: false,

            init() {
                this.pesananAktif = bacaPesananAktif();
                if (awal.pesan) this.tampil(awal.pesan, false);
                this.periksaPesananAktif();
            },

            // Kartu "Pesanan aktif" disimpan di browser, jadi bisa basi: pesanan sudah selesai/batal,
            // atau database di-reset (link jadi 404). Tanyakan ke server; kalau tidak aktif lagi, buang.
            async periksaPesananAktif() {
                const d = this.pesananAktif;
                if (!d) return;
                try {
                    const res = await fetch(d.url + '/status', { cache: 'no-store' });
                    if (res.status === 404) return this.buangPesananAktif();
                    if (!res.ok) return;
                    const akar = new DOMParser().parseFromString(await res.text(), 'text/html').querySelector('[data-selesai]');
                    if (!akar || akar.dataset.selesai === '1') return this.buangPesananAktif();
                    // Perbarui nomor antrean (misal baru lunas setelah kartu disimpan).
                    this.pesananAktif = { ...d, antrean: akar.dataset.antrean ? Number(akar.dataset.antrean) : null };
                } catch (e) {}
            },

            buangPesananAktif() {
                try { localStorage.removeItem('mise.pesananAktif'); } catch (e) {}
                this.pesananAktif = null;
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

            // Kirim 1 porsi ke server. Jumlah dan total diambil dari jawaban server,
            // bukan dihitung di browser.
            async tambah(menuId, ev) {
                if (this.sibuk) return;
                this.sibuk = true;
                const tombol = ev?.currentTarget;
                try {
                    const res = await fetch(@js(route('keranjang.tambah')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ menu_id: menuId, jumlah: 1 }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.tampil(data.message || 'Gagal menambahkan ke keranjang.', true);
                        return;
                    }
                    this.terapkan(data, menuId, 'naik');
                    if (tombol && window.MiseAnimasi) window.MiseAnimasi.terbangKeKeranjang(tombol);
                    this.tampil(data.pesan, false);
                } catch (e) {
                    this.tampil('Koneksi bermasalah. Coba lagi.', true);
                } finally {
                    this.sibuk = false;
                }
            },

            // Tombol − : kurangi satu porsi. Sama seperti tambah, angka diambil dari server.
            async kurangi(menuId) {
                if (this.sibuk || !(this.qty[menuId] > 0)) return;
                this.sibuk = true;
                try {
                    const res = await fetch(@js(route('keranjang.kurangi')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ menu_id: menuId }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.tampil(data.message || 'Gagal mengubah keranjang.', true);
                        return;
                    }
                    this.terapkan(data, menuId, 'turun');
                } catch (e) {
                    this.tampil('Koneksi bermasalah. Coba lagi.', true);
                } finally {
                    this.sibuk = false;
                }
            },

            // Simpan jawaban server lalu jalankan animasi angka bergulir di semua kartu menu itu.
            terapkan(data, menuId, arah) {
                this.jumlah = data.jumlah_item;
                this.total = data.total;
                this.qty = { ...(data.per_menu || {}) };
                if (window.MiseAnimasi) this.$nextTick(() => window.MiseAnimasi.gulirAngka(menuId, arah));
            },
        }));
    });
</script>
@endpush