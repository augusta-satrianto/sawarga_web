<?php

namespace Database\Seeders;

use App\Http\Controllers\LaporanController;
use App\Http\Controllers\SuratController;
use App\Models\KasIuran;
use App\Models\KasIuranBulan;
use App\Models\KasPengeluaran;
use App\Models\KasWarga;
use App\Models\Laporan;
use App\Models\Penduduk;
use App\Models\Surat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Data contoh untuk pengembangan lokal. Semua nama, NIK, dan No KK fiktif.
//
//   php artisan db:seed                 isi data contoh (hanya jika tabel users masih kosong)
//   php artisan migrate:fresh --seed    KOSONGKAN semua tabel + dokumen/foto upload, lalu isi ulang
//
// Akun contoh (JANGAN dipakai di hosting/produksi):
//   Pengurus RT : ketua.rt   / rt24rahasia
//   Warga       : budi       / warga123   (KK 3273010101260001, Kepala Keluarga)
//                 siti       / warga123   (KK 3273010101260001, Istri - satu KK dengan budi)
//                 ahmad      / warga123   (KK 3273010101260002, Kepala Keluarga)
//                 dewi       / warga123   (KK 3273010101260003, Kepala Keluarga)
//
// Data saling terhubung lewat No KK dan NIK:
//   Data Warga (penduduk)  : anggota per KK
//   Kas Warga (kas_warga)  : satu rumah = satu KK yang membayar iuran
//   Akun warga (users)     : NIK + No KK sama dengan Data Warga
class DatabaseSeeder extends Seeder
{
    // Keluarga contoh: No KK => [blok/no rumah, iuran per bulan, keterangan kas, anggota [NIK, nama, hubungan, username|null]]
    private const KELUARGA = [
        '3273010101260001' => ['A1 No. 01', 30000, 'Ada', [
            ['3273011208900004', 'Budi Santoso', 'Kepala Keluarga', 'budi'],
            ['3273015411920006', 'Siti Aminah', 'Istri', 'siti'],
            ['3273010503150001', 'Rafi Santoso', 'Anak', null],
        ]],
        '3273010101260002' => ['A1 No. 02', 30000, 'Ada', [
            ['3273011807850002', 'Ahmad Fauzi', 'Kepala Keluarga', 'ahmad'],
            ['3273014402880003', 'Nur Aisyah', 'Istri', null],
            ['3273016207120004', 'Zahra Fauzi', 'Anak', null],
        ]],
        '3273010101260003' => ['A2 No. 05', 30000, 'Ada', [
            ['3273016509900009', 'Dewi Lestari', 'Kepala Keluarga', 'dewi'],
            ['3273011010120005', 'Galih Pratama', 'Anak', null],
        ]],
        '3273010101260004' => ['A2 No. 07', 30000, 'Visit', [
            ['3273012303800007', 'Andi Pratama', 'Kepala Keluarga', null],
            ['3273015005830011', 'Rina Kurnia', 'Istri', null],
        ]],
        '3273010101260005' => ['B1 No. 03', 30000, 'Ada', [
            ['3273010909780012', 'Hendra Saputra', 'Kepala Keluarga', null],
            ['3273014712800013', 'Maya Sari', 'Istri', null],
            ['3273010204080014', 'Bima Saputra', 'Anak', null],
            ['3273016611110015', 'Citra Saputra', 'Anak', null],
        ]],
        '3273010101260006' => ['B1 No. 06', 30000, 'Pengurus', [
            ['3273011501750016', 'Agus Setiawan', 'Kepala Keluarga', null],
            ['3273015203770017', 'Lina Marlina', 'Istri', null],
        ]],
        '3273010101260007' => ['C1 No. 01', 50000, 'Ruko', [
            ['3273016107830008', 'Nina Herlina', 'Kepala Keluarga', null],
        ]],
        '3273010101260008' => ['C1 No. 04', 20000, 'Ada', [
            ['3273011502950010', 'Fajar Nugraha', 'Kepala Keluarga', null],
        ]],
    ];

    // Nomor WhatsApp akun warga contoh.
    private const WA = ['budi' => '081234567801', 'siti' => '081234567802', 'ahmad' => '081234567803', 'dewi' => '081234567804'];

    public function run(): void
    {
        if (User::exists()) {
            $this->command->error('Tabel users sudah berisi data. Jalankan `php artisan migrate:fresh --seed` untuk mengosongkan dan mengisi ulang.');

            return;
        }

        // Tabel kosong: hapus juga dokumen/foto lama yang tersisa di folder upload.
        $disk = Storage::disk('local');
        $disk->delete($disk->files(SuratController::UPLOAD_DIR));
        $disk->delete($disk->files(LaporanController::FOTO_DIR));

        DB::transaction(function () {
            $akun = $this->wargaDanAkun();
            $this->suratContoh($akun);
            $this->laporanContoh($akun);
            $this->kasContoh($akun['ketua.rt']->id);
        });
    }

