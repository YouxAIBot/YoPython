import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import '../../widgets/motion.dart';

/// 11 Ringkasan lesson. Semua angka (XP, streak, target) berasal dari hasil POST /attempts/{id}/finish.
class SummaryScreen extends StatelessWidget {
  final Lesson? lesson; // null = latihan ulang
  final FinishResult result;
  final List<AnswerResult> wrong; // soal yang salah di percobaan pertama
  final Duration duration;
  const SummaryScreen({
    super.key,
    required this.lesson,
    required this.result,
    required this.wrong,
    required this.duration,
  });

  @override
  Widget build(BuildContext context) {
    final practice = lesson == null;
    final user = result.user;
    final acc = result.total == 0
        ? 0
        : (result.correct * 100 / result.total).round();
    final time =
        '${duration.inMinutes}:${(duration.inSeconds % 60).toString().padLeft(2, '0')}';
    final subtitle = practice
        ? 'Latihan ulang · ${result.correct} dari ${result.total} soal benar'
        : '${lesson!.title} · ${result.correct} dari ${result.total} soal benar';
    final target = user.dailyTarget == 0 ? 1 : user.dailyTarget;
    final progress = (user.dailyXp / target).clamp(0.0, 1.0);
    final left = target - user.dailyXp;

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
                        practice
                            ? 'Latihan selesai'
                            : (result.perfect ? 'Sempurna!' : 'Lesson selesai'),
                        style: AppText.h1.copyWith(fontSize: 32),
                      ),
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(subtitle, style: AppText.lead),
                  const SizedBox(height: 20),
                  CardBox(
                    padding: EdgeInsets.zero,
                    child: Column(
                      children: [
                        row(
                          'XP didapat',
                          CountUp(
                            result.xpEarned,
                            prefix: '+',
                            style: valueStyle,
                          ),
                        ),
                        divider,
                        kv('Akurasi', '$acc%'),
                        divider,
                        kv('Waktu', time),
                        divider,
                        kv('Streak', '${user.streak} hari'),
                      ],
                    ),
                  ),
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
                  const SizedBox(height: 20),
                  CardBox(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Text('Target harian', style: AppText.h2),
                            const Spacer(),
                            Text(
                              '${user.dailyXp} dari ${user.dailyTarget} XP',
                              style: AppText.small,
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        ProgressTrack(progress),
                        const SizedBox(height: 8),
                        Text(
                          left <= 0
                              ? 'Target hari ini tercapai. Mantap!'
                              : '$left XP lagi untuk mencapai targetmu hari ini.',
                          style: AppText.small,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
              child: AppButton(
                'Kembali ke Home',
                onPressed: () => Navigator.of(context).pop(),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
