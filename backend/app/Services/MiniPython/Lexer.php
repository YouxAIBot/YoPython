<?php

namespace App\Services\MiniPython;

/**
 * Memecah teks kode menjadi token [jenis, isi, baris].
 * Jenis: name, num, str, fstr, op, newline, indent, dedent, end.
 */
class Lexer
{
    private const OPS = ['**=', '//=', '...', '**', '//', '==', '!=', '<=', '>=', '+=', '-=', '*=', '/=', '%=', '->', ':=', '<<', '>>',
        '(', ')', '[', ']', '{', '}', ',', ':', '=', '+', '-', '*', '/', '%', '<', '>', '.', '&', '|', '^', '~', '@', ';'];

    public static function tokens(string $code): array
    {
        $s = str_replace(["\r\n", "\r"], "\n", $code);
        $len = strlen($s);
        $i = 0;
        $line = 1;
        $depth = 0;
        $indents = [0];
        $out = [];
        $lineStart = true;

        while ($i < $len) {
            if ($lineStart && $depth === 0) {
                $width = 0;
                while ($i < $len && ($s[$i] === ' ' || $s[$i] === "\t")) {
                    $width = $s[$i] === "\t" ? intdiv($width, 8) * 8 + 8 : $width + 1;
                    $i++;
                }
                if ($i >= $len || $s[$i] === "\n" || $s[$i] === '#') {
                    while ($i < $len && $s[$i] !== "\n") {
                        $i++;
                    }
                    $i++;
                    $line++;

                    continue;
                }
                if ($width > end($indents)) {
                    $indents[] = $width;
                    $out[] = ['indent', '', $line];
                }
                while ($width < end($indents)) {
                    array_pop($indents);
                    $out[] = ['dedent', '', $line];
                }
                if ($width !== end($indents)) {
                    throw new PyError('IndentationError', 'lebar menjoroknya tidak sama dengan baris lain di blok yang sama', $line);
                }
                $lineStart = false;
            }

            $ch = $s[$i];
            if ($ch === "\n") {
                if ($depth === 0) {
                    $out[] = ['newline', '', $line];
                    $lineStart = true;
                }
                $i++;
                $line++;
            } elseif ($ch === ' ' || $ch === "\t") {
                $i++;
            } elseif ($ch === '#') {
                while ($i < $len && $s[$i] !== "\n") {
                    $i++;
                }
            } elseif ($ch === '\\' && ($s[$i + 1] ?? '') === "\n") {
                $i += 2;
                $line++;
            } elseif (preg_match('/\G([A-Za-z]{0,2})("""|\'\'\'|"|\')/', $s, $m, 0, $i)) {
                $prefix = strtolower($m[1]);
                if (! in_array($prefix, ['', 'f', 'r', 'u', 'fr', 'rf'], true)) {
                    throw new Unsupported("teks berawalan {$m[1]}");
                }
                $begin = $line;
                [$raw, $i, $line] = self::quoted($s, $i + strlen($m[0]), $m[2], $line);
                $isRaw = str_contains($prefix, 'r');
                $out[] = str_contains($prefix, 'f')
                    ? ['fstr', self::fstring($raw, $isRaw, $begin), $begin]
                    : ['str', $isRaw ? $raw : self::unescape($raw), $begin];
            } elseif (preg_match('/\G(?:\d[\d_]*\.?\d*(?:[eE][+-]?\d+)?|\.\d+(?:[eE][+-]?\d+)?)/', $s, $m, 0, $i)) {
                $i += strlen($m[0]);
                if (preg_match('/\G\w/', $s, $x, 0, $i)) {
                    if (preg_match('/^0$/', $m[0]) && preg_match('/[xXbBoO]/', $x[0])) {
                        throw new Unsupported('angka heksadesimal atau biner');
                    }
                    throw new PyError('SyntaxError', 'nama variabel tidak boleh diawali angka', $line);
                }
                $out[] = ['num', self::number($m[0], $line), $line];
            } elseif (preg_match('/\G[A-Za-z_]\w*/', $s, $m, 0, $i)) {
                $out[] = ['name', $m[0], $line];
                $i += strlen($m[0]);
            } else {
                $op = null;
                foreach (self::OPS as $candidate) {
                    if (substr_compare($s, $candidate, $i, strlen($candidate)) === 0) {
                        $op = $candidate;
                        break;
                    }
                }
                if ($op === null && $ch === '!') {
                    throw new PyError('SyntaxError', 'tanda ! tidak bisa dipakai sendirian', $line);
                }
                if ($op === null) {
                    throw ord($ch) > 127 ? new Unsupported('huruf khusus di luar teks') : new PyError('SyntaxError', "tanda {$ch} tidak dikenal", $line);
                }
                $depth += str_contains('([{', $op) ? 1 : (str_contains(')]}', $op) ? -1 : 0);
                $depth = max(0, $depth);
                $out[] = ['op', $op, $line];
                $i += strlen($op);
            }
        }
        if ($depth > 0) {
            throw new PyError('SyntaxError', 'ada kurung yang belum ditutup', $line);
        }
        if (! $lineStart) {
            $out[] = ['newline', '', $line];
        }
        while (count($indents) > 1) {
            array_pop($indents);
            $out[] = ['dedent', '', $line];
        }
        $out[] = ['end', '', $line];

        return $out;
    }

