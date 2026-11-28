<style>
    .ks { max-width: 460px; margin: 8px 0 40px; font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif; color: #040C1E; }
    .ks h1 { margin: 0; font-size: 28px; font-weight: 700; letter-spacing: -0.03em; }
    .ks .ket { margin: 4px 0 20px; color: #545E76; font-size: 14px; }
    .ks form { display: flex; flex-direction: column; gap: 16px; background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 1px 1px rgba(0,0,0,.05); }
    .ks label { display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 600; color: #545E76; }
    .ks input { height: 44px; border-radius: 10px; border: 1px solid #C6C6CD; background: #FAF9F6; padding: 0 14px; font: inherit; font-size: 15px; color: #040C1E; }
    .ks input:focus { outline: 2px solid #E95D29; outline-offset: 1px; }
    .ks .err { color: #BA1A1A; font-size: 12px; font-weight: 600; }
    .ks .ok { margin-bottom: 16px; border-radius: 12px; background: #ecfdf5; color: #065f46; padding: 12px 16px; font-size: 14px; font-weight: 600; }
    .ks button { height: 48px; border: 0; border-radius: 999px; background: #040C1E; color: #FAF9F6; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; }
</style>

<div class="ks">
    <h1>Ganti kata sandi</h1>
    <p class="ket">Gunakan minimal 8 karakter. Setelah diganti, masuk berikutnya memakai kata sandi baru.</p>

    @if (session('sandi_berhasil'))
        <div class="ok" role="status">{{ session('sandi_berhasil') }}</div>
    @endif

    <form method="POST" action="{{ route('akun.sandi.ubah') }}">
        @csrf
        @method('PUT')

        <label>Kata sandi lama
            <input type="password" name="sandi_lama" autocomplete="current-password" required>
            @error('sandi_lama') <span class="err">{{ $message }}</span> @enderror
        </label>
        <label>Kata sandi baru
            <input type="password" name="password" autocomplete="new-password" minlength="8" required>
            @error('password') <span class="err">{{ $message }}</span> @enderror
        </label>
        <label>Ulangi kata sandi baru
            <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
        </label>

        <button type="submit">Simpan kata sandi</button>
    </form>
</div>
