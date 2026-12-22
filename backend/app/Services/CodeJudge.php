<?php

namespace App\Services;

use App\Models\Question;
use App\Services\MiniPython\Builtins;
use App\Services\MiniPython\Interpreter;
use App\Services\MiniPython\Parser;
use App\Services\MiniPython\PyCallable;
use App\Services\MiniPython\PyDict;
use App\Services\MiniPython\PyError;
use App\Services\MiniPython\PySeq;
use App\Services\MiniPython\StepLimit;
use App\Services\MiniPython\Unsupported;
use App\Services\MiniPython\Values;
use Closure;

/**
 * Menilai kode yang DITULIS BEDA dari kunci. Benar kalau dua syarat terpenuhi:
 * 1. hasilnya sama dengan target output, dan
 * 2. instruksi soal diikuti: variabel dan fungsi yang diminta ada dan memang dipakai (diuji dengan
 *    mengganti datanya, lalu dibandingkan dengan kunci), dan cara yang disebut soal (for, append, ...) dipakai.
 * Panjang kode dan caranya bebas. Aturannya diambil dari kunci dan teks soal, jadi soal baru dari admin ikut dinilai.
 */
class CodeJudge
{
    /** Cara yang diminta kalau katanya muncul di teks soal dan semua kunci memakainya. */
    private const FEATURES = ['for', 'while', 'if', 'and', 'break', 'continue', 'try', 'sep', 'f-string', 'slicing', '//'];

    /** Fungsi hanya diminta kalau ditulis "memakai sum" atau "dengan append", bukan saat soal menjelaskan rumusnya. */
    private const FUNCTIONS = ['append', 'sum', 'len', 'round', 'range', 'lower', 'upper'];

    private const MAX_PROBES = 80;

    /** Uji dengan data lain lebih banyak jumlahnya, jadi jatah langkahnya lebih kecil. */
    private const PROBE_STEPS = 10000;

    private string $note = '';

    private int $probes = 0;

    private array $keyTree;

    /** @var list<array> pohon semua kunci; sebuah aturan hanya berlaku kalau SEMUA kunci memenuhinya */
    private array $keyTrees = [];

    private array $tree;

    private Interpreter $key;

    private string $prompt;

    private string $starter;

    /** @return array{ok: bool, note: string}|null null kalau kodenya memakai hal yang belum dikenal */
    public static function judge(string $code, Question $q): ?array
    {
        $answer = $q->accepted_answers[0] ?? null;
        if (! is_string($answer) || trim($code) === '') {
            return null;
        }
        $judge = new self;
        try {
            return ['ok' => $judge->check($code, $answer, $q), 'note' => $judge->note];
        } catch (Unsupported) {
            return null;
        }
    }

    private function check(string $code, string $answer, Question $q): bool
    {
        $this->prompt = (string) $q->prompt;
        $this->starter = (string) $q->starter_code;
        try {
            $this->keyTree = Parser::program($answer);
            $this->key = new Interpreter;
            $this->key->run($this->keyTree);
            foreach ($q->accepted_answers as $other) {
                $this->keyTrees[] = Parser::program((string) $other);
            }
        } catch (PyError|StepLimit) {
            throw new Unsupported('kunci soal ini');   // kunci bermasalah: jangan menyalahkan pemain
        }
        $target = self::tidy($this->key->output);
        if ($q->target_output !== null && self::tidy((string) $q->target_output) !== $target) {
            throw new Unsupported('kunci soal ini');
        }

        $py = new Interpreter;
        try {
            $this->tree = Parser::program($code);
            $py->run($this->tree);
        } catch (StepLimit) {
            return $this->reject('Kodemu tidak selesai-selesai. Periksa perulangannya: harus ada saat syaratnya menjadi salah atau berhenti dengan break.');
        } catch (PyError $e) {
            return $this->reject("Baris {$e->pyLine}: {$e->getMessage()}. ({$e->kind})");
        }

        $output = self::tidy($py->output);
        if ($output !== $target) {
            return $this->reject($output === ''
                ? 'Kodemu tidak mencetak apa pun. Pakai print() untuk menampilkan hasilnya.'
                : 'Hasil kodemu: ' . self::show($output) . '. Seharusnya: ' . self::show($target) . '.');
        }

        return $this->knowsEveryCall() && $this->usesWhatIsAsked() && $this->notHardCoded($target) && $this->sameWithOtherData($py) && $this->sameFunctions($py);
    }