    /** @return array{string, int, int} isi mentah, posisi sesudah kutip penutup, nomor baris */
    private static function quoted(string $s, int $i, string $quote, int $line): array
    {
        $start = $i;
        $size = strlen($quote);
        for ($len = strlen($s); $i < $len; $i++) {
            if ($s[$i] === '\\') {
                $line += ($s[$i + 1] ?? '') === "\n" ? 1 : 0;
                $i++;
            } elseif (substr($s, $i, $size) === $quote) {
                return [substr($s, $start, $i - $start), $i + $size, $line];
            } elseif ($s[$i] === "\n") {
                if ($size === 1) {
                    break;
                }
                $line++;
            }
        }
        throw new PyError('SyntaxError', 'tanda kutipnya belum ditutup', $line);
    }

    private static function unescape(string $raw): string
    {
        return preg_replace_callback('/\\\\(.)/s', fn ($m) => match ($m[1]) {
            'n' => "\n", 't' => "\t", '\\' => '\\', '"' => '"', "'" => "'", "\n" => '',
            'x', 'u', 'U', 'N', 'r', 'a', 'b', 'f', 'v', '0', '1', '2', '3', '4', '5', '6', '7' => throw new Unsupported("kode khusus \\{$m[1]}"),
            default => $m[0],
        }, $raw);
    }

    private static function number(string $text, int $line): int|float
    {
        $clean = str_replace('_', '', $text);
        if (preg_match('/[.eE]/', $clean)) {
            $value = (float) $clean;

            return is_finite($value) ? $value : throw new Unsupported('angka yang terlalu besar');
        }
        if (strlen($clean) > 1 && $clean[0] === '0' && trim($clean, '0') !== '') {
            throw new PyError('SyntaxError', 'angka tidak boleh diawali 0', $line);
        }
        if (strlen($clean) > 18) {
            throw new Unsupported('angka yang terlalu besar');
        }

        return (int) $clean;
    }

    /** Bagian f-string: teks, atau [ekspresi, 'r' atau null, format]. */
    private static function fstring(string $raw, bool $isRaw, int $line): array
    {
        $parts = [];
        $text = '';
        $flush = function () use (&$parts, &$text, $isRaw) {
            if ($text !== '') {
                $parts[] = $isRaw ? $text : self::unescape($text);
                $text = '';
            }
        };
        for ($i = 0, $len = strlen($raw); $i < $len; $i++) {
            $ch = $raw[$i];
            if (($ch === '{' || $ch === '}') && ($raw[$i + 1] ?? '') === $ch) {
                $text .= $ch;
                $i++;
            } elseif ($ch === '}') {
                throw new PyError('SyntaxError', 'ada } yang kelebihan di dalam f-string', $line);
            } elseif ($ch === '{') {
                $flush();
                $depth = 0;
                $quote = null;
                $colon = null;
                for ($j = $i + 1; $j < $len; $j++) {
                    $c = $raw[$j];
                    if ($quote !== null) {
                        $quote = $c === $quote ? null : $quote;
                    } elseif ($colon !== null) {
                        if ($c === '{') {
                            throw new Unsupported('format bersarang di f-string');
                        }
                        if ($c === '}') {
                            break;
                        }
                    } elseif ($c === '"' || $c === "'") {
                        $quote = $c;
                    } elseif (str_contains('([{', $c)) {
                        $depth++;
                    } elseif ($depth > 0 && str_contains(')]}', $c)) {
                        $depth--;
                    } elseif ($c === '}') {
                        break;
                    } elseif ($c === ':' && $depth === 0) {
                        $colon = $j;
                    }
                }
                if ($j >= $len) {
                    throw new PyError('SyntaxError', 'kurung kurawal di f-string belum ditutup', $line);
                }
                $expr = substr($raw, $i + 1, ($colon ?? $j) - $i - 1);
                $spec = $colon === null ? '' : substr($raw, $colon + 1, $j - $colon - 1);
                $conv = null;
                if (preg_match('/^(.*)!([rs])$/s', $expr, $m)) {
                    [$expr, $conv] = [$m[1], $m[2] === 'r' ? 'r' : null];
                }
                if (preg_match('/[^=!<>]=\s*$/', $expr) || str_contains($expr, '\\')) {
                    throw new Unsupported('bentuk f-string ini');
                }
                if (trim($expr) === '') {
                    throw new PyError('SyntaxError', 'isi kurung kurawal di f-string kosong', $line);
                }
                $parts[] = [Parser::expression($expr, $line), $conv, $spec];
                $i = $j;
            } else {
                $text .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $text .= $raw[++$i];
                }
            }
        }
        $flush();

        return $parts;
    }
}
