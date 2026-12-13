<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Tindakan admin terhadap akun pemain. Setiap tindakan dicatat di log (jejak audit).
 */
class PlayerAdmin
{
    public function refillHearts(User $player): void
    {
        $player->forceFill(['hearts' => config('yopython.max_hearts'), 'hearts_updated_at' => null])->save();
        $this->audit('isi penuh nyawa', $player);
    }

    public function resetStreak(User $player): void
    {
        $player->forceFill(['streak' => 0])->save();
        $this->audit('reset streak', $player);
    }

    /** Menonaktifkan akun dan mencabut semua token, jadi aplikasi pemain langsung keluar. */
    public function suspend(User $player): void
    {
        $player->forceFill(['suspended_at' => now()])->save();
        $player->tokens()->delete();
        $this->audit('suspend akun', $player);
    }

    public function unsuspend(User $player): void
    {
        $player->forceFill(['suspended_at' => null])->save();
        $this->audit('aktifkan lagi akun', $player);
    }

    private function audit(string $action, User $player): void
    {
        Log::info("Admin: {$action}", [
            'admin_id' => Auth::id(),
            'player_id' => $player->id,
            'player_email' => $player->email,
        ]);
    }
}
