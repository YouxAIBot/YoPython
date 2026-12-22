<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\ReceivesEmail;
use App\Services\GameException;
use App\Services\GameService;
use App\Services\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private GameService $game, private Registration $registration) {}

    /** Langkah 1 mendaftar: data diperiksa, kode 6 angka dikirim. Akun belum dibuat. */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'email', 'max:255', 'unique:users,email', new ReceivesEmail],
            'password' => ['required', 'string', Password::min(8)],
            'daily_target' => ['nullable', 'integer', 'in:10,20,50'], // XP per hari (FR-U-02)
        ]);
        $data['daily_target'] ??= 20;

        return response()->json($this->registration->start($data, $request->ip()), 202);
    }

    /** Langkah 2 mendaftar: kode benar, akun dibuat dan pemain langsung masuk. */
    public function verifyRegistration(Request $request): JsonResponse
    {
        $data = $request->validate([
            'registration_id' => ['required', 'uuid'],
            'code' => ['required', 'digits:6'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        return response()->json($this->session($this->registration->verify($data['registration_id'], $data['code']), $data), 201);
    }

    public function resendRegistration(Request $request): JsonResponse
    {
        $data = $request->validate(['registration_id' => ['required', 'uuid']]);

        return response()->json($this->registration->resend($data['registration_id'], $request->ip()));
    }

    /** Token login baru beserta data pemain. */
    private function session(User $user, array $data): array
    {
        return [
            'token' => $user->createToken($data['device_name'] ?? 'yopython-app')->plainTextToken,
            'user' => $this->game->profile($user),
        ];
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        // Kunci login 15 menit setelah 5 kali gagal untuk kombinasi email + IP yang sama.
        $key = 'login:'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$minutes} menit.",
            ])->status(429);
        }

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 15 * 60);
            Log::warning('Login API gagal', ['email' => $data['email'], 'ip' => $request->ip()]);
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        RateLimiter::clear($key);

        // Dicek setelah password benar, supaya orang lain tidak bisa menebak akun mana yang disuspend.
        if ($user->isSuspended()) {
            throw new GameException('account_suspended', 'Akun ini dinonaktifkan admin. Hubungi admin YoPython.', 403);
        }

        return response()->json($this->session($user, $data));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }
}
