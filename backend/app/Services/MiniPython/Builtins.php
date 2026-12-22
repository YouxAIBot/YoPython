<?php

namespace App\Services\MiniPython;

/** Fungsi bawaan dan method yang dikenal. Yang ada di Python tapi tidak di sini melempar Unsupported. */
class Builtins
{
    public const TYPES = ['int', 'float', 'str', 'bool', 'list', 'tuple', 'dict', 'range', 'type'];

    private const FUNCTIONS = ['print', 'len', 'sum', 'min', 'max', 'abs', 'round', 'pow', 'sorted', 'reversed', 'enumerate', 'zip', 'any', 'all', 'divmod',
        ...self::TYPES];

    /** Nama lain yang benar ada di Python: jangan dibilang belum dibuat. */
    private const REAL = ['input', 'open', 'set', 'frozenset', 'map', 'filter', 'chr', 'ord', 'bin', 'hex', 'oct', 'id', 'hash', 'help', 'dir', 'eval', 'exec',
        'format', 'repr', 'ascii', 'bytes', 'bytearray', 'complex', 'iter', 'next', 'object', 'super', 'isinstance', 'issubclass', 'callable', 'getattr',
        'setattr', 'hasattr', 'delattr', 'globals', 'locals', 'vars', 'slice', 'property', 'staticmethod', 'classmethod', 'memoryview', 'compile', 'exit',
        'quit', 'breakpoint', '__name__', '__file__', '__import__', 'KeyboardInterrupt', 'RuntimeError', 'SyntaxError', 'OverflowError', 'ImportError',
        'StopIteration', 'OSError', 'FileNotFoundError', 'RecursionError', 'NotImplementedError', 'IndentationError', 'AssertionError', 'UnicodeError'];

    private const METHODS = [
        'str' => ['upper', 'lower', 'capitalize', 'title', 'strip', 'lstrip', 'rstrip', 'replace', 'split', 'join', 'count', 'find', 'index',
            'startswith', 'endswith', 'isdigit', 'isalpha', 'isupper', 'islower', 'format', 'zfill', 'center', 'ljust', 'rjust', 'swapcase'],
        'list' => ['append', 'extend', 'insert', 'remove', 'pop', 'clear', 'index', 'count', 'sort', 'reverse', 'copy'],
        'tuple' => ['index', 'count'],
        'dict' => ['get', 'keys', 'values', 'items', 'pop', 'update', 'setdefault', 'clear', 'copy'],
    ];

    /** Method asli lain yang belum didukung. */
    private const REAL_METHODS = [
        'str' => ['casefold', 'encode', 'expandtabs', 'format_map', 'isalnum', 'isascii', 'isdecimal', 'isidentifier', 'isnumeric', 'isprintable', 'isspace',
            'istitle', 'maketrans', 'partition', 'removeprefix', 'removesuffix', 'rfind', 'rindex', 'rpartition', 'rsplit', 'splitlines', 'translate'],
        'dict' => ['fromkeys', 'popitem'],
        'int' => ['bit_length', 'bit_count', 'to_bytes', 'from_bytes', 'real', 'imag', 'is_integer', 'conjugate', 'numerator', 'denominator'],
        'float' => ['is_integer', 'hex', 'fromhex', 'real', 'imag', 'as_integer_ratio', 'conjugate'],
    ];

    public static function has(string $name): bool
    {
        return in_array($name, self::FUNCTIONS, true);
    }

    public static function isReal(string $name): bool
    {
        return in_array($name, self::REAL, true) || str_starts_with($name, '__');
    }

    public static function hasMethod(mixed $self, string $name): bool
    {
        $type = Values::type($self);
        if (in_array($name, self::METHODS[$type] ?? [], true)) {
            return true;
        }
        if (in_array($name, self::REAL_METHODS[$type] ?? [], true) || str_starts_with($name, '__') || ! in_array($type, ['str', 'list', 'tuple', 'dict', 'int', 'float', 'bool', 'NoneType'], true)) {
            throw new Unsupported(".{$name}");
        }

        return false;
    }

