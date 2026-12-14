<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Question;
use App\Models\Track;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Mengisi materi dari database/data/curriculum.json (Tahap -> Topik -> Lesson -> Soal).
 * Aman dijalankan berulang: data dicocokkan lewat nomor tahap/topik dan kode (slug) lesson/soal,
 * jadi lesson yang dipindah ke topik lain ikut pindah tanpa membuat duplikat.
 */
class CurriculumSeeder extends Seeder
{
    /** Bisa diganti di test supaya test tidak bergantung pada isi materi asli. */
    public static ?string $path = null;

    public function run(): void
    {
        $data = json_decode(file_get_contents(static::$path ?? database_path('data/curriculum.json')), true);

        // Format lama tanpa tahap ({"units": [...]}) dianggap satu tahap: Beginner 1.
        $tracks = $data['tracks'] ?? [['number' => 1, 'title' => 'Beginner 1', 'description' => 'Dasar Python', 'units' => $data['units']]];

        foreach ($tracks as $t) {
            $track = Track::updateOrCreate(
                ['number' => $t['number']],
                ['title' => $t['title'], 'description' => $t['description'] ?? null, 'status' => 'published'],
            );
            foreach ($t['units'] as $u) {
                $this->seedUnit($track, $u);
            }
        }
    }

    private function seedUnit(Track $track, array $u): void
    {
        $unit = Unit::updateOrCreate(
            ['number' => $u['number']],
            ['track_id' => $track->id, 'title' => $u['title'], 'status' => 'published'],
        );

        foreach ($u['lessons'] as $l) {
            $questions = $l['questions'];
            unset($l['questions']);
            $lesson = Lesson::updateOrCreate(
                ['slug' => $l['slug']],
                $l + ['unit_id' => $unit->id, 'status' => 'published']
            );

            foreach ($questions as $q) {
                Question::updateOrCreate(
                    ['slug' => $q['slug']],
                    $q + ['lesson_id' => $lesson->id, 'status' => 'published']
                );
            }
        }
    }
}
