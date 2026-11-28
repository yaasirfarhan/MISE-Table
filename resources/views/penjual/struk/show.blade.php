@extends('layouts.penjual')

@section('judul', 'Cetak struk')

@section('konten')
@php
    $rp = fn ($n) => number_format((int) $n, 0, ',', '.');
    $ikon = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"';
    $b = $s['bagian'][0];
    $waktu = $s['waktu']?->timezone(config('app.timezone'));
    // Baris "label ...... nilai" seperti struk thermal: garis titik mengisi ruang kosong.
    $titik = 'mx-1 mb-[3px] flex-1 border-b border-dotted border-navy-900/40';
@endphp

    {{-- Gaya khusus cetak: hanya kertas struk yang dicetak, lebar 58 mm, tanpa margin. --}}
    <style>
        @media print {
            @page { size: 58mm auto; margin: 0; }
            html, body { background: #fff !important; }
            body * { visibility: hidden !important; }
            #kertas, #kertas * { visibility: visible !important; }
            #kertas { position: absolute; left: 0; top: 0; width: 58mm !important; padding: 3mm !important; box-shadow: none !important; }
            aside { display: none !important; }
        }
    </style>

    @if (session('pesan'))
        <div class="mb-4 rounded-xl bg-[#ecfdf5] px-4 py-3 text-sm font-semibold text-[#065f46]">{{ session('pesan') }}</div>
    @endif
    @if (session('gagal'))
        <div class="mb-4 rounded-xl bg-[#FFDAD6] px-4 py-3 text-sm font-semibold text-merah">{{ session('gagal') }}</div>
    @endif

    {{-- Judul --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.04em] text-teks-sekunder">
                {{ $labelKembali }} &gt; <span class="text-navy-900">Cetak struk</span>
            </p>
            <h1 class="text-[32px] font-bold leading-10 tracking-[-0.03em]">Cetak Struk Transaksi</h1>
        </div>
        <div class="text-right">
            <p class="text-xs font-semibold text-teks-sekunder">No. Transaksi</p>
            <p class="text-lg font-bold tracking-[0.01em]">{{ $s['nomor_transaksi'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[400px_1fr]">
        {{-- KIRI: aksi + ringkasan --}}
        <div class="flex flex-col gap-4">
            <section class="flex flex-col gap-3 rounded-2xl bg-white p-4 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-[10px] bg-navy-900 text-white">
                        <svg class="size-5" {!! $ikon !!}><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>
                    </span>
                    <div>
                        <p class="text-lg font-semibold leading-6">Printer Thermal</p>
                        <p class="text-[13px] text-teks-sekunder">Lebar kertas: 58 mm (32 karakter)</p>
                    </div>
                </div>

                <button type="button" onclick="window.print()"
                        class="mt-2 flex h-12 items-center justify-center gap-2 rounded-lg bg-navy-900 text-sm font-bold uppercase tracking-[0.02em] text-latar">
                    <svg class="size-5" {!! $ikon !!}><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>
                    Cetak struk sekarang
                </button>

                @if ($punyaEmail)
                    <form method="POST" action="{{ route('penjual.struk.email', $bagian) }}">
                        @csrf
                        <button type="submit" class="flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-isian text-[13px] font-semibold hover:bg-garis">
                            <svg class="size-4" {!! $ikon !!}><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            Kirim ulang ke email
                        </button>
                    </form>
                @endif

                <a href="{{ $urlKembali }}" class="mt-1 flex items-center justify-center gap-1.5 py-2 text-[13px] font-semibold text-teks-sekunder hover:text-navy-900">
                    <svg class="size-4" {!! $ikon !!}><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
                    Kembali ke {{ $labelKembali }}
                </a>

                <p class="rounded-lg bg-latar-2 px-3 py-2 text-xs leading-5 text-teks-sekunder">
                    Di dialog cetak, pilih printer thermal dan ukuran kertas 58 mm. Mencetak ulang tidak membuat transaksi baru.
                </p>
            </section>

            <section class="flex flex-col gap-3 rounded-2xl bg-white p-4 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                <div class="flex items-center justify-between">
                    <p class="text-[13px] font-semibold uppercase tracking-[0.04em] text-teks-sekunder">Ringkasan transaksi</p>
                    @if ($b['status'] === 'batal')
                        <span class="rounded bg-[#FFDAD6] px-2 py-0.5 text-[11px] font-bold uppercase text-merah">Batal</span>
                    @elseif ($s['lunas'])
                        <span class="rounded bg-oranye-muda px-2 py-0.5 text-[11px] font-bold uppercase text-navy-900">Lunas</span>
                    @else
                        <span class="rounded bg-isian px-2 py-0.5 text-[11px] font-bold uppercase text-teks-sekunder">Belum lunas</span>
                    @endif
                </div>
                <div class="grid grid-cols-2 gap-y-3">
                    <div>
                        <p class="text-xs text-teks-sekunder">Pelanggan</p>
                        <p class="text-base font-semibold">{{ $s['pemesan'] ?: 'Tanpa nama' }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-teks-sekunder">Nomor antrean</p>
                        <p class="text-2xl font-extrabold leading-7">{{ $s['antrean'] ? '#' . $s['antrean'] : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-teks-sekunder">Lapak</p>
                        <p class="text-sm font-semibold">{{ $b['lapak'] }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-teks-sekunder">Kode ambil</p>
                        <p class="font-mono text-base font-bold tracking-[0.15em] text-oranye">{{ $b['kode_ambil'] }}</p>
                    </div>
                </div>
            </section>
        </div>

        {{-- KANAN: pratinjau kertas 58 mm --}}
        <section class="flex justify-center rounded-2xl bg-garis px-4 py-8">
            <div id="kertas" class="w-[58mm] bg-white px-3 py-4 font-mono text-[10.5px] leading-[1.45] text-black shadow-[0_4px_12px_rgba(0,0,0,0.08)]">
                <div class="text-center">
                    <p class="text-[13px] font-bold tracking-[0.12em]">MISE TABLE</p>
                    <p>{{ $s['kantin'] }}</p>
                    <p>{{ $b['lapak'] }}</p>
                </div>

                <hr class="my-2 border-t border-dashed border-black">

                <div class="flex"><span>No</span><span class="{{ $titik }}"></span><b>{{ $s['nomor_transaksi'] }}</b></div>
                <div class="flex"><span>Antrean</span><span class="{{ $titik }}"></span><b class="text-[12px]">{{ $s['antrean'] ? '#' . $s['antrean'] : '-' }}</b></div>
                <div class="flex"><span>Waktu</span><span class="{{ $titik }}"></span><span>{{ $waktu?->format('d/m/Y H:i') }}</span></div>
                <div class="flex"><span>Pemesan</span><span class="{{ $titik }}"></span><b>{{ \Illuminate\Support\Str::limit($s['pemesan'] ?: 'Tanpa nama', 16, '') }}</b></div>

                <hr class="my-2 border-t border-dashed border-black">

                @foreach ($b['item'] as $i)
                    <div class="mb-1">
                        <p class="font-bold">{{ $i['nama'] }}</p>
                        <div class="flex"><span>{{ $i['jumlah'] }} x {{ $rp($i['harga']) }}</span><span class="{{ $titik }}"></span><span>{{ $rp($i['subtotal']) }}</span></div>
                        @if ($i['pemilik'])
                            <p class="text-[9.5px]">  untuk {{ $i['pemilik'] }}</p>
                        @endif
                        @if ($i['catatan'])
                            <p class="text-[9.5px] italic">  "{{ $i['catatan'] }}"</p>
                        @endif
                    </div>
                @endforeach

                <hr class="my-2 border-t border-dashed border-black">

                <div class="flex text-[12px] font-bold"><span>TOTAL</span><span class="{{ $titik }}"></span><span>Rp {{ $rp($s['total']) }}</span></div>

                <hr class="my-2 border-t border-dashed border-black">

                <div class="flex"><span>Metode</span><span class="{{ $titik }}"></span><b>{{ $s['metode'] }}</b></div>
                @if (! is_null($s['uang_diterima']))
                    <div class="flex"><span>Dibayar</span><span class="{{ $titik }}"></span><span>{{ $rp($s['uang_diterima']) }}</span></div>
                    <div class="flex"><span>Kembalian</span><span class="{{ $titik }}"></span><b>{{ $rp($s['kembalian']) }}</b></div>
                @endif
                @unless ($s['lunas'])
                    <p class="mt-1 text-center font-bold">** BELUM LUNAS **</p>
                @endunless

                <hr class="my-2 border-t border-dashed border-black">

                <div class="text-center">
                    <p>KODE AMBIL PESANAN:</p>
                    <p class="mx-auto my-1 inline-block border border-black px-2 text-[15px] font-bold tracking-[0.2em]">{{ $b['kode_ambil'] }}</p>
                    <div class="mx-auto my-1 w-[30mm]">{!! $qr !!}</div>
                    <p class="text-[9.5px]">Tunjukkan saat pesanan siap diambil</p>
                </div>

                <hr class="my-2 border-t border-dashed border-black">
                <p class="text-center font-bold">Terima kasih</p>
            </div>
        </section>
    </div>

    @if ($cetakOtomatis)
        {{-- Datang dari kasir ("Simpan & cetak struk"): langsung buka dialog cetak sekali. --}}
        <script>
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 300);
                history.replaceState(null, '', location.href.replace(/([?&])cetak=1&?/, '$1').replace(/[?&]$/, ''));
            });
        </script>
    @endif
@endsection
