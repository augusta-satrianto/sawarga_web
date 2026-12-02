<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="SaWarga 24 - Sistem Informasi Pelayanan Warga RT 24 / RW 03 Quanta 2 Kuningan.">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('judul') | SaWarga 24</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script>try { const t = localStorage.getItem('tema'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}</script>
</head>
<body>
<div class="login">
    <section class="hero">
        <div class="logo"><i><x-ikon n="home" /></i><div><b>SaWarga <em>24</em></b><small>Quanta 2 Kuningan • RT 24 / RW 03</small></div></div>
        <div><div class="bar"></div>@yield('hero')</div>
        <footer>© {{ date('Y') }} SaWarga 24 • Quanta 2 Kuningan</footer>
    </section>
    <section class="side">
        @yield('konten')
    </section>
</div>
@if (session('ok'))
    <div class="toast" role="status">{{ session('ok') }}</div>
@endif
<script src="{{ asset('js/ui.js') }}" defer></script>
</body>
</html>
