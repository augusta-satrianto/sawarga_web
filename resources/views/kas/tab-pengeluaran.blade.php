@php use App\Http\Controllers\KasController; @endphp
<div class="card">
    <div class="ch">
        <div><h3 style="margin:0">Pengeluaran Kas RT</h3><p class="sub">{{ $pengeluaran->count() }} pengeluaran di {{ $bulan ? KasController::NAMA_BULAN[$bulan] . ' ' : '' }}{{ $tahun }}{{ $kategori ? ' • ' . $kategori : '' }}.</p></div>
        <a class="lk2" href="{{ route('kas.csv', ['tab' => 'pengeluaran', 'tahun' => $tahun]) }}"><x-ikon n="dl" />Unduh CSV</a>
    </div>
    @include('kas._filter', ['cari' => 'Cari uraian, peruntukan, atau penerima', 'pakaiBulan' => true, 'pakaiKategori' => true])
    <div class="tw"><table class="kt">
        <thead><tr><th>TANGGAL</th><th>KATEGORI</th><th>PERUNTUKAN</th><th>URAIAN PENGELUARAN</th><th class="nr">NOMINAL</th><th>DIBAYARKAN KEPADA</th><th></th></tr></thead>
        <tbody>
        @forelse ($pengeluaran as $x)
            <tr data-s="{{ mb_strtolower(implode(' ', [$x->kategori, $x->peruntukan, $x->uraian, $x->dibayar_kepada])) }}">
                <td>{{ tgl($x->tanggal, 'd M Y') }}</td>
                <td><span class="tag">{{ $x->kategori }}</span></td>
                <td>{{ $x->peruntukan ?: '—' }}</td>
                <td>{{ $x->uraian }}</td>
                <td class="nr dn"><b>{{ rp($x->nominal) }}</b></td>
                <td class="mut wr">{{ $x->dibayar_kepada }}</td>
                <td class="ka">
                    <a class="ib" href="{{ route('kas.index', ['tab' => 'pengeluaran', 'tahun' => $tahun, 'ubah' => $x->id]) }}" title="Ubah" aria-label="Ubah"><x-ikon n="pen" /></a>
                    <form method="POST" action="{{ route('kas.pengeluaran.destroy', $x) }}" data-konfirmasi="Hapus pengeluaran {{ $x->uraian }} sebesar {{ rp($x->nominal) }}? Tindakan ini tidak dapat dibatalkan.">
                        @csrf @method('DELETE')
                        <button class="ib r" title="Hapus" aria-label="Hapus"><x-ikon n="trash" /></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="mut">Belum ada pengeluaran.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><td colspan="4">TOTAL</td><td class="nr dn">{{ rp($pengeluaran->sum('nominal')) }}</td><td colspan="2"></td></tr></tfoot>
    </table></div>
</div>
