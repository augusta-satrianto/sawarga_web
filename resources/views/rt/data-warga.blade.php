@extends('layouts.app')

@section('konten')
    <div class="wrap">
        <div class="hd">
            <div><h1>Manajemen Data Warga</h1><p>Kelola data penduduk per Kartu Keluarga di wilayah RT 24.</p></div>
            <div><a class="btn p" href="{{ route('penduduk.index', ['tambah' => 1]) }}"><x-ikon n="plus" />Tambah Warga</a></div>
        </div>

        @if ($form)
            @php $baru = ! $form->exists; @endphp
            <form class="card wp" method="POST" action="{{ $baru ? route('penduduk.store') : route('penduduk.update', $form) }}" novalidate>
                @csrf
                @unless ($baru) @method('PUT') @endunless
                <div class="ch">
                    <div><span class="sm">{{ $baru ? 'TAMBAH DATA WARGA' : 'EDIT DATA WARGA' }}</span><h3>{{ $baru ? 'Warga baru' : $form->nama }}</h3><p class="sub">Anggota satu keluarga diisi dengan No KK yang sama.</p></div>
                    <a class="lk" href="{{ route('penduduk.index', array_filter(['kk' => $kk['no'] ?? null])) }}">Tutup</a>
                </div>
                <div class="g2">
                    <div><label for="wk">No KK</label><input id="wk" name="no_kk" value="{{ old('no_kk', $form->no_kk) }}" inputmode="numeric" maxlength="16" placeholder="16 digit nomor Kartu Keluarga" @if (! $form->no_kk) autofocus @endif></div>
                    <div><label for="wn">NIK</label><input id="wn" name="nik" value="{{ old('nik', $form->nik) }}" inputmode="numeric" maxlength="16" placeholder="16 digit NIK" @if ($form->no_kk) autofocus @endif></div>
                    <div><label for="wm">Nama Lengkap</label><input id="wm" name="nama" maxlength="100" value="{{ old('nama', $form->nama) }}"></div>
                    <div><label for="wh">Hubungan dalam KK</label><select id="wh" name="hubungan">
                        @foreach ($hubungan as $h)<option @selected($h === old('hubungan', $form->hubungan ?? ($form->no_kk ? 'Anak' : 'Kepala Keluarga')))>{{ $h }}</option>@endforeach
                    </select></div>
                </div>
                <label for="wr">Alamat</label>
                <input id="wr" name="alamat" maxlength="255" value="{{ old('alamat', $form->alamat ?? $kk['kepala']->alamat ?? '') }}" placeholder="Contoh: Blok A1 No. 01">
                @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
                <div class="rt" style="gap:10px"><a class="btn" href="{{ route('penduduk.index', array_filter(['kk' => $kk['no'] ?? null])) }}">Batal</a><button class="btn p">{{ $baru ? 'Simpan' : 'Simpan Perubahan' }}</button></div>
            </form>
        @endif

        @if ($kk)
            {{-- Kartu Keluarga: anggota + rumah di Kas Warga + iuran tahun ini. --}}
            <div class="card kkc">
                <div class="ch">
                    <div><span class="sm">KARTU KELUARGA</span><h3 class="mono">{{ $kk['no'] }}</h3><p class="sub">{{ $kk['kepala'] ? 'Kepala keluarga: ' . $kk['kepala']->nama . ' • ' : '' }}{{ $kk['anggota']->count() }} anggota</p></div>
                    <a class="lk" href="{{ route('penduduk.index') }}">Tutup</a>
                </div>
                <div class="dg kkg">
                    <div class="tw"><table class="kt">
                        <thead><tr><th>NIK</th><th>NAMA</th><th>HUBUNGAN</th><th>AKUN</th></tr></thead>
                        <tbody>
                        @foreach ($kk['anggota'] as $a)
                            <tr>
                                <td class="mono">{{ $a->nik }}</td>
                                <td>{{ $a->nama }}</td>
                                <td>{{ $a->hubungan }}</td>
                                <td>@isset($kk['akun'][$a->nik])<span class="tag g">{{ $kk['akun'][$a->nik] }}</span>@else<span class="mut">—</span>@endisset</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                    <div class="kkr">
                        <small class="cap">RUMAH DI KAS WARGA</small>
                        @if ($kk['rumah'])
                            <b>{{ $kk['rumah']->no_rumah }}</b>
                            <span class="mut">Iuran {{ rp($kk['rumah']->nominal_iuran) }} / bulan{{ $kk['rumah']->keterangan ? ' • ' . $kk['rumah']->keterangan : '' }}</span>
                            <div class="kkb">
                                @foreach (\App\Http\Controllers\KasController::BULAN as $m => $b)
                                    <i class="{{ $kk['lunas']->contains($m) ? 'on' : '' }}" title="{{ $b }} {{ $kk['tahun'] }}">{{ $b }}</i>
                                @endforeach
                            </div>
                            <span class="mut">{{ $kk['lunas']->count() }} dari 12 bulan lunas di {{ $kk['tahun'] }}</span>
                            <a class="lk2" href="{{ route('kas.index', ['tab' => 'data-rumah', 'ubah' => $kk['rumah']->id]) }}"><x-ikon n="wallet" />Buka di Kas Warga</a>
                        @else
                            <span class="mut">Belum ditautkan ke rumah mana pun.</span>
                            <a class="lk2" href="{{ route('kas.index', ['tab' => 'data-rumah']) }}"><x-ikon n="wallet" />Tautkan di Kas Warga → Data Warga</a>
                        @endif
                        <a class="btn" href="{{ route('penduduk.index', ['tambah' => 1, 'kk' => $kk['no']]) }}"><x-ikon n="plus" />Tambah anggota KK ini</a>
                    </div>
                </div>
            </div>
        @endif

        <form class="card sbar" method="GET" action="{{ route('penduduk.index') }}">
            <div class="sx"><x-ikon n="search" /><input name="q" value="{{ $q }}" placeholder="Cari berdasarkan NIK, No KK, atau nama warga..." aria-label="Cari warga"></div>
            <button class="btn">Cari</button>
        </form>

        <div class="card" style="margin-top:16px">
            <h3 style="margin:0">Daftar warga</h3>
            <p class="sub">Menampilkan {{ $penduduk->count() }} dari {{ $total }} warga • {{ $totalKk }} Kartu Keluarga. Klik No KK untuk melihat satu keluarga.</p>
            <div class="tw"><table class="kkt">
                <thead><tr><th>NO. KK / RUMAH</th><th>NIK</th><th>NAMA LENGKAP</th><th>HUBUNGAN</th><th>AKSI</th></tr></thead>
                <tbody>
                @php $kkSebelum = false; @endphp
                @forelse ($penduduk as $w)
                    @php $awal = $w->no_kk !== $kkSebelum; $kkSebelum = $w->no_kk; @endphp
                    <tr class="{{ $awal ? 'kk1' : '' }}">
                        <td>
                            @if ($awal)
                                @if ($w->no_kk)
                                    <a class="mono" href="{{ route('penduduk.index', ['kk' => $w->no_kk]) }}">{{ $w->no_kk }}</a>
                                    <small class="mut">{{ isset($rumah[$w->no_kk]) ? $rumah[$w->no_kk]->no_rumah : 'Belum ada rumah di Kas' }}</small>
                                @else
                                    <span class="tag w">Tanpa No KK</span>
                                @endif
                            @endif
                        </td>
                        <td class="mono">{{ $w->nik }}</td>
                        <td>{{ $w->nama }}@isset($punyaAkun[$w->nik]) <span class="tag g" title="Sudah punya akun login">akun</span>@endisset</td>
                        <td>{{ $w->hubungan }}</td>
                        <td class="nw">
                            <a class="lk2" href="{{ route('penduduk.index', array_filter(['ubah' => $w->id, 'q' => $q ?: null, 'kk' => $kk['no'] ?? null])) }}"><x-ikon n="pen" />Edit</a>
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
