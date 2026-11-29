@extends('layouts.penjual')

@section('judul', 'Rekap Harian')

@push('gaya')
  <link rel="stylesheet" href="{{ asset('css/penjual-rekap.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animasi.css') }}">
  <script defer src="{{ asset('js/animasi.js') }}"></script>
@endpush

@section('konten')
@include('penjual._ikon')
@php
    $rp   = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $dec  = fn ($n) => str_replace('.', ',', (string) $n);
    $jam  = $d['jam'];
    $maks = max(1, $jam['maks']);
    $tgl  = $d['tanggal']->toDateString();
    $t    = $d['transaksi'];
@endphp

<div class="judul">
  <div class="jdl"><h1>Rekap Harian</h1><span class="chip-l">LAPAK {{ $lapak->nomor }}</span></div>
  <div class="aksi-judul">
    <form method="GET" action="{{ route('penjual.rekap') }}" class="tgl">
      <button type="button" class="tgl-btn" onclick="const t = this.form.elements.tanggal; t.showPicker ? t.showPicker() : t.focus()">
        <svg class="ic"><use href="#i-kalender"/></svg>{{ $d['tanggal']->locale('id')->isoFormat('dddd, D MMM YYYY') }}<svg class="ic kecil"><use href="#i-chevron"/></svg>
      </button>
      <input type="date" name="tanggal" value="{{ $tgl }}" max="{{ now()->toDateString() }}" onchange="this.form.submit()" tabindex="-1" aria-label="Pilih tanggal">
    </form>
    <a class="btn putih" href="{{ route('penjual.rekap.unduh', ['tanggal' => $tgl]) }}"><svg class="ic"><use href="#i-download"/></svg>Unduh CSV</a>
  </div>
</div>

<div class="rk-stat">
  <div class="rk gelap">
    <small>Total penjualan</small><i class="ik"><svg class="ic"><use href="#i-cash"/></svg></i>
    <strong>{{ $rp($d['total']) }}</strong><p>{{ number_format($d['trx'], 0, ',', '.') }} transaksi total</p>
  </div>
  <div class="rk">
    <small>Pembayaran QRIS</small><i class="ik"><svg class="ic"><use href="#i-qr"/></svg></i>
    <strong>{{ $rp($d['qris']['total']) }}</strong><p>{{ $d['qris']['trx'] }} transaksi ({{ $d['qris']['persen'] }}%)</p>
  </div>
  <div class="rk">
    <small>Pembayaran tunai</small><i class="ik"><svg class="ic"><use href="#i-dompet"/></svg></i>
    <strong>{{ $rp($d['tunai']['total']) }}</strong><p>{{ $d['tunai']['trx'] }} transaksi ({{ $d['tunai']['persen'] }}%)</p>
  </div>
</div>

