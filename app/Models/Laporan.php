<?php

namespace App\Models;

use App\Models\Concerns\PenilaianAi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Laporan Masyarakat dari warga.
class Laporan extends Model
{
    use PenilaianAi;

    protected $table = 'laporan';

    protected $fillable = [
        'no_laporan', 'user_id', 'judul', 'lokasi', 'deskripsi', 'foto', 'foto_mime',
        'status', 'urgensi', 'dampak', 'sumber_prioritas', 'alasan_prioritas', 'catatan', 'ditangani_oleh', 'selesai_pada',
    ];

    protected $casts = ['selesai_pada' => 'datetime'];

    public const STATUS = ['Sedang Diproses', 'Selesai'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    // Lama menunggu dalam hari: sejak laporan masuk sampai selesai (atau sampai sekarang).
    public function lamaMenunggu(): int
    {
        $akhir = $this->selesai_pada ?? now();

        return max(1, (int) ceil($this->created_at->diffInSeconds($akhir, true) / 86400));
    }

    // Pembobotan sama dengan surat: Urgensi 40% + Dampak 40% + Lama menunggu 20% (skala 1-5).
    public function rincianPrioritas(): array
    {
        $hari = $this->lamaMenunggu();
        $nilai = ['urgensi' => (int) $this->urgensi, 'dampak' => (int) $this->dampak, 'lama' => min(5, $hari)];
        $skor = round(array_sum(array_map(fn ($k) => $nilai[$k] * Surat::BOBOT[$k], array_keys(Surat::BOBOT))), 1);

        return [
            'urgensi' => $nilai['urgensi'],
            'dampak' => $nilai['dampak'],
            'lama_hari' => $hari,
            'lama_nilai' => $nilai['lama'],
            'skor' => $skor,
            'prioritas' => Surat::kategori($skor),
        ];
    }

    // Panduan penilaian laporan (dipakai di prompt AI dan ditampilkan ke pengurus RT).
    public const PANDUAN = [
        'urgensi' => [
            5 => 'Bahaya sekarang juga: mengancam keselamatan, kebakaran, banjir masuk rumah, kabel listrik putus',
            4 => 'Perlu ditangani dalam 1-2 hari, mis. akses jalan tertutup atau lampu jalan mati di area rawan',
            3 => 'Perlu ditangani dalam minggu ini',
            2 => 'Bisa dijadwalkan, tidak mendesak',
            1 => 'Usulan atau perbaikan kecil tanpa batas waktu',
        ],
        'dampak' => [
            5 => 'Mengenai seluruh lingkungan RT atau membahayakan banyak orang',
            4 => 'Mengenai banyak rumah (lebih dari 5) atau fasilitas umum penting',
            3 => 'Mengenai beberapa rumah atau satu fasilitas umum',
            2 => 'Mengenai satu-dua rumah saja',
            1 => 'Hampir tidak ada yang terganggu (mis. estetika)',
        ],
    ];

    // Simpan urgensi & dampak beserta asal penilaiannya (default / ai / manual).
    public function setKriteria(int $urgensi, int $dampak, string $sumber, ?string $alasan): void
    {
        $this->forceFill([
            'urgensi' => $urgensi,
            'dampak' => $dampak,
            'sumber_prioritas' => $sumber,
            'alasan_prioritas' => $alasan ? mb_substr($alasan, 0, 250) : null,
        ]);
        // Penilaian prioritas tidak mengubah "terakhir diperbarui" laporan.
        $this->timestamps = false;
        $this->save();
        $this->timestamps = true;
    }

    // Yang dikirim ke AI HANYA judul, lokasi, dan deskripsi laporan (tanpa nama pelapor atau foto).
    protected function promptAi(): array
    {
        $instruksi = self::instruksiAi('laporan masalah lingkungan', self::PANDUAN, 'laporan',
            'seberapa banyak warga yang terganggu atau terancam');
        $data = 'Tanggal hari ini: ' . now()->translatedFormat('d F Y') . "\n"
            . self::bungkusAi('laporan', 'Judul: ' . $this->judul . "\nLokasi: " . ($this->lokasi ?: '-') . "\nDeskripsi: " . $this->deskripsi, 2000);

        return [$instruksi, $data];
    }

    // Alasan singkat sesuai kategori prioritas.
    public const ALASAN = [
        'Tinggi' => 'Mendesak dan perlu segera diperiksa.',
        'Sedang' => 'Berdampak pada beberapa warga.',
        'Rendah' => 'Dampak kecil dan tidak mendesak.',
    ];

    // Teks "pembaruan" yang dilihat pelapor.
    public function pembaruan(): string
    {
        return $this->catatan
            ?: ($this->status === 'Selesai' ? 'Selesai pada ' . tgl($this->selesai_pada ?? $this->updated_at) : 'Laporan diterima pengurus RT');
    }
}
