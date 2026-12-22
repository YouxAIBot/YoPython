<?php

namespace App\Services\MiniPython;

use Closure;
use Generator;

/**
 * Menyusun token menjadi pohon kode. Setiap simpul berupa array ['t' => jenis, 'line' => baris, ...].
 * Hanya mengenal materi Unit 1-12 dan bentuk yang biasa dipakai orang yang sudah bisa Python.
 */
class Parser
{
    private const UNKNOWN = ['import', 'from', 'class', 'with', 'lambda', 'yield', 'async', 'await', 'raise', 'assert', 'del', 'nonlocal', 'match'];

    private const KEYWORDS = ['if', 'elif', 'else', 'for', 'while', 'def', 'return', 'try', 'except', 'finally', 'in', 'and', 'or', 'not', 'is',
        'break', 'continue', 'pass', 'global', 'True', 'False', 'None', 'as'];

    private int $p = 0;

    private int $loops = 0;

    private bool $inDef = false;

    private function __construct(private readonly array $toks) {}

    public static function program(string $code): array
    {
        $parser = new self(Lexer::tokens($code));
        $body = [];
        while (! $parser->is('end')) {
            if ($parser->is('indent')) {
                throw new PyError('IndentationError', 'baris ini menjorok padahal tidak perlu', $parser->line());
            }
            array_push($body, ...$parser->statement());
        }

        return $body;
    }

    public static function expression(string $code, int $line): array
    {
        $toks = array_map(fn ($t) => [$t[0], $t[1], $line], Lexer::tokens('(' . $code . ')'));
        $parser = new self($toks);
        $node = $parser->exprList();
        $parser->want('newline');

        return $node;
    }

    /** Semua simpul di dalam pohon, termasuk isi f-string. */
    public static function walk(array $node): Generator
    {
        if (isset($node['t'])) {
            yield $node;
        }
        foreach ($node as $child) {
            if (is_array($child)) {
                yield from self::walk($child);
            }
        }
    }

    // ------------------------------------------------------------ Token

    private function line(): int
    {
        return $this->toks[$this->p][2];
    }

    private function is(string $kind, ?string $value = null, int $ahead = 0): bool
    {
        $t = $this->toks[$this->p + $ahead] ?? ['end', '', 0];

        return $t[0] === $kind && ($value === null || $t[1] === $value);
    }

    private function take(string $kind, ?string $value = null): bool
    {
        if ($this->is($kind, $value)) {
            $this->p++;

            return true;
        }

        return false;
    }

    private function want(string $kind, ?string $value = null): string
    {
        if (! $this->is($kind, $value)) {
            $this->fail($value === ':' ? 'titik dua (:) belum ditulis' : null);
        }

        return (string) $this->toks[$this->p++][1];
    }

    private function fail(?string $why = null): never
    {
        [$kind, $value, $line] = $this->toks[$this->p];
        if ($kind === 'name' && in_array($value, self::UNKNOWN, true)) {
            throw new Unsupported($value);
        }
        if ($kind === 'op' && in_array($value, ['*', ':=', '<<', '>>', '&', '|', '^', '~', '@', '...', ';'], true)) {
            throw new Unsupported("tanda {$value}");
        }
        throw new PyError('SyntaxError', $why ?? 'susunan kodenya tidak bisa dibaca Python', $line);
    }

    private function identifier(): string
    {
        if (! $this->is('name') || in_array($this->toks[$this->p][1], [...self::KEYWORDS, ...self::UNKNOWN], true)) {
            $this->fail();
        }

        return $this->want('name');
    }

    private function node(string $type, int $line, array $data = []): array
    {
        return ['t' => $type, 'line' => $line] + $data;
    }

    // ------------------------------------------------------------ Pernyataan

    /** @return list<array> */
    private function statement(): array
    {
        $line = $this->line();
        $word = $this->is('name') ? $this->toks[$this->p][1] : '';
        switch ($word) {
            case 'if':
                $this->p++;

                return [$this->ifRest($line)];
            case 'while':
                $this->p++;
                $test = $this->expr();
                $body = $this->loopBlock();

                return [$this->node('while', $line, ['test' => $test, 'body' => $body, 'else' => $this->elseBlock()])];
            case 'for':
                $this->p++;
                $target = $this->target();
                $this->want('name', 'in');
                $iter = $this->exprList();
                $body = $this->loopBlock();

                return [$this->node('for', $line, ['target' => $target, 'iter' => $iter, 'body' => $body, 'else' => $this->elseBlock()])];
            case 'def':
                return [$this->def($line)];
            case 'try':
                return [$this->tryStatement($line)];
        }

        $out = [$this->simple()];
        while ($this->take('op', ';')) {
            if (! $this->is('newline')) {
                $out[] = $this->simple();
            }
        }
        $this->want('newline');

        return $out;
    }

