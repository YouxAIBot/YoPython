<?php

namespace App\Services\MiniPython;

/** dict. Kunci array PHP adalah bentuk teks dari kunci Python, isinya [kunci, nilai]. */
class PyDict
{
    /** @var array<string, array{mixed, mixed}> */
    public array $items = [];
}
