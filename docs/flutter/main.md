# main.dart

**Pintu masuk aplikasi**

Lokasi: `mobile/lib/main.dart`

Di aplikasi: Tidak terlihat. File ini berjalan paling pertama, sebelum layar apa pun muncul.

## Fungsinya

File ini menyalakan aplikasi. Tugasnya hanya tiga: menyiapkan data yang tersimpan di HP (token login dan pilihan suara), memasang tema, lalu membuka layar pertama yaitu `SplashScreen`.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `main()` | Fungsi yang dipanggil Android saat ikon aplikasi diketuk | Aplikasi tidak bisa dijalankan sama sekali |
| `YoPythonApp` | Widget paling luar: nama aplikasi, tema, dan layar pertama | Tidak ada tempat untuk menampilkan layar |

## Urutan kerjanya

1. Flutter disiapkan dengan `WidgetsFlutterBinding.ensureInitialized()`.
2. Token login dibaca dari penyimpanan HP.
3. Pilihan suara nyala atau mati dibaca dari penyimpanan HP.
4. `runApp` menampilkan `YoPythonApp`, yang membuka `SplashScreen`.

## Kode penting

### Membaca token sebelum aplikasi tampil

```dart
await ApiClient.instance
    .loadToken(); // token login tersimpan dari sesi sebelumnya
```

**Gunanya.** Mengambil token login dari sesi sebelumnya. Kata `await` berarti "tunggu sampai selesai".

**Kalau tidak ada.** Aplikasi selalu mengira pemain belum login, jadi pemain harus masuk lagi setiap kali membuka aplikasi.

### Menyiapkan Flutter

```dart
WidgetsFlutterBinding.ensureInitialized();
```

**Gunanya.** Menyambungkan Dart dengan sistem Android. Wajib ada kalau `main()` membaca penyimpanan sebelum `runApp`.

**Kalau tidak ada.** Aplikasi berhenti di awal dengan error "Binding has not yet been initialized".

## Mau mengubah sesuatu?

### Mengganti nama aplikasi di daftar aplikasi terbaru

Cari kode ini:

```dart
title: 'YoPython',
```

Ganti menjadi:

```dart
title: 'YoPython Belajar',
```

**Hasilnya.** Nama di daftar aplikasi terbaru Android berubah.

**Catatan.** Nama di bawah ikon aplikasi diatur di tempat lain, yaitu `android:label` di `mobile/android/app/src/main/AndroidManifest.xml`.

### Mengganti layar pertama

Cari kode ini:

```dart
home: const SplashScreen(),
```

Ganti menjadi:

```dart
home: const Scaffold(body: Center(child: Text('Halo'))),
```

**Hasilnya.** Aplikasi langsung menampilkan tulisan "Halo". Berguna untuk mencoba satu layar tanpa melewati login. Kembalikan lagi setelah selesai. Peringatan "Unused import" boleh diabaikan selama mencoba.

## Hati-hati

- Jangan menaruh pekerjaan berat di `main()`. Layar tetap kosong sampai semua `await` selesai.

## Terhubung dengan

- `screens/start/splash_screen.dart` : layar pertama yang dibuka
- `services/api_client.dart` : menyimpan dan membaca token
- `services/sound_service.dart` : pilihan suara
- `theme/app_theme.dart` : warna dan huruf