    // Data Warga per KK + akun login (RT dan 4 warga) dengan NIK/No KK yang sama.
    private function wargaDanAkun(): array
    {
        // Pengurus RT juga warga (Agus Setiawan, KK ...0006), tetapi akun RT tidak memakai NIK.
        $akun = ['ketua.rt' => User::create([
            'username' => 'ketua.rt', 'password' => 'rt24rahasia', 'role' => 'rt',
            'nama' => 'Agus Setiawan', 'wa' => '081200000024', 'alamat' => 'Blok B1 No. 06',
        ])];

        $jiwa = 0;
        foreach (self::KELUARGA as $noKk => [$rumah, , , $anggota]) {
            foreach ($anggota as [$nik, $nama, $hubungan, $username]) {
                $alamat = 'Blok ' . $rumah;
                Penduduk::create(['nik' => $nik, 'no_kk' => $noKk, 'nama' => $nama, 'alamat' => $alamat, 'hubungan' => $hubungan]);
                $jiwa++;
                if ($username) {
                    $akun[$username] = User::create([
                        'username' => $username, 'password' => 'warga123', 'role' => 'warga',
                        'nama' => $nama, 'nik' => $nik, 'no_kk' => $noKk, 'wa' => self::WA[$username], 'alamat' => $alamat,
                    ]);
                }
            }
        }
        $this->command->info('Data warga: ' . $jiwa . ' jiwa dalam ' . count(self::KELUARGA) . ' KK. Akun: ' . count($akun));

        return $akun;
    }

    // Pengajuan surat contoh, masing-masing dengan 2 dokumen PDF contoh.
    private function suratContoh(array $akun): void
    {
        $disk = Storage::disk('local');
        // [username, jenis, keperluan, status, catatan, dibuat (hari lalu), diverifikasi (hari lalu / null), urgensi, dampak]
        $surat = [
            ['budi', 'Surat Pengantar Nikah', 'Persyaratan administrasi pernikahan di KUA.', 'Ditolak',
                'Alamat pada KTP tidak sesuai dengan wilayah RT 24. Lampirkan bukti domisili.', 20, 18, 3, 4],
            ['budi', 'Surat Keterangan Usaha', 'Pengajuan pinjaman modal usaha kuliner rumahan.', 'Siap Diunduh', null, 12, 10, 3, 4],
            ['budi', 'Surat Pengantar SKCK', 'Persyaratan melamar pekerjaan, batas pendaftaran minggu depan.', 'Perlu Perbaikan',
                'Foto KTP kurang jelas. Mohon unggah kembali.', 6, 5, 4, 4],
            ['budi', 'Surat Keterangan Domisili', 'Administrasi pembukaan rekening bank.', 'Diproses', null, 3, 2, 3, 3],
            ['dewi', 'Surat Keterangan Tidak Mampu', 'Pengajuan keringanan biaya sekolah anak.', 'Menunggu Verifikasi', null, 2, null, 3, 5],
            ['ahmad', 'Surat Pengantar SKCK', 'Persyaratan melamar pekerjaan.', 'Menunggu Verifikasi', null, 1, null, 3, 4],
            ['siti', 'Surat Keterangan Domisili', 'Administrasi pendaftaran sekolah anak.', 'Menunggu Verifikasi', null, 0, null, 3, 3],
        ];

        foreach ($surat as [$username, $jenis, $keperluan, $status, $catatan, $hari, $verif, $urg, $dam]) {
            $dibuat = now()->subDays($hari)->setTime(9, random_int(0, 59));
            $verifPada = $verif !== null ? now()->subDays($verif)->setTime(14, 10) : null;

            $s = Surat::create([
                'user_id' => $akun[$username]->id,
                'jenis' => $jenis,
                'keperluan' => $keperluan,
                'status' => $status,
                'catatan' => $catatan,
                'prioritas' => Surat::PRIORITAS_DEFAULT,
                'sumber_prioritas' => 'default',
                'diverifikasi_oleh' => $verif !== null ? $akun['ketua.rt']->id : null,
                'diverifikasi_pada' => $verifPada,
                'kode_verifikasi' => $status === 'Siap Diunduh' ? Surat::buatKodeVerifikasi() : null,
            ]);
            $s->forceFill([
                'no_pengajuan' => sprintf('SRT-%s-%03d', $dibuat->format('Y'), $s->id),
                'created_at' => $dibuat,
                'updated_at' => $verifPada ?? $dibuat,
            ]);
            $s->timestamps = false;
            $s->save();
            // Nyalakan lagi: selama timestamps = false, created_at tidak dibaca sebagai tanggal.
            $s->timestamps = true;
            // Nilai awal urgensi/dampak (sumber 'default', jadi masih bisa dinilai ulang oleh AI atau RT).
            $s->setKriteria($urg, $dam, 'default', null);

            $nama = $akun[$username]->nama;
            foreach (['KTP_' . str_replace(' ', '_', $nama) . '.pdf' => 'KTP ' . $nama, 'Kartu_Keluarga.pdf' => 'Kartu Keluarga ' . $nama] as $asli => $judul) {
                $isi = $this->pdfContoh('CONTOH - ' . $judul);
                $file = bin2hex(random_bytes(16)) . '.pdf';
                $disk->put(SuratController::UPLOAD_DIR . '/' . $file, $isi);
                $s->dokumen()->create([
                    'nama_asli' => $asli, 'nama_file' => $file, 'mime' => 'application/pdf',
                    'ukuran' => strlen($isi), 'created_at' => $dibuat,
                ]);
            }
        }
        $this->command->info('Surat contoh: ' . count($surat) . ' (masing-masing 2 dokumen)');
    }

