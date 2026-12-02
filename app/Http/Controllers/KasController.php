<?php

namespace App\Http\Controllers;

use App\Models\KasIuran;
use App\Models\KasIuranBulan;
use App\Models\KasPengeluaran;
use App\Models\KasWarga;
use App\Models\Penduduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Menu Kas Warga (khusus pengurus RT). Isinya mengikuti sheet "Laporan Keuangan RT":
// Rekap, Input Iuran, Pelaporan Iuran, Pengeluaran, Data Warga (rumah), Petunjuk.
// Ceklis Pelaporan Iuran hanya berasal dari pembayaran yang dicatat di Input Iuran.
class KasController extends Controller
{
    public const BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public const NAMA_BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    // Tab (alamat) => judul.
    public const TAB = [
        'rekap' => 'Rekap',
        'input-iuran' => 'Input Iuran',
        'pelaporan-iuran' => 'Pelaporan Iuran',
        'pengeluaran' => 'Pengeluaran',
        'data-rumah' => 'Data Warga',
        'petunjuk' => 'Petunjuk',
    ];

    // GET /kas-warga/{tab?}?tahun=2026&bulan=&kategori=&tambah=1&ubah={id}
    public function index(Request $request, string $tab = 'rekap'): View
    {
        $tahun = $this->tahun($request->query('tahun'));
        $bulan = (int) $request->query('bulan');
        $bulan = $bulan >= 1 && $bulan <= 12 ? $bulan : 0;
        $kategori = in_array($request->query('kategori'), KasPengeluaran::KATEGORI, true) ? $request->query('kategori') : '';

        $data = $this->ringkasan($tahun) + compact('tab', 'tahun', 'bulan', 'kategori');
        $data['tahunList'] = $this->daftarTahun();
        $data['warga'] = KasWarga::orderBy('no_rumah')->orderBy('id')->get();

        if ($tab === 'input-iuran') {
            $data['iuran'] = KasIuran::with(['warga', 'bulan'])->whereYear('tanggal', $tahun)
                ->when($bulan, fn ($q) => $q->whereMonth('tanggal', $bulan))
                ->orderByDesc('tanggal')->orderByDesc('id')->get();
        }
        if ($tab === 'input-iuran' || $tab === 'pelaporan-iuran') {
            $data['bayar'] = $this->bayar($tahun);
        }
        if ($tab === 'data-rumah') {
            // Daftar KK dari Data Warga (untuk menautkan rumah) dan jumlah anggota per KK.
            $data['daftarKk'] = Penduduk::whereNotNull('no_kk')->orderByRaw(Penduduk::URUT_HUBUNGAN)->get(['no_kk', 'nama', 'alamat'])
                ->unique('no_kk')->sortBy('no_kk')->values();
            $data['jumlahAnggota'] = Penduduk::whereNotNull('no_kk')->selectRaw('no_kk, COUNT(*) n')->groupBy('no_kk')->pluck('n', 'no_kk');
        }
        if ($tab === 'pengeluaran') {
            $data['pengeluaran'] = KasPengeluaran::whereYear('tanggal', $tahun)
                ->when($bulan, fn ($q) => $q->whereMonth('tanggal', $bulan))
                ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
                ->orderByDesc('tanggal')->orderByDesc('id')->get();
        }

        // Panel form di atas tabel: ?tambah=1 untuk data baru, ?ubah={id} untuk mengubah.
        $data['form'] = null;
        $ubah = (int) $request->query('ubah');
        $baru = $request->boolean('tambah') || session()->hasOldInput('_form');
        if ($tab === 'input-iuran' && $baru) {
            $data['form'] = new KasIuran(['tanggal' => now()->toDateString(), 'metode' => 'Tunai']);
        } elseif ($tab === 'pengeluaran' && ($ubah || $baru)) {
            $data['form'] = $ubah ? KasPengeluaran::find($ubah) : new KasPengeluaran(['tanggal' => now()->toDateString()]);
        } elseif ($tab === 'data-rumah' && ($ubah || $baru)) {
            $data['form'] = $ubah ? KasWarga::find($ubah) : new KasWarga(['nominal_iuran' => 30000, 'keterangan' => 'Ada']);
        }

        return view('kas.index', $data);
    }

