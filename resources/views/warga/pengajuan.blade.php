@extends('layouts.app')

@section('konten')
    @php $u = auth()->user(); $max = \App\Http\Controllers\SuratController::UPLOAD_MAX_FILE; @endphp
    <div class="wrap">
        <div class="hd"><div><h1>Pengajuan Surat Online</h1><p>Lengkapi data dan dokumen persyaratan pengajuan.</p></div></div>
        <form class="card" method="POST" action="{{ route('surat.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <h3 style="margin:0">Formulir pengajuan</h3>
            <p class="sub">Data pemohon terisi otomatis sesuai akun warga.</p>
            <hr>
            <div class="g2">
                <div>
                    <label for="fj">Jenis Surat *</label>
                    <select id="fj" name="jenis">
                        @foreach ($jenis as $j)
                            <option @selected(old('jenis', $pilih) === $j)>{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label for="fn">NIK Pemohon</label><input id="fn" value="{{ $u->nik ?: '—' }}" readonly></div>
                <div><label for="fm">Nama Lengkap</label><input id="fm" value="{{ $u->nama }}" readonly></div>
                <div><label for="ft">No. WhatsApp</label><input id="ft" value="{{ $u->wa ?: '—' }}" readonly></div>
            </div>
            <label for="fk">Keperluan Pengajuan *</label>
            <textarea id="fk" name="keperluan" rows="4" maxlength="1000" placeholder="Contoh: keperluan administrasi pembukaan rekening bank.">{{ old('keperluan') }}</textarea>
            <label>Dokumen Persyaratan *</label>
            <label class="drop" for="fd">
                <div class="ic" style="width:44px;height:44px;background:var(--card);border:1px solid var(--line)"><x-ikon n="up" /></div>
                <div class="dt"><b>Unggah KTP, Kartu Keluarga, dan dokumen lain</b><small data-file-info>Bisa lebih dari 1 file (maks. {{ $max }}). PDF, JPG, atau PNG, maks. 5 MB per file.</small></div>
                <span class="btn sm">Pilih file</span>
                <input type="file" id="fd" name="dokumen[]" hidden multiple accept=".pdf,.jpg,.jpeg,.png" data-max="{{ $max }}">
            </label>
            <ul class="files" data-file-list="fd"></ul>
            @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
            <hr>
            <div class="rt"><button class="btn p"><x-ikon n="arr" />Kirim Pengajuan</button></div>
        </form>
    </div>
@endsection
