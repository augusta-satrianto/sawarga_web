@extends('layouts.app')

@section('konten')
    @php
        $r = $s->rincianPrioritas();
        $B = \App\Models\Surat::BOBOT;
        $panduan = \App\Models\Surat::PANDUAN;
        $src = ['default' => 'Nilai awal sistem', 'ai' => 'Dinilai AI', 'manual' => 'Dinilai pengurus RT'];
        $baris = [
            ['Urgensi', null, $r['urgensi'], $B['urgensi']],
            ['Dampak', null, $r['dampak'], $B['dampak']],
            ['Lama menunggu', $r['lama_hari'] . ' hari', $r['lama_nilai'], $B['lama']],
        ];
        $persen = fn ($x) => round($x * 100) . '%';
    @endphp
    <div class="wrap">
        <a class="lk back" href="{{ route('verifikasi.index') }}">← Kembali ke daftar</a>
        <div class="hd" style="margin-top:14px"><div><h1>Detail Pengajuan Surat</h1><p>Periksa data dan dokumen sebelum memberikan keputusan.</p></div></div>
        <div class="dg">
            <div>
                <div class="card">
                    <h3 class="h3">Informasi pengajuan</h3>
                    <div class="g2 fg">
                        <div class="fld"><small>Nama Warga</small><b>{{ $s->user->nama }}</b></div>
                        <div class="fld"><small>NIK</small><b>{{ $s->user->nik ?: '—' }}</b></div>
                        <div class="fld"><small>Jenis Surat</small><b>{{ $s->jenis }}</b></div>
                        <div class="fld"><small>Tanggal Pengajuan</small><b>{{ tgl($s->created_at, 'd F Y, H:i') }}</b></div>
                    </div>
                    <div class="fld"><small>Keperluan</small><b>{{ $s->keperluan }}</b></div>
                    <div class="fld"><small>Status saat ini</small><b><span class="tag {{ tag_warna($s->status) }}">{{ $s->status }}</span></b></div>
                </div>

                {{-- Rincian pembobotan prioritas (rumus di app/Models/Surat.php). --}}
                <div class="card" style="margin-top:18px">
                    <div class="ch"><h3 class="h3" style="margin:0">Prioritas</h3><span class="tag {{ prio_warna($r['prioritas']) }}">{{ $r['prioritas'] }}</span></div>
                    <p class="sub">{{ $src[$s->sumber_prioritas] ?? '' }}. Skor = Urgensi {{ $persen($B['urgensi']) }} + Dampak {{ $persen($B['dampak']) }} + Lama menunggu {{ $persen($B['lama']) }}.</p>
                    <div class="tw"><table class="bobot">
                        <thead><tr><th>KRITERIA</th><th>NILAI</th><th>BOBOT</th><th class="nr">SKOR</th></tr></thead>
                        <tbody>
                        @foreach ($baris as [$n, $ket, $v, $b])
                            <tr><td>{{ $n }}@if ($ket) <small class="mut">({{ $ket }})</small>@endif</td><td>{{ $v }} / 5</td><td>× {{ $persen($b) }}</td><td class="nr">{{ koma($v * $b) }}</td></tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr><td colspan="3">Skor akhir <small>(Tinggi ≥ 4,0 • Sedang 2,5–3,9 • Rendah &lt; 2,5)</small></td><td class="nr">{{ koma($r['skor']) }}</td></tr></tfoot>
                    </table></div>
                    @if ($s->alasan_prioritas)
                        <div class="alr {{ $s->sumber_prioritas === 'ai' ? 'b' : 'n' }}" style="margin-top:12px">@if ($s->sumber_prioritas === 'ai')<b>Alasan AI:</b> @endif{{ $s->alasan_prioritas }}</div>
                    @endif
                    <div class="prset">
                        <b>Ubah penilaian</b>
                        <div>
                            <form method="POST" action="{{ route('verifikasi.prioritas', $s) }}" class="prset-f">
                                @csrf
                                <label>Urgensi <select name="urgensi">@foreach ([5, 4, 3, 2, 1] as $n)<option value="{{ $n }}" @selected($n === $r['urgensi'])>{{ $n }}</option>@endforeach</select></label>
                                <label>Dampak <select name="dampak">@foreach ([5, 4, 3, 2, 1] as $n)<option value="{{ $n }}" @selected($n === $r['dampak'])>{{ $n }}</option>@endforeach</select></label>
                                <button class="btn">Simpan</button>
                            </form>
                            @if ($aiAktif)
                                <form method="POST" action="{{ route('verifikasi.prioritas-ai', $s) }}">
                                    @csrf
                                    <button class="btn" data-sibuk="Meminta rekomendasi AI…"><x-ikon n="trend" />Nilai ulang dengan AI</button>
                                </form>
                            @endif
                        </div>
                        <details class="pdx">
                            <summary>Panduan penilaian urgensi &amp; dampak</summary>
                            <div class="g2">
                                @foreach (['urgensi' => 'Urgensi: seberapa mendesak waktunya', 'dampak' => 'Dampak: akibat bagi warga jika terlambat'] as $k => $judul)
                                    <div><b>{{ $judul }}</b><ol class="pdn">@foreach ([5, 4, 3, 2, 1] as $n)<li><i>{{ $n }}</i>{{ $panduan[$k][$n] }}</li>@endforeach</ol></div>
                                @endforeach
                            </div>
                            <p class="sub">Lama menunggu dihitung otomatis dari tanggal pengajuan: 1 hari = 1, dan 5 hari atau lebih = 5. Berhenti dihitung saat surat disetujui atau ditolak.</p>
                        </details>
                    </div>
                </div>

                <div class="card" style="margin-top:18px">
                    <h3 class="h3">Dokumen persyaratan</h3>
                    <div class="g2 docs">
                        @forelse ($s->dokumen as $d)
                            <a class="doc" href="{{ route('dokumen', $d) }}" target="_blank" rel="noopener"><x-ikon n="doc" /><span><b>{{ $d->nama_asli }}</b><small>{{ $d->ukuran >= 1048576 ? koma($d->ukuran / 1048576) . ' MB' : max(1, round($d->ukuran / 1024)) . ' KB' }}</small></span><em><x-ikon n="eye" />Lihat</em></a>
                        @empty
                            <p class="sub">Tidak ada dokumen.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <form class="card" method="POST" action="{{ route('verifikasi.keputusan', $s) }}" novalidate>
                @csrf
                <h3 class="h3">Keputusan verifikasi</h3>
                <p class="sub">Berikan catatan jika perlu perbaikan atau ditolak.</p>
                <label for="vc">Catatan Pengurus</label>
                <textarea id="vc" name="catatan" rows="4" maxlength="1000" placeholder="Tulis catatan untuk warga...">{{ old('catatan', $s->catatan) }}</textarea>
                @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
                <button class="btn full ok" name="status" value="Siap Diunduh"><x-ikon n="chk" />Setujui Pengajuan</button>
                <button class="btn full" name="status" value="Perlu Perbaikan">Minta Perbaikan</button>
                <button class="btn full del" name="status" value="Ditolak">Tolak Pengajuan</button>
            </form>
        </div>
    </div>
@endsection
