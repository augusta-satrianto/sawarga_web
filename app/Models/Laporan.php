<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Laporan Masyarakat dari warga.
class Laporan extends Model
{
    protected $table = 'laporan';

    protected $fillable = [
        'no_laporan', 'user_id', 'judul', 'lokasi', 'deskripsi', 'foto', 'foto_mime',
        'status', 'urgensi', 'dampak', 'catatan', 'ditangani_oleh', 'selesai_pada',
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
