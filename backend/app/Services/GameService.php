<?php

namespace App\Services;

use App\Models\DailyActivity;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Question;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\Track;
use App\Models\Unit;
use App\Models\User;
use App\Models\WrongAnswer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Semua aturan permainan (nyawa, XP, streak, kunci lesson) ada di sini,
 * supaya controller tetap tipis dan aturannya mudah dicari.
 */
class GameService
{
    public function __construct(private SkipTest $skipTest) {}

    // ---------------------------------------------------------------- Nyawa

    /** Tambahkan nyawa yang sudah terisi ulang sejak terakhir berkurang. */
    public function refillHearts(User $user): User
    {
        $max = config('yopython.max_hearts');
        $minutes = config('yopython.heart_refill_minutes');

        if ($user->hearts >= $max) {
            if ($user->hearts_updated_at !== null) {
                $user->hearts_updated_at = null;
                $user->save();
            }

            return $user;
        }

        $since = $user->hearts_updated_at ?? now();
        $gained = intdiv((int) $since->diffInMinutes(now()), $minutes);

        if ($gained > 0) {
            $user->hearts = min($max, $user->hearts + $gained);
            $user->hearts_updated_at = $user->hearts >= $max ? null : $since->copy()->addMinutes($gained * $minutes);
            $user->save();
        } elseif ($user->hearts_updated_at === null) {
            $user->hearts_updated_at = now();
            $user->save();
        }

        return $user;
    }

    /** Detik sampai 1 nyawa kembali, atau null kalau nyawa penuh. */
    public function secondsToNextHeart(User $user): ?int
    {
        if ($user->hearts >= config('yopython.max_hearts') || $user->hearts_updated_at === null) {
            return null;
        }

        $next = $user->hearts_updated_at->copy()->addMinutes(config('yopython.heart_refill_minutes'));

        return max(0, (int) now()->diffInSeconds($next, false));
    }

    private function loseHeart(User $user): void
    {
        if ($user->hearts >= config('yopython.max_hearts')) {
            $user->hearts_updated_at = now();
        }
        $user->hearts = max(0, $user->hearts - 1);
    }

    // ------------------------------------------------------------ Kurikulum

    /** Semua lesson berurutan: tahap, lalu topik, lalu nomor lesson. */
    public function orderedLessons(): Collection
    {
        return Lesson::query()
            ->join('units', 'units.id', '=', 'lessons.unit_id')
            ->join('tracks', 'tracks.id', '=', 'units.track_id')
            ->where('tracks.status', 'published')
            ->where('units.status', 'published')
            ->published()
            ->orderBy('tracks.number')->orderBy('units.number')->orderBy('lessons.number')
            ->select('lessons.*')
            ->withCount(['questions' => fn ($q) => $q->published()])
            ->get();
    }

    /**
     * Status tiap lesson untuk user: done, current, open, atau locked.
     * Lesson terbuka kalau semua lesson sebelumnya sudah selesai. Unit yang dilewati lewat tes lompat
     * semua lesson-nya "open": boleh dikerjakan kapan saja dan tidak menahan lesson sesudahnya.
     *
     * @return array<int, string> lesson_id => status
     */
    public function lessonStatuses(User $user): array
    {
        $done = $user->lessonProgress()->whereNotNull('completed_at')->pluck('lesson_id')->all();
        $skipped = $user->skippedUnits()->pluck('units.id')->all();
        $statuses = [];
        $currentFound = false;

        foreach ($this->orderedLessons() as $lesson) {
            if (in_array($lesson->id, $done, true)) {
                $statuses[$lesson->id] = 'done';
            } elseif ($lesson->questions_count > 0 && in_array($lesson->unit_id, $skipped, true)) {
                $statuses[$lesson->id] = 'open';
            } elseif (! $currentFound && $lesson->questions_count > 0) {
                $statuses[$lesson->id] = 'current';
                $currentFound = true;
            } else {
                $statuses[$lesson->id] = 'locked';
            }
        }

        return $statuses;
    }

