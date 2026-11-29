{{-- [DANI · Tugas 3 · M-07] Pembayaran QRIS (frame M-07). Dipakai solo dan grup;
     elemen khusus grup (status anggota, talangan, Batalkan bagianku) hanya muncul pada grup. --}}
@extends('layouts.pelanggan')

@section('judul', 'Pembayaran')

@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $grup = $pesanan->keranjangGrup;
    $sisaDetik = $batas ? (int) max(0, floor(now()->diffInSeconds($batas, false))) : 0; // detik bulat (Carbon 3 mengembalikan desimal)
    $judul = $grup ? 'Bayar bagianmu' : 'Pembayaran';
    $talangan = $tagihan && $saya && $tagihan->anggota_grup_id && (int) $tagihan->anggota_grup_id !== (int) $saya->id;
    $inisial = fn ($nama) => mb_strtoupper(collect(preg_split('/\s+/', trim((string) $nama)))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode(''));
    $lunasJumlah = $semua->where('status', 'lunas')->count();
    $aktifJumlah = $semua->where('status', '!=', 'batal')->count();
@endphp

@section('header')
    <x-header-pelanggan lebar="max-w-4xl" :judul="$judul" :kembali="$grup ? route('beranda') : route('pesanan.show', $token)"
        :keterangan="$pesanan->nomor_transaksi . ' · bayar dengan QRIS sebelum waktu habis'">
        <x-slot:kanan>
            <span class="flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#5a1d06] px-3 py-1.5 text-xs font-bold text-[#ffb59a]">
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/></svg> Sisa <span id="hitung-mundur" data-sisa="{{ $sisaDetik }}">{{ sprintf('%02d:%02d', intdiv($sisaDetik, 60), $sisaDetik % 60) }}</span>
            </span>
        </x-slot:kanan>
    </x-header-pelanggan>
@endsection