    // POST /kas-warga/iuran - catat pembayaran.
    //   Per rumah : kas_warga_id + bulan[] ("2026-11", ...). Total kosong = jumlah bulan x nominal iuran.
    //   Gabungan  : jenis=gabungan + uraian (contoh "Iuran Warga Agus-Okt"), tidak memberi ceklis.
    public function simpanIuran(Request $request): RedirectResponse
    {
        $tanggal = $this->tanggal($request->input('tanggal'));
        $metode = in_array($request->input('metode'), KasIuran::METODE, true) ? $request->input('metode') : 'Tunai';
        $catatan = $this->teks($request->input('catatan'), 255);
        $uraian = $this->teks($request->input('uraian'), 150);
        $gabungan = $request->input('jenis') === 'gabungan';

        $warga = null;
        $bulan = [];
        if (! $gabungan) {
            $warga = KasWarga::find((int) $request->input('kas_warga_id'));
            if (! $warga) {
                $this->fail('Pilih rumah terlebih dahulu.');
            }
            foreach ((array) $request->input('bulan', []) as $b) {
                if (! preg_match('/^(\d{4})-(\d{1,2})$/', (string) $b, $m) || $m[1] < 2000 || $m[1] > 2100 || $m[2] < 1 || $m[2] > 12) {
                    $this->fail('Bulan pembayaran tidak valid.');
                }
                $bulan[$m[1] * 100 + $m[2]] = [(int) $m[1], (int) $m[2]];
            }
            if (! $bulan) {
                $this->fail('Centang minimal satu bulan yang dibayar.');
            }
            if (count($bulan) > 36) {
                $this->fail('Maksimal 36 bulan dalam satu pembayaran.');
            }
            $sudah = KasIuranBulan::where('kas_warga_id', $warga->id)
                ->where(function ($q) use ($bulan) {
                    foreach ($bulan as [$t, $m]) {
                        $q->orWhere(fn ($w) => $w->where('tahun', $t)->where('bulan', $m));
                    }
                })->first();
            if ($sudah) {
                $this->fail('Iuran ' . self::BULAN[$sudah->bulan] . ' ' . $sudah->tahun . ' untuk rumah ini sudah tercatat.');
            }
        } elseif ($uraian === '') {
            $this->fail('Uraian setoran wajib diisi.');
        }

        $total = $request->filled('total') ? $this->angka($request->input('total'))
            : ($warga ? $warga->nominal_iuran * count($bulan) : -1);
        if ($total < 1 || $total > 1000000000) {
            $this->fail('Total bayar harus lebih dari 0.');
        }

        DB::transaction(function () use ($tanggal, $warga, $uraian, $total, $metode, $catatan, $request, $bulan) {
            $iuran = KasIuran::create([
                'tanggal' => $tanggal,
                'kas_warga_id' => $warga?->id,
                'uraian' => $warga ? null : $uraian,
                'total' => $total,
                'metode' => $metode,
                'catatan' => $catatan ?: null,
                'dicatat_oleh' => $request->user()->id,
            ]);
            foreach ($bulan as [$t, $m]) {
                KasIuranBulan::create([
                    'kas_iuran_id' => $iuran->id,
                    'kas_warga_id' => $warga->id,
                    'tahun' => $t,
                    'bulan' => $m,
                    'nominal' => $warga->nominal_iuran,
                ]);
            }
        });

        return redirect()->route('kas.index', ['tab' => 'input-iuran', 'tahun' => substr($tanggal, 0, 4)])
            ->with('ok', 'Pembayaran iuran disimpan.');
    }

    // DELETE /kas-warga/iuran/{id} - ceklis bulan yang terkait ikut terhapus.
    public function hapusIuran(Request $request, int $iuran): RedirectResponse
    {
        $i = KasIuran::find($iuran);
        if (! $i) $this->fail('Data pembayaran tidak ditemukan.', 404);
        $i->delete();

        return redirect()->back()->with('ok', 'Pembayaran dihapus.');
    }

