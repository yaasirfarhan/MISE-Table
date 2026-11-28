{{-- [DANI · Tugas 3 · M-05] Keranjang grup (frame M-05 HP dan Desktop).
     Item anggota lain hanya bisa dilihat; tombol ubah hanya ada di kartu milik sendiri.
     Semua aturan tetap dicek ulang di server (KeranjangGrupService). --}}
@extends('layouts.pelanggan')

@section('judul', 'Keranjang grup')

@section('header')
<header class="rounded-b-[28px] bg-navy-800 px-4 pb-6 pt-5 text-teks-di-gelap">
    <div class="mx-auto max-w-5xl">
        <div class="flex items-center gap-3">
            <a href="{{ route('beranda') }}" class="grid size-10 place-items-center rounded-full bg-white/12" aria-label="Kembali ke beranda">←</a>
            <h1 class="text-2xl font-extrabold">Keranjang grup</h1>
        </div>
        <div class="mt-5 flex flex-wrap items-center gap-3">
            <button type="button" data-salin="{{ $grup->kode }}"
                    class="flex items-center gap-2 rounded-full bg-navy-900 px-4 py-2" aria-label="Salin kode grup">
                <span class="text-[10px] font-bold tracking-[0.1em] text-teks-di-gelap/70">KODE:</span>
                <span class="font-mono text-lg font-bold tracking-[0.2em]">{{ $grup->kode }}</span>
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/></svg>
            </button>
            <a href="{{ route('grup.undangan', $grup->kode) }}" class="flex items-center gap-2 text-sm font-semibold">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
                Bagikan link / QR
            </a>
        </div>
    </div>
</header>
@endsection

@section('konten')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $sayaPembuat = $saya->adalah_pembuat;
    $inisial = fn ($nama) => mb_strtoupper(mb_substr(trim($nama), 0, 1));
@endphp

