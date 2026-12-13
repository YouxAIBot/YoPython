<?php

use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\CurriculumSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Test memakai materi contoh yang tetap (tests/fixtures), bukan materi asli yang bisa terus diedit.
    CurriculumSeeder::$path = base_path('tests/fixtures/curriculum.json');
    $this->seed([RoleSeeder::class, UserSeeder::class, CurriculumSeeder::class]);
});

afterEach(function () {
    CurriculumSeeder::$path = null;
});

function registerPlayer(string $email = 'rina@email.com'): array
{
    $res = test()->postJson('/api/auth/register', [
        'name' => 'Rina', 'email' => $email, 'password' => 'rahasia123', 'daily_target' => 20,
    ])->assertCreated();

    app('auth')->forgetGuards(); // di test, guard menyimpan user lama antar-request

    return ['Authorization' => 'Bearer '.$res->json('token')];
}

/** Jawab semua soal lesson dengan benar (atau salah untuk slug di $wrong). */
function playLesson(array $h, string $slug, array $wrong = []): array
{
    $start = test()->postJson("/api/lessons/$slug/start", [], $h)->assertCreated();
    $id = $start->json('attempt_id');
    foreach ($start->json('questions') as $q) {
        // Kunci tidak ada di respons API, jadi test mengambilnya langsung dari database.
        $key = App\Models\Question::where('slug', $q['id'])->first();
        $isWrong = in_array($q['id'], $wrong, true);
        $body = ['question' => $q['id']];
        if ($q['type'] === 'parsons') {
            $order = array_map('intval', $key->answer);
            $body['order'] = $isWrong ? array_reverse($order) : $order;
        } else {
            $body['choice'] = $isWrong ? ($key->correct_index + 1) % count($q['choices']) : $key->correct_index;
            if ($q['type'] === 'spot_bug') {
                $body['line'] = $key->bug_line;
            }
        }
        test()->postJson("/api/attempts/$id/answer", $body, $h)->assertOk()
            ->assertJsonPath('correct', ! $isWrong);
    }

    return test()->postJson("/api/attempts/$id/finish", [], $h)->assertOk()->json();
}

it('mendaftar, login, dan membaca profil', function () {
    $h = registerPlayer();
    $this->getJson('/api/me', $h)->assertOk()
        ->assertJsonPath('hearts', 5)->assertJsonPath('xp', 0)->assertJsonPath('streak', 0);

    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'salah'])->assertStatus(422);
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'rahasia123'])
        ->assertOk()->assertJsonStructure(['token', 'user']);
});

it('menolak akses tanpa token', function () {
    $this->getJson('/api/curriculum')->assertUnauthorized();
});

it('mengirim kurikulum dengan bentuk yang sama seperti model Flutter', function () {
    $h = registerPlayer();
    $res = $this->getJson('/api/curriculum', $h)->assertOk();

    expect($res->json('current_lesson'))->toBe('u2l1');
    $lessons = $res->json('units.0.lessons');
    expect(collect($lessons)->pluck('status')->all())->toBe(['current', 'locked', 'locked', 'locked']);

    $q1 = $lessons[0]['questions'][0];
    expect($q1)->toMatchArray(['id' => 'u2l1q1', 'type' => 'parsons', 'fixed_top' => ['n = 3'], 'answer_length' => 2]);
    $q3 = $lessons[0]['questions'][2];
    expect($q3['type'])->toBe('spot_bug')
        ->and($q3['code'])->toBe(['harga = 5000', 'total = harga x 3', 'print(total)']);
});

it('tidak pernah mengirim kunci jawaban ke aplikasi (NFR-13)', function () {
    $h = registerPlayer();
    $forbidden = ['answer', 'correct_index', 'bug_line', 'wrong_notes', 'wrong_note', 'correct_note'];
    $curriculum = json_encode($this->getJson('/api/curriculum', $h)->json());
    $start = json_encode($this->postJson('/api/lessons/u2l1/start', [], $h)->json());
    foreach ($forbidden as $key) {
        expect($curriculum)->not->toContain('"'.$key.'"')
            ->and($start)->not->toContain('"'.$key.'"');
    }
});

