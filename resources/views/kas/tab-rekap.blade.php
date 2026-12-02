@php use App\Http\Controllers\KasController; @endphp
<div class="card">
    <div class="ch">
        <div><h3 style="margin:0">Rekap Keuangan RT {{ $tahun }}</h3><p class="sub">Pemasukan, pengeluaran, selisih, dan saldo kumulatif per bulan.</p></div>
        <a class="lk2" href="{{ route('kas.csv', ['tab' => 'rekap', 'tahun' => $tahun]) }}"><x-ikon n="dl" />Unduh CSV</a>
    </div>
    <div class="tw"><table class="kt">
        <thead><tr><th>BULAN</th><th class="nr">PEMASUKAN IURAN</th><th class="nr">PENGELUARAN</th><th class="nr">SELISIH BULANAN</th><th class="nr">SALDO KUMULATIF</th></tr></thead>
        <tbody>
        @if ($saldoAwal)
            <tr class="sa"><td colspan="4">Saldo awal (sisa kas sebelum {{ $tahun }})</td><td class="nr"><b>{{ rp($saldoAwal) }}</b></td></tr>
        @endif
        @foreach ($rekap as $m => $x)
            <tr>
                <td><b>{{ KasController::NAMA_BULAN[$m] }}</b></td>
                <td class="nr up">{{ rp($x['masuk']) }}</td>
                <td class="nr dn">{{ rp($x['keluar']) }}</td>
                <td class="nr {{ $x['selisih'] < 0 ? 'dn' : '' }}">{{ rp($x['selisih']) }}</td>
                <td class="nr"><b>{{ rp($x['saldo']) }}</b></td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td>TOTAL TAHUN</td><td class="nr up">{{ rp($totalMasuk) }}</td><td class="nr dn">{{ rp($totalKeluar) }}</td><td class="nr">{{ rp($totalMasuk - $totalKeluar) }}</td><td class="nr">{{ rp($rekap[12]['saldo']) }}</td></tr></tfoot>
    </table></div>
</div>
