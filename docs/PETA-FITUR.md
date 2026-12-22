# Peta fitur

Satu fitur dibaca dari kiri ke kanan: layar → `ApiClient` → endpoint → logika → tabel → test.

Singkatan lokasi:
- Layar: `mobile/lib/screens/`
- `ApiClient`: `mobile/lib/services/api_client.dart`
- `GS`: `backend/app/Services/GameService.php`
- Controller: `backend/app/Http/Controllers/Api/`
- Filament: `backend/app/Filament/Admin/Resources/`
- Test: `backend/tests/Feature/YoPythonApiTest.php`, dan `CelahTest.php` untuk nama berawalan `K-` (kolom Test berisi potongan nama test, jalankan dengan `--filter="..."`)

Kode FR/US/AD mengacu ke BRD dan PRD. Status lengkapnya di [STATUS.md](STATUS.md).

## Alur layar aplikasi

```mermaid
flowchart TD
  main[main.dart] --> SP[SplashScreen]
  SP -- "belum login / token ditolak" --> W[WelcomeScreen]
  SP -- "token valid" --> MS[MainShell]
  SP -- "server tidak terjangkau" --> OF[OfflineView]
  W --> RG[RegisterScreen daftar] --> VE[VerifyEmailScreen]
  W --> LG[RegisterScreen login]
  LG --> FP[ForgotPasswordScreen]
  VE --> MS
  VE -- "kode hangus" --> RG
  LG --> MS
  MS --> H[HomeScreen] & L[LeaderboardScreen] & P[ProfileScreen]
  H -- "nyawa 0 dan bukan final" --> NH[NoHeartsScreen]
  H --> MT[MaterialScreen] --> Q[QuizScreen]
  H -- "Ulangi soal yang salah" --> QP[QuizScreen.practice]
  Q -- "nyawa habis" --> NH
  Q --> SM[SummaryScreen]
  QP --> SM
  NH --> QP
  P -- keluar --> W
```

## A. Akun

| Fitur | Layar | ApiClient | Endpoint | Logika | Tabel | Test |
|---|---|---|---|---|---|---|
| Daftar langkah 1: data diri (FR-U-03, 04) | `onboarding/welcome_screen`, `register_screen` | `register` | `POST /auth/register` | `AuthController::register`, aturan `Rules/ReceivesEmail`, `Registration::start` | cache `register:{id}`; akun **belum** dibuat | `daftar: domain`; `email yang sudah terdaftar ditolak` |
| Daftar langkah 2: kode 6 angka | `onboarding/verify_email_screen`, `widgets/code_input` | `verifyRegistration`, `resendRegistration` | `POST /auth/register/verify`, `/auth/register/resend` | `Registration::verify`, `resend`; aturan kode di `Services/EmailCode`; `Mail/RegisterCodeMail` | `users`, `personal_access_tokens`, role `player` | `RegistrationTest.php` |
| Login (FR-U-05) | `onboarding/register_screen` (`startWithLogin`) | `login` | `POST /auth/login` | `AuthController::login`; terkunci 15 menit setelah 5 gagal per email+IP | `personal_access_tokens` | `mengunci login`; `token login kedaluwarsa` |
| Lupa kata sandi (FR-U-05) | `onboarding/forgot_password_screen` | `forgotPassword`, `resetPassword` | `POST /auth/forgot-password`, `/auth/reset-password` | `PasswordResetController` (`sendCode` mengirim setelah server menjawab), `Mail/ResetCodeMail` (turunan `CodeMail`), view `emails/reset-code*`; pilihan Gmail/Mailpit di `docker/php/docker-entrypoint.sh` | `password_reset_tokens` | `lupa kata sandi`; `kode lupa kata sandi kedaluwarsa`; `email kode dikirim`; `server email gagal` |
| Buka aplikasi / sesi tersimpan | `start/splash_screen` (`_boot`) | `loadToken`, `me` | `GET /me` | `ProfileController::show` → `GS::profile` | `users` | `menolak akses tanpa token` |
| Logout | `home/profile_screen` (`_logout`) | `logout` | `POST /auth/logout` | `AuthController::logout` | `personal_access_tokens` | - |

