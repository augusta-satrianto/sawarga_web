@extends('layouts.app')

@section('konten')
    @php $wa = link_wa('Halo Pengurus RT 24, saya ingin menghubungi pengurus.'); @endphp
    <div class="hd">
        <div><h1>Selamat datang, {{ strtok(auth()->user()->nama, ' ') }}</h1><p>Pantau surat dan laporan Anda.</p></div>
        <div>
            <a class="btn p" href="{{ route('surat.create') }}"><x-ikon n="doc" />Ajukan Surat</a>
            <a class="btn" href="{{ route('laporan.create') }}"><x-ikon n="plus" />Buat Laporan</a>
        </div>
    </div>
    <div class="grid">
        <div class="card stat"><div><span>Total Pengajuan</span><strong>{{ $jumlahSurat }}</strong><small>Seluruh pengajuan surat Anda</small></div><div class="ic"><x-ikon n="doc" /></div></div>
        <div class="card stat"><div><span>Laporan Terkirim</span><strong>{{ $jumlahLaporan }}</strong><small>{{ $laporanSelesai }} laporan telah selesai</small></div><div class="ic g"><x-ikon n="plus" /></div></div>
    </div>
    <div class="card info">
        <div class="ic"><x-ikon n="bell" /></div>
        <div>
            <span class="sm">INFORMASI WARGA</span>
            <h3>Tetap terhubung dengan lingkungan Quanta 2 Kuningan</h3>
            <p>Pantau pengumuman kegiatan, jadwal kerja bakti, keamanan, dan layanan administrasi RT melalui dashboard ini.</p>
        </div>
        <div class="kon">
            <div><small>Kontak layanan</small><b>Pengurus RT 24</b></div>
            @if ($wa)
                <a class="btn" href="{{ $wa }}" target="_blank" rel="noopener"><x-ikon n="wa" />Hubungi via WhatsApp</a>
            @else
                <button class="btn" type="button" disabled title="Nomor WhatsApp pengurus RT belum diisi"><x-ikon n="wa" />Hubungi via WhatsApp</button>
            @endif
        </div>
    </div>
@endsection
