// Model data YoPython. Semua isinya datang dari API Laravel (lihat models/api_models.dart).
// Kunci jawaban TIDAK ada di sini (NFR-13): benar/salah ditentukan server lewat POST /attempts/{id}/answer.

class Unit {
  final int id;
  final int number;
  final String title;
  final List<Lesson> lessons;
  final SkipTestInfo? skipTest; // null = tidak bisa dituju lewat tes lompat
  const Unit({
    required this.id,
    required this.number,
    required this.title,
    required this.lessons,
    this.skipTest,
  });
}

/// Keterangan tes lompat ke sebuah unit, isinya ditentukan server.
class SkipTestInfo {
  final int questions;
  final int timeLimitSeconds;
  final int passPercent;
  final int unitCount; // banyaknya unit yang diuji
  const SkipTestInfo({
    required this.questions,
    required this.timeLimitSeconds,
    required this.passPercent,
    required this.unitCount,
  });

  int get minutes => (timeLimitSeconds / 60).ceil();
  int get minCorrect => (questions * passPercent + 99) ~/ 100;
  String get coverage =>
      unitCount == 1 ? 'unit pertama' : '$unitCount unit sebelumnya';
}

/// Tahap belajar, contoh "Beginner 1" (dasar) dan "Beginner 2" (dasar lanjutan).
class Track {
  final int number;
  final String title;
  final String? description;
  final List<Unit> units;
  const Track({
    required this.number,
    required this.title,
    required this.description,
    required this.units,
  });

  List<Lesson> get lessons => [for (final u in units) ...u.lessons];

  /// Tahap terkunci kalau belum ada satu pun lesson yang terbuka.
  bool get locked => lessons.every((l) => l.status == LessonStatus.locked);
}

/// Status lesson di Home (FR-U-11). open = belum dikerjakan tapi terbuka lewat tes lompat.
enum LessonStatus { done, current, open, locked }

class Lesson {
  final String id; // contoh: 'u2l1'
  final int unitNumber;
  final int number;
  final String title;
  final LessonStatus status;
  final int?
  bestCorrect; // jumlah benar terbaik, null kalau belum pernah selesai
  final LessonIntro intro;
  final List<Question> questions;
  final String kind; // lesson | final (final topik) | exam (ujian tahap)
  final int? timeLimitSeconds; // hanya untuk final dan ujian
  final int? passPercent; // hanya untuk final dan ujian
  const Lesson({
    required this.id,
    required this.unitNumber,
    required this.number,
    required this.title,
    required this.status,
    required this.bestCorrect,
    required this.intro,
    required this.questions,
    this.kind = 'lesson',
    this.timeLimitSeconds,
    this.passPercent,
  });

  /// Final topik dan ujian tahap: berwaktu, tanpa nyawa, pembahasan di akhir.
  bool get isTimed => kind != 'lesson';

  String get kindLabel => switch (kind) {
    'exam' => 'Ujian tahap',
    'final' => 'Final topik',
    _ => 'Lesson $number',
  };

  int get minutes => isTimed
      ? ((timeLimitSeconds ?? 0) / 60).ceil()
      : (questions.length * 0.8).ceil();
}

/// Kartu materi singkat sebelum kuis.
class LessonIntro {
  final String heading;
  final String body;
  final List<String> code;
  final String output;
  const LessonIntro({
    required this.heading,
    required this.body,
    required this.code,
    required this.output,
  });
}

/// Semua tipe soal turunan dari Question.
sealed class Question {
  final String id;
  final String prompt; // judul soal, contoh: "Apa yang dicetak kode ini?"
  final String? targetOutput; // hasil yang muncul kalau kodenya benar (tidak ada di soal prediksi output)
  const Question({required this.id, required this.prompt, this.targetOutput});

  String get kindLabel;
}

