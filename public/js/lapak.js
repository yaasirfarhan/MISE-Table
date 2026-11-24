document.addEventListener('alpine:init', () => {
  Alpine.data('kelolaLapak', (cfg) => ({
    q: '',
    tab: 'semua',           // semua | buka | perlu
    modal: cfg.buka,        // terbuka lagi otomatis jika validasi server gagal
    kirim: false,           // cegah klik ganda
    baseUrl: cfg.baseUrl,
    form: Object.assign(
      { id: '', nomor: '', nama: '', nama_penjual: '', email: '' },
      Object.fromEntries(Object.entries(cfg.form).map(([k, v]) => [k, v ?? '']))
    ),

    get aksi() { return this.form.id ? `${this.baseUrl}/${this.form.id}` : this.baseUrl; },
    get tampil() { return [...this.$refs.badan.rows].filter((r) => this.cocok(r)).length; },

    // Pencarian & filter di browser (data hanya <= 12 lapak)
    cocok(el) {
      const d = el.dataset, t = this.q.trim().toLowerCase();
      return (!t || d.cari.includes(t))
        && (this.tab === 'semua' || (this.tab === 'buka' && d.buka === '1') || (this.tab === 'perlu' && d.perlu === '1'));
    },

    baru() {
      this.form = { id: '', nomor: '', nama: '', nama_penjual: '', email: '' };
      this.buka();
    },
    ubah(data) {
      this.form = Object.assign({ id: '', nomor: '', nama: '', nama_penjual: '', email: '' }, data);
      this.buka();
    },
    buka() {
      this.kirim = false;
      this.modal = true;
      this.$nextTick(() => this.$refs.nomor.focus());
    },
  }));
});
