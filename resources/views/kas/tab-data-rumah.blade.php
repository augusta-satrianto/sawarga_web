<div class="card">
    <div class="ch">
        <div><h3 style="margin:0">Data Warga</h3><p class="sub">{{ $warga->count() }} rumah. Data ini menjadi pilihan rumah saat mencatat iuran.</p></div>
        <a class="lk2" href="{{ route('kas.csv', ['tab' => 'data-rumah', 'tahun' => $tahun]) }}"><x-ikon n="dl" />Unduh CSV</a>
    </div>
    @include('kas._filter', ['cari' => 'Cari rumah, nama, atau keterangan'])
    <div class="tw"><table class="kt">
        <thead><tr><th class="no">NO</th><th>BLOK / NO. RUMAH</th><th>NAMA WARGA</th><th class="nr">NOMINAL IURAN</th><th>KETERANGAN</th><th></th></tr></thead>
        <tbody>
        @forelse ($warga as $i => $w)
            <tr data-s="{{ mb_strtolower(implode(' ', [$w->no_rumah, $w->nama, $w->keterangan])) }}">
                <td class="no">{{ $i + 1 }}</td>
                <td><b>{{ $w->no_rumah }}</b></td>
                <td>{{ $w->nama ?: '—' }}</td>
                <td class="nr">{{ rp($w->nominal_iuran) }}</td>
                <td>@if ($w->keterangan)<span class="tag {{ $w->keterangan === 'Rumah Kosong' ? '' : ($w->keterangan === 'Ada' ? 'g' : 'b') }}">{{ $w->keterangan }}</span>@endif</td>
                <td class="ka">
                    <a class="ib" href="{{ route('kas.index', ['tab' => 'data-rumah', 'tahun' => $tahun, 'ubah' => $w->id]) }}" title="Ubah" aria-label="Ubah"><x-ikon n="pen" /></a>
                    <form method="POST" action="{{ route('kas.rumah.destroy', $w) }}" data-konfirmasi="Hapus rumah {{ $w->no_rumah }} {{ $w->nama }}? Tindakan ini tidak dapat dibatalkan.">
                        @csrf @method('DELETE')
                        <button class="ib r" title="Hapus" aria-label="Hapus"><x-ikon n="trash" /></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="mut">Belum ada data rumah.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
