<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Error aturan permainan, dikirim ke aplikasi sebagai JSON {code, message}. */
class GameException extends RuntimeException
{
    public function __construct(public string $errorCode, string $message, public int $status = 422)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['code' => $this->errorCode, 'message' => $this->getMessage()], $this->status);
    }
}