/// Susun kode: ketuk baris dari bank untuk mengisi slot.
class ParsonsQuestion extends Question {
  final List<String> fixedTop; // baris yang sudah terpasang di atas
  final List<String> bank; // baris yang bisa dipilih (termasuk pengecoh)
  final int answerLength; // jumlah slot yang harus diisi
  const ParsonsQuestion({
    required super.id,
    required super.prompt,
    super.targetOutput,
    required this.fixedTop,
    required this.bank,
    required this.answerLength,
  });

  @override
  String get kindLabel => 'Susun kode';
}

/// Tulis kode: pemain mengetik kode sendiri sampai hasilnya sama dengan target output.
/// [fix] = soal Perbaiki kode: editor berisi kode yang salah, pemain mengetik perbaikannya.
class WriteCodeQuestion extends Question {
  final List<String>
  starter; // kode awal (atau kode salah) yang sudah terisi di editor
  final bool fix;
  const WriteCodeQuestion({
    required super.id,
    required super.prompt,
    super.targetOutput,
    required this.starter,
    this.fix = false,
  });

  @override
  String get kindLabel => fix ? 'Perbaiki kode' : 'Tulis kode';
}

/// Soal pilihan (isian, temukan bug, prediksi output) punya pola yang sama.
sealed class ChoiceQuestion extends Question {
  final List<String> code;
  final List<String> choices;
  const ChoiceQuestion({
    required super.id,
    required super.prompt,
    super.targetOutput,
    required this.code,
    required this.choices,
  });
}

/// Isi bagian kosong. Baris kode memakai `___` untuk kotak kosong.
class FillQuestion extends ChoiceQuestion {
  const FillQuestion({
    required super.id,
    required super.prompt,
    super.targetOutput,
    required super.code,
    required super.choices,
  });

  @override
  String get kindLabel => 'Isi bagian kosong';
}

/// Temukan bug (dua langkah, PRD §6): ketuk baris yang salah, lalu pilih perbaikannya.
class SpotBugQuestion extends ChoiceQuestion {
  const SpotBugQuestion({
    required super.id,
    required super.prompt,
    super.targetOutput,
    required super.code,
    required super.choices,
  });

  @override
  String get kindLabel => 'Temukan bug';
}

/// Prediksi output.
class OutputQuestion extends ChoiceQuestion {
  const OutputQuestion({
    required super.id,
    required super.prompt,
    required super.code,
    required super.choices,
  });

  @override
  String get kindLabel => 'Prediksi output';
}

/// Jawaban yang benar, dikirim server SETELAH pemain menjawab.
class Solution {
  final int? choice; // soal pilihan
  final int? line; // temukan bug: baris yang salah (mulai 0)
  final List<int>? order; // susun kode: urutan indeks bank
  final String? code; // tulis kode: contoh jawaban yang benar
  const Solution({this.choice, this.line, this.order, this.code});
}

/// Hasil pemeriksaan satu jawaban dari server.
class AnswerCheck {
  final bool correct;
  final String note; // penjelasan dari tim kurikulum
  final Solution solution;
  final int? hearts; // null di final (final tidak memakai nyawa)
  final Duration? nextHeartIn;
  final bool retryLater; // soal ini akan muncul lagi di akhir sesi (FR-U-30)
  final bool
  hidden; // final: jawaban hanya disimpan, hasilnya dibuka di ringkasan
  const AnswerCheck({
    required this.correct,
    required this.note,
    required this.solution,
    required this.hearts,
    required this.nextHeartIn,
    required this.retryLater,
    this.hidden = false,
  });
}

/// Pembahasan satu soal di ringkasan final.
class ReviewItem {
  final Question question;
  final bool answered;
  final bool correct;
  final Solution solution;
  final String note;
  const ReviewItem({
    required this.question,
    required this.answered,
    required this.correct,
    required this.solution,
    required this.note,
  });
}

/// Hasil satu soal di dalam sesi kuis (untuk ringkasan).
class AnswerResult {
  final Question question;
  final bool correct;
  final String? chosenText; // jawaban pengguna
  const AnswerResult(this.question, this.correct, this.chosenText);
}