    private static function arity(string $name, array $args, int $min, int $max, int $line): void
    {
        if (count($args) < $min || count($args) > $max) {
            $want = $min === $max ? $min : "{$min} sampai {$max}";
            throw new PyError('TypeError', "{$name}() butuh {$want} nilai, tapi diberi " . count($args), $line);
        }
    }

    private static function named(string $name, array $named, array $allowed): void
    {
        foreach (array_keys($named) as $k) {
            if (! in_array($k, $allowed, true)) {
                throw new Unsupported("{$name}({$k}=)");
            }
        }
    }

    public static function call(Interpreter $py, string $name, array $a, array $named, int $line): mixed
    {
        self::named($name, $named, ['print' => ['sep', 'end'], 'sorted' => ['reverse'], 'enumerate' => ['start'], 'sum' => ['start'], 'min' => ['default'],
            'max' => ['default'], 'round' => ['ndigits']][$name] ?? []);
        if (! in_array($name, ['print', 'min', 'max', 'zip'], true)) {
            [$min, $max] = ['range' => [1, 3], 'round' => [1, 2], 'pow' => [2, 2], 'enumerate' => [1, 2], 'sum' => [1, 2], 'divmod' => [2, 2],
                'int' => [0, 1], 'float' => [0, 1], 'str' => [0, 1], 'bool' => [0, 1], 'list' => [0, 1], 'tuple' => [0, 1], 'dict' => [0, 0]][$name] ?? [1, 1];
            if ($name === 'dict' && $a !== [] || $name === 'pow' && count($a) === 3 || $name === 'int' && count($a) === 2) {
                throw new Unsupported("bentuk {$name}() ini");
            }
            self::arity($name, $a, $min, $max, $line);
        }

        switch ($name) {
            case 'print':
                foreach ($named as $k => $v) {
                    if ($v !== null && ! is_string($v)) {
                        throw new PyError('TypeError', "{$k} harus berisi teks", $line);
                    }
                }
                $py->write(implode($named['sep'] ?? ' ', array_map(fn ($v) => Values::str($v, $py), $a)) . ($named['end'] ?? "\n"));

                return null;
            case 'len':
                return match (true) {
                    is_string($a[0]) => mb_strlen($a[0]),
                    $a[0] instanceof PyDict => count($a[0]->items),
                    $a[0] instanceof PySeq && $a[0]->kind !== 'generator' => count($a[0]->items),
                    $a[0] instanceof PyRange => $a[0]->count(),
                    default => throw new PyError('TypeError', 'len() tidak bisa dipakai untuk ' . Values::type($a[0]), $line),
                };
            case 'sum':
                $total = $a[1] ?? $named['start'] ?? 0;
                $items = $py->all($a[0], $line);
                if (array_filter($items, 'is_float') !== []) {
                    return self::floatSum($items, $total, $line);
                }
                foreach ($items as $v) {
                    $total = $py->binary('+', $total, $v, $line);
                }

                return $total;
            case 'min':
            case 'max':
                if ($a === []) {
                    throw new PyError('TypeError', "{$name}() belum diberi nilai", $line);
                }
                $items = count($a) === 1 ? $py->all($a[0], $line) : $a;
                if ($items === []) {
                    return array_key_exists('default', $named) ? $named['default'] : throw new PyError('ValueError', "{$name}() tidak bisa dipakai untuk isi kosong", $line);
                }
                $best = array_shift($items);
                foreach ($items as $v) {
                    $c = Values::compare($v, $best, $name === 'min' ? '<' : '>', $line, $py);
                    $best = ($name === 'min' ? $c < 0 : $c > 0) ? $v : $best;
                }

                return $best;
            case 'abs':
                return abs(self::num($a[0], 'abs', $line));
            case 'divmod':
                return new PySeq([$py->binary('//', $a[0], $a[1], $line), $py->binary('%', $a[0], $a[1], $line)], 'tuple');
            case 'pow':
                return $py->binary('**', $a[0], $a[1], $line);
            case 'round':
                $v = self::num($a[0], 'round', $line);
                $n = $a[1] ?? $named['ndigits'] ?? null;
                if ($n !== null && (! is_int($n) || $n < 0)) {
                    throw new Unsupported('round() dengan nilai ini');
                }
                if (is_int($v)) {
                    return $v;
                }
                $text = Values::fixed($v, $n ?? 0);

                return $n === null ? (int) $text : (float) $text;
            case 'sorted':
                return new PySeq(self::sort($py->all($a[0], $line), Values::truthy($named['reverse'] ?? false), $line, $py));
            case 'reversed':
                return new PySeq(array_reverse($py->all($a[0], $line)), 'generator');
            case 'enumerate':
                $i = $a[1] ?? $named['start'] ?? 0;

                return new PySeq(array_map(function ($v) use (&$i) {
                    return new PySeq([$i++, $v], 'tuple');
                }, $py->all($a[0], $line)), 'generator');
            case 'zip':
                $lists = array_map(fn ($v) => $py->all($v, $line), $a);
                $out = [];
                for ($i = 0, $n = $lists === [] ? 0 : min(array_map('count', $lists)); $i < $n; $i++) {
                    $out[] = new PySeq(array_column($lists, $i), 'tuple');
                }

                return new PySeq($out, 'generator');
            case 'any':
            case 'all':
                foreach ($py->iterate($a[0], $line) as $v) {
                    $py->step();
                    if (Values::truthy($v) === ($name === 'any')) {
                        return $name === 'any';
                    }
                }

                return $name === 'all';
            case 'range':
                foreach ($a as $v) {
                    if (! is_int($v) && ! is_bool($v)) {
                        throw new PyError('TypeError', 'range() hanya menerima bilangan bulat, bukan ' . Values::type($v), $line);
                    }
                }
                $a = array_map('intval', $a);
                [$start, $stop, $step] = count($a) === 1 ? [0, $a[0], 1] : [$a[0], $a[1], $a[2] ?? 1];

                return $step === 0 ? throw new PyError('ValueError', 'langkah range() tidak boleh 0', $line) : new PyRange($start, $stop, $step);
            case 'type':
                $type = Values::type($a[0]);

                return in_array($type, self::TYPES, true) ? new PyCallable('builtin', $type) : throw new Unsupported("type() untuk {$type}");
            case 'str':
                return $a === [] ? '' : Values::str($a[0], $py);
            case 'bool':
                return $a !== [] && Values::truthy($a[0]);
            case 'list':
            case 'tuple':
                return new PySeq($a === [] ? [] : $py->all($a[0], $line), $name);
            case 'dict':
                return new PyDict;
            case 'int':
                return self::toInt($a[0] ?? 0, $line);
            case 'float':
                return self::toFloat($a[0] ?? 0.0, $line);
        }
        throw new Unsupported("{$name}()");
    }

