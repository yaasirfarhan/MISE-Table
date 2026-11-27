{{-- [DANI · Tugas 3 · M-02/M-06] Komponen Alpine 'dataDiri': isi nama/email dari perangkat
     (kunci localStorage sama dengan keranjang solo) dan cegah tombol ditekan dua kali. --}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('dataDiri', (awal) => ({
            nama: awal.nama,
            email: awal.email,
            kirim: false,

            init() {
                try {
                    const d = JSON.parse(localStorage.getItem('mise.dataPemesan') || 'null');
                    if (d) {
                        if (!this.nama) this.nama = d.nama || '';
                        if (!this.email) this.email = d.email || '';
                    }
                } catch (e) {}
                // Tombol "kembali" browser: buka kunci tombol lagi.
                window.addEventListener('pageshow', () => { this.kirim = false; });
            },

            simpan(e) {
                if (this.kirim) { e.preventDefault(); return; }
                this.kirim = true;
                try {
                    localStorage.setItem('mise.dataPemesan', JSON.stringify({ nama: this.nama, email: this.email }));
                } catch (err) {}
            },
        }));

        // Tombol salin/bagikan di halaman undangan.
        Alpine.data('salinUndangan', (kode, tautan) => ({
            disalin: '',
            bisaBagi: !!navigator.share,

            async salin(teks, tanda) {
                try {
                    await navigator.clipboard.writeText(teks);
                } catch (e) {
                    // Cadangan untuk browser tanpa izin clipboard
                    const t = document.createElement('textarea');
                    t.value = teks; document.body.appendChild(t); t.select();
                    try { document.execCommand('copy'); } catch (err) {}
                    t.remove();
                }
                this.disalin = tanda;
                setTimeout(() => { this.disalin = ''; }, 2000);
            },

            bagi() {
                navigator.share({ title: 'Gabung grup Mise Table', text: 'Kode grup: ' + kode, url: tautan }).catch(() => {});
            },
        }));
    });
</script>
