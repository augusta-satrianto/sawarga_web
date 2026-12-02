@extends('layouts.app')

@section('konten')
    <div class="hd"><div><h1>Dashboard Pengurus RT</h1><p>Ringkasan pelayanan dan aktivitas warga hari ini.</p></div></div>
    <div class="grid">
        <div class="card stat"><div><span>Jumlah Warga</span><strong>{{ $jumlahWarga }}</strong><small>{{ $jumlahKk }} kepala keluarga</small></div><div class="ic"><x-ikon n="users" /></div></div>
        <div class="card stat"><div><span>Pengajuan Surat</span><strong>{{ $jumlahSurat }}</strong><small>{{ $menunggu->count() }} perlu diverifikasi</small></div><div class="ic o"><x-ikon n="doc" /></div></div>
        <div class="card stat"><div><span>Laporan Masyarakat</span><strong>{{ $jumlahLaporan }}</strong><small>{{ $jumlahAktif }} sedang diproses</small></div><div class="ic s"><x-ikon n="msg" /></div></div>
    </div>
    <div class="two">
        <div class="card">
            <div class="ch"><h3>Perlu diverifikasi</h3><a class="lk" href="{{ route('verifikasi.index') }}">Lihat semua</a></div>
            <div class="tw"><table>
                <thead><tr><th>NAMA WARGA</th><th>JENIS SURAT</th><th>DIAJUKAN</th><th>PRIORITAS</th></tr></thead>
                <tbody>
                @forelse ($menunggu->take(3) as $s)
                    @php $p = $s->rincianPrioritas()['prioritas']; @endphp
                    <tr>
                        <td><a href="{{ route('verifikasi.show', $s) }}">{{ $s->user->nama }}</a></td>
                        <td>{{ $s->jenis }}</td>
                        <td>{{ $s->created_at->isToday() ? 'Hari ini' : ($s->created_at->isYesterday() ? 'Kemarin' : tgl($s->created_at)) }}</td>
                        <td><span class="tag {{ prio_warna($p) }}">{{ $p }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Tidak ada pengajuan yang menunggu.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="ch"><div><h3>Prioritas laporan</h3><small style="color:var(--mut)">{{ $jumlahAktif }} laporan aktif</small></div><x-ikon n="trend" /></div>
            @foreach (['Tinggi' => '#e11d48', 'Sedang' => '#f59e0b', 'Rendah' => '#8a99b3'] as $k => $warna)
                <div class="pr"><div><span>{{ $k }}</span><b>{{ $perPrioritas[$k] }}</b></div><i><u style="width:{{ $jumlahAktif ? $perPrioritas[$k] / $jumlahAktif * 100 : 0 }}%;background:{{ $warna }}"></u></i></div>
            @endforeach
            <a class="btn full" href="{{ route('laporan.prioritas') }}">Lihat rekomendasi</a>
        </div>
    </div>
@endsection
