<?php

namespace App\Services\MiniPython;

/** range(), tidak dibuka menjadi daftar supaya range(10**9) tidak memenuhi memori. */
class PyRange
{
    public function __construct(public readonly int $start, public readonly int $stop, public readonly int $step) {}

    public function count(): int
    {
        $span = $this->step > 0 ? $this->stop - $this->start : $this->start - $this->stop;

        return $span <= 0 ? 0 : intdiv($span - 1, abs($this->step)) + 1;
    }
}
