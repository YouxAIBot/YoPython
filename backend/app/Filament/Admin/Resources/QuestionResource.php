<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\QuestionResource\Pages;
use App\Filament\Admin\Support\PublishStatus;
use App\Models\Question;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $navigationGroup = 'Materi';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Soal';

    protected static ?string $pluralModelLabel = 'Soal';

    // Soal dikelola dari halaman Lesson supaya rapi; halaman ini tetap ada untuk mencari semua soal.
    protected static bool $shouldRegisterNavigation = false;

    /** Field soal, dipakai di halaman ini dan di daftar soal milik Lesson (DRY). */
    public static function fields(bool $withLesson = true): array
    {
        $isChoice = fn (Get $get) => in_array($get('type'), Question::CHOICE_TYPES, true);
        $isParsons = fn (Get $get) => $get('type') === 'parsons';
        $isWrite = fn (Get $get) => in_array($get('type'), Question::TYPED_TYPES, true);

        return [
            ...($withLesson ? [
                Forms\Components\Select::make('lesson_id')
                    ->label('Lesson')
                    ->relationship('lesson', 'title')
                    ->searchable()->preload()->required(),
            ] : []),
            Forms\Components\Select::make('type')
                ->label('Jenis soal')
                ->options(Question::TYPES)->required()->live(),
            PublishStatus::field(),
            Forms\Components\TextInput::make('slug')
                ->label('Kode')->disabled()->dehydrated(false)->hiddenOn('create')
                ->helperText('Dibuat otomatis, dipakai aplikasi sebagai ID.'),
            Forms\Components\TextInput::make('prompt')
                ->label('Pertanyaan')->required()->columnSpanFull(),
            Forms\Components\Textarea::make('target_output')
                ->label('Target output')->rows(2)->columnSpanFull()
                ->helperText('Hasil yang muncul kalau kodenya benar. Tampil di bawah soal. Wajib untuk soal Tulis kode.')
                ->hidden(fn (Get $get) => $get('type') === 'output')
                ->required($isWrite),
            Forms\Components\Textarea::make('correct_note')
                ->label('Penjelasan saat benar')->required()->columnSpanFull(),

            // Soal pilihan: fill, spot_bug, output
            Forms\Components\Textarea::make('code')
                ->label('Kode')->rows(5)->columnSpanFull()
                ->helperText('Satu baris kode per baris. Soal isian: tulis ___ di bagian kosong.')
                ->visible($isChoice)->required($isChoice),
            Forms\Components\TagsInput::make('choices')
                ->label('Pilihan jawaban')->reorderable()
                ->helperText('Urutan penting: pilihan pertama = indeks 0.')
                ->visible($isChoice)->required($isChoice),
            Forms\Components\TextInput::make('correct_index')
                ->label('Indeks jawaban benar')->numeric()->minValue(0)
                ->visible($isChoice)->required($isChoice),
            Forms\Components\TextInput::make('bug_line')
                ->label('Baris bug (mulai 0)')->numeric()->minValue(0)
                ->visible(fn (Get $get) => $get('type') === 'spot_bug')
                ->required(fn (Get $get) => $get('type') === 'spot_bug'),
            Forms\Components\KeyValue::make('wrong_notes')
                ->label('Penjelasan per pilihan salah')
                ->keyLabel('Indeks pilihan')->valueLabel('Penjelasan')
                ->columnSpanFull()
                ->visible($isChoice),

            // Soal susun kode: parsons
            Forms\Components\Textarea::make('fixed_top')
                ->label('Baris tetap di atas')->rows(3)
                ->helperText('Satu baris kode per baris.')
                ->visible($isParsons),
            Forms\Components\TagsInput::make('bank')
                ->label('Bank baris (termasuk pengecoh)')->reorderable()
                ->visible($isParsons)->required($isParsons),
            Forms\Components\TagsInput::make('answer')
                ->label('Urutan indeks benar')->reorderable()
                ->helperText('Indeks dari bank, contoh: 1 lalu 0')
                ->visible($isParsons)->required($isParsons),
            // Soal tulis kode: write_code
            Forms\Components\Textarea::make('starter_code')
                ->label(fn (Get $get) => $get('type') === 'fix_code' ? 'Kode yang salah (wajib)' : 'Kode awal (opsional)')
                ->rows(4)->columnSpanFull()
                ->helperText(fn (Get $get) => $get('type') === 'fix_code'
                    ? 'Kode yang masih error atau hasilnya salah. Pemain mengetik ulang perbaikannya di editor.'
                    : 'Sudah terisi saat soal dibuka, pemain tinggal melengkapi.')
                ->visible($isWrite)
                ->required(fn (Get $get) => $get('type') === 'fix_code'),
            Forms\Components\Repeater::make('accepted_answers')
                ->label('Jawaban yang diterima')
                ->simple(Forms\Components\Textarea::make('code')->rows(3)->required())
                ->helperText('Spasi, tanda kutip \' atau ", baris kosong, dan komentar tidak berpengaruh. Kode lain otomatis benar kalau hasilnya sama dan instruksi soal diikuti. Tambahkan variasi hanya kalau ada cara yang ikut dianggap benar walau tidak memakai cara yang disebut soal.')
                ->addActionLabel('Tambah jawaban lain')
                ->minItems(1)->defaultItems(1)->columnSpanFull()
                ->visible($isWrite)->required($isWrite),

            Forms\Components\Textarea::make('wrong_note')
                ->label('Penjelasan saat salah')->columnSpanFull()
                ->visible(fn (Get $get) => $isParsons($get) || $isWrite($get))
                ->required(fn (Get $get) => $isParsons($get) || $isWrite($get)),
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
                Tables\Columns\TextColumn::make('slug')->searchable(),
                Tables\Columns\TextColumn::make('lesson.title')->label('Lesson')->sortable(),
                Tables\Columns\TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn (string $state) => Question::TYPES[$state] ?? $state),
                Tables\Columns\TextColumn::make('prompt')->label('Pertanyaan')->limit(40),
                Tables\Columns\TextColumn::make('sort')->label('Urutan')->sortable(),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => Question::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'published' => 'success',
                        'review' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('slug')
            ->filters([
                SelectFilter::make('status')->label('Status')->options(Question::STATUSES),
                SelectFilter::make('lesson')->relationship('lesson', 'title'),
                SelectFilter::make('type')->label('Jenis')->options(Question::TYPES),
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
            'index' => Pages\ListQuestions::route('/'),
            'create' => Pages\CreateQuestion::route('/create'),
            'edit' => Pages\EditQuestion::route('/{record}/edit'),
        ];
    }
}
