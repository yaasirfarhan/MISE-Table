@extends('layouts.staf')

@section('judul', 'Laporan Kantin')

@push('skrip')
  <link rel="stylesheet" href="{{ asset('css/laporan.css') }}">
@endpush

@section('isi')
@include('pengelola._ikon')
@php
    $rp   = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $ring = fn ($n) => $n >= 1000000 ? 'Rp '.str_replace('.', ',', (string) round($n / 1000000, 1)).'jt' : ($n >= 1000 ? 'Rp '.round($n / 1000).'rb' : 'Rp '.$n);
    $namaPeriode = ['hari-ini' => 'Hari ini', '7-hari' => '7 hari', '30-hari' => '30 hari'];
    $banding     = ['hari-ini' => 'vs kemarin', '7-hari' => 'vs 7 hari sebelumnya', '30-hari' => 'vs 30 hari sebelumnya'];
    $maks     = max(1, (int) collect($d['seri'])->max('nilai'));
    $langkah  = count($d['seri']) > 14 ? 5 : 1;
    $bayar    = $d['qris'] + $d['tunai'];
    $pQris    = $bayar > 0 ? (int) round($d['qris'] / $bayar * 100) : 0;
    $teratas  = max(1, (int) ($d['peringkat'][0]['omzet'] ?? 0));
    $kontrib  = $d['total'] > 0 ? str_replace('.', ',', (string) round($teratas / $d['total'] * 100, 1)) : '0';
    $persenBuka = $d['lapakTotal'] > 0 ? (int) round($d['lapakBuka'] / $d['lapakTotal'] * 100) : 0;
@endphp

<div class="judul">
  <div>
    <h1>Laporan Kantin</h1>
    <p class="ket">Rekap omzet, volume pesanan bersama, dan analisis transaksi lintas lapak.</p>
  </div>
  <div class="aksi-judul">
    <nav class="tabs" aria-label="Periode laporan">
      @foreach ($namaPeriode as $kunci => $teks)
        <a href="{{ route('pengelola.laporan', ['periode' => $kunci]) }}" class="{{ $periode === $kunci ? 'on' : '' }}" @if ($periode === $kunci) aria-current="page" @endif>{{ $teks }}</a>
      @endforeach
    </nav>
    <a class="btn putih" href="{{ route('pengelola.laporan.unduh', ['periode' => $periode]) }}"><svg class="ic"><use href="#i-download"/></svg>Unduh CSV</a>
  </div>
</div>

<div class="lap-stat">
  <div class="lk">
    <small>Total penjualan</small><i class="ik"><svg class="ic"><use href="#i-cash"/></svg></i>
    <strong>{{ $rp($d['total']) }}</strong>
    <p>
      @if ($d['selisih'] === null)
        <span class="redup">Belum ada pembanding</span>
      @else
        <span class="delta {{ $d['selisih'] < 0 ? 'turun' : '' }}"><svg class="ic"><use href="#i-trend"/></svg>{{ $d['selisih'] >= 0 ? '+' : '-' }}{{ number_format(abs($d['selisih']), 1, ',', '.') }}%</span>{{ $banding[$periode] }}
      @endif
    </p>
  </div>
  <div class="lk">
    <small>Total pesanan</small><i class="ik"><svg class="ic"><use href="#i-receipt"/></svg></i>
    <strong>{{ number_format($d['pesanan'], 0, ',', '.') }} <span>order</span></strong>
    <p>Rata-rata <b>{{ number_format($d['rata'], 0, ',', '.') }} pesanan/hari</b></p>
  </div>
  <div class="lk grup">
    <small>Pesanan grup (meja)</small><i class="ik o"><svg class="ic"><use href="#i-users"/></svg></i>
    <strong>{{ $d['persenGrup'] }}%</strong>
    <p>{{ number_format($d['grup'], 0, ',', '.') }} sesi meja gabungan</p>
  </div>
  <div class="lk">
    <small>Lapak aktif</small><i class="ik"><svg class="ic"><use href="#i-store"/></svg></i>
    <strong>{{ $d['lapakBuka'] }} <span>Lapak</span></strong>
    <p class="ok">{{ $persenBuka }}% lapak sedang buka</p>
  </div>
