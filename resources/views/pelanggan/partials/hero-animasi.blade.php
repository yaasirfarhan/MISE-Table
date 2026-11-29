{{-- Banner animasi beranda: ringkasan cara kerja Mise Table dalam 3 adegan yang berputar
     seperti video pendek (Pilih menu → Bayar bareng → Ambil di lapak).
     Murni tampilan: CSS di public/css/animasi-pelanggan.css, pengatur adegan di animasi-pelanggan.js. --}}
<section class="hero" data-hero aria-label="Cara kerja Mise Table" data-adegan="1">
    <div class="hero-teks">
        <p class="hero-label"><span class="hero-logo" aria-hidden="true">M</span> Mise Table · cara pakainya</p>

        <div class="hero-judul" aria-live="polite">
            <div class="hero-slide" data-ke="1">
                <h2>Pilih menu <em>dari mejamu</em></h2>
                <p>Semua lapak dalam satu daftar. Tidak perlu antre di depan lapak.</p>
            </div>
            <div class="hero-slide" data-ke="2">
                <h2>Bayar bareng, <em>dibagi otomatis</em></h2>
                <p>Buat grup, pesan bersama, tagihan langsung dibagi per orang lewat QRIS.</p>
            </div>
            <div class="hero-slide" data-ke="3">
                <h2>Ambil saat <em>sudah siap</em></h2>
                <p>Pantau status pesanan, lalu tunjukkan QR ke penjual saat mengambil.</p>
            </div>
        </div>

        <div class="hero-progres" role="tablist" aria-label="Pilih adegan">
            <button type="button" data-ke="1" role="tab" aria-label="Pilih menu"><i></i></button>
            <button type="button" data-ke="2" role="tab" aria-label="Bayar bareng"><i></i></button>
            <button type="button" data-ke="3" role="tab" aria-label="Ambil pesanan"><i></i></button>
        </div>
    </div>

    <div class="hero-panggung" aria-hidden="true">
        {{-- Adegan 1: HP dengan daftar menu, jari mengetuk +, item terbang ke keranjang --}}
        <div class="adegan adegan-1">
            <div class="hp">
                <div class="hp-atas"></div>
                <div class="hp-baris b1"><i class="f o"></i><span><b></b><s></s></span><u>+</u></div>
                <div class="hp-baris b2"><i class="f k"></i><span><b></b><s></s></span><u class="tekan">+</u></div>
                <div class="hp-baris b3"><i class="f h"></i><span><b></b><s></s></span><u>+</u></div>
                <div class="hp-bar"><span>1 item</span><em></em></div>
            </div>
            <span class="jari"></span>
            <span class="bola"></span>
            <span class="keranjang"><svg viewBox="0 0 24 24"><path d="M3 4h2l2.4 11h11L21 8H6.2"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/></svg><b>1</b></span>
        </div>

        {{-- Adegan 2: total tagihan dibagi ke tiga teman --}}
        <div class="adegan adegan-2">
            <div class="total"><small>Total grup</small><b>Rp 45.000</b></div>
            <svg class="garis" viewBox="0 0 240 70" preserveAspectRatio="none"><path d="M120 0 C120 35 40 30 40 70"/><path d="M120 0 L120 70"/><path d="M120 0 C120 35 200 30 200 70"/></svg>
            <div class="orang o1"><span>A</span><b>15rb</b></div>
            <div class="orang o2"><span>D</span><b>15rb</b></div>
            <div class="orang o3"><span>Y</span><b>15rb</b></div>
            <div class="qris"><i></i><i></i><i></i><i></i><em>✓</em></div>
        </div>

        {{-- Adegan 3: tiket pesanan berubah jadi "Siap diambil", lonceng berbunyi --}}
        <div class="adegan adegan-3">
            <div class="tiket">
                <small>Antrean</small>
                <b>#12</b>
                <span class="status"><em class="masak">Dimasak…</em><em class="siap">Siap diambil</em></span>
            </div>
            <span class="lonceng-h"><svg viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg></span>
            <span class="kertas k1"></span><span class="kertas k2"></span><span class="kertas k3"></span>
            <span class="kertas k4"></span><span class="kertas k5"></span><span class="kertas k6"></span>
        </div>
    </div>
</section>