    /** Sejak Python 3.12, sum() untuk float memakai penjumlahan terkompensasi (Neumaier). */
    private static function floatSum(array $items, mixed $total, int $line): float
    {
        $sum = (float) self::num($total, 'sum', $line);
        $rest = 0.0;
        foreach ($items as $v) {
            if (is_int(self::num($v, 'sum', $line))) {
                $sum += $v;   // bilangan bulat ditambahkan biasa, tanpa kompensasi

                continue;
            }
            $t = $sum + $v;
            $rest += abs($sum) >= abs($v) ? ($sum - $t) + $v : ($v - $t) + $sum;
            $sum = $t;
        }

        return $sum + $rest;
    }

    private static function num(mixed $v, string $name, int $line): int|float
    {
        return Values::isNumber($v) ? $v + 0 : throw new PyError('TypeError', "{$name}() butuh angka, bukan " . Values::type($v), $line);
    }

    private static function toInt(mixed $v, int $line): int
    {
        if (is_string($v)) {
            $t = trim($v);
            if (! preg_match('/^[+-]?\d+(_\d+)*$/', $t)) {
                throw new PyError('ValueError', "teks \"{$v}\" tidak bisa diubah menjadi int", $line);
            }

            return strlen($t) > 18 ? throw new Unsupported('angka yang terlalu besar') : (int) str_replace('_', '', $t);
        }
        if (! Values::isNumber($v)) {
            throw new PyError('TypeError', 'int() tidak bisa mengubah ' . Values::type($v), $line);
        }

        return abs($v) < 9e18 ? (int) $v : throw new Unsupported('angka yang terlalu besar');
    }

