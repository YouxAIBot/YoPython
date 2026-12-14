import 'package:flutter/material.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import 'fill_view.dart';
import 'output_view.dart';
import 'parsons_view.dart';
import 'spot_bug_view.dart';
import 'write_code_view.dart';

/// Jawaban yang sedang dipilih pengguna. Benar/salahnya ditentukan server, bukan di sini.
class QAnswer {
  final bool ready; // tombol Periksa boleh aktif
  final int? choice; // indeks pilihan (soal pilihan dan temukan bug)
  final int? line; // baris yang diketuk (temukan bug)
  final List<int>? order; // urutan indeks bank (susun kode)
  final String? code; // kode yang diketik (tulis kode)
  final String? text; // jawaban dalam bentuk teks, untuk ringkasan
  const QAnswer({
    required this.ready,
    this.choice,
    this.line,
    this.order,
    this.code,
    this.text,
  });
  static const empty = QAnswer(ready: false);
}

/// Memilih tampilan sesuai tipe soal. `switch` pada sealed class wajib lengkap,
/// jadi kalau nanti ada tipe soal baru, Dart akan mengingatkan di sini.
/// [solution] diisi setelah Periksa, untuk mewarnai jawaban benar dan salah.
Widget buildQuestionView({
  required Key key,
  required Question question,
  required bool locked,
  required Solution? solution,
  required ValueChanged<QAnswer> onChanged,
}) {
  return switch (question) {
    ParsonsQuestion q => ParsonsView(
      key: key,
      q: q,
      locked: locked,
      solution: solution,
      onChanged: onChanged,
    ),
    FillQuestion q => FillView(
      key: key,
      q: q,
      locked: locked,
      solution: solution,
      onChanged: onChanged,
    ),
    SpotBugQuestion q => SpotBugView(
      key: key,
      q: q,
      locked: locked,
      solution: solution,
      onChanged: onChanged,
    ),
    WriteCodeQuestion q => WriteCodeView(
      key: key,
      q: q,
      locked: locked,
      solution: solution,
      onChanged: onChanged,
    ),
    OutputQuestion q => OutputView(
      key: key,
      q: q,
      locked: locked,
      solution: solution,
      onChanged: onChanged,
    ),
  };
}

// ======================= Soal pilihan (dasar) =======================
/// Menyimpan pilihan dan menghitung warna tiap opsi. Dipakai bersama oleh tiga tipe soal pilihan (DRY).
mixin ChoiceLogic<T extends StatefulWidget> on State<T> {
  int? selected;
  ChoiceQuestion get cq;
  bool get locked;
  Solution? get solution;
  ValueChanged<QAnswer> get onChanged;

  int? get correctChoice => solution?.choice;

  /// Dipanggil ulang oleh temukan bug, yang juga butuh baris terpilih.
  void emit() => onChanged(
    QAnswer(
      ready: selected != null,
      choice: selected,
      text: selected == null ? null : cq.choices[selected!],
    ),
  );

  void pick(int i) {
    if (locked) return;
    setState(() => selected = i);
    emit();
  }

  OptState stateOf(int i) {
    if (!locked || correctChoice == null) {
      return i == selected ? OptState.selected : OptState.idle;
    }
    if (i == correctChoice) return OptState.correct; // tampilkan jawaban benar
    if (i == selected) return OptState.wrong;
    return OptState.dim;
  }

  Widget? tagOf(int i) {
    final right = correctChoice;
    if (!locked || right == null) return null;
    if (i == right && selected != right) {
      return const Pill(
        'Jawaban benar',
        bg: AppColors.posSoft,
        fg: AppColors.posInk,
      );
    }
    if (i == selected && selected != right) {
      return const Pill(
        'Pilihanmu',
        bg: AppColors.negSoft,
        fg: AppColors.negInk,
      );
    }
    return null;
  }

  Widget options({bool mono = true}) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      for (var i = 0; i < cq.choices.length; i++) ...[
        OptionTile(
          state: stateOf(i),
          onTap: () => pick(i),
          trailing: tagOf(i),
          child: Text(
            cq.choices[i],
            style: mono
                ? const TextStyle(fontFamily: AppTheme.mono, fontSize: 15)
                : null,
          ),
        ),
        const SizedBox(height: 12),
      ],
    ],
  );
}
