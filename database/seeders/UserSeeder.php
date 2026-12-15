<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Hanya akun: satu per peran. Aman dijalankan berulang (tidak membuat akun ganda).
 * php artisan db:seed --class=UserSeeder
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Kata sandi lemah hanya boleh di lingkungan lokal/testing.
        abort_unless(app()->environment('local', 'testing'), 1, 'Seeder akun demo hanya untuk lingkungan lokal.');

        $akun = [
            ['Owner Toko', 'owner@fotokopi.test', Role::Owner],
            ['Admin Toko', 'admin@fotokopi.test', Role::Admin],
            ['Staff Kasir', 'staff@fotokopi.test', Role::Staff],
        ];

        foreach ($akun as [$nama, $email, $peran]) {
            User::updateOrCreate(
                ['email' => $email],
                ['name' => $nama, 'password' => Hash::make('password'), 'role' => $peran, 'aktif' => true],
            );
        }
    }
}
