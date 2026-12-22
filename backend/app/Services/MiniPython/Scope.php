<?php

namespace App\Services\MiniPython;

/** Tempat menyimpan variabel: satu untuk program utama, satu untuk setiap pemanggilan fungsi. */
class Scope
{
    public array $vars = [];

    /** @param array<string, true> $locals nama yang diisi di dalam fungsi ini */
    public function __construct(public readonly ?Scope $parent = null, public readonly array $locals = [], public readonly array $globals = []) {}
}
