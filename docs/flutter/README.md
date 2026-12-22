# Dokumentasi kode Flutter

Dokumentasi ini menjelaskan setiap file Dart di folder `mobile/lib`. Satu file Dart punya satu dokumen, dan susunan foldernya sama persis dengan kodenya.

## Cara membacanya

Setiap dokumen punya bagian yang sama:

| Bagian | Isinya |
|---|---|
| Fungsinya | File ini untuk apa |
| Peta layar | Yang terlihat di layar dan nama kodenya |
| Isi file ini | Setiap bagian kode, tugasnya, dan akibatnya kalau tidak ada |
| Urutan kerjanya | Yang terjadi dari awal sampai akhir |
| Kode penting | Potongan kode yang perlu dipahami |
| Mau mengubah sesuatu? | Kode yang dicari, kode penggantinya, dan hasilnya |
| Hati-hati | Hal yang mudah salah |

## Mau mengubah apa?

Cari dari sini kalau belum tahu harus membuka file yang mana.

| Yang ingin diubah | Buka |
|---|---|
| Warna seluruh aplikasi | [theme/app_theme.md](theme/app_theme.md) |
| Ukuran dan jenis huruf | [theme/app_theme.md](theme/app_theme.md) |
| Bentuk semua tombol dan kartu | [widgets/common.md](widgets/common.md) |
| Menu bawah | [screens/home/main_shell.md](screens/home/main_shell.md) |
| Peta belajar, spanduk tahap, bulatan lesson | [screens/home/home_screen.md](screens/home/home_screen.md) |
| Papan peringkat | [screens/home/leaderboard_screen.md](screens/home/leaderboard_screen.md) |
| Profil dan statistik | [screens/home/profile_screen.md](screens/home/profile_screen.md) |
| Streak, nyawa, XP di kanan atas | [widgets/stat_bar.md](widgets/stat_bar.md) |
| Layar soal, tombol Periksa, panel hasil | [screens/lesson/quiz_screen.md](screens/lesson/quiz_screen.md) |
| Ringkasan setelah kuis | [screens/lesson/summary_screen.md](screens/lesson/summary_screen.md) |
| Layar pembuka | [screens/start/splash_screen.md](screens/start/splash_screen.md) |
| Layar sambutan | [screens/onboarding/welcome_screen.md](screens/onboarding/welcome_screen.md) |
| Formulir daftar dan masuk | [screens/onboarding/register_screen.md](screens/onboarding/register_screen.md) |
| Bunyi | [services/sound_service.md](services/sound_service.md) |
| Animasi | [widgets/motion.md](widgets/motion.md) |
| Alamat server | [services/api_config.md](services/api_config.md) |

Nama unit, materi, dan soal diubah lewat panel admin. Jumlah nyawa, XP, dan batas lulus diubah di `backend/config/yopython.php`. Keduanya tidak ada di kode Flutter.

## Cara mencoba perubahan

1. Jalankan aplikasi dari folder `mobile` dengan `flutter run`.
2. Buka filenya di VS Code, lalu tekan `Ctrl+F` dan tempel kode yang dicari.
3. Ganti kodenya, lalu simpan dengan `Ctrl+S`.
4. Tekan `r` di terminal. Kalau tampilannya belum berubah, tekan `R` (huruf besar).
5. Setelah cocok, jalankan `flutter analyze`. Hasilnya harus "No issues found!".

Kalau hasilnya berantakan, kembalikan file ke versi terakhir yang sudah di-commit:

```powershell
git restore mobile/lib/screens/home/home_screen.dart
```

Perintah itu menghapus semua perubahan di file tersebut yang belum di-commit.

## Istilah yang sering muncul

| Istilah | Artinya |
|---|---|
| Widget | Satu bagian tampilan, contoh tulisan, tombol, atau kartu |
| `Text` | Tulisan |
| `Row` | Menyusun ke samping |
| `Column` | Menyusun ke bawah |
| `ListView` | Susunan ke bawah yang bisa digulir |
| `Expanded` | Mengisi sisa ruang yang ada |
| `Container` | Kotak yang bisa diberi warna, garis, dan ukuran |
| `StatelessWidget` | Tampilan yang tidak berubah sendiri |
| `StatefulWidget` | Tampilan yang bisa berubah, contoh saat jawaban dipilih |
| `setState` | Perintah untuk menggambar ulang layar |
| `async` dan `await` | Menunggu pekerjaan yang butuh waktu, contoh mengambil data dari server |
| `const` | Nilai tetap yang tidak pernah berubah |
| Nama berawalan `_` | Hanya bisa dipakai di dalam file itu |

