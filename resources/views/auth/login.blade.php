@extends('layouts.tamu')

@section('judul', 'Login')

@section('hero')
    <h1>Pelayanan warga yang lebih tertata, transparan, dan mudah.</h1>
    <p>Kelola pengajuan surat, data warga, dan laporan masyarakat dalam satu sistem sederhana.</p>
@endsection

@section('konten')
    <form class="box" method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <span class="sm">SELAMAT DATANG</span>
        <h2>Masuk ke akun Anda</h2>
        @php $peran = old('role', 'warga'); @endphp
        <div class="tabs" role="radiogroup" aria-label="Masuk sebagai">
            <label><input type="radio" name="role" value="warga" @checked($peran === 'warga')>Warga</label>
            <label><input type="radio" name="role" value="rt" @checked($peran === 'rt')>Pengurus RT</label>
        </div>
        <label for="u">Username</label>
        <input id="u" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" autofocus>
        <label for="p">Password</label>
        <input id="p" name="password" type="password" placeholder="Masukkan password" autocomplete="current-password">
        <div class="err" role="alert">{{ $errors->first('pesan') }}</div>
        <button class="btn p full" style="margin-top:8px">Login <x-ikon n="arr" /></button>
        <div class="alt">Belum punya akun? <a href="{{ route('daftar') }}">Daftar sekarang</a></div>
    </form>
@endsection
