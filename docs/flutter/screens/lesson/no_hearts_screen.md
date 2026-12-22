# no_hearts_screen.dart

**Nyawa habis**

Lokasi: `mobile/lib/screens/lesson/no_hearts_screen.dart`

Di aplikasi: Layar dengan hitung mundur pemulihan nyawa.

## Fungsinya

Muncul saat nyawa pemain habis. Menampilkan waktu sampai nyawa berikutnya pulih dan menawarkan latihan ulang yang tidak memakai nyawa.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| "Nyawamu habis" | `Text` dengan `fontSize: 32` |
| Hitung mundur | `Text(_fmt(left))` dengan `fontSize: 40` |
| Baris hati | `Row` berisi `Icons.favorite` |
| "5 XP per soal, tanpa nyawa" | `CardBox` "Latihan ulang" |
| Dua tombol bawah | `AppButton` |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `left` | Sisa waktu | Hitung mundur tidak punya angka |
| `_timer` | Mengurangi satu detik setiap detik | Hitung mundur berhenti |
| `_refresh` | Bertanya ke server berapa nyawa sekarang | Nyawa yang sudah pulih tidak terlihat |
| `_fmt` | Mengubah durasi menjadi `00:04:59` | Waktu tampil dalam bentuk yang sulit dibaca |

## Kode penting

### Latihan hanya kalau ada soal salah

```dart
final canPractice = (user?.wrongToPractice ?? 0) > 0;
```

**Gunanya.** Tombol latihan mati kalau belum ada soal yang pernah salah.

**Kalau tidak ada.** Pemain membuka latihan yang kosong dan melihat pesan error.

## Mau mengubah sesuatu?

### Mengganti judul

Cari kode ini:

```dart
hearts > 0 ? 'Nyawamu sudah pulih' : 'Nyawamu habis',
```

Ganti menjadi:

```dart
hearts > 0 ? 'Nyawamu sudah pulih' : 'Istirahat dulu, yuk',
```

**Hasilnya.** Judul saat nyawa nol berubah.

### Memperbesar hitung mundur

Cari kode ini:

```dart
fontSize: 40,
fontWeight: FontWeight.w500,
```

Ganti menjadi:

```dart
fontSize: 56,
fontWeight: FontWeight.w500,
```

**Hasilnya.** Angka hitung mundur membesar.

### Mengganti penjelasan

Cari kode ini:

```dart
'XP dari soal yang sudah kamu jawab benar tetap tersimpan. Nyawa pulih sendiri, satu tiap 5 menit.',
```

Ganti menjadi:

```dart
'XP dari soal yang sudah kamu jawab benar tetap tersimpan. Tunggu 5 menit untuk satu nyawa.',
```

**Hasilnya.** Kalimatnya berubah. Lama pemulihan yang sebenarnya diatur server.

## Hati-hati

- Mengubah angka "5 menit" di sini hanya mengubah tulisan. Waktunya diatur di `backend/config/yopython.php` (`heart_refill_minutes`). Kalimat serupa juga ada di `showHeartsSheet` pada `home_screen.dart`.

## Terhubung dengan

- `screens/lesson/quiz_screen.dart` : membuka layar ini dan latihan ulang
- `state/app_state.dart` : jumlah nyawa
