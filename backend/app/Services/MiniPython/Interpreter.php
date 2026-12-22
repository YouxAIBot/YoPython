<?php

namespace App\Services\MiniPython;

/**
 * Menghitung hasil kode pemain langkah demi langkah dari pohon kodenya. Kode TIDAK pernah diserahkan
 * ke Python, eval, atau shell. Tidak ada akses file, jaringan, atau database, dan jumlah langkah
 * serta besar datanya dibatasi. Fitur di luar daftar melempar Unsupported.
 */
class Interpreter
{
    public const MAX_STEPS = 60000;

    private const MAX_SIZE = 20000;

    private const PARENTS = [
        'KeyError' => 'LookupError', 'IndexError' => 'LookupError', 'ZeroDivisionError' => 'ArithmeticError', 'UnboundLocalError' => 'NameError',
        'LookupError' => 'Exception', 'ArithmeticError' => 'Exception', 'NameError' => 'Exception', 'ValueError' => 'Exception',
        'TypeError' => 'Exception', 'AttributeError' => 'Exception', 'Exception' => 'BaseException', 'BaseException' => null,
    ];

    public string $output = '';

    public readonly Scope $globals;

    /** @var array<string, true> nama yang nilai awalnya sempat ditemukan */
    public array $seen = [];

    private int $steps = 0;

    private int $depth = 0;

    private mixed $returned = null;

    /** @param array<string, array{mixed, mixed}> $swap nama => [nilai awal, pengganti]: menguji kode dengan data lain */
    public function __construct(private readonly array $swap = [], private readonly int $maxSteps = self::MAX_STEPS)
    {
        $this->globals = new Scope;
    }

    public function run(array $program): void
    {
        $this->block($program, $this->globals);
    }

    public function step(int $n = 1): void
    {
        $this->steps += $n;
        if ($this->steps > $this->maxSteps) {
            throw new StepLimit;
        }
    }

    public function sized(string $s): string
    {
        return strlen($s) > self::MAX_SIZE ? throw new StepLimit : $s;
    }

    public function write(string $s): void
    {
        $this->output = $this->sized($this->output . $s);
    }

    // ------------------------------------------------------------ Pernyataan

    /** @return 'break'|'continue'|'return'|null */
    private function block(array $body, Scope $scope): ?string
    {
        foreach ($body as $s) {
            try {
                $signal = $this->execute($s, $scope);
            } catch (PyError $e) {
                $e->pyLine = $e->pyLine ?: $s['line'];
                throw $e;
            }
            if ($signal !== null) {
                return $signal;
            }
        }

        return null;
    }

    private function execute(array $s, Scope $scope): ?string
    {
        $this->step();
        switch ($s['t']) {
            case 'expr':
                $this->evaluate($s['value'], $scope);

                return null;
            case 'assign':
                $value = $this->evaluate($s['value'], $scope);
                foreach ($s['targets'] as $target) {
                    $this->assign($target, $value, $scope);
                }

                return null;
            case 'aug':
                $this->augment($s, $scope);

                return null;
            case 'if':
                return $this->block(Values::truthy($this->evaluate($s['test'], $scope)) ? $s['body'] : $s['else'], $scope);
            case 'while':
                while (Values::truthy($this->evaluate($s['test'], $scope))) {
                    $this->step();
                    $signal = $this->block($s['body'], $scope);
                    if ($signal === 'break') {
                        return null;
                    }
                    if ($signal === 'return') {
                        return $signal;
                    }
                }

                return $this->block($s['else'], $scope);
            case 'for':
                foreach ($this->iterate($this->evaluate($s['iter'], $scope), $s['line']) as $item) {
                    $this->step();
                    $this->assign($s['target'], $item, $scope);
                    $signal = $this->block($s['body'], $scope);
                    if ($signal === 'break') {
                        return null;
                    }
                    if ($signal === 'return') {
                        return $signal;
                    }
                }

                return $this->block($s['else'], $scope);
            case 'def':
                $defaults = [];
                foreach ($s['params'] as $param) {
                    if ($param['default'] !== null) {
                        $defaults[$param['name']] = $this->evaluate($param['default'], $scope);
                    }
                }
                $this->storeName($s['name'], new PyCallable('def', $s['name'], null, $s, $defaults, $scope), $scope);

                return null;
            case 'return':
                $this->returned = $s['value'] === null ? null : $this->evaluate($s['value'], $scope);

                return 'return';
            case 'try':
                return $this->tryBlock($s, $scope);
            case 'break':
            case 'continue':
                return $s['t'];
            default:
                return null;   // pass dan global
        }
    }

