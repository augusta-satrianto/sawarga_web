<?php

namespace App\Http\Controllers;

use App\Models\Penduduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Data Warga (kependudukan), khusus pengurus RT.
class PendudukController extends Controller
{
    // GET /data-warga?q=...&tambah=1 / &ubah={id}
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $penduduk = Penduduk::when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nik', 'like', "%$q%")->orWhere('nama', 'like', "%$q%")))
            ->orderBy('alamat')
            ->orderByRaw("FIELD(hubungan, 'Kepala Keluarga', 'Suami', 'Istri', 'Anak', 'Lainnya')")
            ->orderBy('nama')
            ->get();

        // Panel form: tambah baru, atau ubah data tertentu.
        $edit = $request->filled('ubah') ? Penduduk::find((int) $request->query('ubah')) : null;

        return view('rt.data-warga', [
            'penduduk' => $penduduk,
            'total' => Penduduk::count(),
            'q' => $q,
            'form' => $edit ?? ($request->boolean('tambah') || session()->hasOldInput('nik') ? new Penduduk : null),
            'hubungan' => Penduduk::HUBUNGAN,
        ]);
    }

    // POST /data-warga
    public function store(Request $request): RedirectResponse
    {
        $this->simpan($request, new Penduduk);

        return redirect()->route('penduduk.index')->with('ok', 'Data warga disimpan.');
    }

    // PUT /data-warga/{id}
    public function update(Request $request, int $penduduk): RedirectResponse
    {
        $p = Penduduk::find($penduduk);
        if (! $p) $this->fail('Data warga tidak ditemukan.', 404);
        $this->simpan($request, $p);

        return redirect()->route('penduduk.index')->with('ok', 'Data warga diperbarui.');
    }

    // DELETE /data-warga/{id}
    public function destroy(int $penduduk): RedirectResponse
    {
        $p = Penduduk::find($penduduk);
        if (! $p) $this->fail('Data warga tidak ditemukan.', 404);
        $p->delete();

        return redirect()->route('penduduk.index')->with('ok', 'Data warga dihapus.');
    }

    private function simpan(Request $request, Penduduk $p): void
    {
        $nik = trim((string) $request->input('nik'));
        $nama = $this->teks($request->input('nama'), 100);
        $alamat = $this->teks($request->input('alamat'), 255);
        $hubungan = $request->input('hubungan');

        if (! preg_match('/^\d{16}$/', $nik)) $this->fail('NIK harus 16 digit angka.');
        if ($nama === '' || $alamat === '') $this->fail('Nama dan alamat wajib diisi.');
        if (! in_array($hubungan, Penduduk::HUBUNGAN, true)) $this->fail('Pilih hubungan keluarga.');
        if (Penduduk::where('nik', $nik)->when($p->exists, fn ($q) => $q->whereKeyNot($p->id))->exists()) {
            $this->fail('NIK sudah terdaftar.');
        }

        $p->fill(compact('nik', 'nama', 'alamat', 'hubungan'))->save();
    }

    private function teks($v, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $v)), 0, $max);
    }
}
