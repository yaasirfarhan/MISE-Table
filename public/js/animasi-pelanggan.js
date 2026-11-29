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
