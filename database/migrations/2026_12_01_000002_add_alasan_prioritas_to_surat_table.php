<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Alasan singkat dari rekomendasi prioritas AI (atau keterangan perubahan manual oleh RT).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->string('alasan_prioritas', 255)->nullable()->after('sumber_prioritas');
        });
    }

    public function down(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->dropColumn('alasan_prioritas');
        });
    }
};