    private function ifRest(int $line): array
    {
        $test = $this->expr();
        $body = $this->block();
        $next = $this->line();
        $else = $this->take('name', 'elif') ? [$this->ifRest($next)] : $this->elseBlock();

        return $this->node('if', $line, ['test' => $test, 'body' => $body, 'else' => $else]);
    }

    private function loopBlock(): array
    {
        $this->loops++;
        $body = $this->block();
        $this->loops--;

        return $body;
    }

    private function elseBlock(): array
    {
        return $this->take('name', 'else') ? $this->block() : [];
    }

    private function block(): array
    {
        $this->want('op', ':');
        if (! $this->is('newline')) {
            $out = [$this->simple()];
            while ($this->take('op', ';')) {
                if (! $this->is('newline')) {
                    $out[] = $this->simple();
                }
            }
            $this->want('newline');

            return $out;
        }
        $this->p++;
        if (! $this->take('indent')) {
            throw new PyError('IndentationError', 'baris ini harus menjorok karena baris sebelumnya diakhiri titik dua', $this->line());
        }
        $out = [];
        while (! $this->take('dedent')) {
            if ($this->is('indent')) {
                throw new PyError('IndentationError', 'baris ini menjorok terlalu dalam', $this->line());
            }
            array_push($out, ...$this->statement());
        }

        return $out;
    }

    private function def(int $line): array
    {
        $this->p++;
        $name = $this->identifier();
        $this->want('op', '(');
        $params = [];
        while (! $this->take('op', ')')) {
            if ($this->is('op', '*') || $this->is('op', '**') || $this->is('op', '/')) {
                throw new Unsupported('parameter bintang');
            }
            $param = ['name' => $this->identifier(), 'default' => null];
            if (in_array($param['name'], array_column($params, 'name'), true)) {
                $this->fail("parameter {$param['name']} ditulis dua kali");
            }
            if ($this->take('op', ':')) {
                $this->expr();   // petunjuk tipe tidak berpengaruh
            }
            if ($this->take('op', '=')) {
                $param['default'] = $this->expr();
            } elseif ($params !== [] && end($params)['default'] !== null) {
                $this->fail('parameter tanpa nilai bawaan harus ditulis lebih dulu');
            }
            $params[] = $param;
            if (! $this->is('op', ')')) {
                $this->want('op', ',');
            }
        }
        if ($this->take('op', '->')) {
            $this->expr();
        }
        [$loops, $inDef] = [$this->loops, $this->inDef];
        [$this->loops, $this->inDef] = [0, true];
        $body = $this->block();
        [$this->loops, $this->inDef] = [$loops, $inDef];
        $locals = array_fill_keys(array_column($params, 'name'), true);
        $globals = [];
        $this->collect($body, $locals, $globals);

        return $this->node('def', $line, ['name' => $name, 'params' => $params, 'body' => $body,
            'locals' => array_diff_key($locals, $globals), 'globals' => $globals]);
    }

    /** Nama yang diisi di dalam fungsi menjadi variabel lokal fungsi itu. */
    private function collect(array $body, array &$locals, array &$globals): void
    {
        foreach ($body as $s) {
            $targets = match ($s['t']) {
                'assign' => $s['targets'],
                'aug', 'for' => [$s['target']],
                default => [],
            };
            foreach ($targets as $target) {
                foreach (self::walk($target) as $n) {
                    if ($n['t'] === 'name' && ! empty($n['store'])) {
                        $locals[$n['id']] = true;
                    }
                }
            }
            if ($s['t'] === 'def') {
                $locals[$s['name']] = true;

                continue;
            }
            if ($s['t'] === 'global') {
                $globals += array_fill_keys($s['names'], true);
            }
            foreach ($s['handlers'] ?? [] as $h) {
                if ($h['as'] !== null) {
                    $locals[$h['as']] = true;
                }
                $this->collect($h['body'], $locals, $globals);
            }
            foreach (['body', 'else', 'finally'] as $part) {
                $this->collect($s[$part] ?? [], $locals, $globals);
            }
        }
    }