    // POST /kas-warga/pengeluaran (tambah) atau PUT /kas-warga/pengeluaran/{id} (ubah).
    public function simpanPengeluaran(Request $request, ?int $pengeluaran = null): RedirectResponse
    {
        $tanggal = $this->tanggal($request->input('tanggal'));
        $kategori = $request->input('kategori');
        $uraian = $this->teks($request->input('uraian'), 200);
        $nominal = $this->angka($request->input('nominal'));

        if (! in_array($kategori, KasPengeluaran::KATEGORI, true)) $this->fail('Pilih kategori pengeluaran.');
        if ($uraian === '') $this->fail('Uraian pengeluaran wajib diisi.');
        if ($nominal < 1 || $nominal > 1000000000) $this->fail('Nominal harus lebih dari 0.');

        $p = $pengeluaran ? KasPengeluaran::find($pengeluaran) : new KasPengeluaran;
        if (! $p) $this->fail('Data pengeluaran tidak ditemukan.', 404);
        $p->fill([
            'tanggal' => $tanggal,
            'kategori' => $kategori,
            'peruntukan' => $this->teks($request->input('peruntukan'), 100) ?: null,
            'uraian' => $uraian,
            'nominal' => $nominal,
            'dibayar_kepada' => $this->teks($request->input('dibayar_kepada'), 100) ?: null,
        ]);
        if (! $p->exists) {
            $p->dicatat_oleh = $request->user()->id;
        }
        $p->save();

        return redirect()->route('kas.index', ['tab' => 'pengeluaran', 'tahun' => substr($tanggal, 0, 4)])
            ->with('ok', $pengeluaran ? 'Pengeluaran diperbarui.' : 'Pengeluaran disimpan.');
    }

    // DELETE /kas-warga/pengeluaran/{id}
    public function hapusPengeluaran(int $pengeluaran): RedirectResponse
    {
        $p = KasPengeluaran::find($pengeluaran);
        if (! $p) $this->fail('Data pengeluaran tidak ditemukan.', 404);
        $p->delete();

        return redirect()->back()->with('ok', 'Pengeluaran dihapus.');
    }

    // POST /kas-warga/rumah (tambah) atau PUT /kas-warga/rumah/{id} (ubah).
    public function simpanWarga(Request $request, ?int $rumah = null): RedirectResponse
    {
        $noKk = preg_replace('/\D/', '', (string) $request->input('no_kk'));
        $noRumah = $this->teks($request->input('no_rumah'), 40);
        $nama = $this->teks($request->input('nama'), 100);
        $nominal = $this->angka($request->input('nominal_iuran'));
        $ket = $this->teks($request->input('keterangan'), 40);

        if ($noRumah === '') $this->fail('Blok / No. Rumah wajib diisi.');
        if ($nominal < 0 || $nominal > 10000000) $this->fail('Nominal iuran tidak valid.');

        $warga = $rumah ? KasWarga::find($rumah) : new KasWarga;
        if (! $warga) $this->fail('Data rumah tidak ditemukan.', 404);

        // No KK (opsional) menautkan rumah ini ke keluarga di menu Data Warga.
        if ($noKk !== '') {
            if (strlen($noKk) !== 16) $this->fail('No KK harus 16 digit angka.');
            if (! Penduduk::where('no_kk', $noKk)->exists()) $this->fail('No KK tersebut belum ada di menu Data Warga.');
            if (KasWarga::where('no_kk', $noKk)->when($warga->exists, fn ($q) => $q->whereKeyNot($warga->id))->exists()) {
                $this->fail('No KK tersebut sudah ditautkan ke rumah lain.');
            }
            // Nama kosong = pakai nama kepala keluarga.
            if ($nama === '') {
                $nama = (string) Penduduk::where('no_kk', $noKk)->orderByRaw(Penduduk::URUT_HUBUNGAN)->value('nama');
            }
        }
        $dobel = KasWarga::where('no_rumah', $noRumah)->where('nama', $nama ?: null)
            ->when($warga->exists, fn ($q) => $q->whereKeyNot($warga->id))->exists();
        if ($dobel) $this->fail('Rumah dan nama tersebut sudah ada di Data Warga.');

        $warga->fill([
            'no_kk' => $noKk ?: null,
            'no_rumah' => $noRumah,
            'nama' => $nama ?: null,
            'nominal_iuran' => $nominal,
            'keterangan' => $ket ?: null,
        ])->save();

        return redirect()->route('kas.index', ['tab' => 'data-rumah'])->with('ok', $rumah ? 'Data rumah diperbarui.' : 'Rumah ditambahkan.');
    }