    private function tryBlock(array $s, Scope $scope): ?string
    {
        $signal = null;
        $pending = null;
        try {
            $signal = $this->block($s['body'], $scope) ?? $this->block($s['else'], $scope);
        } catch (PyError $e) {
            $pending = $e;
            foreach ($s['handlers'] as $h) {
                if ($h['kinds'] === null || array_filter($h['kinds'], fn ($k) => $this->isKind($e->kind, $k))) {
                    if ($h['as'] !== null) {
                        $this->storeName($h['as'], $e, $scope);
                    }
                    try {
                        $pending = null;
                        $signal = $this->block($h['body'], $scope);
                    } catch (PyError $again) {
                        $pending = $again;
                    }
                    break;
                }
            }
        }
        $kept = $this->returned;
        $last = $this->block($s['finally'], $scope);
        if ($last !== null) {
            return $last;
        }
        $this->returned = $kept;

        return $pending !== null ? throw $pending : $signal;
    }

    private function isKind(string $kind, string $wanted): bool
    {
        if (! array_key_exists($wanted, self::PARENTS)) {
            throw new Unsupported("except {$wanted}");
        }
        for ($k = $kind; $k !== null; $k = self::PARENTS[$k]) {
            if ($k === $wanted) {
                return true;
            }
        }

        return false;
    }

    private function augment(array $s, Scope $scope): void
    {
        $target = $s['target'];
        if ($target['t'] === 'index') {
            $box = $this->evaluate($target['value'], $scope);
            $index = $this->evaluate($target['index'], $scope);
            $old = $this->item($box, $index, $s['line']);
            $this->setItem($box, $index, $this->augmented($old, $s, $scope), $s['line']);

            return;
        }
        $old = $this->load($target['id'], $scope, $s['line']);
        $this->storeName($target['id'], $this->augmented($old, $s, $scope), $scope);
    }

    private function augmented(mixed $old, array $s, Scope $scope): mixed
    {
        $value = $this->evaluate($s['value'], $scope);
        if ($s['op'] === '+' && $old instanceof PySeq && $old->kind === 'list') {
            $this->extend($old, $value, $s['line']);   // list += mengubah list yang sama

            return $old;
        }

        return $this->binary($s['op'], $old, $value, $s['line']);
    }

    public function extend(PySeq $list, mixed $value, int $line): void
    {
        $list->items = $this->checked([...$list->items, ...$this->all($value, $line)]);
    }

    public function checked(array $items): array
    {
        $this->step(intdiv(count($items), 50));

        return count($items) > self::MAX_SIZE ? throw new StepLimit : $items;
    }

    private function assign(array $target, mixed $value, Scope $scope): void
    {
        if ($target['t'] === 'name') {
            $this->storeName($target['id'], $value, $scope);
        } elseif ($target['t'] === 'index') {
            $this->setItem($this->evaluate($target['value'], $scope), $this->evaluate($target['index'], $scope), $value, $target['line']);
        } else {
            $items = $this->all($value, $target['line']);
            if (count($items) !== count($target['items'])) {
                throw new PyError('ValueError', 'jumlah variabel di kiri (' . count($target['items']) . ') tidak sama dengan jumlah nilainya (' . count($items) . ')', $target['line']);
            }
            foreach ($target['items'] as $i => $t) {
                $this->assign($t, $items[$i], $scope);
            }
        }
    }

    private function storeName(string $name, mixed $value, Scope $scope): void
    {
        if ($scope === $this->globals || isset($scope->globals[$name])) {
            if (isset($this->swap[$name]) && ! isset($this->seen[$name]) && gettype($this->swap[$name][0]) === gettype($value)
                && Values::equal($this->swap[$name][0], $value, $this)) {
                $this->seen[$name] = true;
                $value = Values::isNumber($value) || is_string($value) ? $this->swap[$name][1] : unserialize(serialize($this->swap[$name][1]));
            }
            $this->globals->vars[$name] = $value;

            return;
        }
        $scope->vars[$name] = $value;
    }

