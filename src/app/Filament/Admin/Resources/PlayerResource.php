<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PlayerResource\Pages;
use App\Models\User;
use App\Services\PlayerAdmin;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar pemain aplikasi (role player). Admin hanya melihat statistik dan menjalankan tindakan,
 * tidak bisa mengubah email/password pemain dari sini.
 */
class PlayerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'pemain';

    protected static ?string $modelLabel = 'Pemain';

    protected static ?string $pluralModelLabel = 'Pemain';

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Pemain';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->role('player');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('xp')->label('XP')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('streak')->suffix(' hari')->sortable(),
                Tables\Columns\TextColumn::make('hearts')->label('Nyawa')->sortable(),
                Tables\Columns\TextColumn::make('accuracy')
                    ->label('Akurasi')
                    ->state(fn (User $r) => $r->answers_total > 0
                        ? round($r->answers_correct * 100 / $r->answers_total).'%'
                        : '-'),
                Tables\Columns\TextColumn::make('last_active_date')->label('Terakhir aktif')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->state(fn (User $r) => $r->isSuspended() ? 'Disuspend' : 'Aktif')
                    ->color(fn (string $state) => $state === 'Aktif' ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('created_at')->label('Daftar')->date('d M Y')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('suspended_at')
                    ->label('Status')
                    ->nullable()
                    ->trueLabel('Disuspend')
                    ->falseLabel('Aktif'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    self::action('refill', 'Isi penuh nyawa', 'heroicon-o-heart', 'success',
                        fn (User $r, PlayerAdmin $admin) => $admin->refillHearts($r))
                        ->visible(fn (User $r) => $r->hearts < config('yopython.max_hearts')),
                    self::action('reset_streak', 'Reset streak', 'heroicon-o-fire', 'warning',
                        fn (User $r, PlayerAdmin $admin) => $admin->resetStreak($r))
                        ->visible(fn (User $r) => $r->streak > 0),
                    self::action('suspend', 'Suspend akun', 'heroicon-o-no-symbol', 'danger',
                        fn (User $r, PlayerAdmin $admin) => $admin->suspend($r))
                        ->modalDescription('Pemain langsung keluar dari aplikasi, tidak bisa login, dan hilang dari peringkat. Progresnya tetap tersimpan.')
                        ->visible(fn (User $r) => ! $r->isSuspended()),
                    self::action('unsuspend', 'Aktifkan lagi', 'heroicon-o-check-circle', 'success',
                        fn (User $r, PlayerAdmin $admin) => $admin->unsuspend($r))
                        ->visible(fn (User $r) => $r->isSuspended()),
                ]),
            ])
            ->bulkActions([]);
    }

    /** Satu pola untuk semua tindakan: minta konfirmasi, jalankan, beri notifikasi. */
    private static function action(string $name, string $label, string $icon, string $color, callable $run): Tables\Actions\Action
    {
        return Tables\Actions\Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation()
            ->modalHeading(fn (User $r) => "{$label}: {$r->name}?")
            ->authorize(fn (User $r) => auth()->user()?->can('update', $r) ?? false)
            ->action(function (User $record) use ($run, $label) {
                app()->call($run, ['r' => $record]);
                Notification::make()->title("{$label}: {$record->name}")->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlayers::route('/'),
        ];
    }
}