it('temukan bug harus benar di baris dan perbaikannya', function () {
    $h = registerPlayer();
    $id = $this->postJson('/api/lessons/u2l1/start', [], $h)->json('attempt_id');
    // Perbaikan benar tapi baris salah = salah.
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q3', 'choice' => 0, 'line' => 0], $h)
        ->assertJsonPath('correct', false)
        ->assertJsonPath('solution', ['choice' => 0, 'line' => 1]);
});

it('mengunci lesson yang belum terbuka', function () {
    $h = registerPlayer();
    $this->postJson('/api/lessons/u2l2/start', [], $h)->assertForbidden()->assertJsonPath('code', 'lesson_locked');
});

it('menyelesaikan lesson sempurna: XP, streak, progres, lesson berikutnya terbuka', function () {
    $h = registerPlayer();
    $result = playLesson($h, 'u2l1');

    expect($result['xp_earned'])->toBe(55)   // 5 soal x 10 XP + bonus 5
        ->and($result['perfect'])->toBeTrue()
        ->and($result['user']['streak'])->toBe(1)
        ->and($result['user']['lessons_done'])->toBe(1)
        ->and($result['user']['daily_xp'])->toBe(55)
        ->and($result['user']['lessons_today'])->toBe(1)
        ->and($result['user']['accuracy'])->toBe(100);

    $this->getJson('/api/curriculum', $h)->assertJsonPath('current_lesson', 'u2l2')
        ->assertJsonPath('units.0.lessons.0.status', 'done')
        ->assertJsonPath('units.0.lessons.0.best_correct', 5);
});

it('mengurangi nyawa saat salah dan menyimpan soal untuk latihan', function () {
    $h = registerPlayer();
    $result = playLesson($h, 'u2l1', ['u2l1q1', 'u2l1q4']);

    expect($result['xp_earned'])->toBe(30)   // 3 soal benar x 10 XP, tanpa bonus
        ->and($result['user']['hearts'])->toBe(3)
        ->and($result['user']['next_heart_in'])->toBeGreaterThan(0)
        ->and($result['user']['wrong_to_practice'])->toBe(2);

    $this->getJson('/api/practice', $h)->assertJsonPath('count', 2);
    $start = $this->postJson('/api/practice/start', [], $h)->assertCreated();
    expect(collect($start->json('questions'))->pluck('id')->sort()->values()->all())->toBe(['u2l1q1', 'u2l1q4']);
});

it('memberi penjelasan sesuai pilihan yang salah', function () {
    $h = registerPlayer();
    $id = $this->postJson('/api/lessons/u2l1/start', [], $h)->json('attempt_id');
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q2', 'choice' => 1], $h)
        ->assertJsonPath('correct', false)
        ->assertJsonPath('note', '// adalah pembagian bulat: 10 // 3 hasilnya 3.');
});

it('menolak jawaban ganda dan soal di luar sesi', function () {
    $h = registerPlayer();
    $id = $this->postJson('/api/lessons/u2l1/start', [], $h)->json('attempt_id');
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q2', 'choice' => 0], $h)->assertOk();
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q2', 'choice' => 0], $h)
        ->assertStatus(409)->assertJsonPath('code', 'already_answered');
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l2q1', 'order' => [1, 0]], $h)
        ->assertStatus(422)->assertJsonPath('code', 'question_not_in_attempt');
});

it('tidak boleh mengakses sesi kuis pemain lain', function () {
    $h1 = registerPlayer('a@email.com');
    $h2 = registerPlayer('b@email.com');
    $id = $this->postJson('/api/lessons/u2l1/start', [], $h1)->json('attempt_id');
    app('auth')->forgetGuards();
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q2', 'choice' => 0], $h2)->assertNotFound();
});

