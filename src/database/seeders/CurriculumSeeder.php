<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Mengisi materi dari database/data/curriculum.json.
 * Isinya sama dengan lib/data/curriculum.dart di aplikasi Flutter.
 * Aman dijalankan berulang (updateOrCreate berdasarkan number/slug).
 */
class CurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/curriculum.json')), true);

        foreach ($data['units'] as $u) {
            $unit = Unit::updateOrCreate(['number' => $u['number']], ['title' => $u['title'], 'status' => 'published']);

            foreach ($u['lessons'] as $l) {
                $questions = $l['questions'];
                unset($l['questions']);
                $lesson = $unit->lessons()->updateOrCreate(['slug' => $l['slug']], $l + ['status' => 'published']);

                foreach ($questions as $q) {
                    $lesson->questions()->updateOrCreate(['slug' => $q['slug']], $q + ['status' => 'published']);
                }
            }
        }
    }
}