    private function reject(string $note): bool
    {
        $this->note = $note;

        return false;
    }

    // ------------------------------------------------------------ Syarat 2: instruksi diikuti

    /** Panggilan yang salah eja di baris yang kebetulan tidak dijalankan, contoh Print() setelah baris yang error di try. */
    private function knowsEveryCall(): bool
    {
        $known = [];
        $calls = [];
        foreach (Parser::walk($this->tree) as $n) {
            if ($n['t'] === 'name' && ! empty($n['store'])) {
                $known[$n['id']] = true;
            } elseif ($n['t'] === 'def') {
                $known += array_fill_keys([$n['name'], ...array_keys($n['locals'])], true);
            } elseif ($n['t'] === 'call' && $n['func']['t'] === 'name') {
                $calls[$n['func']['id']] ??= $n['line'];
            }
        }
        foreach (array_diff_key($calls, $known) as $name => $line) {
            if (! Builtins::has($name) && ! Builtins::isReal($name)) {
                return $this->reject("Baris {$line}: {$name} belum dibuat. Periksa ejaannya, termasuk huruf besar dan kecil.");
            }
        }

        return true;
    }

    private function usesWhatIsAsked(): bool
    {
        foreach ([...self::FEATURES, ...self::FUNCTIONS] as $word) {
            $before = in_array($word, self::FUNCTIONS, true) ? '(?:pakai|(?<!sama )dengan)\b[^.]*?' : '';
            if (preg_match('~' . $before . '(?<![\w/])' . preg_quote($word, '~') . '(?![\w/])~', $this->prompt)
                && $this->everyKey(fn ($tree) => self::uses($word, $tree)) && ! self::uses($word, $this->tree)) {
                return $this->reject("Hasilnya sudah benar, tapi soal ini melatih {$word}. Coba tulis lagi memakai {$word}.");
            }
        }

        return true;
    }

    private function everyKey(Closure $test): bool
    {
        foreach ($this->keyTrees as $tree) {
            if (! $test($tree)) {
                return false;
            }
        }

        return true;
    }

    private static function uses(string $word, array $tree): bool
    {
        foreach (Parser::walk($tree) as $n) {
            $found = match ($word) {
                'for' => $n['t'] === 'for' || $n['t'] === 'comp',
                'if' => $n['t'] === 'if' || $n['t'] === 'ifexp',
                'and' => $n['t'] === 'bool' && $n['op'] === 'and',
                'sep' => $n['t'] === 'call' && isset($n['named']['sep']),
                'f-string' => $n['t'] === 'fstring',
                'slicing' => $n['t'] === 'slice',
                '//' => ($n['t'] === 'bin' || $n['t'] === 'aug') && $n['op'] === '//',
                'while', 'break', 'continue', 'try' => $n['t'] === $word,
                default => $n['t'] === 'call' && $word === ($n['func']['id'] ?? $n['func']['name'] ?? null),
            };
            if ($found) {
                return true;
            }
        }

        return false;
    }

    /** Hasil akhir ditulis langsung di print(), padahal kuncinya menghitung atau mengambil dari variabel. */
    private function notHardCoded(string $target): bool
    {
        $lines = explode("\n", $target);
        $allowed = array_merge(...array_map(self::literalPrints(...), $this->keyTrees));
        foreach (self::literalPrints($this->tree) as $text) {
            if (trim($text) !== '' && ! in_array($text, $allowed, true) && ($text === $target || in_array($text, $lines, true))) {
                return $this->reject('Hasilnya sudah sama dengan target, tapi caranya belum sesuai yang diminta soal. Jangan langsung mencetak hasilnya, biarkan Python yang menghitung atau mengambilnya dari variabel.');
            }
        }

        return true;
    }

    /** Teks dari print() di luar blok apa pun yang isinya hanya nilai langsung. @return list<string> */
    private static function literalPrints(array $tree): array
    {
        $out = [];
        foreach ($tree as $s) {
            $call = $s['t'] === 'expr' && $s['value']['t'] === 'call' ? $s['value'] : null;
            if ($call === null || ($call['func']['id'] ?? '') !== 'print') {
                continue;
            }
            foreach (Parser::walk([$call['args'], $call['named']]) as $n) {
                if (! in_array($n['t'], ['const', 'fstring'], true)) {
                    continue 2;
                }
            }
            $py = new Interpreter;
            $py->run([$s]);
            $out[] = self::tidy($py->output);
        }

        return $out;
    }

