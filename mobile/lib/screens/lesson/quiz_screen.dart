import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../models/models.dart';
import '../../services/api_client.dart';
import '../../services/sound_service.dart';
import '../../state/app_state.dart';
import '../../theme/app_theme.dart';
import '../../widgets/code_view.dart';
import '../../widgets/common.dart';
import '../../widgets/motion.dart';
import '../../widgets/states.dart';
import 'no_hearts_screen.dart';
import 'question_views.dart';
import 'summary_screen.dart';

/// 06-10 Alur kuis: jawab, Periksa (dinilai server), umpan balik, lanjut.
/// Soal yang salah dimasukkan lagi ke akhir antrean sekali (FR-U-30).
/// Final topik, ujian tahap, dan tes lompat: ada hitung mundur, tanpa nyawa, dan jawaban hanya disimpan;
/// benar/salah dan pembahasannya baru tampil di ringkasan.
class QuizScreen extends StatefulWidget {
  final Lesson? lesson; // null = latihan ulang atau tes lompat
  final Unit? skipTo; // unit yang dituju tes lompat

  const QuizScreen.lesson({super.key, required Lesson this.lesson})
    : skipTo = null;

  const QuizScreen.skip({super.key, required Unit this.skipTo}) : lesson = null;

  /// Latihan ulang soal yang salah.
  const QuizScreen.practice({super.key}) : lesson = null, skipTo = null;

  bool get practice => lesson == null && skipTo == null;

  @override
  State<QuizScreen> createState() => _QuizScreenState();
}

enum _Phase { loading, answering, checking, feedback, finishing }

class _QuizScreenState extends State<QuizScreen> {
  QuizSession? session;
  ApiException? error;
  final List<Question> queue = [];
  int index = 0;
  QAnswer answer = QAnswer.empty;
  AnswerCheck? check;
  _Phase phase = _Phase.loading;
  final Map<String, AnswerResult> firstTry =
      {}; // jawaban pertama tiap soal, untuk ringkasan
  final Stopwatch watch = Stopwatch(); // lama satu sesi
  final Stopwatch questionWatch =
      Stopwatch(); // lama menjawab soal yang sedang tampil (FR-U-33)
  int wrongCount = 0; // naik tiap jawaban salah, memicu animasi getar
  late int hearts = AppState.user.value?.hearts ?? 5;
  Timer? timer; // hitung mundur final
  DateTime? deadline;
  int secondsLeft = 0;

  Question get q => queue[index];
  bool get isTest => session?.isTest ?? false;
  bool get usesHearts => session?.usesHearts ?? !widget.practice;

  @override
  void initState() {
    super.initState();
    _start();
  }

  @override
  void dispose() {
    timer?.cancel();
    super.dispose();
  }

  /// Sisa waktu dari server dihitung mundur dengan jam HP. Server tetap memeriksa batas waktunya sendiri.
  void _startTimer(int seconds) {
    deadline = DateTime.now().add(Duration(seconds: seconds));
    secondsLeft = seconds;
    timer?.cancel();
    timer = Timer.periodic(const Duration(seconds: 1), (_) {
      final left = math.max(0, deadline!.difference(DateTime.now()).inSeconds);
      if (!mounted) return;
      setState(() => secondsLeft = left);
      if (left == 0) {
        timer?.cancel();
        _finish(); // waktu habis: soal yang belum dijawab dihitung salah
      }
    });
  }