    // Laporan masyarakat contoh dari akun warga.
    private function laporanContoh(array $akun): void
    {
        // [pelapor, judul, lokasi, deskripsi, status, urgensi, dampak, catatan RT, dibuat (hari lalu), selesai (hari lalu)]
        $data = [
            ['budi', 'Genangan air di depan Blok A1', 'Jalan depan Blok A1 No. 01–04',
                'Setelah hujan, air menggenang setinggi kurang lebih 20 cm dan menutup akses jalan. Kondisi ini mengganggu akses sekitar 8 rumah.',
                'Sedang Diproses', 5, 5, 'Saluran sedang dicek bersama petugas kebersihan.', 4, null],
            ['dewi', 'Lampu jalan depan pos ronda mati', 'Depan pos ronda Blok C',
                'Lampu mati sudah lima hari; jalan gelap pada malam hari.', 'Sedang Diproses', 3, 4, null, 6, null],
            ['ahmad', 'Bangku taman warga rusak', 'Taman warga RT 24',
                'Dua bangku taman patah dan berbahaya bagi anak.', 'Sedang Diproses', 2, 3, null, 3, null],
            ['siti', 'Cat pagar balai warga mengelupas', 'Balai warga RT 24',
                'Cat pagar balai warga mengelupas.', 'Sedang Diproses', 1, 1, null, 2, null],
            ['budi', 'Pohon condong ke jalan', 'Dekat pos ronda Blok A',
                'Pohon besar condong ke jalan dan dikhawatirkan tumbang saat hujan angin.', 'Selesai', 4, 4,
                'Pohon sudah dipangkas bersama warga.', 20, 18],
        ];

        foreach ($data as [$u, $judul, $lokasi, $deskripsi, $status, $urg, $dam, $catatan, $hari, $selesai]) {
            $dibuat = now()->subDays($hari)->setTime(8, random_int(0, 59));
            $l = Laporan::create([
                'user_id' => $akun[$u]->id,
                'judul' => $judul,
                'lokasi' => $lokasi,
                'deskripsi' => $deskripsi,
                'status' => $status,
                'urgensi' => $urg,
                'dampak' => $dam,
                'catatan' => $catatan,
                'ditangani_oleh' => $catatan ? $akun['ketua.rt']->id : null,
                'selesai_pada' => $selesai !== null ? now()->subDays($selesai)->setTime(15, 0) : null,
            ]);
            // created_at tidak ada di $fillable, jadi diisi langsung tanpa timestamp otomatis.
            $l->no_laporan = sprintf('LAP-%s-%03d', $dibuat->format('Y'), $l->id);
            $l->created_at = $dibuat;
            $l->updated_at = $selesai !== null ? $l->selesai_pada : $dibuat;
            $l->timestamps = false;
            $l->save();
        }
        $this->command->info('Laporan contoh: ' . count($data));
    }

