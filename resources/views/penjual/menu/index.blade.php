@extends('layouts.penjual')

@section('judul', 'Menu & Stok')

@section('konten')
    {{-- Judul halaman, pencarian, tombol tambah --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-[32px] font-bold leading-10 tracking-[-0.02em]">Menu &amp; Stok</h1>
                <span class="rounded-full bg-biru-muda px-2 py-0.5 text-[11px] font-bold leading-[14px] tracking-[0.04em]">
                    {{ $jumlahAktif }} Menu Aktif
                </span>
            </div>
            <p class="text-[13px] leading-5 text-teks-sekunder">
                Kelola ketersediaan porsi, harga, dan waktu penyajian pesanan secara langsung.
            </p>
        </div>

        <div class="flex w-full items-center gap-3 sm:w-auto">
            <form method="GET" action="{{ route('penjual.menu.index') }}" class="relative min-w-0 flex-1 sm:flex-none">
                @if (request('kategori'))
                    <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                @endif
                <img src="{{ asset('img/ikon/cari.svg') }}" alt="" class="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2">
                <input name="cari" value="{{ request('cari') }}" placeholder="Cari menu..."
                       class="w-56 rounded-lg bg-latar-2 py-2.5 pl-9 pr-3 text-[13px] shadow-[0_1px_2px_rgba(0,0,0,0.05)] placeholder:text-teks-redup focus:outline-none focus:ring-2 focus:ring-navy-900/20">
            </form>
            <a href="{{ route('penjual.menu.create') }}"
               class="flex items-center gap-1 rounded-full bg-navy-900 px-3 py-2.5 text-sm font-semibold tracking-[0.01em] text-white shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]">
                <img src="{{ asset('img/ikon/tambah.svg') }}" alt="" class="size-2.5">
                Tambah menu
            </a>
        </div>
    </div>

    @if (session('pesan'))
        <div class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
            {{ session('pesan') }}
        </div>
    @endif

    <div class="grid grid-cols-12 items-start gap-4">
        {{-- Tabel menu: penuh kalau panel tertutup, 8 kolom kalau panel terbuka --}}
        <section class="col-span-12 overflow-hidden rounded-[20px] bg-white shadow-[0_1px_2px_rgba(0,0,0,0.05)] ring-1 ring-garis {{ $panelTerbuka ? 'xl:col-span-8' : 'xl:col-span-12' }}">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-latar-2 px-6 py-3">
                <div class="flex items-center gap-3">
                    <h2 class="text-sm font-semibold tracking-[0.01em]">Daftar Porsi Hari Ini</h2>
                    <span class="size-1.5 rounded-full bg-garis-tegas"></span>
                    <span class="text-[11px] font-bold tracking-[0.04em] text-teks-sekunder">
                        @if ($terakhirDiubah)
                            Terakhir diperbarui {{ \Illuminate\Support\Carbon::parse($terakhirDiubah)->locale('id')->diffForHumans() }}
                        @else
                            Belum ada menu
                        @endif
                    </span>
                </div>

                <div class="flex items-center gap-1">
                    @php $kategoriAktif = request('kategori'); @endphp
                    <a href="{{ route('penjual.menu.index', array_filter(['cari' => request('cari')])) }}"
                       class="rounded px-2.5 py-1 text-[11px] font-bold tracking-[0.04em] {{ $kategoriAktif ? 'text-teks-sekunder' : 'bg-isian text-navy-900 shadow-[0_1px_1px_rgba(0,0,0,0.05)]' }}">
                        Semua
                    </a>
                    @foreach ($daftarKategori as $kat)
                        <a href="{{ route('penjual.menu.index', array_filter(['kategori' => $kat, 'cari' => request('cari')])) }}"
                           class="rounded px-2.5 py-1 text-[11px] font-bold tracking-[0.04em] {{ $kategoriAktif === $kat ? 'bg-isian text-navy-900 shadow-[0_1px_1px_rgba(0,0,0,0.05)]' : 'text-teks-sekunder' }}">
                            {{ $kat }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left">
                    <thead class="bg-latar-2 text-xs font-bold uppercase tracking-[0.05em] text-teks-sekunder">
                        <tr>
                            <th class="py-2 pl-4 pr-2">Foto</th>
                            <th class="p-2">Nama menu</th>
                            <th class="p-2">Harga</th>
                            <th class="p-2">Stok</th>
                            <th class="p-2">Waktu</th>
                            <th class="p-2">Rating</th>
                            <th class="p-2 text-center">Tersedia</th>
                            <th class="py-2 pl-2 pr-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($menu as $item)
                            @php $terpilih = $dipilih && $dipilih->id === $item->id; @endphp
                            <tr class="{{ $terpilih ? 'bg-latar-2' : '' }} {{ $item->stok === 0 ? 'text-navy-900/70' : '' }}">
                                {{-- Foto --}}
                                <td class="py-4 pl-4 pr-2">
                                    <div class="relative size-12 overflow-hidden rounded-xl bg-white shadow-[0_1px_2px_rgba(0,0,0,0.05)] {{ $item->stok === 0 ? 'opacity-75' : '' }}">
                                        @if ($item->foto)
                                            <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->nama }}" class="size-full object-cover">
                                        @else
                                            <span class="flex size-full items-center justify-center text-lg font-bold text-teks-redup">
                                                {{ mb_substr($item->nama, 0, 1) }}
                                            </span>
                                        @endif
                                        @if ($terpilih)
                                            <span class="absolute left-1 top-1 size-2 rounded-full bg-oranye ring-1 ring-white"></span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Nama & deskripsi --}}
                                <td class="max-w-[160px] p-2">
                                    <p class="text-lg font-semibold leading-6">{{ $item->nama }}</p>
                                    @if ($item->deskripsi)
                                        <p class="text-[11px] font-bold leading-[14px] tracking-[0.04em] text-teks-sekunder">{{ $item->deskripsi }}</p>
                                    @endif
                                </td>

                                {{-- Harga --}}
                                <td class="whitespace-nowrap p-2 text-sm font-semibold tracking-[0.01em]">
                                    Rp {{ number_format($item->harga, 0, ',', '.') }}
                                </td>

                                {{-- Stok: habis / menipis / normal --}}
                                <td class="p-2">
                                    @if ($item->stok === 0)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-[#FFDAD6] px-2 py-0.5 text-[11px] font-bold tracking-[0.04em] text-merah">
                                            <img src="{{ asset('img/ikon/habis.svg') }}" alt="" class="size-2.5">
                                            Habis
                                        </span>
                                    @elseif ($item->stokMenipis())
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-garis px-2 py-1 text-xs font-semibold tracking-[0.02em]">
                                            <img src="{{ asset('img/ikon/stok.svg') }}" alt="" class="size-3">
                                            {{ $item->stok }} porsi
                                        </span>
                                        <span class="mt-1 flex w-fit items-center gap-1 whitespace-nowrap rounded bg-oranye-muda px-1.5 py-0.5 text-[10px] font-bold uppercase leading-[15px] text-[#390C00]">
                                            <span class="size-1.5 rounded-full bg-oranye"></span>
                                            Stok menipis
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-garis px-2 py-1 text-xs font-semibold tracking-[0.02em]">
                                            <img src="{{ asset('img/ikon/stok.svg') }}" alt="" class="size-3">
                                            {{ $item->stok }} porsi
                                        </span>
                                    @endif
                                </td>

                                {{-- Waktu masak --}}
                                <td class="whitespace-nowrap p-2 text-[13px] text-teks-sekunder">{{ $item->waktu_masak_menit }} mnt</td>

                                {{-- Rating --}}
                                <td class="whitespace-nowrap p-2 text-[11px] font-bold tracking-[0.04em]">
                                    @if ($item->jumlah_rating > 0)
                                        <span class="inline-flex items-center gap-1">
                                            <img src="{{ asset('img/ikon/bintang.svg') }}" alt="" class="h-[11px] w-3">
                                            {{ number_format($item->rating_rata, 1) }}
                                            <span class="text-teks-sekunder">({{ $item->jumlah_rating }})</span>
                                        </span>
                                    @else
                                        <span class="text-teks-redup">Belum ada</span>
                                    @endif
                                </td>

                                {{-- Saklar tersedia --}}
                                <td class="p-2 text-center">
                                    <form method="POST" action="{{ route('penjual.menu.ketersediaan', $item) }}">
                                        @csrf
                                        <button type="submit" aria-label="Ubah ketersediaan {{ $item->nama }}"
                                                class="inline-flex h-6 w-11 items-center rounded-full px-1 transition {{ $item->tersedia ? 'justify-end bg-navy-900' : 'justify-start bg-[#DBDAD7]' }}">
                                            <span class="size-4 rounded-full bg-latar shadow"></span>
                                        </button>
                                    </form>
                                </td>

                                {{-- Aksi --}}
                                <td class="py-2 pl-2 pr-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('penjual.menu.edit', $item) }}"
                                           class="rounded-lg px-2.5 py-1.5 text-[11px] font-bold leading-[14px] tracking-[0.04em] {{ $terpilih ? 'bg-navy-900 text-white' : 'bg-isian' }}">
                                            Ubah
                                        </a>
                                        @if ($item->stok > 0)
                                            <form method="POST" action="{{ route('penjual.menu.habis', $item) }}">
                                                @csrf
                                                <button type="submit" class="whitespace-nowrap rounded-lg bg-[#FFDAD6] px-2.5 py-1.5 text-[11px] font-bold leading-[14px] tracking-[0.04em] text-merah">
                                                    Tandai habis
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-sm text-teks-sekunder">
                                    @if (request('cari') || request('kategori'))
                                        Tidak ada menu yang cocok dengan pencarian.
                                    @else
                                        Belum ada menu. Tekan "Tambah menu" untuk menambahkan.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Panel kanan: hanya muncul saat Tambah atau Ubah --}}
        @if ($panelTerbuka)
            <div id="panel" class="col-span-12 xl:col-span-4">
                @include('penjual.menu._panel', [
                    'menuForm'       => $dipilih,
                    'daftarKategori' => $daftarKategori,
                ])
            </div>
        @endif
    </div>
@endsection