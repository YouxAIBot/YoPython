# app_state.dart

**Data pemain yang dipakai bersama**

Lokasi: `mobile/lib/state/app_state.dart`

Di aplikasi: Tidak terlihat. Membuat angka XP, nyawa, dan streak berubah serentak di semua layar.

## Fungsinya

Beberapa layar butuh data pemain yang sama. File ini menyimpannya di satu tempat. Saat datanya berubah, semua layar yang memantaunya ikut memperbarui tampilannya sendiri.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `AppState.user` | Data pemain terbaru | Setiap layar harus meminta data sendiri, dan angkanya bisa berbeda-beda |
| `AppState.progressTick` | Penghitung yang naik setiap kuis selesai | Home dan Peringkat tetap menampilkan data lama setelah kuis |
| `afterQuiz` | Memperbarui keduanya sekaligus | Layar kuis harus mengingat dua langkah |

## Urutan kerjanya

1. Kuis selesai, server mengirim data pemain terbaru.
2. `quiz_screen` memanggil `AppState.afterQuiz(...)`.
3. `user` berubah, jadi header langsung menampilkan XP baru.
4. `progressTick` naik, jadi Home dan Peringkat mengambil data baru.

## Kode penting

### Memberi tahu layar lain

```dart
user.value = updated;
progressTick.value++;
```

**Gunanya.** Mengisi `.value` otomatis memberi tahu semua layar yang memantau.

**Kalau tidak ada.** Lesson yang baru selesai masih terlihat belum selesai di Home sampai layar ditarik ke bawah.

## Mau mengubah sesuatu?

### Menampilkan data pemain di layar lain

Tidak perlu mengubah file ini. Di layar mana pun, bungkus widget seperti contoh berikut.

```dart
ValueListenableBuilder<UserStats?>(
  valueListenable: AppState.user,
  builder: (context, user, _) => Text('XP kamu: ${user?.xp ?? 0}'),
)
```

**Hasilnya.** Tulisan ikut berubah setiap XP bertambah. Tanda `?? 0` dipakai saat data belum ada.

## Hati-hati

- Jangan menyimpan data yang hanya dipakai satu layar di sini. Cukup simpan di layar itu.
- Saat pemain keluar akun, `user` diisi `null`. Kode yang membacanya harus siap menerima `null`.

## Terhubung dengan

- `widgets/stat_bar.dart` : menampilkan streak, nyawa, dan XP
- `screens/lesson/quiz_screen.dart` : memanggil `afterQuiz`
- `screens/home/home_screen.dart`, `leaderboard_screen.dart` : memantau `progressTick`
