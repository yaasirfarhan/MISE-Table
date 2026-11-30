{{-- Tombol tambah di kartu menu beranda. Saat menu belum ada di keranjang hanya tampil "+";
     setelah ditambah, tombol melebar jadi "− n +". Wajib di dalam x-data="beranda(...)". --}}
@php $id = (int) $menu->id; @endphp
<div class="stepper {{ $bulat ?? false ? 'stepper-bulat' : '' }}" data-menu="{{ $id }}" data-harga="{{ (int) $menu->harga }}" data-nama="{{ $menu->nama }}" :class="{ 'terbuka': (qty[{{ $id }}] || 0) > 0 }">
    <button type="button" class="st-kurang" @click="kurangi({{ $id }}, $event)"
            :tabindex="(qty[{{ $id }}] || 0) > 0 ? 0 : -1" aria-label="Kurangi {{ $menu->nama }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12"/></svg>
    </button>
    <span class="st-angka" aria-live="polite"><b x-text="qty[{{ $id }}] || 0"></b></span>
    <button type="button" class="st-tambah tombol-tambah" @click="tambah({{ $id }}, $event)"
            aria-label="Tambah {{ $menu->nama }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6v12M6 12h12"/></svg>
    </button>
</div>
