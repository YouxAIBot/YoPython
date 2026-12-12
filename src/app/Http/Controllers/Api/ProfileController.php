<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private GameService $game) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->game->profile($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'daily_target' => ['sometimes', 'integer', 'in:10,20,50'], // XP per hari (FR-U-02)
        ]);

        $request->user()->update($data);

        return response()->json($this->game->profile($request->user()->fresh()));
    }

    public function leaderboard(Request $request): JsonResponse
    {
        return response()->json($this->game->leaderboard($request->user()));
    }
}
