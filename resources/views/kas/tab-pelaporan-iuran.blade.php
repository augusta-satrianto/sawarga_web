@php use App\Http\Controllers\KasController; $perBulan = array_fill(1, 12, 0); @endphp
<div class="card">
    <div class="ch">
        <div><h3 style="margin:0">Pelaporan Iuran Warga {{ $tahun }}</h3><p class="sub">Tanda ✓ terisi otomatis dari pembayaran yang dicatat di Input Iuran.</p></div>
        <a class="lk2" href="{{ route('kas.csv', ['tab' => 'pelaporan-iuran', 'tahun' => $tahun]) }}"><x-ikon n="dl" />Unduh CSV</a>
    </div>
    @include('kas._filter', ['cari' => 'Cari rumah atau nama warga'])
    <div class="tw"><table class="kt grid12">
        <thead><tr><th class="no">NO</th><th class="st">RUMAH / NAMA</th>@foreach (KasController::BULAN as $b)<th class="m">{{ mb_strtoupper($b) }}</th>@endforeach<th class="nr">TOTAL DIBAYAR</th></tr></thead>
        <tbody>
        @forelse ($warga as $i => $w)
            @php $b = $bayar[$w->id] ?? []; @endphp
            <tr data-s="{{ mb_strtolower($w->no_rumah . ' ' . $w->nama) }}">
                <td class="no">{{ $i + 1 }}</td>
                <td class="st"><b>{{ $w->no_rumah }}</b><small>{{ $w->nama ?: '(kosong)' }}</small></td>
                @for ($m = 1; $m <= 12; $m++)
                    @php if (isset($b[$m])) $perBulan[$m]++; @endphp
                    <td class="m">@isset($b[$m])<i class="ck i" title="{{ rp($b[$m]) }}">✓</i>@endisset</td>
                @endfor
                <td class="nr"><b>{{ rp(array_sum($b)) }}</b></td>
            </tr>
        @empty
            <tr><td colspan="15" class="mut">Data Warga masih kosong.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><td></td><td class="st">Rumah lunas</td>@foreach ($perBulan as $n)<td class="m">{{ $n }}</td>@endforeach<td class="nr">{{ $warga->count() }} rumah</td></tr></tfoot>
    </table></div>
</div>
