@extends('layouts.staf')

@section('judul', 'Pengaturan Kantin')

@push('skrip')
  <link rel="stylesheet" href="{{ asset('css/pengaturan.css') }}">
  <script src="{{ asset('js/pengaturan.js') }}" defer></script>
@endpush

@section('isi')
@include('pengelola._ikon')
@php
    $awal = [
        'nama'      => $kantin->nama,
        'lokasi'    => $kantin->lokasi,
        'jam_buka'  => \Carbon\Carbon::parse($kantin->jam_buka)->format('H:i'),
        'jam_tutup' => \Carbon\Carbon::parse($kantin->jam_tutup)->format('H:i'),
        'batas'     => (int) $kantin->batas_bayar_menit,
        'talangan'  => (bool) $kantin->izinkan_talangan,
    ];
    $isi = [   // nilai lama dipulihkan jika validasi server gagal
        'nama'      => old('nama', $awal['nama']),
        'lokasi'    => old('lokasi', $awal['lokasi']),
        'jam_buka'  => old('jam_buka', $awal['jam_buka']),
        'jam_tutup' => old('jam_tutup', $awal['jam_tutup']),
        'batas'     => (int) old('batas_bayar_menit', $awal['batas']),
        'talangan'  => filter_var(old('izinkan_talangan', $awal['talangan']), FILTER_VALIDATE_BOOLEAN),
    ];
@endphp

<div class="set" x-data="pengaturan({ awal: @js($awal), isi: @js($isi) })">
  <h1>Pengaturan Kantin</h1>
  <p class="ket">Konfigurasi operasional sentral, jam pemesanan meja, dan sistem pesanan bersama.</p>

  <form method="POST" action="{{ route('pengelola.pengaturan.update') }}" x-on:submit="kirim = true" novalidate>
    @csrf @method('PUT')

    <section class="sek">
      <header><i class="tile"><svg class="ic"><use href="#i-building"/></svg></i><div><h2>Informasi &amp; Lokasi Kantin</h2><p>Detail identitas resmi operasional dining hall</p></div></header>
      <div class="dua">
        <label>Nama Kantin
          <input type="text" name="nama" maxlength="100" required x-model="form.nama">
          @error('nama') <span class="err">{{ $message }}</span> @enderror
        </label>
        <label>Lokasi / Gedung
          <input type="text" name="lokasi" maxlength="150" required x-model="form.lokasi">
          @error('lokasi') <span class="err">{{ $message }}</span> @enderror
        </label>
      </div>
      <p class="catatan"><svg class="ic"><use href="#i-info"/></svg>Nama ini ditampilkan pada halaman utama pelanggan dan struk transaksi thermal penjual maupun e-receipt QRIS.</p>
    </section>

    <section class="sek">
      <header><i class="tile"><svg class="ic"><use href="#i-clock"/></svg></i><div><h2>Jam Operasional Pemesanan Meja</h2><p>Batas sinkronisasi pemesanan langsung dari meja</p></div></header>
      <div class="dua">
        <label>Jam Buka Pesanan
          <span class="jam"><input type="time" name="jam_buka" required x-model="form.jam_buka"><em>WITA</em><svg class="ic"><use href="#i-sun"/></svg></span>
          @error('jam_buka') <span class="err">{{ $message }}</span> @enderror
        </label>
        <label>Jam Tutup Pesanan
          <span class="jam"><input type="time" name="jam_tutup" required x-model="form.jam_tutup"><em>WITA</em><svg class="ic"><use href="#i-moon"/></svg></span>
          @error('jam_tutup') <span class="err">{{ $message }}</span> @enderror
        </label>
      </div>
    </section>

    <section class="sek">
      <header><i class="tile"><svg class="ic"><use href="#i-users"/></svg></i><div><h2>Aturan Pesanan Grup &amp; Batas Waktu Bayar</h2><p>Logika split-bill kolektif dan pengamanan pesanan dapur</p></div></header>

      <div class="batas">
        <div><b>Batas Waktu Bayar Split Bill</b><p>Rentang toleransi pembayaran masing-masing pemesan (5 - 30 menit)</p></div>
        <div class="stepper">
          <button type="button" x-on:click="ubahBatas(-1)" x-bind:disabled="form.batas <= 5" aria-label="Kurangi satu menit"><svg class="ic"><use href="#i-minus"/></svg></button>
          <span><b x-text="form.batas"></b> Menit</span>
          <button type="button" x-on:click="ubahBatas(1)" x-bind:disabled="form.batas >= 30" aria-label="Tambah satu menit"><svg class="ic"><use href="#i-plus"/></svg></button>
          <input type="hidden" name="batas_bayar_menit" x-bind:value="form.batas">
        </div>
      </div>
      @error('batas_bayar_menit') <span class="err">{{ $message }}</span> @enderror

      <label class="cek">
        <input type="hidden" name="izinkan_talangan" value="0">
        <input type="checkbox" name="izinkan_talangan" value="1" x-model="form.talangan">
        <span><b>Izinkan pembuat grup menalangi sisa tagihan anggota yang belum bayar.</b>
          <small>Bila diaktifkan, inisiator meja dapat melunasi porsi anggota tertinggal dengan satu klik sebelum batas waktu kedaluwarsa.</small></span>
      </label>
    </section>

    <div class="bar-simpan" role="status">
      <span><i class="titik" x-bind:class="{ mati: !berubah }"></i><span x-text="berubah ? 'Ada ' + berubah + ' perubahan belum disimpan' : 'Tidak ada perubahan'"></span></span>
      <div>
        <button type="button" class="batal" x-on:click="batal()" x-bind:disabled="!berubah">Batal</button>
        <button type="submit" class="simpan" x-bind:disabled="!berubah || kirim"><svg class="ic"><use href="#i-save"/></svg>Simpan Pengaturan</button>
      </div>
    </div>
  </form>
</div>
@endsection
