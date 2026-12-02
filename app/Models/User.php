<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['username', 'password', 'role', 'nama', 'nik', 'no_kk', 'wa', 'alamat'];

    protected $hidden = ['password'];

    // Tidak memakai fitur "ingat saya".
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class);
    }

    public function isRt(): bool
    {
        return $this->role === 'rt';
    }

    // Inisial untuk avatar: "Budi Santoso" -> "BS". Pengurus RT selalu "RT".
    public function inisial(): string
    {
        if ($this->isRt()) {
            return 'RT';
        }

        return mb_strtoupper(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), array_slice(preg_split('/\s+/', trim($this->nama)), 0, 2))));
    }

    // Nomor WhatsApp pengurus RT (dari akun RT pertama yang mengisi WA), format 62xxx. null jika belum ada.
    public static function waRt(): ?string
    {
        static $wa = false;
        if ($wa === false) {
            $wa = preg_replace('/\D/', '', (string) self::where('role', 'rt')->whereNotNull('wa')->orderBy('id')->value('wa'));
            if (str_starts_with($wa, '0')) {
                $wa = '62' . substr($wa, 1);
            }
            $wa = preg_match('/^62\d{8,13}$/', $wa) ? $wa : null;
        }

        return $wa;
    }
}
