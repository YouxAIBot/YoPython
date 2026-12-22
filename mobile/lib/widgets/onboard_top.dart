import 'package:flutter/material.dart';

import 'common.dart';

/// Bar atas onboarding: tombol kembali + progres.
class OnboardTop extends StatelessWidget {
  final double progress;
  const OnboardTop({super.key, required this.progress});

  @override
  Widget build(BuildContext context) => SizedBox(
    height: 56,
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 4),
      child: Row(
        children: [
          IconButton(
            tooltip: 'Kembali',
            icon: const Icon(Icons.arrow_back_ios_new, size: 20),
            onPressed: () => Navigator.of(context).maybePop(),
          ),
          Expanded(child: ProgressTrack(progress)),
          const SizedBox(width: 48),
        ],
      ),
    ),
  );
}