  Future<void> _start() async {
    if (phase != _Phase.loading || error != null) {
      setState(() {
        phase = _Phase.loading;
        error = null;
      });
    }
    try {
      final api = ApiClient.instance;
      final skipTo = widget.skipTo;
      final s = skipTo != null
          ? await api.startSkip(skipTo.id)
          : widget.practice
          ? await api.startPractice()
          : await api.startLesson(widget.lesson!.id);
      if (!mounted) return;
      setState(() {
        session = s;
        queue
          ..clear()
          ..addAll(s.questions);
        index = 0;
        phase = _Phase.answering;
      });
      watch.start();
      questionWatch
        ..reset()
        ..start();
      if (s.isTest) _startTimer(s.secondsLeft ?? 0);
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.code == 'no_hearts') {
        Navigator.of(context).pushReplacement(
          MaterialPageRoute(builder: (_) => const NoHeartsScreen()),
        );
        return;
      }
      setState(() => error = e);
    }
  }

  Future<void> _check() async {
    final s = session;
    if (s == null || !answer.ready) return;
    setState(() => phase = _Phase.checking);
    questionWatch.stop();
    try {
      final result = await ApiClient.instance.answer(
        s.attemptId,
        q.id,
        choice: answer.choice,
        line: answer.line,
        order: answer.order,
        code: answer.code,
        durationMs: questionWatch.elapsedMilliseconds,
      );
      if (!mounted) return;
      if (result.hidden) {
        _next(); // final: langsung ke soal berikutnya tanpa umpan balik
        return;
      }
      SoundService.instance.play(result.correct ? Sfx.correct : Sfx.wrong);
      firstTry.putIfAbsent(
        q.id,
        () => AnswerResult(q, result.correct, answer.text),
      );
      if (result.retryLater) queue.add(q); // muncul lagi di akhir sesi
      setState(() {
        check = result;
        hearts = result.hearts ?? hearts;
        if (!result.correct) wrongCount++;
        phase = _Phase.feedback;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.code == 'no_hearts') return _endWithNoHearts();
      if (e.code == 'time_up') return _finish();
      setState(() => phase = _Phase.answering);
      questionWatch.start(); // lanjut menghitung, soal yang sama masih dijawab
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.message)));
    }
  }

  void _next() {
    if (usesHearts && hearts <= 0) {
      _endWithNoHearts();
      return;
    }
    if (index + 1 < queue.length) {
      setState(() {
        index++;
        answer = QAnswer.empty;
        check = null;
        phase = _Phase.answering;
      });
      questionWatch
        ..reset()
        ..start();
      return;
    }
    _finish();
  }

  /// Nyawa habis di tengah lesson (FR-U-31): simpan XP yang sudah didapat, lalu tampilkan layar Nyawa Habis.
  Future<void> _endWithNoHearts() async {
    final s = session;
    if (s != null) {
      try {
        AppState.afterQuiz((await ApiClient.instance.finish(s.attemptId)).user);
      } on ApiException catch (_) {
        // tetap lanjut ke layar Nyawa Habis
      }
    }
    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => const NoHeartsScreen()),
    );
  }

  Future<void> _finish() async {
    final s = session;
    if (s == null || phase == _Phase.finishing) return;
    timer?.cancel();
    setState(() => phase = _Phase.finishing);
    watch.stop();
    try {
      final result = await ApiClient.instance.finish(s.attemptId);
      AppState.afterQuiz(result.user);
      if (!mounted) return;
      Navigator.of(context).pushReplacement(
        MaterialPageRoute(
          builder: (_) => SummaryScreen(
            lesson: widget.lesson,
            skipTo: widget.skipTo,
            result: result,
            wrong: [
              for (final r in firstTry.values)
                if (!r.correct) r,
            ],
            duration: watch.elapsed,
          ),
        ),
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => phase = isTest ? _Phase.answering : _Phase.feedback);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal menyimpan hasil: ${e.message}')),
      );
    }
  }

  Future<void> _confirmExit() async {
    if (session == null) {
      Navigator.of(context).pop();
      return;
    }
    final leave = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(isTest ? 'Keluar dari tes?' : 'Keluar dari lesson?'),
        content: Text(
          isTest
              ? 'Jawabanmu belum dinilai. Kalau keluar, tes harus diulang dari awal.'
              : usesHearts
              ? 'Progres sesi ini tidak disimpan. Nyawa yang sudah berkurang tidak kembali.'
              : 'Progres sesi ini tidak disimpan.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Lanjut belajar'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );
    if (leave == true && mounted) Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _confirmExit();
      },
      child: Scaffold(body: SafeArea(child: _body())),
    );
  }

  Widget _body() {
    final err = error;
    if (err != null) {
      return Column(
        children: [
          _topBar(0),
          Expanded(
            child: err.isOffline
                ? OfflineView(onRetry: _start)
                : ErrorView(message: err.message, onRetry: _start),
          ),
        ],
      );
    }
    if (phase == _Phase.loading || queue.isEmpty) {
      return Column(
        children: [
          _topBar(0),
          const Expanded(child: YoLoader(message: 'Menyiapkan soal...')),
        ],
      );
    }

    final total = queue.length;
    final showFeedback = phase == _Phase.feedback || phase == _Phase.finishing;
    final done = index + (showFeedback ? 1 : 0);
    final c = check;

    return Column(
      children: [
        _topBar(done / total),
        Expanded(
          child: ListView(
            padding: const EdgeInsets.fromLTRB(20, 4, 20, 16),
            children: [
              Text(
                'Soal ${index + 1} dari $total · ${q.kindLabel}',
                style: AppText.small,
              ),
              const SizedBox(height: 4),
              Text(q.prompt, style: AppText.h1),
              const SizedBox(height: 16),
              // Hasil yang diminta soal, di atas tempat menjawab supaya terbaca sebelum mulai menulis.
              if (q.targetOutput case final target?) ...[
                OutputBox(target, label: 'Target output'),
                const SizedBox(height: 16),
              ],
              Shake(
                trigger: wrongCount,
                child: buildQuestionView(
                  key: ValueKey('${q.id}-$index'),
                  question: q,
                  locked: phase != _Phase.answering,
                  solution: c?.solution,
                  onChanged: (a) => setState(() => answer = a),
                ),
              ),
            ],
          ),
        ),
        AnimatedSwitcher(
          duration: const Duration(milliseconds: 200),
          transitionBuilder: (child, anim) => SlideTransition(
            position: Tween(
              begin: const Offset(0, 0.3),
              end: Offset.zero,
            ).animate(anim),
            child: FadeTransition(opacity: anim, child: child),
          ),
          child: (showFeedback && c != null)
              ? _FeedbackPanel(
                  key: ValueKey('feedback-$index'),
                  check: c,
                  heartsLeft: usesHearts ? hearts : null,
                  busy: phase == _Phase.finishing,
                  onNext: _next,
                )
              : Padding(
                  key: const ValueKey('check'),
                  padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
                  child: AppButton(
                    switch ((isTest, phase)) {
                      (true, _Phase.checking) => 'Menyimpan...',
                      (true, _Phase.finishing) => 'Menilai...',
                      (true, _) =>
                        index + 1 < queue.length
                            ? 'Simpan jawaban'
                            : 'Simpan dan selesai',
                      (false, _Phase.checking) => 'Memeriksa...',
                      _ => 'Periksa',
                    },
                    onPressed: (answer.ready && phase == _Phase.answering)
                        ? _check
                        : null,
                  ),
                ),
        ),
      ],
    );
  }

  Widget _topBar(double progress) => SizedBox(
    height: 56,
    child: Padding(
      padding: const EdgeInsets.only(left: 4, right: 16),
      child: Row(
        children: [
          IconButton(
            tooltip: 'Keluar dari lesson',
            icon: const Icon(Icons.close),
            onPressed: _confirmExit,
          ),
          Expanded(child: ProgressTrack(progress)),
          const SizedBox(width: 12),
          if (widget.practice)
            const Pill('Latihan', bg: AppColors.soft, fg: AppColors.ink)
          else if (isTest)
            _TimerPill(secondsLeft)
          else if (!usesHearts)
            const Pill(
              'Ulang · tanpa nyawa',
              bg: AppColors.soft,
              fg: AppColors.ink,
            )
          else
            Semantics(
              label: 'Nyawa $hearts',
              child: Row(
                children: [
                  Pop(
                    key: ValueKey(hearts), // berdenyut saat nyawa berkurang
                    from: 1.6,
                    curve: Curves.easeOutBack,
                    duration: const Duration(milliseconds: 400),
                    child: const Icon(
                      Icons.favorite,
                      color: AppColors.neg,
                      size: 18,
                    ),
                  ),
                  const SizedBox(width: 4),
                  Text(
                    '$hearts',
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                ],
              ),
            ),
        ],
      ),
    ),
  );
}

