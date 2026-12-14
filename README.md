# SaWarga 24 (Laravel)

Sistem informasi pelayanan warga RT 24 / RW 03 Quanta 2 Kuningan.
Versi Laravel 12 dari proyek `SaWarga` (PHP native). Berjalan di **PHP 8.2+** dan MySQL.

Aplikasi Laravel biasa: halaman dibuat di server dengan **Blade** (`resources/views/`), form dikirim
dengan POST/PUT/DELETE lalu diarahkan kembali (redirect) dengan pesan berhasil/gagal. Tidak ada API JSON.
Semua menu tersambung ke database: **login/daftar akun**, **pengajuan surat** (ajukan, verifikasi pengurus RT,
minta perbaikan, unggah ulang, lihat dokumen, unduh PDF), **laporan masyarakat** (buat laporan + foto,
tindak lanjut dan penilaian prioritas oleh RT), **data warga** (kependudukan), **kas warga**, dan dashboard.
Tombol "Hubungi via WhatsApp" memakai nomor WhatsApp akun pengurus RT.

## Menjalankan di komputer (Laragon)

1. Nyalakan **MySQL** di Laragon (Start All), pastikan PHP yang aktif versi 8.2.
2. Pasang dependensi dan konfigurasi (lewati jika `vendor/` dan `.env` sudah ada):
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Buat database `sawarga_web` (nama bisa diubah di `.env`, bagian `DB_*`):
   ```
   mysql -uroot -e "CREATE DATABASE sawarga_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
4. Buat tabel dan isi data contoh (akun RT, 4 akun warga, 7 surat + dokumen, kas contoh). Daftar akun ada di
   bagian atas `database/seeders/DatabaseSeeder.php`:
   ```
   php artisan migrate --seed
   php artisan migrate:fresh --seed   # kosongkan semua data lalu isi ulang
   ```
   Untuk pemakaian sungguhan, lewati seeder dan buat akun pengurus RT sendiri (password diketik saat diminta):
   ```
   php artisan migrate
   php artisan sawarga:buat-rt ketua.rt "Nama Ketua RT"
   ```
5. Jalankan server lalu buka `http://localhost:8000`:
   ```
   php artisan serve
   ```
   Atau lewat Laragon: arahkan document root ke folder `public/`.

Akun warga dibuat sendiri lewat tombol **Daftar sekarang** di halaman login.

## Struktur

```
routes/web.php                    Semua alamat halaman dan aksi form
app/Http/Controllers/
  Controller.php                  fail(): kembali ke form dengan pesan kesalahan (403/404: halaman error)
  AuthController.php              login, daftar, logout
  DashboardController.php         dashboard warga / pengurus RT
  SuratController.php             pengajuan & status surat (warga), verifikasi + prioritas (RT), dokumen, PDF
  LaporanController.php           buat laporan & laporan saya (warga), daftar/detail/prioritas/tindak lanjut (RT), foto
  PendudukController.php          data warga (kependudukan): daftar, tambah, ubah, hapus
  KasController.php               menu Kas Warga (rekap, iuran, pelaporan, pengeluaran, data rumah, CSV)
  VerifikasiController.php        halaman publik /verifikasi/{kode}
app/Http/Middleware/Peran.php     batasi halaman per peran (peran:rt / peran:warga)
app/Models/                       User, Surat, SuratDokumen, Laporan, Penduduk, KasWarga, KasIuran, KasIuranBulan,
                                  KasPengeluaran
app/helpers.php                   fungsi kecil untuk tampilan: rp(), tgl(), koma(), tag_warna(), link_wa()
resources/views/
  layouts/app.blade.php           kerangka halaman setelah login (sidebar + header)
  layouts/tamu.blade.php          kerangka halaman login / daftar
  components/ikon.blade.php       ikon: <x-ikon n="home" />
  auth/  warga/  rt/  kas/        halaman per bagian
  errors/                         halaman 403, 404, 500
  surat-pdf.blade.php             isi PDF surat
public/css/style.css              tampilan
public/js/ui.js                   interaksi kecil (tema, menu HP, konfirmasi hapus, form iuran); halaman tetap jalan tanpa ini
database/migrations/              struktur tabel
database/seeders/DatabaseSeeder.php  data contoh
routes/console.php                perintah `sawarga:buat-rt`, `sawarga:impor-kas`, `sawarga:prioritas-ai`
storage/app/private/uploads/      dokumen KTP/KK (nama file acak, tidak bisa diakses langsung)
storage/app/private/laporan/      foto pendukung laporan masyarakat
```

