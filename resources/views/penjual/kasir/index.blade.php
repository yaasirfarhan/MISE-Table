@extends('layouts.penjual')

@section('judul', 'Kasir')

@section('konten')
@php
    $rupiah = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $dataMenu = $menu->mapWithKeys(fn ($m) => [$m->id => ['nama' => $m->nama, 'harga' => $m->harga, 'stok' => $m->stok]]);
    $chipAktif = 'bg-navy-900 text-latar shadow-[0_1px_1px_rgba(0,0,0,0.05)]';
    $chipBiasa = 'bg-latar-2 text-teks-sekunder';
@endphp

    @if (session('struk'))
        @php $s = session('struk'); @endphp
        <div class="mb-4 flex flex-wrap items-center gap-x-6 gap-y-1 rounded-xl bg-[#ecfdf5] px-4 py-3 text-sm text-[#065f46]">
            <span class="font-bold">Pesanan tersimpan · Antrean #{{ $s['nomor_antrean'] }}</span>
            <span>{{ $s['nomor_transaksi'] }}</span>
            <span>Kode ambil <b class="font-mono tracking-widest">{{ $s['kode_ambil'] }}</b></span>
            <span>Total {{ $rupiah($s['total']) }}</span>
            @if (! is_null($s['kembalian']))
                <span class="font-bold">Kembalian {{ $rupiah($s['kembalian']) }}</span>
            @endif
        </div>
    @endif

    @if ($errors->any())
        <ul class="mb-4 list-disc rounded-xl bg-[#FFDAD6] py-3 pl-8 pr-4 text-sm font-semibold text-merah">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('penjual.kasir.store') }}" class="grid grid-cols-12 items-start gap-4">
        @csrf

        {{-- KIRI: pemilih menu --}}
        <div class="col-span-12 flex flex-col gap-3 lg:col-span-7">
            <div class="flex flex-col gap-2 rounded-xl bg-latar p-3 shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                <div class="relative">
                    <img src="{{ asset('img/ikon/cari.svg') }}" alt="" class="pointer-events-none absolute left-4 top-1/2 size-[15px] -translate-y-1/2">
                    <input type="search" id="cari-menu" placeholder="Cari menu..." autocomplete="off"
                           class="w-full rounded-full bg-latar-2 py-2.5 pl-10 pr-4 text-base placeholder:text-teks-sekunder focus:outline-none focus:ring-2 focus:ring-navy-900/20">
                </div>
                <div class="flex gap-1 overflow-x-auto pb-0.5">
                    <button type="button" data-chip="" class="flex shrink-0 items-center gap-1.5 rounded-full px-4 py-1.5 text-xs font-semibold tracking-[0.02em] {{ $chipAktif }}">
                        Semua <span data-titik class="size-1.5 rounded-full bg-oranye"></span>
                    </button>
                    @foreach ($daftarKategori as $kat)
                        <button type="button" data-chip="{{ $kat }}" class="flex shrink-0 items-center gap-1.5 rounded-full px-4 py-1.5 text-xs font-semibold tracking-[0.02em] {{ $chipBiasa }}">
                            {{ $kat }} <span data-titik hidden class="size-1.5 rounded-full bg-oranye"></span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @forelse ($menu as $item)
                    @php $bisa = $item->tersedia && $item->stok > 0; @endphp
                    <div data-menu-id="{{ $item->id }}" data-nama="{{ mb_strtolower($item->nama) }}" data-kategori="{{ $item->kategori }}"
                         class="flex flex-col gap-2 rounded-xl bg-latar p-2 shadow-[0_1px_1px_rgba(0,0,0,0.05)] transition {{ $bisa ? '' : 'opacity-65' }}">

                        {{-- Foto + label stok --}}
                        <div class="relative h-32 overflow-hidden rounded-lg bg-isian">
                            @if ($item->foto)
                                <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->nama }}" class="size-full object-cover">
                            @else
                                <span class="flex size-full items-center justify-center text-3xl font-bold text-teks-redup">{{ mb_substr($item->nama, 0, 1) }}</span>
                            @endif

                            @if ($bisa)
                                <span class="absolute left-2 top-2 rounded-full px-2 py-0.5 text-[11px] font-bold leading-[14px] tracking-[0.04em] {{ $item->stokMenipis() ? 'bg-[#451000] text-oranye' : 'bg-garis text-teks-sekunder' }}">
                                    Sisa {{ $item->stok }} porsi
                                </span>
                                <span data-centang class="absolute bottom-2 right-2 hidden size-7 items-center justify-center rounded-full bg-oranye shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]">
                                    <img src="{{ asset('img/ikon/kasir-centang.svg') }}" alt="" class="h-2 w-[11px]">
                                </span>
                            @else
                                <div class="absolute inset-0 flex items-center justify-center bg-navy-900/45 backdrop-blur-[1px]">
                                    <span class="rounded-full bg-merah px-3 py-1 text-[11px] font-bold uppercase leading-[14px] tracking-[0.05em] text-white">
                                        {{ $item->stok === 0 ? 'Habis' : 'Tidak tersedia' }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        {{-- Nama & deskripsi --}}
                        <div class="flex flex-col gap-0.5">
                            <p class="text-base font-semibold leading-[22px] {{ $bisa ? '' : 'text-teks-sekunder line-through' }}">{{ $item->nama }}</p>
                            @if ($item->deskripsi)
                                <p class="truncate text-[11px] font-bold leading-[14px] tracking-[0.04em] text-teks-sekunder">{{ $item->deskripsi }}</p>
                            @endif
                        </div>

                        {{-- Harga & tombol --}}
                        <div class="mt-auto flex items-center justify-between">
                            <span class="text-lg font-semibold leading-6 {{ $bisa ? '' : 'text-teks-sekunder line-through' }}">{{ $rupiah($item->harga) }}</span>
                            @if ($bisa)
                                <button type="button" data-tambah aria-label="Tambah {{ $item->nama }}"
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-navy-900 text-lg font-semibold text-latar">+</button>
                            @else
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-garis">
                                    <img src="{{ asset('img/ikon/kasir-gembok.svg') }}" alt="" class="h-[15.75px] w-3">
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="col-span-full rounded-xl bg-latar p-8 text-center text-sm text-teks-sekunder">
                        Belum ada menu. Tambahkan dulu di halaman Menu &amp; stok.
                    </p>
                @endforelse
            </div>
        </div>

        {{-- KANAN: panel pesanan --}}
        <div class="col-span-12 lg:sticky lg:top-4 lg:col-span-5">
            <div class="flex flex-col gap-3 rounded-[20px] bg-latar p-3 shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]">
                <h2 class="pt-2 text-lg font-semibold leading-6 tracking-[-0.025em]">Pesanan baru</h2>

                <label class="relative flex h-[34px] items-center rounded-lg bg-latar-2">
                    <img src="{{ asset('img/ikon/kasir-orang.svg') }}" alt="" class="pointer-events-none absolute left-3 h-3 w-5">
                    <input name="nama_pemesan" value="{{ old('nama_pemesan') }}" maxlength="100" placeholder="Nama pemesan (opsional)"
                           class="w-full bg-transparent pl-9 pr-3 text-base font-semibold placeholder:font-normal placeholder:text-teks-redup focus:outline-none">
                </label>

                {{-- Email opsional: diisi kalau pembeli ingin struk digital (PRD 8.11). --}}
                <label class="relative flex h-[34px] items-center rounded-lg bg-latar-2">
                    <svg class="pointer-events-none absolute left-3 size-4 text-teks-redup" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <input type="email" name="email_pemesan" value="{{ old('email_pemesan') }}" maxlength="255" placeholder="Email untuk struk (opsional)"
                           class="w-full bg-transparent pl-9 pr-3 text-base font-semibold placeholder:font-normal placeholder:text-teks-redup focus:outline-none">
                </label>

                <div id="isi-keranjang" class="flex max-h-64 flex-col gap-1 overflow-y-auto">
                    <p id="keranjang-kosong" class="rounded-lg bg-latar-2 p-4 text-center text-[13px] text-teks-sekunder">
                        Belum ada menu dipilih. Tekan <b>+</b> pada kartu menu.
                    </p>
                </div>

                <template id="tpl-baris">
                    <div class="flex items-center justify-between rounded-lg bg-latar-2 p-2">
                        <div class="min-w-0 pr-2">
                            <p data-nama class="truncate text-base font-semibold leading-[22px]"></p>
                            <p data-harga class="text-[11px] font-bold leading-[14px] tracking-[0.04em] text-teks-sekunder"></p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <div class="flex items-center overflow-hidden rounded-lg bg-latar shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
                                <button type="button" data-kurang class="size-7 text-base text-teks-sekunder hover:bg-isian">−</button>
                                <span data-jumlah class="w-6 text-center text-sm font-semibold"></span>
                                <button type="button" data-tambah-baris class="size-7 text-base text-teks-sekunder hover:bg-isian">+</button>
                            </div>
                            <span data-subtotal class="min-w-[72px] text-right text-sm font-semibold tracking-[0.01em]"></span>
                            <input type="hidden">
                        </div>
                    </div>
                </template>

                <div class="rounded-xl bg-latar-2 p-2">
                    <div class="flex justify-between text-[13px] leading-5 text-teks-sekunder">
                        <span>Subtotal (<span id="jumlah-item">0</span> item)</span>
                        <span id="subtotal">Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <span class="text-lg font-bold leading-6">Total Pembayaran</span>
                        <span id="total" class="whitespace-nowrap text-[32px] font-extrabold leading-[48px] tracking-[-0.025em] xl:text-[40px]">Rp 0</span>
                    </div>
                </div>

                {{-- Bagian pembayaran: baru muncul setelah ada menu di keranjang --}}
                <div id="bagian-bayar" hidden class="flex flex-col gap-3">
                    <div class="mt-2">
                        <p class="mb-1 text-[11px] font-bold uppercase leading-[14px] tracking-[0.05em] text-teks-sekunder">Metode pembayaran</p>
                        <div class="grid grid-cols-2 gap-1 rounded-xl bg-isian p-1">
                            @foreach (['tunai' => 'Tunai', 'qris' => 'QRIS'] as $nilai => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="metode" value="{{ $nilai }}" class="peer sr-only" @checked(old('metode', 'tunai') === $nilai)>
                                    <span class="flex items-center justify-center gap-1.5 rounded-lg py-2 text-xs font-semibold tracking-[0.02em] text-teks-sekunder peer-checked:bg-navy-800 peer-checked:text-latar peer-checked:shadow-[0_1px_1px_rgba(0,0,0,0.05)] peer-checked:[&>img]:invert">
                                        <img src="{{ asset('img/ikon/kasir-' . $nilai . '.svg') }}" alt="" class="h-3 w-auto brightness-0">
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div id="bagian-tunai" class="flex flex-col gap-1">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold tracking-[0.02em]">Uang diterima / dibayar</span>
                            <span class="text-[11px] font-bold tracking-[0.04em] text-teks-sekunder">Nominal tunai</span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lg font-bold">Rp</span>
                            <input type="number" id="uang" name="uang_diterima" value="{{ old('uang_diterima') }}" min="0" step="500" inputmode="numeric"
                                   class="w-full rounded-xl bg-garis py-2 pl-12 pr-10 text-lg font-bold [appearance:textfield] focus:outline-none focus:ring-2 focus:ring-navy-900/20 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                            <img src="{{ asset('img/ikon/kasir-pensil.svg') }}" alt="" class="pointer-events-none absolute right-3 top-1/2 size-[15px] -translate-y-1/2">
                        </div>
                        <div id="pil-uang" class="flex gap-1.5"></div>
                        <div id="kotak-kembalian" hidden class="mt-1 flex h-11 items-center justify-between rounded-xl bg-[#ecfdf5] p-2">
                            <span class="flex items-center gap-1">
                                <img id="ikon-kembalian" src="{{ asset('img/ikon/kasir-kembalian.svg') }}" alt="" class="size-[16.667px]">
                                <span id="label-kembalian" class="text-xs font-semibold tracking-[0.02em] text-[#065f46]">Kembalian</span>
                            </span>
                            <span id="nilai-kembalian" class="text-[22px] font-bold leading-7 tracking-[-0.015em] text-[#047857]">Rp 0</span>
                        </div>
                    </div>

                    <p id="bagian-qris" hidden class="rounded-xl bg-latar-2 p-3 text-[13px] text-teks-sekunder">
                        Kode QR dibuat setelah pesanan disimpan. Minta pembeli memindainya di layar berikutnya.
                    </p>
                </div>

                <button type="submit" id="tombol-simpan" disabled
                        class="mt-2 flex h-[50px] w-full items-center justify-center gap-2 rounded-xl bg-oranye text-base font-bold text-latar shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)] disabled:cursor-not-allowed disabled:opacity-50">
                    <img src="{{ asset('img/ikon/kasir-cetak.svg') }}" alt="" class="h-[15px] w-[16.667px]">
                    <span id="teks-tombol">Simpan &amp; cetak struk</span>
                </button>
            </div>
        </div>
    </form>

    <script>
        (() => {
            const menu = @json($dataMenu);
            const keranjang = new Map(Object.entries(@json(old('items', []))).map(([id, j]) => [Number(id), Number(j)]));
            const el = (id) => document.getElementById(id);
            const rupiah = (n) => 'Rp ' + n.toLocaleString('id-ID');
            const kartu = document.querySelectorAll('[data-menu-id]');
            const uang = el('uang');
            let total = 0;
            let kategori = '';

            function ubah(id, selisih) {
                const baru = (keranjang.get(id) ?? 0) + selisih;
                if (baru <= 0) keranjang.delete(id);
                else keranjang.set(id, Math.min(baru, menu[id].stok)); // tidak boleh melebihi stok
                gambar();
            }

            function gambar() {
                const wadah = el('isi-keranjang');
                wadah.querySelectorAll('[data-baris]').forEach((n) => n.remove());
                total = 0;
                let jumlahItem = 0;

                for (const [id, jumlah] of keranjang) {
                    const m = menu[id];
                    if (!m) continue;
                    const baris = el('tpl-baris').content.firstElementChild.cloneNode(true);
                    baris.dataset.baris = id;
                    baris.querySelector('[data-nama]').textContent = m.nama;
                    baris.querySelector('[data-harga]').textContent = '@ ' + rupiah(m.harga);
                    baris.querySelector('[data-jumlah]').textContent = jumlah;
                    baris.querySelector('[data-subtotal]').textContent = rupiah(m.harga * jumlah);
                    const input = baris.querySelector('input');
                    input.name = `items[${id}]`;
                    input.value = jumlah;
                    baris.querySelector('[data-kurang]').onclick = () => ubah(id, -1);
                    baris.querySelector('[data-tambah-baris]').onclick = () => ubah(id, 1);
                    wadah.appendChild(baris);
                    total += m.harga * jumlah;
                    jumlahItem += jumlah;
                }

                el('keranjang-kosong').hidden = keranjang.size > 0;
                el('jumlah-item').textContent = jumlahItem;
                el('subtotal').textContent = rupiah(total);
                el('total').textContent = rupiah(total);

                kartu.forEach((k) => {
                    const ada = keranjang.has(Number(k.dataset.menuId));
                    k.classList.toggle('ring-2', ada);
                    k.classList.toggle('ring-navy-900/20', ada);
                    const centang = k.querySelector('[data-centang]');
                    centang?.classList.toggle('hidden', !ada);
                    centang?.classList.toggle('flex', ada);
                });

                perbaruiPembayaran();
            }

            function perbaruiPembayaran() {
                const tunai = document.querySelector('input[name=metode]:checked').value === 'tunai';
                el('bagian-bayar').hidden = total === 0; // belum ada menu → belum perlu bayar
                el('bagian-tunai').hidden = !tunai;
                el('bagian-qris').hidden = tunai;
                uang.disabled = !tunai; // input disabled tidak ikut terkirim
                el('teks-tombol').textContent = tunai ? 'Simpan & cetak struk' : 'Simpan & tampilkan QRIS';

                const diterima = Number(uang.value || 0);

                // Tombol cepat: "Uang pas" dan pembulatan ke atas kelipatan Rp 50.000
                const pil = el('pil-uang');
                pil.innerHTML = '';
                const pilihan = total > 0 ? [['Uang pas', total]] : [];
                const bulat = Math.ceil(total / 50000) * 50000;
                if (total > 0 && bulat > total) pilihan.push([rupiah(bulat), bulat]);
                for (const [label, nilai] of pilihan) {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = label;
                    b.className = 'flex-1 rounded-lg py-1.5 text-[11px] font-bold leading-[14px] tracking-[0.04em] ' +
                        (diterima === nilai ? 'bg-navy-900 text-latar shadow-[0_1px_1px_rgba(0,0,0,0.05)]' : 'bg-latar-2');
                    b.onclick = () => { uang.value = nilai; perbaruiPembayaran(); };
                    pil.appendChild(b);
                }

                const sisa = diterima - total;
                const sudahIsi = uang.value !== '';
                const kurang = sudahIsi && sisa < 0;
                const kotak = el('kotak-kembalian');
                kotak.hidden = !sudahIsi;               // kotak muncul setelah uang diketik
                el('ikon-kembalian').hidden = kurang;   // ikon hijau hanya untuk kembalian
                kotak.classList.toggle('bg-[#ecfdf5]', !kurang);
                kotak.classList.toggle('bg-[#FFDAD6]', kurang);
                el('label-kembalian').textContent = kurang ? 'Uang kurang' : 'Kembalian';
                el('label-kembalian').classList.toggle('text-merah', kurang);
                el('nilai-kembalian').textContent = rupiah(Math.abs(total > 0 ? sisa : 0));
                el('nilai-kembalian').classList.toggle('text-merah', kurang);

                el('tombol-simpan').disabled = total === 0 || (tunai && diterima < total);
            }

            function saring() {
                const kata = el('cari-menu').value.trim().toLowerCase();
                kartu.forEach((k) => {
                    k.hidden = !(k.dataset.nama.includes(kata) && (!kategori || k.dataset.kategori === kategori));
                });
            }

            document.querySelectorAll('[data-tambah]').forEach((b) => {
                b.onclick = () => ubah(Number(b.closest('[data-menu-id]').dataset.menuId), 1);
            });

            document.querySelectorAll('[data-chip]').forEach((chip, _, semua) => {
                chip.onclick = () => {
                    kategori = chip.dataset.chip;
                    semua.forEach((c) => {
                        const aktif = c === chip;
                        @json($chipAktif).split(' ').forEach((k) => c.classList.toggle(k, aktif));
                        @json($chipBiasa).split(' ').forEach((k) => c.classList.toggle(k, !aktif));
                        c.querySelector('[data-titik]').hidden = !aktif;
                    });
                    saring();
                };
            });

            el('cari-menu').addEventListener('input', saring);
            el('cari-menu').addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
            uang.addEventListener('input', perbaruiPembayaran);
            document.querySelectorAll('input[name=metode]').forEach((r) => r.addEventListener('change', perbaruiPembayaran));

            gambar();
        })();
    </script>
@endsection