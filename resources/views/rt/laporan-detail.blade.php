@extends('layouts.app')

@section('judul', 'Detail Laporan')

@section('konten')
    @php
        $r = $l->rincianPrioritas();
        $p = $r['prioritas'];
        $done = $l->status === 'Selesai' ? 5 : 3;
        $steps = ['Laporan masuk', 'Penilaian kriteria', 'Rekomendasi tampil', 'Pemeriksaan pengurus', 'Penanganan akhir'];
        $src = ['default' => 'Nilai awal sistem', 'ai' => 'Dinilai AI', 'manual' => 'Dinilai pengurus RT'];
        $B = \App\Models\Surat::BOBOT;
        $panduan = \App\Models\Laporan::PANDUAN;
    @endphp
    <div class="wrap">
        @if ($dariPrioritas)
            <a class="lk back" href="{{ route('laporan.prioritas') }}">← Kembali ke Prioritas Laporan</a>
        @else
            <a class="lk back" href="{{ route('laporan.index') }}">← Kembali ke Laporan Masyarakat</a>
        @endif
        <div class="hd" style="margin-top:14px">
            <div><h1>{{ $l->judul }}</h1><p>{{ $l->no_laporan ?: 'LAP' }} • Dilaporkan {{ tgl($l->created_at) }}</p></div>
            <div><span class="tag {{ tag_warna($l->status) }}">{{ $l->status }}</span></div>
        </div>
        <div class="dg">
            <div>
                <div class="card">
                    <h3 class="h3">Isi laporan</h3>
                    <div class="g2 fg">
                        <div class="fld"><small>Pelapor</small><b>{{ $l->user->nama }}</b></div>
                        <div class="fld"><small>Lokasi</small><b>{{ $l->lokasi ?: '—' }}</b></div>
                    </div>
                    <div class="fld"><small>Deskripsi</small><b>{{ $l->deskripsi }}</b></div>
                    @if ($l->foto)
                        <a class="btn" href="{{ route('laporan.foto', $l) }}" target="_blank" rel="noopener" style="margin-top:14px"><x-ikon n="eye" />Lihat foto pendukung</a>
                    @endif
                    @if ($l->catatan)
                        <div class="fld"><small>Catatan penanganan terakhir</small><b>{{ $l->catatan }}@if ($l->penangan) <small style="color:var(--mut)">— {{ $l->penangan->nama }}</small>@endif</b></div>
                    @endif
                </div>
                <div class="card" style="margin-top:18px">
                    <h3 class="h3">Alur rekomendasi</h3>
                    <div class="tw"><div class="flow" style="min-width:560px">
                        @foreach ($steps as $i => $t)
                            <div class="st"><i class="{{ $i < $done ? '' : 'off' }}">{{ $i + 1 }}</i>@if ($i < 4)<u></u>@endif<span>{{ $t }}</span></div>
                        @endforeach
                    </div></div>
                </div>
            </div>
            <div>
                <div class="card">
                    <div class="ch"><h3 class="h3">Hasil rekomendasi</h3><span class="tag {{ prio_warna($p) }}">Prioritas {{ $p }}</span></div>
                    <div class="mini">
                        <div><small>Urgensi</small><b>{{ $r['urgensi'] }}/5</b></div>
                        <div><small>Dampak</small><b>{{ $r['dampak'] }}/5</b></div>
                        <div><small>Menunggu</small><b>{{ $r['lama_hari'] }} hari</b></div>
                    </div>
                    <p class="sub" style="margin:10px 0 0">{{ $src[$l->sumber_prioritas] ?? '' }}. Skor = {{ $r['urgensi'] }}×40% + {{ $r['dampak'] }}×40% + {{ $r['lama_nilai'] }}×20% = <b>{{ koma($r['skor']) }}</b></p>
                    @if ($l->sumber_prioritas === 'ai' && $l->alasan_prioritas)
                        <div class="alr b" style="margin-top:10px"><b>Alasan AI:</b> {{ $l->alasan_prioritas }}</div>
                    @else
                        <div class="alr {{ prio_warna($p) ?: 'n' }}" style="margin-top:10px">{{ $l->alasan_prioritas ?: \App\Models\Laporan::ALASAN[$p] }}</div>
                    @endif
                    @if ($aiAktif)
                        <form method="POST" action="{{ route('laporan.prioritas-ai', $l) }}" style="margin-top:12px">
                            @csrf
                            @if ($dariPrioritas)<input type="hidden" name="dari" value="prioritas">@endif
                            <button class="btn full" data-sibuk="Meminta rekomendasi AI…"><x-ikon n="trend" />Nilai ulang dengan AI</button>
                        </form>
                    @endif
                    <details class="pdx">
                        <summary>Panduan penilaian urgensi &amp; dampak</summary>
                        @foreach (['urgensi' => 'Urgensi: seberapa mendesak harus ditangani', 'dampak' => 'Dampak: seberapa banyak warga terganggu'] as $k => $judul)
                            <div style="margin-top:10px"><b>{{ $judul }}</b><ol class="pdn">@foreach ([5, 4, 3, 2, 1] as $n)<li><i>{{ $n }}</i>{{ $panduan[$k][$n] }}</li>@endforeach</ol></div>
                        @endforeach
                        <p class="sub">Lama menunggu dihitung otomatis: 1 hari = 1, dan 5 hari atau lebih = 5. Berhenti dihitung saat laporan selesai.</p>
                    </details>
                </div>
                <form class="card" method="POST" action="{{ route('laporan.tindak', $l) }}" style="margin-top:18px" novalidate>
                    @csrf
                    @if ($dariPrioritas)<input type="hidden" name="dari" value="prioritas">@endif
                    <h3 class="h3">Tindak lanjut pengurus</h3>
                    <label for="rs" style="margin-top:0">Perbarui Status</label>
                    <select id="rs" name="status">
                        @foreach (\App\Models\Laporan::STATUS as $v)<option @selected($v === old('status', $l->status))>{{ $v }}</option>@endforeach
                    </select>
                    <div class="g2">
                        <div><label for="ru">Urgensi (1–5)</label><select id="ru" name="urgensi">@foreach ([1, 2, 3, 4, 5] as $v)<option @selected($v == old('urgensi', $l->urgensi))>{{ $v }}</option>@endforeach</select></div>
                        <div><label for="rm">Dampak (1–5)</label><select id="rm" name="dampak">@foreach ([1, 2, 3, 4, 5] as $v)<option @selected($v == old('dampak', $l->dampak))>{{ $v }}</option>@endforeach</select></div>
                    </div>
                    <label for="rp">Catatan Penanganan</label>
                    <textarea id="rp" name="catatan" rows="4" maxlength="500" placeholder="Tulis rencana atau hasil penanganan...">{{ old('catatan') }}</textarea>
                    @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
                    <button class="btn p full">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
@endsection