    // DELETE /kas-warga/rumah/{id}
    public function hapusWarga(int $rumah): RedirectResponse
    {
        $warga = KasWarga::find($rumah);
        if (! $warga) $this->fail('Data rumah tidak ditemukan.', 404);
        if ($warga->iuran()->exists() || KasIuranBulan::where('kas_warga_id', $warga->id)->exists()) {
            $this->fail('Rumah ini sudah punya riwayat pembayaran. Hapus dulu pembayarannya di Input Iuran.');
        }
        $warga->delete();

        return redirect()->back()->with('ok', 'Rumah dihapus.');
    }

    // GET /kas-warga/{tab}/csv?tahun= - unduh isi tab sebagai CSV (bisa dibuka di Excel).
    public function csv(Request $request, string $tab): StreamedResponse
    {
        $tahun = $this->tahun($request->query('tahun'));
        $rows = match ($tab) {
            'rekap' => $this->csvRekap($tahun),
            'input-iuran' => array_merge([['Tanggal Bayar', 'Blok / No. Rumah', 'Nama Warga', 'Bulan Dibayar', 'Total Bayar', 'Metode', 'Catatan']],
                KasIuran::with(['warga', 'bulan'])->whereYear('tanggal', $tahun)->orderBy('tanggal')->get()->map(fn (KasIuran $i) => [
                    $i->tanggal->toDateString(), $i->warga?->no_rumah ?? '', $i->warga?->nama ?? $i->uraian ?? '',
                    self::rentangBulan($i->bulan), $i->total, $i->metode, $i->catatan ?? '',
                ])->all()),
            'pelaporan-iuran' => $this->csvPelaporan($tahun),
            'pengeluaran' => array_merge([['Tanggal', 'Kategori', 'Peruntukan', 'Uraian Pengeluaran', 'Nominal', 'Dibayarkan Kepada']],
                KasPengeluaran::whereYear('tanggal', $tahun)->orderBy('tanggal')->get()->map(fn (KasPengeluaran $p) => [
                    $p->tanggal->toDateString(), $p->kategori, $p->peruntukan ?? '', $p->uraian, $p->nominal, $p->dibayar_kepada ?? '',
                ])->all()),
            default => array_merge([['No', 'Blok / No. Rumah', 'No KK', 'Nama Warga', 'Nominal Iuran', 'Keterangan']],
                KasWarga::orderBy('no_rumah')->orderBy('id')->get()->values()->map(fn (KasWarga $w, $i) => [
                    $i + 1, $w->no_rumah, $w->no_kk ? "'" . $w->no_kk : '', $w->nama ?? '', $w->nominal_iuran, $w->keterangan ?? '',
                ])->all()),
        };

        return response()->streamDownload(function () use ($rows) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // BOM agar huruf terbaca benar di Excel
            foreach ($rows as $r) {
                fputcsv($f, $r);
            }
            fclose($f);
        }, "kas-$tab-$tahun.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // [[2026,10],[2026,11],[2027,1]] -> "Okt – Nov 2026, Jan 2027"
    public static function rentangBulan($bulan): string
    {
        $k = collect($bulan)->map(fn ($b) => is_array($b) ? $b[0] * 12 + $b[1] - 1 : $b->tahun * 12 + $b->bulan - 1)->sort()->values()->all();
        $hasil = [];
        for ($i = 0; $i < count($k); $i++) {
            $j = $i;
            while ($j + 1 < count($k) && $k[$j + 1] === $k[$j] + 1) {
                $j++;
            }
            [$ta, $ma] = [intdiv($k[$i], 12), $k[$i] % 12 + 1];
            [$tb, $mb] = [intdiv($k[$j], 12), $k[$j] % 12 + 1];
            $hasil[] = $i === $j ? self::BULAN[$ma] . " $ta"
                : ($ta === $tb ? self::BULAN[$ma] . ' – ' . self::BULAN[$mb] . " $ta" : self::BULAN[$ma] . " $ta – " . self::BULAN[$mb] . " $tb");
            $i = $j;
        }

        return implode(', ', $hasil);
    }

    // Rekap per bulan, saldo awal tahun, saldo total.
    private function ringkasan(int $tahun): array
    {
        $masuk = KasIuran::whereYear('tanggal', $tahun)->selectRaw('MONTH(tanggal) b, SUM(total) n')->groupBy('b')->pluck('n', 'b');
        $keluar = KasPengeluaran::whereYear('tanggal', $tahun)->selectRaw('MONTH(tanggal) b, SUM(nominal) n')->groupBy('b')->pluck('n', 'b');
        $awalTahun = Carbon::create($tahun, 1, 1)->toDateString();
        $saldo = (int) KasIuran::where('tanggal', '<', $awalTahun)->sum('total')
            - (int) KasPengeluaran::where('tanggal', '<', $awalTahun)->sum('nominal');
        $saldoAwal = $saldo;

        $rekap = [];
        for ($m = 1; $m <= 12; $m++) {
            $in = (int) ($masuk[$m] ?? 0);
            $out = (int) ($keluar[$m] ?? 0);
            $saldo += $in - $out;
            $rekap[$m] = ['masuk' => $in, 'keluar' => $out, 'selisih' => $in - $out, 'saldo' => $saldo];
        }

        return [
            'rekap' => $rekap,
            'saldoAwal' => $saldoAwal,
            'saldoTotal' => (int) KasIuran::sum('total') - (int) KasPengeluaran::sum('nominal'),
            'totalMasuk' => array_sum(array_column($rekap, 'masuk')),
            'totalKeluar' => array_sum(array_column($rekap, 'keluar')),
        ];
    }

    // Ceklis dari Input Iuran: [warga_id => [bulan => nominal]] untuk satu tahun.
    private function bayar(int $tahun): array
    {
        $bayar = [];
        foreach (KasIuranBulan::where('tahun', $tahun)->get(['kas_warga_id', 'bulan', 'nominal']) as $b) {
            $bayar[$b->kas_warga_id][$b->bulan] = ($bayar[$b->kas_warga_id][$b->bulan] ?? 0) + $b->nominal;
        }

        return $bayar;
    }

    private function csvRekap(int $tahun): array
    {
        $r = $this->ringkasan($tahun);
        $rows = [['Bulan', 'Pemasukan Iuran', 'Pengeluaran', 'Selisih Bulanan', 'Saldo Kumulatif']];
        foreach ($r['rekap'] as $m => $x) {
            $rows[] = [self::NAMA_BULAN[$m], $x['masuk'], $x['keluar'], $x['selisih'], $x['saldo']];
        }

        return $rows;
    }

    private function csvPelaporan(int $tahun): array
    {
        $bayar = $this->bayar($tahun);
        $rows = [array_merge(['No', 'Blok / No. Rumah', 'Nama Warga'], array_values(self::BULAN), ['Total Dibayar'])];
        foreach (KasWarga::orderBy('no_rumah')->orderBy('id')->get()->values() as $i => $w) {
            $b = $bayar[$w->id] ?? [];
            $rows[] = array_merge([$i + 1, $w->no_rumah, $w->nama ?? ''], array_map(fn ($m) => isset($b[$m]) ? '✓' : '', range(1, 12)), [array_sum($b)]);
        }

        return $rows;
    }

    private function tahun($v): int
    {
        $t = (int) $v;

        return $t >= 2000 && $t <= 2100 ? $t : (int) now()->year;
    }

    private function daftarTahun(): array
    {
        $t = collect([(int) now()->year])
            ->merge(KasIuran::selectRaw('DISTINCT YEAR(tanggal) t')->pluck('t'))
            ->merge(KasIuranBulan::distinct()->pluck('tahun'))
            ->merge(KasPengeluaran::selectRaw('DISTINCT YEAR(tanggal) t')->pluck('t'))
            ->map(fn ($x) => (int) $x)->unique()->sort()->values();

        return $t->push($t->last() + 1)->all();
    }

    private function tanggal($v): string
    {
        if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) || ! checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4))) {
            $this->fail('Tanggal wajib diisi dengan benar.');
        }

        return $v;
    }

    private function teks($v, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $v)), 0, $max);
    }

    private function angka($v): int
    {
        return is_numeric($v) ? (int) round((float) $v) : -1;
    }
}