    private function tryStatement(int $line): array
    {
        $this->p++;
        $body = $this->block();
        $handlers = [];
        while ($this->take('name', 'except')) {
            $h = ['kinds' => null, 'as' => null];
            if (! $this->is('op', ':')) {
                $type = $this->expr();
                $h['kinds'] = [];
                foreach ($type['t'] === 'tuple' ? $type['items'] : [$type] as $k) {
                    $h['kinds'][] = $k['t'] === 'name' ? $k['id'] : throw new Unsupported('jenis except ini');
                }
                if ($this->take('name', 'as')) {
                    $h['as'] = $this->identifier();
                }
            }
            $h['body'] = $this->block();
            $handlers[] = $h;
        }
        $else = $this->elseBlock();
        $finally = $this->take('name', 'finally') ? $this->block() : [];
        if ($handlers === [] && $finally === []) {
            $this->fail('try harus punya pasangan except');
        }

        return $this->node('try', $line, ['body' => $body, 'handlers' => $handlers, 'else' => $else, 'finally' => $finally]);
    }

    private function simple(): array
    {
        $line = $this->line();
        $word = $this->is('name') ? $this->toks[$this->p][1] : '';
        if (in_array($word, ['pass', 'break', 'continue'], true)) {
            if ($word !== 'pass' && $this->loops === 0) {
                $this->fail("{$word} hanya boleh ditulis di dalam perulangan");
            }
            $this->p++;

            return $this->node($word, $line);
        }
        if ($word === 'return') {
            if (! $this->inDef) {
                $this->fail('return hanya boleh ditulis di dalam fungsi');
            }
            $this->p++;

            return $this->node('return', $line, ['value' => $this->is('newline') ? null : $this->exprList()]);
        }
        if ($word === 'global') {
            $this->p++;
            $names = [$this->identifier()];
            while ($this->take('op', ',')) {
                $names[] = $this->identifier();
            }

            return $this->node('global', $line, ['names' => $names]);
        }

        $first = $this->exprList();
        if ($this->take('op', ':')) {
            $this->expr();   // x: int = 5
            if (! $this->take('op', '=')) {
                throw new Unsupported('variabel tanpa isi');
            }

            return $this->node('assign', $line, ['targets' => [$this->store($first)], 'value' => $this->exprList()]);
        }
        foreach (['+=', '-=', '*=', '/=', '//=', '%=', '**='] as $op) {
            if ($this->take('op', $op)) {
                $target = $this->store($first);
                if ($target['t'] === 'tuple') {
                    $this->fail();
                }

                return $this->node('aug', $line, ['target' => $target, 'op' => substr($op, 0, -1), 'value' => $this->exprList()]);
            }
        }
        if (! $this->is('op', '=')) {
            return $this->node('expr', $line, ['value' => $first]);
        }
        $targets = [];
        $value = $first;
        while ($this->take('op', '=')) {
            $targets[] = $this->store($value);
            $value = $this->exprList();
        }

        return $this->node('assign', $line, ['targets' => $targets, 'value' => $value]);
    }

    /** Menandai ekspresi di kiri tanda = sebagai tempat menyimpan. */
    private function store(array $n): array
    {
        if ($n['t'] === 'name') {
            return ['store' => true] + $n;
        }
        if ($n['t'] === 'index') {
            return $n;
        }
        if ($n['t'] === 'tuple' || $n['t'] === 'list') {
            return ['t' => 'tuple', 'items' => array_map($this->store(...), $n['items'])] + $n;
        }
        if (in_array($n['t'], ['slice', 'attr', 'star'], true)) {
            throw new Unsupported('mengisi bentuk ini');
        }
        throw new PyError('SyntaxError', 'yang di kiri tanda = harus nama variabel', $n['line']);
    }

    private function target(): array
    {
        $line = $this->line();
        $items = [$this->store($this->postfix())];
        $tuple = false;
        while ($this->take('op', ',')) {
            $tuple = true;
            if ($this->is('name', 'in')) {
                break;
            }
            $items[] = $this->store($this->postfix());
        }

        return $tuple ? $this->node('tuple', $line, ['items' => $items]) : $items[0];
    }

