import 'dart:math' as math;

import 'package:flutter/material.dart';

// Animasi ringan YoPython, dipakai ulang di banyak layar (DRY).

/// Muncul dengan efek "pop". Ganti [key] (misal ValueKey(nilai)) supaya animasinya diputar lagi.
/// [from] < 1 = membesar dari kecil, [from] > 1 = mengecil dari besar (denyut).
class Pop extends StatelessWidget {
  final Widget child;
  final double from;
  final Curve curve;
  final Duration duration;
  const Pop({
    super.key,
    required this.child,
    this.from = 0.6,
    this.curve = Curves.elasticOut,
    this.duration = const Duration(milliseconds: 500),
  });

  @override
  Widget build(BuildContext context) => TweenAnimationBuilder<double>(
    tween: Tween(begin: from, end: 1),
    duration: duration,
    curve: curve,
    builder: (context, scale, child) =>
        Transform.scale(scale: scale, child: child),
    child: child,
  );
}

/// Bergetar ke kiri-kanan setiap kali [trigger] berubah (dipakai saat jawaban salah).
class Shake extends StatefulWidget {
  final int trigger;
  final Widget child;
  const Shake({super.key, required this.trigger, required this.child});

  @override
  State<Shake> createState() => _ShakeState();
}

class _ShakeState extends State<Shake> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 420),
  );

  @override
  void didUpdateWidget(Shake old) {
    super.didUpdateWidget(old);
    if (widget.trigger != old.trigger) _c.forward(from: 0);
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AnimatedBuilder(
    animation: _c,
    builder: (context, child) {
      final t = _c.value;
      return Transform.translate(
        offset: Offset(math.sin(t * math.pi * 6) * 10 * (1 - t), 0),
        child: child,
      );
    },
    child: widget.child,
  );
}

/// Sedikit mengecil saat ditekan, supaya tombol terasa "membal".
class PressScale extends StatefulWidget {
  final Widget child;
  final bool enabled;
  const PressScale({super.key, required this.child, this.enabled = true});

  @override
  State<PressScale> createState() => _PressScaleState();
}

class _PressScaleState extends State<PressScale> {
  bool _down = false;

  void _set(bool v) {
    if (widget.enabled && _down != v) setState(() => _down = v);
  }

  @override
  Widget build(BuildContext context) => Listener(
    onPointerDown: (_) => _set(true),
    onPointerUp: (_) => _set(false),
    onPointerCancel: (_) => _set(false),
    child: AnimatedScale(
      scale: (_down && widget.enabled) ? 0.96 : 1,
      duration: const Duration(milliseconds: 90),
      child: widget.child,
    ),
  );
}

/// Angka yang naik dari 0 ke [value] (contoh: XP di ringkasan).
class CountUp extends StatelessWidget {
  final int value;
  final String prefix;
  final TextStyle? style;
  const CountUp(this.value, {super.key, this.prefix = '', this.style});

  @override
  Widget build(BuildContext context) => TweenAnimationBuilder<int>(
    tween: IntTween(begin: 0, end: value),
    duration: const Duration(milliseconds: 900),
    curve: Curves.easeOutCubic,
    builder: (context, v, _) => Text('$prefix$v', style: style),
  );
}
