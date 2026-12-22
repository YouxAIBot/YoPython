<?php

namespace App\Services;

use App\Mail\RegisterCodeMail;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Pendaftaran dua langkah: isi data, lalu buktikan emailnya dengan kode 6 angka.
 *
 * Akun BARU dibuat setelah kodenya benar. Sebelum itu datanya hanya disimpan sementara di cache dengan ID acak,
 * jadi tidak ada akun setengah jadi, dan mendaftarkan email orang lain tidak menghalangi pemiliknya.
 */
class Registration
{
    private const SENDS_PER_EMAIL = 5;     // per 15 menit

    private const SENDS_PER_IP = 30;       // per jam; satu kelas bisa memakai IP yang sama

    private const RESEND_SECONDS = 60;

    /** @param array{name: string, email: string, password: string, daily_target: int} $data */
    public function start(array $data, ?string $ip): array
    {
        $data['email'] = Str::lower($data['email']);
        $data['password'] = Hash::make($data['password']);

        return $this->send((string) Str::uuid(), $data, $ip);
    }

    public function resend(string $id, ?string $ip): array
    {
        $pending = $this->pending($id);
        $wait = RateLimiter::availableIn("register-resend:{$id}");
        if (RateLimiter::tooManyAttempts("register-resend:{$id}", 1)) {
            throw new GameException('too_many_requests', "Tunggu {$wait} detik sebelum meminta kode lagi.", 429);
        }

        return $this->send($id, $pending['data'], $ip);
    }

    public function verify(string $id, string $code): User
    {
        $pending = $this->pending($id);
        $wrongKey = "register-wrong:{$id}";

        // Percobaan dihitung sebelum dicek, supaya banyak tebakan sekaligus tidak lolos dari batasnya.
        $tries = RateLimiter::hit($wrongKey, $this->seconds());
        if ($tries > EmailCode::MAX_WRONG) {
            Cache::forget($this->key($id));
            throw $this->expired('Terlalu banyak kode salah. Daftar lagi untuk mendapat kode baru.');
        }
        if (! Hash::check($code, $pending['code'])) {
            $left = EmailCode::MAX_WRONG - $tries;
            if ($left === 0) {
                Cache::forget($this->key($id));
                throw $this->expired('Terlalu banyak kode salah. Daftar lagi untuk mendapat kode baru.');
            }
            throw new GameException('invalid_code', "Kode salah. Sisa {$left} percobaan.");
        }

        try {
            $user = new User($pending['data']);
            $user->forceFill(['email_verified_at' => now()])->save();
        } catch (UniqueConstraintViolationException) {
            throw $this->expired('Email ini sudah terdaftar. Silakan masuk.');
        }
        $user->assignRole(Role::findOrCreate('player', 'web'));
        Cache::forget($this->key($id));
        RateLimiter::clear($wrongKey);

        return $user->refresh();   // ambil nilai default kolom (xp, hearts, ...) dari database
    }

    private function send(string $id, array $data, ?string $ip): array
    {
        EmailCode::limitSends('register', $data['email'], $ip, self::SENDS_PER_EMAIL, self::SENDS_PER_IP);
        $code = EmailCode::generate();

        try {
            // Ditunggu (tidak seperti lupa kata sandi), supaya pendaftar langsung tahu kalau emailnya gagal dikirim.
            Mail::to($data['email'])->send(new RegisterCodeMail($data['name'], $code, config('yopython.reset_code_minutes')));
        } catch (TransportExceptionInterface $e) {
            Log::error('Email kode pendaftaran gagal dikirim', ['error' => $e->getMessage()]);
            throw new GameException('email_failed', 'Kode belum bisa dikirim ke email itu. Cek alamatnya, lalu coba lagi.', 503);
        }

        Cache::put($this->key($id), ['data' => $data, 'code' => Hash::make($code)], $this->seconds());
        RateLimiter::clear("register-wrong:{$id}");
        RateLimiter::hit("register-resend:{$id}", self::RESEND_SECONDS);

        return ['registration_id' => $id, 'email' => $data['email'], 'resend_in' => self::RESEND_SECONDS];
    }

    private function pending(string $id): array
    {
        return Cache::get($this->key($id)) ?? throw $this->expired('Waktu verifikasi habis. Daftar lagi untuk mendapat kode baru.');
    }

    private function expired(string $message): GameException
    {
        return new GameException('registration_expired', $message);
    }

    private function key(string $id): string
    {
        return "register:{$id}";
    }

    private function seconds(): int
    {
        return config('yopython.reset_code_minutes') * 60;
    }
}
