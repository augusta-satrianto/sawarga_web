<?php

namespace App\Http\Controllers;

use App\Models\KasIuranBulan;
use App\Models\KasWarga;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Data Warga (kependudukan), khusus pengurus RT. Warga dikelompokkan per Kartu Keluarga (No KK),
// dan No KK menghubungkan keluarga ke rumahnya di menu Kas Warga.
class PendudukController extends Controller
{
    // GET /data-warga?q=...&kk=...&tambah=1&ubah={id}
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $penduduk = Penduduk::when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nik', 'like', "%$q%")
                ->orWhere('no_kk', 'like', "%$q%")->orWhere('nama', 'like', "%$q%")))
            ->orderByRaw('no_kk IS NULL')->orderBy('no_kk')
            ->orderByRaw(Penduduk::URUT_HUBUNGAN)->orderBy('nama')
            ->get();

        // Rumah di Kas Warga per No KK, dan NIK yang sudah punya akun login.
        $rumah = KasWarga::whereIn('no_kk', $penduduk->pluck('no_kk')->filter()->unique())->get()->keyBy('no_kk');
        $punyaAkun = User::whereIn('nik', $penduduk->pluck('nik'))->pluck('nik')->flip();

        // Panel form: tambah baru (bisa langsung dengan No KK tertentu), atau ubah data.
        $edit = $request->filled('ubah') ? Penduduk::find((int) $request->query('ubah')) : null;
        $form = $edit ?? ($request->boolean('tambah') || session()->hasOldInput('nik')
            ? new Penduduk(['no_kk' => preg_match('/^\d{16}$/', (string) $request->query('kk')) ? $request->query('kk') : null])
            : null);

        return view('rt.data-warga', [
            'penduduk' => $penduduk,
            'total' => Penduduk::count(),
            'totalKk' => Penduduk::whereNotNull('no_kk')->distinct()->count('no_kk'),
            'rumah' => $rumah,
            'punyaAkun' => $punyaAkun,
            'q' => $q,
            'form' => $form,
            'hubungan' => Penduduk::HUBUNGAN,
            'kk' => $this->kartuKeluarga($request->query('kk')),
        ]);
    }

    // POST /data-warga
    public function store(Request $request): RedirectResponse
    {
        $p = $this->simpan($request, new Penduduk);

        return redirect()->route('penduduk.index', ['kk' => $p->no_kk])->with('ok', 'Data warga disimpan.');
    }

    // PUT /data-warga/{id}
    public function update(Request $request, int $penduduk): RedirectResponse
    {
        $p = Penduduk::find($penduduk);
        if (! $p) $this->fail('Data warga tidak ditemukan.', 404);
        $this->simpan($request, $p);

        return redirect()->route('penduduk.index', ['kk' => $p->no_kk])->with('ok', 'Data warga diperbarui.');
    }

    // DELETE /data-warga/{id}
    public function destroy(int $penduduk): RedirectResponse
    {
        $p = Penduduk::find($penduduk);
        if (! $p) $this->fail('Data warga tidak ditemukan.', 404);
        $p->delete();

        return redirect()->route('penduduk.index')->with('ok', 'Data warga dihapus.');
    }

    // Ringkasan satu Kartu Keluarga: anggota, rumah di Kas, dan iuran tahun ini.
    private function kartuKeluarga($noKk): ?array
    {
        if (! preg_match('/^\d{16}$/', (string) $noKk)) {
            return null;
        }
        $anggota = Penduduk::where('no_kk', $noKk)->orderByRaw(Penduduk::URUT_HUBUNGAN)->orderBy('nama')->get();
        $rumah = KasWarga::where('no_kk', $noKk)->first();
        if ($anggota->isEmpty() && ! $rumah) {
            return null;
        }
        $tahun = (int) now()->year;
        $lunas = $rumah ? KasIuranBulan::where('kas_warga_id', $rumah->id)->where('tahun', $tahun)->pluck('bulan')->unique()->sort()->values() : collect();

        return [
            'no' => $noKk,
            'anggota' => $anggota,
            'kepala' => $anggota->firstWhere('hubungan', 'Kepala Keluarga'),
            'rumah' => $rumah,
            'tahun' => $tahun,
            'lunas' => $lunas,
            'akun' => User::whereIn('nik', $anggota->pluck('nik'))->pluck('username', 'nik'),
        ];
    }

    private function simpan(Request $request, Penduduk $p): Penduduk
    {
        $nik = trim((string) $request->input('nik'));
        $noKk = preg_replace('/\s+/', '', (string) $request->input('no_kk'));
        $nama = $this->teks($request->input('nama'), 100);
        $alamat = $this->teks($request->input('alamat'), 255);
        $hubungan = $request->input('hubungan');

        if (! preg_match('/^\d{16}$/', $nik)) $this->fail('NIK harus 16 digit angka.');
        if (! preg_match('/^\d{16}$/', $noKk)) $this->fail('No KK harus 16 digit angka.');
        if ($nama === '' || $alamat === '') $this->fail('Nama dan alamat wajib diisi.');
        if (! in_array($hubungan, Penduduk::HUBUNGAN, true)) $this->fail('Pilih hubungan keluarga.');
        if (Penduduk::where('nik', $nik)->when($p->exists, fn ($q) => $q->whereKeyNot($p->id))->exists()) {
            $this->fail('NIK sudah terdaftar.');
        }
        // Satu KK hanya boleh punya satu Kepala Keluarga.
        if ($hubungan === 'Kepala Keluarga' && Penduduk::where('no_kk', $noKk)->where('hubungan', 'Kepala Keluarga')
            ->when($p->exists, fn ($q) => $q->whereKeyNot($p->id))->exists()) {
            $this->fail('KK ini sudah punya Kepala Keluarga.');
        }

        $p->fill(['nik' => $nik, 'no_kk' => $noKk, 'nama' => $nama, 'alamat' => $alamat, 'hubungan' => $hubungan])->save();

        // Jaga data akun warga tetap sama dengan Data Warga (dihubungkan lewat NIK).
        User::where('nik', $nik)->where('role', 'warga')->update(['no_kk' => $noKk]);

        return $p;
    }

    private function teks($v, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $v)), 0, $max);
    }
}
