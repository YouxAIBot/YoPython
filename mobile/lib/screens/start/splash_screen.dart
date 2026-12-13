import 'package:flutter/material.dart';

import '../../services/api_client.dart';
import '../../services/sound_service.dart';
import '../../state/app_state.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import '../../widgets/states.dart';
import '../home/main_shell.dart';
import '../onboarding/welcome_screen.dart';

/// Layar pembuka: animasi logo "YoPython, Welcome" sambil mengecek login.
/// Sudah login -> Home. Belum -> Welcome. Tidak ada internet -> layar offline.
/// Suara "YoPython, Welcome" diputar bersama animasi (bisa dimatikan di Profil).
class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 1600),
  )..forward();
  bool _offline = false;

  @override
  void initState() {
    super.initState();
    SoundService.instance.play(Sfx.welcome);
    _boot();
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  Future<void> _boot() async {
    final minShow = Future<void>.delayed(const Duration(milliseconds: 1800));
    Widget next = const WelcomeScreen();

    if (ApiClient.instance.isLoggedIn) {
      try {
        AppState.user.value = await ApiClient.instance.me();
        next = const MainShell();
      } on ApiException catch (e) {
        if (e.isOffline) {
          await minShow;
          if (mounted) setState(() => _offline = true);
          return;
        }
        // Token kedaluwarsa atau ditolak: kembali ke Welcome untuk login lagi.
      }
    }

    await minShow;
    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      PageRouteBuilder(
        transitionDuration: const Duration(milliseconds: 400),
        pageBuilder: (context, animation, secondary) => next,
        transitionsBuilder: (context, animation, secondary, child) =>
            FadeTransition(opacity: animation, child: child),
      ),
    );
  }

  void _retry() {
    setState(() => _offline = false);
    _boot();
  }

  @override
  Widget build(BuildContext context) {
    if (_offline) {
      return Scaffold(
        body: SafeArea(child: OfflineView(onRetry: _retry)),
      );
    }

    final logoIn = CurvedAnimation(
      parent: _c,
      curve: const Interval(0, 0.5, curve: Curves.easeOutBack),
    );
    final textIn = CurvedAnimation(
      parent: _c,
      curve: const Interval(0.4, 0.8, curve: Curves.easeOut),
    );
    final welcomeIn = CurvedAnimation(
      parent: _c,
      curve: const Interval(0.7, 1, curve: Curves.easeOut),
    );

    return Scaffold(
      backgroundColor: AppColors.ink,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ScaleTransition(
              scale: logoIn,
              child: const YoMark(size: 96, color: Color(0xFF7CC4D6)),
            ),
            const SizedBox(height: 20),
            FadeTransition(
              opacity: textIn,
              child: const Text(
                'YoPython',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 32,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
            const SizedBox(height: 6),
            FadeTransition(
              opacity: welcomeIn,
              child: const Text(
                'Welcome',
                style: TextStyle(color: Color(0xD9FFFFFF), fontSize: 16),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
