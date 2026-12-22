<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->panelUser('admin@admin.com', 'Super Admin', 'super_admin');
        $this->panelUser('user@admin.com', 'User Account', 'user');
    }

    /**
     * Akun yang sudah ada tidak diubah. Akun baru mendapat kata sandi acak yang ditampilkan sekali di terminal,
     * jadi tidak ada kata sandi yang bisa ditebak dari kode di GitHub.
     */
    private function panelUser(string $email, string $name, string $role): void
    {
        $user = User::where('email', $email)->first();
        if ($user === null) {
            $password = Str::password(16, symbols: false);
            $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            $this->command?->warn("Akun {$email} dibuat. Kata sandi (catat sekarang, tidak ditampilkan lagi): {$password}");
        }
        $user->assignRole($role);
    }
}
