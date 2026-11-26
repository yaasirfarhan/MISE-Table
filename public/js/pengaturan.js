document.addEventListener('alpine:init', () => {
  Alpine.data('pengaturan', (cfg) => ({
    awal: cfg.awal,
    form: { ...cfg.isi },
    kirim: false,   // cegah klik ganda

    // jumlah bidang yang berbeda dari nilai tersimpan
    get berubah() {
      return Object.keys(this.awal).filter((k) => this.form[k] !== this.awal[k]).length;
    },
    ubahBatas(n) {
      this.form.batas = Math.min(30, Math.max(5, Number(this.form.batas) + n));
    },
    batal() {
      this.form = { ...this.awal };
    },
  }));
});
