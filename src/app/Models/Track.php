<?php

namespace App\Models;

use App\Models\Concerns\HasPublishStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tahap belajar, contoh "Beginner 1" (dasar) dan "Beginner 2" (dasar lanjutan). */
class Track extends Model
{
    use HasPublishStatus;

    protected $fillable = ['number', 'title', 'description', 'status'];

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->orderBy('number');
    }
}
