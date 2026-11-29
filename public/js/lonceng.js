// Lonceng notifikasi: tutup saat klik di luar, dan perbarui isinya tiap 30 detik.
(function () {
  'use strict';
  var el = document.querySelector('[data-lonceng]');
  if (!el) return;

  document.addEventListener('click', function (e) { if (el.open && !el.contains(e.target)) el.open = false; });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') el.open = false; });

  setInterval(function () {
    if (el.open || document.hidden) return; // jangan ganti isi saat sedang dibaca
    fetch(el.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' })
      .then(function (r) { return r.ok ? r.text() : null; })
      .then(function (html) { if (html && !el.open) el.innerHTML = html; })
      .catch(function () {});
  }, 30000);
})();
