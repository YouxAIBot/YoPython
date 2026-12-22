<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Question;
use App\Models\Track;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Mengisi materi dari database/data/curriculum.json (Tahap -> Topik -> Lesson -> Soal).
 * Aman dijalankan berulang: data dicocokkan lewat nomor tahap/topik dan kode (slug) lesson/soal,
 * jadi lesson yang dipindah ke topik lain ikut pindah tanpa membuat duplikat.
 *
 * Materi yang sudah diedit admin di panel TIDAK ditimpa (kolom seed_hash). Untuk menimpanya:
 * SEED_OVERWRITE=1 php artisan db:seed --class=CurriculumSeeder --force
 */
class CurriculumSeeder extends Seeder
{
    /** Bisa diganti di test supaya test tidak bergantung pada isi materi asli. */
    public static ?string $path = null;

    public static bool $overwrite = false;

    /** @var list<string> materi editan admin yang dilewati */
    private array $kept = [];

    public function run(): void
    {
        $data = json_decode(file_get_contents(static::$path ?? database_path('data/curriculum.json')), true);

        // Format lama tanpa tahap ({"units": [...]}) dianggap satu tahap: Beginner 1.
        $tracks = $data['tracks'] ?? [['number' => 1, 'title' => 'Beginner 1', 'description' => 'Dasar Python', 'units' => $data['units']]];

        foreach ($tracks as $t) {
            $track = $this->put(Track::class, ['number' => $t['number']], ['title' => $t['title'], 'description' => $t['description'] ?? null, 'status' => 'published']);
            foreach ($t['units'] as $u) {
                $this->seedUnit($track, $u);
            }
        }

        if ($this->kept !== []) {
            $this->command?->warn(count($this->kept).' materi sudah diedit admin, jadi tidak ditimpa: '
                .implode(', ', array_slice($this->kept, 0, 20)).(count($this->kept) > 20 ? ', ...' : ''));
        }
    }

    /**
     * Buat atau perbarui satu baris materi, kecuali isinya sudah diedit admin sejak seeder terakhir.
     *
     * @param  class-string<Model>  $class
     */
    private function put(string $class, array $key, array $values): Model
    {
        $row = $class::firstOrNew($key);
        $before = $row->exists ? $this->fingerprint($row) : null;
        $stored = $row->seed_hash;
        $row->fill($values);

        if ($before !== null && $before !== $stored && $before !== $this->fingerprint($row)
            && ! self::$overwrite && getenv('SEED_OVERWRITE') !== '1') {
            $this->kept[] = class_basename($class).' '.implode('', $key);

            return $row->refresh();   // buang isian di atas, pakai versi admin
        }

        $row->save();
        if ($row->wasRecentlyCreated) {
            $row->refresh();   // ambil nilai bawaan kolom
        }
        $row->forceFill(['seed_hash' => $this->fingerprint($row)])->save();

        return $row;
    }

    /** Sidik isi satu baris. Angka/teks angka, kosong/null, dan jenis ganti baris dianggap sama. */
    private function fingerprint(Model $row): string
    {
        $clean = function ($v) use (&$clean) {
            if (is_array($v)) {
                $v = array_filter(array_map($clean, $v), fn ($x) => $x !== null);
                ksort($v);

                return $v;
            }

            return $v === null || $v === '' ? null : str_replace("\r\n", "\n", (string) $v);
        };

        return md5(json_encode($clean(Arr::except($row->attributesToArray(), ['id', 'seed_hash', 'created_at', 'updated_at']))));
    }

    private function seedUnit(Track $track, array $u): void
    {
        $unit = $this->put(Unit::class, ['number' => $u['number']],
            ['track_id' => $track->id, 'title' => $u['title'], 'status' => 'published']);

        foreach ($u['lessons'] as $l) {
            $questions = $l['questions'];
            unset($l['questions']);
            $lesson = $this->put(Lesson::class, ['slug' => $l['slug']],
                $l + ['unit_id' => $unit->id, 'status' => 'published']);

            foreach ($questions as $q) {
                $this->put(Question::class, ['slug' => $q['slug']],
                    $q + ['lesson_id' => $lesson->id, 'status' => 'published']);
            }
        }
    }
}