it('menolak mulai lesson saat nyawa habis, lalu nyawa terisi lagi seiring waktu', function () {
    $h = registerPlayer();
    $user = User::where('email', 'rina@email.com')->first();
    $user->forceFill(['hearts' => 0, 'hearts_updated_at' => now()])->save();

    $this->postJson('/api/lessons/u2l1/start', [], $h)->assertStatus(409)->assertJsonPath('code', 'no_hearts');

    $this->travel(config('yopython.heart_refill_minutes') + 1)->minutes();
    $this->getJson('/api/me', $h)->assertJsonPath('hearts', 1);
    $this->postJson('/api/lessons/u2l1/start', [], $h)->assertCreated();
});

it('streak naik di hari berikutnya dan reset kalau bolos', function () {
    $h = registerPlayer();
    playLesson($h, 'u2l1');
    $this->travel(1)->days();
    expect(playLesson($h, 'u2l2')['user']['streak'])->toBe(2);
    $this->travel(3)->days();
    app('auth')->forgetGuards();
    $this->getJson('/api/me', $h)->assertJsonPath('streak', 0)->assertJsonPath('best_streak', 2);
});

it('menyusun leaderboard mingguan', function () {
    $h1 = registerPlayer('a@email.com');
    $h2 = registerPlayer('b@email.com');
    playLesson($h1, 'u2l1');
    app('auth')->forgetGuards();
    playLesson($h2, 'u2l1', ['u2l1q3']);

    $res = $this->getJson('/api/leaderboard', $h2)->assertOk();
    expect($res->json('entries.0.xp'))->toBe(55)
        ->and($res->json('me.rank'))->toBe(2)
        ->and($res->json('me.xp'))->toBe(40);
});

it('pemain tidak bisa masuk panel admin, admin bisa', function () {
    registerPlayer();
    $player = User::where('email', 'rina@email.com')->first();
    $this->actingAs($player)->get('/admin')->assertForbidden();

    // Sama seperti `dci`: buat permission Shield, super_admin mendapat semuanya.
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--minimal' => true]);
    $admin = User::where('email', 'admin@admin.com')->first();
    $this->actingAs($admin)->get('/admin/questions')->assertOk();
    $this->actingAs($admin)->get('/admin/questions/create')->assertOk();
    $this->actingAs($admin)->get('/admin/questions/'.App\Models\Question::where('slug', 'u2l1q3')->value('id').'/edit')->assertOk();
    $this->actingAs($admin)->get('/admin/lessons')->assertOk();
    $this->actingAs($admin)->get('/admin/units')->assertOk();
});

it('admin bisa menyimpan soal dari form Filament dan API tetap mengirim angka', function () {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--minimal' => true]);
    $this->actingAs(User::where('email', 'admin@admin.com')->first());

    $lessonId = Lesson::where('slug', 'u2l4')->value('id');
    Livewire\Livewire::test(App\Filament\Admin\Resources\QuestionResource\Pages\CreateQuestion::class)
        ->fillForm([
            'lesson_id' => $lessonId, 'slug' => 'u2l4q1', 'type' => 'parsons', 'sort' => 1,
            'prompt' => 'Susun baris agar menyapa', 'correct_note' => 'Benar.',
            'fixed_top' => 'nama = input()', 'bank' => ['print("Halo " + nama)', 'print(nama'],
            'answer' => ['0'], 'wrong_note' => 'Tutup kurungnya.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire\Livewire::test(App\Filament\Admin\Resources\QuestionResource\Pages\EditQuestion::class, [
        'record' => App\Models\Question::where('slug', 'u2l1q3')->value('id'),
    ])->call('save')->assertHasNoFormErrors();

    $saved = App\Models\Question::where('slug', 'u2l4q1')->first();
    expect(array_map('intval', $saved->answer))->toBe([0])
        ->and(app(App\Services\GameService::class)->questionPayload($saved)['fixed_top'])->toBe(['nama = input()']);
});

it('mengunci login setelah 5 kali gagal', function () {
    registerPlayer();
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'salah'])->assertStatus(422);
    }
    // Password benar pun ditolak selama terkunci.
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'rahasia123'])->assertStatus(429);
    $this->travel(16)->minutes();
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'rahasia123'])->assertOk();
});