</div>

<div class="lap-grid">
  <section class="kt">
    <h2>Penjualan per {{ $d['hari'] === 1 ? 'Jam' : 'Hari' }}</h2>
    <p class="sub">
      @if ($d['hari'] === 1) Omzet per jam hari ini
      @else Omzet harian kantin ({{ $d['dari']->locale('id')->isoFormat('D MMM') }} – {{ $d['sampai']->locale('id')->isoFormat('D MMM') }})
      @endif
    </p>

    <div class="batang">
      @foreach ($d['seri'] as $i => $b)
        @php
            $tinggi = max(2, (int) round($b['nilai'] / $maks * 100));
            $tampil = $i % $langkah === 0 || $i === count($d['seri']) - 1;
            $kelasBatang = 'tg'.($b['sekarang'] ? ' now' : ($b['nilai'] < $maks * 0.6 ? ' rendah' : ''));
            $kelasLabel  = 'lbl'.($b['sekarang'] ? ' now' : '').($tampil ? '' : ' sembunyi');
        @endphp
        <div class="kolom" title="{{ $rp($b['nilai']) }}">
          <div class="area">
            <div class="{{ $kelasBatang }}" @style(['height: '.$tinggi.'%'])>
              @if ($b['sekarang'] && $b['nilai'] > 0)<span class="nilai">{{ $ring($b['nilai']) }}</span>@endif
            </div>
          </div>
          <div class="{{ $kelasLabel }}">
            <span>{{ $b['label'] }}</span><small>{{ $b['sekarang'] && $d['hari'] > 1 ? 'Hari Ini' : $b['sub'] }}</small>
          </div>
        </div>
      @endforeach
    </div>
  </section>

  <section class="kt">
    <h2>Komposisi Pembayaran</h2>
    <p class="sub">Proporsi settlement split-bill per kanal</p>

    @if ($bayar > 0)
      <div class="tumpuk" role="img" aria-label="QRIS {{ $pQris }} persen, tunai {{ 100 - $pQris }} persen">
        @if ($pQris > 0)<span class="qris" @style(['width: '.$pQris.'%'])>{{ $pQris }}%</span>@endif
        @if ($pQris < 100)<span class="tunai" @style(['width: '.(100 - $pQris).'%'])>{{ 100 - $pQris }}%</span>@endif
      </div>
      <div class="legenda"><span>QRIS</span><span>Tunai</span></div>

      <div class="metode"><i class="kotak qris"></i><div><b>QRIS Dinamis</b><small>Split langsung per diner</small></div><div class="kanan"><b>{{ $rp($d['qris']) }}</b><small>{{ $pQris }}% volume</small></div></div>
      <div class="metode"><i class="kotak tunai"></i><div><b>Tunai Kasir</b><small>Validasi tiket cetak</small></div><div class="kanan"><b>{{ $rp($d['tunai']) }}</b><small>{{ 100 - $pQris }}% volume</small></div></div>
    @else
      <p class="kosong-k">Belum ada pembayaran lunas pada periode ini.</p>
    @endif
  </section>
</div>

<section class="kt peringkat">
  <div class="kepala">
    <div><h2>Peringkat Omzet Lapak</h2><p class="sub">Total omzet bruto per tenant binaan</p></div>
    <span class="chip">{{ $d['lapakTotal'] }} Lapak</span>
  </div>

  @foreach ($d['peringkat'] as $i => $r)
    <div class="baris-r {{ $sorot === $r['id'] ? 'sorot' : '' }}">
      <div class="atas">
        <span><i class="no-r {{ $i === 0 ? 'emas' : '' }}">{{ $i + 1 }}</i>Lapak {{ $r['nomor'] }} · {{ $r['nama'] }}</span>
        <b>{{ $rp($r['omzet']) }}</b>
      </div>
      @php $lebar = max(0, round($r['omzet'] / $teratas * 100, 1)); @endphp
      <div class="trek"><i @style(['width: '.$lebar.'%'])></i></div>
    </div>
  @endforeach

  <p class="kontrib">Kontribusi Lapak Teratas: <b>{{ $kontrib }}%</b></p>
</section>
@endsection