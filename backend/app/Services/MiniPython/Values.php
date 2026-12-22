<?php

namespace App\Services\MiniPython;

/** Aturan nilai Python: tipe, kebenaran, perbandingan, dan bentuk teksnya (str, repr, format). */
class Values
{
    public static function type(mixed $v): string
    {
        return match (true) {
            $v === null => 'NoneType',
            is_bool($v) => 'bool',
            is_int($v) => 'int',
            is_float($v) => 'float',
            is_string($v) => 'str',
            $v instanceof PySeq => $v->kind,
            $v instanceof PyDict => 'dict',
            $v instanceof PyRange => 'range',
            $v instanceof PyError => $v->kind,
            $v instanceof PyCallable => ['def' => 'function', 'method' => 'builtin_function_or_method'][$v->kind]
                ?? (in_array($v->name, Builtins::TYPES, true) ? 'type' : 'builtin_function_or_method'),
            default => throw new Unsupported('nilai ini'),
        };
    }

    public static function isNumber(mixed $v): bool
    {
        return is_int($v) || is_float($v) || is_bool($v);
    }

    public static function truthy(mixed $v): bool
    {
        return match (true) {
            $v instanceof PySeq, $v instanceof PyDict => $v->items !== [],
            $v instanceof PyRange => $v->count() > 0,
            is_string($v) => $v !== '',   // "0" bernilai True di Python
            is_object($v) => true,
            default => (bool) $v,
        };
    }

    public static function equal(mixed $a, mixed $b, Interpreter $py): bool
    {
        $py->step();   // list yang bersarang berlipat bisa berisi jutaan perbandingan
        if (self::isNumber($a) && self::isNumber($b)) {
            return $a + 0 == $b + 0;
        }
        if ($a instanceof PySeq && $b instanceof PySeq) {
            if ($a->kind !== $b->kind || count($a->items) !== count($b->items)) {
                return false;
            }
            foreach ($a->items as $i => $x) {
                if (! self::equal($x, $b->items[$i], $py)) {
                    return false;
                }
            }

            return true;
        }
        if ($a instanceof PyDict && $b instanceof PyDict) {
            if (count($a->items) !== count($b->items)) {
                return false;
            }
            foreach ($a->items as $k => [, $v]) {
                if (! isset($b->items[$k]) || ! self::equal($v, $b->items[$k][1], $py)) {
                    return false;
                }
            }

            return true;
        }
        if ($a instanceof PyRange && $b instanceof PyRange) {
            return $a == $b;
        }
        if ($a instanceof PyCallable && $b instanceof PyCallable) {
            return $a === $b || ($a->kind === 'builtin' && $b->kind === 'builtin' && $a->name === $b->name);
        }

        return $a === $b;
    }

    public static function compare(mixed $a, mixed $b, string $op, int $line, Interpreter $py): int
    {
        if (self::isNumber($a) && self::isNumber($b)) {
            return $a + 0 <=> $b + 0;
        }
        if (is_string($a) && is_string($b)) {
            return strcmp($a, $b) <=> 0;   // urutan byte UTF-8 sama dengan urutan kode huruf
        }
        if ($a instanceof PySeq && $b instanceof PySeq && $a->kind === $b->kind && in_array($a->kind, ['list', 'tuple'], true)) {
            foreach ($a->items as $i => $x) {
                if (! array_key_exists($i, $b->items)) {
                    return 1;
                }
                if (! self::equal($x, $b->items[$i], $py)) {
                    return self::compare($x, $b->items[$i], $op, $line, $py);
                }
            }

            return count($a->items) <=> count($b->items);
        }
        throw new PyError('TypeError', 'nilai bertipe ' . self::type($a) . ' dan ' . self::type($b) . " tidak bisa dibandingkan dengan {$op}", $line);
    }

