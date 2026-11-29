{{-- Satu kartu pesanan. Dipakai ulang di ketiga kolom kanban lewat @include. --}}
@php
    $p = $bagian->pesanan;
    $baru = $bagian->status === 'diterima' && $bagian->diterima_pada?->gt(now()->subMinutes(3));
    $warnaNomor = match (true) {
        $bagian->status === 'siap' => 'text-[#047857]',
        $baru                      => 'text-oranye',
        default                    => 'text-navy-900',
    };
    [$labelSumber, $warnaSumber] = match (true) {
        $p->sumber === 'kasir' => ['Kasir', 'bg-garis'],
        $p->jenis === 'grup'   => ['Grup', 'bg-biru-muda'],
        default                => ['Aplikasi', 'bg-isian'],
    };
    $nama = $p->nama_pemesan ?: 'Tanpa nama';
    $daftarItem = $bagian->item->where('dibatalkan', false);
    $ikon = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"';
@endphp

<article data-bagian="{{ $bagian->id }}" data-status="{{ $bagian->status }}" data-nomor="{{ $p->nomor_antrean }}" class="relative flex flex-col gap-2 overflow-hidden rounded-[20px] bg-white p-4 {{ $baru ? 'pl-6 shadow-[0_0_0_2px_rgba(233,93,41,0.3),0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]' : 'shadow-[0_1px_1px_rgba(0,0,0,0.05)]' }}">
    @if ($baru)
        <span class="absolute inset-y-0 left-0 w-2 bg-oranye"></span>
    @endif

    {{-- Nomor antrean, jam, label --}}
    <div class="flex items-start justify-between gap-2">
        <div class="flex items-baseline gap-2.5">
            <span class="text-[28px] font-extrabold leading-7 {{ $warnaNomor }}">#{{ $p->nomor_antrean }}</span>
            <span class="text-xs font-semibold tracking-[0.02em] text-teks-sekunder">{{ $bagian->diterima_pada?->format('H.i') }}</span>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
            @if ($baru)
                <span class="rounded-full bg-oranye px-2.5 py-0.5 text-[11px] font-extrabold uppercase leading-[14px] tracking-[0.05em] text-white">Baru</span>
            @endif
            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold leading-[14px] tracking-[0.04em] {{ $warnaSumber }}">{{ $labelSumber }}</span>
            <a href="{{ route('penjual.struk', $bagian->id) }}" title="Cetak struk #{{ $p->nomor_antrean }}"
               aria-label="Cetak struk pesanan #{{ $p->nomor_antrean }}"
               class="grid size-7 place-items-center rounded-full text-teks-sekunder hover:bg-isian hover:text-navy-900">
                <svg class="size-4" {!! $ikon !!}><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>
            </a>
            @if ($bagian->status === 'siap')
                <span class="size-2.5 rounded-full bg-[#10b981]"></span>
            @endif
        </div>
    </div>

    {{-- Pemesan --}}
    <div class="flex items-center gap-2">
        <svg class="size-3 text-teks-sekunder" {!! $ikon !!}><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
        <span class="text-base font-semibold leading-[22px]">{{ $nama }}</span>
    </div>

    {{-- Item --}}
    <div class="flex flex-col gap-2 rounded-xl bg-latar-2 p-3">
        @foreach ($daftarItem as $item)
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-base font-bold leading-[22px]">{{ $item->nama_menu }}</span>
                    <span class="shrink-0 text-sm font-extrabold tracking-[0.01em] {{ $baru ? 'text-oranye' : '' }}">{{ $item->jumlah }}×</span>
                </div>
                @if ($item->catatan)
                    <p class="text-[13px] italic leading-5 {{ $baru ? 'text-oranye' : 'text-teks-sekunder' }}">Catatan: "{{ $item->catatan }}"</p>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Aksi sesuai status --}}
    @if ($bagian->status === 'diterima')
        <div class="flex gap-2 pt-1">
            <form method="POST" action="{{ route('penjual.pesanan.majukan', $bagian) }}" class="flex-1">
                @csrf
                <button type="submit" class="flex h-12 w-full items-center justify-center gap-2 rounded-full bg-navy-900 text-sm font-bold tracking-[0.01em] text-latar shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                    <svg class="size-4" {!! $ikon !!}><path d="M4 10h16v6a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4z"/><path d="M2 10h20M9 5v2M12 4v3M15 5v2"/></svg>
                    Mulai masak
                </button>
            </form>
            <button type="button" aria-label="Batalkan pesanan #{{ $p->nomor_antrean }}"
                    data-batal
                    data-url="{{ route('penjual.pesanan.batal', $bagian) }}"
                    data-nomor="{{ $p->nomor_antrean }}"
                    data-pelanggan="{{ $nama }}"
                    class="grid size-12 shrink-0 place-items-center rounded-full bg-[#FFDAD6] text-merah hover:bg-[#ffc9c3]">
                <svg class="size-[17px]" {!! $ikon !!}><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/></svg>
            </button>
        </div>
    @elseif ($bagian->status === 'dimasak')
        <form method="POST" action="{{ route('penjual.pesanan.majukan', $bagian) }}" class="pt-1">
            @csrf
            <button type="submit" class="flex h-12 w-full items-center justify-center gap-2 rounded-full bg-navy-900 text-sm font-bold tracking-[0.01em] text-latar shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                <svg class="size-[17px]" {!! $ikon !!}><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
                Tandai siap
            </button>
        </form>
    @else
        {{-- Kode ambil sengaja TIDAK ditampilkan di sini (keamanan): kode hanya dimiliki pelanggan.
             Kalau terlihat di layar penjual, orang lain yang melihat layar bisa mengambil pesanan.
             Penjual mencocokkan lewat P-02 Pindai QR / ketik kode yang ditunjukkan pelanggan. --}}
        <p class="rounded-xl bg-latar-2 px-3 py-2.5 text-center text-xs font-semibold text-teks-sekunder">
            Siap diambil. Minta pelanggan menunjukkan QR atau kode ambilnya.
        </p>
        <a href="{{ route('penjual.pindai.index') }}"
           class="flex h-12 w-full items-center justify-center gap-2 rounded-full bg-oranye text-sm font-bold tracking-[0.01em] text-latar shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
            <svg class="size-[17px]" {!! $ikon !!}><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/></svg>
            Pindai QR Pelanggan
        </a>
    @endif
</article>
