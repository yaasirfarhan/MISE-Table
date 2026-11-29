@php $n = count($daftar); @endphp
<summary class="lonceng-tombol" aria-label="Notifikasi{{ $n ? " ($n baru)" : '' }}">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
    @if ($n)<span class="lonceng-angka">{{ $n > 9 ? '9+' : $n }}</span>@endif
</summary>
<div class="lonceng-pop" role="menu">
    <header><b>Notifikasi</b><small>{{ $n ? "$n perlu perhatian" : 'Semua beres' }}</small></header>
    @forelse ($daftar as $d)
        <a href="{{ $d['url'] }}" class="lonceng-item jenis-{{ $d['jenis'] }}" role="menuitem">
            <i aria-hidden="true"></i>
            <span><b>{{ $d['judul'] }}</b><small>{{ $d['teks'] }}@if ($d['waktu']) · {{ $d['waktu'] }}@endif</small></span>
        </a>
    @empty
        <p class="lonceng-kosong">Tidak ada notifikasi. Semua pesanan dan stok aman.</p>
    @endforelse
</div>
