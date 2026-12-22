<?php

namespace App\Services\MiniPython;

use RuntimeException;

/** Error yang juga akan muncul di Python asli, contoh NameError atau SyntaxError. */
class PyError extends RuntimeException
{
    public int $pyLine = 0;

    public function __construct(public readonly string $kind, string $message, int $line = 0)
    {
        parent::__construct($message);
        $this->pyLine = $line;
    }
}
