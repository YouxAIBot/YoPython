import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import '../../widgets/motion.dart';
import 'quiz_screen.dart';

/// 11 Ringkasan lesson. Semua angka (XP, streak, target) berasal dari hasil POST /attempts/{id}/finish.
class SummaryScreen extends StatelessWidget {
  final Lesson? lesson; // null = latihan ulang atau tes lompat
  final Unit? skipTo; // unit yang dituju tes lompat
  final FinishResult result;
  final List<AnswerResult> wrong; // soal yang salah di percobaan pertama
  final Duration duration;
  const SummaryScreen({
    super.key,
    required this.lesson,
    this.skipTo,
    required this.result,
    required this.wrong,
    required this.duration,
  });

  @override
  Widget build(BuildContext context) {
    final skip = skipTo;
    final practice = lesson == null && skip == null;
    final name = skip == null
        ? lesson?.title
        : 'Tes lompat ke Unit ${skip.number}';
    final user = result.user;
    final acc = result.total == 0
        ? 0
        : (result.correct * 100 / result.total).round();
    final time =
        '${duration.inMinutes}:${(duration.inSeconds % 60).toString().padLeft(2, '0')}';
    final subtitle = practice
        ? 'Latihan ulang · ${result.correct} dari ${result.total} soal benar'
        : result.isTest
        ? '$name · ${result.correct} dari ${result.total} benar · batas lulus ${result.passPercent}%'
        : '$name · ${result.correct} dari ${result.total} soal benar';
    final title = practice
        ? 'Latihan selesai'
        : result.isTest
        ? (result.passed! ? 'Lulus!' : 'Belum lulus')
        : (result.perfect ? 'Sempurna!' : 'Lesson selesai');

    const valueStyle = TextStyle(fontSize: 20, fontWeight: FontWeight.w500);
    Widget row(String k, Widget v) => Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        children: [
          Text(k, style: const TextStyle(color: AppColors.muted)),
          const Spacer(),
          v,
        ],
      ),
    );
    Widget kv(String k, String v) => row(k, Text(v, style: valueStyle));
    const divider = Divider(height: 1, color: AppColors.rule);

    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: 16),
              child: SizedBox(height: 56, child: Row(children: [Brand()])),
            ),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 0),
                children: [
                  Align(
                    alignment: Alignment.centerLeft,
                    child: Pop(
                      child: Text(
                        title,
                        style: AppText.h1.copyWith(
                          fontSize: 32,
                          color: result.passed == false
                              ? AppColors.negInk
                              : null,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(subtitle, style: AppText.lead),
                  if (skip != null) ...[
                    const SizedBox(height: 8),
                    Text(
                      result.passed == true
                          ? 'Unit ${skip.number} (${skip.title}) dan semua unit sebelumnya sekarang terbuka. Kerjakan lesson di dalamnya untuk mendapat XP.'
                          : 'Unit ${skip.number} masih terkunci. Pelajari pembahasannya, lalu coba lagi dengan soal yang berbeda.',
                      style: AppText.body,
                    ),
                  ],
                  if (result.timeUp) ...[
                    const SizedBox(height: 4),
                    const Text(
                      'Waktu habis. Soal yang belum dijawab dihitung salah.',
                      style: AppText.small,
                    ),
                  ],
                  const SizedBox(height: 20),
                  CardBox(
                    padding: EdgeInsets.zero,
                    child: Column(
                      children: [
                        if (skip == null) ...[
                          row(
                            'XP didapat',
                            CountUp(
                              result.xpEarned,
                              prefix: '+',
                              style: valueStyle,
                            ),
                          ),
                          divider,
                        ],
                        kv('Akurasi', '$acc%'),
                        divider,
                        kv('Waktu', time),
                        divider,
                        kv('Streak', '${user.streak} hari'),
                      ],
                    ),
                  ),
                  if (result.review.isNotEmpty) ...[
                    const SizedBox(height: 20),
                    const Text('Pembahasan', style: AppText.h2),
                    const SizedBox(height: 8),
                    for (final (i, r) in result.review.indexed)
                      _ReviewCard(number: i + 1, item: r),
                  ],
                  if (wrong.isNotEmpty) ...[
                    const SizedBox(height: 20),
                    CardBox(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Sempat salah', style: AppText.h2),
                          const SizedBox(height: 6),
                          for (final r in wrong)
                            Padding(
                              padding: const EdgeInsets.symmetric(vertical: 4),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Expanded(child: Text(r.question.prompt)),
                                  const SizedBox(width: 12),
                                  Flexible(
                                    child: Text(
                                      r.chosenText ?? '',
                                      textAlign: TextAlign.right,
                                      style: AppText.small.copyWith(
                                        fontFamily: AppTheme.mono,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          const SizedBox(height: 4),
                          const Text(
                            'Soal yang masih salah masuk ke "Ulangi soal yang salah" di Home.',
                            style: AppText.small,
                          ),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
              child: Column(
                children: [
                  if (result.passed == false) ...[
                    AppButton(
                      'Coba lagi',
                      onPressed: () => Navigator.of(context).pushReplacement(
                        MaterialPageRoute(
                          builder: (_) => skip == null
                              ? QuizScreen.lesson(lesson: lesson!)
                              : QuizScreen.skip(skipTo: skip),
                        ),
                      ),
                    ),
                    const SizedBox(height: 10),
                  ],
                  AppButton(
                    'Kembali ke Home',
                    kind: result.passed == false
                        ? BtnKind.ghost
                        : BtnKind.primary,
                    onPressed: () => Navigator.of(context).pop(),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Satu soal di pembahasan final: soal, jawaban yang benar, dan penjelasannya.
class _ReviewCard extends StatelessWidget {
  final int number;
  final ReviewItem item;
  const _ReviewCard({required this.number, required this.item});

  /// Jawaban yang benar dalam bentuk teks, sesuai jenis soal.
  String get _answer {
    final q = item.question;
    final s = item.solution;
    return switch (q) {
      ParsonsQuestion p => [
        for (final i in s.order ?? const <int>[]) p.bank[i],
      ].join('\n'),
      WriteCodeQuestion _ => s.code ?? '',
      SpotBugQuestion b =>
        'Baris ${(s.line ?? 0) + 1} diganti: ${b.choices[s.choice ?? 0]}',
      ChoiceQuestion c => c.choices[s.choice ?? 0],
    };
  }

  @override
  Widget build(BuildContext context) {
    final ok = item.correct;
    final ink = ok ? AppColors.posInk : AppColors.negInk;
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: CardBox(
        borderColor: ok ? AppColors.pos : AppColors.neg,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(
                  ok ? Icons.check_circle : Icons.cancel,
                  color: ink,
                  size: 20,
                ),
                const SizedBox(width: 6),
                Text(
                  'Soal $number · ${ok ? 'benar' : (item.answered ? 'salah' : 'tidak dijawab')}',
                  style: TextStyle(fontWeight: FontWeight.w600, color: ink),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(item.question.prompt),
            const SizedBox(height: 8),
            const Text('Jawaban yang benar:', style: AppText.small),
            Text(_answer, style: AppText.mono),
            if (item.note.isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(item.note, style: AppText.small),
            ],
          ],
        ),
      ),
    );
  }
}
