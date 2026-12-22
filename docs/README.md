# Dokumentasi YoPython

Mulai dari sini. Setiap dokumen menjawab satu pertanyaan, jadi buka yang perlu saja.

| Pertanyaan | Buka |
|---|---|
| Fitur X ada di file mana, dari layar sampai database? | [PETA-FITUR.md](PETA-FITUR.md) |
| Endpoint ini menerima dan mengirim apa? Field ini jadi apa di Flutter? | [API-DAN-DATA.md](API-DAN-DATA.md) |
| Ada yang error. Mulai cek dari mana? | [DEBUG.md](DEBUG.md) |
| Goals-nya apa, apa yang sudah, belum, atau apa keputusannya? | [STATUS.md](STATUS.md) |
| Aturan kerja dan larangan | [../CLAUDE.md](../CLAUDE.md) |
| Kenapa aplikasi ini dibuat dan apa syaratnya? | [BRD.md](BRD.md) (versi PDF ada di folder ini) |
| Bagaimana setiap fitur bekerja dari sisi pemain dan admin? | [PRD.md](PRD.md) (versi PDF ada di folder ini) |
| File Dart ini fungsinya apa, dan bagaimana mengubah warna, teks, atau jaraknya? | [flutter/README.md](flutter/README.md) |

## Gambaran sistem

```mermaid
flowchart LR
  subgraph HP["mobile/ (Flutter)"]
    S[screens] --> AC[ApiClient]
    AC --> M[models]
    M --> S
    AS[AppState] --> S
  end
  subgraph BE["backend/ (Laravel)"]
    R[routes/api.php] --> C[Controllers/Api]
    C --> G[GameService]
    G --> CN[CodeNormalizer]
    G --> CJ[CodeJudge + MiniPython]
    G --> E[Models]
    F[Filament /admin] --> E
    F --> PA[PlayerAdmin]
    PA --> E
    SD[CurriculumSeeder] --> E
  end
  J[(curriculum.json)] --> SD
  AC -- "JSON + Bearer token" --> R
  E --> DB[(MariaDB)]
```

Tiga aturan yang menjelaskan hampir semua letak kode:

1. **Flutter tidak menilai apa pun.** Benar/salah, XP, nyawa, streak, dan waktu final dihitung di `GameService`.
2. **Semua panggilan API lewat `ApiClient`**, dan semua JSON diubah jadi objek di `models/api_models.dart`.
3. **Angka aturan game hanya di `backend/config/yopython.php`**, materi hanya di `backend/database/data/curriculum.json`.

## Menjaga dokumen tetap benar

Dokumen diperbarui di perubahan yang sama dengan kodenya:

| Yang berubah | Perbarui |
|---|---|
| File di `mobile/lib` | Dokumen dengan nama yang sama di `flutter/` |
| Aturan atau fitur untuk pemain dan admin | BRD.md dan PRD.md, lalu PDF-nya |
| Layar, service, atau test fitur | Baris fitur itu di PETA-FITUR.md |
| Endpoint, field JSON, kolom tabel, kode error | API-DAN-DATA.md |
| Fitur selesai, batal, atau aturan bisnis berubah | STATUS.md (keputusan dan keterbatasan) |
| Bug yang butuh waktu lama ditemukan | Satu baris gejala di DEBUG.md |

Dokumen menyebut nama file dan nama fungsi, bukan nomor baris, supaya tidak cepat basi.
Kalau dokumen dan kode berbeda, **kode yang benar**; perbaiki dokumennya.

Terakhir dicocokkan dengan kode: 22 Desember 2026, commit `07730aa`.
