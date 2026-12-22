<?php

// Tes lompat ke unit yang masih terkunci (Services/SkipTest), dengan materi asli 12 unit.

use App\Models\DailyActivity;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\Unit;
use App\Models\User;
use App\Services\GameService;
use Database\Seeders\CurriculumSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    CurriculumSeeder::$path = null;
    $this->seed([RoleSeeder::class, CurriculumSeeder::class]);
    $this->game = app(GameService::class);
    $this->user = User::factory()->create()->fresh();   // fresh: nyawa diisi nilai bawaan database
    $this->h = ['Authorization' => 'Bearer '.$this->user->createToken('t')->plainTextToken];
});

function unitKe(int $number): Unit
{
    return Unit::where('number', $number)->firstOrFail();
}

/** Jawaban benar atau pasti salah untuk jenis soal apa pun. */
function jawab(Question $q, bool $benar = true): array
{
    return match (true) {
        $q->isTyped() => ['code' => $benar ? $q->accepted_answers[0] : 'salah'],
        $q->type === 'parsons' => ['order' => $benar ? $q->answer : []],
        default => array_filter(['choice' => $benar ? $q->correct_index : ($q->correct_index + 1) % count($q->choices), 'line' => $q->bug_line], fn ($v) => $v !== null),
    };
}

/** Kerjakan satu sesi, $salah soal pertama dijawab salah. */
function kerjakan(User $user, QuizAttempt $attempt, int $salah = 0): array
{
    foreach ($attempt->question_ids as $i => $id) {
        $q = Question::find($id);
        test()->game->answer($user, $attempt, $q, jawab($q, $i >= $salah));
    }

    return test()->game->finish($user, $attempt);
}

/** @return array<int, list<string>> nomor unit => status lesson-nya */
function statusUnit(User $user): array
{
    $statuses = test()->game->lessonStatuses($user->fresh());

    return Unit::with('lessons')->orderBy('number')->get()
        ->mapWithKeys(fn ($u) => [$u->number => $u->lessons->map(fn ($l) => $statuses[$l->id])->all()])->all();
}

it('tes ke unit 11 berisi 5 soal acak dari setiap unit 1 sampai 10, berurutan, tanpa kunci', function () {
    $start = $this->postJson('/api/units/'.unitKe(11)->id.'/skip/start', [], $this->h)->assertCreated()
        ->assertJsonPath('mode', 'skip')->assertJsonPath('pass_percent', 80)->assertJsonPath('uses_hearts', false)
        ->assertJsonCount(50, 'questions')->json();
    expect($start['seconds_left'])->toBeGreaterThan(50 * 45 - 10);

    $ids = QuizAttempt::find($start['attempt_id'])->question_ids;
    $units = collect($ids)->map(fn ($id) => Question::find($id)->lesson->unit->number);
    expect($ids)->toHaveCount(count(array_unique($ids)))
        ->and($units->all())->toBe($units->sort()->values()->all())
        ->and($units->countBy()->all())->toBe(array_fill_keys(range(1, 10), 5));
    foreach ($start['questions'] as $q) {
        expect(array_intersect(array_keys($q), ['correct_index', 'accepted_answers', 'answer', 'bug_line', 'solution']))->toBe([]);
    }
    $lagi = $this->game->startSkip($this->user, unitKe(11));
    expect($lagi->question_ids)->not->toBe($ids);
});

it('lulus: unit 1-10 terbuka semua, unit 11 mulai dari lesson 1, unit 12 tetap terkunci, tanpa XP', function () {
    $this->user->forceFill(['hearts' => 0, 'hearts_updated_at' => now()])->save();   // tes tidak memakai nyawa
    $hasil = kerjakan($this->user, $this->game->startSkip($this->user, unitKe(11)), salah: 10);   // 40 dari 50 = 80%
    expect($hasil)->toMatchArray(['mode' => 'skip', 'passed' => true, 'xp_earned' => 0, 'correct' => 40, 'unit' => ['number' => 11, 'title' => unitKe(11)->title]]);

    $status = statusUnit($this->user);
    foreach (range(1, 10) as $n) {
        expect(array_unique($status[$n]))->toBe(['open'], "unit $n");
    }
    expect($status[11][0])->toBe('current')
        ->and(array_unique(array_slice($status[11], 1)))->toBe(['locked'])
        ->and(array_unique($status[12]))->toBe(['locked']);

    $user = $this->user->fresh();
    expect([$user->xp, $user->streak, $user->answers_total, $user->hearts])->toBe([0, 0, 0, 0])
        ->and($user->wrongAnswers()->count())->toBe(0)
        ->and($user->lessonProgress()->count())->toBe(0)
        ->and(DailyActivity::count())->toBe(0);
});