    /** Bentuk teks sebuah kunci dict, supaya 1 dan 1.0 dianggap kunci yang sama seperti di Python. */
    public static function key(mixed $v, int $line, Interpreter $py): string
    {
        $py->step();
        if (is_float($v) && floor($v) === $v && abs($v) < 1e15) {
            $v = (int) $v;
        }

        return match (true) {
            $v === null => 'n',
            is_string($v) => 's' . $v,
            is_bool($v), is_int($v) => 'i' . (int) $v,
            is_float($v) => 'f' . self::float($v),
            $v instanceof PySeq && $v->kind === 'tuple' => $py->sized('t' . json_encode(array_map(fn ($x) => self::key($x, $line, $py), $v->items))),
            $v instanceof PySeq, $v instanceof PyDict => throw new PyError('TypeError', self::type($v) . ' tidak bisa menjadi kunci dictionary', $line),
            default => throw new Unsupported('kunci dictionary ini'),
        };
    }

    public static function float(float $v): string
    {
        if (! is_finite($v)) {
            throw new Unsupported('angka tak hingga');
        }
        if ($v == 0.0) {
            return (fdiv(1, $v) < 0 ? '-' : '') . '0.0';
        }
        // 17 angka cukup untuk semua float; dicari bentuk terpendek yang nilainya tetap sama.
        for ($digits = 0; $digits <= 16; $digits++) {
            $text = sprintf("%.{$digits}e", $v);
            if ((float) $text === $v) {
                break;
            }
        }
        preg_match('/^(-?)(\d)(?:\.(\d+))?e([+-]\d+)$/', $text, $m);
        $num = $m[2] . rtrim($m[3], '0');
        $exp = (int) $m[4];
        if ($exp < -4 || $exp >= 16) {
            return $m[1] . $num[0] . (strlen($num) > 1 ? '.' . substr($num, 1) : '') . 'e' . ($exp < 0 ? '-' : '+') . str_pad((string) abs($exp), 2, '0', STR_PAD_LEFT);
        }
        if ($exp < 0) {
            return $m[1] . '0.' . str_repeat('0', -$exp - 1) . $num;
        }
        $num = str_pad($num, $exp + 2, '0');

        return $m[1] . substr($num, 0, $exp + 1) . '.' . substr($num, $exp + 1);
    }

    public static function str(mixed $v, Interpreter $py): string
    {
        return is_string($v) ? $v : self::repr($v, $py);
    }

    public static function repr(mixed $v, Interpreter $py, int $depth = 0): string
    {
        $py->step();
        if ($depth > 20) {
            throw new Unsupported('data yang bersarang terlalu dalam');
        }
        $inner = fn ($x) => self::repr($x, $py, $depth + 1);
        if ($v instanceof PySeq) {
            $body = implode(', ', array_map($inner, $v->items));

            return $py->sized(match ($v->kind) {
                'list' => "[{$body}]",
                'tuple' => count($v->items) === 1 ? "({$body},)" : "({$body})",
                'dict_keys', 'dict_values', 'dict_items' => "{$v->kind}([{$body}])",
                default => throw new Unsupported("mencetak {$v->kind}"),
            });
        }
        if ($v instanceof PyDict) {
            return $py->sized('{' . implode(', ', array_map(fn ($e) => $inner($e[0]) . ': ' . $inner($e[1]), $v->items)) . '}');
        }

        return match (true) {
            $v === null => 'None',
            is_bool($v) => $v ? 'True' : 'False',
            is_int($v) => (string) $v,
            is_float($v) => self::float($v),
            is_string($v) => self::quote($v),
            $v instanceof PyRange => "range({$v->start}, {$v->stop}" . ($v->step === 1 ? ')' : ", {$v->step})"),
            $v instanceof PyCallable && self::type($v) === 'type' => "<class '{$v->name}'>",
            default => throw new Unsupported('mencetak ' . self::type($v)),
        };
    }

    private static function quote(string $s): string
    {
        $q = str_contains($s, "'") && ! str_contains($s, '"') ? '"' : "'";

        return $q . str_replace(['\\', "\n", "\t", $q], ['\\\\', '\\n', '\\t', '\\' . $q], $s) . $q;
    }

