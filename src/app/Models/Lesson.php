<?php

namespace App\Models;

use App\Models\Concerns\HasPublishStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    use HasPublishStatus;

    protected $fillable = [
        'status',
        'unit_id', 'slug', 'number', 'title', 'kind', 'time_limit_seconds', 'pass_percent',
        'intro_heading', 'intro_body', 'intro_code', 'intro_output',
    ];

    /** Nomor level dan kode (slug) dibuat otomatis kalau admin tidak mengisinya. */
    protected static function booted(): void
    {
        static::creating(function (Lesson $lesson) {
            $lesson->number ??= (int) static::where('unit_id', $lesson->unit_id)->max('number') + 1;
            if (blank($lesson->slug)) {
                $unitNumber = Unit::whereKey($lesson->unit_id)->value('number');
                $lesson->slug = static::uniqueSlug("u{$unitNumber}l{$lesson->number}");
            }
        });
    }

    private static function uniqueSlug(string $base): string
    {
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public const KINDS = ['lesson' => 'Lesson biasa', 'final' => 'Final topik (berwaktu)', 'exam' => 'Ujian tahap (berwaktu)'];

    public function isTimed(): bool
    {
        return in_array($this->kind, ['final', 'exam'], true);
    }

    /** Batas waktu final dalam detik. Kosong = 30 detik x jumlah soal yang terbit. */
    public function timeLimit(?int $questionCount = null): int
    {
        $count = $questionCount ?? $this->questions()->published()->count();

        return $this->time_limit_seconds ?: $count * config('yopython.final_seconds_per_question');
    }

    public function passPercent(): int
    {
        return $this->pass_percent ?: config('yopython.final_pass_percent');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort');
    }
}
