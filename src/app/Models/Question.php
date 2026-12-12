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
    ];

    public const CHOICE_TYPES = ['fill', 'spot_bug', 'output'];

    protected $fillable = [
        'status',
        'lesson_id', 'slug', 'sort', 'type', 'prompt', 'correct_note',
        'code', 'choices', 'correct_index', 'wrong_notes', 'bug_line',
        'fixed_top', 'bank', 'answer', 'wrong_note',
    ];

    protected $casts = [
        'choices'     => 'array',
        'wrong_notes' => 'array',
        'bank'        => 'array',
        'answer'      => 'array',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
