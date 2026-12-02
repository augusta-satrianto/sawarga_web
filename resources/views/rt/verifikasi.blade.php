@extends('layouts.app')

@section('konten')
    @php $src = ['default' => 'Nilai awal sistem', 'ai' => 'Dinilai AI', 'manual' => 'Dinilai pengurus RT']; @endphp
    <div class="wrap">
        <div class="hd"><div><h1>Verifikasi Pengajuan Surat</h1><p>Periksa pengajuan surat yang masuk dari warga.</p></div></div>
        <div class="card">
            <h3 style="margin:0">Daftar pengajuan</h3>
            <p class="sub">{{ $menunggu }} pengajuan menunggu diperiksa • yang menunggu diurutkan dari prioritas tertinggi</p>
            <div class="tw"><table>
                <thead><tr><th>NO. PENGAJUAN</th><th>NAMA WARGA</th><th>JENIS SURAT</th><th>TANGGAL</th><th>STATUS</th><th>PRIORITAS</th><th></th></tr></thead>
                <tbody>
                @forelse ($surat as $s)
                    @php $p = $s->rincianPrioritas()['prioritas']; @endphp
                    <tr>
                        <td class="mono">{{ $s->no_pengajuan ?: '—' }}</td>
                        <td>{{ $s->user->nama }}</td>
                        <td>{{ $s->jenis }}</td>
                        <td>{{ tgl($s->created_at) }}</td>
                        <td><span class="tag {{ tag_warna($s->status) }}">{{ $s->status }}</span></td>
                        <td><span class="tag {{ prio_warna($p) }}" title="{{ $s->alasan_prioritas ?: $src[$s->sumber_prioritas] ?? '' }}">{{ $p }}{{ $s->sumber_prioritas === 'ai' ? ' • AI' : '' }}</span></td>
                        <td><a class="btn" href="{{ route('verifikasi.show', $s) }}"><x-ikon n="eye" />Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">Belum ada pengajuan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
@endsection