    // ------------------------------------------------------------ Ekspresi

    /** Satu ekspresi, atau tuple tanpa kurung: a, b */
    private function exprList(): array
    {
        $line = $this->line();
        $first = $this->expr();
        if (! $this->is('op', ',')) {
            return $first;
        }
        $items = [$first];
        while ($this->take('op', ',')) {
            if ($this->is('newline') || $this->is('op', '=') || $this->is('op', ')') || $this->is('op', ':') || $this->is('op', ']')) {
                break;
            }
            $items[] = $this->expr();
        }

        return $this->node('tuple', $line, ['items' => $items]);
    }

    private function expr(): array
    {
        $line = $this->line();
        $value = $this->orExpr();
        if ($this->take('name', 'if')) {
            $test = $this->orExpr();
            $this->want('name', 'else');

            return $this->node('ifexp', $line, ['test' => $test, 'yes' => $value, 'no' => $this->expr()]);
        }

        return $value;
    }

    private function orExpr(): array
    {
        return $this->boolean('or', fn () => $this->boolean('and', $this->notExpr(...)));
    }

    private function boolean(string $op, Closure $next): array
    {
        $line = $this->line();
        $items = [$next()];
        while ($this->take('name', $op)) {
            $items[] = $next();
        }

        return count($items) === 1 ? $items[0] : $this->node('bool', $line, ['op' => $op, 'items' => $items]);
    }

    private function notExpr(): array
    {
        $line = $this->line();

        return $this->take('name', 'not') ? $this->node('not', $line, ['value' => $this->notExpr()]) : $this->comparison();
    }

    private function comparison(): array
    {
        $line = $this->line();
        $items = [$this->sum()];
        $ops = [];
        while (true) {
            $op = null;
            foreach (['==', '!=', '<=', '>=', '<', '>'] as $o) {
                if ($this->take('op', $o)) {
                    $op = $o;
                    break;
                }
            }
            if ($op === null && $this->take('name', 'in')) {
                $op = 'in';
            } elseif ($op === null && $this->is('name', 'not') && $this->is('name', 'in', 1)) {
                $this->p += 2;
                $op = 'not in';
            } elseif ($op === null && $this->take('name', 'is')) {
                $op = $this->take('name', 'not') ? 'is not' : 'is';
            }
            if ($op === null) {
                break;
            }
            $ops[] = $op;
            $items[] = $this->sum();
        }

        return $ops === [] ? $items[0] : $this->node('compare', $line, ['ops' => $ops, 'items' => $items]);
    }

    private function sum(): array
    {
        return $this->binary(['+', '-'], fn () => $this->binary(['*', '/', '//', '%'], $this->unary(...)));
    }

    private function binary(array $ops, Closure $next): array
    {
        $left = $next();
        while ($this->is('op') && in_array($this->toks[$this->p][1], $ops, true)) {
            $line = $this->line();
            $op = $this->want('op');
            $left = $this->node('bin', $line, ['op' => $op, 'left' => $left, 'right' => $next()]);
        }

        return $left;
    }

    private function unary(): array
    {
        $line = $this->line();
        foreach (['-', '+'] as $op) {
            if ($this->take('op', $op)) {
                return $this->node('unary', $line, ['op' => $op, 'value' => $this->unary()]);
            }
        }
        $base = $this->postfix();

        return $this->take('op', '**') ? $this->node('bin', $line, ['op' => '**', 'left' => $base, 'right' => $this->unary()]) : $base;
    }

    private function postfix(): array
    {
        $node = $this->atom();
        while (true) {
            $line = $this->line();
            if ($this->take('op', '(')) {
                $node = $this->node('call', $line, ['func' => $node] + $this->arguments());
            } elseif ($this->take('op', '.')) {
                $node = $this->node('attr', $line, ['value' => $node, 'name' => $this->want('name')]);
            } elseif ($this->take('op', '[')) {
                $node = $this->subscript($node, $line);
            } else {
                return $node;
            }
        }
    }

    private function subscript(array $node, int $line): array
    {
        $parts = [null];
        while (! $this->is('op', ']')) {
            if ($this->take('op', ':')) {
                $parts[] = null;
            } elseif (end($parts) === null) {
                $parts[count($parts) - 1] = $this->exprList();
            } else {
                $this->fail();
            }
        }
        $this->p++;
        if (count($parts) > 3 || $parts === [null]) {
            $this->fail();
        }

        return count($parts) === 1
            ? $this->node('index', $line, ['value' => $node, 'index' => $parts[0]])
            : $this->node('slice', $line, ['value' => $node, 'from' => $parts[0], 'to' => $parts[1], 'step' => $parts[2] ?? null]);
    }

