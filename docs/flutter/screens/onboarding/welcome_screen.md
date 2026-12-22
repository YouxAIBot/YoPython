# welcome_screen.dart

**Layar sambutan**

Lokasi: `mobile/lib/screens/onboarding/welcome_screen.dart`

Di aplikasi: Layar gelap pertama untuk pemain yang belum login, berisi judul besar, contoh soal, dan tombol "Mulai belajar".

## Fungsinya

Memperkenalkan aplikasi dan mengarahkan pemain ke pendaftaran atau login. Tidak ada data dari server di layar ini.

## Peta layar

| Yang terlihat di layar | Kodenya |
|---|---|
| Logo dan nama di kiri atas | `YoMark(size: 32)` dan `Text('YoPython')` |
| Tombol "Lewati" | `TextButton` pertama |
| Judul besar | `Text` dengan `fontSize: 34` |
| Kartu contoh soal | `_HeroCard` |
| Tombol putih "Mulai belajar" | `AppButton` dengan `BtnKind.white` |
| "Saya sudah punya akun" | `TextButton` kedua |

## Isi file ini

| Bagian | Tugasnya | Kalau tidak ada |
|---|---|---|
| `goRegister` | Membuka layar pendaftaran, langsung di tab Daftar atau Masuk | Semua tombol tidak membuka apa pun |
| `_HeroCard` | Contoh soal, hanya hiasan | Pemain baru tidak punya gambaran bentuk soalnya |

## Kode penting

### Satu fungsi untuk tiga tombol

```dart
MaterialPageRoute(builder: (_) => RegisterScreen(startWithLogin: login)),
```

**Gunanya.** Nilai `login` menentukan tab yang terbuka. "Mulai belajar" membuka Daftar, "Saya sudah punya akun" membuka Masuk.

**Kalau tidak ada.** Pemain lama harus memindahkan tab sendiri.

## Mau mengubah sesuatu?

### Mengganti judul besar

Cari kode ini:

```dart
'Belajar Python lewat kuis singkat',
```

Ganti menjadi:

```dart
'Jago Python dari nol',
```

**Hasilnya.** Judul berubah. Judul yang pendek lebih aman di HP kecil.

### Mengganti kalimat di bawah judul

Cari kode ini:

```dart
'Tiga sampai lima menit sehari. Tanpa mengetik kode: susun, isi, dan tebak.',
```

Ganti menjadi:

```dart
'Tiga sampai lima menit sehari. Susun, tebak, dan tulis kodemu sendiri.',
```

**Hasilnya.** Kalimatnya sesuai dengan aplikasi sekarang, yang sudah punya soal Tulis kode.

### Mengganti isi kartu contoh

Cari kode ini:

```dart
line('total = 0'),
line('print(total)'),
line('total = total + 5'),
```

Ganti menjadi:

```dart
line('skor = 10'),
line('print(skor)'),
line('skor = skor + 5'),
```

**Hasilnya.** Baris contoh berubah. Ganti juga `'Susun baris agar mencetak 5'` menjadi `15` supaya cocok.

### Mengatur jarak tepi layar

Cari kode ini:

```dart
padding: const EdgeInsets.fromLTRB(20, 8, 20, 16),
```

Ganti menjadi:

```dart
padding: const EdgeInsets.fromLTRB(28, 8, 28, 16),
```

**Hasilnya.** Isi lebih menjorok ke dalam. Urutan angkanya kiri, atas, kanan, bawah.

## Hati-hati

- Kartu contoh tidak bisa diketuk. Itu memang disengaja.

## Terhubung dengan

- `screens/onboarding/register_screen.dart` : tujuan ketiga tombol
