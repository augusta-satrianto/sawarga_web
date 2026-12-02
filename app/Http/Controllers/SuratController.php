<?php

namespace App\Http\Controllers;

use App\Models\Surat;
use App\Models\SuratDokumen;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SuratController extends Controller
{
    // Batas ukuran per dokumen (byte) dan jumlah dokumen per pengiriman.
    private const UPLOAD_MAX = 5 * 1024 * 1024;
    public const UPLOAD_MAX_FILE = 5;

    // Folder penyimpanan di disk "local" (storage/app/private), tidak bisa diakses langsung dari browser.
    public const UPLOAD_DIR = 'uploads';

    // ================= Warga =================

    // GET /pengajuan-surat - formulir pengajuan.
    public function create(Request $request): View
    {
        return view('warga.pengajuan', ['jenis' => Surat::JENIS, 'pilih' => $request->query('jenis')]);
    }

    // POST /pengajuan-surat (jenis, keperluan, dokumen[])
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $jenis = trim((string) $request->input('jenis'));
        $keperluan = trim((string) $request->input('keperluan'));
        if (! in_array($jenis, Surat::JENIS, true)) $this->fail('Jenis surat tidak dikenal.');
        if ($keperluan === '') $this->fail('Keperluan pengajuan wajib diisi.');
        if (mb_strlen($keperluan) > 1000) $this->fail('Keperluan maksimal 1000 karakter.');

        $docs = $this->simpanUploads($request);

        try {
            $surat = DB::transaction(function () use ($user, $jenis, $keperluan, $docs) {
                // Prioritas tidak diambil dari input warga: diisi nilai default oleh sistem.
                $surat = Surat::create([
                    'user_id' => $user->id,
                    'jenis' => $jenis,
                    'keperluan' => $keperluan,
                    'prioritas' => Surat::PRIORITAS_DEFAULT,
                    'sumber_prioritas' => 'default',
                ]);
                $surat->update(['no_pengajuan' => sprintf('SRT-%s-%03d', date('Y'), $surat->id)]);
                $surat->dokumen()->createMany($docs);

                return $surat;
            });
        } catch (Throwable $e) {
            $this->hapusUploads($docs);
            throw $e;
        }

        // Rekomendasi prioritas AI dijalankan setelah respons dikirim, jadi warga tidak menunggu.
        // Jika AI mati/gagal, surat tetap memakai prioritas default.
        if (Surat::aiAktif()) {
            $id = $surat->id;
            app()->terminating(fn () => Surat::find($id)?->nilaiDenganAi());
        }

        return redirect()->route('surat.index')->with('ok', 'Pengajuan terkirim.');
    }

    // GET /status-surat - riwayat pengajuan milik warga.
    public function index(Request $request): View
    {
        $surat = Surat::where('user_id', $request->user()->id)->orderByDesc('created_at')->orderByDesc('id')->get();

        return view('warga.status', ['surat' => $surat]);
    }

    // GET /status-surat/{id} - preview (disetujui), alasan (ditolak), atau tahapan proses.
    public function show(Request $request, int $surat): View
    {
        $s = Surat::with(['user', 'verifikator', 'dokumen'])->where('user_id', $request->user()->id)->find($surat);
        if (! $s) $this->fail('Pengajuan tidak ditemukan.', 404);

        return view('warga.surat', ['s' => $s]);
    }

    // POST /status-surat/{id}/perbaikan (dokumen[]) - unggah ulang dokumen untuk surat "Perlu Perbaikan".
    // Setelah itu surat kembali ke "Menunggu Verifikasi".
    public function perbaikan(Request $request, int $surat): RedirectResponse
    {
        $s = Surat::where('user_id', $request->user()->id)->find($surat);
        if (! $s) $this->fail('Pengajuan tidak ditemukan.', 404);
        if ($s->status !== 'Perlu Perbaikan') $this->fail('Pengajuan ini tidak sedang menunggu perbaikan.');

        $docs = $this->simpanUploads($request);

        try {
            DB::transaction(function () use ($s, $docs) {
                $s->dokumen()->createMany($docs);
                $s->update(['status' => 'Menunggu Verifikasi', 'catatan' => null]);
            });
        } catch (Throwable $e) {
            $this->hapusUploads($docs);
            throw $e;
        }

        return redirect()->route('surat.index')->with('ok', 'Dokumen terkirim ulang. Pengajuan akan diperiksa kembali.');
    }

    // ================= Pengurus RT =================

    // GET /verifikasi-surat - semua pengajuan; yang menunggu di atas, urut prioritas tertinggi lalu terlama.
    public function verifikasi(): View
    {
        $urut = fn (Surat $s) => [
            str_contains($s->status, 'Menunggu') ? 0 : 1,
            str_contains($s->status, 'Menunggu') ? Surat::URUT_PRIORITAS[$s->rincianPrioritas()['prioritas']] : 0,
            str_contains($s->status, 'Menunggu') ? $s->id : -$s->id,
        ];
        $surat = Surat::with('user')->get()->sortBy(fn ($s) => $urut($s))->values();

        return view('rt.verifikasi', [
            'surat' => $surat,
            'menunggu' => $surat->filter(fn ($s) => str_contains($s->status, 'Menunggu'))->count(),
        ]);
    }

    // GET /verifikasi-surat/{id} - detail pengajuan untuk diperiksa.
    public function periksa(int $surat): View
    {
        $s = Surat::with(['user', 'dokumen'])->find($surat);
        if (! $s) $this->fail('Pengajuan tidak ditemukan.', 404);

        return view('rt.verifikasi-detail', ['s' => $s, 'aiAktif' => Surat::aiAktif()]);
    }

    // POST /verifikasi-surat/{id}/keputusan {status, catatan}
    public function keputusan(Request $request, int $surat): RedirectResponse
    {
        $rt = $request->user();
        $status = trim((string) $request->input('status'));
        $catatan = trim((string) $request->input('catatan'));

        if (! in_array($status, Surat::KEPUTUSAN, true)) $this->fail('Status keputusan tidak dikenal.');
        if (in_array($status, ['Perlu Perbaikan', 'Ditolak'], true) && $catatan === '') {
            $this->fail('Catatan wajib diisi agar warga tahu alasannya.');
        }
        if (mb_strlen($catatan) > 1000) $this->fail('Catatan maksimal 1000 karakter.');

        $s = Surat::find($surat);
        if (! $s) $this->fail('Pengajuan tidak ditemukan.', 404);

        $s->update([
            'status' => $status,
            'catatan' => $catatan !== '' ? $catatan : null,
            'diverifikasi_oleh' => $rt->id,
            'diverifikasi_pada' => now(),
            // Saat disetujui, surat mendapat kode verifikasi (dipakai halaman /verifikasi/{kode}).
            'kode_verifikasi' => $status === 'Siap Diunduh'
                ? ($s->kode_verifikasi ?? Surat::buatKodeVerifikasi())
                : $s->kode_verifikasi,
        ]);

        return redirect()->route('verifikasi.index')->with('ok', 'Keputusan disimpan.');
    }

    // POST /verifikasi-surat/{id}/prioritas {urgensi, dampak} - pengurus RT menilai sendiri (tidak ditimpa AI lagi).
    public function prioritas(Request $request, int $surat): RedirectResponse
    {
        $s = Surat::find($surat);
        if (! $s) $this->fail('Pengajuan tidak ditemukan.', 404);
        $urgensi = (int) $request->input('urgensi');
        $dampak = (int) $request->input('dampak');
        if ($urgensi < 1 || $urgensi > 5 || $dampak < 1 || $dampak > 5) {
            $this->fail('Nilai urgensi dan dampak harus 1 sampai 5.');
        }

        $s->setKriteria($urgensi, $dampak, 'manual', 'Dinilai oleh ' . $request->user()->nama . '.');

        return redirect()->route('verifikasi.show', $s->id)->with('ok', 'Penilaian disimpan.');
    }

    // POST /verifikasi-surat/{id}/prioritas-ai - minta AI menilai ulang (menimpa penilaian manual).
    public function prioritasAi(int $surat): RedirectResponse
    {
        $s = Surat::find($surat);
        if (! $s) $this->fail('Pengajuan tidak ditemukan.', 404);
        if (! Surat::aiAktif()) {
            $this->fail('Fitur AI belum aktif. Isi GEMINI_API_KEY di file .env.');
        }
        if (! $s->nilaiDenganAi(true)) {
            $this->fail('AI belum bisa memberi rekomendasi saat ini. Coba lagi nanti atau nilai sendiri.');
        }

        return redirect()->route('verifikasi.show', $s->id)->with('ok', 'Prioritas diperbarui oleh AI.');
    }

    // ================= Berkas =================

    // GET /dokumen/{id} - menampilkan dokumen. Hanya pemilik surat atau pengurus RT.
    public function dokumen(Request $request, int $dokumen): BinaryFileResponse
    {
        $user = $request->user();
        $doc = SuratDokumen::with('surat')->find($dokumen);

        if (! $doc || (! $user->isRt() && (int) $doc->surat->user_id !== (int) $user->id)) {
            $this->fail('Dokumen tidak ditemukan.', 404);
        }

        $path = self::UPLOAD_DIR . '/' . basename($doc->nama_file);
        if (! Storage::disk('local')->exists($path)) {
            $this->fail('Berkas tidak ditemukan di server.', 404);
        }

        $nama = str_replace(['"', "\r", "\n"], '', $doc->nama_asli);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $doc->mime,
            'Content-Disposition' => 'inline; filename="' . $nama . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // GET /surat/{id}/pdf - unduh surat yang sudah disetujui sebagai file PDF.
    // Tanda tangan dibiarkan kosong (QR tanda tangan elektronik dinonaktifkan sementara).
    public function pdf(Request $request, int $surat): Response
    {
        $user = $request->user();
        $s = Surat::with(['user', 'verifikator'])->find($surat);

        if (! $s || (! $user->isRt() && (int) $s->user_id !== (int) $user->id)) {
            $this->fail('Pengajuan tidak ditemukan.', 404);
        }
        if ($s->status !== 'Siap Diunduh' || ! $s->kode_verifikasi) {
            $this->fail('Surat belum disetujui sehingga belum dapat diunduh.', 403);
        }

        $pdf = Pdf::loadView('surat-pdf', [
            'surat' => $s,
            'nomor' => $s->nomorSurat(),
            'tanggal' => tgl($s->diverifikasi_pada ?? $s->created_at),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true);

        return $pdf->download(str_replace(' ', '_', $s->jenis) . '_' . $s->no_pengajuan . '.pdf');
    }

    // Validasi lalu simpan file dari input "dokumen" / "dokumen[]" (maks. UPLOAD_MAX_FILE).
    // Semua file dicek dulu; jika ada satu yang tidak valid, tidak ada file yang disimpan.
    // Mengembalikan daftar data untuk tabel surat_dokumen.
    private function simpanUploads(Request $request): array
    {
        $files = $request->file('dokumen');
        $files = array_values(array_filter(is_array($files) ? $files : [$files]));

        if (! $files) $this->fail('Unggah KTP dan Kartu Keluarga terlebih dahulu.');
        if (count($files) > self::UPLOAD_MAX_FILE) $this->fail('Maksimal ' . self::UPLOAD_MAX_FILE . ' file per pengiriman.');

        // Tipe file dicek dari isi file, bukan dari nama/ekstensi kiriman browser.
        $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        $siap = [];
        /** @var UploadedFile $f */
        foreach ($files as $f) {
            $label = '"' . basename($f->getClientOriginalName()) . '"';
            if (in_array($f->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $this->fail("File $label melebihi 5 MB.");
            }
            if (! $f->isValid()) $this->fail("File $label gagal diunggah. Coba lagi.");
            if ($f->getSize() <= 0 || $f->getSize() > self::UPLOAD_MAX) $this->fail("File $label melebihi 5 MB.");

            $mime = $f->getMimeType();
            if (! isset($allowed[$mime])) $this->fail("File $label harus berformat PDF, JPG, atau PNG.");

            $asli = preg_replace('/[^\w.\- ]+/u', '_', basename($f->getClientOriginalName()));
            $siap[] = [
                'file' => $f,
                'nama_asli' => mb_substr($asli !== '' ? $asli : 'dokumen.' . $allowed[$mime], 0, 255),
                'nama_file' => bin2hex(random_bytes(16)) . '.' . $allowed[$mime],
                'mime' => $mime,
                'ukuran' => (int) $f->getSize(),
            ];
        }

        $hasil = [];
        foreach ($siap as $s) {
            if (! $s['file']->storeAs(self::UPLOAD_DIR, $s['nama_file'], 'local')) {
                $this->hapusUploads($hasil);
                $this->fail('File gagal disimpan.', 500);
            }
            unset($s['file']);
            $hasil[] = $s;
        }

        return $hasil;
    }

    // Hapus file yang sudah tersimpan (dipakai saat penyimpanan ke database gagal).
    private function hapusUploads(array $docs): void
    {
        foreach ($docs as $d) {
            Storage::disk('local')->delete(self::UPLOAD_DIR . '/' . $d['nama_file']);
        }
    }
}