it('token login kedaluwarsa setelah 30 hari', function () {
    $h = registerPlayer();
    $this->getJson('/api/me', $h)->assertOk();
    $this->travel(31)->days();
    app('auth')->forgetGuards();
    $this->getJson('/api/me', $h)->assertUnauthorized();
});

it('mengulang lesson yang sudah benar hanya memberi 5 XP per soal', function () {
    $h = registerPlayer();
    playLesson($h, 'u2l1');
    expect(playLesson($h, 'u2l1')['xp_earned'])->toBe(30); // 5 soal x 5 XP + bonus 5
});

it('soal yang salah bisa diulang sekali di akhir sesi dan memberi 5 XP', function () {
    $h = registerPlayer();
    $id = $this->postJson('/api/lessons/u2l1/start', [], $h)->json('attempt_id');
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q2', 'choice' => 1], $h)
        ->assertJsonPath('correct', false)->assertJsonPath('retry_later', true)->assertJsonPath('round', 1);
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q2', 'choice' => 0], $h)
        ->assertJsonPath('correct', true)->assertJsonPath('round', 2)->assertJsonPath('retry_later', false);
    // Putaran ketiga ditolak.
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q2', 'choice' => 0], $h)
        ->assertStatus(409)->assertJsonPath('code', 'already_answered');
    // Soal yang sudah benar di putaran 1 tidak bisa diulang.
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q4', 'choice' => 1], $h)->assertJsonPath('correct', true);
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q4', 'choice' => 1], $h)->assertStatus(409);

    $result = $this->postJson("/api/attempts/$id/finish", [], $h)->json();
    expect($result['xp_earned'])->toBe(15)        // u2l1q4 benar pertama 10 + u2l1q2 ulangan 5
        ->and($result['retried_correct'])->toBe(1)
        ->and($result['completed'])->toBeFalse();  // baru 2 dari 5 soal
});

it('konten berstatus draft tidak tampil dan tidak bisa dimulai', function () {
    $h = registerPlayer();
    App\Models\Question::where('slug', 'u2l1q5')->update(['status' => 'draft']);
    App\Models\Lesson::where('slug', 'u2l2')->update(['status' => 'review']);

    $res = $this->getJson('/api/curriculum', $h)->assertOk();
    $lessons = collect($res->json('units.0.lessons'));
    expect($lessons->pluck('id')->all())->not->toContain('u2l2')
        ->and(collect($lessons->firstWhere('id', 'u2l1')['questions'])->pluck('id')->all())->not->toContain('u2l1q5');

    $start = $this->postJson('/api/lessons/u2l1/start', [], $h)->json('questions');
    expect(count($start))->toBe(4);
    $this->postJson('/api/lessons/u2l2/start', [], $h)->assertNotFound()->assertJsonPath('code', 'lesson_not_found');
});

it('target harian hanya boleh 10, 20, atau 50 XP', function () {
    $h = registerPlayer();
    $this->patchJson('/api/me', ['daily_target' => 50], $h)->assertOk()->assertJsonPath('daily_target', 50);
    $this->patchJson('/api/me', ['daily_target' => 7], $h)->assertStatus(422);
});

