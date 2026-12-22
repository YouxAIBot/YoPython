# api_client.dart

**Satu-satunya pintu ke server**

Lokasi: `mobile/lib/services/api_client.dart`

Di aplikasi: Tidak terlihat. Bekerja setiap kali aplikasi mengambil atau mengirim data.

## Fungsinya

Semua komunikasi dengan server lewat file ini: login, mengambil materi, mengirim jawaban, sampai peringkat. Layar cukup memanggil fungsi seperti `ApiClient.instance.me()`, tanpa tahu alamat atau cara mengirimnya.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `ApiException` | Bentuk error yang sama untuk semua masalah server dan internet | Layar tidak bisa membedakan "tidak ada internet" dengan "nyawa habis" |
| `loadToken`, `_saveToken` | Membaca dan menyimpan token login di HP | Pemain harus login setiap membuka aplikasi |
| `send` | Mengirim permintaan, memasang token, dan membaca balasan | Tidak ada satu pun data yang bisa diambil |
| `register`, `verifyRegistration`, `resendRegistration` | Mendaftar dan memasukkan kode email | Pemain baru tidak bisa mendaftar |
| `login`, `logout` | Masuk dan keluar akun | Akun tidak bisa dipakai |
| `forgotPassword`, `resetPassword` | Mengganti kata sandi lewat kode email | Lupa kata sandi tidak berfungsi |
| `me` | Data pemain terbaru | Header dan Profil tidak diperbarui |
| `curriculum` | Semua materi | Home kosong |
| `startLesson`, `startPractice`, `startSkip` | Memulai lesson, latihan ulang, dan tes lompat | Kuis tidak bisa dimulai |
| `answer`, `finish` | Mengirim jawaban dan menutup sesi | Jawaban tidak dinilai, XP tidak bertambah |
| `leaderboard` | Data peringkat | Layar Peringkat kosong |

## Urutan kerjanya

1. Layar memanggil salah satu fungsi, contoh `startLesson('u1l1')`.
2. `send` menyusun alamat lengkap dan memasang token login.
3. Permintaan dikirim, paling lama ditunggu 15 detik.
4. Kalau berhasil, JSON diubah menjadi objek lewat `api_models.dart`.
5. Kalau gagal, `ApiException` dilempar dan layar menampilkan pesannya.

## Kode penting

### Memasang token login

```dart
if (_token != null) 'Authorization': 'Bearer $_token',
```

**Gunanya.** Memberi tahu server siapa yang mengirim permintaan.

**Kalau tidak ada.** Server menjawab 401 untuk semua data pemain, dan aplikasi menganggap pemain belum login.

### Keluar otomatis saat token ditolak

```dart
if (res.statusCode == 401) await _saveToken(null);
```

**Gunanya.** Menghapus token yang sudah tidak berlaku, misalnya setelah 30 hari atau setelah kata sandi diganti.

**Kalau tidak ada.** Aplikasi terus memakai token lama dan setiap layar menampilkan error.

## Mau mengubah sesuatu?

### Mengganti batas waktu tunggu

Cari kode ini:

```dart
await _http.send(request).timeout(const Duration(seconds: 15)),
```

Ganti menjadi:

```dart
await _http.send(request).timeout(const Duration(seconds: 30)),
```

**Hasilnya.** Aplikasi menunggu 30 detik sebelum menampilkan "Server tidak merespons". Berguna di jaringan yang lambat.

### Mengganti pesan saat tidak ada internet

Cari kode ini:

```dart
throw const ApiException(0, 'offline', 'Tidak bisa terhubung ke server.');
```

Ganti menjadi:

```dart
throw const ApiException(0, 'offline', 'Internetmu sedang terputus.');
```

**Hasilnya.** Pesan di pemberitahuan bawah layar berubah. Kata `'offline'` jangan diganti, karena dipakai kode.

**Catatan.** Tulisan besar di layar logo menangis diatur di `widgets/states.dart`.

### Menambah panggilan ke alamat baru

Cari kode ini:

```dart
Future<UserStats> me() async => UserStats.fromJson(await send('GET', '/me'));
```

Ganti menjadi:

```dart
Future<UserStats> me() async => UserStats.fromJson(await send('GET', '/me'));

Future<int> practiceCount() async =>
    (await send('GET', '/practice'))['count'] as int;
```

**Hasilnya.** Layar bisa memanggil `ApiClient.instance.practiceCount()`. Alamat `/practice` sudah tersedia di server.

## Hati-hati

- Jangan memanggil server langsung dari layar. Kalau alamat atau cara login berubah, cukup satu file ini yang diperbaiki.
- Jangan menulis kata sandi, token, atau kunci rahasia di file ini. Isi aplikasi bisa dibongkar orang lain.
- Tanda `?` di `'choice': ?choice` berarti "kirim hanya kalau ada isinya". Jangan dihapus.

## Terhubung dengan

- `services/api_config.dart` : alamat server
- `models/api_models.dart` : mengubah JSON menjadi objek
- `backend/routes/api.php` : daftar alamat yang tersedia di server