/// Sisa waktu final, merah saat tinggal 30 detik.
class _TimerPill extends StatelessWidget {
  final int seconds;
  const _TimerPill(this.seconds);

  @override
  Widget build(BuildContext context) {
    final urgent = seconds <= 30;
    final text =
        '${seconds ~/ 60}:${(seconds % 60).toString().padLeft(2, '0')}';
    return Semantics(
      label: 'Sisa waktu $text',
      child: Pill(
        'Sisa $text',
        bg: urgent ? AppColors.negSoft : AppColors.soft,
        fg: urgent ? AppColors.negInk : AppColors.ink,
      ),
    );
  }
}

class _FeedbackPanel extends StatelessWidget {
  final AnswerCheck check;
  final int? heartsLeft; // null kalau sesi ini tidak memakai nyawa
  final bool busy;
  final VoidCallback onNext;
  const _FeedbackPanel({
    super.key,
    required this.check,
    required this.heartsLeft,
    required this.busy,
    required this.onNext,
  });

  @override
  Widget build(BuildContext context) {
    final correct = check.correct;
    final ink = correct ? AppColors.posInk : AppColors.negInk;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 24),
      decoration: BoxDecoration(
        color: correct ? AppColors.posSoft : AppColors.negSoft,
        border: Border(
          top: BorderSide(
            color: correct ? const Color(0xFFA9DDB9) : const Color(0xFFF2C4BF),
          ),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            children: [
              Pop(
                child: Icon(
                  correct ? Icons.check_circle : Icons.cancel,
                  color: ink,
                  size: 26,
                ),
              ),
              const SizedBox(width: 8),
              Text(
                correct ? 'Benar' : 'Belum tepat',
                style: TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w600,
                  color: ink,
                ),
              ),
              const Spacer(),
              if (!correct && heartsLeft != null)
                Pill('Nyawa −1 · sisa $heartsLeft', bg: Colors.white, fg: ink),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            check.note,
            style: TextStyle(color: ink, height: 1.5, fontSize: 15),
          ),
          if (check.retryLater) ...[
            const SizedBox(height: 6),
            Text(
              'Soal ini akan muncul lagi di akhir sesi.',
              style: TextStyle(color: ink, fontSize: 13),
            ),
          ],
          const SizedBox(height: 12),
          AppButton(
            busy
                ? 'Menyimpan...'
                : (heartsLeft == 0 ? 'Lihat nyawa' : 'Lanjut'),
            kind: correct ? BtnKind.primary : BtnKind.danger,
            onPressed: busy ? null : onNext,
          ),
        ],
      ),
    );
  }
}
