@extends('layouts.penjual')

@section('judul', 'Pembayaran QRIS')

@section('konten')
@php
    $pesanan = $pembayaran->pesanan;
    $items = $pesanan->bagianLapak->first()->item;
    $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $bayangan = 'shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]';
@endphp

    @if (session('info'))
        <div class="mb-4 rounded-xl bg-biru-muda px-4 py-3 text-sm font-semibold text-navy-900">{{ session('info') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-[#FFDAD6] px-4 py-3 text-sm font-semibold text-merah">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-12 items-stretch gap-4">
        {{-- KIRI: kode QR --}}
        <section class="col-span-12 flex flex-col items-center justify-center gap-4 rounded-[20px] bg-latar p-6 lg:col-span-7 {{ $bayangan }}">
            <div class="text-center">
                <p class="text-[11px] font-bold uppercase leading-[14px] tracking-[0.05em] text-teks-sekunder">Pindai untuk membayar</p>
                <p class="mt-1 text-[13px] text-teks-sekunder">Minta pembeli memindai kode ini dengan aplikasi e-wallet atau m-banking.</p>
            </div>

            <div id="qr" data-qris="{{ $pembayaran->qris_string }}"
                 class="grid size-72 place-items-center rounded-2xl bg-white p-4 ring-1 ring-garis"></div>

            <p class="text-[40px] font-extrabold leading-[48px] tracking-[-0.025em]">{{ $rupiah($pembayaran->jumlah) }}</p>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-latar-2 px-3 py-1 text-[13px] text-teks-sekunder">
                Berlaku sampai <b id="jam-batas" class="text-navy-900"></b>
                <span class="text-teks-redup">·</span>
                sisa <b id="hitung-mundur" data-batas="{{ $pembayaran->batas_bayar?->toIso8601String() }}" class="font-mono text-navy-900">--:--</b>
            </p>
        </section>

        {{-- KANAN: ringkasan + aksi --}}
        <section class="col-span-12 flex flex-col gap-3 rounded-[20px] bg-latar p-4 lg:col-span-5 {{ $bayangan }}">
            <div class="flex items-start justify-between gap-2 pt-1">
                <div>
                    <p class="text-[11px] font-bold uppercase leading-[14px] tracking-[0.05em] text-teks-sekunder">Nomor transaksi</p>
                    <h2 class="text-lg font-semibold leading-6">{{ $pesanan->nomor_transaksi }}</h2>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-oranye-muda px-2 py-0.5 text-[11px] font-bold leading-[18px] text-[#390C00]">
                    <span class="size-1.5 animate-pulse rounded-full bg-oranye"></span> Menunggu
                </span>
            </div>

            @if ($pesanan->nama_pemesan)
                <p class="flex items-center gap-2 rounded-lg bg-latar-2 px-3 py-2 text-sm">
                    <img src="{{ asset('img/ikon/kasir-orang.svg') }}" alt="" class="h-3 w-5">
                    <b class="font-semibold">{{ $pesanan->nama_pemesan }}</b>
                </p>
            @endif

            <div>
                <p class="mb-1 text-[11px] font-bold uppercase leading-[14px] tracking-[0.05em] text-teks-sekunder">Rincian pesanan</p>
                <ul class="flex flex-col gap-1">
                    @foreach ($items as $item)
                        <li class="flex items-center justify-between rounded-lg bg-latar-2 p-2">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold">{{ $item->nama_menu }}</span>
                                <span class="block text-[11px] font-bold tracking-[0.04em] text-teks-sekunder">{{ $item->jumlah }} × {{ $rupiah($item->harga_satuan) }}</span>
                            </span>
                            <span class="shrink-0 text-sm font-semibold">{{ $rupiah($item->subtotal) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="flex items-center justify-between rounded-xl bg-latar-2 p-3">
                <span class="text-sm text-teks-sekunder">Total ({{ $items->sum('jumlah') }} item)</span>
                <span class="text-xl font-extrabold tracking-[-0.015em]">{{ $rupiah($pesanan->total) }}</span>
            </div>

            {{-- Tombol selalu di dasar kartu --}}
            <div class="mt-auto flex flex-col gap-2 pt-2">
                <form method="POST" action="{{ route('penjual.kasir.qris.cek', $pembayaran) }}">
                    @csrf
                    <button type="submit" class="flex h-[50px] w-full items-center justify-center rounded-xl bg-oranye text-base font-bold text-latar {{ $bayangan }}">
                        Cek pembayaran
                    </button>
                </form>
                <a href="{{ route('penjual.kasir.index') }}"
                   class="flex h-11 items-center justify-center rounded-xl bg-isian text-sm font-semibold hover:bg-garis">
                    Kembali ke kasir
                </a>
            </div>

            @if (session('url_simulator'))
                <div class="rounded-xl border border-dashed border-garis-tegas p-3">
                    <p class="text-xs text-teks-sekunder"><b class="text-navy-900">Mode Sandbox.</b> Tempel URL ini di QRIS Simulator Midtrans.</p>
                    <div class="mt-2 flex gap-2">
                        <input id="url-simulator" readonly value="{{ session('url_simulator') }}" onclick="this.select()"
                               class="min-w-0 flex-1 truncate rounded-lg bg-latar-2 px-2 py-1.5 font-mono text-[11px]">
                        <button type="button" id="salin-url" class="shrink-0 rounded-lg bg-navy-900 px-3 text-xs font-semibold text-latar">Salin</button>
                    </div>
                </div>
            @endif
        </section>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
        (() => {
            // Gambar QR dari qr_string Midtrans.
            const wadah = document.getElementById('qr');
            const qr = qrcode(0, 'M');
            qr.addData(wadah.dataset.qris);
            qr.make();
            wadah.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 0, scalable: true });

            // Hitung mundur sampai batas bayar.
            const el = document.getElementById('hitung-mundur');
            const batas = new Date(el.dataset.batas);
            document.getElementById('jam-batas').textContent =
                batas.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

            const tik = () => {
                const sisa = Math.max(0, Math.floor((batas - Date.now()) / 1000));
                el.textContent = String(Math.floor(sisa / 60)).padStart(2, '0') + ':' + String(sisa % 60).padStart(2, '0');
                if (sisa === 0) {
                    el.textContent = 'habis';
                    el.classList.add('text-merah');
                    wadah.classList.add('opacity-20', 'grayscale');
                    setTimeout(() => location.reload(), 3000); // server akan mengecek ke Midtrans
                    return;
                }
                setTimeout(tik, 1000);
            };
            tik();

            // Tombol salin URL simulator (hanya ada di mode Sandbox).
            const salin = document.getElementById('salin-url');
            salin?.addEventListener('click', async () => {
                await navigator.clipboard.writeText(document.getElementById('url-simulator').value);
                salin.textContent = 'Tersalin';
                setTimeout(() => (salin.textContent = 'Salin'), 1500);
            });
        })();
    </script>
@endsection