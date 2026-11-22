@php
    $modeUbah = $menuForm !== null;
    $aksi = $modeUbah ? route('penjual.menu.update', $menuForm) : route('penjual.menu.store');
    $tersedia = old('tersedia', $modeUbah ? $menuForm->tersedia : true);
    $deskripsi = old('deskripsi', $menuForm?->deskripsi);
@endphp

<form method="POST" action="{{ $aksi }}" enctype="multipart/form-data"
      class="flex flex-col gap-3 rounded-[20px] bg-white p-4 shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]">
    @csrf
    @if ($modeUbah)
        @method('PUT')
    @endif

    <h2 class="truncate pb-1 text-lg font-semibold leading-6">
        {{ $modeUbah ? 'Ubah Menu: ' . $menuForm->nama : 'Tambah menu' }}
    </h2>

    @if ($errors->any())
        <ul class="list-disc rounded-xl bg-[#FFDAD6] py-2 pl-7 pr-3 text-xs font-semibold text-merah">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    {{-- Foto --}}
    <div class="flex items-center gap-3 rounded-xl bg-latar-2 p-2">
        <div class="size-20 shrink-0 overflow-hidden rounded-lg bg-white shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
            @if ($menuForm?->foto)
                <img src="{{ asset('storage/' . $menuForm->foto) }}" alt="" class="size-full object-cover">
            @else
                <span class="flex size-full items-center justify-center px-2 text-center text-[10px] font-bold leading-tight text-teks-redup">Belum ada foto</span>
            @endif
        </div>
        <div>
            <p class="text-xs font-semibold tracking-[0.02em]">Foto Tampilan Menu</p>
            <label class="mt-1.5 inline-flex cursor-pointer items-center gap-1 rounded-lg bg-garis px-3 py-1.5 text-[11px] font-bold tracking-[0.04em] shadow-[0_1px_1px_rgba(0,0,0,0.05)]">
                <img src="{{ asset('img/ikon/kamera.svg') }}" alt="" class="h-[11px] w-3">
                {{ $menuForm?->foto ? 'Ganti foto' : 'Pilih foto' }}
                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="hidden"
                       onchange="this.closest('div').querySelector('[data-nama-file]').textContent = this.files[0] ? this.files[0].name : ''">
            </label>
            <p class="mt-1 max-w-[180px] truncate text-[11px] text-teks-sekunder" data-nama-file></p>
        </div>
    </div>

    <div class="flex flex-col gap-2">
        <label class="flex flex-col gap-1">
            <span class="text-[11px] font-semibold tracking-[0.04em]">Nama menu</span>
            <input name="nama" value="{{ old('nama', $menuForm?->nama) }}" required maxlength="100"
                   class="rounded-lg bg-latar-2 px-3 py-2 text-[15px] focus:outline-none focus:ring-2 focus:ring-navy-900/20">
        </label>

        <label class="flex flex-col gap-1">
            <span class="flex justify-between text-[11px] tracking-[0.04em]">
                <span class="font-semibold">Deskripsi menu</span>
                <span class="font-bold text-teks-sekunder" data-hitung>{{ mb_strlen((string) $deskripsi) }}/160</span>
            </span>
            <textarea name="deskripsi" rows="3" maxlength="160"
                      oninput="this.closest('label').querySelector('[data-hitung]').textContent = this.value.length + '/160'"
                      class="resize-none rounded-lg bg-latar-2 px-3 py-2 text-xs leading-[23px] focus:outline-none focus:ring-2 focus:ring-navy-900/20">{{ $deskripsi }}</textarea>
        </label>

        <div class="grid grid-cols-2 gap-2">
            <label class="flex flex-col gap-1">
                <span class="text-[11px] font-semibold tracking-[0.04em]">Harga</span>
                <span class="flex items-center rounded-lg bg-latar-2 px-3 focus-within:ring-2 focus-within:ring-navy-900/20">
                    <span class="text-[15px] font-semibold">Rp</span>
                    <input name="harga" type="number" min="0" step="500" value="{{ old('harga', $menuForm?->harga) }}" required
                           class="w-full bg-transparent py-2 pl-1.5 text-[15px] font-semibold focus:outline-none">
                </span>
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-[11px] font-semibold tracking-[0.04em]">Stok hari ini</span>
                <span class="flex items-center rounded-lg bg-latar-2 px-3 focus-within:ring-2 focus-within:ring-navy-900/20">
                    <input name="stok" type="number" min="0" value="{{ old('stok', $menuForm?->stok ?? 0) }}" required
                           class="w-full bg-transparent py-2 text-[15px] font-semibold focus:outline-none">
                    <span class="text-[11px] font-bold tracking-[0.04em] text-teks-sekunder">porsi</span>
                </span>
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-[11px] font-semibold tracking-[0.04em]">Kategori</span>
                <input name="kategori" list="daftar-kategori" value="{{ old('kategori', $menuForm?->kategori) }}" maxlength="50"
                       class="rounded-lg bg-latar-2 px-3 py-2 text-[15px] font-semibold focus:outline-none focus:ring-2 focus:ring-navy-900/20">
                <datalist id="daftar-kategori">
                    @foreach ($daftarKategori as $kat)
                        <option value="{{ $kat }}"></option>
                    @endforeach
                </datalist>
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-[11px] font-semibold tracking-[0.04em]">Waktu masak</span>
                <span class="flex items-center rounded-lg bg-latar-2 px-3 focus-within:ring-2 focus-within:ring-navy-900/20">
                    <input name="waktu_masak_menit" type="number" min="1" max="120" value="{{ old('waktu_masak_menit', $menuForm?->waktu_masak_menit ?? 10) }}" required
                           class="w-full bg-transparent py-2 text-[15px] font-semibold focus:outline-none">
                    <span class="text-[11px] font-bold tracking-[0.04em] text-teks-sekunder">menit</span>
                </span>
            </label>
        </div>

        {{-- Tersedia: hidden 0 dikirim kalau kotak tidak dicentang --}}
        <label class="mt-1 flex cursor-pointer items-center justify-between rounded-xl bg-latar-2 p-2">
            <span>
                <span class="block text-xs font-semibold tracking-[0.02em]">Tersedia untuk dipesan</span>
                <span class="block text-[11px] leading-[16.5px] text-teks-sekunder">Menu tampil di halaman pemesanan pelanggan</span>
            </span>
            <input type="hidden" name="tersedia" value="0">
            <input type="checkbox" name="tersedia" value="1" class="peer sr-only" @checked($tersedia)>
            <span class="flex h-6 w-11 shrink-0 items-center justify-start rounded-full bg-[#DBDAD7] px-1 transition peer-checked:justify-end peer-checked:bg-navy-900">
                <span class="size-4 rounded-full bg-latar shadow"></span>
            </span>
        </label>
    </div>

    <div class="flex items-center justify-end gap-2 pt-1">
        <a href="{{ route('penjual.menu.index') }}" class="rounded-lg bg-isian px-3 py-2.5 text-xs font-semibold tracking-[0.02em]">Batal</a>
        <button type="submit" class="flex items-center gap-1.5 rounded-lg bg-oranye px-3 py-2.5 text-xs font-semibold tracking-[0.02em] text-white shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]">
            <img src="{{ asset('img/ikon/centang.svg') }}" alt="" class="h-[9px] w-3">
            {{ $modeUbah ? 'Simpan perubahan' : 'Simpan menu' }}
        </button>
    </div>
</form>