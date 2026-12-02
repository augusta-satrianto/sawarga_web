@php
    $user = auth()->user();
    // Menu sidebar per peran: [nama route, label, ikon, pola route yang membuat menu aktif].
    $menu = $user->isRt()
        ? [
            ['dashboard', 'Dashboard', 'home', 'dashboard'],
            ['penduduk.index', 'Data Warga', 'users', 'penduduk.*'],
            ['verifikasi.index', 'Verifikasi Surat', 'chk', 'verifikasi.*'],
            ['laporan.index', 'Laporan Masyarakat', 'msg', 'laporan.index|laporan.show'],
            ['laporan.prioritas', 'Prioritas Laporan', 'trend', 'laporan.prioritas'],
            ['kas.index', 'Kas Warga', 'wallet', 'kas.*'],
        ]
        : [
            ['dashboard', 'Dashboard', 'home', 'dashboard'],
            ['surat.create', 'Pengajuan Surat', 'doc', 'surat.create'],
            ['surat.index', 'Status Surat', 'hist', 'surat.index|surat.show'],
            ['laporan.create', 'Buat Laporan', 'plus', 'laporan.create'],
            ['laporan.saya', 'Laporan Saya', 'msg', 'laporan.saya'],
        ];
    $aktif = request()->routeIs('laporan.show') && request('dari') === 'prioritas'
        ? $menu[4]
        : (collect($menu)->first(fn ($m) => request()->routeIs(...explode('|', $m[3]))) ?? $menu[0]);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('judul', $aktif[1]) | SaWarga 24</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    {{-- Terapkan tema tersimpan sebelum halaman digambar, supaya tidak berkedip. --}}
    <script>try { const t = localStorage.getItem('tema'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}</script>
</head>
<body>
<div class="app">
    <aside id="sd">
        <div class="logo"><i><x-ikon n="home" /></i><div><b>SaWarga <em>24</em></b><small>Quanta 2 Kuningan • RT 24 / RW 03</small></div></div>
        <nav>
            <h6>{{ $user->isRt() ? 'MENU PENGURUS' : 'MENU WARGA' }}</h6>
            @foreach ($menu as $m)
                <a href="{{ route($m[0]) }}" class="{{ $m === $aktif ? 'on' : '' }}"><x-ikon :n="$m[2]" />{{ $m[1] }}</a>
            @endforeach
        </nav>
        <div class="me">
            <i>{{ $user->inisial() }}</i>
            <div><b>{{ $user->nama }}</b><small>{{ $user->isRt() ? 'Pengurus RT' : 'Warga' }}</small></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="out" title="Logout" aria-label="Logout"><x-ikon n="out" /></button>
            </form>
        </div>
    </aside>
    <main>
        <header class="top">
            <button class="mt" id="mt" type="button" aria-label="Buka menu"><x-ikon n="menu" /></button>
            <i><x-ikon :n="$aktif[2]" /></i>
            <div><b>@yield('judul', $aktif[1])</b><small>RT 24 • Quanta 2 Kuningan</small></div>
            <button class="tg" id="tg" type="button" aria-label="Ganti tema"><x-ikon n="moon" /></button>
        </header>
        <div class="pg">
            @yield('konten')
        </div>
    </main>
</div>

@if (session('ok'))
    <div class="toast" role="status">{{ session('ok') }}</div>
@endif
@if ($errors->has('pesan'))
    <div class="toast err-t" role="alert">{{ $errors->first('pesan') }}</div>
@endif

<script src="{{ asset('js/ui.js') }}" defer></script>
</body>
</html>
