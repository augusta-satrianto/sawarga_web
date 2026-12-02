<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Data kependudukan (menu Data Warga) yang dikelola pengurus RT. Terpisah dari akun login warga.
class Penduduk extends Model
{
    protected $table = 'penduduk';

    protected $fillable = ['nik', 'nama', 'alamat', 'hubungan'];

    public const HUBUNGAN = ['Kepala Keluarga', 'Istri', 'Suami', 'Anak', 'Lainnya'];
}