    /** format(nilai, spec), contoh spec: .2f  ,  05d  >10  .1% */
    public static function format(mixed $v, string $spec, Interpreter $py, int $line): string
    {
        if ($spec === '') {
            return self::str($v, $py);
        }
        if (! preg_match('/^(?:(.)?([<>^]))?(\+)?(0)?(\d{1,3})?(,)?(?:\.(\d{1,2}))?([a-zA-Z%])?$/u', $spec, $m, PREG_UNMATCHED_AS_NULL)) {
            throw new Unsupported("format {$spec}");
        }
        [, $fill, $align, $plus, $zero, $width, $comma, $precision, $type] = array_pad($m, 9, null);
        if (is_string($v)) {
            if (! in_array($type, [null, 's'], true) || $plus || $comma || $zero !== null) {
                throw new PyError('ValueError', "format {$spec} hanya untuk angka, sedangkan nilainya teks", $line);
            }
            $body = $precision === null ? $v : mb_substr($v, 0, (int) $precision);
            $align ??= '<';
        } elseif (self::isNumber($v) && ! is_bool($v)) {
            if ($type === null && is_float($v) && $precision === null) {
                $body = self::float(abs($v));
            } elseif (in_array($type, [null, 'd'], true) && is_int($v) && $precision === null) {
                $body = (string) abs($v);
            } elseif (in_array($type, ['f', '%'], true)) {
                $body = self::fixed(abs($type === '%' ? $v * 100 : $v), (int) ($precision ?? 6)) . ($type === '%' ? '%' : '');
            } elseif ($type === 'd') {
                throw new PyError('ValueError', 'format d hanya untuk bilangan bulat (int)', $line);
            } else {
                throw new Unsupported("format {$spec}");
            }
            if ($comma) {
                $body = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', strstr($body . '.', '.', true)) . strstr($body, '.');
            }
            $sign = $v < 0 || (is_float($v) && fdiv(1, $v) < 0 && $v == 0.0) ? '-' : ($plus ?? '');
            if ($zero !== null && $align === null) {
                if ($comma) {
                    throw new Unsupported("format {$spec}");
                }
                $body = str_pad($body, (int) $width - strlen($sign), '0', STR_PAD_LEFT);
            }
            $body = $sign . $body;
            $align ??= '>';
        } else {
            throw new Unsupported("format {$spec} untuk " . self::type($v));
        }
        $gap = max(0, (int) $width - mb_strlen($body));
        $left = ['<' => 0, '>' => $gap, '^' => intdiv($gap, 2)][$align];
        $fill ??= ' ';

        return str_repeat($fill, $left) . $body . str_repeat($fill, $gap - $left);
    }

    /** Pembulatan ke $n desimal dari nilai float yang sebenarnya, sama dengan Python. */
    public static function fixed(float|int $v, int $n): string
    {
        if (abs($v) >= 1e15 || $n > 15) {
            throw new Unsupported('angka yang terlalu besar');
        }

        // 45 angka di belakang koma cukup untuk melihat apakah nilainya tepat di tengah.
        $exact = sprintf('%.45F', $v);
        [$int, $frac] = explode('.', $exact);
        $kept = $int . substr($frac, 0, $n);
        $rest = substr($frac, $n);
        $half = '5' . str_repeat('0', strlen($rest) - 1);
        $cmp = strcmp($rest, $half);
        $up = $cmp > 0 || ($cmp === 0 && ((int) substr($kept, -1)) % 2 === 1);
        if ($up) {
            $digits = str_split(ltrim($kept, '-'));
            for ($i = count($digits) - 1; $i >= 0; $i--) {
                if ($digits[$i] !== '9') {
                    $digits[$i] = (string) ($digits[$i] + 1);
                    break;
                }
                $digits[$i] = '0';
            }
            $kept = ($kept[0] === '-' ? '-' : '') . ($i < 0 ? '1' : '') . implode('', $digits);
        }

        return $n === 0 ? $kept : substr($kept, 0, -$n) . '.' . substr($kept, -$n);
    }
}
