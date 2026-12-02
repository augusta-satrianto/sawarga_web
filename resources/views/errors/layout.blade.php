<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('judul') | SaWarga 24</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script>try { const t = localStorage.getItem('tema'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}</script>
</head>
<body>
    <div class="galat">
        <div class="card">
            <span class="sm">KODE @yield('kode')</span>
            <h1>@yield('judul')</h1>
            <p>@yield('pesan')</p>
            <a class="btn p" href="{{ url('/') }}">Kembali ke beranda</a>
        </div>
    </div>
</body>
</html>
