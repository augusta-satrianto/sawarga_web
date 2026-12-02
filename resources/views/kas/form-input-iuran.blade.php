@php
    use App\Http\Controllers\KasController;
    $gabungan = old('jenis') === 'gabungan';
    $pilihWarga = (int) old('kas_warga_id');
    $dipilih = (array) old('bulan', []);
    $t0 = (int) old('tahun_awal', $tahun);
    $lunas = $bayar; // ceklis tahun laporan, untuk menandai bulan yang sudah dibayar
@endphp
<form class="card wp kasf" method="POST" action="{{ route('kas.iuran.store') }}" novalidate data-form-iuran>
    @csrf
    <input type="hidden" name="_form" value="iuran">
    <div class="ch">
        <div><span class="sm">INPUT IURAN</span><h3>Catat Pembayaran Iuran</h3><p class="sub">Bulan yang dicentang otomatis mendapat ceklis di Pelaporan Iuran.</p></div>
        <a class="lk" href="{{ route('kas.index', ['tab' => 'input-iuran', 'tahun' => $tahun]) }}">Tutup</a>
    </div>
    <div class="g2">
        <div><label for="fd">Tanggal Bayar</label><input id="fd" type="date" name="tanggal" value="{{ old('tanggal', $form->tanggal?->toDateString() ?? now()->toDateString()) }}"></div>
        <div><label for="fj">Jenis</label><select id="fj" name="jenis" data-jenis>
            <option value="rumah">Per rumah</option>
            <option value="gabungan" @selected($gabungan)>Setoran gabungan</option>
        </select></div>
    </div>

    <div data-bagian="rumah" @if ($gabungan) hidden @endif>
        <label for="fw">Blok / No. Rumah</label>
        <select id="fw" name="kas_warga_id" data-rumah>
            <option value="">Pilih rumah…</option>
            @foreach ($warga as $w)
                <option value="{{ $w->id }}" data-nominal="{{ $w->nominal_iuran }}" data-lunas="{{ implode(',', array_keys($lunas[$w->id] ?? [])) }}" @selected($pilihWarga === $w->id)>{{ $w->no_rumah }}{{ $w->nama ? ' — ' . $w->nama : '' }}</option>
            @endforeach
        </select>
        <label>Bulan yang dibayar <span class="mut" data-per-bulan></span></label>
        <p class="sub" style="margin:0 0 4px">Bulan berwarna hijau sudah lunas di tahun {{ $tahun }}. Bisa sampai bulan di tahun berikutnya.</p>
        <input type="hidden" name="tahun_awal" value="{{ $t0 }}">
        @foreach ([$t0, $t0 + 1] as $t)
            <div class="fbl"><small>{{ $t }}</small><div>
                @foreach (KasController::BULAN as $m => $b)
                    <label class="chip" data-th="{{ $t }}" data-bl="{{ $m }}"><input type="checkbox" name="bulan[]" value="{{ $t }}-{{ $m }}" @checked(in_array("$t-$m", $dipilih, true))>{{ $b }}</label>
                @endforeach
            </div></div>
        @endforeach
    </div>

    <div data-bagian="gabungan" @unless ($gabungan) hidden @endunless>
        <label for="fu">Uraian Setoran</label>
        <input id="fu" name="uraian" value="{{ old('uraian') }}" maxlength="150" placeholder="Contoh: Iuran warga Agustus–Oktober (kolektor Blok A)">
        <div class="alr b">Setoran gabungan hanya menambah pemasukan kas dan tidak memberi ceklis di Pelaporan Iuran. Agar ceklis muncul, catat pembayaran per rumah.</div>
    </div>

    <div class="g2">
        <div><label for="fn">Total Bayar (Rp)</label><input id="fn" name="total" type="number" min="1" step="1" inputmode="numeric" value="{{ old('total') }}" placeholder="Otomatis dari jumlah bulan" data-total></div>
        <div><label for="fm">Metode</label><select id="fm" name="metode">
            @foreach (\App\Models\KasIuran::METODE as $m)<option @selected(old('metode', $form->metode) === $m)>{{ $m }}</option>@endforeach
        </select></div>
    </div>
    <label for="fc">Catatan</label>
    <input id="fc" name="catatan" value="{{ old('catatan') }}" maxlength="255" placeholder="Opsional, contoh: Bulan Okt 26 – Mar 27">
    @error('pesan')<div class="err" role="alert">{{ $message }}</div>@enderror
    <div class="rt" style="gap:10px"><a class="btn" href="{{ route('kas.index', ['tab' => 'input-iuran', 'tahun' => $tahun]) }}">Batal</a><button class="btn p">Simpan</button></div>
</form>
