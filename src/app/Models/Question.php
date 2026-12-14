<?php

namespace App\Models;

use App\Models\Concerns\HasPublishStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    use HasPublishStatus;

    public const TYPES = [
        'parsons'  => 'Susun kode',
        'fill'     => 'Isi bagian kosong',
        'spot_bug' => 'Temukan bug',
        'output'   => 'Prediksi output',
        'write_code' => 'Tulis kode',
    ];

    public const CHOICE_TYPES = ['fill', 'spot_bug', 'output'];

    protected $fillable = [
        'status',
        'lesson_id', 'slug', 'sort', 'type', 'prompt', 'target_output', 'correct_note',
        'code', 'choices', 'correct_index', 'wrong_notes', 'bug_line',
        'fixed_top', 'bank', 'answer', 'wrong_note', 'starter_code', 'accepted_answers',
    ];

    protected $casts = [
        'choices'     => 'array',
        'wrong_notes' => 'array',
        'bank'        => 'array',
        'answer'      => 'array',
        'accepted_answers' => 'array',
    ];

    /** Urutan dan kode (slug) soal dibuat otomatis: soal baru masuk di urutan terakhir level. */
    protected static function booted(): void
    {
        static::creating(function (Question $question) {
            $question->sort ??= (int) static::where('lesson_id', $question->lesson_id)->max('sort') + 1;
            if (blank($question->slug)) {
                $lessonSlug = Lesson::whereKey($question->lesson_id)->value('slug');
                $base = "{$lessonSlug}q{$question->sort}";
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                    $slug = "{$base}-{$i}";
                }
                $question->slug = $slug;
            }
        });
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
