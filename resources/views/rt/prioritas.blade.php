@extends('layouts.app')

@section('konten')
    <div class="wrap">
        <div class="hd"><div><h1>Rekomendasi Prioritas Laporan</h1><p>Urutan rekomendasi pemeriksaan berdasarkan kriteria yang disepakati.</p></div></div>
        <div class="note"><x-ikon n="shield" /><div><b>Rekomendasi ini bersifat sebagai bantuan.</b><br>Pengurus RT tetap memeriksa laporan dan menentukan penanganan akhir. Aturan prioritas perlu disepakati bersama.</div></div>
        <div class="card">
            <div class="ch"><div><h3>Aturan penilaian sederhana</h3><p class="sub">Skala 1–5 • skor akhir = Urgensi 40% + Dampak 40% + Lama Menunggu 20%.{{ \App\Models\Laporan::aiAktif() ? ' Urgensi dan dampak laporan baru dinilai otomatis oleh AI, lalu bisa diubah pengurus RT.' : '' }}</p></div></div>
            <div class="th3"><div><small>TINGGI</small>Skor ≥ 4,0</div><div><small>SEDANG</small>Skor 2,5–3,9</div><div><small>RENDAH</small>Skor &lt; 2,5</div></div>
            <details class="pdx">
                <summary>Lihat aturan lengkap</summary>
                <p>Lama menunggu: 1 hari = 1, naik 1 poin per hari, maksimal 5.</p>
                <p class="sub">Rekomendasi hanya membantu. Pengurus RT tetap menentukan penanganan akhir.</p>
            </details>
        </div>
        <div class="card" style="margin-top:18px">
            <h3 style="margin:0">Urutan pemeriksaan laporan</h3>
            <p class="sub">Diurutkan dari rekomendasi tertinggi</p>
            <div class="tw"><table>
                <thead><tr><th>#</th><th>JUDUL LAPORAN</th><th>URGENSI</th><th>DAMPAK</th><th>LAMA MENUNGGU</th><th>SKOR</th><th>REKOMENDASI</th><th>ALASAN</th><th></th></tr></thead>
                <tbody>
                @forelse ($laporan as $i => $l)
                    @php $r = $l->rincianPrioritas(); @endphp
                    <tr>
                        <td><span class="num">{{ $i + 1 }}</span></td>
                        <td>{{ $l->judul }}</td>
                        <td><b>{{ $r['urgensi'] }}</b>/5</td>
                        <td><b>{{ $r['dampak'] }}</b>/5</td>
                        <td>{{ $r['lama_hari'] }} hari</td>
                        <td><b>{{ koma($r['skor']) }}</b></td>
                        <td><span class="tag {{ prio_warna($r['prioritas']) }}">{{ $r['prioritas'] }}</span></td>
                        <td class="cat">{{ $l->sumber_prioritas === 'ai' && $l->alasan_prioritas ? $l->alasan_prioritas : \App\Models\Laporan::ALASAN[$r['prioritas']] }}</td>
                        <td><a class="btn" href="{{ route('laporan.show', ['laporan' => $l->id, 'dari' => 'prioritas']) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">Tidak ada laporan aktif.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
@endsection
