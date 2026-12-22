import 'package:flutter/material.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import 'quiz_screen.dart';

/// Penjelasan sebelum tes lompat ke unit yang masih terkunci.
class SkipTestScreen extends StatelessWidget {
  final Unit unit; // unit yang dituju
  final SkipTestInfo test;
  const SkipTestScreen({super.key, required this.unit, required this.test});

  @override
  Widget build(BuildContext context) {
    final rules = [
      (
        Icons.quiz_outlined,
        '${test.questions} soal acak dari ${test.coverage}',
      ),
      (Icons.timer_outlined, 'Waktu ${test.minutes} menit'),
      (
        Icons.flag_outlined,
        'Lulus kalau minimal ${test.passPercent}% benar (${test.minCorrect} soal)',
      ),
      (Icons.favorite_border, 'Nyawa tidak berkurang'),
      (
        Icons.star_border,
        'Tes ini tidak memberi XP. XP didapat saat kamu mengerjakan lesson di unit yang terbuka',
      ),
    ];
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            SizedBox(
              height: 56,
              child: Row(
                children: [
                  IconButton(
                    tooltip: 'Kembali',
                    icon: const Icon(Icons.close),
                    onPressed: () => Navigator.pop(context),
                  ),
                  const Expanded(
                    child: Center(child: Text('Tes lompat', style: AppText.h2)),
                  ),
                  const SizedBox(width: 48),
                ],
              ),
            ),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
                children: [
                  Text(
                    'Lompat ke Unit ${unit.number}: ${unit.title}',
                    style: AppText.h1.copyWith(fontSize: 26),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    'Sudah paham materi sebelumnya? Kalau lulus, Unit ${unit.number} dan semua unit sebelumnya langsung terbuka.',
                    style: AppText.body,
                  ),
                  const SizedBox(height: 18),
                  CardBox(
                    child: Column(
                      children: [
                        for (final (icon, text) in rules)
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 8),
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Icon(icon, color: AppColors.accent, size: 22),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Text(text, style: AppText.body),
                                ),
                              ],
                            ),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Benar/salah baru tampil di akhir. Kalau belum lulus, kamu bisa mencoba lagi dengan soal yang berbeda.',
                    style: AppText.small,
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
              child: AppButton(
                'Mulai tes',
                onPressed: () => Navigator.of(context).pushReplacement(
                  MaterialPageRoute(
                    builder: (_) => QuizScreen.skip(skipTo: unit),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
