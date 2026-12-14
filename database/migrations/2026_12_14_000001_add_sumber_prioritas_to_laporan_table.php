<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Asal penilaian urgensi/dampak laporan (sama seperti surat): default sistem, AI (Gemini), atau pengurus RT.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan', function (Blueprint $table) {
            $table->enum('sumber_prioritas', ['default', 'manual', 'ai'])->default('default')->after('dampak');
            $table->string('alasan_prioritas', 255)->nullable()->after('sumber_prioritas');
        });
    }

    public function down(): void
    {
        Schema::table('laporan', fn (Blueprint $t) => $t->dropColumn(['sumber_prioritas', 'alasan_prioritas']));
    }
};
