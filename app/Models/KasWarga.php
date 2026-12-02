<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Satu rumah/keluarga pada sheet "Data Warga" di laporan keuangan (bukan akun login).
// no_kk menghubungkan rumah ini ke anggota keluarga di menu Data Warga (penduduk).
class KasWarga extends Model
{
    protected $table = 'kas_warga';

    protected $fillable = ['no_kk', 'no_rumah', 'nama', 'nominal_iuran', 'keterangan'];

    public const KETERANGAN = ['Ada', 'Visit', 'Rumah Kosong', 'Ruko', 'Pengurus'];

    public function iuran(): HasMany
    {
        return $this->hasMany(KasIuran::class);
    }

    // Anggota keluarga (Data Warga) dengan No KK yang sama.
    public function anggota(): HasMany
    {
        return $this->hasMany(Penduduk::class, 'no_kk', 'no_kk')->orderByRaw(Penduduk::URUT_HUBUNGAN)->orderBy('nama');
    }

    // "A0 No. 01 - Ibu Maria"
    public function label(): string
    {
        return $this->no_rumah . ($this->nama ? ' - ' . $this->nama : '');
    }
}
