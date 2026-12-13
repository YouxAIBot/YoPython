import 'dart:async';

import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../services/api_client.dart';
import '../../state/app_state.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import '../../widgets/stat_bar.dart';
import 'quiz_screen.dart';

/// 12 Nyawa habis. Hitung mundur dari next_heart_in milik server, lalu memuat ulang profil saat nyawa pulih.
class NoHeartsScreen extends StatefulWidget {
  const NoHeartsScreen({super.key});

  @override
  State<NoHeartsScreen> createState() => _NoHeartsScreenState();
}

class _NoHeartsScreenState extends State<NoHeartsScreen> {
  Duration left = AppState.user.value?.nextHeartIn ?? Duration.zero;
  Timer? _timer;
  bool _refreshing = false;

  @override
  void initState() {
    super.initState();
    _refresh();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted || _refreshing) return;
      if (left <= const Duration(seconds: 1)) {
        _refresh(); // waktunya habis: tanya server berapa nyawa sekarang
        return;
      }
      setState(() => left -= const Duration(seconds: 1));
    });
  }

  Future<void> _refresh() async {
    _refreshing = true;
    try {
      final u = await ApiClient.instance.me();
      AppState.user.value = u;
      if (u.nextHeartIn == null) {
        _timer?.cancel(); // nyawa penuh, hitung mundur berhenti
      }
      if (mounted) setState(() => left = u.nextHeartIn ?? Duration.zero);
    } on ApiException catch (_) {
      // tetap tampilkan hitung mundur terakhir, coba lagi 30 detik kemudian
      if (mounted) setState(() => left = const Duration(seconds: 30));
    } finally {
      _refreshing = false;
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  String _fmt(Duration d) {
    String two(int n) => n.toString().padLeft(2, '0');
    return '${two(d.inHours)}:${two(d.inMinutes % 60)}:${two(d.inSeconds % 60)}';
  }

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<UserStats?>(
      valueListenable: AppState.user,
      builder: (context, user, _) {
        final hearts = user?.hearts ?? 0;
        final max = user?.maxHearts ?? 5;
        final canPractice = (user?.wrongToPractice ?? 0) > 0;
        return Scaffold(
          body: SafeArea(
            child: Column(
              children: [
                const Padding(
                  padding: EdgeInsets.symmetric(horizontal: 16),
                  child: SizedBox(
                    height: 56,
                    child: Row(children: [Brand(), Spacer(), StatBar()]),
                  ),
                ),
                Expanded(
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(20, 28, 20, 0),
                    children: [
                      Text(
                        hearts > 0 ? 'Nyawamu sudah pulih' : 'Nyawamu habis',
                        style: AppText.h1.copyWith(fontSize: 32),
                      ),
                      const SizedBox(height: 8),
                      const Text(
                        'XP dari soal yang sudah kamu jawab benar tetap tersimpan. Nyawa pulih sendiri, satu tiap 5 menit.',
                        style: TextStyle(
                          fontSize: 16,
                          height: 1.5,
                          color: AppColors.muted,
                        ),
                      ),
                      const SizedBox(height: 20),
                      CardBox(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              hearts >= max
                                  ? 'Nyawa penuh'
                                  : 'Nyawa berikutnya pulih dalam',
                              style: AppText.small,
                            ),
                            const SizedBox(height: 12),
                            if (hearts < max)
                              Text(
                                _fmt(left),
                                style: const TextStyle(
                                  fontSize: 40,
                                  fontWeight: FontWeight.w500,
                                  height: 1,
                                ),
                              ),
                            const SizedBox(height: 16),
                            Row(
                              children: [
                                for (var i = 0; i < max; i++)
                                  Padding(
                                    padding: const EdgeInsets.only(right: 8),
                                    child: Icon(
                                      i < hearts
                                          ? Icons.favorite
                                          : Icons.favorite_border,
                                      color: AppColors.neg,
                                      size: 28,
                                    ),
                                  ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 20),
                      CardBox(
                        child: Row(
                          children: [
                            const Text(
                              'Latihan ulang',
                              style: TextStyle(color: AppColors.muted),
                            ),
                            const Spacer(),
                            Text(
                              canPractice
                                  ? '5 XP per soal, tanpa nyawa'
                                  : 'Belum ada soal yang salah',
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
                  child: Column(
                    children: [
                      AppButton(
                        'Latihan ulang tanpa nyawa',
                        onPressed: canPractice
                            ? () => Navigator.of(context).pushReplacement(
                                MaterialPageRoute(
                                  builder: (_) => const QuizScreen.practice(),
                                ),
                              )
                            : null,
                      ),
                      const SizedBox(height: 10),
                      AppButton(
                        'Kembali ke Home',
                        kind: BtnKind.ghost,
                        onPressed: () => Navigator.of(context).pop(),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
