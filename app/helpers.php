<?php

// Fungsi bantu kecil untuk tampilan Blade.

use Illuminate\Support\Carbon;

if (! function_exists('rp')) {
    // 1500000 -> "Rp 1.500.000" (angka negatif ditulis "− Rp ...").
    function rp(int|float|null $n): string
    {
        $n = (int) round((float) $n);

        return ($n < 0 ? '− ' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    // Tanggal gaya Indonesia: "05 Januari 2026" (atau format lain lewat $format).
    function tgl($tanggal, string $format = 'd F Y'): string
    {
        return $tanggal ? Carbon::parse($tanggal)->locale('id')->translatedFormat($format) : '—';
    }
}

if (! function_exists('koma')) {
    // 3.8 -> "3,8"
    function koma(float|int|null $n, int $desimal = 1): string
    {
        return number_format((float) $n, $desimal, ',', '.');
    }
}

if (! function_exists('tag_warna')) {
    // Kelas warna badge status (sama dengan tampilan lama).
    function tag_warna(?string $s): string
    {
        return match (true) {
            str_contains((string) $s, 'Ditolak') => 'r',
            (bool) preg_match('/Menunggu|Perlu/', (string) $s) => 'w',
            (bool) preg_match('/Diproses|Sudah/', (string) $s) => 'b',
            (bool) preg_match('/Disetujui|Siap|Selesai/', (string) $s) => 'g',
            default => '',
        };
    }
}

if (! function_exists('prio_warna')) {
    function prio_warna(?string $p): string
    {
        return $p === 'Tinggi' ? 'r' : ($p === 'Sedang' ? 'w' : '');
    }
}

if (! function_exists('link_wa')) {
    // Tautan WhatsApp ke pengurus RT (nomor dari akun RT). null jika nomor belum diisi.
    function link_wa(string $pesan): ?string
    {
        $wa = \App\Models\User::waRt();

        return $wa ? 'https://wa.me/' . $wa . '?text=' . rawurlencode($pesan) : null;
    }
}
