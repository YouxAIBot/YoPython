<?php

// Penilaian kode yang ditulis beda dari kunci: hasilnya dihitung oleh penerjemah mini, kode pemain tidak pernah dijalankan.

use App\Models\Question;
use App\Services\CodeHints;
use App\Services\CodeJudge;
use App\Services\GameService;
use App\Services\MiniPython\Interpreter;
use App\Services\MiniPython\Parser;
use App\Services\MiniPython\PyError;
use App\Services\MiniPython\StepLimit;
use App\Services\MiniPython\Unsupported;

/** Semua soal ketik di materi asli, tanpa database. @return array<string, Question> */
function soalKetik(): array
{
    static $out = null;
    if ($out === null) {
        $out = [];
        $data = json_decode(file_get_contents(database_path('data/curriculum.json')), true);
        foreach (collect($data['tracks'])->pluck('units.*.lessons.*.questions.*')->flatten(1) as $q) {
            if (in_array($q['type'], Question::TYPED_TYPES, true)) {
                $out[$q['slug']] = (new Question)->forceFill(array_intersect_key($q, array_flip(
                    ['slug', 'type', 'prompt', 'target_output', 'starter_code', 'accepted_answers', 'wrong_note'])));
            }
        }
    }

    return $out;
}

/** @return array{string, string} [ok atau nama error, output] */
function jalankan(string $code): array
{
    $py = new Interpreter;
    try {
        $py->run(Parser::program($code));

        return ['ok', $py->output];
    } catch (PyError $e) {
        return [$e->kind, $py->output];
    }
}

function contohKode(string $nama): array
{
    return json_decode(file_get_contents(base_path("tests/fixtures/{$nama}.json")), true);
}

it('hasil penerjemah mini sama dengan Python 3.13 asli', function () {
    $contoh = contohKode('mini_python');
    expect(count($contoh))->toBeGreaterThan(250);
    foreach ($contoh as $c) {
        expect(jalankan($c['code']))->toBe([$c['result'], $c['output']], $c['code']);
    }
});

it('semua kunci di materi asli dinilai benar oleh CodeJudge sendiri', function () {
    expect(count(soalKetik()))->toBeGreaterThan(150);
    foreach (soalKetik() as $slug => $q) {
        foreach ($q->accepted_answers as $a) {
            expect(CodeJudge::judge($a, $q))->toMatchArray(['ok' => true], "{$slug}: {$a}");
        }
    }
});

it('kode awal soal Perbaiki kode tidak pernah dinilai benar', function () {
    foreach (soalKetik() as $slug => $q) {
        if (filled($q->starter_code)) {
            expect(CodeJudge::judge($q->starter_code, $q)['ok'] ?? false)->toBeFalse("{$slug}: {$q->starter_code}");
        }
    }
});

it('cara lain yang hasil dan instruksinya benar diterima', function () {
    foreach (contohKode('code_judge')['benar'] as $c) {
        expect(app(GameService::class)->isCorrect(soalKetik()[$c['slug']], ['code' => $c['code']]))->toBeTrue("{$c['slug']}: {$c['code']}");
    }
});

it('hasil sama tapi curang, instruksi dilewati, atau salah untuk data lain ditolak dengan alasan', function () {
    foreach (contohKode('code_judge')['salah'] as $c) {
        $q = soalKetik()[$c['slug']];
        expect(app(GameService::class)->isCorrect($q, ['code' => $c['code']]))->toBeFalse("{$c['slug']}: {$c['code']}")
            ->and(strlen(CodeHints::for($c['code'], $q)))->toBeGreaterThan(strlen($q->wrong_note), $c['code']);
    }
});

