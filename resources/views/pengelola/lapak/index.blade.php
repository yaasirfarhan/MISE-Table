@extends('layouts.staf')

@section('judul', 'Kelola Lapak')

@push('skrip')
  <script src="{{ asset('js/lapak.js') }}" defer></script>
@endpush

@section('isi')
<div x-data="kelolaLapak({
        baseUrl: @js(url('/pengelola/lapak')),
        buka: @js($errors->any()),
        form: @js(['id' => old('id'), 'nomor' => old('nomor'), 'nama' => old('nama'), 'nama_penjual' => old('nama_penjual'), 'email' => old('email')])
     })">

  <div class="judul">
    <div>
      <h1>Kelola Lapak</h1>
      <p class="ket">Kelola nomor lapak, nama lapak, dan akun login penjual dalam satu panel.</p>
    </div>
    <div class="aksi-judul">
      <a class="btn putih" href="{{ route('pengelola.lapak.unduh') }}"><svg class="ic"><use href="#i-download"/></svg>Unduh Data</a>
      <button class="btn navy" type="button" x-on:click="baru()" @disabled($ringkas['total'] >= $kapasitas)><svg class="ic"><use href="#i-plus"/></svg>Tambah lapak</button>
    </div>
  </div>

  @if ($baruSandi)
    <div class="sandi" role="alert">
      <p><b>Kata sandi sementara</b> untuk {{ $baruSandi['email'] }}. Hanya tampil sekali: catat dan berikan ke penjual agar segera diganti.</p>
      <code>{{ decrypt($baruSandi['sandi']) }}</code>
    </div>
  @endif

  <div class="info">
    <svg class="ic"><use href="#i-info"/></svg>
    <div><b>Integrasi Otomatis Data Lapak</b><p>Nama dan nomor lapak dipakai otomatis di menu pelanggan, kasir, struk cetak, serta halaman ambil pesanan meja kolektif.</p></div>
  </div>

  <div class="stat">
    <div class="kartu"><div><small>Total lapak</small><p><b>{{ $ringkas['total'] }}</b> Terdaftar</p></div><i class="tile abu"><svg class="ic"><use href="#i-store"/></svg></i></div>
    <div class="kartu"><div><small>Lapak buka</small><p><b>{{ $ringkas['buka'] }}</b> Aktif Layani</p></div><i class="tile biru"><svg class="ic"><use href="#i-store"/></svg></i></div>
    <div class="kartu"><div><small>Status sistem</small><p><b>{{ $ringkas['siap'] }}</b> Siap Online</p></div><i class="tile abu"><svg class="ic"><use href="#i-ok"/></svg></i></div>
    <div class="kartu perlu-t"><div><small>Perlu tindakan</small><p><b>{{ $ringkas['perlu'] }}</b> Setup Akun</p></div><i class="tile oranye"><svg class="ic"><use href="#i-useralert"/></svg></i></div>
  </div>

  <section class="panel">
    <div class="bar">
      <label class="cari">
        <svg class="ic"><use href="#i-search"/></svg>
        <input type="search" placeholder="Cari nama lapak atau penjual..." x-model="q" aria-label="Cari lapak">
      </label>
      <div class="tabs" role="tablist">
        <button type="button" role="tab" x-bind:class="{ on: tab === 'semua' }" x-on:click="tab = 'semua'">Semua ({{ $ringkas['total'] }})</button>
        <button type="button" role="tab" x-bind:class="{ on: tab === 'buka' }" x-on:click="tab = 'buka'">Buka Saja ({{ $ringkas['buka'] }})</button>
        <button type="button" role="tab" x-bind:class="{ on: tab === 'perlu' }" x-on:click="tab = 'perlu'">Perlu Setup ({{ $ringkas['perlu'] }})</button>
      </div>
    </div>

    <div class="tabel">
      <table>
        <colgroup><col style="width:80px"><col><col style="width:24%"><col style="width:180px"><col style="width:120px"><col style="width:200px"></colgroup>
        <thead>
          <tr><th>No. Lapak</th><th>Lapak</th><th>Akun penjual</th><th>Status operasional</th><th>Menu aktif</th><th class="kanan">Aksi</th></tr>
        </thead>
        <tbody x-ref="badan">
          @foreach ($daftar as $l)
            <tr @class(['perlu' => $l['perlu']])
                data-cari="{{ Str::lower($l['nomor'].' '.$l['nama'].' '.$l['penjual'].' '.$l['email']) }}"
                data-buka="{{ $l['buka'] ? 1 : 0 }}" data-perlu="{{ $l['perlu'] ? 1 : 0 }}"
                x-show="cocok($el)">
              <td class="c-no"><span class="no">{{ $l['nomor'] }}</span></td>

              <td class="c-lapak">
                <div class="lapak">
                  @if ($l['foto'])
                    <img src="{{ asset('storage/'.$l['foto']) }}" alt="" loading="lazy">
                  @else
                    <i class="thumb"><svg class="ic"><use href="#i-utensils"/></svg></i>
                  @endif
                  <div><b>{{ $l['nama'] }}</b><small>{{ $l['kategori'] ?: 'Belum ada menu' }}</small></div>
                </div>
              </td>

              <td class="c-akun">
                <div class="akun-p">
                  <span>{{ $l['email'] }}@unless ($l['perlu']) <svg class="ic ver" aria-label="Akun aktif"><use href="#i-check"/></svg>@endunless</span>
                  <small>{{ $l['penjual'] }}</small>
                  @if ($l['perlu'])
                    <em class="tag"><svg class="ic"><use href="#i-reset"/></svg>Perlu atur kata sandi</em>
                  @endif
                </div>
              </td>

              <td class="c-status">
                <form class="status" method="POST" action="{{ route('pengelola.lapak.status', $l['id']) }}">
                  @csrf @method('PATCH')
                  <input type="hidden" name="status" value="{{ $l['buka'] ? 'tutup' : 'buka' }}">
                  <button type="submit" @class(['sw', 'off' => ! $l['buka']]) role="switch" aria-checked="{{ $l['buka'] ? 'true' : 'false' }}" aria-label="{{ $l['buka'] ? 'Tutup' : 'Buka' }} {{ $l['nama'] }}"></button>
                  <span @class(['pill', 'tutup' => ! $l['buka']])>{{ $l['buka'] ? 'BUKA' : 'TUTUP' }}</span>
                </form>
              </td>

              <td class="c-menu"><span class="mn"><svg class="ic"><use href="#i-utensils"/></svg>{{ $l['menu'] }} Menu</span></td>

              <td class="kanan c-aksi">
                <div class="aksi">
                  @if ($l['perlu'])
                    <form method="POST" action="{{ route('pengelola.lapak.reset-sandi', $l['id']) }}">
                      @csrf
                      <button class="btn lengkapi" type="submit">Lengkapi akun</button>
                    </form>
                  @else
                    <button class="btn edit" type="button"
                            x-on:click="ubah(@js(['id' => $l['id'], 'nomor' => $l['nomor'], 'nama' => $l['nama'], 'nama_penjual' => $l['penjual'], 'email' => $l['email']]))">Edit</button>
                  @endif

                  <div class="more" x-data="{ o: false }" x-on:click.outside="o = false" x-on:keydown.escape.window="o = false">
                    <button type="button" class="ikon" x-on:click="o = !o" x-bind:aria-expanded="o" aria-label="Aksi lain untuk {{ $l['nama'] }}"><svg class="ic fill"><use href="#i-more"/></svg></button>
                    <div class="pop" x-show="o" x-cloak x-transition.opacity>
                      <form method="POST" action="{{ route('pengelola.lapak.status', $l['id']) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $l['buka'] ? 'tutup' : 'buka' }}">
                        <button class="it" type="submit"><svg class="ic"><use href="#i-lock"/></svg>
                          <span><b>{{ $l['buka'] ? 'Tutup lapak sementara' : 'Buka kembali lapak' }}</b>
                          <small>{{ $l['buka'] ? 'Pelanggan tidak bisa memesan dari lapak ini sampai dibuka lagi' : 'Lapak kembali menerima pesanan baru' }}</small></span></button>
                      </form>
                      <form method="POST" action="{{ route('pengelola.lapak.reset-sandi', $l['id']) }}"
                            x-on:submit="if (!confirm('Reset kata sandi penjual? Sesi login penjual akan keluar.')) $event.preventDefault()">
                        @csrf
                        <button class="it" type="submit"><svg class="ic"><use href="#i-reset"/></svg>
                          <span><b>Reset kata sandi penjual</b><small>Kata sandi sementara baru dibuat dan ditampilkan sekali untuk Anda</small></span></button>
                      </form>
                      <a class="it" href="{{ url('/pengelola/laporan') }}?lapak={{ $l['id'] }}"><svg class="ic"><use href="#i-report"/></svg>
                        <span><b>Lihat laporan lapak</b><small>Buka Laporan kantin dengan filter lapak ini</small></span></a>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
      <p class="kosong" x-show="tampil === 0" x-cloak>Tidak ada lapak yang cocok.</p>
    </div>

    <footer class="kaki">
      <span>Menampilkan <b x-text="tampil">{{ $ringkas['total'] }}</b> dari {{ $ringkas['total'] }} lapak</span>
      <span>Kapasitas Maksimal Kantin: {{ $kapasitas }} Lapak</span>
    </footer>
  </section>

  {{-- Modal tambah / ubah lapak --}}
  <div class="overlay" x-show="modal" x-cloak x-transition.opacity x-on:keydown.escape.window="modal = false">
    <form class="dialog" method="POST" x-bind:action="aksi" x-on:click.outside="modal = false" x-on:submit="kirim = true" role="dialog" aria-modal="true">
      @csrf
      <input type="hidden" name="_method" value="PUT" x-bind:disabled="!form.id">
      <input type="hidden" name="id" x-model="form.id">
      <h2 x-text="form.id ? 'Ubah lapak' : 'Tambah lapak'"></h2>

      <label>Nomor lapak
        <input type="number" name="nomor" min="1" max="99" required x-model="form.nomor" x-ref="nomor">
        @error('nomor') <span class="err">{{ $message }}</span> @enderror
      </label>
      <label>Nama lapak
        <input type="text" name="nama" maxlength="80" required x-model="form.nama">
        @error('nama') <span class="err">{{ $message }}</span> @enderror
      </label>
      <label>Nama penjual
        <input type="text" name="nama_penjual" maxlength="80" required x-model="form.nama_penjual">
        @error('nama_penjual') <span class="err">{{ $message }}</span> @enderror
      </label>
      <label>Email akun penjual
        <input type="email" name="email" maxlength="255" required autocomplete="off" x-model="form.email">
        @error('email') <span class="err">{{ $message }}</span> @enderror
      </label>
      <p class="petunjuk" x-show="!form.id">Kata sandi sementara dibuat otomatis dan ditampilkan sekali setelah disimpan.</p>

      <div class="dialog-aksi">
        <button type="button" class="btn putih" x-on:click="modal = false">Batal</button>
        <button type="submit" class="btn navy" x-bind:disabled="kirim">Simpan</button>
      </div>
    </form>
  </div>
</div>
@endsection