<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PendudukController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

// Verifikasi keaslian surat (QR code). Bisa dibuka siapa saja tanpa login.
Route::get('verifikasi/{kode}', [VerifikasiController::class, 'show'])->name('verifikasi');
Route::get('verifikasi/{kode}/qr.svg', [VerifikasiController::class, 'qr'])->name('verifikasi.qr');

// ---------- Belum login ----------
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'formLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::get('daftar', [AuthController::class, 'formDaftar'])->name('daftar');
    Route::post('daftar', [AuthController::class, 'daftar']);
});

// ---------- Sudah login ----------
Route::middleware('auth')->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Berkas (hanya pemilik atau pengurus RT).
    Route::get('dokumen/{dokumen}', [SuratController::class, 'dokumen'])->whereNumber('dokumen')->name('dokumen');
    Route::get('surat/{surat}/pdf', [SuratController::class, 'pdf'])->whereNumber('surat')->name('surat.pdf');
    Route::get('laporan/{laporan}/foto', [LaporanController::class, 'foto'])->whereNumber('laporan')->name('laporan.foto');

    // ----- Warga -----
    Route::middleware('peran:warga')->group(function () {
        Route::get('pengajuan-surat', [SuratController::class, 'create'])->name('surat.create');
        Route::post('pengajuan-surat', [SuratController::class, 'store'])->name('surat.store');
        Route::get('status-surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('status-surat/{surat}', [SuratController::class, 'show'])->whereNumber('surat')->name('surat.show');
        Route::post('status-surat/{surat}/perbaikan', [SuratController::class, 'perbaikan'])->whereNumber('surat')->name('surat.perbaikan');

        Route::get('buat-laporan', [LaporanController::class, 'create'])->name('laporan.create');
        Route::post('buat-laporan', [LaporanController::class, 'store'])->name('laporan.store');
        Route::get('laporan-saya', [LaporanController::class, 'saya'])->name('laporan.saya');
    });

    // ----- Pengurus RT -----
    Route::middleware('peran:rt')->group(function () {
        Route::get('data-warga', [PendudukController::class, 'index'])->name('penduduk.index');
        Route::post('data-warga', [PendudukController::class, 'store'])->name('penduduk.store');
        Route::put('data-warga/{penduduk}', [PendudukController::class, 'update'])->whereNumber('penduduk')->name('penduduk.update');
        Route::delete('data-warga/{penduduk}', [PendudukController::class, 'destroy'])->whereNumber('penduduk')->name('penduduk.destroy');

        Route::get('verifikasi-surat', [SuratController::class, 'verifikasi'])->name('verifikasi.index');
        Route::get('verifikasi-surat/{surat}', [SuratController::class, 'periksa'])->whereNumber('surat')->name('verifikasi.show');
        Route::post('verifikasi-surat/{surat}/keputusan', [SuratController::class, 'keputusan'])->whereNumber('surat')->name('verifikasi.keputusan');
        Route::post('verifikasi-surat/{surat}/prioritas', [SuratController::class, 'prioritas'])->whereNumber('surat')->name('verifikasi.prioritas');
        Route::post('verifikasi-surat/{surat}/prioritas-ai', [SuratController::class, 'prioritasAi'])->whereNumber('surat')->name('verifikasi.prioritas-ai');

        Route::get('laporan-masyarakat', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan-masyarakat/{laporan}', [LaporanController::class, 'show'])->whereNumber('laporan')->name('laporan.show');
        Route::post('laporan-masyarakat/{laporan}/tindak', [LaporanController::class, 'tindak'])->whereNumber('laporan')->name('laporan.tindak');
        Route::post('laporan-masyarakat/{laporan}/prioritas-ai', [LaporanController::class, 'prioritasAi'])->whereNumber('laporan')->name('laporan.prioritas-ai');
        Route::get('prioritas-laporan', [LaporanController::class, 'prioritas'])->name('laporan.prioritas');

        // Kas Warga. Tab: rekap, input-iuran, pelaporan-iuran, pengeluaran, data-rumah, petunjuk.
        Route::post('kas-warga/iuran', [KasController::class, 'simpanIuran'])->name('kas.iuran.store');
        Route::delete('kas-warga/iuran/{iuran}', [KasController::class, 'hapusIuran'])->whereNumber('iuran')->name('kas.iuran.destroy');
        Route::post('kas-warga/pengeluaran', [KasController::class, 'simpanPengeluaran'])->name('kas.pengeluaran.store');
        Route::put('kas-warga/pengeluaran/{pengeluaran}', [KasController::class, 'simpanPengeluaran'])->whereNumber('pengeluaran')->name('kas.pengeluaran.update');
        Route::delete('kas-warga/pengeluaran/{pengeluaran}', [KasController::class, 'hapusPengeluaran'])->whereNumber('pengeluaran')->name('kas.pengeluaran.destroy');
        Route::post('kas-warga/rumah', [KasController::class, 'simpanWarga'])->name('kas.rumah.store');
        Route::put('kas-warga/rumah/{rumah}', [KasController::class, 'simpanWarga'])->whereNumber('rumah')->name('kas.rumah.update');
        Route::delete('kas-warga/rumah/{rumah}', [KasController::class, 'hapusWarga'])->whereNumber('rumah')->name('kas.rumah.destroy');
        Route::get('kas-warga/{tab}/csv', [KasController::class, 'csv'])
            ->where('tab', 'rekap|input-iuran|pelaporan-iuran|pengeluaran|data-rumah')->name('kas.csv');
        Route::get('kas-warga/{tab?}', [KasController::class, 'index'])
            ->where('tab', 'rekap|input-iuran|pelaporan-iuran|pengeluaran|data-rumah|petunjuk')->name('kas.index');
    });
});
