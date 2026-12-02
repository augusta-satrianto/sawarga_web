<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kriteria pembobotan prioritas surat (skala 1-5), sama seperti laporan masyarakat.
// Skor = urgensi 40% + dampak 40% + lama menunggu 20% (lama menunggu dihitung otomatis).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->unsignedTinyInteger('urgensi')->default(3)->after('prioritas');
            $table->unsignedTinyInteger('dampak')->default(3)->after('urgensi');
        });
    }

    public function down(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->dropColumn(['urgensi', 'dampak']);
        });
    }
};
