@extends('layouts.app')

@section('judul', $s->status === 'Siap Diunduh' ? 'Preview Surat' : ($s->status === 'Ditolak' ? 'Pengajuan Ditolak' : 'Detail Surat'))

@section('konten')
    @if ($s->status === 'Siap Diunduh')
        {{-- Preview: isi sama dengan PDF (resources/views/surat-pdf.blade.php). --}}
        <div class="wrap">
            <div class="hd">
                <div><h1>Preview {{ $s->jenis }}</h1><p>Periksa surat sebelum mengunduh dokumen resmi.</p></div>
                <div><a class="btn" href="{{ route('surat.index') }}">Kembali</a><a class="btn p" href="{{ route('surat.pdf', $s) }}"><x-ikon n="doc" />Download PDF</a></div>
            </div>
            <div class="card"><div class="sheet">
                <div class="kop"><b>RUKUN TETANGGA 24</b><b>RUKUN WARGA 03, KELURAHAN SUKAMAJU</b><small>Kecamatan Sukasari, Kota Bandung</small></div>
                <div class="jd"><b>{{ mb_strtoupper($s->jenis) }}</b><span>Nomor: {{ $s->nomorSurat() }}</span></div>
                <p>Yang bertanda tangan di bawah ini, Ketua RT 24 RW 03 Kelurahan Sukamaju, menerangkan bahwa:</p>
                <dl class="sd">
                    <dt>Nama</dt><dd>: {{ $s->user->nama }}</dd>
                    <dt>NIK</dt><dd>: {{ $s->user->nik ?: '—' }}</dd>
                    <dt>Alamat</dt><dd>: {{ $s->user->alamat ?: '—' }}, RT 24/RW 03</dd>
                    <dt>Keperluan</dt><dd>: {{ $s->keperluan }}</dd>
                </dl>
                <p>{{ str_contains($s->jenis, 'Usaha') ? 'Benar merupakan warga kami dan memiliki usaha sebagaimana tersebut di atas.' : 'Benar merupakan warga kami dan berdomisili di wilayah RT 24 RW 03 sebagaimana tersebut di atas.' }} Surat ini dibuat untuk digunakan sebagaimana mestinya.</p>
                <div class="ttd"><span>Bandung, {{ tgl($s->diverifikasi_pada ?? $s->created_at) }}<br>Ketua RT 24</span><i class="ttd-kosong"></i><u>{{ $s->verifikator?->nama ?? 'Ketua RT 24' }}</u></div>
            </div></div>
        </div>

    @elseif ($s->status === 'Ditolak')
        @php
            $wa = link_wa('Halo Ketua RT 24, saya ' . auth()->user()->nama . '. Mohon arahan terkait pengajuan ' . $s->jenis . ' (' . $s->no_pengajuan . ') yang belum dapat disetujui.');
        @endphp
        <div class="wrap">
            <div class="hd">
                <div><h1>Pengajuan Belum Dapat Disetujui</h1><p>Tinjau alasan penolakan dan langkah yang dapat dilakukan.</p></div>
                <div><a class="btn" href="{{ route('surat.index') }}">Kembali</a></div>
            </div>
            <div class="card tk">
                <div class="tkh"><div class="ic r"><x-ikon n="doc" /></div><div><span class="tag r">Ditolak</span><h3>{{ $s->jenis }}</h3><small class="mono">{{ $s->no_pengajuan }} • {{ tgl($s->created_at) }}</small></div></div>
                <div class="alr r full"><b>Alasan penolakan</b><p>{{ $s->catatan }}</p></div>
                <h3 class="h3">Yang dapat Anda lakukan</h3>
                <ol class="todo">
                    @foreach (['Siapkan surat keterangan domisili yang masih berlaku.', 'Pastikan data alamat pada formulir sesuai dengan dokumen.', 'Ajukan ulang atau konfirmasi terlebih dahulu kepada Ketua RT.'] as $i => $t)
                        <li><i>{{ $i + 1 }}</i>{{ $t }}</li>
                    @endforeach
                </ol>
                <hr>
                <div class="row">
                    <a class="btn p" href="{{ route('surat.create', ['jenis' => $s->jenis]) }}"><x-ikon n="plus" />Ajukan Ulang</a>
                    @if ($wa)
                        <a class="btn" href="{{ $wa }}" target="_blank" rel="noopener"><x-ikon n="wa" />Hubungi Ketua RT</a>
                    @endif
                </div>
            </div>
        </div>

    @else
        @php
            $wait = str_contains($s->status, 'Menunggu');
            $done = $wait ? 1 : 3;
            $steps = [
                ['Pengajuan diterima', tgl($s->created_at, 'd F Y, H.i')],
                ['Data berhasil diverifikasi', $s->diverifikasi_pada ? tgl($s->diverifikasi_pada, 'd F Y, H.i') : 'Diperiksa oleh pengurus RT'],
                ['Surat sedang disusun pengurus', 'Estimasi selesai 2–3 hari kerja'],
                ['Siap diunduh', 'Menunggu proses selesai'],
            ];
            $max = \App\Http\Controllers\SuratController::UPLOAD_MAX_FILE;
        @endphp
        <div class="wrap">
            <div class="hd">
                <div><h1>Detail {{ $s->jenis }}</h1><p>Pantau tahapan pengajuan dan estimasi penyelesaian surat.</p></div>
                <div><a class="btn" href="{{ route('surat.index') }}">Kembali</a></div>
            </div>
            <div class="dg2">
                <div class="card">
                    <div class="ch"><div class="fld"><small>NOMOR PENGAJUAN</small><b class="mono">{{ $s->no_pengajuan }}</b></div><span class="tag {{ tag_warna($s->status) }}">{{ $s->status }}</span></div>
                    <hr>
                    <h3 class="h3">Perkembangan pengajuan</h3>
                    <div class="tl">
                        @foreach ($steps as $i => [$t, $d])
                            <div class="it"><i class="{{ $i < $done ? '' : 'off' }}">@if ($i < $done)<x-ikon n="chk" />@else{{ $i + 1 }}@endif</i><div><b>{{ $t }}</b><small>{{ $d }}</small></div></div>
                        @endforeach
                    </div>
                </div>
                <div class="card">
                    <h3 class="h3">Ringkasan surat</h3>
                    <div class="fld"><small>Nama pemohon</small><b>{{ $s->user->nama }}</b></div>
                    <div class="fld"><small>Jenis surat</small><b>{{ $s->jenis }}</b></div>
                    <div class="fld"><small>Tanggal pengajuan</small><b>{{ tgl($s->created_at) }}</b></div>
                    <div class="fld"><small>Keperluan</small><b>{{ $s->keperluan }}</b></div>
                    @if ($s->status === 'Perlu Perbaikan')
                        <div class="alr w"><b>Catatan pengurus:</b> {{ $s->catatan }}</div>
                        <form method="POST" action="{{ route('surat.perbaikan', $s) }}" enctype="multipart/form-data">
                            @csrf
                            <label class="btn p full"><x-ikon n="up" />Unggah ulang dokumen
                                <input type="file" name="dokumen[]" hidden multiple accept=".pdf,.jpg,.jpeg,.png" data-max="{{ $max }}" data-auto-kirim>
                            </label>
                        </form>
                    @else
                        <div class="alr b">Anda akan menerima notifikasi saat surat sudah dapat diunduh.</div>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endsection