@section('konten')
<div class="mx-auto mt-6 max-w-4xl pb-10">
    @if (session('info'))
        <div role="status" class="mb-3 rounded-xl bg-biru-muda px-3 py-2 text-xs font-semibold text-navy-800">{{ session('info') }}</div>
    @endif
    @foreach ($errors->all() as $galat)
        <div role="alert" class="mb-3 rounded-xl bg-oranye-muda px-3 py-2 text-xs font-semibold text-merah">{{ $galat }}</div>
    @endforeach

    <div class="grid gap-4 md:grid-cols-2 md:items-start">
        {{-- ===== Kiri: rincian tagihan + status anggota ===== --}}
        <div class="flex flex-col gap-4">
            <section class="rounded-2xl bg-white p-5 ring-1 ring-garis">
                @if ($tagihan)
                    @php $pemilik = $tagihan->anggota?->nama ?? $pesanan->nama_pemesan; @endphp
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 place-items-center rounded-full bg-biru-muda text-sm font-bold text-navy-800">{{ $inisial($pemilik) }}</span>
                            <div>
                                <p class="font-bold">{{ $grup ? 'Bagian ' . $pemilik : $pesanan->nomor_transaksi }}</p>
                                <p class="text-xs text-teks-sekunder">{{ $item->where('batal', false)->count() }} menu pesanan</p>
                            </div>
                        </div>
                        @if ($talangan)
                            <span class="rounded-full bg-oranye-muda px-2.5 py-1 text-[11px] font-bold">Kamu menalangi</span>
                        @endif
                    </div>

                    <ul class="mt-4 flex flex-col gap-3">
                        @foreach ($item->where('batal', false) as $i)
                            <li class="flex justify-between gap-3">
                                <div>
                                    <p class="font-semibold">{{ $i->jumlah }}× {{ $i->nama }}</p>
                                    <p class="text-xs text-teks-sekunder">{{ $i->lapak }}@if ($i->catatan) · {{ $i->catatan }}@endif</p>
                                </div>
                                <p class="shrink-0 font-semibold">{{ $rp($i->subtotal) }}</p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 flex items-end justify-between gap-3 rounded-xl bg-latar-2 p-4">
                        <p class="text-xs font-bold uppercase tracking-[0.06em] text-teks-sekunder">{{ $grup ? 'Total bagianmu' : 'Total bayar' }}</p>
                        <p class="whitespace-nowrap text-2xl font-extrabold text-oranye sm:text-3xl">{{ $rp($tagihan->jumlah) }}</p>
                    </div>
                @elseif ($grup && ! $saya)
                    <p class="text-sm text-teks-sekunder">Perangkat ini tidak terdaftar sebagai anggota grup {{ $grup->kode }}. Buka halaman ini dari perangkat yang dipakai saat bergabung.</p>
                @else
                    <p class="text-sm text-teks-sekunder">Bagianmu sedang ditalangi pembuat grup atau sudah tidak aktif. Tidak ada yang perlu kamu bayar.</p>
                @endif
            </section>

            @if ($grup)
                <section class="rounded-2xl bg-white p-5 ring-1 ring-garis">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-bold">Status anggota</h2>
                        <span class="text-xs text-teks-sekunder">{{ $lunasJumlah }} dari {{ $aktifJumlah }} lunas</span>
                    </div>
                    <ul class="flex flex-col gap-2">
                        @foreach ($semua as $t)
                            @php
                                $dia = (int) $t->anggota_grup_id === (int) $saya?->id;
                                [$label, $warna] = match ($t->status) {
                                    'lunas' => ['Lunas', 'bg-[#dcfce7] text-[#166534]'],
                                    'batal' => ['Dibatalkan', 'bg-isian text-teks-sekunder'],
                                    'kedaluwarsa' => ['Kedaluwarsa', 'bg-[#FFDAD6] text-merah'],
                                    default => [$t->dibayar_oleh_anggota_id ? 'Ditalangi' : 'Menunggu', 'bg-[#fef3c7] text-[#92400e]'],
                                };
                            @endphp
                            <li class="flex items-center justify-between gap-2 rounded-xl bg-latar-2 p-3 {{ $t->status === 'batal' ? 'opacity-60' : '' }}">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-8 place-items-center rounded-full bg-biru-muda text-[11px] font-bold text-navy-800">{{ $inisial($t->anggota?->nama) }}</span>
                                    <div>
                                        <p class="text-sm font-semibold">
                                            {{ $t->anggota?->nama }}
                                            @if ($t->anggota?->adalah_pembuat)<span class="font-normal text-teks-sekunder">(Pembuat)</span>@endif
                                            @if ($dia)<span class="text-oranye">(Kamu)</span>@endif
                                        </p>
                                        <p class="text-xs text-teks-sekunder">
                                            {{ $rp($t->jumlah) }}
                                            @if ($t->pembayar) · ditalangi {{ $t->pembayar->nama }} @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $warna }}">{{ $label }}</span>
                                    {{-- Talangan: hanya pembuat, hanya tagihan anggota lain yang masih menunggu --}}
                                    @if ($bisaTalangi && ! $dia && $t->status === 'menunggu' && ! $t->dibayar_oleh_anggota_id)
                                        <form method="POST" action="{{ route('pembayaran.talangi', [$token, $t->id]) }}">
                                            @csrf
                                            <button class="rounded-full bg-navy-900 px-3 py-1 text-[11px] font-bold text-white">Talangi</button>
                                        </form>
                                    @elseif ($bisaTalangi && ! $dia && $t->status === 'menunggu' && (int) $t->dibayar_oleh_anggota_id === (int) $saya?->id)
                                        <a href="{{ route('pembayaran.show', [$token, 'tagihan' => $t->id]) }}" class="rounded-full bg-oranye px-3 py-1 text-[11px] font-bold text-white">Bayar</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @if ($talangan)
                        <a href="{{ route('pembayaran.show', $token) }}" class="mt-3 block text-center text-xs font-semibold text-teks-sekunder underline">Kembali ke tagihanku sendiri</a>
                    @endif
                </section>
            @endif
        </div>

        {{-- ===== Kanan: QRIS ===== --}}
        <div>
            <section class="rounded-2xl bg-white p-5 text-center ring-1 ring-garis">
                <div class="flex items-center">
                    <span class="rounded-full bg-navy-900 px-3 py-1 text-[11px] font-bold text-white">QRIS</span>
                </div>

                @if ($tagihan?->status === 'lunas')
                    <p class="my-10 flex items-center justify-center gap-2 text-lg font-bold text-[#166534]"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg> Tagihan ini sudah lunas</p>
                    <p class="text-sm text-teks-sekunder">{{ $grup ? 'Pesanan diteruskan ke lapak setelah semua bagian lunas atau batas waktu habis.' : '' }}</p>
                @elseif ($qr)
                    <div class="mx-auto my-5 w-60">{!! $qr !!}</div>
                    <p class="text-xs font-semibold uppercase tracking-[0.06em] text-teks-sekunder">Nominal tepat</p>
                    <p class="whitespace-nowrap text-3xl font-extrabold sm:text-4xl">{{ $rp($tagihan->jumlah) }}</p>
                    <p class="mx-auto mt-2 max-w-xs text-sm text-teks-sekunder">Pindai dengan aplikasi mobile banking atau e-wallet (GoPay, OVO, Dana, BCA Mobile, ShopeePay).</p>
                    @if ($simulator)
                        <a href="{{ $simulator }}" target="_blank" rel="noopener" class="mt-2 inline-block text-xs text-oranye underline">Gambar QR untuk simulator Midtrans (sandbox)</a>
                    @endif
                @elseif ($galatQris)
                    <p class="my-10 text-sm font-semibold text-merah">{{ $galatQris }}</p>
                @else
                    <p class="my-10 text-sm text-teks-sekunder">Tidak ada QR yang perlu kamu bayar.</p>
                @endif

                <form method="POST" action="{{ route('pembayaran.cek', $token) }}" class="mt-4">
                    @csrf
                    @if ($talangan)
                        <input type="hidden" name="tagihan" value="{{ $tagihan->id }}">
                    @endif
                    <button class="h-12 w-full rounded-full bg-latar-2 text-sm font-bold ring-1 ring-garis hover:bg-isian"><span class="inline-flex items-center gap-2"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/></svg> Cek status pembayaran</span></button>
                </form>
            </section>

            {{-- Batalkan bagianku: hanya anggota grup, sebelum lunas, dan belum ditalangi --}}
            @if ($grup && $saya && ! $talangan && $tagihan?->status === 'menunggu' && ! $tagihan->dibayar_oleh_anggota_id)
                <form method="POST" action="{{ route('pembayaran.batal', $token) }}" class="mt-4 text-center"
                      onsubmit="return confirm('Batalkan bagianmu? Menu milikmu dihapus dari pesanan grup dan tidak ditagih.')">
                    @csrf
                    <button class="text-sm font-semibold text-teks-sekunder hover:text-merah"><span class="inline-flex items-center gap-1.5"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg> Batalkan bagianku</span></button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        // Hitung mundur batas bayar
        const el = document.getElementById('hitung-mundur');
        let sisa = Number(el.dataset.sisa);
        setInterval(() => {
            sisa = Math.max(0, sisa - 1);
            el.textContent = `${String(Math.floor(sisa / 60)).padStart(2, '0')}:${String(sisa % 60).padStart(2, '0')}`;
        }, 1000);

        // Polling ±5 detik: kalau webhook sudah mencatat lunas (atau batas habis), pindah halaman.
        let terakhir = null;
        setInterval(async () => {
            try {
                const r = await fetch(@js(route('pembayaran.status', $token)), { cache: 'no-store' });
                if (!r.ok) return;
                const d = await r.json();
                if (d.selesai) { location.href = @js(route('pembayaran.hasil', $token)); return; }
                const sidik = JSON.stringify(d.tagihan);
                if (terakhir !== null && sidik !== terakhir) location.reload(); // ada anggota yang baru lunas
                terakhir = sidik;
            } catch (_) {}
        }, 5000);
    })();
</script>
@endpush