## B. Belajar

| Fitur | Layar | ApiClient | Endpoint | Logika | Tabel | Test |
|---|---|---|---|---|---|---|
| Peta belajar per Tahap (FR-U-10..14) | `home/home_screen` (`_TrackHeader`, `_UnitHeader`, `_PathItem`) | `curriculum` | `GET /curriculum` | `GS::curriculumFor` → `unitsPayload` → `questionPayload` | `tracks`, `units`, `lessons`, `questions`, `lesson_progress` | `mengirim kurikulum`; `materi dikelompokkan per tahap` |
| Lesson terkunci/terbuka (FR-U-12) | `_PathItem` | - | dicek lagi di `POST /lessons/{slug}/start` | `GS::lessonStatuses`, `orderedLessons` | `lesson_progress.completed_at` | `mengunci lesson` |
| Kartu materi (FR-U-40, 41) | `lesson/material_screen`, `widgets/code_view` | - (data dari `/curriculum`) | - | `intro` di `unitsPayload` | `lessons.intro_*` | `mengirim kurikulum` |
| Mulai lesson | `lesson/quiz_screen` (`_start`) | `startLesson` | `POST /lessons/{slug}/start` | `GS::startLesson` | `quiz_attempts` | `mengunci lesson`; `konten berstatus draft` |
| Mengulang lesson tamat tanpa nyawa (FR-U-42) | `_PathItem`, `quiz_screen` (`usesHearts`) | `startLesson` | sama | `QuizAttempt::usesHearts` | `lesson_progress.completed_at` | `K-06` |
| Jawab dan umpan balik (FR-U-28, 29) | `quiz_screen` (`_check`, `_FeedbackPanel`) | `answer` | `POST /attempts/{id}/answer` | `GS::answer` → `isCorrect`, `wrongNote` (soal ketik: `CodeHints`), `solution` | `quiz_answers`, `wrong_answers`, `users` | `memberi penjelasan`; `menolak jawaban ganda`; `K-07` |
| Soal salah diulang sekali (FR-U-30) | `quiz_screen` (`retryLater` → `queue.add`) | `answer` | sama | `GS::answer` (`round` 2) | `quiz_answers.round` | `soal yang salah bisa diulang` |
| Selesai dan ringkasan (FR-U-32) | `quiz_screen` (`_finish`), `lesson/summary_screen` | `finish` | `POST /attempts/{id}/finish` | `GS::finish`, `attemptXp`, `touchStreak` | `quiz_attempts`, `lesson_progress`, `daily_activities`, `users` | `menyelesaikan lesson sempurna`; `mengulang lesson` |
| Final dan ujian berwaktu | `quiz_screen` (`isFinal`, `_startTimer`, `_TimerPill`), `summary_screen` (`_ReviewCard`) | `startLesson`, `answer`, `finish` | sama | `GS::startLesson` (`mode` final), `testResult`, `finalXp`, `review`; `Lesson::isTimed/timeLimit/passPercent` | `quiz_attempts.deadline_at`, `passed` | `final berwaktu`; `final: jawaban setelah waktu habis`; `K-03` |
| Tes lompat unit | `home_screen` (`_UnitHeader`) → `lesson/skip_test_screen` → `QuizScreen.skip` → `summary_screen` (`skipTo`) | `startSkip`, `answer`, `finish` | `POST /units/{id}/skip/start` | `GS::startSkip`, `testResult`; `Services/SkipTest` (`offers`, `pick`, `unlock`); angka di `config/yopython.php` (`skip_*`) | `quiz_attempts.unit_id`, `skipped_units` | `SkipTestTest.php` |
| Ulangi soal yang salah (FR-U-43) | `home_screen`, `no_hearts_screen` → `QuizScreen.practice` | `startPractice` | `POST /practice/start` | `GS::startPractice`; selesai = +1 nyawa | `wrong_answers` | `mengurangi nyawa saat salah` |
| Durasi per soal (FR-U-33) | `quiz_screen` (`questionWatch`) | `answer(durationMs)` | `/answer` | `GS::answer` | `quiz_answers.duration_ms` | `mencatat lama menjawab` |

