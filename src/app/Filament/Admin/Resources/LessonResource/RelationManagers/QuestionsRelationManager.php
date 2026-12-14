<?php

namespace App\Filament\Admin\Resources\LessonResource\RelationManagers;

use App\Filament\Admin\Resources\QuestionResource;
use App\Filament\Admin\Support\PublishStatus;
use App\Models\Question;
use App\Services\GameService;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/** Soal milik satu Lesson. Urutan bisa diubah dengan seret (drag). */
class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static ?string $title = 'Soal di lesson ini';

    protected static ?string $modelLabel = 'Soal';

    protected static ?string $pluralModelLabel = 'Soal';

    public function form(Form $form): Form
    {
        return $form->schema(QuestionResource::fields(withLesson: false))->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('prompt')
            ->columns([
                Tables\Columns\TextColumn::make('sort')->label('No'),
                Tables\Columns\TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn (string $state) => Question::TYPES[$state] ?? $state),
                Tables\Columns\TextColumn::make('prompt')->label('Pertanyaan')->limit(50),
                PublishStatus::column(),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->filters([PublishStatus::filter()])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah soal')->slideOver(),
            ])
            ->actions([
                Tables\Actions\Action::make('preview')
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (Question $record) => "Preview {$record->slug}")
                    ->modalWidth('md')
                    ->modalContent(fn (Question $record) => view(
                        'filament.question-preview',
                        app(GameService::class)->preview($record) + ['record' => $record],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Tables\Actions\EditAction::make()->slideOver(),
                Tables\Actions\ReplicateAction::make()->label('Duplikat')
                    ->excludeAttributes(['slug'])
                    ->beforeReplicaSaved(fn (Question $replica) => $replica->status = 'draft'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
