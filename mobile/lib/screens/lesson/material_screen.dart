import 'package:flutter/material.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../widgets/code_view.dart';
import '../../widgets/common.dart';
import 'quiz_screen.dart';

/// 05 Kartu Materi. Hanya menampilkan data lesson, jadi StatelessWidget.
class MaterialScreen extends StatelessWidget {
  final Lesson lesson;
  const MaterialScreen({super.key, required this.lesson});

  @override
  Widget build(BuildContext context) {
    final intro = lesson.intro;
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            SizedBox(
              height: 56,
              child: Row(
                children: [
                  IconButton(
                    tooltip: 'Keluar dari lesson',
                    icon: const Icon(Icons.close),
                    onPressed: () => Navigator.pop(context),
                  ),
                  Expanded(
                    child: Center(child: Text(lesson.title, style: AppText.h2)),
                  ),
                  const SizedBox(width: 48),
                ],
              ),
            ),
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
                children: [
                  Text(intro.heading, style: AppText.h1.copyWith(fontSize: 26)),
                  const SizedBox(height: 18),
                  Text(intro.body, style: AppText.body),
                  if (intro.code.isNotEmpty) ...[
                    const SizedBox(height: 18),
                    CodeBlock(intro.code),
                    const SizedBox(height: 12),
                    OutputBox(intro.output),
                  ],
                  if (lesson.isTimed) ...[
                    const SizedBox(height: 18),
                    CardBox(
                      borderColor: AppColors.amber,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(lesson.kindLabel, style: AppText.h2),
                          const SizedBox(height: 6),
                          Text(
                            '${lesson.questions.length} soal · ${lesson.minutes} menit · lulus minimal ${lesson.passPercent}%',
                            style: AppText.body,
                          ),
                          const SizedBox(height: 6),
                          const Text(
                            'Nyawa tidak berkurang. Benar/salah dan pembahasannya tampil setelah selesai, jadi baca setiap soal dengan teliti.',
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
              child: AppButton(
                lesson.isTimed
                    ? 'Mulai ${lesson.kindLabel.toLowerCase()}'
                    : 'Mulai kuis',
                onPressed: () => Navigator.of(context).pushReplacement(
                  MaterialPageRoute(
                    builder: (_) => QuizScreen.lesson(lesson: lesson),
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
