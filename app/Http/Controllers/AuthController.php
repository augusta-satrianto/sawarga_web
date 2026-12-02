<?php

namespace App\Http\Controllers;

use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    // GET /login
    public function formLogin(): View
    {
        return view('auth.login');
    }

    // POST /login {username, password, role: 'warga'|'rt'}
    public function login(Request $request): RedirectResponse
    {
        $username = strtolower(trim((string) $request->input('username')));
        $password = (string) $request->input('password');
        $role = $request->input('role') === 'rt' ? 'rt' : 'warga';

        if ($username === '' || $password === '') {
            $this->fail('Username dan password wajib diisi.');
        }

        // Batasi 5 kali gagal per menit per sesi.
        $kunci = 'login:' . $request->session()->getId();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $this->fail('Terlalu banyak percobaan login. Coba lagi dalam 1 menit.');
        }

        $user = User::where('username', $username)->first();

        // Tetap cek hash walau akun tidak ada, agar waktu respons tidak membocorkan username.
        $hash = $user ? $user->password : Hash::make('akun-tidak-ada');
        $valid = Hash::check($password, $hash) && $user && $user->role === $role;

        if (! $valid) {
            RateLimiter::hit($kunci, 60);
            $this->fail('Username atau password salah, atau akun belum terdaftar.');
        }

        if (Hash::needsRehash($user->password)) {
            $user->update(['password' => $password]);
        }

        RateLimiter::clear($kunci);
        Auth::login($user);
        $request->session()->regenerate();

        // Kembali ke halaman yang dibuka sebelum diminta login (jika ada).
        return redirect()->intended(route('dashboard'));
    }

    // GET /daftar
    public function formDaftar(): View
    {
        return view('auth.daftar');
    }

    // POST /daftar - pendaftaran hanya untuk warga. Akun pengurus RT dibuat lewat `php artisan sawarga:buat-rt`.
    // Akun disambungkan ke menu Data Warga lewat NIK:
    //   - NIK sudah ada di Data Warga  -> No KK harus sama dengan data RT.
    //   - NIK belum ada                -> otomatis ditambahkan ke Data Warga (agar RT melihatnya dalam KK-nya).
    public function daftar(Request $request): RedirectResponse
    {
        $nik = trim((string) $request->input('nik'));
        $noKk = preg_replace('/\s+/', '', (string) $request->input('no_kk'));
        $hubungan = $request->input('hubungan');
        $nama = trim((string) $request->input('nama'));
        $wa = preg_replace('/[\s-]/', '', trim((string) $request->input('wa')));
        $alamat = trim((string) $request->input('alamat'));
        $username = strtolower(trim((string) $request->input('username')));
        $password = (string) $request->input('password');
        $password2 = (string) $request->input('password2');

        if (! preg_match('/^\d{16}$/', $nik)) $this->fail('NIK harus 16 digit angka.');
        if (! preg_match('/^\d{16}$/', $noKk)) $this->fail('No KK harus 16 digit angka.');
        if (! in_array($hubungan, Penduduk::HUBUNGAN, true)) $this->fail('Pilih hubungan Anda dalam Kartu Keluarga.');
        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) $this->fail('Nama lengkap wajib diisi.');
        if (! preg_match('/^(0|\+?62)8\d{7,12}$/', $wa)) $this->fail('Nomor WhatsApp tidak valid. Contoh: 081234567890.');
        if (mb_strlen($alamat) < 5 || mb_strlen($alamat) > 255) $this->fail('Alamat wajib diisi lengkap.');
        if (! preg_match('/^[a-z0-9._]{4,20}$/', $username)) $this->fail('Username 4–20 karakter: huruf kecil, angka, titik, atau garis bawah.');
        if (strlen($password) < 6) $this->fail('Password minimal 6 karakter.');
        if (strlen($password) > 72) $this->fail('Password maksimal 72 karakter.');
        if ($password !== $password2) $this->fail('Konfirmasi password tidak sama.');
        if (! $request->boolean('setuju')) $this->fail('Centang pernyataan untuk melanjutkan.');

        if (User::where('username', $username)->exists()) $this->fail('Username sudah dipakai.');
        if (User::where('nik', $nik)->exists()) $this->fail('NIK sudah terdaftar.');

        $penduduk = Penduduk::where('nik', $nik)->first();
        if ($penduduk && $penduduk->no_kk && $penduduk->no_kk !== $noKk) {
            $this->fail('No KK tidak sesuai dengan Data Warga di pengurus RT. Periksa kembali atau hubungi pengurus RT.');
        }
        if (! $penduduk && $hubungan === 'Kepala Keluarga' && Penduduk::where('no_kk', $noKk)->where('hubungan', 'Kepala Keluarga')->exists()) {
            $this->fail('KK ini sudah punya Kepala Keluarga di Data Warga. Pilih hubungan lain.');
        }

        try {
            DB::transaction(function () use ($username, $password, $nama, $nik, $noKk, $wa, $alamat, $hubungan, $penduduk) {
                User::create([
                    'username' => $username,
                    'password' => $password,
                    'role' => 'warga',
                    'nama' => $nama,
                    'nik' => $nik,
                    'no_kk' => $noKk,
                    'wa' => $wa,
                    'alamat' => $alamat,
                ]);
                if (! $penduduk) {
                    Penduduk::create(['nik' => $nik, 'no_kk' => $noKk, 'nama' => $nama, 'alamat' => $alamat, 'hubungan' => $hubungan]);
                } elseif (! $penduduk->no_kk) {
                    $penduduk->update(['no_kk' => $noKk]);
                }
            });
        } catch (QueryException $e) {
            // Dua pendaftaran bersamaan dengan username/NIK sama.
            if ($e->getCode() === '23000') $this->fail('Username atau NIK sudah terdaftar.');
            throw $e;
        }

        return redirect()->route('login')->withInput(['username' => $username, 'role' => 'warga'])
            ->with('ok', 'Akun berhasil dibuat. Silakan login.');
    }

    // POST /logout
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
