import 'dart:async';

import 'package:flutter/material.dart';

import '../theme/app_theme.dart';
import 'common.dart';

/// Kondisi "memuat" (PRD §5): logo YoPython naik dari bawah lalu menghilang ke atas, berulang.
/// Baru muncul setelah [delay], supaya tidak berkedip saat internet sedang cepat.
class YoLoader extends StatefulWidget {
  final String? message;
  final Duration delay;
  const YoLoader({
    super.key,
    this.message,
    this.delay = const Duration(milliseconds: 500),
  });

  @override
  State<YoLoader> createState() => _YoLoaderState();
}

class _YoLoaderState extends State<YoLoader>
    with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 1400),
  );
  Timer? _timer;
  bool _visible = false;

  @override
  void initState() {
    super.initState();
    _timer = Timer(widget.delay, () {
      if (!mounted) return;
      setState(() => _visible = true);
      _c.repeat();
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (!_visible) return const SizedBox.expand();
    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          SizedBox(
            width: 64,
            height: 64,
            child: ClipRect(
              child: AnimatedBuilder(
                animation: _c,
                builder: (_, child) {
                  // 0 -> 0.5: naik dari bawah ke tengah, 0.5 -> 1: lanjut naik sambil menghilang.
                  final t = _c.value;
                  final dy = 40 * (1 - 2 * t);
                  final opacity = t < 0.5
                      ? (t * 2).clamp(0.0, 1.0)
                      : (2 - t * 2).clamp(0.0, 1.0);
                  return Opacity(
                    opacity: opacity,
                    child: Transform.translate(
                      offset: Offset(0, dy),
                      child: child,
                    ),
                  );
                },
                child: const Center(child: YoMark(size: 44)),
              ),
            ),
          ),
          if (widget.message != null) ...[
            const SizedBox(height: 12),
            Text(widget.message!, style: AppText.small),
          ],
        ],
      ),
    );
  }
}

/// Kondisi "gagal" karena tidak ada internet (PRD §5): logo menangis + tombol Coba Lagi.
class OfflineView extends StatelessWidget {
  final VoidCallback onRetry;
  final String message;
  const OfflineView({
    super.key,
    required this.onRetry,
    this.message = 'Sambungkan ke internet dulu',
  });

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const _CryingMark(),
            const SizedBox(height: 20),
            Text(message, style: AppText.h1, textAlign: TextAlign.center),
            const SizedBox(height: 8),
            const Text(
              'YoPython butuh internet untuk memuat soal dan menyimpan progres.',
              style: AppText.lead,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 24),
            AppButton('Coba lagi', onPressed: onRetry),
          ],
        ),
      ),
    );
  }
}

class _CryingMark extends StatelessWidget {
  const _CryingMark();

  @override
  Widget build(BuildContext context) => const SizedBox(
    width: 88,
    height: 88,
    child: Stack(
      children: [
        Center(child: YoMark(size: 72, color: AppColors.muted)),
        Positioned(
          right: 6,
          top: 30,
          child: Icon(Icons.water_drop, size: 18, color: Color(0xFF5DA9E9)),
        ),
        Positioned(
          right: 14,
          top: 50,
          child: Icon(Icons.water_drop, size: 12, color: Color(0xFF5DA9E9)),
        ),
      ],
    ),
  );
}

/// Kondisi "gagal" selain offline: pesan ramah + Coba Lagi.
class ErrorView extends StatelessWidget {
  final String message;
  final VoidCallback onRetry;
  const ErrorView({super.key, required this.message, required this.onRetry});

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.error_outline, size: 48, color: AppColors.neg),
          const SizedBox(height: 12),
          Text(message, style: AppText.lead, textAlign: TextAlign.center),
          const SizedBox(height: 20),
          AppButton('Coba lagi', onPressed: onRetry),
        ],
      ),
    ),
  );
}
