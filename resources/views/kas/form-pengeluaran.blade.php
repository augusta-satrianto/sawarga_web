@php $baru = ! $form->exists; @endphp
<form class="card wp kasf" method="POST" action="{{ $baru ? route('kas.pengeluaran.store') : route('kas.pengeluaran.update', $form) }}" novalidate>
    @csrf
    @unless ($baru) @method('PUT') @endunless
    <input type="hidden" name="_form" value="pengeluaran">
    <div class="ch">
        <div><span class="sm">PENGELUARAN</span><h3>{{ $baru ? 'Tambah Pengeluaran' : 'Ubah Pengeluaran' }}</h3><p class="sub">Catat setiap pengeluaran kas RT pada satu baris.</p></div>
        <a class="lk" href="{{ route('kas.index', ['tab' => 'pengeluaran', 'tahun' => $tahun]) }}">Tutup</a>
    </div>
    <div class="g2">
        <div><label for="fd">Tanggal</label><input id="fd" type="date" name="tanggal" value="{{ old('tanggal', $form->tanggal?->toDateString()) }}"></div>
        <div><label for="fk">Kategori</label><select id="fk" name="kategori">
            <option value="">Pilih kategori…</option>
            @foreach (\App\Models\KasPengeluaran::KATEGORI as $k)<option @selected(old('kategori', $form->kategori) === $k)>{{ $k }}</option>@endforeach
        </select></div>
    </div>
    <label for="fp">Peruntukan</label>
    <input id="fp" name="peruntukan" maxlength="100" value="{{ old('peruntukan', $form->peruntukan) }}" placeholder="Contoh: Gaji Satpam, Token Listrik">
    <label for="fu">Uraian Pengeluaran</label>
    <input id="fu" name="uraian" maxlength="200" value="{{ old('uraian', $form->uraian) }}" placeholder="Contoh: Gaji keamanan bulan Mei">
    <div class="g2">
        <div><label for="fn">Nominal (Rp)</label><input id="fn" name="nominal" type="number" min="1" step="1" inputmode="numeric" value="{{ old('nominal', $form->nominal) }}" placeholder="0"></div>
        <div><label for="fo">Dibayarkan Kepada</label><input id="fo" name="dibayar_kepada" maxlength="100" value="{{ old('dibayar_kepada', $form->dibayar_kepada) }}" placeholder="Opsional"></div>
    </div>
    @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
    <div class="rt" style="gap:10px"><a class="btn" href="{{ route('kas.index', ['tab' => 'pengeluaran', 'tahun' => $tahun]) }}">Batal</a><button class="btn p">{{ $baru ? 'Simpan' : 'Simpan Perubahan' }}</button></div>
</form>
