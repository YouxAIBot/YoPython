# common.dart

**Komponen tampilan yang dipakai berulang**

Lokasi: `mobile/lib/widgets/common.dart`

Di aplikasi: Logo, tombol, kartu, progress bar, dan pilihan jawaban di semua layar.

## Fungsinya

Komponen yang dipakai lebih dari satu layar ditaruh di sini supaya tampilannya seragam. Mengubah tombol di file ini mengubah semua tombol di aplikasi.

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `YoMark` | Logo YoPython yang digambar dengan kode | Logo hilang dari semua layar |
| `Brand` | Logo ditambah tulisan "YoPython" di kiri atas | Bagian kiri atas kosong |
| `BtnKind` | Empat gaya tombol: `primary`, `ghost`, `danger`, `white` | Semua tombol terlihat sama |
| `AppButton` | Tombol lebar | Setiap layar harus membuat tombol sendiri |
| `CardBox` | Kartu putih bergaris tipis | Isi layar menyatu tanpa batas |
| `ProgressTrack` | Progress bar | Kemajuan kuis dan unit tidak terlihat |
| `SegmentedChoice` | Pilihan bergantian, contoh Daftar dan Masuk | Tab di layar pendaftaran hilang |
| `OptState` | Keadaan pilihan: biasa, dipilih, benar, salah, redup | Pilihan jawaban tidak berubah warna |
| `OptionTile` | Satu pilihan jawaban | Soal pilihan tidak bisa dijawab |
| `Pill` | Label kecil lonjong, contoh "Latihan" | Label kecil di kuis hilang |

## Kode penting

### Tombol mati otomatis

```dart
final enabled = onPressed != null;
```

**Gunanya.** Tombol dianggap mati kalau tidak diberi pekerjaan. Contoh, tombol Periksa mati sebelum jawaban dipilih.

**Kalau tidak ada.** Tombol selalu terlihat bisa ditekan walaupun belum ada jawaban.

### Warna pilihan jawaban

```dart
case OptState.correct:
  border = AppColors.pos;
  bg = AppColors.posSoft;
  w = 2;
```

**Gunanya.** Pilihan yang benar mendapat garis hijau tebal dan latar hijau muda.

**Kalau tidak ada.** Setelah menekan Periksa, pemain tidak bisa melihat pilihan mana yang benar.

## Mau mengubah sesuatu?

### Mengganti tinggi semua tombol

Cari kode ini:

```dart
this.kind = BtnKind.primary,
this.height = 52,
```

Ganti menjadi:

```dart
this.kind = BtnKind.primary,
this.height = 60,
```

**Hasilnya.** Semua tombol menjadi lebih tinggi, kecuali yang tingginya diatur sendiri seperti tombol "Lompat ke Unit".

### Mengganti ukuran tulisan tombol

Cari kode ini:

```dart
fontFamily: AppTheme.sans,
fontSize: 16,
fontWeight: FontWeight.w600,
```

Ganti menjadi:

```dart
fontFamily: AppTheme.sans,
fontSize: 18,
fontWeight: FontWeight.w600,
```

**Hasilnya.** Tulisan di semua tombol membesar.

### Mengganti jarak isi kartu

Cari kode ini:

```dart
this.padding = const EdgeInsets.all(16),
```

Ganti menjadi:

```dart
this.padding = const EdgeInsets.all(20),
```

**Hasilnya.** Isi semua kartu lebih longgar. `padding` adalah jarak antara garis kartu dan isinya.

### Menebalkan progress bar

Cari kode ini:

```dart
minHeight: 8,
```

Ganti menjadi:

```dart
minHeight: 12,
```

**Hasilnya.** Progress bar di Home dan kuis menjadi lebih tebal.

### Mengganti tulisan nama di kiri atas

Cari kode ini:

```dart
'YoPython',
style: TextStyle(fontSize: 17, fontWeight: FontWeight.w600),
```

Ganti menjadi:

```dart
'YoPython 2026',
style: TextStyle(fontSize: 17, fontWeight: FontWeight.w600),
```

**Hasilnya.** Tulisan di samping logo berubah di Home, Peringkat, Profil, Ringkasan, dan Nyawa Habis.

## Hati-hati

- Perubahan di sini berlaku ke seluruh aplikasi. Setelah mengubah, buka Home, satu soal kuis, dan Ringkasan untuk memastikan semuanya tetap rapi.
- `showSoon` di bagian paling bawah sudah tidak dipakai layar mana pun.

## Terhubung dengan

- `widgets/motion.dart` : efek mengecil saat tombol ditekan
- `theme/app_theme.dart` : warna dan lengkungan sudut
