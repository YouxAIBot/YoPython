<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\ResetCodeMail;
use App\Models\User;
use App\Services\GameException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Lupa kata sandi (FR-U-05) dengan kode 6 angka lewat email.
 *
 * Keamanan:
 * - Jawaban "kirim kode" selalu sama, terdaftar atau tidak, supaya email tidak bisa ditebak-tebak.
 * - Kode disimpan dalam bentuk hash, berlaku 15 menit, dan hangus setelah 5 kali salah.
 * - Setelah kata sandi diganti, semua token login lama dicabut.
 */
class PasswordResetController extends Controller
{
    private const MAX_SENDS = 3;        // kirim kode per email per 15 menit

    private const MAX_IP_SENDS = 10;    // kirim kode per IP per jam (mencegah spam ke banyak email)

    private const MAX_WRONG = 5;        // salah memasukkan kode sebelum kode hangus

    public function forgot(Request $request): JsonResponse
    {
        $email = Str::lower($request->validate(['email' => ['required', 'email', 'max:255']])['email']);

        $this->limit('reset-send:'.$email, self::MAX_SENDS, 15 * 60);
        $this->limit('reset-send-ip:'.$request->ip(), self::MAX_IP_SENDS, 60 * 60);

        $user = User::where('email', $email)->first();
        if ($user && ! $user->isSuspended()) {
            $code = (string) random_int(100000, 999999);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => Hash::make($code), 'created_at' => now()],
            );
            RateLimiter::clear('reset-verify:'.$email);
            $this->sendCode($user, $code, $request->ip());
        }

        return response()->json([
            'message' => 'Kalau email itu terdaftar, kode 6 angka sudah dikirim. Cek kotak masuk atau folder spam.',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', Password::min(8)],
        ]);
        $email = Str::lower($data['email']);
        $verifyKey = 'reset-verify:'.$email;

        $row = DB::table('password_reset_tokens')->where('email', $email)->first();
        $expired = $row === null
            || now()->diffInMinutes($row->created_at, true) >= config('yopython.reset_code_minutes')
            || RateLimiter::tooManyAttempts($verifyKey, self::MAX_WRONG);

        if ($expired || ! Hash::check($data['code'], $row->token)) {
            if (! $expired) {
                RateLimiter::hit($verifyKey, 15 * 60);
            }
            if ($row !== null && ($expired || RateLimiter::tooManyAttempts($verifyKey, self::MAX_WRONG))) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();   // kode hangus
            }
            Log::warning('Kode reset kata sandi salah', ['email' => $email, 'ip' => $request->ip()]);

            throw new GameException('invalid_code', 'Kode salah atau sudah kedaluwarsa. Minta kode baru kalau perlu.');
        }

        $user = User::where('email', $email)->first();
        if ($user === null || $user->isSuspended()) {
            throw new GameException('invalid_code', 'Kode salah atau sudah kedaluwarsa. Minta kode baru kalau perlu.');
        }

        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        $user->tokens()->delete();
        DB::table('password_reset_tokens')->where('email', $email)->delete();
        RateLimiter::clear($verifyKey);
        Log::info('Kata sandi diganti lewat kode reset', ['user_id' => $user->id, 'ip' => $request->ip()]);

        return response()->json(['message' => 'Kata sandi sudah diganti. Silakan masuk dengan kata sandi baru.']);
    }

    /**
     * Dikirim SETELAH server menjawab. Mengirim lewat Gmail butuh beberapa detik dan bisa gagal; kalau ditunggu,
     * lama dan jenis jawabannya membocorkan email mana yang terdaftar.
     */
    private function sendCode(User $user, string $code, ?string $ip): void
    {
        dispatch(function () use ($user, $code, $ip) {
            try {
                Mail::to($user->email)->send(new ResetCodeMail($user->name, $code, config('yopython.reset_code_minutes')));
                Log::info('Kode reset kata sandi dikirim', ['user_id' => $user->id, 'ip' => $ip]);
            } catch (TransportExceptionInterface $e) {
                Log::error('Email kode reset gagal dikirim', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        })->afterResponse();
    }

    private function limit(string $key, int $max, int $seconds): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw new GameException('too_many_requests', "Terlalu sering meminta kode. Coba lagi dalam {$minutes} menit.", 429);
        }
        RateLimiter::hit($key, $seconds);
    }
}
