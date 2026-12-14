<?php

namespace App\Models;

use App\Models\Concerns\PenilaianAi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Surat extends Model
{
    use PenilaianAi;

    protected $table = 'surat';

    public const JENIS = [
        'Surat Keterangan Domisili',
        'Surat Pengantar SKCK',
        'Surat Keterangan Usaha',
        'Surat Pengantar Nikah',
        'Surat Keterangan Tidak Mampu',
    ];

    // Keputusan yang boleh diberikan pengurus RT.
    public const KEPUTUSAN = ['Diproses', 'Siap Diunduh', 'Perlu Perbaikan', 'Ditolak'];

    // Prioritas awal untuk setiap pengajuan baru. Tidak diisi oleh warga.
    public const PRIORITAS_DEFAULT = 'Sedang';

    protected $fillable = [
        'no_pengajuan', 'user_id', 'jenis', 'keperluan', 'status', 'catatan',
        'prioritas', 'skor_prioritas', 'sumber_prioritas', 'alasan_prioritas', 'diverifikasi_oleh', 'diverifikasi_pada', 'kode_verifikasi',
        'created_at', 'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'skor_prioritas' => 'float',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Pengurus RT yang memberi keputusan (penanda tangan surat).
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    // Kode unik untuk QR tanda tangan elektronik.
    public static function buatKodeVerifikasi(): string
    {
        return bin2hex(random_bytes(16));
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(SuratDokumen::class)->orderBy('id');
    }

    // ---------- Pembobotan prioritas ----------
    // Skor = Urgensi x 40% + Dampak x 40% + Lama menunggu x 20% (semua skala 1-5), sama dengan laporan masyarakat.
    // Tinggi: skor >= 4,0 | Sedang: 2,5 - 3,9 | Rendah: < 2,5
    public const BOBOT = ['urgensi' => 0.4, 'dampak' => 0.4, 'lama' => 0.2];

    // Panduan penilaian (dipakai di prompt AI dan ditampilkan ke pengurus RT).
    public const PANDUAN = [
        'urgensi' => [
            5 => 'Tenggat 3 hari lagi atau kurang, atau keadaan darurat/kesehatan',
            4 => 'Tenggat dalam 1 minggu',
            3 => 'Ada waktu yang jelas dalam 1 bulan, atau keperluan administrasi umum',
            2 => 'Tidak mendesak, waktunya longgar',
            1 => 'Tanpa tenggat atau hanya untuk arsip',
        ],
        'dampak' => [
            5 => 'Menyangkut kesehatan/keselamatan atau hak penting (biaya rumah sakit, bantuan sosial, beasiswa)',
            4 => 'Kerugian besar jika terlambat (gagal melamar kerja, gagal pinjaman usaha, gagal menikah sesuai jadwal)',
            3 => 'Urusan administrasi tertunda tetapi masih bisa diurus ulang',
            2 => 'Hanya sedikit merepotkan jika terlambat',
            1 => 'Hampir tidak ada akibat jika terlambat',
        ],
    ];

    // Lama menunggu dalam hari: sejak diajukan sampai diputuskan (Siap Diunduh/Ditolak) atau sampai sekarang.
    public function lamaMenunggu(): int
    {
        $akhir = in_array($this->status, ['Siap Diunduh', 'Ditolak'], true) && $this->diverifikasi_pada
            ? $this->diverifikasi_pada : now();

        return max(1, (int) ceil($this->created_at->diffInSeconds($akhir, true) / 86400));
    }

    // Rincian pembobotan saat ini. Lama menunggu dinilai 1-5 (1 hari = 1, 5 hari atau lebih = 5).
    public function rincianPrioritas(): array
    {
        $hari = $this->lamaMenunggu();
        $nilai = ['urgensi' => (int) $this->urgensi, 'dampak' => (int) $this->dampak, 'lama' => min(5, $hari)];
        $skor = round(array_sum(array_map(fn ($k) => $nilai[$k] * self::BOBOT[$k], array_keys(self::BOBOT))), 1);

        return [
            'urgensi' => $nilai['urgensi'],
            'dampak' => $nilai['dampak'],
            'lama_hari' => $hari,
            'lama_nilai' => $nilai['lama'],
            'skor' => $skor,
            'prioritas' => self::kategori($skor),
        ];
    }

    // Urutan tampil: prioritas tertinggi dulu.
    public const URUT_PRIORITAS = ['Tinggi' => 0, 'Sedang' => 1, 'Rendah' => 2];

    // Nomor surat resmi, mis. "002/RT24/XI/2026" (sama di preview dan PDF).
    public function nomorSurat(): string
    {
        $romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $urut = substr((string) $this->no_pengajuan, strrpos((string) $this->no_pengajuan, '-') + 1);

        return $urut . '/RT24/' . $romawi[$this->created_at->month - 1] . '/' . $this->created_at->year;
    }

    public static function kategori(float $skor): string
    {
        return $skor >= 4 ? 'Tinggi' : ($skor >= 2.5 ? 'Sedang' : 'Rendah');
    }

    // Simpan urgensi & dampak lalu hitung ulang skor/prioritas (dipakai AI dan pengurus RT).
    public function setKriteria(int $urgensi, int $dampak, string $sumber, ?string $alasan): void
    {
        $this->forceFill(['urgensi' => $urgensi, 'dampak' => $dampak]);
        $r = $this->rincianPrioritas();
        $this->forceFill([
            'prioritas' => $r['prioritas'],
            'skor_prioritas' => $r['skor'],
            'sumber_prioritas' => $sumber,
            'alasan_prioritas' => $alasan ? mb_substr($alasan, 0, 250) : null,
        ]);
        // Penilaian prioritas tidak mengubah "terakhir diperbarui" surat.
        $this->timestamps = false;
        $this->save();
        $this->timestamps = true;
    }

    // ---------- Rekomendasi prioritas dengan AI (lihat trait PenilaianAi) ----------
    // Yang dikirim ke AI HANYA jenis surat dan teks keperluan (tanpa nama, NIK, alamat, atau dokumen).
    protected function promptAi(): array
    {
        $instruksi = self::instruksiAi('pengajuan surat pengantar', self::PANDUAN, 'keperluan',
            'seberapa besar akibatnya bagi warga jika surat terlambat');
        $data = 'Tanggal hari ini: ' . now()->translatedFormat('d F Y') . "\n"
            . 'Jenis surat: ' . $this->jenis . "\n"
            . self::bungkusAi('keperluan', (string) $this->keperluan, 1000);

        return [$instruksi, $data];
    }
}