    private function load(string $name, Scope $scope, int $line): mixed
    {
        if (isset($scope->globals[$name])) {
            $scope = $this->globals;
        }
        if (isset($scope->locals[$name]) && ! array_key_exists($name, $scope->vars)) {
            throw new PyError('UnboundLocalError', "variabel {$name} dipakai di dalam fungsi sebelum diisi di fungsi itu", $line);
        }
        for ($s = $scope; $s !== null; $s = $s->parent) {
            if (array_key_exists($name, $s->vars)) {
                return $s->vars[$name];
            }
        }
        if (Builtins::has($name)) {
            return new PyCallable('builtin', $name);
        }
        if (array_key_exists($name, self::PARENTS) || Builtins::isReal($name)) {
            throw new Unsupported($name);
        }
        throw new PyError('NameError', "{$name} belum dibuat. Periksa ejaannya, dan ingat teks harus diapit tanda kutip", $line);
    }

    // ------------------------------------------------------------ Ekspresi

    private function evaluate(array $n, Scope $scope): mixed
    {
        $this->step();
        $line = $n['line'];
        switch ($n['t']) {
            case 'const':
                return $n['value'];
            case 'name':
                return $this->load($n['id'], $scope, $line);
            case 'bin':
                $left = $this->evaluate($n['left'], $scope);

                return $this->binary($n['op'], $left, $this->evaluate($n['right'], $scope), $line);
            case 'unary':
                $v = $this->evaluate($n['value'], $scope);
                if (! Values::isNumber($v)) {
                    throw new PyError('TypeError', "tanda {$n['op']} di depan hanya untuk angka", $line);
                }

                return $n['op'] === '-' ? -$v : +$v;
            case 'not':
                return ! Values::truthy($this->evaluate($n['value'], $scope));
            case 'bool':
                foreach ($n['items'] as $item) {
                    $v = $this->evaluate($item, $scope);
                    if (Values::truthy($v) === ($n['op'] === 'or')) {
                        break;
                    }
                }

                return $v;
            case 'compare':
                $left = $this->evaluate($n['items'][0], $scope);
                foreach ($n['ops'] as $i => $op) {
                    $right = $this->evaluate($n['items'][$i + 1], $scope);
                    if (! $this->relation($op, $left, $right, $line)) {
                        return false;
                    }
                    $left = $right;
                }

                return true;
            case 'ifexp':
                return $this->evaluate(Values::truthy($this->evaluate($n['test'], $scope)) ? $n['yes'] : $n['no'], $scope);
            case 'fstring':
                $out = '';
                foreach ($n['parts'] as $part) {
                    if (is_string($part)) {
                        $out .= $part;

                        continue;
                    }
                    $v = $this->evaluate($part[0], $scope);
                    $out .= Values::format($part[1] === 'r' ? Values::repr($v, $this) : $v, $part[2], $this, $line);
                }

                return $this->sized($out);
            case 'list':
            case 'tuple':
                return new PySeq(array_map(fn ($i) => $this->evaluate($i, $scope), $n['items']), $n['t']);
            case 'dict':
                $dict = new PyDict;
                foreach ($n['pairs'] as [$k, $v]) {
                    $k = $this->evaluate($k, $scope);
                    $this->setItem($dict, $k, $this->evaluate($v, $scope), $line);
                }

                return $dict;
            case 'comp':
                $out = [];
                $inner = new Scope($scope);
                $this->comprehend($n, 0, $inner, $out);

                return new PySeq($out, $n['kind']);
            case 'index':
                return $this->item($this->evaluate($n['value'], $scope), $this->evaluate($n['index'], $scope), $line);
            case 'slice':
                return $this->slice($n, $scope);
            case 'attr':
                $self = $this->evaluate($n['value'], $scope);
                if (! Builtins::hasMethod($self, $n['name'])) {
                    throw new PyError('AttributeError', 'nilai bertipe ' . Values::type($self) . " tidak punya .{$n['name']}", $line);
                }

                return new PyCallable('method', $n['name'], $self);
            case 'call':
                $f = $this->evaluate($n['func'], $scope);
                $args = [];
                foreach ($n['args'] as $a) {
                    if ($a['t'] === 'star') {
                        array_push($args, ...$this->all($this->evaluate($a['value'], $scope), $line));
                    } else {
                        $args[] = $this->evaluate($a, $scope);
                    }
                }

                return $this->call($f, $args, array_map(fn ($a) => $this->evaluate($a, $scope), $n['named']), $line);
        }
        throw new Unsupported($n['t']);
    }

