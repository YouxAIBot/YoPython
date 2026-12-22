# API dan pemetaan data

Semua endpoint di `backend/routes/api.php`, alamat dasarnya `/api`. Alamat di aplikasi diatur `mobile/lib/services/api_config.dart`.

## Endpoint

| Method dan path | Body | Balasan | Batas |
|---|---|---|---|
| `POST /auth/register` | `name`, `email`, `password` (min 8) | 202 `{registration_id, email, resend_in}`; akun belum dibuat | 10/menit + 5 kode per email per 15 menit + 30 per IP per jam |
| `POST /auth/register/verify` | `registration_id`, `code` (6 angka), `device_name`? | 201 `{token, user}`; akun dibuat | 10/menit + hangus setelah 5 salah atau 15 menit |
| `POST /auth/register/resend` | `registration_id` | sama seperti `/auth/register`; kode lama tidak berlaku | 10/menit + jeda 60 detik |
| `POST /auth/login` | `email`, `password`, `device_name`? | `{token, user}` | 10/menit + kunci 15 menit setelah 5 gagal |
| `POST /auth/forgot-password` | `email` | `{message}` (selalu sama, terdaftar atau tidak) | 10/menit + 3 per email per 15 menit + 10 per IP per jam |
| `POST /auth/reset-password` | `email`, `code` (6 angka), `password` | `{message}`; semua token dicabut | 10/menit + kode hangus setelah 5 salah atau 15 menit |
| `POST /auth/logout` | - | `{message}` | 120/menit |
| `GET /me` | - | UserStats | 120/menit |
| `PATCH /me` | `name`? (belum dipakai aplikasi) | UserStats | 120/menit |
| `GET /leaderboard` | - | `{week_start, promote_zone, me, entries[]}` | 120/menit |
| `GET /curriculum` | - | `{current_lesson, tracks[]}` | 120/menit |
| `POST /lessons/{slug}/start` | - | 201 sesi kuis | 120/menit |
| `POST /units/{id}/skip/start` | - | 201 sesi kuis (tes lompat) | 120/menit |
| `POST /practice/start` | - | 201 sesi kuis | 120/menit |
| `GET /practice` | - | `{count}` (tidak dipakai aplikasi; aplikasi memakai `wrong_to_practice`) | 120/menit |
| `POST /attempts/{id}/answer` | `question` (slug), lalu `choice` / `line` / `order` / `code`, `duration_ms`? | hasil jawaban | 30/menit |
| `POST /attempts/{id}/finish` | - | hasil sesi + `user` | 120/menit |

Selain endpoint `/auth` untuk daftar, login, dan lupa kata sandi, semuanya butuh header `Authorization: Bearer <token>`. Token berlaku 30 hari (`config/sanctum.php`).

Sesi kuis: `{attempt_id, mode, lesson, uses_hearts, deadline_at, seconds_left, pass_percent, questions[]}` → `QuizSession`.

## Satu sesi kuis

```mermaid
sequenceDiagram
  participant Q as QuizScreen
  participant A as API
  participant G as GameService
  participant D as Database
  Q->>A: POST /lessons/{slug}/start
  A->>G: startLesson
  G->>D: buat quiz_attempts (question_ids, deadline_at)
  A-->>Q: attempt_id + soal TANPA kunci
  loop tiap soal
    Q->>A: POST /attempts/{id}/answer
    A->>G: answer (kunci baris attempt dan user)
    G->>D: quiz_answers, wrong_answers, users.hearts
    alt lesson / latihan
      A-->>Q: correct, note, solution, hearts, retry_later
    else final / ujian
      A-->>Q: hidden, answered, seconds_left
    end
  end
  Q->>A: POST /attempts/{id}/finish
  G->>D: XP, streak, lesson_progress, daily_activities
  A-->>Q: hasil + user terbaru (final: + review)
  Q->>Q: AppState.afterQuiz → Home dan Peringkat memuat ulang
```