### Jenis soal

Menambah atau mengubah jenis soal menyentuh **semua** kolom di baris ini.

| `type` (database) | Nama di aplikasi | Class Dart (`models.dart`) | Tampilan (`screens/lesson/`) | Dikirim pemain | Kunci di `questions` | Penjelasan salah |
|---|---|---|---|---|---|---|
| `output` | Prediksi output | `OutputQuestion` | `output_view` | `choice` | `correct_index` | `wrong_notes[choice]` |
| `fill` | Isi bagian kosong | `FillQuestion` | `fill_view` | `choice` | `correct_index` | `wrong_notes[choice]` |
| `spot_bug` | Temukan bug | `SpotBugQuestion` | `spot_bug_view` | `line` + `choice` | `bug_line` + `correct_index` | `wrong_notes[choice]` |
| `parsons` | Susun kode | `ParsonsQuestion` | `parsons_view` | `order` (indeks bank) | `answer` | `wrong_note` |
| `write_code` | Tulis kode | `WriteCodeQuestion(fix: false)` | `write_code_view` | `code` | `accepted_answers`, `CodeJudge` | `CodeHints`, cadangannya `wrong_note` |
| `fix_code` | Perbaiki kode | `WriteCodeQuestion(fix: true)` | `write_code_view` | `code` | `accepted_answers`, `CodeJudge` | `CodeHints`, cadangannya `wrong_note` |

Titik sambungnya: `Question::TYPES` → `GS::questionPayload` → `questionFromJson` → `buildQuestionView` (`question_views.dart`) → `GS::isCorrect` → `GS::solution` → `_solutionFromJson` → `_ReviewCard`. Di admin: `QuestionResource::fields` dan view `filament/question-preview`.

- `parsons` dibandingkan dari **isi baris**, di server (`isCorrect`) dan di `parsons_view` (`_isRight`). Ubah keduanya bersamaan.
- `write_code` dan `fix_code` dinilai dua tahap: `CodeNormalizer::matches` (tulisannya sama dengan kunci), lalu `CodeJudge` (caranya beda tapi benar).
- `CodeJudge` menerima kode apa pun, sepanjang apa pun, kalau **hasilnya sama dengan target** dan **instruksi soal diikuti**: variabel dan fungsi yang diminta ada dan dipakai (diuji dengan mengganti datanya), dan cara yang disebut soal (`for`, `memakai sum`, f-string) dipakai. Sebuah aturan hanya berlaku kalau semua `accepted_answers` memenuhinya.
- Hasilnya dihitung `Services/MiniPython`, penerjemah kecil di PHP. Kode pemain **tidak pernah dijalankan** oleh Python. Langkah dan ukuran datanya dibatasi. Fitur yang tidak dikenal (`import`, `class`, `input`, ...) kembali ke pencocokan kunci. Test: `CodeJudgeTest`.
- Target output tampil di bawah pertanyaan, di atas tempat menjawab.
- `CodeHints` hanya menjelaskan, tidak menentukan benar/salah. Kesalahan umum baru ditambahkan di sana beserta satu baris di test `K-07`.

## C. Gamifikasi

| Fitur | Aturan | Ditampilkan di | Logika | Disimpan di | Test |
|---|---|---|---|---|---|
| Nyawa (FR-U-15, 31) | `max_hearts`, `heart_refill_minutes` | `widgets/stat_bar`, `quiz_screen`, `no_hearts_screen` | `GS::refillHearts`, `secondsToNextHeart`, `loseHeart` | `users.hearts`, `hearts_updated_at` | `menolak mulai lesson saat nyawa habis` |
| XP | `xp_*` | `stat_bar`, `summary_screen` | `GS::attemptXp`, `finish`, `finalResult` | `users.xp`, `quiz_attempts.xp_earned`, `daily_activities.xp` | `menyelesaikan lesson sempurna` |
| Streak: naik kalau ada lesson tamat atau final lulus hari itu | - | `stat_bar`, `profile_screen` | `GS::touchStreak`, `displayStreak` | `users.streak`, `best_streak`, `last_active_date` | `streak naik`; `K-05` |
| Peringkat mingguan (FR-U-50, 52, 54) | `leaderboard_size`, `promote_zone`, `divisions` | `home/leaderboard_screen` | `GS::leaderboard`, `division` | dihitung dari `daily_activities` sejak Senin | `menyusun leaderboard` |
| Statistik dan heatmap 14 hari (FR-U-60, 62) | - | `home/profile_screen` | `GS::profile` | `users`, `daily_activities` | `membaca profil` |
| Suara dan animasi | - | `services/sound_service`, `widgets/motion` | tombol Suara di Profil | SharedPreferences `yopython_muted` | manual |
| Memuat / offline / error | - | `widgets/states` (`YoLoader`, `OfflineView`, `ErrorView`) | `ApiException.isOffline` | - | manual |

