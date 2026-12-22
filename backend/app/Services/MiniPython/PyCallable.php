<?php

namespace App\Services\MiniPython;

/** Yang bisa dipanggil: fungsi buatan pemain ('def'), bawaan ('builtin'), atau method ('method'). */
class PyCallable
{
    public int $calls = 0;

    /** @var list<mixed>|null nilai argumen pada pemanggilan pertama */
    public ?array $firstArgs = null;

    public function __construct(
        public readonly string $kind,
        public readonly string $name,
        public readonly mixed $self = null,
        public readonly ?array $def = null,
        public readonly array $defaults = [],
        public readonly ?Scope $scope = null,
    ) {}
}
