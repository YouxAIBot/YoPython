# motion.dart

**Animasi ringan**

Lokasi: `mobile/lib/widgets/motion.dart`

Di aplikasi: Ikon yang muncul membal, soal yang bergetar, tombol yang mengecil, dan angka XP yang naik.

## Fungsinya

Mengumpulkan empat animasi yang dipakai di banyak layar. Layar cukup membungkus widget dengan salah satunya.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `Pop` | Muncul dengan efek membal | Ikon dan judul muncul tanpa gerakan |
| `Shake` | Bergetar saat jawaban atau kode salah | Jawaban salah kurang terasa |
| `PressScale` | Tombol sedikit mengecil saat ditekan | Tombol terasa kaku |
| `CountUp` | Angka naik dari 0 | XP langsung tampil sebagai angka akhir |

## Kode penting

### Membersihkan animasi

```dart
_c.dispose();
```

**Gunanya.** Menghentikan animasi saat layar ditutup.

**Kalau tidak ada.** Animasi terus berjalan di latar belakang dan memakai memori.

### Bergetar hanya saat angkanya berubah

```dart
if (widget.trigger != old.trigger) _c.forward(from: 0);
```

**Gunanya.** Getaran diputar setiap `trigger` berubah, contoh jumlah jawaban salah bertambah.

**Kalau tidak ada.** Animasi tidak pernah diputar, atau diputar terus setiap layar digambar ulang.

## Mau mengubah sesuatu?

### Membuat getaran lebih kuat

Cari kode ini:

```dart
offset: Offset(math.sin(t * math.pi * 6) * 10 * (1 - t), 0),
```

Ganti menjadi:

```dart
offset: Offset(math.sin(t * math.pi * 6) * 18 * (1 - t), 0),
```

**Hasilnya.** Soal bergeser lebih jauh saat salah. Angka 6 mengatur berapa kali bolak-balik.

### Memperlambat angka XP yang naik

Cari kode ini:

```dart
duration: const Duration(milliseconds: 900),
```

Ganti menjadi:

```dart
duration: const Duration(milliseconds: 1500),
```

**Hasilnya.** Angka XP di ringkasan naik selama 1,5 detik.

### Mengatur seberapa kecil tombol saat ditekan

Cari kode ini:

```dart
scale: (_down && widget.enabled) ? 0.96 : 1,
```

Ganti menjadi:

```dart
scale: (_down && widget.enabled) ? 0.9 : 1,
```

**Hasilnya.** Tombol mengecil lebih terasa. Nilai 1 berarti tidak mengecil.

## Hati-hati

- Animasi yang terlalu lama membuat kuis terasa lambat. Usahakan di bawah satu detik, kecuali di ringkasan.

## Terhubung dengan

- `widgets/common.dart` : `PressScale` pada tombol
- `screens/lesson/quiz_screen.dart` : `Shake` dan `Pop`
- `screens/lesson/summary_screen.dart` : `Pop` dan `CountUp`
