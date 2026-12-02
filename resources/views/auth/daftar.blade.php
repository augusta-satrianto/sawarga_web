@extends('layouts.tamu')

@section('judul', 'Daftar Akun')

@section('hero')
    <h1>Mulai akses layanan warga dengan satu akun.</h1>
    <p>Daftarkan akun warga untuk mengakses layanan administrasi dan menyampaikan laporan secara online.</p>
@endsection

@section('konten')
    <form class="box" method="POST" action="{{ route('daftar') }}" novalidate>
        @csrf
        <a class="lk back" href="{{ route('login') }}">← Kembali ke login</a>
        <span class="sm" style="display:block;margin-top:14px">PENDAFTARAN WARGA</span>
        <h2 style="margin-bottom:6px">Buat akun baru</h2>
        <p class="sub" style="margin:0 0 6px">Isi data sesuai identitas Anda. Akun akan terdaftar sebagai Warga.</p>

        <div class="g2">
            <div><label for="gn">NIK</label><input id="gn" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" placeholder="16 digit NIK" autocomplete="off"></div>
            <div><label for="gk">No KK</label><input id="gk" name="no_kk" value="{{ old('no_kk') }}" inputmode="numeric" maxlength="16" placeholder="16 digit nomor Kartu Keluarga" autocomplete="off"></div>
        </div>
        <label for="gh">Hubungan dalam Kartu Keluarga</label>
        <select id="gh" name="hubungan">
            @foreach (\App\Models\Penduduk::HUBUNGAN as $h)<option @selected(old('hubungan', 'Kepala Keluarga') === $h)>{{ $h }}</option>@endforeach
        </select>
        <div class="g2">
            <div><label for="gm">Nama Lengkap</label><input id="gm" name="nama" value="{{ old('nama') }}" placeholder="Nama sesuai KTP" autocomplete="name"></div>
            <div><label for="gw">Nomor WhatsApp</label><input id="gw" name="wa" value="{{ old('wa') }}" inputmode="tel" placeholder="Contoh: 081234567890" autocomplete="tel"></div>
        </div>
        <label for="ga">Alamat</label>
        <input id="ga" name="alamat" value="{{ old('alamat') }}" placeholder="Nama jalan, nomor rumah, dan blok" autocomplete="street-address">
        <div class="g2">
            <div><label for="gu">Username</label><input id="gu" name="username" value="{{ old('username') }}" placeholder="Buat username" autocomplete="username"></div>
            <div><label for="gp">Password</label><input id="gp" name="password" type="password" placeholder="Minimal 6 karakter" autocomplete="new-password"></div>
            <div><label for="gc">Konfirmasi Password</label><input id="gc" name="password2" type="password" placeholder="Ulangi password" autocomplete="new-password"></div>
        </div>
        <label class="chk"><input type="checkbox" name="setuju" value="1" @checked(old('setuju'))><span>Saya menyatakan data yang diisi benar dan bersedia mengikuti ketentuan layanan SaWarga 24.</span></label>
        <div class="err" role="alert">{{ $errors->first('pesan') }}</div>
        <button class="btn p full" style="margin-top:6px">Daftar Akun <x-ikon n="arr" /></button>
        <div class="alt">Sudah punya akun? <a href="{{ route('login') }}">Login di sini</a></div>
    </form>
@endsection
