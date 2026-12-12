<?php

namespace App\Models;

use App\Models\Concerns\HasPublishStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use HasPublishStatus;

    protected $fillable = ['number', 'title', 'status'];

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('number');
    }
}