    /** Ganti isi setiap variabel yang diminta soal, lalu pastikan hasilnya ikut berubah seperti kunci. */
    private function sameWithOtherData(Interpreter $player): bool
    {
        $globals = $player->globals->vars;
        if (preg_match_all('/variabel bantu (\w+)/', $this->prompt, $m)) {
            foreach ($m[1] as $name) {
                if ($this->everyKey(fn ($tree) => $this->fills($tree, $name)) && ! array_key_exists($name, $globals)) {
                    return $this->reject("Hasilnya sudah benar, tapi soal meminta memakai variabel bantu {$name}.");
                }
            }
        }

        $strictText = self::uses('if', $this->keyTree);
        foreach ($this->inputs() as $name => $value) {
            if (! array_key_exists($name, $globals)) {
                return $this->reject("Hasilnya sudah benar, tapi soal meminta variabel bernama {$name}. Buat variabel itu, lalu pakai.");
            }
            if (! $this->fills($this->tree, $name, $value)) {
                if (is_object($value) && Values::equal($value, $globals[$name], $player)) {
                    continue;   // list atau dictionary diisi sedikit demi sedikit, akhirnya sama
                }

                return $this->reject("Hasilnya sudah benar, tapi variabel {$name} harus diisi " . self::show(Values::repr($value, $player)) . ' seperti di soal.');
            }

            $changed = false;
            foreach ($this->variants($value) as [$other, $extra]) {
                if ($extra && $changed) {
                    break;   // variasi tambahan hanya perlu kalau yang biasa tidak mengubah hasil
                }
                $want = $this->outputWith($this->keyTree, $name, $value, $other);
                if ($want === null || $want instanceof PyError) {
                    continue;
                }
                $moved = $want !== self::tidy($this->key->output);
                $changed = $changed || $moved;
                $got = $this->outputWith($this->tree, $name, $value, $other);
                if ($got === null) {
                    continue;
                }
                $same = is_string($got) && self::alike($got, $want);
                $reacts = ! is_string($got) || $got !== self::tidy($this->key->output);
                // Kunci yang tidak mencetak apa pun berarti soal tidak menyebut kasus itu, jadi cukup hasilnya berubah.
                $lenient = $want === '' || (! $strictText && ! self::isNumeric($value));
                if ($same || ($lenient && ($reacts || ! $moved))) {
                    continue;
                }
                $data = $name . ' = ' . Values::repr($other, $this->key);

                return $this->reject($reacts
                    ? "Hasilnya sama dengan target, tapi kodemu belum benar untuk data lain. Kalau {$data}, hasilnya seharusnya " . self::show($want) . ', sedangkan kodemu ' . (is_string($got) ? 'menghasilkan ' . self::show($got) : "error ({$got->kind})") . '.'
                    : "Hasilnya sudah sama dengan target, tapi variabel {$name} belum dipakai. Kalau isinya diganti ({$data}), hasil kodemu tetap sama.");
            }
        }

        return true;
    }

    /** Apakah kode membuat variabel ini, dan kalau $value diberikan, sempat mengisinya dengan nilai itu. */
    private function fills(array $tree, string $name, mixed $value = null): bool
    {
        $py = new Interpreter($value === null ? [] : [$name => [$value, $value]]);
        $py->run($tree);

        return $value === null ? array_key_exists($name, $py->globals->vars) : isset($py->seen[$name]);
    }

    /** Fungsi yang diminta soal harus ada, dipanggil, dan memberi hasil yang sama dengan kunci untuk nilai lain. */
    private function sameFunctions(Interpreter $player): bool
    {
        foreach ($this->key->globals->vars as $name => $f) {
            if (! $f instanceof PyCallable || $f->kind !== 'def' || ! preg_match('/\b' . $name . '\s*\(/', $this->prompt . ' ' . $this->starter)) {
                continue;
            }
            $mine = $player->globals->vars[$name] ?? null;
            if (! $mine instanceof PyCallable || $mine->kind !== 'def') {
                return $this->reject("Hasilnya sudah benar, tapi soal meminta fungsi bernama {$name}.");
            }
            if ($mine->calls === 0) {
                return $this->reject("Hasilnya sudah benar, tapi fungsi {$name} belum dipanggil.");
            }
            foreach ($f->firstArgs ?? [] as $i => $arg) {
                foreach ($this->variants($arg) as [$other]) {
                    $args = [$i => $other] + $f->firstArgs;
                    ksort($args);
                    $want = $this->callWith($this->keyTree, $name, $args);
                    if ($want === null || $want instanceof PyError) {
                        continue;
                    }
                    $got = $this->callWith($this->tree, $name, $args);
                    if ($got === null || (is_string($got) && self::alike($got, $want))) {
                        continue;
                    }
                    $call = $name . '(' . implode(', ', array_map(fn ($a) => Values::repr($a, $this->key), $args)) . ')';

                    return $this->reject("Hasilnya sama dengan target, tapi fungsimu belum benar untuk nilai lain. {$call} seharusnya memberi " . self::show($want) . ', sedangkan fungsimu ' . (is_string($got) ? 'memberi ' . self::show($got) : "error ({$got->kind})") . '.');
                }
            }
        }

        return true;
    }

