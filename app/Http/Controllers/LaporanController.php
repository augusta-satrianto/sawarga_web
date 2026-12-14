<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

// Laporan Masyarakat: warga membuat laporan, pengurus RT menilai prioritas dan menindaklanjuti.
class LaporanController extends Controller
{
    // Folder foto laporan di disk "local" (storage/app/private), tidak bisa diakses langsung dari browser.
    public const FOTO_DIR = 'laporan';

    private const FOTO_MAX = 5 * 1024 * 1024;

    // ================= Warga =================

    // GET /buat-laporan
    public function create(): View
    {
        return view('warga.buat-laporan');
    }

    // POST /buat-laporan (judul, lokasi, deskripsi, foto opsional JPG/PNG maks. 5 MB)
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $judul = $this->teks($request->input('judul'), 150);
        $lokasi = $this->teks($request->input('lokasi'), 150);
        $deskripsi = trim((string) $request->input('deskripsi'));

        if ($judul === '' || $deskripsi === '') {
            $this->fail('Judul dan deskripsi laporan wajib diisi.');
        }
        if (mb_strlen($deskripsi) > 3000) {
            $this->fail('Deskripsi maksimal 3000 karakter.');
        }

        [$foto, $mime] = $this->simpanFoto($request);

        try {
            $laporan = DB::transaction(function () use ($user, $judul, $lokasi, $deskripsi, $foto, $mime) {
                $l = Laporan::create([
                    'user_id' => $user->id,
                    'judul' => $judul,
                    'lokasi' => $lokasi ?: null,
                    'deskripsi' => $deskripsi,
                    'foto' => $foto,
                    'foto_mime' => $mime,
                ]);
                $l->update(['no_laporan' => sprintf('LAP-%s-%03d', $l->created_at->format('Y'), $l->id)]);

                return $l;
            });
        } catch (Throwable $e) {
            if ($foto) {
                Storage::disk('local')->delete(self::FOTO_DIR . '/' . $foto);
            }
            throw $e;
        }

        // AI menilai urgensi & dampak setelah respons dikirim (warga tidak menunggu). Jika AI mati/gagal, tetap 3/3.
        if (Laporan::aiAktif()) {
            $id = $laporan->id;
            app()->terminating(fn () => Laporan::find($id)?->nilaiDenganAi());
        }

