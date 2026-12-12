<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\LessonResource\Pages;
use App\Models\Lesson;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Materi';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('unit_id')
                ->label('Unit')
                ->relationship('unit', 'title')
                ->searchable()->preload()->required(),
            Forms\Components\TextInput::make('slug')
                ->required()->unique(ignoreRecord: true)
                ->helperText('Contoh: u2l1'),
            Forms\Components\TextInput::make('number')
                ->label('Nomor lesson')->numeric()->minValue(1)->required(),
            Forms\Components\TextInput::make('title')
                ->label('Judul')->required()->maxLength(255),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(Lesson::STATUSES)
                ->default('draft')->required()
                ->helperText('Hanya yang berstatus Terbit yang tampil di aplikasi.'),

            Forms\Components\Section::make('Kartu materi')
                ->description('Tampil sebelum kuis dimulai.')
                ->schema([
                    Forms\Components\TextInput::make('intro_heading')
                        ->label('Judul materi')->required(),
                    Forms\Components\Textarea::make('intro_body')
                        ->label('Isi materi')->rows(3)->required(),
                    Forms\Components\Textarea::make('intro_code')
                        ->label('Contoh kode')->rows(4)
                        ->helperText('Satu baris kode per baris.'),
                    Forms\Components\Textarea::make('intro_output')
                        ->label('Output contoh kode')->rows(2),
                ]),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('slug')->searchable(),
                Tables\Columns\TextColumn::make('unit.title')->label('Unit')->sortable(),
                Tables\Columns\TextColumn::make('number')->label('No')->sortable(),
                Tables\Columns\TextColumn::make('title')->label('Judul')->searchable(),
                Tables\Columns\TextColumn::make('questions_count')->counts('questions')->label('Soal'),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => Lesson::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'published' => 'success',
                        'review' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('slug')
            ->filters([
                SelectFilter::make('status')->label('Status')->options(Lesson::STATUSES),
                SelectFilter::make('unit')->relationship('unit', 'title'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit' => Pages\EditLesson::route('/{record}/edit'),
        ];
    }
}
