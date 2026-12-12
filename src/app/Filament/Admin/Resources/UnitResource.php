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
 * Topik (di PRD disebut Unit), contoh: "Tipe Data". Isinya Level 1, 2, 3, ...
 * Alur admin: Topik -> buka -> daftar Level -> buka -> daftar Soal milik level itu.
 */
class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Materi';

    protected static ?string $modelLabel = 'Topik';

    protected static ?string $pluralModelLabel = 'Topik';

    protected static ?string $navigationLabel = 'Topik & Level';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')
                ->label('Urutan topik')
                ->numeric()->minValue(1)->required()
                ->unique(ignoreRecord: true)
                ->default(fn () => (int) Unit::max('number') + 1),
            Forms\Components\TextInput::make('title')
                ->label('Nama topik')->placeholder('contoh: Tipe Data')
                ->required()->maxLength(255),
            PublishStatus::field(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Urutan')->sortable(),
                Tables\Columns\TextColumn::make('title')->label('Topik')->searchable(),
                Tables\Columns\TextColumn::make('lessons_count')->counts('lessons')->label('Jumlah level'),
                PublishStatus::column(),
            ])
            ->defaultSort('number')
            ->filters([PublishStatus::filter()])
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
