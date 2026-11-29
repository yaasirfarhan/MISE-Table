{{-- [MAGFIRAH · Tugas 2 · M-01] Layout dasar halaman pelanggan (M-01 sampai M-09). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- [MAGFIRAH] Token CSRF untuk fetch (tombol tambah ke keranjang) --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul') · Mise Table</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- [MAGFIRAH] Alpine lewat CDN, versi sama dengan halaman login --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <style>[x-cloak] { display: none !important; }</style>
    <link rel="stylesheet" href="{{ asset('css/animasi-pelanggan.css') }}">
    <script defer src="{{ asset('js/animasi-pelanggan.js') }}"></script>
</head>
<body class="bg-latar font-sans text-navy-900 antialiased">
    @yield('header')

    <main class="mx-auto max-w-5xl px-4 pb-32">
        @yield('konten')
    </main>

    @stack('scripts')
</body>
</html>