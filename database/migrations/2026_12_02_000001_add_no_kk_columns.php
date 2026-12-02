<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nomor Kartu Keluarga (No KK) sebagai penghubung data:
//   penduduk.no_kk   anggota keluarga (satu KK bisa banyak NIK)
//   kas_warga.no_kk  rumah/keluarga yang membayar iuran (satu KK = satu baris iuran)
//   users.no_kk      akun warga (dicocokkan dengan Data Warga saat mendaftar)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penduduk', function (Blueprint $table) {
            $table->char('no_kk', 16)->nullable()->after('nik')->index();
        });
        Schema::table('kas_warga', function (Blueprint $table) {
            $table->char('no_kk', 16)->nullable()->after('id')->unique();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->char('no_kk', 16)->nullable()->after('nik')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('no_kk'));
        Schema::table('kas_warga', fn (Blueprint $t) => $t->dropColumn('no_kk'));
        Schema::table('penduduk', fn (Blueprint $t) => $t->dropColumn('no_kk'));
    }
};
