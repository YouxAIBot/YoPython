<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Status konten: hanya yang "published" (Terbit) yang tampil di aplikasi (FR-A-23).
 * Dipakai bersama oleh Unit, Lesson, dan Question supaya aturannya tidak ditulis tiga kali.
 */
trait HasPublishStatus
{
    public const STATUSES = [
        'draft' => 'Draft',
        'review' => 'Siap Ditinjau',
        'published' => 'Terbit',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where($this->getTable().'.status', 'published');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