    private static function toFloat(mixed $v, int $line): float
    {
        if (is_string($v)) {
            $t = trim($v);
            if (preg_match('/^[+-]?(inf|infinity|nan)$/i', $t)) {
                throw new Unsupported('angka tak hingga');
            }
            if (! preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?$/', $t)) {
                throw new PyError('ValueError', "teks \"{$v}\" tidak bisa diubah menjadi float", $line);
            }

            return (float) $t;
        }

        return Values::isNumber($v) ? (float) $v : throw new PyError('TypeError', 'float() tidak bisa mengubah ' . Values::type($v), $line);
    }

    private static function sort(array $items, bool $reverse, int $line, Interpreter $py): array
    {
        usort($items, fn ($x, $y) => $reverse ? Values::compare($y, $x, '<', $line, $py) : Values::compare($x, $y, '<', $line, $py));

        return $items;
    }

    public static function method(Interpreter $py, mixed $self, string $name, array $a, array $named, int $line): mixed
    {
        $py->step();
        if ($name !== 'format') {
            self::named(".{$name}", $named, $name === 'sort' ? ['reverse'] : []);
            [$min, $max] = ['strip' => [0, 1], 'lstrip' => [0, 1], 'rstrip' => [0, 1], 'replace' => [2, 3], 'split' => [0, 2], 'zfill' => [1, 1],
                'join' => [1, 1], 'count' => [1, 1], 'find' => [1, 1], 'index' => [1, 1], 'startswith' => [1, 1], 'endswith' => [1, 1], 'center' => [1, 2],
                'ljust' => [1, 2], 'rjust' => [1, 2], 'append' => [1, 1], 'extend' => [1, 1], 'insert' => [2, 2], 'remove' => [1, 1], 'get' => [1, 2],
                'update' => [1, 1], 'setdefault' => [1, 2], 'pop' => $self instanceof PyDict ? [1, 2] : [0, 1]][$name] ?? [0, 0];
            if (in_array($name, ['count', 'find', 'index', 'startswith', 'endswith'], true) && in_array(count($a), [2, 3], true)) {
                throw new Unsupported("bentuk .{$name}() ini");
            }
            self::arity(".{$name}", $a, $min, $max, $line);
        }

        return match (true) {
            is_string($self) => self::strMethod($py, $self, $name, $a, $named, $line),
            $self instanceof PySeq => self::seqMethod($py, $self, $name, $a, $named, $line),
            default => self::dictMethod($py, $self, $name, $a, $line),
        };
    }

