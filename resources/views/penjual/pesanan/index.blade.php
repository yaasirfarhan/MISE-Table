@extends('layouts.penjual')

@section('judul', 'Pesanan masuk')

@section('konten')
@php
    // status => [judul kolom, warna titik, warna lencana jumlah]
    $infoKolom = [
        'diterima' => ['Diterima', 'bg-teks-sekunder', 'bg-navy-800'],
        'dimasak'  => ['Dimasak', 'bg-oranye', 'bg-navy-800'],
        'siap'     => ['Siap', 'bg-[#059669]', 'bg-[#065f46]'],
    ];
    $ikon = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"';
@endphp

    @if (session('pesan'))
        <div class="mb-4 rounded-xl bg-[#ecfdf5] px-4 py-3 text-sm font-semibold text-[#065f46]">{{ session('pesan') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-[#FFDAD6] px-4 py-3 text-sm font-semibold text-merah">{{ $errors->first() }}</div>
    @endif

    <div class="flex flex-col gap-4 pb-12">
        {{-- Judul + jumlah antrean --}}
        <div class="flex items-center justify-between rounded-xl bg-white p-4 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
            <h1 class="text-[28px] font-bold leading-10 tracking-[-0.03em]">Pesanan masuk</h1>
            <div class="flex items-center gap-2 rounded-lg bg-latar-2 px-3 py-1.5">
                <span class="text-xs font-semibold tracking-[0.02em] text-teks-sekunder">Antrean aktif:</span>
                <span class="text-lg font-extrabold leading-6">{{ $jumlahAktif }}</span>
            </div>
        </div>

        {{-- Papan kanban 3 kolom --}}
        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-3">
            @foreach ($kolom as $status)
                @php
                    [$judul, $titik, $lencana] = $infoKolom[$status];
                    $isi = $pesanan->get($status, collect());
                @endphp
                <section class="flex flex-col gap-3 rounded-2xl bg-latar-2 p-3">
                    <header class="flex items-center justify-between p-1">
                        <div class="flex items-center gap-2">
                            <span class="size-2.5 rounded-full {{ $titik }}"></span>
                            <h2 class="text-lg font-bold leading-6">{{ $judul }}</h2>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold leading-[14px] tracking-[0.04em] text-latar {{ $lencana }}">{{ $isi->count() }}</span>
                    </header>

                    @forelse ($isi as $bagian)
                        @include('penjual.pesanan._kartu', ['bagian' => $bagian])
                    @empty
                        <p class="rounded-2xl border border-dashed border-garis-tegas p-6 text-center text-[13px] text-teks-sekunder">Belum ada pesanan.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>

    {{-- Dialog pembatalan (satu dialog dipakai untuk semua kartu) --}}
    <dialog id="dialog-batal"
            class="m-auto w-[448px] max-w-[calc(100%-2rem)] rounded-[20px] bg-white p-6 text-navy-900 shadow-[0_0_0_1px_rgba(4,12,30,0.1),0_25px_50px_-12px_rgba(0,0,0,0.25)] backdrop:bg-navy-900/40">
        <form method="POST" id="form-batal" class="flex flex-col gap-3">
            @csrf
            <div class="flex items-start justify-between pb-2">
                <div class="flex items-center gap-2">
                    <span class="grid size-9 place-items-center rounded-full bg-[#FFDAD6] text-merah">
                        <svg class="size-[18px]" {!! $ikon !!}><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17v.01"/></svg>
                    </span>
                    <div>
                        <h3 id="judul-batal" class="text-lg font-bold leading-6">Batalkan pesanan?</h3>
                        <p id="pelanggan-batal" class="text-[13px] leading-5 text-teks-sekunder"></p>
                    </div>
                </div>
                <button type="button" data-tutup aria-label="Tutup dialog" class="grid size-8 place-items-center rounded-full text-teks-sekunder hover:bg-isian">
                    <svg class="size-3" {!! $ikon !!}><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <label for="alasan-batal" class="text-sm font-semibold tracking-[0.01em]">Alasan pembatalan <span class="text-merah">*</span></label>
            <div class="flex flex-wrap gap-1.5">
                @foreach (['Stok habis', 'Lapak tutup', 'Pesanan ganda'] as $alasan)
                    <button type="button" data-alasan class="rounded-full bg-isian px-3 py-1 text-[11px] font-bold leading-[14px] tracking-[0.04em] hover:bg-garis">{{ $alasan }}</button>
                @endforeach
            </div>
            <textarea id="alasan-batal" name="alasan" required maxlength="200" rows="3"
                      placeholder="Tulis alasan khusus untuk pelanggan..."
                      class="w-full rounded-xl bg-latar-2 p-2 text-[13px] placeholder:text-teks-redup focus:outline-none focus:ring-2 focus:ring-navy-900/20"></textarea>
            <p class="text-xs text-teks-sekunder">Stok menu di pesanan ini akan dikembalikan otomatis.</p>

            <div class="flex gap-2 pt-1">
                <button type="button" data-tutup class="h-11 flex-1 rounded-full bg-isian text-sm font-bold tracking-[0.01em]">Kembali</button>
                <button type="submit" class="flex h-11 flex-1 items-center justify-center gap-1.5 rounded-full bg-[#b91c1c] text-sm font-bold tracking-[0.01em] text-latar shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                    <svg class="size-3.5" {!! $ikon !!}><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
                    Batalkan pesanan
                </button>
            </div>
        </form>
    </dialog>

    <script>
        (() => {
            const dialog = document.getElementById('dialog-batal');
            const form = document.getElementById('form-batal');
            const alasan = document.getElementById('alasan-batal');

            // Tombol batal di kartu → isi dialog sesuai pesanannya, lalu buka.
            document.querySelectorAll('[data-batal]').forEach((b) => {
                b.addEventListener('click', () => {
                    form.action = b.dataset.url;
                    document.getElementById('judul-batal').textContent = `Batalkan pesanan #${b.dataset.nomor}?`;
                    document.getElementById('pelanggan-batal').textContent = `Pelanggan: ${b.dataset.pelanggan}`;
                    alasan.value = '';
                    dialog.showModal();
                    alasan.focus();
                });
            });

            // Chip alasan cepat → isi textarea.
            document.querySelectorAll('[data-alasan]').forEach((c) => {
                c.addEventListener('click', () => { alasan.value = c.textContent.trim(); alasan.focus(); });
            });

            document.querySelectorAll('[data-tutup]').forEach((t) => t.addEventListener('click', () => dialog.close()));

            // Pesanan online bisa masuk kapan saja → muat ulang tiap 20 detik,
            // kecuali saat dialog pembatalan sedang terbuka.
            setInterval(() => { if (!dialog.open) location.reload(); }, 20000);
        })();
    </script>
@endsection