| `mode` | Dibuat oleh | Nyawa | Soal salah | Dianggap tamat |
|---|---|---|---|---|
| `lesson` | `startLesson`, `kind` lesson | berkurang; mengulang lesson tamat tidak (`uses_hearts` false) | muncul sekali lagi (`round` 2) | semua soal dijawab |
| `final` | `startLesson`, `kind` final/exam | tidak dipakai | tidak diulang | lulus `pass_percent` |
| `skip` | `startSkip` | tidak dipakai | tidak diulang, tidak masuk `wrong_answers` | lulus `skip_pass_percent`: `skipped_units` terisi, 0 XP, lesson **tidak** ditandai tamat |
| `practice` | `startPractice` | tidak berkurang, +1 kalau selesai | tidak diulang | semua soal dijawab |

## Kode error

Aturan game melempar `GameException` → `{code, message}`. Validasi Laravel → 422 dengan `errors`. `ApiClient.send` mengubah keduanya jadi `ApiException(status, code, message)`.

| `code` | HTTP | Kapan | Reaksi aplikasi |
|---|---|---|---|
| `offline`, `timeout` | 0 | tidak ada jaringan / lebih dari 15 detik | `OfflineView` |
| `http_401` | 401 | token salah atau kedaluwarsa | token dihapus; Welcome tampil saat aplikasi dibuka lagi |
| `account_suspended` | 403 | akun disuspend | pesan di form login |
| `lesson_locked` | 403 | lesson sebelumnya belum tamat | pesan |
| `lesson_not_found` | 404 | lesson, topik, atau tahap belum Terbit | pesan |
| `unit_open` | 409 | tes lompat ke unit yang sudah terbuka | pesan |
| `unit_not_found` | 404 | unit atau tahap tujuan belum Terbit | pesan |
| `lesson_empty` | 422 | belum ada soal Terbit | pesan |
| `no_hearts` | 409 | nyawa 0 di lesson yang belum tamat | `NoHeartsScreen` |
| `already_answered` | 409 | soal dijawab lagi di luar jatah ulang | pesan |
| `attempt_finished` | 409 | sesi sudah ditutup | pesan |
| `question_not_in_attempt` | 422 | soal bukan bagian sesi | pesan |
| `time_up` | 409 | lewat `deadline_at` + `final_grace_seconds` | langsung `_finish` |
| `nothing_to_practice` | 422 | tidak ada soal salah | pesan |
| `invalid_code` | 422 | kode email salah (atau hangus, untuk lupa kata sandi) | kotak merah dan bergetar saat daftar; pesan saat lupa kata sandi |
| `registration_expired` | 422 | kode pendaftaran hangus, atau emailnya keburu terdaftar | kembali ke form daftar dengan pesan |
| `email_failed` | 503 | server email menolak atau tidak terjangkau saat mendaftar | pesan di form daftar |
| `too_many_requests` | 429 | minta kode terlalu sering | pesan |

Sesi kuis milik orang lain dijawab 404 (`QuizController::authorizeAttempt`).

## Pemetaan data: database → JSON → Dart

### Pemain: `users` → `GS::profile` → `UserStats`

| Sumber | JSON | Dart | Dipakai di |
|---|---|---|---|
| `xp` | `xp` | `xp` | StatBar, Profil |
| `hearts` (setelah `refillHearts`) | `hearts`, `max_hearts` | `hearts`, `maxHearts` | StatBar, Home, Kuis |
| `hearts_updated_at` | `next_heart_in` (detik) | `nextHeartIn` (Duration) | Nyawa Habis |
| `streak` + `last_active_date` | `streak` (0 kalau bolos) | `streak` | StatBar, Profil |
| `best_streak` | `best_streak` | `bestStreak` | Profil |
| `daily_activities` hari ini | `lessons_today` | `lessonsToday` | belum ditampilkan |
| `daily_activities` 14 hari | `activity` (0–4) | `activity` | heatmap Profil |
| `answers_correct / answers_total` | `accuracy` (%) | `accuracy` | Profil |
| jumlah `lesson_progress` tamat | `lessons_done` | `lessonsDone` | Profil |
| jumlah `wrong_answers` | `wrong_to_practice` | `wrongToPractice` | kartu Ulangi di Home |
| `xp` + `config divisions` | `division` | `division` | Profil, Peringkat |

### Materi: `GS::unitsPayload` → `lessonFromJson`