<div class="rk-dua">
  <section class="kp">
    <header><h2><svg class="ic"><use href="#i-api"/></svg>Menu Terlaris</h2><span class="redup">{{ $d['totalPorsi'] }} porsi terjual</span></header>

    @forelse ($d['terlaris'] as $i => $m)
      <div class="mt">
        <div class="atas"><span><i class="no-m {{ $i === 0 ? 'hitam' : '' }}">{{ $i + 1 }}</i>{{ $m['nama'] }}</span><b>{{ $rp($m['omzet']) }}</b></div>
        <div class="trek {{ $i === 0 ? '' : 'abu' }}"><i @style(['width: '.$m['persen'].'%'])></i></div>
        <div class="bawah"><span>{{ $m['porsi'] }} porsi</span><b>{{ $dec($m['persen']) }}% volume</b></div>
      </div>
    @empty
      <p class="kosong-m">Belum ada penjualan pada tanggal ini.</p>
    @endforelse

    <footer>
      <span>@if ($d['kritis']) Stok kritis: <b>{{ $d['kritis']['nama'] }}</b> ({{ $d['kritis']['stok'] > 0 ? 'sisa '.$d['kritis']['stok'] : 'habis' }}) @else Tidak ada stok kritis @endif</span>
      <a href="{{ route('penjual.menu.index') }}">Kelola Stok →</a>
    </footer>
  </section>

  <section class="kp">
    <header>
      <h2><svg class="ic"><use href="#i-aktivitas"/></svg>Penjualan per Jam</h2>
      @if ($jam['puncak'])<span class="peak">Peak: {{ $jam['puncak'] }}</span>@endif
    </header>

    <div class="jam-batang">
      @foreach ($jam['seri'] as $b)
        @php
            $tinggi = $b['n'] > 0 ? max(6, (int) round($b['n'] / $maks * 100)) : 4;
            $kelas  = $b['n'] > 0 && $b['n'] >= $maks * 0.7 ? 'gelap' : '';
        @endphp
        <div class="jb" title="{{ $b['n'] }} transaksi pukul {{ $b['jam'] }}.00">
          <div class="ar"><i class="{{ $kelas }}" @style(['height: '.$tinggi.'%'])>@if ($jam['puncakJam'] !== null && (int) $b['jam'] === $jam['puncakJam'])<span>{{ $b['n'] }}</span>@endif</i></div>
          <span class="lj">{{ $b['jam'] }}</span>
        </div>
      @endforeach
    </div>

    <footer><span>Rentang operasional: {{ $jam['buka'] }} – {{ $jam['tutup'] }} WITA</span><span>Total: {{ $d['trx'] }} Sesi Meja</span></footer>
  </section>
</div>

<section class="trx">
  <div class="trx-kepala">
    <h2>Daftar Transaksi <span class="redup-k">Hari Ini</span> <em class="chip">{{ $t->total() }} entri</em></h2>
    <form method="GET" action="{{ route('penjual.rekap') }}" class="cari-s">
      <input type="hidden" name="tanggal" value="{{ $tgl }}">
      <svg class="ic"><use href="#i-search"/></svg>
      <input type="search" name="q" value="{{ $q }}" placeholder="Cari struk / nama..." aria-label="Cari struk atau nama">
    </form>
  </div>

  <div class="trx-tabel">
    <table>
      <thead><tr><th>No. Struk</th><th>Jam</th><th>Pemesan</th><th>Sumber</th><th>Metode</th><th class="kn">Total</th><th class="kn">Aksi</th></tr></thead>
      <tbody>
        @forelse ($t as $r)
          <tr>
            <td data-l="No. Struk" class="mono">{{ $r['nomor'] }}</td>
            <td data-l="Jam" class="redup">{{ $r['jam'] }}</td>
            <td data-l="Pemesan"><b>{{ $r['pemesan'] }}</b></td>
            <td data-l="Sumber"><span class="sb {{ $r['kelas'] }}">{{ $r['sumber'] }}</span></td>
            <td data-l="Metode"><span class="mtd">@if ($r['qris'])<svg class="ic kecil"><use href="#i-qr"/></svg>@endif{{ $r['metode'] }}</span></td>
            <td data-l="Total" class="kn"><b>{{ $rp($r['total']) }}</b></td>
            <td class="kn"><a class="cetak" href="{{ route('penjual.struk', ['pesananLapak' => $r['id'], 'kembali' => 'rekap']) }}"><svg class="ic kecil"><use href="#i-printer"/></svg>Cetak Struk</a></td>
          </tr>
        @empty
          <tr class="kosong-r"><td colspan="7">{{ $q !== '' ? 'Tidak ada transaksi yang cocok.' : 'Belum ada transaksi pada tanggal ini.' }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <footer class="trx-kaki">
    <span>Menampilkan {{ $t->count() }} dari {{ $t->total() }} transaksi</span>
    <nav class="hal" aria-label="Halaman">
      @if ($t->onFirstPage()) <span class="mati">Sebelumnya</span> @else <a href="{{ $t->previousPageUrl() }}">Sebelumnya</a> @endif
      <b>{{ $t->currentPage() }}</b>
      @if ($t->hasMorePages()) <a href="{{ $t->nextPageUrl() }}" class="lanjut">Selanjutnya</a> @else <span class="mati">Selanjutnya</span> @endif
    </nav>
  </footer>
</section>
@endsection