## D. Panel admin (`/admin`)

| Fitur | Menu | File | Izin | Test |
|---|---|---|---|---|
| Tahap | Materi > Tahap | `TrackResource`, `UnitsRelationManager` | `TrackPolicy` | `admin mengelola tahap`; `K-01` |
| Topik dan lesson (AD-02) | Materi > Topik & Lesson | `UnitResource`, `LessonsRelationManager`, `LessonResource` | `UnitPolicy`, `LessonPolicy` | `admin mengelola soal dari dalam level` |
| Soal per jenis (AD-03, 05) | di dalam Lesson | `QuestionsRelationManager`, `QuestionResource::fields` | `QuestionPolicy` | `admin bisa menyimpan soal`; `admin bisa membuat soal Tulis kode` |
| Pratinjau soal (AD-04) | tombol Preview di daftar soal | `GS::preview`, `views/filament/question-preview` | `QuestionPolicy` | `admin bisa preview soal` |
| Status Draft/Siap Ditinjau/Terbit (FR-A-23, 35) | di semua form materi | `Support/PublishStatus`, trait `Models/Concerns/HasPublishStatus` | - | `konten berstatus draft` |
| Pemain (AD-01) | Pemain | `PlayerResource` → `Services/PlayerAdmin` | `UserPolicy` (`update_user`) | `admin mengelola pemain` |
| Akun admin, peran, log aktivitas | Administration | `UserResource`, Shield, filament-logger | `UserPolicy`, `RolePolicy`, `ActivityPolicy` | `pemain tidak bisa masuk panel admin` |

Tindakan ke pemain (isi nyawa, reset streak, suspend) dicatat di `backend/storage/logs/laravel.log`.

## E. Materi

`CurriculumSeeder` menyimpan sidik isi terakhir di `seed_hash`. Baris yang isinya sudah berbeda dari sidiknya dianggap editan admin dan tidak ditimpa (test `K-04`).

```
curriculum.json ──CurriculumSeeder──► tracks ► units ► lessons ► questions ──► /curriculum
                                                 ▲
                                    Filament (admin mengedit langsung di database)
```

| Tahap | Unit | Lesson | Soal |
|---|---|---|---|
| Beginner 1 | 1–6 | 49 | 335 |
| Beginner 2 | 7–12 | 54 | 378 |
| **Total** | **12** | **103** | **713** |

Per jenis: `output` 389, `fill` 89, `fix_code` 83, `write_code` 78, `parsons` 40, `spot_bug` 34.

Pola slug: lesson `u{n}l{m}`, final `u{n}f`, Perbaiki kode `fix{unit}`, Mix `mix{unit}a/b`, ujian `b1ujian`/`b2ujian`, soal `{lesson}q{m}`.

> **Jebakan slug.** Unit 2 dan 3 pernah ditukar, slug lamanya dipertahankan supaya progres pemain tidak hilang. Lesson **Unit 2 Variabel** memakai `u3l1`–`u3l4` dan `u3f`. Lesson **Unit 3 Tipe Data** memakai `u2l2`, `u2l3`, `u2l5`–`u2l7`, dan `u2f`. `u2l1` ada di Unit 4 dan `u2l4` di Unit 5. Jangan menebak unit dari slug, dan jangan mengganti slug yang sudah terbit.