it('admin mengelola soal dari dalam level: urutan dan kode dibuat otomatis', function () {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--minimal' => true]);
    $this->actingAs(User::where('email', 'admin@admin.com')->first());

    $unit = App\Models\Unit::where('number', 2)->first();
    $lesson = Lesson::where('slug', 'u2l1')->first();

    // Halaman Topik berisi daftar level, halaman Level berisi daftar soalnya.
    $this->get(App\Filament\Admin\Resources\UnitResource::getUrl('edit', ['record' => $unit]))->assertOk()->assertSee('Level');
    $this->get(App\Filament\Admin\Resources\LessonResource::getUrl('edit', ['record' => $lesson]))->assertOk(); // daftar soal dimuat terpisah (lazy) oleh Livewire, dites di bawah

    // Tambah level baru dari halaman Topik tanpa mengisi nomor dan kode.
    Livewire\Livewire::test(App\Filament\Admin\Resources\UnitResource\RelationManagers\LessonsRelationManager::class, [
        'ownerRecord' => $unit,
        'pageClass' => App\Filament\Admin\Resources\UnitResource\Pages\EditUnit::class,
    ])->callTableAction('create', data: [
        'title' => 'Mengenal boolean', 'status' => 'draft',
        'intro_heading' => 'True dan False', 'intro_body' => 'Nilai ya atau tidak.',
    ])->assertHasNoTableActionErrors();
    $new = Lesson::where('title', 'Mengenal boolean')->first();
    expect($new->number)->toBe(5)->and($new->slug)->toBe('u2l5');

    // Tambah soal dari halaman Level: masuk di urutan terakhir level itu.
    Livewire\Livewire::test(App\Filament\Admin\Resources\LessonResource\RelationManagers\QuestionsRelationManager::class, [
        'ownerRecord' => $lesson,
        'pageClass' => App\Filament\Admin\Resources\LessonResource\Pages\EditLesson::class,
    ])->callTableAction('create', data: [
        'type' => 'output', 'status' => 'draft', 'prompt' => 'Apa outputnya?', 'correct_note' => 'Benar.',
        'code' => 'print(1 + 1)', 'choices' => ['2', '11'], 'correct_index' => 0,
    ])->assertHasNoTableActionErrors();
    $q = App\Models\Question::where('prompt', 'Apa outputnya?')->first();
    expect($q->lesson_id)->toBe($lesson->id)->and($q->sort)->toBe(6)->and($q->slug)->toBe('u2l1q6');
});

it('materi asli valid, dimulai dari Pengenalan, dan bisa dipasang di atas materi lama', function () {
    // Database sudah berisi materi lama (fixture), lalu seeder materi asli dijalankan seperti di laptop.
    CurriculumSeeder::$path = null;
    $this->seed(CurriculumSeeder::class);

    expect(App\Models\Unit::orderBy('number')->pluck('title')->all())->toBe(['Pengenalan', 'Tipe Data', 'Operator dan Input'])
        ->and(Lesson::where('slug', 'u2l1')->first()->unit->title)->toBe('Operator dan Input')
        ->and(Lesson::count())->toBe(9)
        ->and(App\Models\Question::count())->toBe(45);

    foreach (App\Models\Question::all() as $q) {
        if ($q->type === 'parsons') {
            foreach ($q->answer as $i) {
                expect((int) $i)->toBeLessThan(count($q->bank));
            }
        } else {
            expect($q->correct_index)->toBeLessThan(count($q->choices));
        }
    }

    expect(App\Models\Question::where('type', 'output')->whereNotNull('target_output')->count())->toBe(0)
        ->and(App\Models\Question::where('type', '!=', 'output')->whereNotNull('target_output')->count())->toBeGreaterThan(20);

    $h = registerPlayer('baru@email.com');
    $this->getJson('/api/curriculum', $h)->assertJsonPath('current_lesson', 'u1l1')
        ->assertJsonPath('units.0.title', 'Pengenalan');
});

it('mengirim target output di bawah soal, kecuali soal prediksi output', function () {
    App\Models\Question::where('slug', 'u2l1q1')->update(['target_output' => '12']);
    // Walau admin keliru mengisi target di soal prediksi output, server tidak mengirimnya (isinya = kunci jawaban).
    App\Models\Question::where('slug', 'u2l1q4')->update(['target_output' => 'bocoran']);

    $h = registerPlayer();
    $questions = collect($this->postJson('/api/lessons/u2l1/start', [], $h)->assertCreated()->json('questions'))->keyBy('id');

    expect($questions['u2l1q1']['target_output'])->toBe('12')
        ->and($questions['u2l1q4'])->not->toHaveKey('target_output')
        ->and($questions['u2l1q2'])->not->toHaveKey('target_output'); // kosong = tidak dikirim
});

