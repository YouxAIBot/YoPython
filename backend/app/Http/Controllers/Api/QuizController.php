<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\Unit;
use App\Services\GameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __construct(private GameService $game) {}

    public function curriculum(Request $request): JsonResponse
    {
        return response()->json($this->game->curriculumFor($request->user()));
    }

    public function startLesson(Request $request, Lesson $lesson): JsonResponse
    {
        $attempt = $this->game->startLesson($request->user(), $lesson);

        return response()->json($this->attemptPayload($attempt), 201);
    }

    /** Tes lompat ke unit yang masih terkunci. */
    public function startSkip(Request $request, Unit $unit): JsonResponse
    {
        $attempt = $this->game->startSkip($request->user(), $unit);

        return response()->json($this->attemptPayload($attempt), 201);
    }

    public function practiceInfo(Request $request): JsonResponse
    {
        return response()->json(['count' => $request->user()->wrongAnswers()->count()]);
    }

    public function startPractice(Request $request): JsonResponse
    {
        $attempt = $this->game->startPractice($request->user());

        return response()->json($this->attemptPayload($attempt), 201);
    }

    public function answer(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $data = $request->validate([
            'question' => ['required', 'string'],
            'choice' => ['nullable', 'integer', 'min:0'],
            'line' => ['nullable', 'integer', 'min:0'],
            'order' => ['nullable', 'array', 'max:50'],
            'order.*' => ['integer', 'min:0'],
            'code' => ['nullable', 'string', 'max:2000'],   // soal Tulis kode
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'], // FR-U-33, maks 1 jam
        ]);

        $question = Question::where('slug', $data['question'])->firstOrFail();
        $given = array_filter(
            ['choice' => $data['choice'] ?? null, 'line' => $data['line'] ?? null, 'order' => $data['order'] ?? null, 'code' => $data['code'] ?? null],
            fn ($v) => $v !== null
        );

        return response()->json(
            $this->game->answer($request->user(), $attempt, $question, $given, $data['duration_ms'] ?? null)
        );
    }

    public function finish(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $result = $this->game->finish($request->user(), $attempt);

        return response()->json($result + ['user' => $this->game->profile($request->user()->fresh())]);
    }

    private function authorizeAttempt(Request $request, QuizAttempt $attempt): void
    {
        // Sesi kuis orang lain dianggap tidak ada.
        abort_if($attempt->user_id !== $request->user()->id, 404);
    }

    private function attemptPayload(QuizAttempt $attempt): array
    {
        $questions = Question::whereIn('id', $attempt->question_ids)->get()->keyBy('id');

        return [
            'attempt_id' => $attempt->id,
            'mode' => $attempt->mode,
            'lesson' => $attempt->lesson?->slug,
            'uses_hearts' => $attempt->usesHearts(),
            'deadline_at' => $attempt->deadline_at?->toIso8601String(),
            'seconds_left' => $attempt->secondsLeft(),
            'pass_percent' => $attempt->passPercent(),
            'questions' => collect($attempt->question_ids)
                ->map(fn ($id) => $this->game->questionPayload($questions[$id]))
                ->values(),
        ];
    }
}