    private function comprehend(array $n, int $level, Scope $scope, array &$out): void
    {
        if (! isset($n['loops'][$level])) {
            $out[] = $this->evaluate($n['value'], $scope);

            return;
        }
        $loop = $n['loops'][$level];
        foreach ($this->iterate($this->evaluate($loop['iter'], $scope), $n['line']) as $item) {
            $this->step();
            $this->assign($loop['target'], $item, $scope);
            foreach ($loop['ifs'] as $test) {
                if (! Values::truthy($this->evaluate($test, $scope))) {
                    continue 2;
                }
            }
            $this->comprehend($n, $level + 1, $scope, $out);
        }
    }

    public function call(mixed $f, array $args, array $named, int $line): mixed
    {
        if (! $f instanceof PyCallable) {
            throw new PyError('TypeError', 'nilai bertipe ' . Values::type($f) . ' tidak bisa dipanggil dengan tanda kurung', $line);
        }
        if ($f->kind === 'builtin') {
            return Builtins::call($this, $f->name, $args, $named, $line);
        }
        if ($f->kind === 'method') {
            return Builtins::method($this, $f->self, $f->name, $args, $named, $line);
        }

        $def = $f->def;
        $names = array_column($def['params'], 'name');
        if (count($args) > count($names)) {
            throw new PyError('TypeError', "fungsi {$f->name} menerima " . count($names) . ' nilai, tapi diberi ' . count($args), $line);
        }
        $scope = new Scope($f->scope, $def['locals'], $def['globals']);
        foreach ($args as $i => $v) {
            $scope->vars[$names[$i]] = $v;
        }
        foreach ($named as $k => $v) {
            if (! in_array($k, $names, true) || array_key_exists($k, $scope->vars)) {
                throw new PyError('TypeError', "nilai {$k}= tidak cocok dengan parameter fungsi {$f->name}", $line);
            }
            $scope->vars[$k] = $v;
        }
        foreach ($names as $name) {
            if (! array_key_exists($name, $scope->vars)) {
                if (! array_key_exists($name, $f->defaults)) {
                    throw new PyError('TypeError', "fungsi {$f->name} butuh nilai untuk {$name}, tapi belum diberi", $line);
                }
                $scope->vars[$name] = $f->defaults[$name];
            }
        }
        $f->calls++;
        if ($f->calls === 1 && $named === []) {
            $f->firstArgs = unserialize(serialize(array_filter($args, fn ($a) => ! $a instanceof PyCallable)));
        }
        if (++$this->depth > 100) {
            throw new Unsupported('fungsi yang memanggil dirinya terlalu dalam');
        }
        $this->returned = null;
        $signal = $this->block($def['body'], $scope);
        $this->depth--;
        $result = $signal === 'return' ? $this->returned : null;
        $this->returned = null;

        return $result;
    }

    // ------------------------------------------------------------ Operasi

    private function relation(string $op, mixed $a, mixed $b, int $line): bool
    {
        return match ($op) {
            '==' => Values::equal($a, $b, $this),
            '!=' => ! Values::equal($a, $b, $this),
            'in' => $this->contains($b, $a, $line),
            'not in' => ! $this->contains($b, $a, $line),
            'is', 'is not' => ($a === null || is_bool($a) || $b === null || is_bool($b))
                ? ($a === $b) === ($op === 'is')
                : throw new Unsupported($op),
            '<' => Values::compare($a, $b, $op, $line, $this) < 0,
            '>' => Values::compare($a, $b, $op, $line, $this) > 0,
            '<=' => Values::compare($a, $b, $op, $line, $this) <= 0,
            '>=' => Values::compare($a, $b, $op, $line, $this) >= 0,
        };
    }

    private function contains(mixed $box, mixed $v, int $line): bool
    {
        if (is_string($box)) {
            return is_string($v) ? str_contains($box, $v) : throw new PyError('TypeError', 'yang dicari di dalam teks harus teks juga', $line);
        }
        if ($box instanceof PyDict) {
            return isset($box->items[Values::key($v, $line, $this)]);
        }
        foreach ($this->iterate($box, $line) as $item) {
            $this->step();
            if (Values::equal($item, $v, $this)) {
                return true;
            }
        }

        return false;
    }

