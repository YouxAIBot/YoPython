<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Tes lompat: pemain yang sudah paham bisa langsung ke unit yang masih terkunci dengan lulus satu tes
 * berisi soal dari SEMUA unit sebelumnya. Lulus membuka unit-unit itu tanpa XP dan tanpa menandainya tamat,
 * jadi XP-nya tetap bisa didapat dengan mengerjakan lesson-nya. Sesi kuisnya sendiri diurus GameService.
 */
class SkipTest
{
    /** Unit terbit yang berada sebelum unit tujuan, berurutan. @return Collection<int, Unit> */
    public function unitsBefore(Unit $target): Collection
    {
        $units = Unit::published()
            ->join('tracks', 'tracks.id', '=', 'units.track_id')
            ->where('tracks.status', 'published')
            ->orderBy('tracks.number')->orderBy('units.number')
            ->select('units.*')->get();
        $position = $units->search(fn (Unit $u) => $u->id === $target->id);

        return $position === false ? collect() : $units->take($position);
    }

    /** Terkunci seluruhnya dan punya isi: hanya unit seperti ini yang bisa dituju. */
    public function canTarget(Unit $unit, array $statuses): bool
    {
        $lessons = $unit->lessons->filter(fn ($l) => isset($statuses[$l->id]));

        return $lessons->isNotEmpty() && $lessons->every(fn ($l) => $statuses[$l->id] === 'locked');
    }

    /**
     * Keterangan tes untuk setiap unit yang bisa dituju, dipakai tombol "Lompat" di Home.
     *
     * @param  Collection<int, Unit>  $units  semua unit berurutan, dengan lessons.questions sudah dimuat
     * @return array<int, array{questions: int, time_limit_seconds: int, pass_percent: int, unit_count: int}>
     */
    public function offers(Collection $units, array $statuses): array
    {
        $offers = [];
        $available = [];
        foreach ($units as $unit) {
            if ($available !== [] && $this->canTarget($unit, $statuses)) {
                $count = array_sum(array_map(fn ($n) => min($n, $this->perUnit(count($available))), $available));
                if ($count > 0) {
                    $offers[$unit->id] = [
                        'questions' => $count,
                        'time_limit_seconds' => $this->timeLimit($count),
                        'pass_percent' => $this->passPercent(),
                        'unit_count' => count($available),
                    ];
                }
            }
            $available[] = $unit->lessons->sum(fn ($l) => $l->questions->count());
        }

        return $offers;
    }

    /**
     * Soal acak dari setiap unit, urut dari unit pertama. Jenis soal digilir supaya setiap unit diuji
     * dengan bentuk yang beragam, termasuk menulis kode.
     *
     * @param  Collection<int, Unit>  $units
     * @return list<int> id soal
     */
    public function pick(Collection $units): array
    {
        $pool = Question::published()
            ->whereHas('lesson', fn ($q) => $q->published()->whereIn('unit_id', $units->pluck('id')))
            ->with('lesson:id,unit_id')->get(['id', 'type', 'lesson_id'])
            ->groupBy('lesson.unit_id');

        $ids = [];
        foreach ($units as $unit) {
            $byType = ($pool[$unit->id] ?? collect())->shuffle()->groupBy('type')->shuffle()->values();
            for ($n = 0, $row = 0; $n < $this->perUnit($units->count()) && $byType->contains(fn ($g) => $g->has($row)); $row++) {
                foreach ($byType as $group) {
                    if ($group->has($row) && $n < $this->perUnit($units->count())) {
                        $ids[] = $group[$row]->id;
                        $n++;
                    }
                }
            }
        }

        return $ids;
    }

    /** Lulus: buka semua unit sebelum tujuan. Lesson pertama unit tujuan otomatis menjadi lesson berikutnya. */
    public function unlock(User $user, Unit $target): void
    {
        $user->skippedUnits()->syncWithoutDetaching($this->unitsBefore($target)->pluck('id'));
    }

    public function timeLimit(int $questions): int
    {
        return $questions * config('yopython.skip_seconds_per_question');
    }

    public function passPercent(): int
    {
        return config('yopython.skip_pass_percent');
    }

    /** Lompat dekat tetap minimal skip_min_questions soal, supaya tidak bisa lulus karena beruntung. */
    private function perUnit(int $units): int
    {
        return max(config('yopython.skip_questions_per_unit'), (int) ceil(config('yopython.skip_min_questions') / $units));
    }
}
