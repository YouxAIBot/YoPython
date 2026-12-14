<?php

namespace App\Filament\Admin\Resources\UnitResource\RelationManagers;

use App\Filament\Admin\Resources\LessonResource;
use App\Filament\Admin\Support\PublishStatus;
use App\Models\Lesson;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Daftar Lesson di dalam satu Topik. Klik sebuah lesson untuk mengelola soalnya. */
class LessonsRelationManager extends RelationManager
{
    protected static string $relationship = 'lessons';

    protected static ?string $title = 'Lesson';

    protected static ?string $modelLabel = 'Lesson';

    protected static ?string $pluralModelLabel = 'Lesson';

    public function form(Form $form): Form
    {
        return $form->schema(LessonResource::fields(withUnit: false))->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Lesson')->sortable()
                    ->formatStateUsing(fn ($state) => "Lesson {$state}"),
                Tables\Columns\TextColumn::make('title')->label('Judul'),
                Tables\Columns\TextColumn::make('kind')->label('Jenis')->badge()
                    ->formatStateUsing(fn (string $state) => Lesson::KINDS[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'lesson' ? 'gray' : 'warning'),
                Tables\Columns\TextColumn::make('questions_count')->counts('questions')->label('Soal'),
                PublishStatus::column(),
            ])
            ->defaultSort('number')
            ->reorderable('number')
            ->recordUrl(fn (Lesson $record) => LessonResource::getUrl('edit', ['record' => $record]))
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah lesson'),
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