<div id="papan-grup" class="mt-5 pb-10">
    @if (session('status'))
        <div role="status" class="mb-3 rounded-xl bg-[#15803D] px-3 py-2 text-xs font-semibold text-white">{{ session('status') }}</div>
    @endif
    @foreach ($errors->all() as $galat)
        <div role="alert" class="mb-3 rounded-xl bg-oranye-muda px-3 py-2 text-xs font-semibold text-merah">{{ $galat }}</div>
    @endforeach
    @if ($tertutup)
        <div role="alert" class="mb-3 rounded-xl bg-[#FFDAD6] px-3 py-2 text-xs font-semibold text-merah">Grup ini sudah ditutup (lewat 60 menit atau dibatalkan). Buat grup baru untuk memesan.</div>
    @elseif ($grup->status === 'terkunci')
        <div class="mb-3 rounded-xl bg-biru-muda px-3 py-2 text-xs font-semibold text-navy-800">
            Grup dikunci pembuat. Menu tidak bisa diubah sampai {{ $sayaPembuat ? 'kamu membuka kuncinya' : 'pembuat membuka kunci' }} atau checkout.
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-[1fr_340px] md:items-start">
        {{-- ===== Kiri: kartu per anggota ===== --}}
        <div class="flex flex-col gap-4">
            @foreach ($anggota as $a)
                @php
                    $milikku = (int) $a->id === (int) $saya->id;
                    $daftar = $item->get($a->id, collect());
                @endphp
                <section class="relative overflow-hidden rounded-2xl bg-white p-4 ring-1 ring-garis {{ $milikku ? 'pl-5' : '' }}">
                    @if ($milikku)
                        <span class="absolute inset-y-0 left-0 w-1.5 bg-oranye"></span>
                    @endif
                    <div class="flex items-center justify-between gap-2 border-b border-garis pb-3">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 place-items-center rounded-full font-bold {{ $milikku ? 'bg-navy-900 text-white' : 'bg-biru-muda text-navy-800' }}">{{ $inisial($a->nama) }}</span>
                            <div>
                                <p class="font-bold">
                                    {{ $a->nama }}
                                    @if ($a->adalah_pembuat)<span class="text-xs font-semibold text-oranye"> · Pembuat</span>@endif
                                    @if ($milikku)<span class="text-xs font-semibold text-oranye"> (kamu)</span>@endif
                                </p>
                                <p class="text-xs text-teks-sekunder">{{ $daftar->count() }} menu</p>
                            </div>
                        </div>
                        @if ($milikku)
                            <span class="rounded-full bg-isian px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.06em]">Milikmu</span>
                        @else
                            <span class="flex items-center gap-1 rounded-full bg-latar-2 px-2.5 py-1 text-[11px] font-semibold text-teks-sekunder">🔒 Hanya lihat</span>
                        @endif
                    </div>

                    <ul class="mt-3 flex flex-col gap-2">
                        @forelse ($daftar as $i)
                            @php $m = $i->menu; @endphp
                            <li class="flex items-center gap-3 rounded-xl bg-latar-2 p-3">
                                <div class="size-12 shrink-0 overflow-hidden rounded-lg bg-isian">
                                    @if ($m->foto_url)
                                        <img src="{{ $m->foto_url }}" alt="" loading="lazy" class="size-full object-cover">
                                    @else
                                        <div class="grid size-full place-items-center font-extrabold text-teks-redup/50">{{ $inisial($m->nama) }}</div>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold">{{ $m->nama }}</p>
                                    <p class="truncate text-xs text-teks-sekunder">Lapak {{ $m->lapak->nomor }} · {{ $m->lapak->nama }}@if ($i->catatan) · "{{ $i->catatan }}"@endif</p>
                                    <p class="text-sm font-bold">{{ $rp($m->harga * $i->jumlah) }}</p>
                                </div>
                                @if ($milikku && $terbuka)
                                    <div class="flex items-center gap-1 rounded-full bg-white px-1 py-1 ring-1 ring-garis">
                                        <form method="POST" action="{{ route('grup.item.ubah', [$grup->kode, $i->id]) }}">
                                            @csrf
                                            <input type="hidden" name="jumlah" value="{{ $i->jumlah - 1 }}">
                                            <button class="grid size-7 place-items-center rounded-full hover:bg-isian" aria-label="Kurangi {{ $m->nama }}">−</button>
                                        </form>
                                        <span class="w-5 text-center text-sm font-bold">{{ $i->jumlah }}</span>
                                        <form method="POST" action="{{ route('grup.item.ubah', [$grup->kode, $i->id]) }}">
                                            @csrf
                                            <input type="hidden" name="jumlah" value="{{ $i->jumlah + 1 }}">
                                            <button class="grid size-7 place-items-center rounded-full hover:bg-isian" aria-label="Tambah {{ $m->nama }}">+</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold ring-1 ring-garis">×{{ $i->jumlah }}</span>
                                @endif
                            </li>
                        @empty
                            <li class="rounded-xl border border-dashed border-garis-tegas p-4 text-center text-xs text-teks-sekunder">
                                {{ $milikku ? 'Kamu belum memilih menu. Tambah lewat tombol di bawah.' : 'Belum memilih menu.' }}
                            </li>
                        @endforelse
                    </ul>

                    @if ($daftar->isNotEmpty())
                        <div class="mt-2 flex items-center justify-between rounded-xl bg-latar-2 px-3 py-2.5 text-sm">
                            <span class="text-teks-sekunder">Subtotal {{ $a->nama }}</span>
                            <b>{{ $rp($subtotal[$a->id]) }}</b>
                        </div>
                    @endif
                </section>
            @endforeach

            {{-- Tambah menu untukku: daftar menu kantin, + menambah satu porsi ke bagian sendiri --}}
            @if ($terbuka)
                <details class="group rounded-2xl bg-latar-2 ring-1 ring-garis" @if ($errors->any()) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-center gap-2 px-4 py-4 text-sm font-bold [&::-webkit-details-marker]:hidden">
                        <span class="grid size-5 place-items-center rounded-full border-2 border-oranye text-xs text-oranye">+</span>
                        Tambah menu untukku
                    </summary>
                    <div class="flex flex-col gap-4 border-t border-garis p-4">
                        @foreach ($katalog as $lapak)
                            <div>
                                <p class="mb-2 text-xs font-bold uppercase tracking-[0.06em] text-teks-sekunder">Lapak {{ $lapak->nomor }} · {{ $lapak->nama }}</p>
                                <ul class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($lapak->menu as $m)
                                        <li class="flex items-center gap-3 rounded-xl bg-white p-2.5 ring-1 ring-garis {{ $m->alasan_tidak_bisa ? 'opacity-50' : '' }}">
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-sm font-bold">{{ $m->nama }}</p>
                                                <p class="text-xs text-teks-sekunder">{{ $rp($m->harga) }} · {{ $m->alasan_tidak_bisa ?? 'stok ' . $m->stok }}</p>
                                            </div>
                                            @unless ($m->alasan_tidak_bisa)
                                                <form method="POST" action="{{ route('grup.item.tambah', $grup->kode) }}">
                                                    @csrf
                                                    <input type="hidden" name="menu_id" value="{{ $m->id }}">
                                                    <button class="grid size-8 place-items-center rounded-full bg-navy-900 text-lg font-bold text-white" aria-label="Tambah {{ $m->nama }} untukku">+</button>
                                                </form>
                                            @endunless
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>

        {{-- ===== Kanan: ringkasan grup + aksi pembuat ===== --}}
        <aside class="rounded-2xl bg-white p-5 ring-1 ring-garis md:sticky md:top-4">
            <div class="flex items-center justify-between border-b border-garis pb-3">
                <p class="font-semibold">👥 {{ $anggota->count() }} anggota</p>
                <span class="rounded-full bg-latar-2 px-2.5 py-0.5 text-xs text-teks-sekunder">{{ $jumlahItem }} item total</span>
            </div>

            <p class="mt-4 text-xs font-semibold uppercase tracking-[0.06em] text-teks-sekunder">Total grup</p>
            <p class="text-3xl font-extrabold">{{ $rp($total) }}</p>

            <p class="mt-4 flex gap-2 rounded-xl bg-latar-2 p-3 text-xs leading-5 text-teks-sekunder">
                <span class="text-oranye">ⓘ</span>
                Tiap orang bayar bagiannya sendiri setelah checkout. Batas bayar {{ $grup->kantin->batas_bayar_menit ?? 10 }} menit setelah pesanan diajukan.
                @if ($talangan) Pembuat grup boleh menalangi bagian anggota. @endif
            </p>

            <p class="mt-5 text-xs font-semibold uppercase tracking-[0.06em] text-teks-sekunder">Rincian per anggota</p>
            <ul class="mt-2 flex flex-col gap-2 border-b border-garis pb-4 text-sm">
                @foreach ($anggota as $a)
                    <li class="flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            <span class="size-2 rounded-full {{ $a->adalah_pembuat ? 'bg-oranye' : 'bg-biru-muda' }}"></span>
                            {{ $a->nama }}{{ $a->adalah_pembuat ? ' (Pembuat)' : '' }}
                        </span>
                        <span class="font-mono text-[13px] font-bold">{{ $rp($subtotal[$a->id]) }}</span>
                    </li>
                @endforeach
            </ul>

            @if ($sayaPembuat && ! $tertutup)
                <div class="mt-4 flex gap-2">
                    @if ($grup->status === 'terbuka')
                        <form method="POST" action="{{ route('grup.kunci', $grup->kode) }}" class="flex-1">
                            @csrf
                            <button class="h-12 w-full rounded-full bg-navy-900 text-sm font-bold text-white disabled:opacity-40" @disabled($jumlahItem === 0)>🔒 Kunci grup</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('grup.buka', $grup->kode) }}">
                            @csrf
                            <button class="h-12 rounded-full bg-latar-2 px-4 text-sm font-semibold ring-1 ring-garis">Buka kunci</button>
                        </form>
                        <form method="POST" action="{{ route('grup.checkout', $grup->kode) }}" class="flex-1" onsubmit="this.querySelector('button').disabled = true">
                            @csrf
                            <button class="h-12 w-full rounded-full bg-oranye text-sm font-bold text-white">Checkout grup →</button>
                        </form>
                    @endif
                </div>
                <p class="mt-3 text-center text-xs text-teks-sekunder">
                    {{ $grup->status === 'terbuka' ? 'Kunci grup dulu supaya isi keranjang tidak berubah saat checkout.' : 'Pembayaran via QRIS per anggota.' }}
                </p>
            @elseif (! $tertutup)
                <p class="mt-4 rounded-xl bg-latar-2 p-3 text-center text-xs text-teks-sekunder">Menunggu pembuat grup mengunci dan checkout. Halaman ini diperbarui otomatis.</p>
            @endif
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        // Salin kode grup
        document.addEventListener('click', async (e) => {
            const b = e.target.closest('[data-salin]');
            if (!b) return;
            try { await navigator.clipboard.writeText(b.dataset.salin); b.querySelector('span:last-of-type').textContent = 'Tersalin'; } catch (_) {}
            setTimeout(() => location.reload(), 900);
        });

        // Polling ±5 detik (PRD 9): ambil ulang halaman dan ganti isi papan, kecuali saat
        // daftar menu sedang dibuka atau formulir sedang dikirim.
        let mengirim = false;
        document.addEventListener('submit', () => { mengirim = true; });
        setInterval(async () => {
            if (mengirim || document.querySelector('#papan-grup details[open]')) return;
            try {
                const res = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
                if (res.redirected) { location.href = res.url; return; } // sudah checkout → ke pembayaran
                if (!res.ok) return;
                const baru = new DOMParser().parseFromString(await res.text(), 'text/html').getElementById('papan-grup');
                if (baru) document.getElementById('papan-grup').replaceWith(baru);
            } catch (_) {}
        }, 5000);
    })();
</script>
@endpush
