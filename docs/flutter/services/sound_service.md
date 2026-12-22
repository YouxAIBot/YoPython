# sound_service.dart

**Pemutar suara**

Lokasi: `mobile/lib/services/sound_service.dart`

Di aplikasi: Bunyi saat jawaban benar, jawaban salah, dan suara pembuka.

## Fungsinya

File ini memutar efek suara dan mengingat apakah pemain mematikan suara. Pilihan itu disimpan di HP, jadi tetap berlaku setelah aplikasi ditutup.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `Sfx` | Daftar suara yang tersedia | Nama suara harus ditulis manual dan mudah salah |
| `load` | Membaca pilihan suara saat aplikasi dibuka | Suara selalu menyala lagi setiap aplikasi dibuka |
| `setMuted` | Menyimpan pilihan suara nyala atau mati | Tombol Suara di Profil tidak berfungsi |
| `play` | Memutar satu suara | Aplikasi tidak bersuara |

## Daftar cepat

| Kapan berbunyi | File suara |
|---|---|
| Jawaban benar | `assets/sounds/correct.mp3` |
| Jawaban salah | `assets/sounds/wrong.mp3` |
| Layar pembuka | `assets/sounds/welcome.mp3` |

## Kode penting

### Suara gagal tidak menghentikan aplikasi

```dart
debugPrint('Suara $sound tidak bisa diputar: $e');
```

**Gunanya.** Kalau file rusak atau HP menolak memutar suara, masalahnya hanya dicatat dan aplikasi tetap berjalan.

**Kalau tidak ada.** Satu suara yang gagal bisa memunculkan error di tengah kuis.

## Mau mengubah sesuatu?

### Mengganti bunyi jawaban benar

Tidak perlu mengubah kode. Timpa file `mobile/assets/sounds/correct.mp3` dengan file mp3 baru yang **namanya sama**, lalu hentikan aplikasi dan jalankan `flutter run` lagi.

**Hasilnya.** Bunyi jawaban benar berganti.

### Menambah suara baru

Cari kode ini:

```dart
enum Sfx { correct, wrong, welcome }
```

Ganti menjadi:

```dart
enum Sfx { correct, wrong, welcome, levelup }
```

**Hasilnya.** Suara baru bisa diputar dengan `SoundService.instance.play(Sfx.levelup)`. Taruh filenya di `mobile/assets/sounds/levelup.mp3`. Nama file harus sama dengan nama di daftar ini.

### Mengecilkan volume

Cari kode ini:

```dart
await _player.stop();
await _player.play(AssetSource('sounds/${sound.name}.mp3'));
```

Ganti menjadi:

```dart
await _player.stop();
await _player.play(AssetSource('sounds/${sound.name}.mp3'), volume: 0.5);
```

**Hasilnya.** Semua suara diputar setengah volume. Nilainya dari 0 sampai 1.

## Hati-hati

- Pakai file mp3 yang pendek dan kecil. Suara panjang akan terpotong saat suara berikutnya diputar.

## Terhubung dengan

- `screens/lesson/quiz_screen.dart` : memutar suara benar dan salah
- `screens/start/splash_screen.dart` : memutar suara pembuka
- `screens/home/profile_screen.dart` : tombol Suara