    public function binary(string $op, mixed $a, mixed $b, int $line): mixed
    {
        if (Values::isNumber($a) && Values::isNumber($b)) {
            return $this->arithmetic($op, $a + 0, $b + 0, $line);
        }
        if ($op === '+' && is_string($a) && is_string($b)) {
            return $this->sized($a . $b);
        }
        if ($op === '+' && $a instanceof PySeq && $b instanceof PySeq && $a->kind === $b->kind && in_array($a->kind, ['list', 'tuple'], true)) {
            return new PySeq($this->checked([...$a->items, ...$b->items]), $a->kind);
        }
        if ($op === '*') {
            [$seq, $n] = is_int($a) || is_bool($a) ? [$b, $a] : [$a, $b];
            if ((is_int($n) || is_bool($n)) && (is_string($seq) || ($seq instanceof PySeq && in_array($seq->kind, ['list', 'tuple'], true)))) {
                $n = max(0, (int) $n);
                $size = is_string($seq) ? strlen($seq) : count($seq->items);
                if ($size > 0 && $n > self::MAX_SIZE / $size) {
                    throw new StepLimit;
                }

                return is_string($seq) ? str_repeat($seq, $n) : new PySeq($n === 0 ? [] : array_merge(...array_fill(0, $n, $seq->items)), $seq->kind);
            }
        }
        if ($op === '%' && is_string($a)) {
            throw new Unsupported('format teks dengan %');
        }
        $hint = $op === '+' && (is_string($a) || is_string($b)) ? '. Ubah angkanya dengan str() atau teksnya dengan int()' : '';
        throw new PyError('TypeError', 'nilai bertipe ' . Values::type($a) . ' dan ' . Values::type($b) . " tidak bisa dihitung dengan {$op}{$hint}", $line);
    }

    private function arithmetic(string $op, int|float $a, int|float $b, int $line): int|float
    {
        if (in_array($op, ['/', '//', '%'], true) && $b == 0) {
            throw new PyError('ZeroDivisionError', 'pembagian dengan nol', $line);
        }
        $ints = is_int($a) && is_int($b);
        if ($op === '//' && ! $ints && abs($a / $b) > 1e15) {
            throw new Unsupported('angka yang terlalu besar');
        }
        if ($op === '**' && $a == 0 && $b < 0) {
            throw new PyError('ZeroDivisionError', 'nol tidak bisa dipangkatkan bilangan negatif', $line);
        }
        $r = match ($op) {
            '+' => $a + $b,
            '-' => $a - $b,
            '*' => $a * $b,
            '/' => fdiv($a, $b),
            '//' => $ints ? intdiv($a - $this->mod($a, $b), $b) : floor(($a - $this->mod($a, $b)) / $b + 0.5),
            '%' => $this->mod($a, $b),
            '**' => $ints && $b < 0 ? (float) $a ** $b : $a ** $b,
        };
        // Bilangan bulat Python tidak ada batasnya; di sini dibatasi 64 bit.
        if (is_float($r) && (! is_finite($r) || ($ints && $op !== '/' && ! ($op === '**' && $b < 0)))) {
            throw new Unsupported('angka yang terlalu besar');
        }

        return $r;
    }

    /** Sisa bagi mengikuti tanda pembagi, seperti di Python. */
    private function mod(int|float $a, int|float $b): int|float
    {
        $r = is_int($a) && is_int($b) ? $a % $b : fmod($a, $b);

        if ($r == 0) {
            return is_int($r) ? 0 : ($b < 0 ? -0.0 : 0.0);
        }

        return ($r < 0) !== ($b < 0) ? $r + $b : $r;
    }

