<?php

namespace App\Filament\Admin\Support;

use App\Models\Unit;
use Filament\Forms;
use Filament\Tables;

/**
 * Field dan kolom status (Draft / Siap Ditinjau / Terbit) yang sama untuk Tahap, Topik, Lesson, dan Soal.
 * Ditulis sekali di sini supaya tidak diulang di setiap resource (DRY).
 */
class PublishStatus
{
    public static function field(): Forms\Components\Select
    {
        return Forms\Components\Select::make('status')
            ->label('Status')
            ->options(Unit::STATUSES)
            ->default('draft')->required()
            ->helperText('Hanya yang berstatus Terbit yang tampil di aplikasi.');
    }

    public static function column(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('status')->label('Status')->badge()
            ->formatStateUsing(fn (string $state) => Unit::STATUSES[$state] ?? $state)
            ->color(fn (string $state) => match ($state) {
                'published' => 'success',
                'review' => 'warning',
                default => 'gray',
            });
    }

    public static function filter(): Tables\Filters\SelectFilter
    {
        return Tables\Filters\SelectFilter::make('status')->label('Status')->options(Unit::STATUSES);
    }
}
