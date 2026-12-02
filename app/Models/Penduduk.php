<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Data kependudukan (menu Data Warga) yang dikelola pengurus RT.
// Anggota satu keluarga punya No KK yang sama. No KK juga menghubungkan ke rumah di Kas Warga
// (kas_warga.no_kk) dan ke akun warga (users.no_kk / users.nik).
class Penduduk extends Model
{
    protected $table = 'penduduk';

    protected $fillable = ['nik', 'no_kk', 'nama', 'alamat', 'hubungan'];

    public const HUBUNGAN = ['Kepala Keluarga', 'Istri', 'Suami', 'Anak', 'Lainnya'];

    // Urutan anggota dalam satu KK.
    public const URUT_HUBUNGAN = "FIELD(hubungan, 'Kepala Keluarga', 'Suami', 'Istri', 'Anak', 'Lainnya')";

    // Semua anggota keluarga dengan No KK yang sama (termasuk dirinya).
    public function anggotaKk(): HasMany
    {
        return $this->hasMany(self::class, 'no_kk', 'no_kk')->orderByRaw(self::URUT_HUBUNGAN)->orderBy('nama');
    }

    // Rumah (baris iuran) keluarga ini di menu Kas Warga.
    public function rumah(): HasOne
    {
        return $this->hasOne(KasWarga::class, 'no_kk', 'no_kk');
    }

    // Akun login warga yang memakai NIK ini (jika ada).
    public function akun(): HasOne
    {
        return $this->hasOne(User::class, 'nik', 'nik');
    }
}
