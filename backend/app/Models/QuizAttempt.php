<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttempt extends Model
{
    protected $fillable = [
        'user_id', 'lesson_id', 'unit_id', 'mode', 'question_ids', 'deadline_at',
        'answered', 'correct', 'xp_earned', 'passed', 'finished_at',
    ];

    protected $casts = [
        'question_ids' => 'array',
        'finished_at' => 'datetime',
        'deadline_at' => 'datetime',
        'passed' => 'boolean',
    ];

    /** Mode final: final topik atau ujian tahap. */
    public function isFinal(): bool
    {
        return $this->mode === 'final';
    }

    /** Tes lompat ke unit_id (Services/SkipTest). */
    public function isSkip(): bool
    {
        return $this->mode === 'skip';
    }

    /** Berwaktu, tanpa nyawa, dan benar/salah baru dibuka di akhir: final, ujian, dan tes lompat. */
    public function isTest(): bool
    {
        return $this->isFinal() || $this->isSkip();
    }

    public function passPercent(): ?int
    {
        return match (true) {
            $this->isFinal() => $this->lesson->passPercent(),
            $this->isSkip() => config('yopython.skip_pass_percent'),
            default => null,
        };
    }

    /** Nyawa hanya dipakai saat mengerjakan lesson yang belum tamat ketika sesi ini dimulai (FR-U-42). */
    public function usesHearts(): bool
    {
        return $this->mode === 'lesson' && ! LessonProgress::where('user_id', $this->user_id)
            ->where('lesson_id', $this->lesson_id)
            ->where('completed_at', '<=', $this->created_at)
            ->exists();
    }

    public function secondsLeft(): ?int
    {
        return $this->deadline_at ? (int) max(0, now()->diffInSeconds($this->deadline_at, false)) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }
}
