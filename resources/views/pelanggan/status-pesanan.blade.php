{{-- [MAGFIRAH · Tugas 2 · M-08] Halaman Status dan pengambilan (frame M-08 HP dan Desktop). --}}
@extends('layouts.pelanggan')

@section('judul', $judul)

@section('header')
    <x-header-pelanggan :judul="$judul" :keterangan="$keterangan" :kembali="route('beranda')"
        :lebar="$bagian->count() <= 1 ? 'max-w-xl' : 'max-w-5xl'" />
@endsection

@section('konten')
<div x-data="statusPesanan({
        selesai: @js($selesai),
        urlStatus: @js(route('pesanan.status', $token)),
        path: @js(route('pesanan.show', $token, false)),
        selang: 5000
     })" @class(['mt-4 pb-10', 'mx-auto max-w-xl' => $bagian->count() <= 1])>

    {{-- [MAGFIRAH · M-08] Wadah yang isinya diganti polling. Alamat halaman tidak berubah. --}}
    <div id="status-pesanan" x-ref="wadah">
        @include('pelanggan.partials.status-bagian')
    </div>

    <a href="{{ route('beranda') }}"
       class="mt-4 flex items-center justify-center gap-2 rounded-xl bg-isian px-4 py-3 text-sm font-bold text-navy-900">
        Kembali ke menu
    </a>
</div>
@endsection

@push('scripts')
<script>
    // [MAGFIRAH · M-08] Komponen Alpine 'statusPesanan': polling 5 detik (PRD 9).
    //  - hanya mengganti isi #status-pesanan; halaman tidak pernah berpindah
    //  - dilewati saat tab tidak dilihat; berhenti saat semua bagian selesai/batal
    //  - bila fetch gagal, isi lama (termasuk QR) tetap tampil
    //  - menulis localStorage['mise.pesananAktif'] untuk kartu "Pesanan aktif" di beranda
    document.addEventListener('alpine:init', () => {
        Alpine.data('statusPesanan', (cfg) => ({
            tanda: null,
            berhenti: cfg.selesai,
            sedang: false,
            timer: null,

            init() {
                this.sinkron(this.$refs.wadah.querySelector('[data-status-root]'));
                if (this.berhenti) return;

                this.timer = setInterval(() => this.ambil(), cfg.selang);
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) this.ambil(); // kembali ke tab: segarkan segera
                });
            },

            async ambil() {
                if (document.hidden || this.berhenti || this.sedang) return;
                this.sedang = true;
                try {
                    const res = await fetch(cfg.urlStatus, {
                        headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store',
                    });
                    if (!res.ok) return;                       // gagal: biarkan isi lama
                    const html = await res.text();
                    const baru = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-status-root]');
                    if (!baru) return;
                    if (baru.dataset.tanda !== this.tanda) {   // ganti hanya bila ada perubahan
                        this.$refs.wadah.innerHTML = html;
                    }
                    this.sinkron(this.$refs.wadah.querySelector('[data-status-root]'));
                } catch (e) {
                    /* koneksi putus: isi terakhir tetap tampil sampai polling berikutnya berhasil */
                } finally {
                    this.sedang = false;
                }
            },

            sinkron(root) {
                if (!root) return;
                this.tanda = root.dataset.tanda;

                // Header navy ikut berubah (misalnya nomor antrean muncul setelah lunas).
                const h1 = document.querySelector('header h1');
                if (h1 && root.dataset.judul) {
                    h1.textContent = root.dataset.judul;
                    const ket = h1.nextElementSibling;
                    if (ket && root.dataset.keterangan) ket.textContent = root.dataset.keterangan;
                }

                this.simpanAktif(root);

                if (root.dataset.selesai === '1') {
                    this.berhenti = true;
                    clearInterval(this.timer);
                }
            },

            // Kontrak dengan beranda: {url:'/pesanan/<token>', antrean:<angka|null>, disimpan:<ms>}
            simpanAktif(root) {
                try {
                    const kunci = 'mise.pesananAktif';
                    if (root.dataset.selesai === '1') {
                        // Hapus hanya bila yang tersimpan memang pesanan ini (jangan hapus pesanan aktif lain).
                        const d = JSON.parse(localStorage.getItem(kunci) || 'null');
                        if (d && d.url === cfg.path) localStorage.removeItem(kunci);
                        return;
                    }
                    localStorage.setItem(kunci, JSON.stringify({
                        url: cfg.path,
                        antrean: root.dataset.antrean ? Number(root.dataset.antrean) : null,
                        disimpan: Date.now(),
                    }));
                } catch (e) {}
            },
        }));
    });
</script>
@endpush