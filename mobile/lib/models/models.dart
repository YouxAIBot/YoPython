// Model data YoPython. Semua isinya datang dari API Laravel (lihat models/api_models.dart).
// Kunci jawaban TIDAK ada di sini (NFR-13): benar/salah ditentukan server lewat POST /attempts/{id}/answer.

class Unit {
  final int number;
  final String title;
  final List<Lesson> lessons;
  const Unit({
    required this.number,
    required this.title,
    required this.lessons,
  });
}

/// Status lesson di Home (FR-U-11).
enum LessonStatus { done, current, locked }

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
  const Lesson({
    required this.id,
    required this.unitNumber,
    required this.number,
    required this.title,
    required this.status,
    required this.bestCorrect,
    required this.intro,
    required this.questions,
  });

  int get minutes => (questions.length * 0.8).ceil();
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
  const Solution({this.choice, this.line, this.order});
}

/// Hasil pemeriksaan satu jawaban dari server.
class AnswerCheck {
  final bool correct;
  final String note; // penjelasan dari tim kurikulum
  final Solution solution;
  final int hearts;
  final Duration? nextHeartIn;
  final bool retryLater; // soal ini akan muncul lagi di akhir sesi (FR-U-30)
  const AnswerCheck({
    required this.correct,
    required this.note,
    required this.solution,
    required this.hearts,
    required this.nextHeartIn,
    required this.retryLater,
  });
}

/// Hasil satu soal di dalam sesi kuis (untuk ringkasan).
class AnswerResult {
  final Question question;
  final bool correct;
  final String? chosenText; // jawaban pengguna
  const AnswerResult(this.question, this.correct, this.chosenText);
}
