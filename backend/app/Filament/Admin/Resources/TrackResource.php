<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TrackResource\Pages;
use App\Filament\Admin\Resources\TrackResource\RelationManagers\UnitsRelationManager;
use App\Filament\Admin\Support\PublishStatus;
use App\Models\Track;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Tahap belajar: Beginner 1 (dasar), Beginner 2 (dasar lanjutan), ...
 * Alur admin: Tahap -> buka -> daftar Topik -> buka -> daftar Lesson -> buka -> daftar Soal.
 */
class TrackResource extends Resource
{
    protected static ?string $model = Track::class;

    protected static ?string $slug = 'tahap';

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Materi';

    protected static ?string $modelLabel = 'Tahap';

    protected static ?string $pluralModelLabel = 'Tahap';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')
                ->label('Urutan tahap')
                ->numeric()->minValue(1)->required()
                ->unique(ignoreRecord: true)
                ->default(fn () => (int) Track::max('number') + 1),
            Forms\Components\TextInput::make('title')
                ->label('Nama tahap')->placeholder('contoh: Beginner 2')
                ->required()->maxLength(100),
            Forms\Components\TextInput::make('description')
                ->label('Keterangan singkat')->placeholder('contoh: Dasar lanjutan: percabangan, perulangan, fungsi')
                ->maxLength(255)->columnSpanFull(),
            PublishStatus::field(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Urutan')->sortable(),
                Tables\Columns\TextColumn::make('title')->label('Tahap')->searchable(),
                Tables\Columns\TextColumn::make('description')->label('Keterangan')->limit(60),
                Tables\Columns\TextColumn::make('units_count')->counts('units')->label('Jumlah topik'),
                PublishStatus::column(),
            ])
            ->defaultSort('number')
            ->filters([PublishStatus::filter()])
            ->recordUrl(fn (Track $record) => static::getUrl('edit', ['record' => $record]))
            ->actions([
                Tables\Actions\EditAction::make()->label('Buka'),
                // Tahap yang masih punya topik tidak bisa dihapus (database menolak), jadi tombolnya disembunyikan.
                Tables\Actions\DeleteAction::make()->hidden(fn (Track $record) => $record->units()->exists()),
            ]);
    }

    public static function getRelations(): array
    {
        return [UnitsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTracks::route('/'),
            'create' => Pages\CreateTrack::route('/create'),
            'edit' => Pages\EditTrack::route('/{record}/edit'),
        ];
    }
}
