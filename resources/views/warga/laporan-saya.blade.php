@extends('layouts.app')

@section('konten')
    <div class="wrap">
        <div class="hd">
            <div><h1>Laporan Saya</h1><p>Pantau status dan tindak lanjut laporan yang pernah Anda kirim.</p></div>
            <div><a class="btn p" href="{{ route('laporan.create') }}"><x-ikon n="plus" />Buat Laporan Baru</a></div>
        </div>
        <div class="card">
            <h3 style="margin:0">Riwayat laporan</h3>
            <p class="sub">{{ $laporan->count() }} laporan yang pernah Anda kirim</p>
            <div class="tw"><table>
                <thead><tr><th>JUDUL</th><th>TANGGAL</th><th>STATUS</th><th>PEMBARUAN</th></tr></thead>
                <tbody>
                @forelse ($laporan as $l)
                    <tr>
                        <td>{{ $l->judul }}@if ($l->foto) <a class="lk" href="{{ route('laporan.foto', $l) }}" target="_blank" rel="noopener">(foto)</a>@endif</td>
                        <td>{{ tgl($l->created_at) }}</td>
                        <td><span class="tag {{ tag_warna($l->status) }}">{{ $l->status }}</span></td>
                        <td class="cat">{{ $l->pembaruan() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">Belum ada laporan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card wa" style="margin-top:22px">
            <div><h3>Laporan belum dikonfirmasi atau terlalu lama diproses?</h3><p>Hubungi Ketua RT dengan pesan yang sudah dilengkapi informasi laporan Anda.</p></div>
            @if ($wa)
                <a class="btn" href="{{ $wa }}" target="_blank" rel="noopener"><x-ikon n="wa" />Hubungi via WhatsApp</a>
            @else
                <button class="btn" type="button" disabled title="Nomor WhatsApp pengurus RT belum diisi"><x-ikon n="wa" />Hubungi via WhatsApp</button>
            @endif
        </div>
    </div>
@endsection
