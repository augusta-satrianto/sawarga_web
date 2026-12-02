@php use App\Http\Controllers\KasController; @endphp
<div class="card">
    <div class="ch">
        <div><h3 style="margin:0">Input Pembayaran Iuran</h3><p class="sub">{{ $iuran->count() }} pembayaran tercatat di {{ $bulan ? KasController::NAMA_BULAN[$bulan] . ' ' : '' }}{{ $tahun }}. Setiap pembayaran per rumah otomatis memberi ceklis di Pelaporan Iuran.</p></div>
        <a class="lk2" href="{{ route('kas.csv', ['tab' => 'input-iuran', 'tahun' => $tahun]) }}"><x-ikon n="dl" />Unduh CSV</a>
    </div>
    @include('kas._filter', ['cari' => 'Cari rumah, nama, atau catatan', 'pakaiBulan' => true])
    <div class="tw"><table class="kt">
        <thead><tr><th>TANGGAL</th><th>BLOK / NO. RUMAH</th><th>NAMA WARGA</th><th>BULAN DIBAYAR</th><th class="nr">TOTAL BAYAR</th><th>METODE</th><th>CATATAN</th><th></th></tr></thead>
        <tbody>
        @forelse ($iuran as $x)
            <tr data-s="{{ mb_strtolower(implode(' ', [$x->warga?->no_rumah, $x->warga?->nama, $x->uraian, $x->catatan])) }}">
                <td>{{ tgl($x->tanggal, 'd M Y') }}</td>
                <td>@if ($x->warga)<b>{{ $x->warga->no_rumah }}</b>@else<span class="tag">Gabungan</span>@endif</td>
                <td>{{ $x->warga?->nama ?? $x->uraian ?? '—' }}</td>
                <td>{!! $x->bulan->count() ? e(KasController::rentangBulan($x->bulan)) : '<span class="mut">—</span>' !!}</td>
                <td class="nr"><b>{{ rp($x->total) }}</b></td>
                <td>{{ $x->metode }}</td>
                <td class="mut wr">{{ $x->catatan }}</td>
                <td class="ka">
                    <form method="POST" action="{{ route('kas.iuran.destroy', $x) }}" data-konfirmasi="Hapus pembayaran {{ $x->warga ? $x->warga->no_rumah . ' ' . $x->warga->nama : $x->uraian }} sebesar {{ rp($x->total) }}?{{ $x->bulan->count() ? ' Ceklis bulan tersebut di Pelaporan Iuran ikut terhapus.' : '' }} Tindakan ini tidak dapat dibatalkan.">
                        @csrf @method('DELETE')
                        <button class="ib r" title="Hapus" aria-label="Hapus"><x-ikon n="trash" /></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="mut">Belum ada pembayaran.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><td colspan="4">TOTAL</td><td class="nr">{{ rp($iuran->sum('total')) }}</td><td colspan="3"></td></tr></tfoot>
    </table></div>
</div>
