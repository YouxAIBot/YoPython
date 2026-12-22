# api_config.dart

**Alamat server**

Lokasi: `mobile/lib/services/api_config.dart`

Di aplikasi: Tidak terlihat. Kalau salah, semua layar menampilkan logo menangis.

## Fungsinya

File ini menentukan alamat server yang dipakai aplikasi. Alamatnya berbeda tergantung tempat aplikasi dijalankan, karena "127.0.0.1" di emulator berarti emulator itu sendiri, bukan laptop.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `_override` | Alamat dari perintah `--dart-define=API_URL=...` | HP asli tidak bisa disambungkan ke laptop |
| `baseUrl` | Memilih alamat yang benar | `ApiClient` tidak tahu harus mengirim ke mana |

## Daftar cepat

| Aplikasi dijalankan di | Alamat yang dipakai |
|---|---|
| Emulator Android | `http://10.0.2.2/api` |
| Windows | `http://127.0.0.1/api` |
| HP asli lewat hotspot laptop | `http://192.168.137.1/api`, lewat `--dart-define` |

## Kode penting

### Alamat untuk emulator

```dart
if (Platform.isAndroid) return 'http://10.0.2.2/api';
```

**Gunanya.** `10.0.2.2` adalah alamat khusus emulator yang berarti "laptop yang menjalankan emulator ini".

**Kalau tidak ada.** Emulator mencari server di dalam dirinya sendiri dan selalu gagal tersambung.

### Alamat pilihan sendiri didahulukan

```dart
if (_override.isNotEmpty) return _override;
```

**Gunanya.** Alamat dari perintah saat menjalankan aplikasi selalu menang.

**Kalau tidak ada.** Aplikasi di HP asli memakai alamat emulator dan tidak pernah tersambung.

## Mau mengubah sesuatu?

### Memakai alamat lain tanpa mengubah kode

Cara ini yang disarankan. Jalankan di PowerShell, di folder `mobile`:

```powershell
flutter run --dart-define=API_URL=http://192.168.137.1/api
```

**Hasilnya.** Aplikasi memakai alamat itu hanya untuk kali ini.

### Mengganti alamat bawaan untuk Android

Cari kode ini:

```dart
if (Platform.isAndroid) return 'http://10.0.2.2/api';
```

Ganti menjadi:

```dart
if (Platform.isAndroid) return 'https://alamat-server-kamu.com/api';
```

**Hasilnya.** Semua aplikasi Android memakai alamat itu. Lakukan hanya kalau server sudah online di internet.

## Hati-hati

- Alamat harus diakhiri `/api` tanpa garis miring lagi di belakangnya.
- HP dan laptop harus berada di jaringan yang sama.

## Terhubung dengan

- `services/api_client.dart` : satu-satunya pemakai file ini