## Alamat halaman

| Warga | Pengurus RT |
|-------|-------------|
| `/dashboard` | `/dashboard` |
| `/pengajuan-surat` | `/data-warga` (`?tambah=1`, `?ubah={id}`, `?q=`) |
| `/status-surat`, `/status-surat/{id}` | `/verifikasi-surat`, `/verifikasi-surat/{id}` |
| `/buat-laporan` | `/laporan-masyarakat`, `/laporan-masyarakat/{id}` |
| `/laporan-saya` | `/prioritas-laporan` |
| | `/kas-warga`, `/kas-warga/input-iuran`, `/kas-warga/pelaporan-iuran`, `/kas-warga/pengeluaran`, `/kas-warga/data-rumah`, `/kas-warga/petunjuk` (semua bisa `?tahun=2026`) |

Juga `/login`, `/daftar`, `/dokumen/{id}`, `/surat/{id}/pdf`, `/laporan/{id}/foto`, dan `/verifikasi/{kode}` (publik).
Jika membuka alamat sebelum login, setelah login langsung diarahkan ke alamat itu.
Alamat yang bukan untuk peran pengguna (mis. warga membuka `/data-warga`) diarahkan ke `/dashboard`.

## Data Warga & Kartu Keluarga (No KK)

Data warga, akun warga, dan rumah di Kas Warga saling terhubung lewat **NIK** dan **No KK**:

- **Data Warga** (pengurus RT) wajib diisi No KK. Daftar warga dikelompokkan per KK; klik No KK untuk melihat
  satu keluarga: anggota, akun login yang sudah dibuat, rumah di Kas Warga, dan iuran yang sudah lunas tahun ini.
  Satu KK hanya boleh punya satu Kepala Keluarga.
- **Kas Warga → Data Warga**: setiap rumah bisa ditautkan ke satu No KK (opsional, karena ada rumah kosong/ruko).
  Nama rumah yang dikosongkan otomatis memakai nama kepala keluarga.
- **Daftar akun warga** meminta No KK dan hubungan dalam KK:
  - NIK sudah ada di Data Warga → No KK harus sama dengan data RT (jika beda, pendaftaran ditolak).
  - NIK belum ada → otomatis ditambahkan ke Data Warga sehingga langsung terlihat di KK-nya oleh RT.

Data contoh (seeder): 18 jiwa dalam 8 KK. budi dan siti satu KK (`3273010101260001`, rumah A1 No. 01).

## Kas Warga

Menu **Kas Warga** (pengurus RT) mengikuti sheet di file Excel *Laporan Keuangan RT*:

| Tab               | Sheet Excel        | Isi                                                                 |
|-------------------|--------------------|---------------------------------------------------------------------|
| Rekap             | Rekap              | Pemasukan, pengeluaran, selisih, saldo kumulatif per bulan (otomatis) |
| Input Iuran       | Input Iuran        | Satu baris per pembayaran: pilih rumah + bulan yang dibayar, atau setoran gabungan |
| Pelaporan Iuran   | Pelaporan Iuran    | Ceklis ✓ per bulan per rumah, otomatis dari Input Iuran + total dibayar |
| Pengeluaran       | Pengeluaran        | Tanggal, kategori, peruntukan, uraian, nominal, dibayarkan kepada    |
| Data Warga        | Data Warga         | Blok/no. rumah, nama, nominal iuran, keterangan                      |
| Petunjuk          | Petunjuk           | Cara pakai                                                          |