    private static function strMethod(Interpreter $py, string $s, string $name, array $a, array $named, int $line): mixed
    {
        $wantsText = ['strip', 'lstrip', 'rstrip', 'replace', 'split', 'count', 'find', 'index', 'startswith', 'endswith'];
        if (in_array($name, $wantsText, true)) {
            foreach (array_slice($a, 0, $name === 'split' ? 1 : 2) as $v) {
                if (! is_string($v)) {
                    throw $v instanceof PySeq || $v === null ? new Unsupported("bentuk .{$name}() ini") : new PyError('TypeError', ".{$name}() butuh teks, bukan " . Values::type($v), $line);
                }
            }
        }
        if (in_array($name, ['title', 'capitalize', 'swapcase', 'center', 'isalpha', 'isupper', 'islower', 'isdigit'], true) && preg_match('/[^\x00-\x7f]/', $s)) {
            throw new Unsupported("huruf khusus di .{$name}()");
        }
        $chars = isset($a[0]) && is_string($a[0]) ? $a[0] : " \n\t\r\v\f";
        if (str_ends_with($name, 'strip') && preg_match('/[^\x00-\x7f]|\.\./', $chars)) {
            throw new Unsupported("bentuk .{$name}() ini");
        }
        $empty = fn () => $a[0] === '' ? throw new Unsupported("teks kosong di .{$name}()") : null;

        switch ($name) {
            case 'upper': return mb_strtoupper($s);
            case 'lower': return mb_strtolower($s);
            case 'capitalize': return ucfirst(strtolower($s));
            case 'title': return preg_replace_callback('/[A-Za-z]+/', fn ($m) => ucfirst(strtolower($m[0])), $s);
            case 'swapcase': return preg_replace_callback('/[A-Za-z]/', fn ($m) => ctype_upper($m[0]) ? strtolower($m[0]) : strtoupper($m[0]), $s);
            case 'strip': return trim($s, $chars);
            case 'lstrip': return ltrim($s, $chars);
            case 'rstrip': return rtrim($s, $chars);
            case 'replace':
                $empty();
                if (isset($a[2])) {
                    throw new Unsupported('replace() dengan 3 nilai');
                }

                return $py->sized(str_replace($a[0], $a[1], $s));
            case 'split':
                if (isset($a[1])) {
                    throw new Unsupported('split() dengan 2 nilai');
                }
                if ($a !== []) {
                    $empty();
                }

                return new PySeq($py->checked($a === [] ? preg_split('/\s+/', $s, -1, PREG_SPLIT_NO_EMPTY) : explode($a[0], $s)));
            case 'join':
                $items = $py->all($a[0], $line);
                foreach ($items as $v) {
                    if (! is_string($v)) {
                        throw new PyError('TypeError', '.join() hanya bisa menggabungkan teks, bukan ' . Values::type($v), $line);
                    }
                }

                return $py->sized(implode($s, $items));
            case 'count':
                $empty();

                return substr_count($s, $a[0]);
            case 'find':
            case 'index':
                $at = mb_strpos($s, $a[0]);

                return $at !== false ? $at : ($name === 'find' ? -1 : throw new PyError('ValueError', "teks \"{$a[0]}\" tidak ditemukan", $line));
            case 'startswith': return str_starts_with($s, $a[0]);
            case 'endswith': return str_ends_with($s, $a[0]);
            case 'isdigit': return ctype_digit($s);
            case 'isalpha': return ctype_alpha($s);
            case 'isupper': return preg_match('/[A-Z]/', $s) && ! preg_match('/[a-z]/', $s);
            case 'islower': return preg_match('/[a-z]/', $s) && ! preg_match('/[A-Z]/', $s);
            case 'zfill':
            case 'center':
            case 'ljust':
            case 'rjust':
                if (! is_int($a[0]) || $a[0] > 500 || (isset($a[1]) && (! is_string($a[1]) || mb_strlen($a[1]) !== 1))) {
                    throw new Unsupported("bentuk .{$name}() ini");
                }
                $gap = max(0, $a[0] - mb_strlen($s));
                $fill = $name === 'zfill' ? '0' : ($a[1] ?? ' ');
                if ($name === 'zfill' && preg_match('/^[+-]/', $s)) {
                    return $s[0] . str_repeat('0', $gap) . substr($s, 1);
                }
                $left = match ($name) {
                    'ljust' => 0,
                    'center' => intdiv($gap, 2) + ($gap & $a[0] & 1),
                    default => $gap,
                };

                return str_repeat($fill, $left) . $s . str_repeat($fill, $gap - $left);
            case 'format':
                $auto = 0;
                if (preg_match('/\{\{|\}\}/', $s)) {
                    throw new Unsupported('format() dengan {{ }}');
                }
                $out = preg_replace_callback('/\{([^{}]*)\}/', function ($m) use ($a, $named, &$auto, $py, $line) {
                    [$field, $spec] = array_pad(explode(':', $m[1], 2), 2, '');
                    $field = $field === '' ? (string) $auto++ : $field;
                    if (! preg_match('/^\w+$/', $field)) {
                        throw new Unsupported('bentuk format() ini');
                    }
                    $from = ctype_digit($field) ? $a : $named;

                    return array_key_exists($field, $from) ? Values::format($from[$field], $spec, $py, $line)
                        : throw new PyError('IndexError', 'jumlah {} di format() lebih banyak dari nilainya', $line);
                }, $s);

                return $py->sized($out);
        }
        throw new Unsupported(".{$name}()");
    }

