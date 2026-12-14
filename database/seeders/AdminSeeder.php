<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Codelab 3: akun admin dibuat lewat seeder, bukan lewat register.
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // 'role' tidak ada di $fillable, jadi diisi lewat forceFill()
        $admin = User::firstOrNew(['email' => 'admin@gmail.com']);
        $admin->forceFill([
            'name' => 'Admin',
            'password' => 'admin12345', // di-hash otomatis oleh cast 'hashed'
            'role' => 'admin',
        ])->save();
    }
}
