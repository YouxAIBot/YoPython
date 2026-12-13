import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../services/api_client.dart';
import '../../state/app_state.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import '../../widgets/stat_bar.dart';
import '../../widgets/states.dart';

/// 13 Peringkat minggu ini (FR-U-50, 52, 54). Data dari GET /api/leaderboard, reset Senin 00:00 WIB.
class LeaderboardScreen extends StatefulWidget {
  const LeaderboardScreen({super.key});

  @override
  State<LeaderboardScreen> createState() => _LeaderboardScreenState();
}

class _LeaderboardScreenState extends State<LeaderboardScreen> {
  Leaderboard? board;
  ApiException? error;

  static const _avatarColors = [
    (bg: Color(0xFFE4F0E8), fg: Color(0xFF1E5A38)),
    (bg: Color(0xFFF6E7E1), fg: Color(0xFF7A3A22)),
    (bg: Color(0xFFE6EDF6), fg: Color(0xFF2A4A7A)),
    (bg: Color(0xFFF2EAF6), fg: Color(0xFF5A3A74)),
    (bg: Color(0xFFEAEFDD), fg: Color(0xFF4A5A1E)),
    (bg: Color(0xFFF7ECDD), fg: Color(0xFF7A5418)),
    (bg: Color(0xFFE0F0F0), fg: Color(0xFF1E5A5A)),
  ];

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
      final b = await ApiClient.instance.leaderboard();
      if (mounted) setState(() => board = b);
    } on ApiException catch (e) {
      if (mounted) setState(() => error = e);
    }
  }

  /// Sisa waktu sampai Senin 00:00 WIB (UTC+7).
  String _resetIn() {
    final wib = DateTime.now().toUtc().add(const Duration(hours: 7));
    final daysToMonday = (8 - wib.weekday) % 7 == 0 ? 7 : (8 - wib.weekday) % 7;
    final nextMonday = DateTime.utc(
      wib.year,
      wib.month,
      wib.day,
    ).add(Duration(days: daysToMonday));
    final left = nextMonday.difference(wib);
    return '${left.inDays} hari ${left.inHours % 24} jam';
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        const Padding(
          padding: EdgeInsets.symmetric(horizontal: 16),
          child: SizedBox(
            height: 56,
            child: Row(children: [Brand(), Spacer(), StatBar()]),
          ),
        ),
        Expanded(child: _body()),
      ],
    );
  }

  Widget _body() {
    final err = error;
    if (err != null && board == null) {
      return err.isOffline
          ? OfflineView(onRetry: _load)
          : ErrorView(message: err.message, onRetry: _load);
    }
    final b = board;
    if (b == null) return const YoLoader(message: 'Memuat peringkat...');

    final me = b.me;
    final division = AppState.user.value?.division ?? '';
    final zoneXp = b.entries.length >= b.promoteZone
        ? b.entries[b.promoteZone - 1].xp
        : 0;
    final gap = me == null ? 0 : zoneXp - me.xp + 1;
    final inZone = me != null && me.rank <= b.promoteZone;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
        children: [
          const Text('Peringkat minggu ini', style: AppText.h1),
          const SizedBox(height: 6),
          Text.rich(
            TextSpan(
              style: AppText.lead,
              children: [
                TextSpan(
                  text:
                      '${division.isEmpty ? '' : '$division · '}reset dalam ${_resetIn()}. ',
                ),
                if (inZone)
                  const TextSpan(text: 'Kamu sedang di zona naik!')
                else if (me != null && gap > 0) ...[
                  const TextSpan(text: 'Kurang '),
                  TextSpan(
                    text: '$gap XP',
                    style: const TextStyle(
                      fontWeight: FontWeight.w600,
                      color: AppColors.text,
                    ),
                  ),
                  const TextSpan(text: ' lagi untuk masuk zona naik.'),
                ],
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (b.entries.isEmpty)
            const Text('Belum ada pemain minggu ini.', style: AppText.lead),
          for (var i = 0; i < b.entries.length; i++) ...[
            _Row(
              entry: b.entries[i],
              color: _avatarColors[i % _avatarColors.length],
            ),
            if (i == b.promoteZone - 1 && b.entries.length > b.promoteZone)
              Padding(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 6),
                child: Text(
                  'Zona naik: ${b.promoteZone} teratas naik divisi',
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w500,
                    color: AppColors.muted,
                  ),
                ),
              ),
          ],
          if (me != null && me.rank > b.entries.length) ...[
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 6),
              child: Center(child: Text('···', style: AppText.small)),
            ),
            _Row(entry: me, color: _avatarColors.first),
          ],
        ],
      ),
    );
  }
}

class _Row extends StatelessWidget {
  final LeaderboardEntry entry;
  final ({Color bg, Color fg}) color;
  const _Row({required this.entry, required this.color});

  @override
  Widget build(BuildContext context) {
    final me = entry.isMe;
    return Container(
      height: 56,
      padding: const EdgeInsets.symmetric(horizontal: 12),
      decoration: BoxDecoration(
        color: me ? AppColors.soft : null,
        borderRadius: BorderRadius.circular(AppTheme.radius),
      ),
      child: Row(
        children: [
          SizedBox(
            width: 28,
            child: Text(
              '${entry.rank}',
              style: const TextStyle(
                fontWeight: FontWeight.w600,
                color: AppColors.muted,
              ),
            ),
          ),
          CircleAvatar(
            radius: 18,
            backgroundColor: me ? AppColors.accent : color.bg,
            child: Text(
              entry.name.isEmpty ? '?' : entry.name[0].toUpperCase(),
              style: TextStyle(
                color: me ? Colors.white : color.fg,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Text(
              me ? '${entry.name} (kamu)' : entry.name,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontWeight: me ? FontWeight.w600 : FontWeight.w500,
              ),
            ),
          ),
          Text(
            '${entry.xp} ',
            style: const TextStyle(fontWeight: FontWeight.w500),
          ),
          const Text('XP', style: AppText.small),
        ],
      ),
    );
  }
}