    private function arguments(): array
    {
        $args = [];
        $named = [];
        while (! $this->take('op', ')')) {
            $line = $this->line();
            if ($this->is('op', '**')) {
                throw new Unsupported('argumen **');
            }
            if ($this->take('op', '*')) {
                $args[] = $this->node('star', $line, ['value' => $this->expr()]);
            } elseif ($this->is('name') && $this->is('op', '=', 1)) {
                $name = $this->identifier();
                $this->p++;
                $named[$name] = $this->expr();
            } else {
                if ($named !== []) {
                    $this->fail('nilai tanpa nama harus ditulis sebelum nilai bernama seperti sep=');
                }
                $value = $this->expr();
                $args[] = $this->is('name', 'for') ? $this->comprehension($value, 'generator', $line) : $value;
            }
            if (! $this->is('op', ')')) {
                $this->want('op', ',');
            }
        }

        return ['args' => $args, 'named' => $named];
    }

    private function comprehension(array $value, string $kind, int $line): array
    {
        $loops = [];
        while ($this->take('name', 'for')) {
            $loop = ['target' => $this->target()];
            $this->want('name', 'in');
            $loop['iter'] = $this->orExpr();
            $loop['ifs'] = [];
            while ($this->take('name', 'if')) {
                $loop['ifs'][] = $this->orExpr();
            }
            $loops[] = $loop;
        }

        return $this->node('comp', $line, ['kind' => $kind, 'value' => $value, 'loops' => $loops]);
    }

    private function atom(): array
    {
        [$kind, $value, $line] = $this->toks[$this->p];
        if ($kind === 'num') {
            $this->p++;

            return $this->node('const', $line, ['value' => $value]);
        }
        if ($kind === 'str' || $kind === 'fstr') {
            $parts = [];
            while ($this->is('str') || $this->is('fstr')) {   // dua teks bersebelahan otomatis disambung
                $part = $this->toks[$this->p++][1];
                array_push($parts, ...(is_array($part) ? $part : [$part]));
            }
            if (array_filter($parts, 'is_array') === []) {
                return $this->node('const', $line, ['value' => implode('', $parts)]);
            }

            return $this->node('fstring', $line, ['parts' => $parts]);
        }
        if ($kind === 'name') {
            if (in_array($value, ['True', 'False', 'None'], true)) {
                $this->p++;

                return $this->node('const', $line, ['value' => ['True' => true, 'False' => false, 'None' => null][$value]]);
            }

            return $this->node('name', $line, ['id' => $this->identifier()]);
        }
        if ($this->take('op', '(')) {
            if ($this->take('op', ')')) {
                return $this->node('tuple', $line, ['items' => []]);
            }
            $inner = $this->exprList();
            if ($this->is('name', 'for')) {
                $inner = $this->comprehension($inner, 'generator', $line);
            }
            $this->want('op', ')');

            return $inner;
        }
        if ($this->take('op', '[')) {
            $items = [];
            while (! $this->take('op', ']')) {
                $items[] = $this->expr();
                if (count($items) === 1 && $this->is('name', 'for')) {
                    $comp = $this->comprehension($items[0], 'list', $line);
                    $this->want('op', ']');

                    return $comp;
                }
                if (! $this->is('op', ']')) {
                    $this->want('op', ',');
                }
            }

            return $this->node('list', $line, ['items' => $items]);
        }
        if ($this->take('op', '{')) {
            $pairs = [];
            while (! $this->take('op', '}')) {
                $key = $this->expr();
                if ($this->is('op', ',') || $this->is('op', '}') || $this->is('name', 'for')) {
                    throw new Unsupported('set');
                }
                $this->want('op', ':');
                $pairs[] = [$key, $this->expr()];
                if ($this->is('name', 'for')) {
                    throw new Unsupported('dict comprehension');
                }
                if (! $this->is('op', '}')) {
                    $this->want('op', ',');
                }
            }

            return $this->node('dict', $line, ['pairs' => $pairs]);
        }
        $this->fail();
    }
}
