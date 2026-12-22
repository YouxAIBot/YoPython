<?php

namespace App\Services\MiniPython;

/** list, tuple, dan hasil seperti dict.items(). $kind adalah nama tipenya di Python. */
class PySeq
{
    public function __construct(public array $items, public readonly string $kind = 'list') {}
}