it('mencatat lama menjawab tiap soal (FR-U-33) dan menolak angka yang tidak masuk akal', function () {
    $h = registerPlayer();
    $id = $this->postJson('/api/lessons/u2l1/start', [], $h)->assertCreated()->json('attempt_id');
    $key = App\Models\Question::where('slug', 'u2l1q4')->first();

    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q4', 'choice' => $key->correct_index, 'duration_ms' => -5], $h)
        ->assertStatus(422);
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q4', 'choice' => $key->correct_index, 'duration_ms' => 8450], $h)
        ->assertOk();

    expect(App\Models\QuizAnswer::where('quiz_attempt_id', $id)->value('duration_ms'))->toBe(8450);
});

it('admin mengelola pemain: isi nyawa, reset streak, suspend, dan aktifkan lagi', function () {
    $h = registerPlayer();
    $rina = User::where('email', 'rina@email.com')->first();
    $rina->forceFill(['hearts' => 1, 'streak' => 7])->save();

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--minimal' => true]);
    $this->actingAs(User::where('email', 'admin@admin.com')->first());

    // Halaman Pemain hanya berisi pemain, bukan akun admin.
    $this->get(App\Filament\Admin\Resources\PlayerResource::getUrl())->assertOk();
    $list = Livewire\Livewire::test(App\Filament\Admin\Resources\PlayerResource\Pages\ListPlayers::class)
        ->assertCanSeeTableRecords([$rina])
        ->assertCanNotSeeTableRecords(User::where('email', 'admin@admin.com')->get());

    $list->callTableAction('refill', $rina)->callTableAction('reset_streak', $rina)->callTableAction('suspend', $rina);
    $rina->refresh();
    expect($rina->hearts)->toBe(config('yopython.max_hearts'))
        ->and($rina->streak)->toBe(0)
        ->and($rina->isSuspended())->toBeTrue()
        ->and($rina->tokens()->count())->toBe(0); // aplikasi pemain langsung keluar

    // Akun yang disuspend: token lama mati, login ditolak, tidak muncul di peringkat.
    app('auth')->forgetGuards();
    $this->getJson('/api/me', $h)->assertUnauthorized();
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'rahasia123'])
        ->assertForbidden()->assertJsonPath('code', 'account_suspended');
    $other = registerPlayer('budi@email.com');
    $entries = $this->getJson('/api/leaderboard', $other)->json('entries');
    expect($entries)->toHaveCount(1)->and($entries[0]['is_me'])->toBeTrue(); // hanya Budi, Rina tidak ikut

    // Diaktifkan lagi: bisa login dengan progres yang sama.
    app('auth')->shouldUse('web'); // request API tadi memindah guard aktif ke sanctum
    $this->actingAs(User::where('email', 'admin@admin.com')->first(), 'web');
    Livewire\Livewire::test(App\Filament\Admin\Resources\PlayerResource\Pages\ListPlayers::class)
        ->callTableAction('unsuspend', $rina);
    app('auth')->forgetGuards();
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'rahasia123'])->assertOk();
});

it('admin bisa preview soal beserta kuncinya, termasuk soal draft (FR-A-33)', function () {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--minimal' => true]);
    $this->actingAs(User::where('email', 'admin@admin.com')->first());

    $lesson = Lesson::where('slug', 'u2l1')->first();
    $q = App\Models\Question::where('slug', 'u2l1q4')->first();
    $q->update(['status' => 'draft', 'prompt' => 'Apa output <script>alert(1)</script>?', 'target_output' => 'bocoran']);

    $rm = Livewire\Livewire::test(App\Filament\Admin\Resources\LessonResource\RelationManagers\QuestionsRelationManager::class, [
        'ownerRecord' => $lesson,
        'pageClass' => App\Filament\Admin\Resources\LessonResource\Pages\EditLesson::class,
    ])->mountTableAction('preview', $q);

    $rm->assertSee('Preview u2l1q4')
        ->assertSee('kunci')
        ->assertSee($q->choices[$q->correct_index])
        ->assertSee('Apa output <script>alert(1)</script>?')   // tampil sebagai teks biasa
        ->assertDontSee('<script>alert(1)</script>', false)      // tidak pernah jadi HTML aktif
        ->assertDontSee('bocoran');                              // target output tidak berlaku untuk tebak output

    // Semua jenis soal di materi asli bisa di-preview tanpa error.
    CurriculumSeeder::$path = null;
    $this->seed(CurriculumSeeder::class);
    $game = app(App\Services\GameService::class);
    foreach (App\Models\Question::all() as $each) {
        expect(view('filament.question-preview', $game->preview($each) + ['record' => $each])->render())->toContain(e($each->prompt));
    }
});

