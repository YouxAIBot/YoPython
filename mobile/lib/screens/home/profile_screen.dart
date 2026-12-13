import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../services/api_client.dart';
import '../../services/sound_service.dart';
import '../../state/app_state.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import '../onboarding/target_screen.dart' show dailyGoals;
import '../onboarding/welcome_screen.dart';

/// 14 Profil: statistik (FR-U-62), heatmap keaktifan (FR-U-60), target harian, keluar.
/// Lencana (FR-U-61) menyusul di v1.1.
class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  bool savingGoal = false;

  static const _months = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
  ];
  static const _heatColors = [
    AppColors.raised,
    AppColors.track,
    Color(0xFF8EC1CF),
    AppColors.accent,
    AppColors.ink,
  ];

  Future<void> _setGoal(int i) async {
    if (savingGoal) return;
    setState(() => savingGoal = true);
    try {
      AppState.user.value = await ApiClient.instance.updateMe(
        dailyTarget: dailyGoals[i].xp,
      );
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      if (mounted) setState(() => savingGoal = false);
    }
  }

  Future<void> _logout() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Keluar dari akun?'),
        content: const Text('Kamu akan kembali ke layar sambutan.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: TextButton.styleFrom(foregroundColor: AppColors.negInk),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );
    if (ok != true) return;
    try {
      await ApiClient.instance.logout();
    } on ApiException catch (_) {
      // token tetap dihapus dari perangkat walaupun server tidak bisa dihubungi
    }
    AppState.user.value = null;
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const WelcomeScreen()),
      (_) => false,
    );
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
                IconButton(
                  tooltip: 'Keluar',
                  icon: const Icon(Icons.logout),
                  onPressed: _logout,
                ),
              ],
            ),
          ),
        ),
        Expanded(
          child: ValueListenableBuilder<UserStats?>(
            valueListenable: AppState.user,
            builder: (context, user, _) =>
                user == null ? const SizedBox.shrink() : _content(user),
          ),
        ),
      ],
    );
  }

  Widget _content(UserStats user) {
    final joined = user.joinedAt == null
        ? ''
        : ' · bergabung ${_months[user.joinedAt!.month - 1]} ${user.joinedAt!.year}';
    final goalIndex = dailyGoals.indexWhere((g) => g.xp == user.dailyTarget);
    final stats = [
      ('Total XP', '${user.xp}'),
      ('Streak / terbaik', '${user.streak} / ${user.bestStreak} hari'),
      ('Lesson selesai', '${user.lessonsDone}'),
      ('Akurasi', '${user.accuracy}%'),
    ];

    return ListView(
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
      children: [
        Row(
          children: [
            CircleAvatar(
              radius: 28,
              backgroundColor: AppColors.accent,
              child: Text(
                user.name.isEmpty ? '?' : user.name[0].toUpperCase(),
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 22,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(user.name, style: AppText.h1),
                  Text('${user.division}$joined', style: AppText.small),
                ],
              ),
            ),
          ],
        ),
        const SizedBox(height: 16),
        CardBox(
          padding: EdgeInsets.zero,
          child: GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            childAspectRatio: 2.4,
            children: [
              for (var i = 0; i < stats.length; i++)
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 12,
                  ),
                  decoration: BoxDecoration(
                    border: Border(
                      left: i.isOdd
                          ? const BorderSide(color: AppColors.rule)
                          : BorderSide.none,
                      top: i > 1
                          ? const BorderSide(color: AppColors.rule)
                          : BorderSide.none,
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(stats[i].$1, style: AppText.small),
                      Text(
                        stats[i].$2,
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        CardBox(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Text('Target harian', style: AppText.h2),
                  const Spacer(),
                  Text(
                    savingGoal
                        ? 'Menyimpan...'
                        : '${user.dailyTarget} XP per hari',
                    style: AppText.small,
                  ),
                ],
              ),
              const SizedBox(height: 10),
              SegmentedChoice(
                options: [for (final d in dailyGoals) d.label],
                selected: goalIndex < 0 ? 1 : goalIndex,
                onChanged: _setGoal,
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        CardBox(
          child: ValueListenableBuilder<bool>(
            valueListenable: SoundService.instance.muted,
            builder: (context, muted, _) => Row(
              children: [
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Suara', style: AppText.h2),
                      Text(
                        'Bunyi jawaban benar/salah dan suara pembuka',
                        style: AppText.small,
                      ),
                    ],
                  ),
                ),
                Switch(
                  value: !muted,
                  onChanged: (on) => SoundService.instance.setMuted(!on),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 14),
        CardBox(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Row(
                children: [
                  Text('Keaktifan harian', style: AppText.h2),
                  Spacer(),
                  Text('14 hari terakhir', style: AppText.small),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  for (var i = 0; i < user.activity.length; i++)
                    Expanded(
                      child: Padding(
                        padding: EdgeInsets.only(
                          right: i == user.activity.length - 1 ? 0 : 4,
                        ),
                        child: AspectRatio(
                          aspectRatio: 1,
                          child: Container(
                            decoration: BoxDecoration(
                              color: _heatColors[user.activity[i].clamp(0, 4)],
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }
}
