<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// laporan  = Laporan Masyarakat (dibuat warga, ditindaklanjuti pengurus RT)
// penduduk = Data Warga (data kependudukan yang dikelola pengurus RT, terpisah dari akun login)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->id();
            $table->string('no_laporan', 20)->nullable()->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul', 150);
            $table->string('lokasi', 150)->nullable();
            $table->text('deskripsi');
            $table->string('foto', 64)->nullable();
            $table->string('foto_mime', 50)->nullable();
            $table->enum('status', ['Sedang Diproses', 'Selesai'])->default('Sedang Diproses');
            // Kriteria rekomendasi prioritas (skala 1-5), dinilai pengurus RT.
            $table->unsignedTinyInteger('urgensi')->default(3);
            $table->unsignedTinyInteger('dampak')->default(3);
            $table->string('catatan', 500)->nullable();
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('penduduk', function (Blueprint $table) {
            $table->id();
            $table->char('nik', 16)->unique();
            $table->string('nama', 100);
            $table->string('alamat', 255);
            $table->enum('hubungan', ['Kepala Keluarga', 'Istri', 'Suami', 'Anak', 'Lainnya'])->default('Kepala Keluarga');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penduduk');
        Schema::dropIfExists('laporan');
    }
};
