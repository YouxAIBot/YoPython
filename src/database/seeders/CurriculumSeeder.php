<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Question;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Mengisi materi dari database/data/curriculum.json (Topik -> Level -> Soal).
 * Aman dijalankan berulang: data dicocokkan lewat nomor topik dan kode (slug) level/soal,
 * jadi level yang dipindah ke topik lain ikut pindah tanpa membuat duplikat.
 */
class CurriculumSeeder extends Seeder
{
    /** Bisa diganti di test supaya test tidak bergantung pada isi materi asli. */
    public static ?string $path = null;

    public function run(): void
    {
        $data = json_decode(file_get_contents(static::$path ?? database_path('data/curriculum.json')), true);

        foreach ($data['units'] as $u) {
            $unit = Unit::updateOrCreate(['number' => $u['number']], ['title' => $u['title'], 'status' => 'published']);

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
}
