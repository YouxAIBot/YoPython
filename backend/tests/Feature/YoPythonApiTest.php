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

/** Kode pendaftaran terakhir yang dikirim lewat email. */
function registerCode(): string
{
    if (Mail::getFacadeRoot() instanceof Illuminate\Support\Testing\Fakes\MailFake) {
        return Mail::sent(App\Mail\RegisterCodeMail::class)->last()->code;
    }
    preg_match('/\d{6}/', app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getSubject(), $m);

    return $m[0];
}

function registerPlayer(string $email = 'rina@email.com'): array
{
    $id = test()->postJson('/api/auth/register', [
        'name' => 'Rina', 'email' => $email, 'password' => 'rahasia123', 'daily_target' => 20,
    ])->assertAccepted()->json('registration_id');
    $res = test()->postJson('/api/auth/register/verify', ['registration_id' => $id, 'code' => registerCode()])->assertCreated();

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
    $lessons = $res->json('tracks.0.units.0.lessons');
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
        ->assertJsonPath('tracks.0.units.0.lessons.0.status', 'done')
        ->assertJsonPath('tracks.0.units.0.lessons.0.best_correct', 5);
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
    $lessons = collect($res->json('tracks.0.units.0.lessons'));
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

    // Halaman Topik berisi daftar lesson, halaman Lesson berisi daftar soalnya.
    $this->get(App\Filament\Admin\Resources\UnitResource::getUrl('edit', ['record' => $unit]))->assertOk()->assertSee('Lesson');
    $this->get(App\Filament\Admin\Resources\LessonResource::getUrl('edit', ['record' => $lesson]))->assertOk(); // daftar soal dimuat terpisah (lazy) oleh Livewire, dites di bawah

    // Tambah lesson baru dari halaman Topik tanpa mengisi nomor dan kode.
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

    // Jumlah dihitung dari file materi, jadi test tidak perlu diubah setiap ada soal baru.
    $json = json_decode(file_get_contents(database_path('data/curriculum.json')), true);
    $lessons = collect($json['tracks'])->flatMap(fn ($t) => $t['units'])->flatMap(fn ($u) => $u['lessons']);

    expect(App\Models\Unit::orderBy('number')->limit(3)->pluck('title')->all())->toBe(['Pengenalan', 'Variabel', 'Tipe Data'])
        ->and(Lesson::where('slug', 'u2l1')->first()->unit->title)->toBe('Operator')      // lesson lama pindah topik, progres ikut
        ->and(Lesson::count())->toBe($lessons->count())
        ->and(App\Models\Question::count())->toBe($lessons->sum(fn ($l) => count($l['questions'])))
        ->and(Lesson::where('kind', 'exam')->value('slug'))->toBe('b1ujian');

    // Setiap topik ditutup final, dan setiap final/ujian punya minimal 10 soal.
    foreach (App\Models\Unit::with('lessons.questions')->get() as $unit) {
        expect($unit->lessons->where('kind', 'final'))->toHaveCount(1);
    }
    foreach (Lesson::whereIn('kind', ['final', 'exam'])->withCount('questions')->get() as $final) {
        expect($final->questions_count)->toBeGreaterThanOrEqual(10);
    }

    foreach (App\Models\Question::all() as $q) {
        if ($q->isTyped()) {
            expect($q->accepted_answers)->not->toBeEmpty()->and($q->target_output)->toBeString()->not->toBe(''); // '0' juga target yang sah
        } elseif ($q->type === 'parsons') {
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
        ->assertJsonPath('tracks.0.units.0.title', 'Pengenalan');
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
    Illuminate\Support\Facades\Mail::assertNotSent(App\Mail\ResetCodeMail::class);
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

it('materi dikelompokkan per tahap; tahap berikutnya terkunci sampai tahap sebelumnya tamat', function () {
    // Tahap 2 berisi satu topik dengan satu lesson berisi satu soal.
    $track2 = App\Models\Track::create(['number' => 2, 'title' => 'Beginner 2', 'status' => 'published']);
    $unit = App\Models\Unit::create(['track_id' => $track2->id, 'number' => 7, 'title' => 'Percabangan', 'status' => 'published']);
    $lesson = Lesson::create(['unit_id' => $unit->id, 'title' => 'if', 'intro_heading' => 'if', 'intro_body' => '-', 'status' => 'published']);
    App\Models\Question::create(['lesson_id' => $lesson->id, 'type' => 'output', 'prompt' => 'Output?', 'code' => 'print(1)',
        'choices' => ['1', '2'], 'correct_index' => 0, 'correct_note' => 'ok', 'wrong_note' => 'belum', 'status' => 'published']);
    // Tahap draft tidak tampil sama sekali.
    App\Models\Track::create(['number' => 3, 'title' => 'Rahasia', 'status' => 'draft']);

    $h = registerPlayer();
    $res = $this->getJson('/api/curriculum', $h)->assertOk()
        ->assertJsonCount(2, 'tracks')
        ->assertJsonPath('tracks.0.title', 'Beginner 1')
        ->assertJsonPath('tracks.1.title', 'Beginner 2')
        ->assertJsonPath('tracks.1.units.0.lessons.0.status', 'locked');
    $this->postJson("/api/lessons/{$lesson->slug}/start", [], $h)->assertForbidden();

    foreach (['u2l1', 'u2l2', 'u2l3'] as $slug) { // u2l4 di materi contoh belum punya soal
        playLesson($h, $slug);
        $this->travel(61)->seconds(); // batas 30 jawaban per menit
    }
    $this->getJson('/api/curriculum', $h)->assertJsonPath('tracks.1.units.0.lessons.0.status', 'current');
    $this->postJson("/api/lessons/{$lesson->slug}/start", [], $h)->assertCreated();
});

it('admin mengelola tahap: daftar tahap, topik di dalamnya, dan tambah topik baru', function () {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--minimal' => true]);
    $this->actingAs(User::where('email', 'admin@admin.com')->first());
    $track = App\Models\Track::first();

    $this->get(App\Filament\Admin\Resources\TrackResource::getUrl())->assertOk()->assertSee('Beginner 1');
    $this->get(App\Filament\Admin\Resources\TrackResource::getUrl('edit', ['record' => $track]))->assertOk();

    Livewire\Livewire::test(App\Filament\Admin\Resources\TrackResource\RelationManagers\UnitsRelationManager::class, [
        'ownerRecord' => $track,
        'pageClass' => App\Filament\Admin\Resources\TrackResource\Pages\EditTrack::class,
    ])
        ->assertCanSeeTableRecords($track->units)
        ->callTableAction('create', data: ['number' => 9, 'title' => 'Variabel', 'status' => 'draft'])
        ->assertHasNoTableActionErrors();

    expect(App\Models\Unit::where('number', 9)->value('track_id'))->toBe($track->id);
});

/** Final berisi 3 soal pilihan, diletakkan paling depan supaya langsung terbuka. */
function makeFinal(array $attrs = []): Lesson
{
    $unit = App\Models\Unit::first();
    $final = Lesson::create($attrs + ['unit_id' => $unit->id, 'number' => 0, 'title' => 'Final Tipe Data', 'kind' => 'final',
        'intro_heading' => 'Final', 'intro_body' => 'Kerjakan dengan teliti.', 'status' => 'published']);
    foreach ([['print(1 + 1)', ['2', '11'], 0], ['print("1" + "1")', ['2', '11'], 1], ['print(type(1.5))', ["<class 'int'>", "<class 'float'>"], 1]] as [$code, $choices, $key]) {
        App\Models\Question::create(['lesson_id' => $final->id, 'type' => 'output', 'prompt' => 'Apa outputnya?', 'code' => $code,
            'choices' => $choices, 'correct_index' => $key, 'correct_note' => 'Tepat.', 'wrong_notes' => ['Belum tepat.', 'Belum tepat.'],
            'wrong_note' => 'Belum tepat.', 'status' => 'published']);
    }

    return $final;
}

function answerFinal(array $h, int $attemptId, array $questions, array $wrongIds = []): void
{
    foreach ($questions as $q) {
        $key = App\Models\Question::where('slug', $q['id'])->value('correct_index');
        $choice = in_array($q['id'], $wrongIds, true) ? 1 - $key : $key;
        test()->postJson("/api/attempts/$attemptId/answer", ['question' => $q['id'], 'choice' => $choice], $h)
            ->assertOk()
            ->assertJsonPath('hidden', true)
            ->assertJsonMissingPath('correct')     // benar/salah belum dibuka
            ->assertJsonMissingPath('solution');   // kunci jawaban juga belum
    }
}

it('final berwaktu: tanpa nyawa, hasil dibuka di akhir, lulus minimal 80%', function () {
    $final = makeFinal();
    $h = registerPlayer();
    User::where('email', 'rina@email.com')->update(['hearts' => 0]); // final tidak memakai nyawa

    $this->getJson('/api/curriculum', $h)
        ->assertJsonPath('tracks.0.units.0.lessons.0.kind', 'final')
        ->assertJsonPath('tracks.0.units.0.lessons.0.time_limit_seconds', 90)   // 3 soal x 30 detik
        ->assertJsonPath('tracks.0.units.0.lessons.0.pass_percent', 80);

    // Percobaan 1: 2 dari 3 benar (67%) -> belum lulus, pembahasan lengkap ikut dikirim.
    $start = $this->postJson("/api/lessons/{$final->slug}/start", [], $h)->assertCreated()
        ->assertJsonPath('mode', 'final')->assertJsonPath('pass_percent', 80);
    expect($start->json('seconds_left'))->toBeGreaterThan(85)->toBeLessThanOrEqual(90);
    $questions = $start->json('questions');
    answerFinal($h, $start->json('attempt_id'), $questions, [$questions[0]['id']]);
    $this->postJson("/api/attempts/{$start->json('attempt_id')}/answer", ['question' => $questions[1]['id'], 'choice' => 0], $h)
        ->assertStatus(409)->assertJsonPath('code', 'already_answered');

    $result = $this->postJson("/api/attempts/{$start->json('attempt_id')}/finish", [], $h)->assertOk()
        ->assertJsonPath('passed', false)->assertJsonPath('correct', 2)->assertJsonPath('xp_earned', 0)
        ->assertJsonCount(3, 'review')->json();
    expect($result['review'][0]['correct'])->toBeFalse()
        ->and($result['review'][0]['solution'])->toHaveKey('choice')
        ->and(User::where('email', 'rina@email.com')->value('hearts'))->toBe(0);
    $this->getJson('/api/curriculum', $h)->assertJsonPath('tracks.0.units.0.lessons.0.status', 'current');

    // Percobaan 2: semua benar dan cepat -> lulus, 30 XP + 10 bonus cepat, final tamat.
    $start = $this->postJson("/api/lessons/{$final->slug}/start", [], $h)->assertCreated();
    answerFinal($h, $start->json('attempt_id'), $start->json('questions'));
    $this->postJson("/api/attempts/{$start->json('attempt_id')}/finish", [], $h)->assertOk()
        ->assertJsonPath('passed', true)->assertJsonPath('xp_earned', 40);
    $this->getJson('/api/curriculum', $h)->assertJsonPath('tracks.0.units.0.lessons.0.status', 'done');
});

it('final: jawaban setelah waktu habis ditolak server, soal yang kosong dihitung salah', function () {
    $final = makeFinal(['time_limit_seconds' => 60]);
    $h = registerPlayer();
    $start = $this->postJson("/api/lessons/{$final->slug}/start", [], $h)->assertCreated();
    $id = $start->json('attempt_id');
    $first = $start->json('questions.0.id');
    answerFinal($h, $id, [$start->json('questions.0')]);

    $this->travel(66)->seconds();   // 60 detik + 5 detik toleransi sudah lewat
    $this->postJson("/api/attempts/$id/answer", ['question' => $start->json('questions.1.id'), 'choice' => 0], $h)
        ->assertStatus(409)->assertJsonPath('code', 'time_up');

    $this->postJson("/api/attempts/$id/finish", [], $h)->assertOk()
        ->assertJsonPath('time_up', true)->assertJsonPath('passed', false)
        ->assertJsonPath('review.1.answered', false)->assertJsonPath('review.1.correct', false);
});

it('soal Tulis kode: jawaban dirapikan sebelum dibandingkan, kunci tidak ikut dikirim', function () {
    $lesson = Lesson::where('slug', 'u2l1')->first();
    $q = App\Models\Question::create(['lesson_id' => $lesson->id, 'sort' => 0, 'type' => 'write_code',
        'prompt' => 'Cetak salam untuk Budi memakai variabel nama.', 'target_output' => 'Halo, Budi!',
        'starter_code' => 'nama = "Budi"',
        'accepted_answers' => ["nama = \"Budi\"\nprint(f\"Halo, {nama}!\")", "nama = \"Budi\"\nprint(\"Halo, \" + nama + \"!\")"],
        'correct_note' => 'Mantap.', 'wrong_note' => 'Gabungkan teks dengan f-string atau +.', 'status' => 'published']);

    $h = registerPlayer();
    $start = $this->postJson('/api/lessons/u2l1/start', [], $h)->assertCreated();
    $payload = collect($start->json('questions'))->firstWhere('id', $q->slug);
    expect($payload)->toMatchArray(['type' => 'write_code', 'starter' => ['nama = "Budi"'], 'target_output' => 'Halo, Budi!'])
        ->and($payload)->not->toHaveKey('accepted_answers');

    $id = $start->json('attempt_id');
    // Salah (huruf kecil) -> umpan balik + contoh jawaban, soal diulang di akhir sesi.
    $this->postJson("/api/attempts/$id/answer", ['question' => $q->slug, 'code' => "nama = 'Budi'\nprint(f'halo, {nama}!')"], $h)
        ->assertOk()->assertJsonPath('correct', false)
        ->assertJsonPath('note', fn ($note) => str_contains($note, 'huruf besar dan kecil'))   // CodeHints
        ->assertJsonPath('solution.code', "nama = \"Budi\"\nprint(f\"Halo, {nama}!\")");
    // Putaran 2: variasi kedua dengan spasi dan kutip berbeda tetap diterima.
    $this->postJson("/api/attempts/$id/answer", ['question' => $q->slug, 'code' => "nama='Budi'\n\nprint( 'Halo, ' + nama + '!' )  # salam"], $h)
        ->assertOk()->assertJsonPath('correct', true);

    // Kode terlalu panjang ditolak sebelum diproses.
    $this->postJson("/api/attempts/$id/answer", ['question' => 'u2l1q1', 'code' => str_repeat('x', 2001)], $h)->assertStatus(422);
});

it('admin bisa membuat soal Tulis kode dan mem-preview-nya', function () {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--minimal' => true]);
    $this->actingAs(User::where('email', 'admin@admin.com')->first());
    $lesson = Lesson::where('slug', 'u2l1')->first();

    $undoFake = Filament\Forms\Components\Repeater::fake();   // kunci item repeater jadi angka supaya bisa diisi dari test
    $rm = Livewire\Livewire::test(App\Filament\Admin\Resources\LessonResource\RelationManagers\QuestionsRelationManager::class, [
        'ownerRecord' => $lesson,
        'pageClass' => App\Filament\Admin\Resources\LessonResource\Pages\EditLesson::class,
    ]);
    $rm->callTableAction('create', data: [
        'type' => 'write_code', 'status' => 'draft', 'prompt' => 'Cetak Halo',
        'target_output' => 'Halo', 'correct_note' => 'Benar.', 'wrong_note' => 'Pakai print.',
        'accepted_answers' => [['code' => 'print("Halo")'], ['code' => "print('Halo')"]],
    ])->assertHasNoTableActionErrors();

    $q = App\Models\Question::where('type', 'write_code')->firstOrFail();
    expect($q->accepted_answers)->toBe(['print("Halo")', "print('Halo')"]);
    $rm->mountTableAction('preview', $q)->assertSee('Jawaban yang diterima')->assertSee('contoh di aplikasi');
    $undoFake();
});

it('soal Perbaiki kode: kode salah tampil di editor, pemain harus mengetik perbaikannya', function () {
    $lesson = Lesson::where('slug', 'u2l1')->first();
    $q = App\Models\Question::create(['lesson_id' => $lesson->id, 'sort' => 0, 'type' => 'fix_code',
        'prompt' => 'Perbaiki kode ini.', 'target_output' => 'Halo',
        'starter_code' => 'print("Halo"', 'accepted_answers' => ['print("Halo")'],
        'correct_note' => 'Kurungnya ditutup.', 'wrong_note' => 'Tutup kurungnya.', 'status' => 'published']);

    $h = registerPlayer();
    $start = $this->postJson('/api/lessons/u2l1/start', [], $h)->assertCreated();
    $payload = collect($start->json('questions'))->firstWhere('id', $q->slug);
    expect($payload)->toMatchArray(['type' => 'fix_code', 'starter' => ['print("Halo"']]);

    $id = $start->json('attempt_id');
    // Mengirim kode salah apa adanya tetap dinilai salah.
    $this->postJson("/api/attempts/$id/answer", ['question' => $q->slug, 'code' => 'print("Halo"'], $h)
        ->assertOk()->assertJsonPath('correct', false)->assertJsonPath('solution.code', 'print("Halo")');
    $this->postJson("/api/attempts/$id/answer", ['question' => $q->slug, 'code' => "print('Halo')"], $h)
        ->assertOk()->assertJsonPath('correct', true);
});

it('susun kode: baris kembar boleh ditukar, tapi satu baris tidak boleh dipakai dua kali', function () {
    $q = new App\Models\Question([
        'type' => 'parsons',
        'bank' => ['nama = "Ana"', 'print(nama)', 'nama = "Bayu"', 'print(nama)'],
        'answer' => [0, 1, 2, 3],
    ]);
    $game = app(App\Services\GameService::class);

    expect($game->isCorrect($q, ['order' => [0, 1, 2, 3]]))->toBeTrue()
        ->and($game->isCorrect($q, ['order' => [0, 3, 2, 1]]))->toBeTrue()     // dua print(nama) ditukar: isinya sama
        ->and($game->isCorrect($q, ['order' => [2, 1, 0, 3]]))->toBeFalse()    // urutan isi memang beda
        ->and($game->isCorrect($q, ['order' => [0, 1, 2, 1]]))->toBeFalse()    // baris 1 dipakai dua kali
        ->and($game->isCorrect($q, ['order' => [0, 1, 2, 9]]))->toBeFalse()    // nomor baris tidak ada
        ->and($game->isCorrect($q, ['order' => [0, 1, 2]]))->toBeFalse();      // kurang satu baris
});
