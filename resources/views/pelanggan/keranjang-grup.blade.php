{{-- [DANI · Tugas 3 · M-05] SEMENTARA. Diganti dengan halaman Keranjang grup (M-05) di tahap berikutnya.
     Untuk sekarang hanya menunjukkan bahwa cookie token mengenali anggota dan daftar anggotanya. --}}
@extends('layouts.pelanggan')

@section('judul', 'Keranjang grup')

@section('header')
    <x-header-pelanggan judul="Keranjang grup" :keterangan="'Kode '.$grup->kode" :kembali="route('beranda')" />
@endsection

@section('konten')
<div class="mx-auto mt-4 max-w-lg pb-8" data-keadaan="keranjang-grup">
    @if (session('status'))
        <div role="status" class="mb-3 rounded-xl bg-green-700 px-3 py-2 text-xs font-semibold text-white">{{ session('status') }}</div>
    @endif

    <section class="rounded-2xl bg-white p-4 ring-1 ring-garis">
        <p class="text-sm font-extrabold text-navy-900">Halo, {{ $saya->nama }}</p>
        <p class="mt-1 text-xs text-teks-sekunder">Halaman keranjang grup (pilih menu bareng) sedang dibuat.</p>

        <h2 class="mt-4 text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">
            Anggota ({{ $anggota->count() }} / {{ \App\Models\KeranjangGrup::MAKS_ANGGOTA }})
        </h2>
        <ul class="mt-1 divide-y divide-garis">
            @foreach ($anggota as $a)
                <li class="flex items-center justify-between py-2 text-sm text-navy-900">
                    <span>{{ $a->nama }}</span>
                    @if ($a->adalah_pembuat)
                        <span class="rounded-full bg-biru-muda px-2 py-0.5 text-[10px] font-bold text-navy-800">Pembuat</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <a href="{{ route('grup.undangan', $grup->kode) }}" class="mt-3 block text-center text-xs font-bold text-navy-800 underline">Lihat kode dan QR undangan</a>
</div>
@endsection
