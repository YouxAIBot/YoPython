<?php

namespace App\Filament\Admin\Resources\TrackResource\RelationManagers;

use App\Filament\Admin\Resources\UnitResource;
use App\Filament\Admin\Support\PublishStatus;
use App\Models\Unit;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Daftar Topik di dalam satu Tahap. Klik sebuah topik untuk mengelola lesson-nya. */
class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';

    protected static ?string $title = 'Topik';

    protected static ?string $modelLabel = 'Topik';

    protected static ?string $pluralModelLabel = 'Topik';

    public function form(Form $form): Form
    {
        return $form->schema(UnitResource::fields(withTrack: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Urutan')->sortable()
                    ->formatStateUsing(fn ($state) => "Topik {$state}"),
                Tables\Columns\TextColumn::make('title')->label('Judul'),
                Tables\Columns\TextColumn::make('lessons_count')->counts('lessons')->label('Lesson'),
                PublishStatus::column(),
            ])
            ->defaultSort('number')
            ->recordUrl(fn (Unit $record) => UnitResource::getUrl('edit', ['record' => $record]))
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah topik'),
            ])
            ->actions([
                Tables\Actions\Action::make('lesson')
                    ->label('Kelola lesson')
                    ->icon('heroicon-o-book-open')
                    ->url(fn (Unit $record) => UnitResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
