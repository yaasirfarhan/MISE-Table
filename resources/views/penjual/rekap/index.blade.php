@extends('layouts.penjual')

@section('judul', 'Rekap harian')

@section('konten')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $ikon = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"';
    $tglIso = $d['tanggal']->toDateString();
    $hariIni = $d['tanggal']->isToday();
    $labelHari = $hariIni ? 'Hari Ini' : $d['tanggal']->locale('id')->isoFormat('D MMM');
    $maksJam = max(1, collect($d['perJam']['seri'])->max('nilai'));
    $puncak = $d['perJam']['puncak'];
    $maksMenu = max(1, collect($d['terlaris'])->max('porsi'));
    $warnaSumber = ['kasir' => 'bg-biru-muda', 'aplikasi' => 'bg-isian', 'grup' => 'bg-oranye-muda'];
    $titikSumber = ['kasir' => 'bg-[#3b5bdb]', 'aplikasi' => 'bg-navy-900', 'grup' => 'bg-oranye'];
@endphp

    {{-- Judul + filter tanggal + unduh CSV --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-[32px] font-bold leading-10 tracking-[-0.03em]">Rekap Harian</h1>
            <span class="rounded bg-isian px-2 py-0.5 text-[11px] font-bold uppercase tracking-[0.06em] text-teks-sekunder">Lapak {{ $lapak->nomor }}</span>
        </div>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('penjual.rekap.index') }}" class="flex items-center gap-2 rounded-xl bg-white px-3 py-2 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                <svg class="size-4 text-teks-sekunder" {!! $ikon !!}><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                <input type="date" name="tanggal" value="{{ $tglIso }}" max="{{ today()->toDateString() }}"
                       onchange="this.form.submit()" aria-label="Pilih tanggal rekap"
                       class="bg-transparent text-sm font-semibold focus:outline-none">
            </form>
            <a href="{{ route('penjual.rekap.unduh', ['tanggal' => $tglIso]) }}"
               class="flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold shadow-[0_1px_1px_rgba(0,0,0,0.05)] hover:bg-latar-2">
                <svg class="size-4" {!! $ikon !!}><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                Unduh CSV
            </a>
        </div>
    </div>

    {{-- Kartu ringkasan --}}
    <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="relative overflow-hidden rounded-2xl bg-navy-900 p-4 text-latar">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold uppercase tracking-[0.04em]">Total penjualan</p>
                <svg class="size-5" {!! $ikon !!}><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
            </div>
            <p class="mt-8 text-[40px] font-extrabold leading-[48px] tracking-[-0.02em]">{{ $rp($d['total']) }}</p>
            <p class="text-sm opacity-80">{{ $d['jumlah'] }} transaksi total</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold uppercase tracking-[0.04em] text-teks-sekunder">Pembayaran QRIS</p>
                <img src="{{ asset('img/ikon/kasir-qris.svg') }}" alt="" class="size-5 brightness-0">
            </div>
            <p class="mt-8 text-[34px] font-extrabold leading-[44px] tracking-[-0.02em]">{{ $rp($d['qris']) }}</p>
            <p class="text-sm text-teks-sekunder">{{ $d['jumlahQris'] }} transaksi ({{ $d['persenQris'] }}%)</p>
        </div>
        <div class="rounded-2xl bg-white p-4 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold uppercase tracking-[0.04em] text-teks-sekunder">Pembayaran tunai</p>
                <img src="{{ asset('img/ikon/kasir-tunai.svg') }}" alt="" class="size-5 brightness-0">
            </div>
            <p class="mt-8 text-[34px] font-extrabold leading-[44px] tracking-[-0.02em]">{{ $rp($d['tunai']) }}</p>
            <p class="text-sm text-teks-sekunder">{{ $d['jumlahTunai'] }} transaksi ({{ $d['persenTunai'] }}%)</p>
        </div>
    </div>

    <div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        {{-- Menu terlaris --}}
        <section class="flex flex-col rounded-2xl bg-white p-4 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="flex items-center gap-2 text-lg font-semibold">
                    <svg class="size-5" {!! $ikon !!}><path d="M12 3c1 3 4 4.5 4 8.5a4 4 0 0 1-8 0c0-1.5.5-2.5 1.5-3.5 0 1.5 1 2.5 2 2.5 0-3-1-5 .5-7.5z"/></svg>
                    Menu Terlaris ({{ $labelHari }})
                </h2>
                <span class="text-xs font-semibold text-teks-sekunder">{{ $d['porsi'] }} porsi terjual</span>
            </div>

            <div class="flex flex-1 flex-col gap-4">
                @forelse ($d['terlaris'] as $i => $m)
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2 font-semibold">
                                <span class="grid size-5 place-items-center rounded-full text-[11px] font-bold {{ $i === 0 ? 'bg-navy-900 text-white' : 'bg-isian' }}">{{ $i + 1 }}</span>
                                {{ $m['nama'] }}
                            </span>
                            <span class="font-bold">{{ $rp($m['nilai']) }}</span>
                        </div>
                        <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-isian">
                            <div class="h-full rounded-full {{ $i === 0 ? 'bg-navy-900' : 'bg-teks-sekunder' }}" style="width: {{ round($m['porsi'] / $maksMenu * 100) }}%"></div>
                        </div>
                        <div class="mt-1 flex justify-between text-[13px] text-teks-sekunder">
                            <span>{{ $m['porsi'] }} porsi</span>
                            <span class="text-xs font-semibold">{{ number_format($m['persen'], 1, ',', '.') }}% volume</span>
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-garis-tegas p-6 text-center text-[13px] text-teks-sekunder">Belum ada penjualan pada tanggal ini.</p>
                @endforelse
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-garis pt-3 text-xs font-semibold">
                <span class="text-teks-sekunder">
                    Stok kritis:
                    @forelse ($d['stokKritis'] as $m)
                        {{ $m->nama }} (sisa {{ $m->stok }}){{ $loop->last ? '' : ',' }}
                    @empty
                        aman
                    @endforelse
                </span>
                <a href="{{ route('penjual.menu.index') }}" class="text-oranye hover:underline">Kelola stok →</a>
            </div>
        </section>

        {{-- Penjualan per jam --}}
        <section class="flex flex-col rounded-2xl bg-white p-4 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="flex items-center gap-2 text-lg font-semibold">
                    <svg class="size-5" {!! $ikon !!}><path d="m3 17 6-6 4 4 8-8M15 7h6v6"/></svg>
                    Penjualan per Jam
                </h2>
                @if ($puncak)
                    <span class="flex items-center gap-1.5 rounded-full bg-oranye-muda px-2.5 py-0.5 text-xs font-bold">
                        <span class="size-1.5 rounded-full bg-oranye"></span>
                        Puncak: {{ $puncak['jam'] }}.00 – {{ sprintf('%02d', $puncak['jam'] + 1) }}.00
                    </span>
                @endif
            </div>

            <div class="flex flex-1 items-end gap-1.5 pt-6" style="min-height: 180px">
                @foreach ($d['perJam']['seri'] as $j)
                    @php $tinggi = $j['nilai'] > 0 ? max(6, round($j['nilai'] / $maksJam * 100)) : 4; $atas = $puncak && $puncak['jam'] === $j['jam']; @endphp
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $j['jam'] }}.00 · {{ $rp($j['nilai']) }} · {{ $j['jumlah'] }} transaksi">
                        @if ($j['jumlah'] > 0)
                            <span class="text-[11px] font-bold {{ $atas ? 'text-navy-900' : 'text-teks-sekunder' }}">{{ $j['jumlah'] }}</span>
                        @endif
                        <div class="w-full rounded-t {{ $atas ? 'bg-navy-900' : ($j['nilai'] > 0 ? 'bg-navy-800/70' : 'bg-isian') }}" style="height: {{ $tinggi }}%"></div>
                        <span class="text-[11px] font-semibold {{ $atas ? 'text-navy-900' : 'text-teks-sekunder' }}">{{ $j['jam'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-garis pt-3 text-xs font-semibold">
                <span class="text-teks-sekunder">Rentang operasional: {{ $d['perJam']['buka'] }} – {{ $d['perJam']['tutup'] }} WITA</span>
                <span>Total: {{ $d['jumlah'] }} transaksi</span>
            </div>
        </section>
    </div>

    {{-- Daftar transaksi --}}
    <section class="overflow-hidden rounded-2xl bg-white shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4">
            <h2 class="flex items-center gap-2 text-lg font-semibold">
                Daftar Transaksi {{ $labelHari }}
                <span class="rounded-full bg-isian px-2 py-0.5 text-[11px] font-bold">{{ $d['transaksi']->count() }} entri</span>
            </h2>
            <form method="GET" action="{{ route('penjual.rekap.index') }}" class="relative">
                <input type="hidden" name="tanggal" value="{{ $tglIso }}">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-teks-sekunder" {!! $ikon !!}><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari no. transaksi / nama / kode"
                       class="w-72 rounded-lg bg-latar-2 py-2 pl-9 pr-3 text-sm placeholder:text-teks-redup focus:outline-none focus:ring-2 focus:ring-navy-900/20">
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-sm">
                <thead class="bg-isian text-left text-xs font-semibold uppercase tracking-[0.04em] text-teks-sekunder">
                    <tr>
                        <th class="px-4 py-3">No. transaksi</th>
                        <th class="px-4 py-3">Jam</th>
                        <th class="px-4 py-3">Pemesan</th>
                        <th class="px-4 py-3">Sumber</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @forelse ($transaksi as $t)
                        <tr class="{{ $t['aktif'] ? '' : 'text-teks-redup' }}">
                            <td class="px-4 py-3 font-mono text-[13px] font-bold">{{ $t['nomor'] }}</td>
                            <td class="px-4 py-3 text-teks-sekunder">{{ $t['jam'] }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $t['pemesan'] }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-bold {{ $warnaSumber[$t['jenisSumber']] }}">
                                    <span class="size-1.5 rounded-full {{ $titikSumber[$t['jenisSumber']] }}"></span>{{ $t['sumber'] }}
                                </span>
                                @unless ($t['aktif'])
                                    <span class="ml-1 rounded-full bg-[#FFDAD6] px-2 py-0.5 text-xs font-bold text-merah">Batal</span>
                                @endunless
                            </td>
                            <td class="px-4 py-3">{{ $t['metode'] }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $t['aktif'] ? '' : 'line-through' }}">{{ $rp($t['aktif'] ? $t['nilai'] : $t['subtotal']) }}</td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('penjual.struk.show', [$t['id'], 'dari' => 'rekap']) }}"
                                   class="inline-flex items-center gap-1.5 rounded-md bg-isian px-2.5 py-1 text-xs font-bold hover:bg-garis">
                                    <svg class="size-3.5" {!! $ikon !!}><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>
                                    Cetak struk
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-[13px] text-teks-sekunder">
                                {{ $cari !== '' ? 'Tidak ada transaksi yang cocok dengan "' . $cari . '".' : 'Belum ada transaksi pada tanggal ini.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between border-t border-garis px-4 py-3 text-xs font-semibold text-teks-sekunder">
            <span>Menampilkan {{ $transaksi->count() }} dari {{ $transaksi->total() }} transaksi</span>
            <div class="flex items-center gap-3">
                @if ($transaksi->onFirstPage())
                    <span class="text-teks-redup">Sebelumnya</span>
                @else
                    <a href="{{ $transaksi->previousPageUrl() }}" class="text-navy-900 hover:underline">Sebelumnya</a>
                @endif
                <span class="text-navy-900">{{ $transaksi->currentPage() }} / {{ $transaksi->lastPage() }}</span>
                @if ($transaksi->hasMorePages())
                    <a href="{{ $transaksi->nextPageUrl() }}" class="text-navy-900 hover:underline">Selanjutnya</a>
                @else
                    <span class="text-teks-redup">Selanjutnya</span>
                @endif
            </div>
        </div>
    </section>
@endsection
