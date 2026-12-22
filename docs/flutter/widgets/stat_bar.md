# stat_bar.dart

**Streak, nyawa, dan XP di kanan atas**

Lokasi: `mobile/lib/widgets/stat_bar.dart`

Di aplikasi: Baris kecil berisi tiga ikon dan angka di Home, Peringkat, dan Nyawa Habis.

## Fungsinya

Menampilkan tiga angka penting pemain. Angkanya mengikuti `AppState.user`, jadi berubah sendiri setelah kuis selesai.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `hearts` | Memaksa angka nyawa tertentu, boleh dikosongkan | Tidak berpengaruh, karena saat ini semua layar memakai angka dari `AppState` |
| `onTap` | Yang terjadi saat baris diketuk. Di Home: membuka info nyawa | Baris tidak bisa diketuk |
| `stat(...)` | Membuat satu pasang ikon dan angka | Tiga bagian harus ditulis terpisah |

## Daftar cepat

| Ikon | Arti |
|---|---|
| Ikon api | Streak |
| Ikon hati | Sisa nyawa |
| Ikon petir | Total XP |

## Kode penting

### Angka yang mengikuti data

```dart
return ValueListenableBuilder<UserStats?>(
  valueListenable: AppState.user,
```

**Gunanya.** Bagian ini digambar ulang setiap data pemain berubah.

**Kalau tidak ada.** Angka XP dan nyawa tetap lama sampai aplikasi dibuka ulang.

## Mau mengubah sesuatu?

### Mengganti ikon XP

Cari kode ini:

```dart
stat(Icons.bolt, AppColors.accent, '$xp', '$xp XP'),
```

Ganti menjadi:

```dart
stat(Icons.star, AppColors.accent, '$xp', '$xp XP'),
```

**Hasilnya.** Petir menjadi bintang. Tulisan terakhir (`'$xp XP'`) adalah teks yang dibacakan untuk pengguna tunanetra.

### Mengatur jarak antar angka

Cari kode ini:

```dart
padding: const EdgeInsets.symmetric(horizontal: 6),
```

Ganti menjadi:

```dart
padding: const EdgeInsets.symmetric(horizontal: 10),
```

**Hasilnya.** Ketiga angka lebih renggang. Cek di HP kecil supaya tidak menabrak logo.

## Hati-hati

- Kalau urutannya ingin diubah, pindahkan seluruh baris `stat(...)`, jangan hanya ikonnya.

## Terhubung dengan

- `state/app_state.dart` : sumber angkanya
- `screens/home/home_screen.dart` : membuka info nyawa saat diketuk
