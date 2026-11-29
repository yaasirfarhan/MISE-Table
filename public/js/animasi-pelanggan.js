// Animasi halaman pelanggan: konten muncul bergiliran saat masuk layar,
// dan angka keranjang "pop" saat bertambah. Hanya tampilan, tidak mengubah data.
(function () {
  'use strict';
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (!('IntersectionObserver' in window)) return;

  var main = document.querySelector('main');
  if (!main) return;

  // Yang dianimasikan: blok utama di <main> dan isi setiap grid (kartu menu, kartu favorit).
  // Elemen melayang (fixed) seperti bar keranjang dan toast dilewati.
  var daftar = [];
  function tambah(el, i) {
    if (el.nodeType !== 1 || el.matches('script, style, template, .fixed, [x-cloak]')) return;
    if (el.closest('.fixed')) return;
    el.style.setProperty('--i', Math.min(i, 8));
    el.classList.add('siap-muncul');
    daftar.push(el);
  }

  var grids = main.querySelectorAll('.grid');
  var dalamGrid = new Set();
  grids.forEach(function (g) {
    if (g.closest('.fixed') || g.children.length < 2) return;
    Array.prototype.forEach.call(g.children, function (anak, i) { dalamGrid.add(anak); tambah(anak, i % 4); });
  });
  // Blok tingkat atas lain (judul, form, ringkasan, dll.) muncul bergiliran.
  Array.prototype.forEach.call(main.children, function (blok, i) {
    if (dalamGrid.has(blok) || blok.querySelector('.siap-muncul')) return;
    tambah(blok, i);
  });

  var pengamat = new IntersectionObserver(function (entri) {
    entri.forEach(function (e) {
      if (!e.isIntersecting) return;
      e.target.classList.add('muncul');
      pengamat.unobserve(e.target);
    });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
  daftar.forEach(function (el) { pengamat.observe(el); });

  // Pengaman: apa pun yang belum muncul setelah 2,5 detik langsung ditampilkan.
  setTimeout(function () {
    daftar.forEach(function (el) {
      var r = el.getBoundingClientRect();
      if (r.top < window.innerHeight) el.classList.add('muncul');
    });
  }, 2500);

  // Angka keranjang "pop" setiap kali bertambah.
  document.querySelectorAll('.angka-keranjang').forEach(function (el) {
    var lama = el.textContent;
    new MutationObserver(function () {
      if (el.textContent === lama) return;
      if (parseInt(el.textContent, 10) > parseInt(lama, 10)) {
        el.classList.remove('pop'); void el.offsetWidth; el.classList.add('pop');
      }
      lama = el.textContent;
    }).observe(el, { childList: true, characterData: true, subtree: true });
  });
})();

// ---------- Animasi keranjang di beranda (dipanggil dari komponen Alpine 'beranda') ----------
// Memakai Web Animations API: foto menu terbang melengkung ke bar keranjang,
// partikel meletup dari tombol +, dan angka di tombol "− n +" bergulir.
window.MiseAnimasi = (function () {
  'use strict';
  var diam = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var warna = ['#f26a2e', '#fbbf24', '#1a2338', '#22c55e', '#fb7185'];

  function letupan(x, y) {
    for (var i = 0; i < 10; i++) {
      var p = document.createElement('i');
      p.className = 'pl-partikel';
      p.style.left = (x - 3) + 'px';
      p.style.top = (y - 3) + 'px';
      p.style.background = warna[i % warna.length];
      document.body.appendChild(p);
      var sudut = (Math.PI * 2 * i) / 10 + Math.random() * 0.5;
      var jarak = 22 + Math.random() * 22;
      p.animate([
        { transform: 'translate(0,0) scale(1)', opacity: 1 },
        { transform: 'translate(' + Math.cos(sudut) * jarak + 'px,' + Math.sin(sudut) * jarak + 'px) scale(.2)', opacity: 0 }
      ], { duration: 520 + Math.random() * 200, easing: 'cubic-bezier(.2,.8,.3,1)' }).onfinish = function () { this.effect.target.remove(); };
    }
  }

  function goyangBar() {
    var bar = document.querySelector('.bar-keranjang > div');
    if (!bar) return;
    bar.classList.remove('goyang'); void bar.offsetWidth; bar.classList.add('goyang');
  }

  function terbangKeKeranjang(tombol) {
    if (diam || !tombol || !tombol.animate) return;
    var a = tombol.getBoundingClientRect();
    letupan(a.left + a.width / 2, a.top + a.height / 2);

    var kartu = tombol.closest('article');
    var foto = kartu && kartu.querySelector('img');
    var asal = (foto || tombol).getBoundingClientRect();

    var terbang = foto ? foto.cloneNode() : document.createElement('div');
    terbang.className = 'pl-terbang';
    terbang.removeAttribute('loading');
    var ukuran = 64;
    terbang.style.width = ukuran + 'px';
    terbang.style.height = ukuran + 'px';
    terbang.style.left = (asal.left + asal.width / 2 - ukuran / 2) + 'px';
    terbang.style.top = (asal.top + asal.height / 2 - ukuran / 2) + 'px';
    if (!foto) terbang.style.background = '#f26a2e';
    document.body.appendChild(terbang);

    // Tunggu bar keranjang tampil (item pertama membuatnya muncul), baru hitung tujuan.
    requestAnimationFrame(function () {
      var bar = document.querySelector('.bar-keranjang > div');
      var t = bar && bar.getBoundingClientRect();
      var tx = t && t.width ? t.left + 40 : window.innerWidth / 2;
      var ty = t && t.width ? t.top + t.height / 2 : window.innerHeight - 40;
      var dx = tx - (asal.left + asal.width / 2);
      var dy = ty - (asal.top + asal.height / 2);
      var naik = Math.min(160, Math.abs(dy) * 0.5 + 60);

      terbang.animate([
        { transform: 'translate(0,0) scale(.6) rotate(0deg)', opacity: 0, offset: 0 },
        { transform: 'translate(0,-12px) scale(1.05) rotate(-6deg)', opacity: 1, offset: 0.15 },
        { transform: 'translate(' + dx * 0.45 + 'px,' + (dy * 0.45 - naik) + 'px) scale(.8) rotate(-18deg)', opacity: 1, offset: 0.5 },
        { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.18) rotate(10deg)', opacity: 0.4, offset: 1 }
      ], { duration: 850, easing: 'cubic-bezier(.45,0,.55,1)', fill: 'forwards' }).onfinish = function () {
        terbang.remove();
        goyangBar();
      };
    });
  }

  function gulirAngka(menuId, arah) {
    document.querySelectorAll('.stepper[data-menu="' + menuId + '"] .st-angka b').forEach(function (b) {
      b.classList.remove('naik', 'turun'); void b.offsetWidth;
      if (!diam) b.classList.add(arah === 'turun' ? 'turun' : 'naik');
    });
    if (arah === 'turun') goyangBar();
  }

  return { terbangKeKeranjang: terbangKeKeranjang, gulirAngka: gulirAngka };
})();

// ---------- Banner animasi beranda: memutar 3 adegan seperti video pendek ----------
(function () {
  'use strict';
  var hero = document.querySelector('[data-hero]');
  if (!hero) return;
  var tombol = hero.querySelectorAll('.hero-progres button');
  var durasi = 4200, ke = 1, waktu = null, mulai = 0, sisa = durasi;
  hero.style.setProperty('--durasi', durasi + 'ms');

  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    tombol.forEach(function (t) { t.classList.add('lewat'); });
    return;
  }

  // Ganti adegan: animasi CSS di dalam adegan diputar ulang dengan cara
  // melepas lalu memasang kembali elemennya (reflow).
  function tampilkan(n) {
    ke = n;
    hero.dataset.adegan = String(n);
    var adegan = hero.querySelector('.adegan-' + n);
    adegan.querySelectorAll('*').forEach(function (el) { el.style.animation = 'none'; });
    void adegan.offsetWidth;
    adegan.querySelectorAll('*').forEach(function (el) { el.style.animation = ''; });

    tombol.forEach(function (t, i) {
      t.classList.toggle('lewat', i + 1 < n);
      t.classList.remove('aktif');
      t.setAttribute('aria-selected', i + 1 === n ? 'true' : 'false');
    });
    var aktif = tombol[n - 1];
    void aktif.offsetWidth;
    aktif.classList.add('aktif');
    jadwal();
  }

  function jadwal(ms) {
    clearTimeout(waktu);
    sisa = ms || durasi;
    mulai = Date.now();
    waktu = setTimeout(function () { tampilkan(ke % 3 + 1); }, sisa);
  }

  tombol.forEach(function (t) {
    t.addEventListener('click', function () { hero.classList.remove('jeda'); tampilkan(parseInt(t.dataset.ke, 10)); });
  });

  // Berhenti sebentar saat disorot atau tab tidak terlihat, lalu MELANJUTKAN dari posisi
  // terakhir (tidak mengulang adegan dari awal, supaya tidak berkedip saat mouse lewat).
  function jeda() {
    if (hero.classList.contains('jeda')) return;
    hero.classList.add('jeda');
    clearTimeout(waktu);
    sisa = Math.max(300, sisa - (Date.now() - mulai));
  }
  function lanjut() {
    if (!hero.classList.contains('jeda')) return;
    hero.classList.remove('jeda');
    jadwal(sisa);
  }
  hero.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') jeda(); });
  hero.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') lanjut(); });
  document.addEventListener('visibilitychange', function () { document.hidden ? jeda() : lanjut(); });

  tampilkan(1);
})();