it('kode yang membebani server dihentikan dengan cepat', function (string $code) {
    $mulai = microtime(true);
    $memori = memory_get_usage();
    try {
        jalankan($code);
    } catch (StepLimit|Unsupported) {
    }
    expect(microtime(true) - $mulai)->toBeLessThan(1.0)
        ->and(memory_get_usage() - $memori)->toBeLessThan(20 * 1024 * 1024);
})->with([
    'tanpa akhir' => "while True:\n    pass",
    'range raksasa' => "for i in range(10**17):\n    pass",
    'list raksasa' => 'print(list(range(10**9)))',
    'teks berlipat' => "s = 'a'\nwhile True:\n    s = s + s",
    'kali raksasa' => "print('a' * 10**12)",
    'list kali raksasa' => 'x = [0] * 10**9',
    'list bersarang' => "a = [1]\nfor i in range(60):\n    a = [a, a]\nprint(a)",
    'list berisi dirinya' => "a = []\na.append(a)\nprint(a)",
    'banding list berisi dirinya' => "a = [1]\nfor i in range(60):\n    a = [a, a]\nb = [1]\nfor i in range(60):\n    b = [b, b]\nprint(a == b)",
    'rekursi' => "def f(n):\n    return f(n + 1)\nprint(f(0))",
    'kurung bersarang' => str_repeat('(', 990) . '1' . str_repeat(')', 990),
    'minus bersarang' => 'print(' . str_repeat('-', 1980) . '1)',
    'pangkat raksasa' => 'print(9**9**9)',
    'list bertambah saat diulang' => "a = [1]\nfor x in a:\n    a.append(x)",
    'cetak terus' => "while True:\n    print('halo')",
    'format lebar' => "print(f'{1:>999}' * 100)",
    'gabung' => "a = ['x' * 9999] * 9999\nprint(''.join(a))",
]);

it('satu jawaban paling berat pun dinilai kurang dari satu detik', function () {
    $lambat = "total = 0\nfor i in range(9000):\n    total = i\nprint('Hangat')\nsuhu = 25\nfor i in range(3000):\n    total = suhu\n";
    $mulai = microtime(true);
    CodeJudge::judge($lambat, soalKetik()['u7l3q6']);
    CodeJudge::judge("suhu = 25\n" . $lambat . "if suhu < 20:\n    pass\n", soalKetik()['u7l3q6']);
    expect(microtime(true) - $mulai)->toBeLessThan(1.0);
});

it('kode pemain tidak bisa menyentuh server', function (string $code) {
    expect(fn () => jalankan($code))->toThrow(Unsupported::class);
})->with([
    'import' => 'import os', '__import__' => "__import__('os').system('id')", 'open' => "open('/etc/passwd').read()",
    'eval' => "eval('1')", 'exec' => "exec('x = 1')", 'dunder' => 'print(().__class__)', 'input' => 'x = input()',
    'from' => 'from os import environ', 'getattr' => "getattr('a', 'upper')",
]);

it('penerjemah mini tidak memakai perintah PHP yang menjalankan kode', function () {
    foreach (glob(app_path('Services/MiniPython/*.php')) as $file) {
        // Pemanggilan fungsi PHP atau kata kunci berbahaya, bukan nama method (->) atau teks.
        $kode = implode('', array_map(fn ($t) => is_array($t) ? (in_array($t[0], [T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING], true) ? '' : $t[1]) : $t,
            token_get_all(file_get_contents($file))));
        expect(preg_match('/(?<![>\w:])(eval|exec|shell_exec|system|passthru|proc_open|popen|file_\w+|fopen|unlink|include|require|call_user_func\w*|env|config)\s*\(|`/', $kode))
            ->toBe(0, basename($file));
    }
});

it('fitur yang belum dikenal kembali ke pencocokan jawaban', function () {
    $q = (new Question)->forceFill(['type' => 'write_code', 'prompt' => 'Cetak 3.0', 'target_output' => '3.0', 'wrong_note' => 'CATATAN',
        'accepted_answers' => ["import math\nprint(math.sqrt(9))"]]);
    $game = app(GameService::class);
    expect($game->isCorrect($q, ['code' => "import math\nprint( math.sqrt(9) )"]))->toBeTrue()
        ->and($game->isCorrect($q, ['code' => 'print(9 ** 0.5)']))->toBeFalse()
        ->and(CodeHints::for('print(9 ** 0.5)', $q))->toBe('CATATAN');
});
