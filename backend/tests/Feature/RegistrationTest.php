<?php

// Pendaftaran dua langkah: data diri, lalu kode 6 angka dari email (K-14).

use App\Mail\RegisterCodeMail;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Mail::fake();
});

function daftar(array $ubah = [])
{
    return test()->postJson('/api/auth/register', $ubah + ['name' => 'Rina', 'email' => 'rina@email.com', 'password' => 'rahasia123', 'daily_target' => 50]);
}

function kodeTerakhir(): string
{
    return Mail::sent(RegisterCodeMail::class)->last()->code;
}

function verifikasi(string $id, string $code)
{
    return test()->postJson('/api/auth/register/verify', ['registration_id' => $id, 'code' => $code]);
}

function kodeSalah(): string
{
    return kodeTerakhir() === '000000' ? '111111' : '000000';
}

it('akun baru dibuat hanya setelah kode dari email benar', function () {
    $res = daftar(['email' => 'Rina@Email.com'])->assertAccepted()->assertJsonMissingPath('token')
        ->assertJsonPath('email', 'rina@email.com')->assertJsonPath('resend_in', 60);
    Mail::assertSent(RegisterCodeMail::class, fn ($m) => $m->hasTo('rina@email.com'));
    expect(User::count())->toBe(0)->and($res->getContent())->not->toContain(kodeTerakhir());   // kode tidak bocor lewat API

    $id = $res->json('registration_id');
    verifikasi($id, kodeSalah())->assertStatus(422)->assertJsonPath('code', 'invalid_code')->assertJsonPath('message', 'Kode salah. Sisa 4 percobaan.');
    expect(User::count())->toBe(0);

    $masuk = verifikasi($id, kodeTerakhir())->assertCreated()->assertJsonPath('user.daily_target', 50)->json();
    $user = User::first();
    expect($user->email_verified_at)->not->toBeNull()->and($user->hasRole('player'))->toBeTrue();
    $this->getJson('/api/me', ['Authorization' => 'Bearer '.$masuk['token']])->assertOk()->assertJsonPath('name', 'Rina');
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'rahasia123'])->assertOk();

    verifikasi($id, kodeTerakhir())->assertStatus(422)->assertJsonPath('code', 'registration_expired');   // sekali pakai
});

it('kode pendaftaran hangus setelah 5 kali salah, kode benar pun ditolak', function () {
    $id = daftar()->json('registration_id');
    foreach (range(1, 4) as $_) {
        verifikasi($id, kodeSalah())->assertJsonPath('code', 'invalid_code');
    }
    verifikasi($id, kodeSalah())->assertJsonPath('code', 'registration_expired');
    verifikasi($id, kodeTerakhir())->assertStatus(422)->assertJsonPath('code', 'registration_expired');
    expect(User::count())->toBe(0);
});

it('kode pendaftaran kedaluwarsa setelah 15 menit', function () {
    $id = daftar()->json('registration_id');
    $this->travel(16)->minutes();
    verifikasi($id, kodeTerakhir())->assertStatus(422)->assertJsonPath('code', 'registration_expired');
});

it('kirim ulang: jeda 60 detik, kode lama tidak berlaku, dan jumlahnya dibatasi', function () {
    $id = daftar()->json('registration_id');
    $lama = kodeTerakhir();
    $ulang = fn () => $this->postJson('/api/auth/register/resend', ['registration_id' => $id]);

    $ulang()->assertStatus(429)->assertJsonPath('code', 'too_many_requests');
    $this->travel(61)->seconds();
    $ulang()->assertOk()->assertJsonPath('registration_id', $id);
    if ($lama !== kodeTerakhir()) {
        verifikasi($id, $lama)->assertJsonPath('code', 'invalid_code');
    }
    foreach (range(3, 5) as $_) {
        $this->travel(61)->seconds();
        $ulang()->assertOk();
    }
    $this->travel(61)->seconds();
    $ulang()->assertStatus(429);   // pengiriman ke-6 dalam 15 menit
    verifikasi($id, kodeTerakhir())->assertCreated();
});

it('mendaftarkan email orang lain tidak bisa mengambil atau mengunci akunnya', function () {
    $penyerang = daftar(['name' => 'Penyerang', 'password' => 'punyapenyerang'])->json('registration_id');
    $pemilik = daftar(['name' => 'Rina', 'password' => 'punyarina123'])->assertAccepted()->json('registration_id');

    verifikasi($pemilik, kodeTerakhir())->assertCreated();
    $kodePenyerang = Mail::sent(RegisterCodeMail::class)->first()->code;
    verifikasi($penyerang, $kodePenyerang)->assertStatus(422)->assertJsonPath('message', 'Email ini sudah terdaftar. Silakan masuk.');
    expect(User::count())->toBe(1);
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'punyarina123'])->assertOk();
    $this->postJson('/api/auth/login', ['email' => 'rina@email.com', 'password' => 'punyapenyerang'])->assertStatus(422);
});

it('email yang sudah terdaftar ditolak sebelum kode dikirim', function () {
    User::factory()->create(['email' => 'rina@email.com']);
    daftar()->assertStatus(422)->assertJsonValidationErrors('email');
    Mail::assertNothingSent();
});

it('server email mati saat mendaftar: pendaftar diberi tahu, bukan error 500', function () {
    Mail::swap(new Illuminate\Mail\MailManager(app()));
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    daftar()->assertStatus(503)->assertJsonPath('code', 'email_failed');
});

it('isi email pendaftaran dan lupa kata sandi sesuai keperluannya', function () {
    $daftar = new RegisterCodeMail('Rina', '123456', 15);
    $daftar->assertHasSubject('Kode verifikasi YoPython: 123456');
    $daftar->assertSeeInHtml('menyelesaikan pendaftaranmu')->assertSeeInHtml('123456')->assertSeeInText('123456');
    $reset = new App\Mail\ResetCodeMail('Rina', '654321', 15);
    $reset->assertHasSubject('Kode atur ulang kata sandi YoPython: 654321');
    $reset->assertSeeInHtml('mengganti kata sandimu')->assertSeeInText('654321');
});
