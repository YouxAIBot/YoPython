# api_models.dart

**Pengubah JSON dari server menjadi objek Dart**

Lokasi: `mobile/lib/models/api_models.dart`

Di aplikasi: Tidak terlihat. Semua angka dan teks dari server melewati file ini.

## Fungsinya

Server mengirim data dalam bentuk JSON, yaitu teks dengan nama dan nilai. File ini membaca JSON itu dan mengubahnya menjadi objek Dart yang rapi, contoh `user.xp`. Layar tidak pernah membaca JSON langsung.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `UserStats` | Data pemain: XP, nyawa, streak, akurasi | Header, Profil, dan Nyawa Habis tidak punya angka |
| `PendingRegistration` | Pendaftaran yang menunggu kode email | Layar kode verifikasi tidak bisa dibuka |
| `CurriculumData` | Semua tahap, unit, dan lesson | Home kosong |
| `lessonFromJson` | Membaca satu lesson | Daftar lesson tidak terbentuk |
| `questionFromJson` | Membaca satu soal sesuai jenisnya | Kuis tidak punya soal |
| `QuizSession` | Satu sesi kuis yang sedang berjalan | Kuis tidak bisa dimulai |
| `answerCheckFromJson` | Membaca hasil satu jawaban | Benar atau salah tidak bisa ditampilkan |
| `FinishResult` | Hasil akhir sesi untuk ringkasan | Layar ringkasan tidak bisa dibuka |
| `LeaderboardEntry`, `Leaderboard` | Isi papan peringkat | Layar Peringkat kosong |

## Kode penting

### Membaca satu angka

```dart
xp: j['xp'] as int,
```

**Gunanya.** Mengambil nilai `xp` dari JSON. Nama di dalam kurung siku harus sama persis dengan nama yang dikirim server.

**Kalau tidak ada.** XP tidak terbaca. Kalau namanya salah tulis, aplikasi berhenti dengan error "type 'Null' is not a subtype of type 'int'".

### Nilai cadangan kalau data tidak dikirim

```dart
wrongToPractice: j['wrong_to_practice'] as int? ?? 0,
```

**Gunanya.** Tanda `as int?` berarti boleh kosong, dan `?? 0` berarti pakai 0 kalau kosong.

**Kalau tidak ada.** Aplikasi error saat server versi lama belum mengirim nilai ini.

### Memilih jenis soal

```dart
case 'write_code' || 'fix_code':
```

**Gunanya.** Dua jenis soal ini memakai editor yang sama, jadi dibaca dengan cara yang sama. Bedanya hanya di `fix`.

**Kalau tidak ada.** Soal Tulis kode dan Perbaiki kode jatuh ke bagian `default` dan tampil sebagai Prediksi output yang kosong.

## Mau mengubah sesuatu?

### Menambah data baru dari server

Contoh: server mulai mengirim `nickname`. Ada tiga tempat yang diubah di class `UserStats`.

Cari kode ini:

```dart
final String name;
final String email;
final DateTime? joinedAt;
```

Ganti menjadi:

```dart
final String name;
final String? nickname; // 1. tempat menyimpan
final String email;
final DateTime? joinedAt;
```

**Hasilnya.** Tempat menyimpannya siap. Setelah itu tambahkan `this.nickname,` di dalam `const UserStats({...})`, lalu `nickname: j['nickname'] as String?,` di dalam `UserStats.fromJson`. Layar kemudian bisa memakai `user.nickname`. Garis merah di VS Code hilang setelah ketiganya selesai.

## Hati-hati

- Mengganti nama di dalam `j['...']` tanpa mengganti nama di server membuat aplikasi error.
- Setelah mengubah file ini, jalankan `flutter test`. File `test/models_test.dart` memeriksa apakah JSON masih terbaca benar.

## Terhubung dengan

- `services/api_client.dart` : mengirim permintaan dan menyerahkan JSON ke file ini
- `models/models.dart` : bentuk soal dan lesson
- `docs/API-DAN-DATA.md` : daftar lengkap nama data yang dikirim server
