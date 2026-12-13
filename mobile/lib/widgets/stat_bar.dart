import 'package:flutter/material.dart';

import '../models/api_models.dart';
import '../state/app_state.dart';
import '../theme/app_theme.dart';

/// Streak, nyawa, XP di kanan atas. Angkanya ikut berubah otomatis dari [AppState.user].
class StatBar extends StatelessWidget {
  final int? hearts; // isi untuk memaksa angka nyawa tertentu (mis. 0 di layar Nyawa Habis)
  final VoidCallback? onTap;
  const StatBar({super.key, this.hearts, this.onTap});

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<UserStats?>(
      valueListenable: AppState.user,
      builder: (context, user, _) {
        final h = hearts ?? user?.hearts ?? 0;
        final streak = user?.streak ?? 0;
        final xp = user?.xp ?? 0;

        Widget stat(IconData icon, Color color, String value, String label) =>
            Semantics(
              label: label,
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 6),
                child: Row(
                  children: [
                    Icon(icon, size: 18, color: color),
                    const SizedBox(width: 4),
                    Text(
                      value,
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 15,
                      ),
                    ),
                  ],
                ),
              ),
            );

        return InkWell(
          borderRadius: BorderRadius.circular(AppTheme.radius),
          onTap: onTap,
          child: SizedBox(
            height: 44,
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                stat(
                  Icons.local_fire_department,
                  AppColors.amber,
                  '$streak',
                  'Streak $streak hari',
                ),
                stat(Icons.favorite, AppColors.neg, '$h', 'Nyawa $h'),
                stat(Icons.bolt, AppColors.accent, '$xp', '$xp XP'),
              ],
            ),
          ),
        );
      },
    );
  }
}
