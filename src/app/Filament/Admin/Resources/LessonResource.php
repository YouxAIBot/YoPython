<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\LessonResource\Pages;
use App\Filament\Admin\Resources\LessonResource\RelationManagers\QuestionsRelationManager;
use App\Filament\Admin\Support\PublishStatus;
use App\Models\Lesson;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Level (di PRD disebut Lesson) di dalam sebuah Topik. Halaman edit level berisi daftar soalnya.
 * Tidak muncul di menu samping: level dibuka dari halaman Topik supaya rapi.
 */
class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $modelLabel = 'Level';

    protected static ?string $pluralModelLabel = 'Level';

    protected static bool $shouldRegisterNavigation = false;

    /** Field level, dipakai di halaman ini dan di daftar level milik Topik (DRY). */
    public static function fields(bool $withUnit = true): array
    {
        return [
            ...($withUnit ? [
                Forms\Components\Select::make('unit_id')
                    ->label('Topik')
                    ->relationship('unit', 'title')
                    ->searchable()->preload()->required(),
            ] : []),
            Forms\Components\TextInput::make('number')
                ->label('Level ke-')->numeric()->minValue(1)
                ->helperText('Kosongkan untuk otomatis jadi level berikutnya.'),
            Forms\Components\TextInput::make('title')
                ->label('Judul level')->placeholder('contoh: Mengenal int dan float')
                ->required()->maxLength(255),
            PublishStatus::field(),
            Forms\Components\TextInput::make('slug')
                ->label('Kode')->disabled()->dehydrated(false)->hiddenOn('create')
                ->helperText('Dibuat otomatis, dipakai aplikasi sebagai ID.'),

            Forms\Components\Section::make('Kartu materi')
                ->description('Tampil sebelum soal pertama dimulai.')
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
        ];
    }

    public static function form(Form $form): Form
    {
        return $form->schema(static::fields())->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('unit.title')->label('Topik')->sortable(),
                Tables\Columns\TextColumn::make('number')->label('Level')->sortable(),
                Tables\Columns\TextColumn::make('title')->label('Judul')->searchable(),
                Tables\Columns\TextColumn::make('questions_count')->counts('questions')->label('Soal'),
                PublishStatus::column(),
            ])
            ->defaultSort('number')
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [QuestionsRelationManager::class];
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