Ceklis hanya berasal dari pembayaran per rumah di Input Iuran (tidak ada ceklis manual), sama seperti
rumus sheet Pelaporan Iuran di Excel. Karena itu sheet *Data Iuran Warga* tidak dipakai dan tidak diimpor.
Setoran gabungan menambah pemasukan kas tetapi tidak memberi ceklis.

Perbedaan lain dengan Excel: satu bulan hanya bisa dicatat sekali per rumah, dan saldo kumulatif ikut
membawa sisa kas tahun sebelumnya. Setiap tab bisa diunduh sebagai CSV (`/kas-warga/{tab}/csv?tahun=`).

**Impor data dari Excel** (data hanya masuk ke database lokal, file Excel tidak ikut disimpan di proyek):
```
php artisan sawarga:impor-kas "C:\Users\HP\Downloads\Laporan Keuangan RT 24 Perum Quanta.xlsx" --hapus
```
`--hapus` mengosongkan data kas lama dulu. Tanpa `--hapus`, impor ditolak jika data kas sudah ada.
Perintah `php artisan migrate:fresh --seed` juga mengganti data kas dengan data contoh, jadi impor ulang
setelahnya.

## Tanda tangan elektronik (QR code)

> **Sementara dinonaktifkan di tampilan.** Pratinjau surat dan PDF unduhan menampilkan ruang tanda
> tangan kosong (untuk tanda tangan basah). Kode verifikasi dan halaman `/verifikasi/{kode}` di backend
> tetap berjalan, jadi QR bisa dipasang lagi di `resources/views/warga/surat.blade.php` (bagian preview),
> `resources/views/surat-pdf.blade.php`, dan `SuratController::pdf()`.

Saat pengurus RT menekan **Setujui Pengajuan** (status `Siap Diunduh`), surat otomatis mendapat
`kode_verifikasi` unik. Di bagian tanda tangan surat muncul QR code + nama pengurus yang menyetujui.
QR berisi alamat `/verifikasi/{kode}`, halaman publik (tanpa login) yang menampilkan apakah surat sah,
nomor, nama pemohon, NIK yang disamarkan, penanda tangan, dan tanggal disetujui.
Jika status surat diubah lagi (mis. ditolak), halaman verifikasi otomatis menyatakan surat tidak sah.
Kode: `app/Http/Controllers/VerifikasiController.php`, `resources/views/verifikasi.blade.php`.

Supaya QR bisa dipindai dari HP lain, isi `APP_URL` di `.env` dengan alamat yang bisa diakses publik.

## Prioritas surat (pembobotan + AI)

Prioritas surat dihitung dengan pembobotan yang sama seperti laporan masyarakat:

```
Skor = Urgensi x 40% + Dampak x 40% + Lama menunggu x 20%      (semua skala 1-5)
Tinggi: skor >= 4,0   |   Sedang: 2,5 - 3,9   |   Rendah: < 2,5
```

- **Urgensi** (seberapa mendesak waktunya) dan **Dampak** (akibat bagi warga jika terlambat) dinilai 1–5.
  Panduan nilainya ada di `Surat::PANDUAN` (`app/Models/Surat.php`) dan bisa dibuka di halaman detail pengajuan.
- **Lama menunggu** dihitung otomatis: 1 hari = 1, 5 hari atau lebih = 5. Berhenti dihitung saat surat
  disetujui atau ditolak. Karena itu skor dan prioritas dihitung ulang setiap kali data dimuat.
- Pengajuan baru mulai dari urgensi 3 dan dampak 3. Jika `GEMINI_API_KEY` diisi, setelah warga mengirim
  pengajuan server meminta **Gemini (Google AI Studio)** menilai urgensi dan dampak berdasarkan panduan tersebut,
  lengkap dengan alasan (`sumber_prioritas = 'ai'`). Skor tetap dihitung oleh sistem, bukan oleh AI.
