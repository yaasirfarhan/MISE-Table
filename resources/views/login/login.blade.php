<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk Portal Staf · Mise Table</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <script src="{{ asset('js/login.js') }}" defer></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</head>
<body>
<main class="shell">

  <!-- Panel kiri -->
  <section class="brand-side" aria-label="Tentang Mise Table">
    <div class="brand-top">
      <div class="logo">
        <span class="logo-mark" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 9V6a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"/><path d="M3 9h18v3H3z"/><path d="M5 12v7M19 12v7M8 12v3M16 12v3"/></svg>
        </span>
        Mise Table
      </div>
      <span class="badge">Portal Staf</span>
    </div>

    <h2 class="headline">Satu meja, satu pesanan, bayar masing-masing.</h2>
    <p class="lead">Pesanan dari aplikasi dan pembeli langsung masuk ke satu antrean. Masak, tandai siap, lalu serahkan dengan pindai QR.</p>

    <div class="preview" aria-hidden="true">
      <div class="ghost two"></div><div class="ghost"></div>
      <div class="ticket">
        <div class="ticket-head">
          <span class="ticket-no">#42</span>
          <span class="pill"><i></i>Siap diambil</span>
        </div>
        <p class="ticket-meta">Nadia · 1× Coto Makassar · Lapak 3</p>
        <div class="steps">
          <div>Diterima</div><div>Dimasak</div><div class="now">Siap</div><div class="todo">Selesai</div>
        </div>
        <div class="pickup"><small>KODE AMBIL</small><b>H4TR9K</b></div>
      </div>
    </div>

    <p class="quote">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--orange)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 15h18l-1.5 4a2 2 0 0 1-1.9 1.4H6.4A2 2 0 0 1 4.5 19z"/><path d="M8 4c0 1.5 1.5 1.5 1.5 3S8 8.5 8 8.5M12 3c0 1.5 1.5 1.5 1.5 3S12 7.5 12 7.5M16 4c0 1.5 1.5 1.5 1.5 3S16 8.5 16 8.5"/></svg>
      “Mise en place — Semua siap pada tempatnya.”
    </p>
  </section>

  <!-- Panel kanan -->
  <section class="form-side">
    <form method="POST" action="{{ route('login') }}" novalidate
          x-data="loginForm({
            email: @js(old('email', '')),
            errors: { email: @js($errors->first('email')), password: @js($errors->first('password')) }
          })"
          x-on:submit="kirim($event)"
          x-on:pageshow.window="loading = false">
      @csrf
      <h1>Masuk Portal Staf</h1>
      <p class="sub">Khusus penjual lapak kuliner dan pengelola operasional kantin.</p>

      @if (session('error'))
        <div class="alert show" role="alert">{{ session('error') }}</div>
      @endif

      <label class="lbl" for="email">Email resmi / akun lapak</label>
      <div class="field" x-bind:class="{ 'error': errors.email }">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
        <input id="email" name="email" type="email" autocomplete="username" placeholder="nama.lapak@misetable.id" autofocus required
               x-model="email" x-on:input="errors.email = ''">
      </div>
      <p class="msg" x-text="errors.email"></p>

      <label class="lbl" for="password">Kata sandi</label>
      <div class="field" x-bind:class="{ 'error': errors.password }">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="12" r="3.5"/><path d="M11 12h10M18 12v3M15 12v2"/></svg>
        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required
               x-bind:type="tampil ? 'text' : 'password'" x-model="password" x-on:input="errors.password = ''">
        <button type="button" class="eye"
                x-on:click="tampil = !tampil"
                x-bind:aria-pressed="tampil"
                x-bind:aria-label="tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1a2338" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" x-show="!tampil"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#1a2338" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" x-show="tampil" x-cloak><path d="M3 3l18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
        </button>
      </div>
      <p class="msg" x-text="errors.password"></p>

      <label class="check">
        <input type="checkbox" name="remember" value="1" {{ old('remember', true) ? 'checked' : '' }}>
        Ingat sesi di tablet ini
      </label>

      <button class="btn" type="submit" x-bind:disabled="loading" x-bind:class="{ 'loading': loading }">
        <span class="spin" aria-hidden="true"></span>
        <span x-text="loading ? 'Memproses…' : 'Masuk ke Sistem'">Masuk ke Sistem</span>
        <svg class="arrow" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </button>

      <div class="info">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4b556b" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.8v.1"/></svg>
        <p>Akun penjual dibuat oleh pengelola kantin. Lupa kata sandi? Minta reset ke pengelola lewat menu Kelola lapak.</p>
      </div>
    </form>
  </section>
</main>
</body>
</html>