    /** Isi yang bisa diulang satu per satu. */
    public function iterate(mixed $v, int $line): iterable
    {
        return match (true) {
            $v instanceof PySeq => (function () use ($v) {
                for ($i = 0; $i < count($v->items); $i++) {   // list boleh berubah saat diulang
                    yield $v->items[$i];
                }
            })(),
            $v instanceof PyDict => (function () use ($v, $line) {
                $n = count($v->items);
                foreach (array_column($v->items, 0) as $k) {
                    if (count($v->items) !== $n) {
                        throw new PyError('RuntimeError', 'dictionary tidak boleh ditambah atau dikurangi saat sedang diulang', $line);
                    }
                    yield $k;
                }
            })(),
            is_string($v) => $v === '' ? [] : mb_str_split($v),
            $v instanceof PyRange => (function () use ($v) {
                for ($i = 0, $n = $v->count(); $i < $n; $i++) {
                    yield $v->start + $i * $v->step;
                }
            })(),
            default => throw new PyError('TypeError', 'nilai bertipe ' . Values::type($v) . ' tidak bisa diulang satu per satu', $line),
        };
    }

    public function all(mixed $v, int $line): array
    {
        $out = [];
        foreach ($this->iterate($v, $line) as $x) {
            $this->step();
            $out[] = $x;
        }

        return $out;
    }

    public function item(mixed $box, mixed $index, int $line): mixed
    {
        if ($box instanceof PyDict) {
            return ($box->items[Values::key($index, $line, $this)] ?? throw new PyError('KeyError', 'kunci ' . Values::repr($index, $this) . ' tidak ada di dictionary', $line))[1];
        }
        $items = $this->sequence($box, $line);
        $i = $this->position($index, count($items), $line);

        return $items[$i];
    }

    private function setItem(mixed $box, mixed $index, mixed $value, int $line): void
    {
        if ($box instanceof PyDict) {
            $key = Values::key($index, $line, $this);
            $box->items[$key] = [$box->items[$key][0] ?? $index, $value];
        } elseif ($box instanceof PySeq && $box->kind === 'list') {
            $box->items[$this->position($index, count($box->items), $line)] = $value;
        } else {
            throw new PyError('TypeError', 'isi ' . Values::type($box) . ' tidak bisa diubah satu per satu', $line);
        }
    }

    public function position(mixed $index, int $count, int $line): int
    {
        if (! is_int($index) && ! is_bool($index)) {
            throw new PyError('TypeError', 'indeks harus bilangan bulat, bukan ' . Values::type($index), $line);
        }
        $i = $index < 0 ? $index + $count : (int) $index;
        if ($i < 0 || $i >= $count) {
            throw new PyError('IndexError', "indeks {$index} di luar jangkauan, isinya hanya {$count}", $line);
        }

        return $i;
    }

    private function sequence(mixed $v, int $line): array
    {
        if ($v instanceof PyRange) {
            return $this->all($v, $line);
        }

        return match (true) {
            is_string($v) => $v === '' ? [] : mb_str_split($v),
            $v instanceof PySeq && in_array($v->kind, ['list', 'tuple'], true) => $v->items,
            default => throw new PyError('TypeError', 'nilai bertipe ' . Values::type($v) . ' tidak bisa diambil isinya dengan [ ]', $line),
        };
    }

    private function slice(array $n, Scope $scope): mixed
    {
        $v = $this->evaluate($n['value'], $scope);
        $items = $this->sequence($v, $n['line']);
        [$from, $to, $step] = array_map(function ($part) use ($n, $scope) {
            $x = $n[$part] === null ? null : $this->evaluate($n[$part], $scope);

            return $x === null || is_int($x) ? $x : throw new PyError('TypeError', 'batas potongan [ : ] harus bilangan bulat', $n['line']);
        }, ['from', 'to', 'step']);
        $step ??= 1;
        if ($step === 0) {
            throw new PyError('ValueError', 'langkah potongan tidak boleh 0', $n['line']);
        }
        $count = count($items);
        $clamp = function (?int $x, int $default) use ($count, $step) {
            if ($x === null) {
                return $default;
            }
            $x += $x < 0 ? $count : 0;

            return $step > 0 ? max(0, min($count, $x)) : max(-1, min($count - 1, $x));
        };
        $from = $clamp($from, $step > 0 ? 0 : $count - 1);
        $to = $clamp($to, $step > 0 ? $count : -1);
        $out = [];
        for ($i = $from; $step > 0 ? $i < $to : $i > $to; $i += $step) {
            $this->step();
            $out[] = $items[$i];
        }

        return is_string($v) ? implode('', $out) : ($v instanceof PyRange ? throw new Unsupported('memotong range') : new PySeq($out, $v->kind));
    }
}
