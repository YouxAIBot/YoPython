<?php

// Test untuk celah yang ditemukan 22 Desember 2026 (docs/STATUS.md, K-01 s.d. K-07).

use App\Models\Lesson;
use App\Models\Question;
use App\Models\User;
use App\Services\GameService;
use Database\Seeders\CurriculumSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    CurriculumSeeder::$path = base_path('tests/fixtures/curriculum.json');
    $this->seed([RoleSeeder::class, UserSeeder::class, CurriculumSeeder::class]);
    $this->game = app(GameService::class);
});

afterEach(function () {
    CurriculumSeeder::$path = null;
});

/** Kunci jawaban satu soal pilihan/susun kode, atau jawaban yang pasti salah. */
function kunci(Question $q, bool $benar = true): array
{
    if ($q->type === 'parsons') {
        return ['order' => $benar ? $q->answer : array_reverse($q->answer)];
    }

    return array_filter([
        'choice' => $benar ? $q->correct_index : ($q->correct_index + 1) % count($q->choices),
        'line' => $q->bug_line,
    ], fn ($v) => $v !== null);
}

/** Mainkan satu lesson sampai selesai langsung lewat GameService. */
function mainkan(User $user, Lesson $lesson, bool $benar = true): array
{
    $game = app(GameService::class);
    $attempt = $game->startLesson($user->fresh(), $lesson->fresh());
    foreach ($attempt->question_ids as $id) {
        $q = Question::find($id);
        $game->answer($user->fresh(), $attempt, $q, kunci($q, $benar));
    }

    return $game->finish($user->fresh(), $attempt);
}

// ------------------------------------------------------------------ K-01

it('K-01: halaman panel admin hanya untuk yang punya izin', function (string $email, int $status) {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--minimal' => true]);
    $this->actingAs(User::where('email', $email)->first());

    // Diambil dari panel, jadi halaman baru yang lupa diberi policy langsung ketahuan.
    $resources = Filament::getPanel('admin')->getResources();
    expect(count($resources))->toBeGreaterThanOrEqual(7);
    foreach ($resources as $resource) {
        $url = $resource::getUrl('index', panel: 'admin');
        expect($this->get($url)->status())->toBe($status, $url);
    }
    expect($this->get('/admin/tahap/create')->status())->toBe($status);
})->with(['role user tanpa izin' => ['user@admin.com', 403], 'super admin' => ['admin@admin.com', 200]]);

// ------------------------------------------------------------------ K-02

it('K-02: akun panel bawaan tidak memakai kata sandi yang tertulis di kode', function () {
    foreach (['admin@admin.com', 'user@admin.com'] as $email) {
        expect(Hash::check('password', User::where('email', $email)->first()->password))->toBeFalse();
    }
    // Menjalankan seeder lagi tidak mengganti kata sandi yang sudah dipakai.
    $before = User::where('email', 'admin@admin.com')->value('password');
    $this->seed(UserSeeder::class);
    expect(User::where('email', 'admin@admin.com')->value('password'))->toBe($before);
});

// ------------------------------------------------------------------ K-03

it('K-03: XP penuh final hanya untuk lulus pertama', function (string $kind, int $first) {
    $user = User::factory()->create();
    $final = $this->game->orderedLessons()->first();
    $final->update(['kind' => $kind]);

    expect(mainkan($user, $final, benar: false)['xp_earned'])->toBe(0)      // gagal dulu tidak menghanguskan XP lulus
        ->and(mainkan($user, $final)['xp_earned'])->toBe($first)
        ->and(mainkan($user, $final)['xp_earned'])->toBe(config('yopython.xp_repeat_correct'))
        ->and(mainkan($user, $final)['xp_earned'])->toBe(config('yopython.xp_repeat_correct'));
})->with([['final', 40], ['exam', 80]]);

// ------------------------------------------------------------------ K-04

