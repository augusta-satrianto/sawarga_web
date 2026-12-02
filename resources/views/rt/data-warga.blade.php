@extends('layouts.app')

@section('konten')
    <div class="wrap">
        <div class="hd">
            <div><h1>Manajemen Data Warga</h1><p>Kelola data penduduk yang terdaftar di wilayah RT 24.</p></div>
            <div><a class="btn p" href="{{ route('penduduk.index', ['tambah' => 1]) }}"><x-ikon n="plus" />Tambah Warga</a></div>
        </div>

        @if ($form)
            @php $baru = ! $form->exists; @endphp
            <form class="card wp" method="POST" action="{{ $baru ? route('penduduk.store') : route('penduduk.update', $form) }}" novalidate>
                @csrf
                @unless ($baru) @method('PUT') @endunless
                <div class="ch">
                    <div><span class="sm">{{ $baru ? 'TAMBAH DATA WARGA' : 'EDIT DATA WARGA' }}</span><h3>{{ $baru ? 'Warga baru' : $form->nama }}</h3><p class="sub">{{ $baru ? 'Isi data warga baru lalu simpan.' : 'Perbarui data lalu simpan perubahan.' }}</p></div>
                    <a class="lk" href="{{ route('penduduk.index') }}">Tutup</a>
                </div>
                <div class="g2">
                    <div><label for="wn">NIK</label><input id="wn" name="nik" value="{{ old('nik', $form->nik) }}" inputmode="numeric" maxlength="16" autofocus></div>
                    <div><label for="wm">Nama Lengkap</label><input id="wm" name="nama" maxlength="100" value="{{ old('nama', $form->nama) }}"></div>
                    <div><label for="wr">Alamat</label><input id="wr" name="alamat" maxlength="255" value="{{ old('alamat', $form->alamat) }}"></div>
                    <div><label for="wh">Hubungan Keluarga</label><select id="wh" name="hubungan">
                        @foreach ($hubungan as $h)<option @selected($h === old('hubungan', $form->hubungan ?? 'Kepala Keluarga'))>{{ $h }}</option>@endforeach
                    </select></div>
                </div>
                @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
                <div class="rt" style="gap:10px"><a class="btn" href="{{ route('penduduk.index') }}">Batal</a><button class="btn p">{{ $baru ? 'Simpan' : 'Simpan Perubahan' }}</button></div>
            </form>
        @endif

        <form class="card sbar" method="GET" action="{{ route('penduduk.index') }}">
            <div class="sx"><x-ikon n="search" /><input name="q" value="{{ $q }}" placeholder="Cari berdasarkan NIK atau nama warga..." aria-label="Cari warga"></div>
            <button class="btn">Cari</button>
        </form>

        <div class="card" style="margin-top:16px">
            <h3 style="margin:0">Daftar warga</h3>
            <p class="sub">Menampilkan {{ $penduduk->count() }} dari {{ $total }} warga</p>
            <div class="tw"><table>
                <thead><tr><th>NIK</th><th>NAMA LENGKAP</th><th>ALAMAT</th><th>HUBUNGAN KELUARGA</th><th>AKSI</th></tr></thead>
                <tbody>
                @forelse ($penduduk as $w)
                    <tr>
                        <td class="mono">{{ $w->nik }}</td>
                        <td>{{ $w->nama }}</td>
                        <td>{{ $w->alamat }}</td>
                        <td>{{ $w->hubungan }}</td>
                        <td class="nw">
                            <a class="lk2" href="{{ route('penduduk.index', ['ubah' => $w->id, 'q' => $q ?: null]) }}"><x-ikon n="pen" />Edit</a>
                            <form method="POST" action="{{ route('penduduk.destroy', $w) }}" style="display:inline" data-konfirmasi="Hapus data {{ $w->nama }}? Tindakan ini tidak dapat dibatalkan.">
                                @csrf @method('DELETE')
                                <button class="btn del"><x-ikon n="trash" />Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Warga tidak ditemukan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
@endsection
