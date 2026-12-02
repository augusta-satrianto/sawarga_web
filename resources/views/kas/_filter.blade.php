{{-- Baris pencarian (langsung, tanpa memuat ulang) + filter bulan/kategori (dikirim ke server). --}}
@php use App\Http\Controllers\KasController; @endphp
<form class="kbar" method="GET" action="{{ route('kas.index', ['tab' => $tab]) }}">
    <input type="hidden" name="tahun" value="{{ $tahun }}">
    <div class="kq"><x-ikon n="search" /><input type="search" placeholder="{{ $cari }}" aria-label="{{ $cari }}" data-cari></div>
    @if ($pakaiBulan ?? false)
        <select name="bulan" aria-label="Filter bulan" data-auto-kirim>
            <option value="">Semua bulan</option>
            @foreach (KasController::NAMA_BULAN as $m => $n)<option value="{{ $m }}" @selected($bulan === $m)>{{ $n }}</option>@endforeach
        </select>
    @endif
    @if ($pakaiKategori ?? false)
        <select name="kategori" aria-label="Filter kategori" data-auto-kirim>
            <option value="">Semua kategori</option>
            @foreach (\App\Models\KasPengeluaran::KATEGORI as $k)<option @selected($kategori === $k)>{{ $k }}</option>@endforeach
        </select>
    @endif
</form>