    private static function seqMethod(Interpreter $py, PySeq $list, string $name, array $a, array $named, int $line): mixed
    {
        $find = function () use ($py, $list, $a) {
            foreach ($list->items as $i => $v) {
                $py->step();
                if (Values::equal($v, $a[0], $py)) {
                    return $i;
                }
            }

            return null;
        };
        switch ($name) {
            case 'append':
                $list->items[] = $a[0];
                $py->checked($list->items);

                return null;
            case 'extend':
                $py->extend($list, $a[0], $line);

                return null;
            case 'insert':
                if (! is_int($a[0])) {
                    throw new PyError('TypeError', 'indeks harus bilangan bulat', $line);
                }
                $n = count($list->items);
                array_splice($list->items, max(0, min($n, $a[0] < 0 ? $a[0] + $n : $a[0])), 0, [$a[1]]);

                return null;
            case 'remove':
                $i = $find() ?? throw new PyError('ValueError', 'nilai yang dihapus tidak ada di list', $line);
                array_splice($list->items, $i, 1);

                return null;
            case 'index':
                return $find() ?? throw new PyError('ValueError', 'nilai yang dicari tidak ada', $line);
            case 'count':
                return count(array_filter($list->items, fn ($v) => Values::equal($v, $a[0], $py)));
            case 'pop':
                if ($list->items === []) {
                    throw new PyError('IndexError', 'list sudah kosong', $line);
                }

                return array_splice($list->items, $py->position($a[0] ?? -1, count($list->items), $line), 1)[0];
            case 'clear':
                $list->items = [];

                return null;
            case 'sort':
                $list->items = self::sort($list->items, Values::truthy($named['reverse'] ?? false), $line, $py);

                return null;
            case 'reverse':
                $list->items = array_reverse($list->items);

                return null;
            case 'copy':
                return new PySeq($list->items);
        }
        throw new Unsupported(".{$name}()");
    }

    private static function dictMethod(Interpreter $py, PyDict $dict, string $name, array $a, int $line): mixed
    {
        $key = $a !== [] && $name !== 'update' ? Values::key($a[0], $line, $py) : null;
        switch ($name) {
            case 'get':
                return isset($dict->items[$key]) ? $dict->items[$key][1] : ($a[1] ?? null);
            case 'keys':
                return new PySeq(array_column($dict->items, 0), 'dict_keys');
            case 'values':
                return new PySeq(array_column($dict->items, 1), 'dict_values');
            case 'items':
                return new PySeq(array_map(fn ($e) => new PySeq($e, 'tuple'), array_values($dict->items)), 'dict_items');
            case 'pop':
                if (! isset($dict->items[$key])) {
                    return count($a) === 2 ? $a[1] : throw new PyError('KeyError', 'kunci itu tidak ada di dictionary', $line);
                }
                $v = $dict->items[$key][1];
                unset($dict->items[$key]);

                return $v;
            case 'update':
                if (! $a[0] instanceof PyDict) {
                    throw new Unsupported('update() dengan nilai ini');
                }
                foreach ($a[0]->items as $k => $e) {
                    $dict->items[$k] = [$dict->items[$k][0] ?? $e[0], $e[1]];
                }

                return null;
            case 'setdefault':
                $dict->items[$key] ??= [$a[0], $a[1] ?? null];

                return $dict->items[$key][1];
            case 'clear':
                $dict->items = [];

                return null;
            case 'copy':
                return clone $dict;
        }
        throw new Unsupported(".{$name}()");
    }
}
