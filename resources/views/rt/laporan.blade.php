@extends('layouts.app')

@section('konten')
    <div class="wrap">
        <div class="hd"><div><h1>Laporan Masyarakat</h1><p>Pantau dan perbarui tindak lanjut laporan dari warga.</p></div></div>
        <form class="fil" method="GET" action="{{ route('laporan.index') }}">
            <div class="sx"><x-ikon n="search" /><input name="q" value="{{ $q }}" placeholder="Cari judul laporan..." aria-label="Cari laporan"></div>
            <select name="status" aria-label="Filter status" data-auto-kirim>
                @foreach (['' => 'Semua status', 'Sedang Diproses' => 'Sedang Diproses', 'Selesai' => 'Selesai'] as $v => $t)
                    <option value="{{ $v }}" @selected($v === $status)>{{ $t }}</option>
                @endforeach
            </select>
        </form>
        <div class="card">
            <h3 style="margin:0">Semua laporan</h3>
            <p class="sub">{{ $laporan->count() }} laporan masyarakat</p>
            <div class="tw"><table>
                <thead><tr><th>JUDUL LAPORAN</th><th>PELAPOR</th><th>TANGGAL</th><th>STATUS</th><th>PRIORITAS</th><th></th></tr></thead>
                <tbody>
                @forelse ($laporan as $l)
                    @php $p = $l->rincianPrioritas()['prioritas']; @endphp
                    <tr>
                        <td>{{ $l->judul }}</td>
                        <td>{{ $l->user->nama }}</td>
                        <td>{{ tgl($l->created_at) }}</td>
                        <td><span class="tag {{ tag_warna($l->status) }}">{{ $l->status }}</span></td>
                        <td><span class="tag {{ prio_warna($p) }}" title="{{ $l->alasan_prioritas }}">{{ $p }}</span></td>
                        <td><a class="btn" href="{{ route('laporan.show', $l) }}"><x-ikon n="eye" />Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Laporan tidak ditemukan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
@endsection
