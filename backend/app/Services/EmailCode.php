<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

/** Aturan kode 6 angka lewat email yang sama untuk verifikasi pendaftaran dan lupa kata sandi. */
class EmailCode
{
    public const MAX_WRONG = 5;   // salah memasukkan kode sebelum kode hangus

    public static function generate(): string
    {
        return (string) random_int(100000, 999999);
    }

    /** Batas mengirim kode: per email per 15 menit, dan per IP per jam (mencegah spam ke banyak email). */
    public static function limitSends(string $purpose, string $email, ?string $ip, int $perEmail, int $perIp): void
    {
        self::limit("{$purpose}-send:{$email}", $perEmail, 15 * 60);
        self::limit("{$purpose}-send-ip:{$ip}", $perIp, 60 * 60);
    }

    private static function limit(string $key, int $max, int $seconds): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw new GameException('too_many_requests', "Terlalu sering meminta kode. Coba lagi dalam {$minutes} menit.", 429);
        }
        RateLimiter::hit($key, $seconds);
    }
}