it('K-04: seeder tidak menimpa editan admin, tapi tetap memperbarui yang belum diedit', function () {
    [$edited, $draft, $clean] = Question::orderBy('id')->limit(3)->get()->all();
    $edited->update(['prompt' => 'DIEDIT ADMIN']);
    $draft->update(['status' => 'draft']);

    // Materi versi baru: semua pertanyaan di JSON berubah.
    $json = json_decode(file_get_contents(CurriculumSeeder::$path), true);
    foreach (['units'] as $k) {
        foreach ($json[$k] ?? $json['tracks'][0][$k] as $ui => $u) {
            foreach ($u['lessons'] as $li => $l) {
                foreach ($l['questions'] as $qi => $q) {
                    $q['prompt'] .= ' (baru)';
                    if (isset($json[$k])) {
                        $json[$k][$ui]['lessons'][$li]['questions'][$qi] = $q;
                    } else {
                        $json['tracks'][0][$k][$ui]['lessons'][$li]['questions'][$qi] = $q;
                    }
                }
            }
        }
    }
    $path = tempnam(sys_get_temp_dir(), 'cur');
    file_put_contents($path, json_encode($json));
    CurriculumSeeder::$path = $path;

    foreach ([1, 2] as $_) {   // dijalankan dua kali: hasilnya harus tetap sama
        $this->seed(CurriculumSeeder::class);
        expect($edited->fresh()->prompt)->toBe('DIEDIT ADMIN')
            ->and($draft->fresh()->status)->toBe('draft')
            ->and($clean->fresh()->prompt)->toEndWith('(baru)');
    }

    // Menimpa hanya kalau diminta.
    CurriculumSeeder::$overwrite = true;
    $this->seed(CurriculumSeeder::class);
    CurriculumSeeder::$overwrite = false;
    expect($edited->fresh()->prompt)->toEndWith('(baru)')->and($draft->fresh()->status)->toBe('published');
    unlink($path);
});

it('K-04: data lama yang belum punya sidik: yang sama diadopsi, yang berbeda dibiarkan', function () {
    [$edited, $clean] = Question::orderBy('id')->limit(2)->get()->all();
    foreach (['tracks', 'units', 'lessons', 'questions'] as $t) {
        DB::table($t)->update(['seed_hash' => null]);   // keadaan database laptop sebelum perbaikan ini
    }
    DB::table('questions')->where('id', $edited->id)->update(['prompt' => 'DIEDIT ADMIN']);

    $this->seed(CurriculumSeeder::class);
    expect($edited->fresh()->prompt)->toBe('DIEDIT ADMIN')
        ->and($edited->fresh()->seed_hash)->toBeNull()
        ->and($clean->fresh()->seed_hash)->not->toBeNull()
        ->and(Question::whereNull('seed_hash')->count())->toBe(1);
});

// ------------------------------------------------------------------ K-05

it('K-05: streak hanya naik kalau lesson tamat', function () {
    $user = User::factory()->create();
    $lesson = $this->game->orderedLessons()->first();

    // Satu jawaban lalu keluar: XP tersimpan, streak tidak naik.
    $attempt = $this->game->startLesson($user->fresh(), $lesson);
    $q = Question::find($attempt->question_ids[0]);
    $this->game->answer($user->fresh(), $attempt, $q, kunci($q));
    expect($this->game->finish($user->fresh(), $attempt)['xp_earned'])->toBe(10)
        ->and($user->fresh()->streak)->toBe(0);

    mainkan($user, $lesson);
    expect($user->fresh()->streak)->toBe(1);
});

it('K-05: final yang tidak lulus dan latihan tidak menaikkan streak', function () {
    $user = User::factory()->create();
    $final = $this->game->orderedLessons()->first();
    $final->update(['kind' => 'final']);
    mainkan($user, $final, benar: false);
    expect($user->fresh()->streak)->toBe(0);

    $attempt = $this->game->startPractice($user->fresh());
    foreach ($attempt->question_ids as $id) {
        $this->game->answer($user->fresh(), $attempt, Question::find($id), kunci(Question::find($id)));
    }
    $this->game->finish($user->fresh(), $attempt);
    expect($user->fresh()->streak)->toBe(0);

    mainkan($user, $final);
    expect($user->fresh()->streak)->toBe(1);
});

// ------------------------------------------------------------------ K-06

it('K-06: mengulang lesson yang sudah tamat tidak memakai nyawa', function () {
    $user = User::factory()->create();
    $lesson = $this->game->orderedLessons()->first();
    $h = ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken];

    $this->postJson("/api/lessons/{$lesson->slug}/start", [], $h)->assertCreated()->assertJsonPath('uses_hearts', true);
    mainkan($user, $lesson);
    $user->forceFill(['hearts' => 0, 'hearts_updated_at' => now()])->save();

    $start = $this->postJson("/api/lessons/{$lesson->slug}/start", [], $h)->assertCreated()->assertJsonPath('uses_hearts', false);
    foreach ($start->json('questions') as $i => $q) {
        $key = Question::where('slug', $q['id'])->first();
        $this->postJson("/api/attempts/{$start->json('attempt_id')}/answer", ['question' => $q['id']] + kunci($key, $i > 0), $h)
            ->assertOk()->assertJsonPath('correct', $i > 0)->assertJsonPath('hearts', 0);
    }

    // Lesson yang belum tamat tetap butuh nyawa.
    app('auth')->forgetGuards();   // di test, guard menyimpan data pemain dari request pertama
    $next = $this->game->orderedLessons()->firstWhere('slug', '!=', $lesson->slug);
    $this->postJson("/api/lessons/{$next->slug}/start", [], $h)->assertStatus(409)->assertJsonPath('code', 'no_hearts');
});