    public function curriculumFor(User $user): array
    {
        $statuses = $this->lessonStatuses($user);
        $progress = $user->lessonProgress()->get()->keyBy('lesson_id');
        $tracks = Track::published()
            ->with([
                'units' => fn ($q) => $q->published(),
                'units.lessons' => fn ($q) => $q->published(),
                'units.lessons.questions' => fn ($q) => $q->published(),
            ])
            ->orderBy('number')->get();
        $offers = $this->skipTest->offers($tracks->flatMap(fn (Track $t) => $t->units), $statuses);

        return [
            'current_lesson' => optional(Lesson::find(array_search('current', $statuses, true)))->slug,
            'tracks' => $tracks->map(fn (Track $track) => [
                'number' => $track->number,
                'title' => $track->title,
                'description' => $track->description,
                'units' => $this->unitsPayload($track->units, $statuses, $progress, $offers),
            ])->values(),
        ];
    }

    /** Topik beserta lesson-nya untuk /curriculum. */
    private function unitsPayload(Collection $units, array $statuses, Collection $progress, array $offers): Collection
    {
        return $units->map(fn (Unit $unit) => [
            'id' => $unit->id,
            'number' => $unit->number,
            'title' => $unit->title,
            'skip_test' => $offers[$unit->id] ?? null,   // null: tidak bisa dituju lewat tes lompat
            'lessons' => $unit->lessons->map(fn (Lesson $l) => [
                'id' => $l->slug,
                'unit_number' => $unit->number,
                'number' => $l->number,
                'title' => $l->title,
                'kind' => $l->kind,
                'time_limit_seconds' => $l->isTimed() ? $l->timeLimit($l->questions->count()) : null,
                'pass_percent' => $l->isTimed() ? $l->passPercent() : null,
                'status' => $statuses[$l->id] ?? 'locked',
                'best_correct' => $progress[$l->id]->best_correct ?? null,
                'intro' => [
                    'heading' => $l->intro_heading,
                    'body' => $l->intro_body,
                    'code' => $this->lines($l->intro_code),
                    'output' => $l->intro_output ?? '',
                ],
                'questions' => $l->questions->map(fn (Question $q) => $this->questionPayload($q))->values(),
            ])->values(),
        ])->values();
    }

    /**
     * Soal untuk dikirim ke aplikasi. Kunci jawaban dan penjelasan TIDAK ikut dikirim (NFR-13):
     * aplikasi baru tahu benar/salah dari respons POST /attempts/{id}/answer.
     */
    public function questionPayload(Question $q): array
    {
        $base = [
            'id' => $q->slug,
            'type' => $q->type,
            'prompt' => $q->prompt,
        ];

        // Soal prediksi output tidak boleh membawa target output: isinya sama dengan kunci jawaban (NFR-13).
        if ($q->type !== 'output' && filled($q->target_output)) {
            $base['target_output'] = $q->target_output;
        }

        if ($q->type === 'parsons') {
            return $base + [
                'fixed_top' => $this->lines($q->fixed_top),
                'bank' => array_values($q->bank ?? []),
                'answer_length' => count($q->answer ?? []),
            ];
        }

        if ($q->isTyped()) {
            return $base + ['starter' => $this->lines($q->starter_code)];   // jawaban-jawaban benar tidak dikirim
        }

        return $base + [
            'code' => $this->lines($q->code),
            'choices' => array_values($q->choices ?? []),
        ];
    }

    /**
     * Data preview soal untuk admin (FR-A-33): bentuk soal persis seperti yang diterima aplikasi,
     * ditambah kuncinya. Hanya dipakai di panel admin, tidak pernah lewat API pemain.
     */
    public function preview(Question $q): array
    {
        return ['question' => $this->questionPayload($q), 'solution' => $this->solution($q)];
    }

    /** Jawaban yang benar, dikirim SETELAH pemain menjawab supaya panel umpan balik bisa menampilkannya. */
    private function solution(Question $q): array
    {
        if ($q->type === 'parsons') {
            return ['order' => array_map('intval', $q->answer ?? [])];
        }
        if ($q->isTyped()) {
            return ['code' => (string) ($q->accepted_answers[0] ?? '')];   // contoh jawaban yang benar
        }

        return array_filter([
            'choice' => (int) $q->correct_index,
            'line' => $q->type === 'spot_bug' ? (int) $q->bug_line : null,
        ], fn ($v) => $v !== null);
    }