- **Yang dikirim ke AI hanya jenis surat dan teks keperluan.** Nama, NIK, alamat, dan dokumen tidak dikirim.
- Balasan AI diperiksa ulang di server; jika AI gagal, lambat, atau balasannya tidak valid, nilai tidak berubah.
- Di halaman verifikasi, pengurus RT melihat rincian pembobotan dan alasan AI, bisa **mengubah urgensi/dampak
  sendiri** (`sumber_prioritas = 'manual'`, tidak ditimpa AI lagi), atau menekan **Nilai ulang dengan AI**.
- Daftar Verifikasi Surat mengurutkan pengajuan yang menunggu dari prioritas tertinggi.

Pengaturan di `.env` (ambil key di https://aistudio.google.com/apikey):
```
GEMINI_API_KEY=isi_key_anda
GEMINI_MODEL=gemini-2.5-flash
GEMINI_TIMEOUT=10
```
Setelah mengubah `.env`, jalankan `php artisan config:clear`. Untuk menilai surat lama yang masih default:
```
php artisan sawarga:prioritas-ai          # hanya yang masih nilai awal sistem
php artisan sawarga:prioritas-ai --ulang  # termasuk yang sudah pernah dinilai AI
```
Catatan: penilaian berjalan setelah respons dikirim. Di hosting dengan PHP-FPM warga tidak ikut menunggu;
di `php artisan serve` pengiriman bisa terasa lebih lama beberapa detik (paling lama `GEMINI_TIMEOUT`).

## Prioritas laporan masyarakat (pembobotan + AI)

Sama seperti surat: **Skor = Urgensi 40% + Dampak 40% + Lama menunggu 20%** (skala 1–5).

- Jika `GEMINI_API_KEY` diisi, setelah warga mengirim laporan server meminta Gemini menilai **urgensi**
  (seberapa mendesak ditangani) dan **dampak** (seberapa banyak warga terganggu) sesuai `Laporan::PANDUAN`,
  lengkap dengan alasan. Yang dikirim hanya judul, lokasi, dan deskripsi; nama pelapor dan foto tidak.
- Tanpa key (atau jika AI gagal), laporan baru tetap bernilai 3/3 sampai dinilai RT.
- Di detail laporan, RT melihat rincian skor dan alasan AI, bisa mengubah urgensi/dampak sendiri
  (`sumber_prioritas = 'manual'`, tidak ditimpa AI lagi), atau menekan **Nilai ulang dengan AI**.
- Kolom alasan di menu Prioritas Laporan menampilkan alasan dari AI.
- Kode bersama untuk surat dan laporan: `app/Models/Concerns/PenilaianAi.php`.

Menilai surat & laporan lama yang masih nilai awal:
```
php artisan sawarga:prioritas-ai                  # surat dan laporan
php artisan sawarga:prioritas-ai --hanya=laporan  # laporan saja
php artisan sawarga:prioritas-ai --ulang          # termasuk yang sudah pernah dinilai AI
```

## Keamanan

- Password disimpan sebagai hash (bcrypt bawaan Laravel).
- Query lewat Eloquent (prepared statement).
- Session Laravel (`HttpOnly`, `SameSite=Lax`) + token CSRF (`@csrf` di setiap form). Jika sesi habis, form
  dikembalikan dengan pesan, bukan halaman 419.
- Semua teks dari pengguna ditampilkan lewat `{{ }}` Blade (otomatis di-escape).
- Cek peran lewat middleware `peran:rt` / `peran:warga`; warga hanya melihat surat, laporan, dokumen, dan foto miliknya sendiri.
- Upload dicek dari isi file (PDF/JPG/PNG, maks. 5 MB, maks. 5 file) dan disimpan dengan nama acak.
- Login dibatasi 5 kali gagal per menit per sesi.

Saat dipasang di hosting: aktifkan HTTPS, set `APP_ENV=production`, `APP_DEBUG=false`,
isi password database di `.env`, dan arahkan document root ke folder `public/`.