it('di bawah 80%: tidak ada yang terbuka dan pembahasan dikirim', function () {
    $sebelum = statusUnit($this->user);
    $hasil = kerjakan($this->user, $this->game->startSkip($this->user, unitKe(11)), salah: 11);
    expect($hasil['passed'])->toBeFalse()->and($hasil['xp_earned'])->toBe(0)->and($hasil['review'])->toHaveCount(50)
        ->and(statusUnit($this->user))->toBe($sebelum)
        ->and($this->user->wrongAnswers()->count())->toBe(0);
});

it('setelah lompat, mengerjakan lesson yang dilewati memberi XP penuh', function () {
    kerjakan($this->user, $this->game->startSkip($this->user, unitKe(3)));
    foreach ([unitKe(1)->lessons[2], unitKe(2)->lessons[0]] as $lesson) {   // urutan bebas
        $hasil = kerjakan($this->user, $this->game->startLesson($this->user, $lesson));
        expect($hasil['xp_earned'])->toBe($hasil['total'] * 10 + 5);
    }
    $final = unitKe(1)->lessons->firstWhere('kind', 'final');
    expect(kerjakan($this->user, $this->game->startLesson($this->user, $final))['xp_earned'])->toBe(40)
        ->and(statusUnit($this->user)[1])->toBe(['open', 'open', 'done', 'open', 'open', 'done'])
        ->and(statusUnit($this->user)[3][0])->toBe('current');
});

it('lesson yang terbuka lewat lompat tetap memakai nyawa', function () {
    kerjakan($this->user, $this->game->startSkip($this->user, unitKe(3)));
    expect($this->game->startLesson($this->user, unitKe(1)->lessons[0])->usesHearts())->toBeTrue();
});

it('bisa lompat lagi lebih jauh, dan lompat dekat tetap minimal 10 soal', function () {
    $dekat = $this->game->startSkip($this->user, unitKe(2));
    expect($dekat->question_ids)->toHaveCount(10);
    kerjakan($this->user, $dekat);
    expect(statusUnit($this->user)[2][0])->toBe('current');

    kerjakan($this->user, $this->game->startSkip($this->user, unitKe(8)));
    $status = statusUnit($this->user);
    expect(array_unique($status[7]))->toBe(['open'])->and($status[8][0])->toBe('current')->and(array_unique($status[9]))->toBe(['locked']);
});

it('kurikulum memberi keterangan tes hanya untuk unit yang terkunci, sama dengan tes yang dibuat', function () {
    $units = collect($this->getJson('/api/curriculum', $this->h)->assertOk()->json('tracks'))->flatMap(fn ($t) => $t['units'])->keyBy('number');
    expect($units[1]['skip_test'])->toBeNull()
        ->and($units[11]['skip_test'])->toBe(['questions' => 50, 'time_limit_seconds' => 2250, 'pass_percent' => 80, 'unit_count' => 10]);
    foreach ($units->skip(1) as $u) {
        expect($this->game->startSkip($this->user, Unit::find($u['id']))->question_ids)->toHaveCount($u['skip_test']['questions']);
    }
});

it('unit yang sudah terbuka, draft, atau tidak ada ditolak', function () {
    $this->postJson('/api/units/'.unitKe(1)->id.'/skip/start', [], $this->h)->assertStatus(409)->assertJsonPath('code', 'unit_open');
    unitKe(5)->update(['status' => 'draft']);
    $this->postJson('/api/units/'.Unit::where('number', 5)->value('id').'/skip/start', [], $this->h)->assertNotFound();
    $this->postJson('/api/units/99999/skip/start', [], $this->h)->assertNotFound();
    app('auth')->forgetGuards();
    $this->postJson('/api/units/'.unitKe(3)->id.'/skip/start')->assertUnauthorized();
});

it('kunci tidak bisa diambil dengan membuka tes lalu langsung selesai', function () {
    $start = $this->postJson('/api/units/'.unitKe(11)->id.'/skip/start', [], $this->h)->json();
    $this->postJson("/api/attempts/{$start['attempt_id']}/finish", [], $this->h)->assertOk()
        ->assertJsonPath('passed', false)->assertJsonCount(0, 'review');
});

it('jawaban setelah waktu habis ditolak, dan satu soal hanya sekali jawab', function () {
    $tes = $this->game->startSkip($this->user, unitKe(3));
    [$a, $b] = [Question::find($tes->question_ids[0]), Question::find($tes->question_ids[1])];
    $this->game->answer($this->user, $tes, $a, jawab($a, false));
    expect(fn () => $this->game->answer($this->user, $tes, $a, jawab($a)))->toThrow(App\Services\GameException::class, 'sudah dijawab');
    $this->travel(10 * 45 + 6)->seconds();
    expect(fn () => $this->game->answer($this->user, $tes, $b, jawab($b)))->toThrow(App\Services\GameException::class, 'Waktu habis');
});

it('tes milik pemain lain tidak bisa dikerjakan', function () {
    $tes = $this->game->startSkip(User::factory()->create(), unitKe(3));
    $this->postJson("/api/attempts/{$tes->id}/finish", [], $this->h)->assertNotFound();
});
