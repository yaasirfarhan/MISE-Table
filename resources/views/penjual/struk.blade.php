@extends('layouts.penjual')

@section('judul', 'Cetak Struk')

@push('gaya')
  <link rel="stylesheet" href="{{ asset('css/penjual-struk.css') }}">
@endpush

@section('konten')
@include('penjual._ikon')
@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $b = $s['bagian'][0];
@endphp

<div class="st-kepala no-cetak">
  <div><p class="rem">KASIR › <b>CETAK STRUK</b></p><h1>Cetak Struk Transaksi</h1></div>
  <div class="notrx"><small>No. Transaksi</small><b>{{ $s['nomor'] }}</b></div>
</div>

<div class="st-grid">
  <div class="st-kiri no-cetak">
    <section class="kartu-p">
      <header><i class="tile"><svg class="ic"><use href="#i-printer"/></svg></i><div><h2>Printer Thermal ESC/POS</h2><p>Lebar Kertas: 58 mm (32 Karakter)</p></div></header>
      <button type="button" class="cetak-btn" onclick="window.print()"><svg class="ic"><use href="#i-printer"/></svg>CETAK STRUK SEKARANG</button>
      <form method="POST" action="{{ route('penjual.struk.email', $id) }}" onsubmit="this.querySelector('button').disabled = true">
        @csrf
        <button type="submit" class="email-btn" @disabled(! $s['punyaEmail'])><svg class="ic"><use href="#i-bagi"/></svg>Kirim ke email</button>
      </form>
      @unless ($s['punyaEmail'])<p class="info-e">Pembeli tidak mengisi email, jadi struk tidak bisa dikirim.</p>@endunless
      @error('email')<p class="err-e">{{ $message }}</p>@enderror
      <a class="kembali" href="{{ $kembali[0] }}"><svg class="ic"><use href="#i-kembali"/></svg>{{ $kembali[1] }}</a>
    </section>

    <section class="kartu-p ringkas">
      <header class="rg"><h3>{{ $s['sumber'] === 'kasir' ? 'Ringkasan sesi kasir' : 'Ringkasan pesanan' }}</h3><span class="lunas">{{ $s['lunas'] ? 'LUNAS' : 'BELUM LUNAS' }}</span></header>
      <dl>
        <div><dt>Pelanggan</dt><dd>{{ $s['pemesan'] }}</dd></div>
        <div class="kn"><dt>Nomor Antrean</dt><dd class="besar">#{{ $s['antrean'] }}</dd></div>
        <div><dt>Lapak Tujuan</dt><dd class="sedang">{{ $b['lapak'] }}</dd></div>
        <div class="kn"><dt>Kode Klaim Dapur</dt><dd class="kode">{{ $b['kode'] }}</dd></div>
      </dl>
    </section>
  </div>

  <div class="st-kanan">
    <div class="pratinjau">
      <span class="ket-p no-cetak">● Monospace Draft View</span>
      <div class="slot no-cetak"></div>
      <div class="kertas">
        <div class="tengah"><b class="merk">MISE TABLE</b><br>{{ $s['kantin'] }}<br>{{ $b['lapak'] }}</div>
        <div class="sep"></div>
        <div class="rb"><span>No:</span><b>{{ $s['nomor'] }}</b></div>
        <div class="rb"><span>Antrean:</span><b class="antre">#{{ $s['antrean'] }}</b></div>
        <div class="rb"><span>Waktu:</span><b>{{ $s['waktu'] }}</b></div>
        <div class="rb"><span>Pemesan:</span><b>{{ $s['pemesan'] }}</b></div>
        <div class="sep"></div>
        @foreach ($b['item'] as $i)
          <div class="nm">{{ $i['nama'] }}</div>
          <div class="rb t"><span>{{ $i['jumlah'] }} x {{ $n($i['harga']) }}</span><i></i><b>{{ $n($i['subtotal']) }}</b></div>
        @endforeach
        <div class="sep"></div>
        <div class="rb t"><span>Subtotal</span><i></i><span>{{ $n($b['subtotal']) }}</span></div>
        <div class="rb t tot"><span>TOTAL</span><i></i><b>Rp {{ $n($b['subtotal']) }}</b></div>
        <div class="sep"></div>
        <div class="rb"><span>Metode:</span><b>{{ $s['metode'] }}</b></div>
        @if ($s['tunai'])
          <div class="rb t"><span>Dibayar</span><i></i><b>{{ $n($s['tunai']['diterima']) }}</b></div>
          <div class="rb t"><span>Kembalian</span><i></i><b>{{ $n($s['tunai']['kembalian']) }}</b></div>
        @endif
        <div class="sep"></div>
        <div class="tengah">
          <div class="kecil-k">KODE AMBIL PESANAN:</div>
          <div class="kotak-kode">{{ $b['kode'] }}</div>
          @if (! empty($b['qr']))<div class="qr">{!! $b['qr'] !!}</div>@endif
          <div class="kecil-k pindai">Pindai di kasir / dapur saat ambil</div>
        </div>
        <div class="sep"></div>
        <div class="tengah"><b>Terima kasih</b></div>
      </div>
    </div>
  </div>
</div>
@endsection