        return redirect()->route('laporan.saya')->with('ok', 'Laporan terkirim.');
    }

    // GET /laporan-saya
    public function saya(Request $request): View
    {
        $laporan = Laporan::where('user_id', $request->user()->id)->orderByDesc('created_at')->orderByDesc('id')->get();

        return view('warga.laporan-saya', [
            'laporan' => $laporan,
            'wa' => link_wa('Halo Ketua RT 24, saya ingin mengonfirmasi laporan yang sudah saya kirim atau masih lama diproses.'),
        ]);
    }

    // ================= Pengurus RT =================

    // GET /laporan-masyarakat?q=&status=
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), Laporan::STATUS, true) ? $request->query('status') : '';

        $laporan = Laporan::with('user')
            ->when($q !== '', fn ($w) => $w->where('judul', 'like', '%' . $q . '%'))
            ->when($status !== '', fn ($w) => $w->where('status', $status))
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        return view('rt.laporan', compact('laporan', 'q', 'status'));
    }

    // GET /prioritas-laporan - laporan aktif, diurutkan dari skor tertinggi.
    public function prioritas(): View
    {
        $laporan = Laporan::where('status', '!=', 'Selesai')->get()
            ->sortByDesc(fn (Laporan $l) => $l->rincianPrioritas()['skor'])->values();

        return view('rt.prioritas', compact('laporan'));
    }

    // GET /laporan-masyarakat/{id}?dari=prioritas
    public function show(Request $request, int $laporan): View
    {
        $l = Laporan::with(['user', 'penangan'])->find($laporan);
        if (! $l) $this->fail('Laporan tidak ditemukan.', 404);

        return view('rt.laporan-detail', [
            'l' => $l,
            'dariPrioritas' => $request->query('dari') === 'prioritas',
            'aiAktif' => Laporan::aiAktif(),
        ]);
    }

    // POST /laporan-masyarakat/{id}/tindak {status, urgensi, dampak, catatan}
    public function tindak(Request $request, int $laporan): RedirectResponse
    {
        $l = Laporan::find($laporan);
        if (! $l) $this->fail('Laporan tidak ditemukan.', 404);

        $status = $request->input('status');
        $urgensi = (int) $request->input('urgensi');
        $dampak = (int) $request->input('dampak');
        $catatan = $this->teks($request->input('catatan'), 500);

        if (! in_array($status, Laporan::STATUS, true)) {
            $this->fail('Status tidak valid.');
        }
        if ($urgensi < 1 || $urgensi > 5 || $dampak < 1 || $dampak > 5) {
            $this->fail('Nilai urgensi dan dampak harus 1 sampai 5.');
        }

        // Urgensi/dampak diubah RT = penilaian manual (tidak ditimpa AI lagi).
        if ($urgensi !== (int) $l->urgensi || $dampak !== (int) $l->dampak) {
            $l->sumber_prioritas = 'manual';
            $l->alasan_prioritas = 'Dinilai oleh ' . $request->user()->nama . '.';
        }
        $l->fill([
            'status' => $status,
            'urgensi' => $urgensi,
            'dampak' => $dampak,
            'ditangani_oleh' => $request->user()->id,
            'selesai_pada' => $status === 'Selesai' ? ($l->selesai_pada ?? now()) : null,
        ]);
        // Catatan kosong berarti catatan lama tetap dipakai.
        if ($catatan !== '') {
            $l->catatan = $catatan;
        }
        $l->save();

        return redirect()->route('laporan.show', ['laporan' => $l->id, 'dari' => $request->input('dari')])
            ->with('ok', 'Perubahan disimpan.');
    }

    // POST /laporan-masyarakat/{id}/prioritas-ai - minta AI menilai ulang (menimpa penilaian manual).
    public function prioritasAi(Request $request, int $laporan): RedirectResponse
    {
        $l = Laporan::find($laporan);
        if (! $l) $this->fail('Laporan tidak ditemukan.', 404);
        if (! Laporan::aiAktif()) $this->fail('Fitur AI belum aktif. Isi GEMINI_API_KEY di file .env.');
        if (! $l->nilaiDenganAi(true)) {
            $this->fail('AI belum bisa memberi rekomendasi saat ini. Coba lagi nanti atau nilai sendiri.');
        }

        return redirect()->route('laporan.show', ['laporan' => $l->id, 'dari' => $request->input('dari')])
            ->with('ok', 'Prioritas diperbarui oleh AI.');
    }

    // ================= Berkas =================

    // GET /laporan/{id}/foto - hanya pelapor atau pengurus RT.
    public function foto(Request $request, int $laporan): BinaryFileResponse
    {
        $user = $request->user();
        $l = Laporan::find($laporan);

        if (! $l || ! $l->foto || (! $user->isRt() && (int) $l->user_id !== (int) $user->id)) {
            $this->fail('Foto tidak ditemukan.', 404);
        }

        $path = self::FOTO_DIR . '/' . basename($l->foto);
        if (! Storage::disk('local')->exists($path)) {
            $this->fail('Berkas tidak ditemukan di server.', 404);
        }

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $l->foto_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // Simpan foto opsional dari input "foto". Tipe dicek dari isi file. Mengembalikan [nama_file, mime] atau [null, null].
    private function simpanFoto(Request $request): array
    {
        $f = $request->file('foto');
        if (! $f) {
            return [null, null];
        }
        if (is_array($f)) {
            $this->fail('Hanya satu foto per laporan.');
        }
        if (in_array($f->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f->getSize() > self::FOTO_MAX) {
            $this->fail('Foto melebihi 5 MB.');
        }
        if (! $f->isValid() || $f->getSize() <= 0) {
            $this->fail('Foto gagal diunggah. Coba lagi.');
        }

        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$f->getMimeType()] ?? null;
        if (! $ext) {
            $this->fail('Foto harus berformat JPG atau PNG.');
        }

        $nama = bin2hex(random_bytes(16)) . '.' . $ext;
        if (! $f->storeAs(self::FOTO_DIR, $nama, 'local')) {
            $this->fail('Foto gagal disimpan.', 500);
        }

        return [$nama, $f->getMimeType()];
    }

    private function teks($v, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $v)), 0, $max);
    }
}
