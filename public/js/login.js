document.addEventListener('alpine:init', () => {
  Alpine.data('loginForm', (awal = {}) => ({
    email: awal.email ?? '',
    password: '',
    tampil: false,   // tampilkan kata sandi?
    loading: false,  // cegah klik ganda
    errors: { email: '', password: '', ...(awal.errors ?? {}) },

    kirim(e) {
      this.errors = { email: '', password: '' };

      if (!this.email.trim()) {
        this.errors.email = 'Email wajib diisi.';
      } else if (!/^\S+@\S+\.\S+$/.test(this.email)) {
        this.errors.email = 'Format email belum benar.';
      }
      if (!this.password) {
        this.errors.password = 'Kata sandi wajib diisi.';
      }

      if (this.errors.email || this.errors.password) {
        e.preventDefault();
        return;
      }

      // Form valid: kunci tombol, lalu biarkan form terkirim ke server
      this.loading = true;
    },
  }));
});
