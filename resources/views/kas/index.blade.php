@extends('layouts.app')

@php
    use App\Http\Controllers\KasController;
    $TAB = KasController::TAB;
    // Pertahankan tahun laporan saat berpindah tab.
    $urlTab = fn ($t, $extra = []) => route('kas.index', array_filter(['tab' => $t === 'rekap' ? null : $t, 'tahun' => $tahun] + $extra));
    $tombol = [
        'input-iuran' => 'Catat Iuran',
        'pengeluaran' => 'Tambah Pengeluaran',
        'data-rumah' => 'Tambah Rumah',
    ];
@endphp

@section('konten')
    <div class="wrap">
        <div class="hd">
            <div><h1>Kas Warga</h1><p>Laporan keuangan RT: iuran warga, pengeluaran, dan saldo kas.</p></div>
            <div class="kh2">
                <form method="GET" action="{{ $urlTab($tab) }}">
                    <label class="kth">Tahun laporan
                        <select name="tahun" data-auto-kirim>
                            @foreach ($tahunList as $t)<option @selected($t === $tahun)>{{ $t }}</option>@endforeach
                        </select>
                    </label>
                </form>
                @isset($tombol[$tab])
                    <a class="btn p" href="{{ $urlTab($tab, ['tambah' => 1]) }}"><x-ikon n="plus" />{{ $tombol[$tab] }}</a>
                @endisset
            </div>
        </div>

        <div class="grid3">
            <div class="card stat kc bl"><div><span>Saldo Kas Saat Ini</span><strong>{{ rp($saldoTotal) }}</strong><small>Total pemasukan dikurangi pengeluaran</small></div><div class="ic"><x-ikon n="wallet" /></div></div>
            <div class="card stat kc g"><div><span>Pemasukan {{ $tahun }}</span><strong>{{ rp($totalMasuk) }}</strong><small>Dari Input Iuran</small></div><div class="ic g"><x-ikon n="arrup" /></div></div>
            <div class="card stat kc r"><div><span>Pengeluaran {{ $tahun }}</span><strong>{{ rp($totalKeluar) }}</strong><small>Dari sheet Pengeluaran</small></div><div class="ic r"><x-ikon n="arrdn" /></div></div>
        </div>

        {{-- Sengaja <div>, bukan <nav>: gaya "nav" di CSS khusus untuk menu sidebar. --}}
        <div class="tabs2 ktabs" role="navigation" aria-label="Bagian Kas Warga">
            @foreach ($TAB as $k => $t)
                <a class="tb {{ $tab === $k ? 'on' : '' }}" href="{{ $urlTab($k) }}" @if ($tab === $k) aria-current="page" @endif>{{ $t }}</a>
            @endforeach
        </div>

        @if ($form)
            @include('kas.form-' . $tab)
        @endif

        @include('kas.tab-' . $tab)
    </div>
@endsection