    private function lines(?string $text): array
    {
        if ($text === null || $text === '') {
            return [];
        }

        return preg_split('/\r\n|\r|\n/', $text);
    }

    // ------------------------------------------------------------ Sesi kuis

    public function startLesson(User $user, Lesson $lesson): QuizAttempt
    {
        if (! $lesson->isPublished() || ! $lesson->unit?->isPublished() || ! $lesson->unit->track?->isPublished()) {
            throw new GameException('lesson_not_found', 'Lesson tidak ditemukan.', 404);
        }

        $status = $this->lessonStatuses($user)[$lesson->id] ?? 'locked';
        if ($status === 'locked') {
            throw new GameException('lesson_locked', 'Selesaikan lesson sebelumnya dulu.', 403);
        }

        $questionIds = $lesson->questions()->published()->pluck('id')->all();
        if ($questionIds === []) {
            throw new GameException('lesson_empty', 'Lesson ini belum punya soal.', 422);
        }

        // Final topik dan ujian tahap: tidak memakai nyawa, urutan soal diacak, waktu dihitung di server.
        if ($lesson->isTimed()) {
            shuffle($questionIds);

            return QuizAttempt::create([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
                'mode' => 'final',
                'question_ids' => $questionIds,
                'deadline_at' => now()->addSeconds($lesson->timeLimit(count($questionIds))),
            ]);
        }

        // Mengulang lesson yang sudah tamat tidak memakai nyawa (FR-U-42).
        $this->refillHearts($user);
        if ($status !== 'done' && $user->hearts <= 0) {
            throw new GameException('no_hearts', 'Nyawa habis. Tunggu nyawa terisi atau latihan soal yang salah.', 409);
        }

        return QuizAttempt::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'mode' => 'lesson',
            'question_ids' => $questionIds,
        ]);
    }

    /** Tes lompat: soal dari semua unit sebelum unit tujuan, berwaktu dan tanpa nyawa. */
    public function startSkip(User $user, Unit $unit): QuizAttempt
    {
        if (! $unit->isPublished() || ! $unit->track?->isPublished()) {
            throw new GameException('unit_not_found', 'Unit tidak ditemukan.', 404);
        }
        if (! $this->skipTest->canTarget($unit, $this->lessonStatuses($user))) {
            throw new GameException('unit_open', 'Unit ini sudah terbuka, jadi tidak perlu tes lompat.', 409);
        }
        $questionIds = $this->skipTest->pick($this->skipTest->unitsBefore($unit));
        if ($questionIds === []) {
            throw new GameException('lesson_empty', 'Belum ada soal untuk tes ini.', 422);
        }

        return QuizAttempt::create([
            'user_id' => $user->id,
            'unit_id' => $unit->id,
            'mode' => 'skip',
            'question_ids' => $questionIds,
            'deadline_at' => now()->addSeconds($this->skipTest->timeLimit(count($questionIds))),
        ]);
    }

    public function startPractice(User $user): QuizAttempt
    {
        $questionIds = $user->wrongAnswers()
            ->whereHas('question', fn ($q) => $q->published())
            ->latest()->limit(config('yopython.practice_size'))
            ->pluck('question_id')->all();

        if ($questionIds === []) {
            throw new GameException('nothing_to_practice', 'Belum ada soal yang salah untuk diulang.', 422);
        }

        return QuizAttempt::create([
            'user_id' => $user->id,
            'mode' => 'practice',
            'question_ids' => $questionIds,
        ]);
    }

    /**
     * Periksa jawaban di server. $given berisi ['choice' => int] untuk soal pilihan
     * atau ['order' => int[]] untuk soal susun kode.
     */
    public function isCorrect(Question $q, array $given): bool
    {
        if ($q->isTyped()) {
            $code = (string) ($given['code'] ?? '');

            // Tulisannya sama dengan kunci, atau caranya beda tapi hasil dan instruksinya terpenuhi.
            return CodeNormalizer::matches($code, $q->accepted_answers ?? [])
                || (CodeJudge::judge($code, $q)['ok'] ?? false);
        }

        if ($q->type === 'parsons') {
            // Dibandingkan per ISI baris, bukan nomor baris: bank bisa punya baris kembar
            // (misalnya dua kali print(nama)), dan urutan keduanya bebas ditukar.
            $bank = array_values($q->bank ?? []);
            $order = array_map('intval', (array) ($given['order'] ?? []));
            if (count($order) !== count(array_unique($order))) {
                return false;   // satu baris dipakai dua kali
            }
            $text = function (array $ids) use ($bank): ?array {
                $out = [];
                foreach ($ids as $i) {
                    if (! array_key_exists($i, $bank)) {
                        return null;
                    }
                    $out[] = trim((string) $bank[$i]);
                }

                return $out;
            };
            $given = $text($order);

            return $given !== null && $given === $text(array_map('intval', $q->answer ?? []));
        }

        $choiceOk = array_key_exists('choice', $given) && (int) $given['choice'] === (int) $q->correct_index;

        if ($q->type === 'spot_bug') {
            // Dua langkah (PRD §6): baris yang salah DAN perbaikannya harus benar.
            return $choiceOk && array_key_exists('line', $given) && (int) $given['line'] === (int) $q->bug_line;
        }

        return $choiceOk;
    }

    public function answer(User $user, QuizAttempt $attempt, Question $question, array $given, ?int $durationMs = null): array
    {
        return DB::transaction(function () use ($user, $attempt, $question, $given, $durationMs) {
            $attempt = QuizAttempt::lockForUpdate()->findOrFail($attempt->id);
            $user = User::lockForUpdate()->findOrFail($user->id);
            $this->refillHearts($user);

            if ($attempt->finished_at !== null) {
                throw new GameException('attempt_finished', 'Sesi kuis ini sudah selesai.', 409);
            }
            if (! in_array($question->id, $attempt->question_ids, true)) {
                throw new GameException('question_not_in_attempt', 'Soal ini bukan bagian dari sesi kuis.', 422);
            }
            // Waktu tes dihitung dari jam server, jadi mengubah jam HP tidak berpengaruh.
            if ($attempt->isTest() && now()->greaterThan($attempt->deadline_at->copy()->addSeconds(config('yopython.final_grace_seconds')))) {
                throw new GameException('time_up', 'Waktu habis. Jawaban ini tidak dihitung.', 409);
            }
            // Putaran 1 = jawaban pertama. Di mode lesson, soal yang salah boleh dijawab
            // sekali lagi di akhir sesi (putaran 2, FR-U-30). Selain itu, jawaban kedua ditolak.
            $previous = $attempt->answers()->where('question_id', $question->id)->get();
            $round = match (true) {
                $previous->isEmpty() => 1,
                $attempt->mode === 'lesson' && $previous->count() === 1 && ! $previous->first()->correct => 2,
                default => throw new GameException('already_answered', 'Soal ini sudah dijawab.', 409),
            };
            $usesHearts = $attempt->usesHearts();
            if ($usesHearts && $user->hearts <= 0) {
                throw new GameException('no_hearts', 'Nyawa habis.', 409);
            }

            $correct = $this->isCorrect($question, $given);

            $attempt->answers()->create([
                'question_id' => $question->id,
                'round' => $round,
                'correct' => $correct,
                'given' => $given,
                'duration_ms' => $durationMs,
            ]);
            if ($round === 1) {
                $attempt->increment('answered');
                if ($correct) {
                    $attempt->increment('correct');
                }
            }

            if ($attempt->isSkip()) {
                return $this->hiddenResult($attempt);   // tes lompat tidak mengubah akurasi, soal salah, atau XP
            }

            $user->answers_total++;
            if ($correct) {
                $user->answers_correct++;
                WrongAnswer::where('user_id', $user->id)->where('question_id', $question->id)->delete();
            } else {
                WrongAnswer::firstOrCreate(['user_id' => $user->id, 'question_id' => $question->id]);
                if ($usesHearts) {
                    $this->loseHeart($user);
                }
            }
            $user->save();

            // Di final, benar/salah dan pembahasan baru dibuka di ringkasan akhir.
            if ($attempt->isFinal()) {
                return $this->hiddenResult($attempt);
            }

            return [
                'correct' => $correct,
                'note' => $correct ? $question->correct_note : $this->wrongNote($question, $given),
                'solution' => $this->solution($question),
                'round' => $round,
                'retry_later' => $attempt->mode === 'lesson' && $round === 1 && ! $correct,
                'hearts' => $user->hearts,
                'next_heart_in' => $this->secondsToNextHeart($user),
            ];
        });
    }

    private function hiddenResult(QuizAttempt $attempt): array
    {
        return ['hidden' => true, 'answered' => $attempt->answered, 'seconds_left' => $attempt->secondsLeft()];
    }

    private function wrongNote(Question $q, array $given): string
    {
        if ($q->isTyped()) {
            return CodeHints::for((string) ($given['code'] ?? ''), $q);
        }
        if ($q->type === 'parsons') {
            return $q->wrong_note ?? '';
        }
        $notes = $q->wrong_notes ?? [];
        $key = (string) ($given['choice'] ?? '');

        return $notes[$key] ?? (reset($notes) ?: '');
    }

    public function finish(User $user, QuizAttempt $attempt): array
    {
        return DB::transaction(function () use ($user, $attempt) {
            $attempt = QuizAttempt::lockForUpdate()->findOrFail($attempt->id);
            $user = User::lockForUpdate()->findOrFail($user->id);

            if ($attempt->finished_at !== null) {
                throw new GameException('attempt_finished', 'Sesi kuis ini sudah selesai.', 409);
            }

            $total = count($attempt->question_ids);
            $completed = $attempt->answered >= $total;
            $perfect = $completed && $attempt->correct === $total;
            $final = $attempt->isTest() ? $this->testResult($attempt, $total) : null;

            $retriedCorrect = $attempt->answers()->where('round', 2)->where('correct', true)->count();
            if ($final !== null) {
                $completed = $final['passed'];   // final dianggap tamat hanya kalau lulus
                $xp = $final['xp'];
            } else {
                $xp = $this->attemptXp($user, $attempt) + $retriedCorrect * config('yopython.xp_repeat_correct');
                if ($perfect && $attempt->mode === 'lesson') {
                    $xp += config('yopython.xp_perfect_bonus');
                }
            }

            $attempt->update(['xp_earned' => $xp, 'passed' => $final['passed'] ?? null, 'finished_at' => now()]);

            if ($attempt->isSkip()) {
                if ($completed) {
                    $this->skipTest->unlock($user, $attempt->unit);
                }

                return $this->finishPayload($attempt, $xp, $total, $completed, $perfect, 0, $final)
                    + ['unit' => ['number' => $attempt->unit->number, 'title' => $attempt->unit->title]];
            }

            $lessonCompleted = false;
            if ($attempt->mode === 'lesson' || $final !== null) {
                $progress = LessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $attempt->lesson_id]);
                $progress->attempts = ($progress->attempts ?? 0) + 1;
                $progress->total = $total;
                if ($completed) {
                    $progress->best_correct = max($progress->best_correct ?? 0, $attempt->correct);
                    $progress->completed_at ??= now();
                    $lessonCompleted = true;
                }
                $progress->save();
            } elseif ($completed) {
                // Latihan selesai: hadiah 1 nyawa.
                $this->refillHearts($user);
                if ($user->hearts < config('yopython.max_hearts')) {
                    $user->hearts++;
                    if ($user->hearts >= config('yopython.max_hearts')) {
                        $user->hearts_updated_at = null;
                    }
                }
            }

            if ($lessonCompleted) {
                $this->touchStreak($user);   // syarat streak: minimal 1 lesson tamat hari ini (PRD §8)
            }
            if ($attempt->answered > 0) {
                $activity = DailyActivity::where('user_id', $user->id)->whereDate('date', today())->first()
                    ?? new DailyActivity(['user_id' => $user->id, 'date' => today(), 'xp' => 0, 'lessons_completed' => 0]);
                $activity->xp += $xp;
                if ($lessonCompleted) {
                    $activity->lessons_completed++;
                }
                $activity->save();
            }

            $user->xp += $xp;
            $user->save();

            return $this->finishPayload($attempt, $xp, $total, $completed, $perfect, $retriedCorrect, $final);
        });
    }

    private function finishPayload(QuizAttempt $attempt, int $xp, int $total, bool $completed, bool $perfect, int $retriedCorrect, ?array $test): array
    {
        return [
            'mode' => $attempt->mode,
            'xp_earned' => $xp,
            'correct' => $attempt->correct,
            'retried_correct' => $retriedCorrect,
            'total' => $total,
            'completed' => $completed,
            'perfect' => $perfect,
        ] + ($test === null ? [] : [
            'passed' => $test['passed'],
            'pass_percent' => $test['pass_percent'],
            'time_up' => $test['time_up'],
            'review' => $this->review($attempt),
        ]);
    }

    /** Lulus/tidak dan XP sebuah final atau tes lompat. Soal yang belum dijawab saat waktu habis dihitung salah. */
    private function testResult(QuizAttempt $attempt, int $total): array
    {
        $passPercent = $attempt->passPercent();
        $passed = $total > 0 && $attempt->correct * 100 >= $passPercent * $total;
        $left = $attempt->secondsLeft();

        return ['passed' => $passed, 'pass_percent' => $passPercent, 'time_up' => $left === 0,
            'xp' => $attempt->isSkip() ? 0 : $this->finalXp($attempt, $passed, $left)];
    }

    private function finalXp(QuizAttempt $attempt, bool $passed, int $left): int
    {
        $lesson = $attempt->lesson;
        $limit = max(1, $attempt->created_at->diffInSeconds($attempt->deadline_at));
        $xp = 0;
        $passedBefore = LessonProgress::where('user_id', $attempt->user_id)->where('lesson_id', $lesson->id)
            ->whereNotNull('completed_at')->exists();
        if ($passed && $passedBefore) {
            $xp = config('yopython.xp_repeat_correct');   // XP penuh hanya untuk lulus pertama
        } elseif ($passed) {
            $xp = $lesson->kind === 'exam'
                ? config('yopython.xp_exam_pass')
                : config('yopython.xp_final_pass') + ($left * 4 >= $limit ? config('yopython.xp_final_fast_bonus') : 0);
        }

        return $xp;
    }

    /**
     * Pembahasan tes: setiap soal beserta jawaban benar dan penjelasannya. Di tes lompat hanya soal yang dijawab,
     * supaya kunci puluhan soal tidak bisa diambil dengan membuka tes lalu langsung keluar.
     */
    private function review(QuizAttempt $attempt): array
    {
        $questions = Question::whereIn('id', $attempt->question_ids)->get()->keyBy('id');
        $answers = $attempt->answers()->where('round', 1)->get()->keyBy('question_id');

        $ids = $attempt->isSkip() ? array_filter($attempt->question_ids, fn ($id) => isset($answers[$id])) : $attempt->question_ids;

        return collect($ids)->map(function (int $id) use ($questions, $answers) {
            $q = $questions[$id];
            $a = $answers[$id] ?? null;

            return [
                'question' => $this->questionPayload($q),
                'answered' => $a !== null,
                'correct' => (bool) $a?->correct,
                'given' => $a?->given,
                'solution' => $this->solution($q),
                'note' => $a?->correct ? $q->correct_note : ($a ? $this->wrongNote($q, $a->given ?? []) : $q->correct_note),
            ];
        })->values()->all();
    }

    /**
     * XP sesi ini: 10 untuk soal yang baru pertama kali dijawab benar,
     * 5 untuk soal yang dulu sudah pernah benar dan untuk semua soal di mode latihan.
     */
    private function attemptXp(User $user, QuizAttempt $attempt): int
    {
        $correctIds = $attempt->answers()->where('round', 1)->where('correct', true)->pluck('question_id');
        if ($correctIds->isEmpty()) {
            return 0;
        }

        $first = config('yopython.xp_first_correct');
        $repeat = config('yopython.xp_repeat_correct');

        if ($attempt->mode === 'practice') {
            return $correctIds->count() * $repeat;
        }

        $seenBefore = QuizAnswer::query()
            ->join('quiz_attempts', 'quiz_attempts.id', '=', 'quiz_answers.quiz_attempt_id')
            ->where('quiz_attempts.user_id', $user->id)
            ->where('quiz_attempts.id', '!=', $attempt->id)
            ->where('quiz_attempts.mode', '!=', 'skip')   // benar di tes lompat tidak mengurangi XP lesson-nya nanti
            ->where('quiz_answers.correct', true)
            ->whereIn('quiz_answers.question_id', $correctIds)
            ->distinct()
            ->count('quiz_answers.question_id');

        return ($correctIds->count() - $seenBefore) * $first + $seenBefore * $repeat;
    }

    private function touchStreak(User $user): void
    {
        $today = today();
        $last = $user->last_active_date;

        if ($last !== null && $last->isSameDay($today)) {
            return;
        }

        $user->streak = ($last !== null && $last->isSameDay($today->copy()->subDay())) ? $user->streak + 1 : 1;
        $user->best_streak = max($user->best_streak, $user->streak);
        $user->last_active_date = $today;
    }

    // --------------------------------------------------------- Profil & peringkat

    /** Streak yang ditampilkan: jadi 0 kalau kemarin tidak belajar. */
    public function displayStreak(User $user): int
    {
        $last = $user->last_active_date;
        if ($last === null || $last->lt(today()->subDay())) {
            return 0;
        }

        return $user->streak;
    }

    public function division(int $xp): string
    {
        $name = '';
        foreach (config('yopython.divisions') as $min => $label) {
            if ($xp >= $min) {
                $name = $label;
            }
        }

        return $name;
    }

    public function profile(User $user): array
    {
        $this->refillHearts($user);

        $from = today()->subDays(13);
        $byDate = $user->dailyActivities()->where('date', '>=', $from->toDateString())->get()
            ->keyBy(fn ($a) => $a->date->toDateString());

        $activity = [];
        for ($d = $from->copy(); $d->lte(today()); $d->addDay()) {
            $xp = $byDate[$d->toDateString()]->xp ?? 0;
            $activity[] = match (true) {
                $xp <= 0 => 0,
                $xp <= 10 => 1,
                $xp <= 20 => 2,
                $xp <= 40 => 3,
                default => 4,
            };
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'joined_at' => $user->created_at?->toIso8601String(),
            'division' => $this->division($user->xp),
            'xp' => $user->xp,
            'hearts' => $user->hearts,
            'max_hearts' => config('yopython.max_hearts'),
            'next_heart_in' => $this->secondsToNextHeart($user),
            'streak' => $this->displayStreak($user),
            'best_streak' => $user->best_streak,
            'lessons_today' => $byDate[today()->toDateString()]->lessons_completed ?? 0,
            'lessons_done' => $user->lessonProgress()->whereNotNull('completed_at')->count(),
            'accuracy' => $user->answers_total > 0 ? (int) round($user->answers_correct * 100 / $user->answers_total) : 0,
            'wrong_to_practice' => $user->wrongAnswers()->count(),
            'activity' => $activity,
        ];
    }

    public function leaderboard(User $me): array
    {
        $weekStart = Carbon::now()->startOfWeek()->toDateString();

        $rows = User::role('player')
            ->whereNull('users.suspended_at')
            ->leftJoin('daily_activities as da', function ($join) use ($weekStart) {
                $join->on('da.user_id', '=', 'users.id')->where('da.date', '>=', $weekStart);
            })
            ->groupBy('users.id', 'users.name')
            ->select('users.id', 'users.name', DB::raw('COALESCE(SUM(da.xp), 0) as week_xp'))
            ->orderByDesc('week_xp')->orderBy('users.id')
            ->get();

        $ranked = $rows->values()->map(fn ($r, $i) => [
            'rank' => $i + 1,
            'name' => $r->name,
            'xp' => (int) $r->week_xp,
            'is_me' => $r->id === $me->id,
        ]);

        return [
            'week_start' => $weekStart,
            'promote_zone' => config('yopython.promote_zone'),
            'me' => $ranked->firstWhere('is_me', true),
            'entries' => $ranked->take(config('yopython.leaderboard_size'))->values(),
        ];
    }
}
