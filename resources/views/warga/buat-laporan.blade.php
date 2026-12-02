@extends('layouts.app')

@section('judul', 'Laporan Masyarakat')

@section('konten')
    <div class="wrap">
        <div class="hd"><div><h1>Laporan Masyarakat</h1><p>Sampaikan masalah lingkungan atau layanan di wilayah RT.</p></div></div>
        <form class="card form" method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <h3 style="margin:0">Buat laporan baru</h3>
            <p class="sub">Jelaskan masalah secara singkat dan jelas.</p>
            <label for="rt">Judul Laporan *</label>
            <input id="rt" name="judul" value="{{ old('judul') }}" maxlength="150" placeholder="Contoh: Lampu jalan mati">
            <label for="rl">Lokasi</label>
            <input id="rl" name="lokasi" value="{{ old('lokasi') }}" maxlength="150" placeholder="Contoh: Depan pos ronda Blok C">
            <label for="rd">Deskripsi Laporan *</label>
            <textarea id="rd" name="deskripsi" rows="4" maxlength="3000" placeholder="Jelaskan lokasi, kondisi, dan dampaknya...">{{ old('deskripsi') }}</textarea>
            <div style="margin-top:16px">
                <label class="drop" for="rf" style="margin:0">
                    <div class="ic" style="width:44px;height:44px;background:var(--card);border:1px solid var(--line)"><x-ikon n="up" /></div>
                    <div class="dt"><b>Tambahkan foto pendukung</b><small data-file-info>JPG atau PNG, maksimal 5 MB</small></div>
                    <input type="file" id="rf" name="foto" hidden accept=".jpg,.jpeg,.png">
                </label>
            </div>
            @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
            <div class="rt" style="margin-top:16px"><button class="btn p"><x-ikon n="arr" />Kirim Laporan</button></div>
        </form>
    </div>
@endsection