    // ------------------------------------------------------------ Data uji

    /** Variabel berisi nilai langsung di kunci yang memang disebut soal atau kode awal. @return array<string, mixed> */
    private function inputs(): array
    {
        $stores = array_count_values(array_column(array_filter(iterator_to_array(Parser::walk($this->keyTree), false),
            fn ($n) => $n['t'] === 'name' && ! empty($n['store'])), 'id'));
        $out = [];
        foreach ($this->keyTree as $s) {
            if ($s['t'] !== 'assign' || $s['targets'][0]['t'] !== 'name' || isset($out[$s['targets'][0]['id']])) {
                continue;
            }
            foreach (Parser::walk($s['value']) as $n) {
                if (! in_array($n['t'], ['const', 'list', 'tuple', 'dict', 'unary'], true)) {
                    continue 2;
                }
            }
            $name = $s['targets'][0]['id'];
            $py = new Interpreter;
            $py->run([$s]);
            $value = $py->globals->vars[$name];

            $word = preg_quote($name, '/');
            $explicit = preg_match("/\\b{$word}\\s*=(?!=)|\\b(?:variabel|list|dictionary|tuple|[Bb]uat|[Aa]da|[Ss]impan)\\s+{$word}\\b/", $this->prompt);
            // Nilai seperti 0, 1, atau "" biasanya penampung hitungan, bukan data soal.
            $data = Values::truthy($value) && $value !== 1 && $value !== true;
            $mentioned = preg_match("/\\b{$word}\\b/", $this->prompt) && $data;
            $given = preg_match("/^{$word}\\s*=(?!=)/m", $this->starter) && ($data || ($stores[$name] === 1 && ! $value instanceof PySeq && ! $value instanceof PyDict));
            if (($explicit || $mentioned || $given) && $this->everyKey(fn ($tree) => $this->fills($tree, $name, $value))) {
                $out[$name] = $value;
            }
        }

        return $out;
    }

    /** Nilai pengganti untuk menguji kode. @return list<array{mixed, bool}> [nilai, hanya kalau variasi lain tidak berpengaruh] */
    private function variants(mixed $v): array
    {
        if (is_bool($v)) {
            return [[! $v, false]];
        }
        if (is_int($v)) {
            $edges = array_filter($this->edges(), fn ($x) => $x >= 0 || $v < 0);
            $list = $v < 0 ? [$v + 1, $v - 10, 0, -$v] : [$v + 1, $v + 10, max(0, $v - 10), 0, $v * 2, intdiv($v, 2)];
            array_push($list, ...$edges);

            return array_map(fn ($x) => [$x, false], array_values(array_diff(array_unique($list), [$v])));
        }
        if (is_float($v)) {
            return [[$v + 1, false], [$v * 2, false]];
        }
        if (is_string($v)) {
            $extra = array_diff(array_unique([strtolower($v), strtoupper($v), preg_replace('/[^\w\s]/', '', $v)]), [$v]);

            return [[self::rotate($v), false], ...array_map(fn ($x) => [$x, true], array_values($extra))];
        }
        if ($v instanceof PySeq) {
            $out = [[new PySeq(array_reverse($v->items), $v->kind), false], [new PySeq([...array_slice($v->items, 1), ...array_slice($v->items, 0, 1)], $v->kind), false]];
            foreach ([fn ($x) => self::shift($x), fn ($x) => is_int($x) ? $x * 2 : $x, fn ($x) => is_int($x) ? intdiv($x, 2) : $x] as $change) {
                $out[] = [new PySeq(array_map($change, $v->items), $v->kind), false];
            }
            foreach (is_int($v->items[0] ?? null) ? $this->edges() : [] as $edge) {
                $out[] = [new PySeq([$edge, ...array_slice($v->items, 1)], $v->kind), false];
            }

            return $out;
        }
        if ($v instanceof PyDict) {
            $out = [];
            foreach ([fn ($x) => self::shift($x), fn ($x) => is_int($x) ? $x * 2 : $x] as $change) {
                $d = new PyDict;
                $d->items = array_map(fn ($e) => [$e[0], $change($e[1])], $v->items);
                $out[] = [$d, false];
            }

            return $out;
        }

        return [];
    }