// ------------------------------------------------------------------ K-07

it('K-07: penjelasan salah menyebut kesalahan yang dibuat pemain', function (array $soal, string $given, string $harus) {
    $q = new Question(['type' => 'write_code', 'wrong_note' => 'CATATAN SOAL', 'correct_note' => 'ok'] + $soal);
    expect($this->game->isCorrect($q, ['code' => $given]))->toBeFalse()
        ->and(App\Services\CodeHints::for($given, $q))->toContain($harus);
})->with(function () {
    $hobi = ['target_output' => 'membaca', 'accepted_answers' => ["hobi = \"membaca\"\nprint(hobi)"]];
    $uang = ['target_output' => '7500', 'accepted_answers' => ["uang = 10000\nuang = uang - 2500\nprint(uang)", "uang = 10000\nuang -= 2500\nprint(uang)"]];
    $if = ['target_output' => 'besar', 'accepted_answers' => ["x = 9\nif x == 9:\n    print(\"besar\")"]];

    return [
        'laporan 14 Des: langsung cetak' => [$hobi, 'print("membaca")', 'sudah sama dengan target'],
        'laporan 14 Des: lupa kutip' => [$hobi, "hobi = membaca\nprint(hobi)", 'tanda kutip'],
        'laporan 14 Des: = -=' => [$uang, "uang = 10000\nuang = uang -= 2500\nprint (uang)", '-='],
        'kutip tidak ditutup' => [$hobi, "hobi = \"membaca\nprint(hobi)", 'Baris 1'],
        'kurung tidak ditutup' => [$hobi, "hobi = \"membaca\"\nprint(hobi", 'kurung'],
        'kurung kelebihan' => [$hobi, "hobi = \"membaca\"\nprint(hobi))", 'kurung'],
        'Print huruf besar' => [$hobi, "hobi = \"membaca\"\nPrint(hobi)", 'print'],
        'nama variabel huruf besar' => [$hobi, "Hobi = \"membaca\"\nprint(hobi)", 'huruf besar'],
        'lupa titik dua' => [$if, "x = 9\nif x == 9\n    print(\"besar\")", 'titik dua'],
        '= di dalam if' => [$if, "x = 9\nif x = 9:\n    print(\"besar\")", '=='],
        'lupa menjorok' => [$if, "x = 9\nif x == 9:\nprint(\"besar\")", 'menjorok'],
        'tidak dikenali: pakai catatan soal' => [$hobi, "hobi = \"menulis\"\nprint(hobi)", 'CATATAN SOAL'],
    ];
});

it('K-07: tidak pernah menuduh jawaban yang benar, untuk semua soal ketik di materi asli', function () {
    CurriculumSeeder::$path = null;
    $this->seed(CurriculumSeeder::class);
    $typed = Question::whereIn('type', Question::TYPED_TYPES)->get();
    expect($typed->count())->toBeGreaterThan(100);

    foreach ($typed as $q) {
        foreach ($q->accepted_answers as $a) {
            expect(App\Services\CodeHints::syntax($a))->toBeNull("{$q->slug}: $a");
        }
    }
});

it('kutip yang belum ditutup dinilai salah, bukan dilengkapi diam-diam', function () {
    expect(App\Services\CodeNormalizer::matches('x = "a', ['x = "a"']))->toBeFalse()
        ->and(App\Services\CodeNormalizer::matches("x = 'a'", ['x = "a"']))->toBeTrue();
});