    // Kas Warga: satu rumah per KK (ditautkan lewat no_kk), pembayaran iuran, setoran gabungan, dan pengeluaran.
    // Data asli bisa diimpor dari Excel: php artisan sawarga:impor-kas "file.xlsx" --hapus
    private function kasContoh(int $rtId): void
    {
        $th = (int) now()->year;
        $rumah = [];
        foreach (self::KELUARGA as $noKk => [$no, $nominal, $ket, $anggota]) {
            $rumah[$noKk] = KasWarga::create([
                'no_kk' => $noKk, 'no_rumah' => $no, 'nama' => $anggota[0][1], 'nominal_iuran' => $nominal, 'keterangan' => $ket,
            ]);
        }
        // Rumah tanpa KK (kosong) tetap boleh ada di Kas.
        KasWarga::create(['no_rumah' => 'A2 No. 02', 'nama' => null, 'nominal_iuran' => 30000, 'keterangan' => 'Rumah Kosong']);

        // [No KK, tanggal bayar (bulan-hari), bulan yang dibayar, metode, catatan]
        $bayar = [
            ['3273010101260001', '01-05', [1, 2, 3], 'Transfer', 'Bulan Jan - Mar'],
            ['3273010101260002', '01-10', [1], 'Tunai', null],
            ['3273010101260004', '01-12', [1, 2, 3, 4, 5, 6], 'Transfer', 'Bulan Jan - Jun'],
            ['3273010101260008', '02-03', [1, 2], 'Tunai', null],
            ['3273010101260002', '02-08', [2], 'Tunai', null],
            ['3273010101260007', '02-15', [1, 2, 3], 'Transfer', null],
            ['3273010101260002', '03-09', [3], 'Tunai', null],
            ['3273010101260005', '03-20', [1, 2, 3], 'Tunai', null],
            ['3273010101260006', '03-21', [1, 2, 3, 4], 'Tunai', null],
            ['3273010101260001', '04-04', [4, 5, 6], 'Transfer', 'Bulan Apr - Jun'],
            ['3273010101260003', '04-10', [1, 2, 3, 4], 'Transfer', 'Bulan Jan - Apr'],
        ];
        foreach ($bayar as [$noKk, $tgl, $bulan, $metode, $catatan]) {
            $w = $rumah[$noKk];
            $iuran = KasIuran::create([
                'tanggal' => "$th-$tgl", 'kas_warga_id' => $w->id, 'total' => $w->nominal_iuran * count($bulan),
                'metode' => $metode, 'catatan' => $catatan, 'dicatat_oleh' => $rtId,
            ]);
            foreach ($bulan as $b) {
                KasIuranBulan::create([
                    'kas_iuran_id' => $iuran->id, 'kas_warga_id' => $w->id, 'tahun' => $th, 'bulan' => $b, 'nominal' => $w->nominal_iuran,
                ]);
            }
        }
        // Setoran gabungan dari kolektor (menambah kas, tidak memberi ceklis).
        KasIuran::create([
            'tanggal' => "$th-01-31", 'uraian' => 'Setoran iuran tunai Blok A-C Januari-Maret (kolektor)',
            'total' => 3200000, 'metode' => 'Tunai', 'dicatat_oleh' => $rtId,
        ]);

        // [tanggal, kategori, peruntukan, uraian, nominal, dibayar kepada]
        $keluar = [
            ['01-07', 'Keamanan', 'Gaji Satpam', 'Gaji keamanan Januari', 750000, 'Petugas keamanan'],
            ['01-15', 'Sampah', null, 'Retribusi sampah DLHK', 375000, 'DLHK'],
            ['01-20', 'Listrik/Fasilitas', 'Token Listrik', 'Token listrik pos satpam', 50000, null],
            ['02-07', 'Keamanan', 'Gaji Satpam', 'Gaji keamanan Februari', 750000, 'Petugas keamanan'],
            ['02-11', 'Kas Sosial', 'Dana Sosial Warga Sakit', 'Menjenguk warga sakit', 100000, null],
            ['02-15', 'Sampah', null, 'Retribusi sampah DLHK', 375000, 'DLHK'],
            ['03-02', 'Acara Warga', 'Rapat Rutin', 'Konsumsi rapat warga', 120000, null],
            ['03-07', 'Keamanan', 'Gaji Satpam', 'Gaji keamanan Maret', 750000, 'Petugas keamanan'],
            ['03-25', 'Administrasi', 'Honor Pengurus', 'Honor RT', 200000, 'Ketua RT'],
        ];
        foreach ($keluar as [$tgl, $kat, $per, $uraian, $nominal, $kepada]) {
            KasPengeluaran::create([
                'tanggal' => "$th-$tgl", 'kategori' => $kat, 'peruntukan' => $per, 'uraian' => $uraian,
                'nominal' => $nominal, 'dibayar_kepada' => $kepada, 'dicatat_oleh' => $rtId,
            ]);
        }
        $this->command->info('Kas contoh: ' . (count($rumah) + 1) . ' rumah (' . count($rumah) . ' ditautkan ke KK), ' . count($bayar) . ' pembayaran');
    }

    // PDF kecil sebagai pengganti dokumen KTP/KK asli.
    private function pdfContoh(string $judul): string
    {
        $teks = 'BT /F1 18 Tf 72 720 Td (' . str_replace(['(', ')'], '', $judul) . ') Tj ET';
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($teks) . " >>\nstream\n$teks\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $off = [];
        foreach ($objs as $i => $o) {
            $off[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }

        return $pdf . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
