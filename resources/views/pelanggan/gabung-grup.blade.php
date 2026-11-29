{{-- [DANI · Tugas 3 · M-06] Gabung grup. Satu halaman, empat keadaan yang tampil berbeda:
     kosong (belum ada kode), ditemukan, salah (kode tidak ada), tertutup (grup sudah ditutup).
     $keadaan: kosong | ditemukan | salah | tertutup --}}
@extends('layouts.pelanggan')

@section('judul', 'Gabung grup')

@section('header')
    <x-header-pelanggan lebar="max-w-lg" judul="Gabung grup" keterangan="Masukkan kode atau pindai QR dari temanmu."
        :kembali="route('beranda')" />
@endsection

@section('konten')
<div class="mx-auto mt-4 max-w-lg pb-8" data-keadaan="{{ $keadaan }}">

    {{-- Kotak kode: selalu tampil supaya pelanggan bisa mencoba kode lain --}}
    <form method="GET" action="{{ route('grup.gabung') }}" class="rounded-2xl bg-white p-4 ring-1 ring-garis">
        <div class="flex items-center justify-between">
            <label for="kode" class="block text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Kode undangan</label>
            {{-- Pindai QR undangan dengan kamera (butuh HTTPS, misal lewat ngrok, atau localhost) --}}
            <button type="button" data-buka-kamera class="flex items-center gap-1.5 text-[11px] font-bold text-oranye">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/></svg>
                Pindai QR
            </button>
        </div>

        <div data-panel-kamera class="mt-3 hidden">
            <div class="relative aspect-square w-full overflow-hidden rounded-2xl bg-navy-900">
                <div id="kamera-gabung" class="size-full [&_video]:!h-full [&_video]:!w-full [&_video]:!object-cover [&_canvas]:hidden [&_img]:hidden"></div>
                <div class="pointer-events-none absolute inset-10 rounded-2xl border-2 border-white/80"></div>
            </div>
            <p data-pesan-kamera class="mt-2 text-center text-[11px] text-teks-sekunder">Arahkan kamera ke QR undangan temanmu.</p>
            <button type="button" data-tutup-kamera class="mt-2 w-full rounded-full bg-isian py-2.5 text-xs font-bold text-navy-900">Tutup kamera</button>
        </div>

        {{-- 6 kotak kode seperti Figma M-06. Dibuat JavaScript dari input asli di bawah;
             tanpa JavaScript, input asli tetap bisa dipakai. --}}
        <div data-kotak-kode class="mt-2 hidden grid-cols-6 gap-2" role="group" aria-label="Kode undangan 6 karakter"></div>
        <p data-galat-kode class="mt-2 hidden text-[11px] font-semibold text-merah" role="alert">
            Huruf I, O dan angka 0, 1 tidak dipakai di kode (supaya tidak tertukar). Cek lagi kodenya.
        </p>
        <button type="submit" data-tombol-cari
                class="mt-3 hidden w-full rounded-full bg-navy-900 px-4 py-3 text-sm font-bold text-white disabled:opacity-40" disabled>
            Cari grup
        </button>

        <div data-input-asli class="mt-1 flex gap-2">
            <input id="kode" name="kode" type="text" value="{{ $kode }}" maxlength="12" autocomplete="off"
                   autocapitalize="characters" spellcheck="false" placeholder="ABC234" required
                   class="min-w-0 flex-1 rounded-xl border-0 bg-isian p-3 text-center font-mono text-lg font-bold uppercase tracking-[0.3em] text-navy-900 placeholder:text-teks-redup placeholder:font-normal">
            <button type="submit" class="rounded-xl bg-navy-800 px-4 text-sm font-bold text-teks-di-gelap">Cari</button>
        </div>
        <p class="mt-2 text-[11px] text-teks-sekunder">
            6 huruf besar dan angka. Punya QR? Pindai dengan kamera HP, tautannya langsung membuka halaman ini.
        </p>
    </form>

    @if ($keadaan === 'salah')
        {{-- Kode tidak ada (atau formatnya salah) --}}
        <div role="alert" class="mt-3 rounded-2xl bg-oranye-muda p-4">
            <p class="text-sm font-extrabold text-merah">Kode tidak ditemukan</p>
            <p class="mt-1 text-xs text-merah">{{ $pesan }}</p>
        </div>

    @elseif ($keadaan === 'tertutup')
        {{-- Kode ada, tapi grup sudah tidak menerima anggota --}}
        <div role="alert" class="mt-3 rounded-2xl bg-amber-50 p-4">
            <p class="text-sm font-extrabold text-amber-700">Grup sudah ditutup</p>
            <p class="mt-1 text-xs text-amber-700">{{ $pesan }} Minta temanmu membuat grup baru, atau
                <a href="{{ route('grup.buat') }}" class="font-bold underline">buat grup sendiri</a>.</p>
        </div>

    @elseif ($keadaan === 'ditemukan')
        {{-- Grup ditemukan: ringkasan, lalu formulir nama dan email --}}
        <section class="mt-3 rounded-2xl bg-white p-4 ring-1 ring-garis">
            <p class="text-[10px] font-bold uppercase tracking-wide text-green-700">Grup ditemukan</p>
            <p class="mt-1 text-sm font-extrabold text-navy-900">Grup dari {{ $pembuat ?? 'temanmu' }}</p>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Kode</dt>
                    <dd class="mt-0.5 font-mono font-bold text-navy-900">{{ $grup->kode }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Anggota</dt>
                    <dd class="mt-0.5 font-mono font-bold text-navy-900">{{ $jumlah }} / {{ \App\Models\KeranjangGrup::MAKS_ANGGOTA }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Kantin</dt>
                    <dd class="mt-0.5 text-navy-900">{{ $grup->kantin->nama }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Talangan</dt>
                    <dd class="mt-0.5 text-navy-900">{{ $grup->izinkan_talangan ? 'Aktif' : 'Tidak aktif' }}</dd>
                </div>
            </dl>
        </section>

        @if ($penuh)
            <div role="alert" class="mt-3 rounded-2xl bg-amber-50 p-4">
                <p class="text-sm font-extrabold text-amber-700">Grup sudah penuh</p>
                <p class="mt-1 text-xs text-amber-700">Grup ini sudah berisi {{ \App\Models\KeranjangGrup::MAKS_ANGGOTA }} anggota, batas maksimal. Minta temanmu membuat grup baru.</p>
            </div>
        @else
            @if ($errors->has('grup'))
                <div role="alert" class="mt-3 rounded-xl bg-oranye-muda px-3 py-2 text-xs font-semibold text-merah">{{ $errors->first('grup') }}</div>
            @endif

            <form method="POST" action="{{ route('grup.gabung.simpan', $grup->kode) }}"
                  x-data="dataDiri(@js(['nama' => old('nama', ''), 'email' => old('email', '')]))" @submit="simpan($event)"
                  class="mt-3 rounded-2xl bg-white p-4 ring-1 ring-garis">
                @csrf

                <label for="nama" class="block text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Nama</label>
                <input id="nama" name="nama" type="text" x-model="nama" maxlength="60" required autocomplete="name"
                       class="mt-1 w-full rounded-xl border-0 bg-isian p-3 text-sm text-navy-900 placeholder:text-teks-redup" placeholder="Nama kamu">
                <p class="mt-1 text-[11px] text-teks-sekunder">Tampil ke anggota grup</p>
                @error('nama') <p class="mt-1 text-[11px] font-semibold text-merah">{{ $message }}</p> @enderror

                <label for="email" class="mt-4 block text-[10px] font-bold uppercase tracking-wide text-teks-sekunder">Email</label>
                <input id="email" name="email" type="email" x-model="email" maxlength="120" required autocomplete="email"
                       class="mt-1 w-full rounded-xl border-0 bg-isian p-3 text-sm text-navy-900 placeholder:text-teks-redup" placeholder="nama@email.com">
                <p class="mt-1 text-[11px] text-teks-sekunder">Struk dan link rating dikirim ke sini</p>
                @error('email') <p class="mt-1 text-[11px] font-semibold text-merah">{{ $message }}</p> @enderror

                <button type="submit" :disabled="kirim"
                        class="mt-5 w-full rounded-full bg-navy-900 px-4 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50">
                    Gabung grup
                </button>
            </form>
        @endif
    @else
        <p class="mt-3 text-center text-xs text-teks-sekunder">
            Belum punya grup? <a href="{{ route('grup.buat') }}" class="font-bold text-navy-800 underline">Buat grup</a>
        </p>
    @endif
</div>
@endsection

@push('scripts')
    @include('pelanggan.partials.skrip-data-diri')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        // Pindai QR undangan. Isi QR adalah tautan /gabung/<KODE> (dibuat M-02); kode 6 karakter saja juga
        // diterima. Yang diambil hanya KODE-nya, lalu dibuka di situs ini sendiri, jadi QR berisi tautan
        // situs lain tidak bisa membawa pelanggan keluar (tidak ada open redirect).
        (() => {
            const buka = document.querySelector('[data-buka-kamera]');
            const panel = document.querySelector('[data-panel-kamera]');
            const pesan = document.querySelector('[data-pesan-kamera]');
            if (!buka || !panel) return;
            let pemindai = null;

            const ambilKode = (teks) => {
                teks = String(teks).trim();
                try {
                    const url = new URL(teks);
                    const m = url.pathname.match(/^\/gabung\/([A-HJ-NP-Z2-9]{6})$/i);
                    return m ? m[1].toUpperCase() : null;
                } catch (_) {
                    return /^[A-HJ-NP-Z2-9]{6}$/i.test(teks) ? teks.toUpperCase() : null;
                }
            };

            const tutup = async () => {
                if (pemindai) { try { await pemindai.stop(); } catch (_) {} pemindai = null; }
                panel.classList.add('hidden');
            };

            buka.addEventListener('click', async () => {
                panel.classList.remove('hidden');
                if (typeof Html5Qrcode === 'undefined') { pesan.textContent = 'Pemindai belum termuat. Periksa koneksi internet.'; return; }
                if (!window.isSecureContext) { pesan.textContent = 'Kamera hanya bisa dipakai lewat https (misal tautan ngrok).'; return; }
                pesan.textContent = 'Arahkan kamera ke QR undangan temanmu.';
                pemindai = new Html5Qrcode('kamera-gabung');
                try {
                    await pemindai.start({ facingMode: 'environment' }, { fps: 10 }, async (teks) => {
                        const kode = ambilKode(teks);
                        if (!kode) { pesan.textContent = 'QR ini bukan undangan grup Mise Table.'; return; }
                        pesan.textContent = 'Kode ' + kode + ' ditemukan...';
                        await tutup();
                        location.href = @js(url('/gabung')) + '/' + kode;
                    });
                } catch (e) {
                    pesan.textContent = 'Kamera tidak bisa dibuka. Izinkan akses kamera di browser, atau ketik kodenya.';
                }
            });
            document.querySelector('[data-tutup-kamera]').addEventListener('click', tutup);
        })();
    </script>
    <script>
        // Ubah input kode menjadi 6 kotak: ketik otomatis pindah kotak, Backspace mundur,
        // tempel (paste) kode langsung terisi, dan formulir terkirim saat 6 karakter lengkap.
        (() => {
            const wadah = document.querySelector('[data-kotak-kode]');
            const asli = document.getElementById('kode');
            if (!wadah || !asli) return;
            const form = asli.form;
            const IZIN = /[A-HJ-NP-Z2-9]/;
            const kotak = [];
            const galat = document.querySelector('[data-galat-kode]');
            const tombol = document.querySelector('[data-tombol-cari]');

            for (let i = 0; i < 6; i++) {
                const k = document.createElement('input');
                k.type = 'text'; k.maxLength = 1; k.inputMode = 'text'; k.autocomplete = 'off';
                k.setAttribute('aria-label', `Karakter kode ke-${i + 1}`);
                k.className = 'h-14 w-full rounded-xl bg-white text-center font-mono text-2xl font-bold uppercase text-navy-900 ring-1 ring-garis focus:outline-none focus:ring-2 focus:ring-navy-900';
                wadah.appendChild(k);
                kotak.push(k);
            }

            const isi = (teks) => {
                const huruf = teks.toUpperCase().split('').filter((c) => IZIN.test(c)).slice(0, 6);
                kotak.forEach((k, i) => { k.value = huruf[i] ?? ''; });
                sinkron();
                (kotak[huruf.length] ?? kotak[5]).focus();
            };
            const sinkron = () => {
                asli.value = kotak.map((k) => k.value).join('');
                tombol.disabled = asli.value.length !== 6;
                if (asli.value.length === 6 && asli.value !== @js($kode ?? '')) form.requestSubmit();
            };

            kotak.forEach((k, i) => {
                k.addEventListener('input', () => {
                    const c = k.value.toUpperCase().slice(-1);
                    // Karakter yang tidak dipakai di kode (I, O, 0, 1, simbol) ditolak dengan pesan, bukan diam saja.
                    galat.classList.toggle('hidden', !c || IZIN.test(c));
                    k.value = IZIN.test(c) ? c : '';
                    if (k.value && kotak[i + 1]) kotak[i + 1].focus();
                    sinkron();
                });
                k.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !k.value && kotak[i - 1]) { kotak[i - 1].focus(); kotak[i - 1].value = ''; sinkron(); }
                });
                k.addEventListener('paste', (e) => { e.preventDefault(); isi(e.clipboardData.getData('text')); });
            });

            isi(asli.value);
            wadah.classList.replace('hidden', 'grid');
            tombol.classList.remove('hidden');
            asli.closest('[data-input-asli]').classList.add('hidden');
            if (!asli.value) kotak[0].focus();
        })();
    </script>
@endpush
