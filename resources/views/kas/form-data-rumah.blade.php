@php $baru = ! $form->exists; @endphp
<form class="card wp kasf" method="POST" action="{{ $baru ? route('kas.rumah.store') : route('kas.rumah.update', $form) }}" novalidate>
    @csrf
    @unless ($baru) @method('PUT') @endunless
    <input type="hidden" name="_form" value="rumah">
    <div class="ch">
        <div><span class="sm">DATA WARGA</span><h3>{{ $baru ? 'Tambah Rumah' : 'Ubah Data Rumah' }}</h3><p class="sub">Data ini menjadi pilihan rumah saat mencatat iuran.</p></div>
        <a class="lk" href="{{ route('kas.index', ['tab' => 'data-rumah', 'tahun' => $tahun]) }}">Tutup</a>
    </div>
    <div class="g2">
        <div><label for="fr">Blok / No. Rumah</label><input id="fr" name="no_rumah" maxlength="40" value="{{ old('no_rumah', $form->no_rumah) }}" placeholder="Contoh: A1 No. 05"></div>
        <div><label for="fa">Nama Warga</label><input id="fa" name="nama" maxlength="100" value="{{ old('nama', $form->nama) }}" placeholder="Kosongkan jika rumah kosong"></div>
        <div><label for="fn">Nominal Iuran / Bulan (Rp)</label><input id="fn" name="nominal_iuran" type="number" min="0" step="1000" inputmode="numeric" value="{{ old('nominal_iuran', $form->nominal_iuran) }}"></div>
        <div><label for="fk">Keterangan</label><select id="fk" name="keterangan">
            <option value="">—</option>
            @foreach (\App\Models\KasWarga::KETERANGAN as $k)<option @selected(old('keterangan', $form->keterangan) === $k)>{{ $k }}</option>@endforeach
        </select></div>
    </div>
    @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
    <div class="rt" style="gap:10px"><a class="btn" href="{{ route('kas.index', ['tab' => 'data-rumah', 'tahun' => $tahun]) }}">Batal</a><button class="btn p">{{ $baru ? 'Simpan' : 'Simpan Perubahan' }}</button></div>
</form>