| Kolom `lessons` | JSON | Dart (`Lesson`) |
|---|---|---|
| `slug` | `id` | `id` |
| `units.number` | `unit_number` | `unitNumber` |
| `number`, `title`, `kind` | sama | sama |
| `time_limit_seconds`, atau jumlah soal × `final_seconds_per_question` | `time_limit_seconds` | `timeLimitSeconds` |
| `pass_percent`, atau `final_pass_percent` | `pass_percent` | `passPercent` |
| dihitung `lessonStatuses` | `status` (`done`/`current`/`open`/`locked`; `open` = terbuka lewat tes lompat) | `LessonStatus` |
| `lesson_progress.best_correct` | `best_correct` | `bestCorrect` |
| `intro_heading`, `intro_body`, `intro_code`, `intro_output` | `intro.{heading, body, code[], output}` | `LessonIntro` |

Unit (`Unit`): `id`, `number`, `title`, `lessons[]`, dan `skip_test` → `SkipTestInfo` (`{questions, time_limit_seconds, pass_percent, unit_count}`; null kalau unitnya sudah terbuka).

### Soal: `GS::questionPayload` → `questionFromJson`

| Kolom `questions` | JSON | Dart | Catatan |
|---|---|---|---|
| `slug` | `id` | `id` | dikirim balik sebagai `question` |
| `type`, `prompt` | sama | class sesuai jenis, `prompt` | |
| `target_output` | `target_output` | `targetOutput` | tidak dikirim untuk `output` (sama dengan kunci) |
| `code` (teks) | `code[]` (per baris) | `code` | |
| `choices` | `choices[]` | `choices` | |
| `fixed_top`, `bank` | `fixed_top[]`, `bank[]` | `fixedTop`, `bank` | parsons |
| jumlah `answer` | `answer_length` | `answerLength` | parsons |
| `starter_code` | `starter[]` | `starter` | tulis/perbaiki kode |
| `correct_index`, `bug_line`, `answer`, `accepted_answers` | **tidak dikirim** | - | baru muncul sebagai `solution` setelah menjawab |
| `correct_note`, `wrong_notes`, `wrong_note` | `note` di balasan `/answer` | `AnswerCheck.note` | soal ketik: ditulis `CodeHints` |

Indeks (`correct_index`, `bug_line`, `answer`, `order`) semuanya **mulai dari 0**.

## Tabel

```mermaid
erDiagram
  tracks ||--o{ units : berisi
  units ||--o{ lessons : berisi
  lessons ||--o{ questions : berisi
  users ||--o{ quiz_attempts : mengerjakan
  lessons ||--o{ quiz_attempts : "null saat latihan dan tes lompat"
  units ||--o{ quiz_attempts : "tujuan tes lompat"
  users ||--o{ skipped_units : "terbuka lewat tes"
  units ||--o{ skipped_units : dilewati
  quiz_attempts ||--o{ quiz_answers : berisi
  questions ||--o{ quiz_answers : dijawab
  users ||--o{ lesson_progress : punya
  users ||--o{ daily_activities : "satu per hari"
  users ||--o{ wrong_answers : punya
```

| Aturan unik | Tabel |
|---|---|
| satu jawaban per soal per putaran | `quiz_answers` (`quiz_attempt_id`, `question_id`, `round`) |
| satu progres per lesson | `lesson_progress` (`user_id`, `lesson_id`) |
| satu catatan lompat per unit | `skipped_units` (`user_id`, `unit_id`) |
| satu baris per hari | `daily_activities` (`user_id`, `date`) |
| nomor tahap dan nomor topik tidak boleh kembar | `tracks.number`, `units.number` |

Menghapus topik ikut menghapus lesson, soal, dan jawaban pemainnya. Tahap yang masih punya topik tidak bisa dihapus.

`seed_hash` ada di `tracks`, `units`, `lessons`, dan `questions`. Hanya dipakai `CurriculumSeeder`, tidak dikirim ke aplikasi.

## Penyimpanan di HP

| Kunci SharedPreferences | Isi |
|---|---|
| `yopython_token` | token login |
| `yopython_muted` | suara dimatikan |
