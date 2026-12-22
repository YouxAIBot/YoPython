import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../models/models.dart';
import '../../services/api_client.dart';
import '../../state/app_state.dart';
import '../../theme/app_theme.dart';
import '../../widgets/code_view.dart';
import '../../widgets/common.dart';
import '../../widgets/stat_bar.dart';
import '../../widgets/states.dart';
import '../lesson/material_screen.dart';
import '../lesson/no_hearts_screen.dart';
import '../lesson/quiz_screen.dart';
import '../lesson/skip_test_screen.dart';

/// 04 Home (learning path). Data dari GET /api/curriculum, dimuat ulang setiap sesi kuis selesai.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  CurriculumData? data;
  ApiException? error;

  @override
  void initState() {
    super.initState();
    _load();
    AppState.progressTick.addListener(_load);
  }

  @override
  void dispose() {
    AppState.progressTick.removeListener(_load);
    super.dispose();
  }

  Future<void> _load() async {
    if (error != null) setState(() => error = null);
    try {
      final api = ApiClient.instance;
      final results = await Future.wait([api.curriculum(), api.me()]);
      if (!mounted) return;
      AppState.user.value = results[1] as UserStats;
      setState(() => data = results[0] as CurriculumData);
    } on ApiException catch (e) {
      if (mounted) setState(() => error = e);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: SizedBox(
            height: 56,
            child: Row(
              children: [
                const Brand(),
                const Spacer(),
                StatBar(onTap: () => showHeartsSheet(context)),
              ],
            ),
          ),
        ),
        Expanded(child: _body()),
      ],
    );
  }

  Widget _body() {
    final err = error;
    if (err != null && data == null) {
      return err.isOffline
          ? OfflineView(onRetry: _load)
          : ErrorView(message: err.message, onRetry: _load);
    }
    final d = data;
    if (d == null) return const YoLoader(message: 'Memuat materi...');
    if (d.units.isEmpty) {
      return const Center(
        child: Text('Belum ada materi yang terbit.', style: AppText.lead),
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
        children: [
          for (final track in d.tracks) ...[
            _TrackHeader(track: track, previous: _previousTitle(d, track)),
            const SizedBox(height: 24),
            for (final unit in track.units) ...[
              _UnitHeader(unit: unit),
              const SizedBox(height: 20),
              for (var i = 0; i < unit.lessons.length; i++)
                _PathItem(
                  lesson: unit.lessons[i],
                  last: i == unit.lessons.length - 1,
                ),
              const SizedBox(height: 28),
            ],
          ],
          ValueListenableBuilder<UserStats?>(
            valueListenable: AppState.user,
            builder: (context, user, _) {
              final count = user?.wrongToPractice ?? 0;
              if (count == 0) return const SizedBox.shrink();
              return CardBox(
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 14,
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Ulangi soal yang salah',
                            style: AppText.h2,
                          ),
                          Text(
                            '$count soal · tanpa nyawa',
                            style: AppText.small,
                          ),
                        ],
                      ),
                    ),
                    SizedBox(
                      width: 84,
                      child: AppButton(
                        'Mulai',
                        kind: BtnKind.ghost,
                        height: 40,
                        onPressed: () => Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const QuizScreen.practice(),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }
}

String? _previousTitle(CurriculumData d, Track track) {
  final i = d.tracks.indexOf(track);
  return i > 0 ? d.tracks[i - 1].title : null;
}

/// Spanduk tahap (Beginner 1, Beginner 2, ...). Tahap yang terkunci tampil redup dengan gembok.
class _TrackHeader extends StatelessWidget {
  final Track track;
  final String? previous;
  const _TrackHeader({required this.track, required this.previous});

  @override
  Widget build(BuildContext context) {
    final locked = track.locked;
    final lessons = track.lessons;
    final done = lessons.where((l) => l.status == LessonStatus.done).length;
    final ink = locked ? AppColors.muted : AppColors.surface;
    final desc = track.description;
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: locked ? AppColors.raised : AppColors.accent,
        borderRadius: BorderRadius.circular(AppTheme.radius * 2),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  track.title,
                  style: AppText.h1.copyWith(color: ink),
                ),
              ),
              if (locked) Icon(Icons.lock_outline, color: ink),
            ],
          ),
          if (desc != null && desc.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(desc, style: AppText.small.copyWith(color: ink)),
          ],
          const SizedBox(height: 10),
          Text(
            locked && previous != null
                ? 'Terbuka setelah semua lesson di $previous selesai, atau lewat tes lompat'
                : '$done dari ${lessons.length} lesson selesai',
            style: AppText.small.copyWith(
              color: ink,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}

class _UnitHeader extends StatelessWidget {
  final Unit unit;
  const _UnitHeader({required this.unit});

  @override
  Widget build(BuildContext context) {
    final total = unit.lessons.length;
    final done = unit.lessons
        .where((l) => l.status == LessonStatus.done)
        .length;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text('Unit ${unit.number} · ${unit.title}', style: AppText.h1),
        const SizedBox(height: 8),
        Row(
          children: [
            Expanded(child: ProgressTrack(total == 0 ? 0 : done / total)),
            const SizedBox(width: 12),
            Text('$done dari $total lesson', style: AppText.small),
          ],
        ),
        if (unit.skipTest case final test?) ...[
          const SizedBox(height: 12),
          AppButton(
            'Lompat ke Unit ${unit.number}',
            kind: BtnKind.ghost,
            height: 44,
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => SkipTestScreen(unit: unit, test: test),
              ),
            ),
          ),
        ],
      ],
    );
  }
}

class _PathItem extends StatelessWidget {
  final Lesson lesson;
  final bool last;
  const _PathItem({required this.lesson, required this.last});