    /** Angka di sekitar batas perbandingan kunci (>= 60 menjadi 59, 60, 61), tempat > dan >= sering tertukar. @return list<int> */
    private function edges(): array
    {
        $out = [];
        foreach (Parser::walk($this->keyTree) as $n) {
            foreach ($n['t'] === 'compare' ? $n['items'] : [] as $item) {
                if ($item['t'] === 'const' && is_int($item['value'])) {
                    array_push($out, $item['value'] - 1, $item['value'], $item['value'] + 1);
                }
            }
        }

        return array_values(array_unique($out));
    }

    private static function shift(mixed $v): mixed
    {
        return match (true) {
            is_bool($v) => ! $v,
            is_int($v), is_float($v) => $v + 1,
            is_string($v) => self::rotate($v),
            $v instanceof PySeq => new PySeq(array_map(self::shift(...), $v->items), $v->kind),
            default => $v,
        };
    }

    /** Setiap huruf dan angka digeser satu, panjang dan tanda bacanya tetap: "Sari 9" menjadi "Tbsj 0". */
    private static function rotate(string $v): string
    {
        return strtr($v, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789', 'bcdefghijklmnopqrstuvwxyzaBCDEFGHIJKLMNOPQRSTUVWXYZA1234567890');
    }

    private static function isNumeric(mixed $v): bool
    {
        if ($v instanceof PySeq) {
            return array_filter($v->items, fn ($x) => ! Values::isNumber($x)) === [];
        }
        if ($v instanceof PyDict) {
            return array_filter($v->items, fn ($e) => ! Values::isNumber($e[1])) === [];
        }

        return Values::isNumber($v);
    }

    /** Output kalau isi variabel diganti. Null kalau tidak bisa ditentukan. */
    private function outputWith(array $tree, string $name, mixed $from, mixed $to): string|PyError|null
    {
        return $this->attempt(function () use ($tree, $name, $from, $to) {
            $py = new Interpreter([$name => [$from, $to]], self::PROBE_STEPS);
            $py->run($tree);

            return self::tidy($py->output);
        });
    }

    /** Yang dicetak dan dikembalikan fungsi untuk nilai tertentu. */
    private function callWith(array $tree, string $name, array $args): string|PyError|null
    {
        return $this->attempt(function () use ($tree, $name, $args) {
            $py = new Interpreter([], self::PROBE_STEPS);
            $py->run($tree);
            $py->output = '';
            $result = $py->call($py->globals->vars[$name], unserialize(serialize($args)), [], 0);

            return self::tidy($py->output . ($result === null ? '' : Values::repr($result, $py)));
        });
    }

    private function attempt(Closure $run): string|PyError|null
    {
        if (++$this->probes > self::MAX_PROBES) {
            return null;
        }
        try {
            return $run();
        } catch (PyError $e) {
            return $e;
        } catch (Unsupported|StepLimit) {
            return null;
        }
    }

    // ------------------------------------------------------------ Teks

    /** Spasi dan baris kosong di ujung tidak terlihat di layar, jadi tidak dibandingkan. */
    private static function tidy(string $s): string
    {
        return rtrim(preg_replace('/[ \t]+$/m', '', str_replace("\r\n", "\n", $s)));
    }

    /** Sama, dengan toleransi pembulatan float (harga * 0.9 dan harga - harga * 0.1 bisa beda di angka ke-16). */
    private static function alike(string $a, string $b): bool
    {
        $round = fn ($s) => preg_replace_callback('/\d+\.\d+(?:e[+-]\d+)?/', fn ($m) => sprintf('%.9g', (float) $m[0]), $s);

        return $a === $b || $round($a) === $round($b);
    }

    private static function show(string $s): string
    {
        if ($s === '') {
            return '(tidak ada)';
        }
        $s = str_replace("\n", ' ⏎ ', $s);

        return mb_strlen($s) > 80 ? mb_substr($s, 0, 80) . '…' : $s;
    }
}