it('lupa kata sandi: kode 6 angka lewat email, hangus setelah 5 kali salah (FR-U-05)', function () {
    Illuminate\Support\Facades\Mail::fake();
    $old = registerPlayer();
    $code = null;
    $grab = function (App\Mail\ResetCodeMail $mail) use (&$code) {
        $code = $mail->code;

        return true;
    };

    // Email tidak terdaftar: jawaban sama persis, tapi tidak ada email yang dikirim.
    $unknown = $this->postJson('/api/auth/forgot-password', ['email' => 'siapa@email.com'])->assertOk()->json('message');
    Illuminate\Support\Facades\Mail::assertNothingSent();
    expect($this->postJson('/api/auth/forgot-password', ['email' => 'rina@email.com'])->assertOk()->json('message'))->toBe($unknown);
    Illuminate\Support\Facades\Mail::assertSent(App\Mail\ResetCodeMail::class, $grab);
    expect($code)->toMatch('/^\d{6}$/')
        ->and(Illuminate\Support\Facades\DB::table('password_reset_tokens')->value('token'))->not->toBe($code); // disimpan sebagai hash

    // 5 kali salah: kode hangus, kode yang benar pun tidak berlaku lagi.
    $wrong = $code === '000000' ? '111111' : '000000';
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/auth/reset-password', ['email' => 'rina@email.com', 'code' => $wrong, 'password' => 'barubaru123'])
            ->assertStatus(422)->assertJsonPath('code', 'invalid_code');
    }
    $this->postJson('/api/auth/reset-password', ['email' => 'rina@email.com', 'code' => $code, 'password' => 'barubaru123'])
        ->assertStatus(422);

    // Minta kode baru, pakai yang benar: kata sandi berganti dan token lama dicabut.
    $this->travel(61)->seconds(); // batas umum 10 permintaan/menit ke /auth/* sudah terpakai di atas
    $this->postJson('/api/auth/forgot-password', ['email' => 'rina@email.com'])->assertOk();
    Illuminate\Support\Facades\Mail::assertSent(App\Mail\ResetCodeMail::class, $grab);
    $this->postJson('/api/auth/reset-password', ['email' => 'rina@email.com', 'code' => $code, 'password' => 'barubaru123'])
        ->assertOk();
    app('auth')->forgetGuards();
    $this->getJson('/api/me', $old)->assertUnauthorized();
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'rahasia123'])->assertStatus(422);
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'barubaru123'])->assertOk();

    // Kode sekali pakai, dan permintaan kode dibatasi 3 kali per 15 menit.
    $this->postJson('/api/auth/reset-password', ['email' => 'rina@email.com', 'code' => $code, 'password' => 'lagilagi123'])
        ->assertStatus(422);
    $this->postJson('/api/auth/forgot-password', ['email' => 'rina@email.com'])->assertOk(); // permintaan ke-3
    $this->postJson('/api/auth/forgot-password', ['email' => 'rina@email.com'])->assertStatus(429)
        ->assertJsonPath('code', 'too_many_requests');
});

it('kode lupa kata sandi kedaluwarsa setelah 15 menit', function () {
    Illuminate\Support\Facades\Mail::fake();
    registerPlayer();
    $code = null;
    $this->postJson('/api/auth/forgot-password', ['email' => 'rina@email.com'])->assertOk();
    Illuminate\Support\Facades\Mail::assertSent(App\Mail\ResetCodeMail::class, function ($m) use (&$code) {
        $code = $m->code;

        return true;
    });

    $this->travel(16)->minutes();
    $this->postJson('/api/auth/reset-password', ['email' => 'rina@email.com', 'code' => $code, 'password' => 'barubaru123'])
        ->assertStatus(422)->assertJsonPath('code', 'invalid_code');
});