  @override
  Widget build(BuildContext context) {
    final done = lesson.status == LessonStatus.done;
    final isCurrent = lesson.status == LessonStatus.current;
    final isOpen = lesson.status == LessonStatus.open;
    final locked = lesson.status == LessonStatus.locked;

    void open() {
      // FR-U-15: nyawa habis -> lesson tetap terlihat, tapi pemain diarahkan ke layar pemulihan nyawa.
      // Final dan mengulang lesson yang sudah tamat tidak memakai nyawa.
      if (!lesson.isTimed && !done && (AppState.user.value?.hearts ?? 1) <= 0) {
        Navigator.of(context)
            .push(MaterialPageRoute(builder: (_) => const NoHeartsScreen()));
        return;
      }
      Navigator.of(
        context,
      ).push(MaterialPageRoute(builder: (_) => MaterialScreen(lesson: lesson)));
    }

    final Widget node;
    if (done) {
      node = _node(
        AppColors.accent,
        null,
        const Icon(Icons.check, color: Colors.white, size: 20),
      );
    } else if (isCurrent || isOpen) {
      node = _node(
        AppColors.soft,
        AppColors.accent,
        Icon(
          lesson.isTimed ? Icons.flag : Icons.play_arrow,
          color: AppColors.accent,
          size: 20,
        ),
      );
    } else {
      node = _node(
        AppColors.raised,
        null,
        const Icon(Icons.lock_outline, color: AppColors.muted, size: 18),
      );
    }
    final connector = last
        ? const SizedBox(height: 0)
        : Expanded(
            child: Container(
              width: 3,
              margin: const EdgeInsets.symmetric(vertical: 2),
              decoration: BoxDecoration(
                color: done ? AppColors.accent : AppColors.track,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          );

    final Widget content;
    if (isCurrent) {
      content = Padding(
        padding: const EdgeInsets.only(bottom: 22),
        child: CardBox(
          borderColor: AppColors.accent,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                lesson.title,
                style: const TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w600,
                ),
              ),
              Text(
                lesson.isTimed
                    ? '${lesson.kindLabel} · ${lesson.questions.length} soal · ${lesson.minutes} menit · lulus ${lesson.passPercent}%'
                    : 'Lesson ${lesson.number} · ${lesson.questions.length} soal · sekitar ${lesson.minutes} menit',
                style: AppText.small,
              ),
              if (lesson.intro.code.isNotEmpty) ...[
                const SizedBox(height: 12),
                CodeBlock([lesson.intro.code.last], fontSize: 14),
              ],
              const SizedBox(height: 12),
              AppButton(
                lesson.isTimed
                    ? 'Mulai ${lesson.kindLabel.toLowerCase()}'
                    : 'Mulai lesson ${lesson.number}',
                onPressed: open,
              ),
            ],
          ),
        ),
      );
    } else {
      final label = lesson.kindLabel;
      final meta = done
          ? '$label · selesai, ${lesson.bestCorrect ?? 0} dari ${lesson.questions.length} benar'
          : isOpen
          ? '$label · terbuka, ${lesson.questions.length} soal'
          : (lesson.questions.isEmpty
                ? '$label · soal sedang disiapkan'
                : '$label · terbuka setelah lesson sebelumnya selesai');
      content = Padding(
        padding: EdgeInsets.only(top: 6, bottom: last ? 0 : 22),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              lesson.title,
              style: TextStyle(
                fontSize: 16,
                fontWeight: done ? FontWeight.w600 : FontWeight.w500,
                color: locked ? AppColors.muted : AppColors.text,
              ),
            ),
            Text(meta, style: AppText.small),
          ],
        ),
      );
    }

    return InkWell(
      borderRadius: BorderRadius.circular(AppTheme.radius),
      onTap: isCurrent
          ? null
          : () {
              if (locked) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text(
                      'Terkunci. Selesaikan lesson sebelumnya, atau pakai tombol Lompat di judul unitnya.',
                    ),
                  ),
                );
              } else {
                open(); // lesson selesai bisa diulang, lesson terbuka bisa dikerjakan
              }
            },
      child: IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Column(children: [node, connector]),
            const SizedBox(width: 14),
            Expanded(child: content),
          ],
        ),
      ),
    );
  }

  Widget _node(Color bg, Color? ring, Widget icon) => Container(
    width: 40,
    height: 40,
    decoration: BoxDecoration(
      color: bg,
      shape: BoxShape.circle,
      border: ring == null ? null : Border.all(color: ring, width: 2),
    ),
    child: Center(child: icon),
  );
}

/// Info nyawa saat status bar diketuk.
void showHeartsSheet(BuildContext context) {
  final user = AppState.user.value;
  final hearts = user?.hearts ?? 0;
  final max = user?.maxHearts ?? 5;
  showModalBottomSheet(
    context: context,
    backgroundColor: AppColors.surface,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
    ),
    builder: (ctx) => Padding(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Nyawa $hearts dari $max', style: AppText.h1),
          const SizedBox(height: 8),
          Row(
            children: [
              for (var i = 0; i < max; i++)
                Padding(
                  padding: const EdgeInsets.only(right: 6),
                  child: Icon(
                    i < hearts ? Icons.favorite : Icons.favorite_border,
                    color: AppColors.neg,
                    size: 28,
                  ),
                ),
            ],
          ),
          const SizedBox(height: 12),
          const Text(
            'Setiap jawaban salah mengurangi satu nyawa. Nyawa pulih sendiri, satu tiap 5 menit.',
            style: AppText.lead,
          ),
          const SizedBox(height: 4),
          Text(
            'Streak ${user?.streak ?? 0} hari · ${user?.xp ?? 0} XP total',
            style: AppText.small,
          ),
        ],
      ),
    ),
  );
}
