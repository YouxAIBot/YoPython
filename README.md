# YoPython

Aplikasi kuis belajar Python dasar ala Duolingo: pemain belajar lewat lesson singkat, soal susun kode, tulis kode, perbaiki kode, dan final berwaktu. Dibuat untuk mata kuliah Pemrograman Mobile, Universitas Esa Unggul.

## Struktur

| Folder | Isi |
|---|---|
| `mobile/` | Aplikasi Flutter (Dart) untuk Android |
| `backend/` | Laravel 12: API aplikasi, panel admin Filament, database (migrasi, seeder, materi `database/data/curriculum.json`), dan test |
| `docs/` | BRD, PRD, dokumentasi kode Flutter (`docs/flutter/`), dan panduan |
| `docker/` | Konfigurasi Docker: `php/`, `nginx/`, `db/` |
| `docker-compose.yml` | Menjalankan php, nginx, MariaDB, dan Mailpit |

## Menjalankan backend (WSL)

```bash
docker compose up -d
docker compose exec php php artisan migrate --force
docker compose exec php php artisan db:seed --class=CurriculumSeeder --force
```

- API dan panel admin: `https://yopython.test` (admin di `/admin`)
- Mailpit (email lupa password): `http://127.0.0.1:8025`

## Menjalankan aplikasi (Windows)

```powershell
cd mobile
flutter pub get
flutter run
```

## Cek sebelum commit

```bash
docker compose exec php php artisan test
```
```powershell
cd mobile; flutter analyze
```

Aturan kerja lengkap ada di [CLAUDE.md](CLAUDE.md).
