<?php

namespace App\Filament\Admin\Resources\UnitResource\RelationManagers;

use App\Filament\Admin\Resources\LessonResource;
use App\Filament\Admin\Support\PublishStatus;
use App\Models\Lesson;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Daftar Level di dalam satu Topik. Klik sebuah level untuk mengelola soalnya. */
class LessonsRelationManager extends RelationManager
{
    protected static string $relationship = 'lessons';

    protected static ?string $title = 'Level';

    protected static ?string $modelLabel = 'Level';

    protected static ?string $pluralModelLabel = 'Level';

    public function form(Form $form): Form
    {
        return $form->schema(LessonResource::fields(withUnit: false))->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Level')->sortable()
                    ->formatStateUsing(fn ($state) => "Level {$state}"),
                Tables\Columns\TextColumn::make('title')->label('Judul'),
                Tables\Columns\TextColumn::make('questions_count')->counts('questions')->label('Soal'),
                PublishStatus::column(),
            ])
            ->defaultSort('number')
            ->reorderable('number')
            ->recordUrl(fn (Lesson $record) => LessonResource::getUrl('edit', ['record' => $record]))
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah level'),
            ])
            ->actions([
                Tables\Actions\Action::make('soal')
                    ->label('Kelola soal')
                    ->icon('heroicon-o-question-mark-circle')
                    ->url(fn (Lesson $record) => LessonResource::getUrl('edit', ['record' => $record])),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