it('K-07: kesalahan umum yang disisipkan ke semua soal ketik asli dinilai salah dan dijelaskan', function () {
    CurriculumSeeder::$path = null;
    $this->seed(CurriculumSeeder::class);
    $rusak = [
        'kurung' => fn ($c) => str_ends_with(trim($c), ')') ? substr(trim($c), 0, -1) : $c,
        'Print' => fn ($c) => preg_replace('/\bprint\(/', 'Print(', $c, 1),
        'kutip' => fn ($c) => preg_replace('/"([^"\n]*)"/', '"$1', $c, 1),
        'titik dua' => fn ($c) => preg_replace('/^(\s*(?:if|for|while|def|else|elif|try)\b.*):$/m', '$1', $c, 1),
    ];
    $jumlah = array_fill_keys(array_keys($rusak), 0);
    foreach (Question::whereIn('type', Question::TYPED_TYPES)->get() as $q) {
        foreach ($q->accepted_answers as $a) {
            foreach ($rusak as $nama => $buat) {
                $given = $buat($a);
                if ($given === $a) {
                    continue;
                }
                $jumlah[$nama]++;
                expect($this->game->isCorrect($q, ['code' => $given]))->toBeFalse("{$q->slug} $nama: $given")
                    ->and(App\Services\CodeHints::syntax($given))->not->toBeNull("{$q->slug} $nama: $given");
            }
        }
    }
    foreach ($jumlah as $nama => $n) {
        expect($n)->toBeGreaterThan(20, $nama);
    }
});

// ------------------------------------------------------------------ Email kode lupa kata sandi

it('email kode dikirim setelah server menjawab, jadi lamanya tidak membocorkan email terdaftar', function () {
    Mail::fake();
    User::factory()->create(['email' => 'rina@email.com']);
    $terkirimSaatMenjawab = null;
    Event::listen(Illuminate\Foundation\Http\Events\RequestHandled::class, function () use (&$terkirimSaatMenjawab) {
        $terkirimSaatMenjawab = Mail::sent(App\Mail\ResetCodeMail::class)->count();
    });

    $this->postJson('/api/auth/forgot-password', ['email' => 'rina@email.com'])->assertOk();
    expect($terkirimSaatMenjawab)->toBe(0);
    Mail::assertSent(App\Mail\ResetCodeMail::class, 1);
});

it('server email gagal: jawaban tetap sama, kesalahan dicatat tanpa kode', function () {
    User::factory()->create(['email' => 'rina@email.com']);
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);   // tidak ada server di sini
    Log::spy();

    // Email tak terdaftar diminta dulu: di test, tugas "setelah menjawab" ikut diulang di request berikutnya.
    $takTerdaftar = $this->postJson('/api/auth/forgot-password', ['email' => 'siapa@email.com'])->assertOk()->json();
    expect($this->postJson('/api/auth/forgot-password', ['email' => 'rina@email.com'])->assertOk()->json())->toBe($takTerdaftar);
    Log::shouldHaveReceived('error')->once()->withArgs(fn ($pesan, $data) => str_contains($pesan, 'gagal dikirim')
        && ! preg_match('/\b\d{6}\b/', json_encode($data)));
});

// ------------------------------------------------------------------ Domain email saat daftar

it('daftar: domain yang tidak bisa menerima email ditolak', function (array|false $mx, bool $boleh, bool $dnsSehat = true) {
    App\Rules\ReceivesEmail::$resolver = fn (string $domain) => match ($domain) {
        'blabla.com' => $mx,
        'gmail.com' => $dnsSehat ? [['target' => 'mx.gmail.com']] : [],   // domain pembanding
    };
    $res = $this->postJson('/api/auth/register', ['name' => 'Rina', 'email' => 'rina@BlaBla.com', 'password' => 'rahasia123']);

    if ($boleh) {
        $res->assertAccepted();
    } else {
        $res->assertStatus(422)->assertJsonPath('errors.email.0', 'Domain blabla.com tidak bisa menerima email. Cek lagi penulisannya.');
        expect(User::where('email', 'like', '%blabla%')->exists())->toBeFalse();
    }
})->with([
    'punya server email' => [[['target' => 'mx.blabla.com']], true],
    'tidak ada server email' => [[], false],
    'menyatakan tidak menerima email (null MX)' => [[['target' => '.']], false],
    'null MX versi PHP' => [[['target' => '']], false],
    'DNS tidak terjangkau (laptop tanpa internet)' => [false, true],
    'DNS menjawab kosong untuk semua domain, termasuk Gmail' => [[], true, false],
]);

it('daftar: DNS tidak ditanya kalau bentuk emailnya sudah salah atau sudah terdaftar', function () {
    App\Rules\ReceivesEmail::$resolver = fn () => throw new Exception('DNS tidak boleh dipanggil');
    foreach (['bukan-email', 'admin@admin.com'] as $email) {
        $this->postJson('/api/auth/register', ['name' => 'Rina', 'email' => $email, 'password' => 'rahasia123'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
    }
});
