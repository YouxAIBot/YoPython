<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\UnitResource\Pages;
use App\Filament\Admin\Resources\UnitResource\RelationManagers\LessonsRelationManager;
use App\Filament\Admin\Support\PublishStatus;
use App\Models\Unit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Topik (di PRD disebut Unit), contoh: "Tipe Data". Isinya Lesson 1, 2, 3, ...
 * Alur admin: Tahap -> Topik -> buka -> daftar Lesson -> buka -> daftar Soal milik lesson itu.
 */
class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Materi';

    protected static ?string $modelLabel = 'Topik';

    protected static ?string $pluralModelLabel = 'Topik';

    protected static ?string $navigationLabel = 'Topik & Lesson';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema(static::fields(withTrack: true));
    }

    /** Field topik, dipakai di halaman ini dan di daftar topik milik Tahap (DRY). */
    public static function fields(bool $withTrack): array
    {
        return array_values(array_filter([
            $withTrack ? Forms\Components\Select::make('track_id')
                ->label('Tahap')
                ->relationship('track', 'title')
                ->required()->preload() : null,
            Forms\Components\TextInput::make('number')
                ->label('Urutan topik')
                ->helperText('Urutan dihitung dari Topik 1 di Beginner 1 sampai topik terakhir di tahap terakhir.')
                ->numeric()->minValue(1)->required()
                ->unique(ignoreRecord: true)
                ->default(fn () => (int) Unit::max('number') + 1),
            Forms\Components\TextInput::make('title')
                ->label('Nama topik')->placeholder('contoh: Tipe Data')
                ->required()->maxLength(255),
            PublishStatus::field(),
        ]));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Urutan')->sortable(),
                Tables\Columns\TextColumn::make('title')->label('Topik')->searchable(),
                Tables\Columns\TextColumn::make('track.title')->label('Tahap')->badge()->color('info'),
                Tables\Columns\TextColumn::make('lessons_count')->counts('lessons')->label('Jumlah lesson'),
                PublishStatus::column(),
            ])
            ->defaultSort('number')
            ->filters([
                Tables\Filters\SelectFilter::make('track_id')->label('Tahap')->relationship('track', 'title'),
                PublishStatus::filter(),
            ])
            ->recordUrl(fn (Unit $record) => static::getUrl('edit', ['record' => $record]))
            ->actions([
                Tables\Actions\EditAction::make()->label('Buka'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [LessonsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUnits::route('/'),
            'create' => Pages\CreateUnit::route('/create'),
            'edit' => Pages\EditUnit::route('/{record}/edit'),
        ];
    }
}