## Mengatur jarak

Ada tiga cara mengatur jarak, dan hampir semua layar memakainya.

`padding` adalah jarak antara tepi kotak dan isinya:

```dart
padding: const EdgeInsets.all(16)
```

| Bentuk | Artinya |
|---|---|
| `EdgeInsets.all(16)` | Keempat sisi 16 |
| `EdgeInsets.symmetric(horizontal: 16, vertical: 8)` | Kiri dan kanan 16, atas dan bawah 8 |
| `EdgeInsets.fromLTRB(20, 8, 20, 24)` | Kiri 20, atas 8, kanan 20, bawah 24 |
| `EdgeInsets.only(top: 14)` | Hanya atas 14 |

`SizedBox` adalah ruang kosong di antara dua widget:

```dart
const SizedBox(height: 16)
```

Pakai `height` di dalam `Column` dan `width` di dalam `Row`.

`margin` adalah jarak di luar kotak, ditulis sama seperti `padding`.

## Daftar file

### Pintu masuk

- [main.dart](main.md) : menyalakan aplikasi

### models

- [api_models.dart](models/api_models.md) : mengubah JSON dari server menjadi objek
- [models.dart](models/models.md) : bentuk data unit, lesson, dan soal

### screens/start

- [splash_screen.dart](screens/start/splash_screen.md) : layar pembuka

### screens/onboarding

- [welcome_screen.dart](screens/onboarding/welcome_screen.md) : layar sambutan
- [register_screen.dart](screens/onboarding/register_screen.md) : daftar dan masuk
- [verify_email_screen.dart](screens/onboarding/verify_email_screen.md) : kode verifikasi email
- [forgot_password_screen.dart](screens/onboarding/forgot_password_screen.md) : lupa kata sandi

### screens/home

- [main_shell.dart](screens/home/main_shell.md) : kerangka tiga tab
- [home_screen.dart](screens/home/home_screen.md) : peta belajar
- [leaderboard_screen.dart](screens/home/leaderboard_screen.md) : peringkat mingguan
- [profile_screen.dart](screens/home/profile_screen.md) : profil

### screens/lesson

- [material_screen.dart](screens/lesson/material_screen.md) : kartu materi
- [quiz_screen.dart](screens/lesson/quiz_screen.md) : layar kuis
- [question_views.dart](screens/lesson/question_views.md) : pemilih tampilan soal
- [output_view.dart](screens/lesson/output_view.md) : soal Prediksi output
- [fill_view.dart](screens/lesson/fill_view.md) : soal Isi bagian kosong
- [parsons_view.dart](screens/lesson/parsons_view.md) : soal Susun kode
- [spot_bug_view.dart](screens/lesson/spot_bug_view.md) : soal Temukan bug
- [write_code_view.dart](screens/lesson/write_code_view.md) : soal Tulis kode dan Perbaiki kode
- [summary_screen.dart](screens/lesson/summary_screen.md) : ringkasan hasil
- [no_hearts_screen.dart](screens/lesson/no_hearts_screen.md) : nyawa habis
- [skip_test_screen.dart](screens/lesson/skip_test_screen.md) : penjelasan tes lompat

### services

- [api_client.dart](services/api_client.md) : pintu ke server
- [api_config.dart](services/api_config.md) : alamat server
- [sound_service.dart](services/sound_service.md) : pemutar suara

### state

- [app_state.dart](state/app_state.md) : data pemain yang dipakai bersama

### theme

- [app_theme.dart](theme/app_theme.md) : warna, huruf, dan gaya teks

### widgets

- [common.dart](widgets/common.md) : tombol, kartu, progress bar, pilihan jawaban
- [stat_bar.dart](widgets/stat_bar.md) : streak, nyawa, dan XP
- [code_view.dart](widgets/code_view.md) : kotak kode dan kotak output
- [code_input.dart](widgets/code_input.md) : enam kotak kode verifikasi
- [form_fields.dart](widgets/form_fields.md) : komponen formulir
- [motion.dart](widgets/motion.md) : animasi
- [onboard_top.dart](widgets/onboard_top.md) : bar atas pendaftaran
- [states.dart](widgets/states.md) : tampilan memuat, offline, dan error
