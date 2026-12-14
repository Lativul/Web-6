<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

// Codelab 1: User mengimplementasikan JWTSubject agar bisa dibuatkan token JWT.
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    // Codelab 3: 'role' SENGAJA tidak dimasukkan ke $fillable.
    // Kalau dimasukkan, siapa pun bisa mendaftar dengan "role": "admin".
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', // password otomatis di-hash saat disimpan
        ];
    }

    // Nilai yang disimpan di klaim "sub" pada token (identitas pengguna)
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    // Klaim tambahan di payload token (tidak dipakai, dikosongkan)
    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
