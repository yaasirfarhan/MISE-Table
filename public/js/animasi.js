// Animasi dashboard: urutan muncul (--i) dan angka yang berjalan naik.
// Tidak mengubah data, hanya tampilan. Dimatikan bila pengguna memilih
// "kurangi gerakan" di pengaturan sistemnya.
(function () {
  'use strict';

  var kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Beri nomor urut ke anak-anak setiap grup supaya muncul bergiliran.
  var grup = ['.lap-stat', '.lap-grid', '.stat', '.rk-stat', '.rk-dua', '.batang', '.jam-batang',
              '.tabel tbody', '.trx-tabel tbody', '.tumpuk'];
  grup.forEach(function (sel) {
    document.querySelectorAll(sel).forEach(function (el) {
      Array.prototype.forEach.call(el.children, function (anak, i) {
        anak.style.setProperty('--i', Math.min(i, 24));
        var batang = anak.querySelector('.tg, .ar i');
        if (batang) batang.style.setProperty('--i', Math.min(i, 24));
      });
    });
  });
  document.querySelectorAll('.baris-r, .mt').forEach(function (el, i) {
    var trek = el.querySelector('.trek i');
    if (trek) trek.style.setProperty('--i', i);
  });

  if (kurangiGerak) return;

  // Angka berjalan dari 0 ke nilai aslinya, format Indonesia (1.234.000).
  var target = document.querySelectorAll('.lk strong, .stat > .kartu b, .rk strong');
  target.forEach(function (el) {
    var node = Array.prototype.find.call(el.childNodes, function (n) {
      return n.nodeType === 3 && /\d/.test(n.nodeValue);
    });
    if (!node) return;
    var asli = node.nodeValue;
    var cocok = asli.match(/\d[\d.]*/);
    if (!cocok) return;
    var akhir = parseInt(cocok[0].replace(/\./g, ''), 10);
    if (!akhir || akhir < 2) return;

    var durasi = 1000, mulai = null;
    var depan = asli.slice(0, cocok.index), belakang = asli.slice(cocok.index + cocok[0].length);
    function langkah(t) {
      if (mulai === null) mulai = t;
      var p = Math.min(1, (t - mulai) / durasi);
      var e = 1 - Math.pow(1 - p, 3);
      node.nodeValue = depan + Math.round(akhir * e).toLocaleString('id-ID') + belakang;
      if (p < 1) requestAnimationFrame(langkah); else node.nodeValue = asli;
    }
    requestAnimationFrame(langkah);
  });
})();
