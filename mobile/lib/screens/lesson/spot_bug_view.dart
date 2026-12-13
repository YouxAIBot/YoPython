import 'package:flutter/material.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../widgets/code_view.dart';
import 'question_views.dart';

/// 08 Temukan bug, dua langkah (PRD §6): ketuk baris yang salah, lalu pilih perbaikannya.
/// Tombol Periksa baru aktif setelah keduanya dipilih.
class SpotBugView extends StatefulWidget {
  final SpotBugQuestion q;
  final bool locked;
  final Solution? solution;
  final ValueChanged<QAnswer> onChanged;
  const SpotBugView({
    super.key,
    required this.q,
    required this.locked,
    required this.solution,
    required this.onChanged,
  });

  @override
  State<SpotBugView> createState() => _SpotBugViewState();
}

class _SpotBugViewState extends State<SpotBugView>
    with ChoiceLogic<SpotBugView> {
  int? line;

  @override
  ChoiceQuestion get cq => widget.q;
  @override
  bool get locked => widget.locked;
  @override
  Solution? get solution => widget.solution;
  @override
  ValueChanged<QAnswer> get onChanged => widget.onChanged;

  @override
  void emit() => onChanged(
    QAnswer(
      ready: selected != null && line != null,
      choice: selected,
      line: line,
      text: [
        if (line != null) 'baris ${line! + 1}',
        if (selected != null) cq.choices[selected!],
      ].join(' · '),
    ),
  );

  void _tapLine(int i) {
    if (locked) return;
    setState(() => line = i);
    emit();
  }

  /// Warna baris: sebelum Periksa = baris terpilih, sesudah Periksa = baris benar (hijau) dan salah (merah).
  ({Color? bg, Color border, Color ink}) _lineStyle(int i) {
    final right = solution?.line;
    if (locked && right != null) {
      if (i == right) {
        return (
          bg: AppColors.posSoft,
          border: AppColors.pos,
          ink: AppColors.posInk,
        );
      }
      if (i == line) {
        return (
          bg: AppColors.negSoft,
          border: AppColors.neg,
          ink: AppColors.negInk,
        );
      }
    } else if (i == line) {
      return (bg: AppColors.soft, border: AppColors.accent, ink: AppColors.ink);
    }
    return (bg: null, border: Colors.transparent, ink: AppColors.codeInk);
  }

  @override
  Widget build(BuildContext context) {
    final q = widget.q;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          line == null
              ? 'Langkah 1: ketuk baris yang salah'
              : 'Langkah 2: pilih perbaikannya',
          style: AppText.small,
        ),
        const SizedBox(height: 8),
        Container(
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            color: AppColors.code,
            borderRadius: BorderRadius.circular(AppTheme.radius),
          ),
          child: Column(
            children: [
              for (var i = 0; i < q.code.length; i++)
                Builder(
                  builder: (context) {
                    final st = _lineStyle(i);
                    final marked = st.bg != null;
                    return InkWell(
                      onTap: () => _tapLine(i),
                      borderRadius: BorderRadius.circular(6),
                      child: Container(
                        constraints: const BoxConstraints(minHeight: 46),
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        margin: const EdgeInsets.only(bottom: 2),
                        decoration: BoxDecoration(
                          color: st.bg,
                          border: Border.all(color: st.border, width: 1.5),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Row(
                          children: [
                            SizedBox(
                              width: 22,
                              child: Text(
                                '${i + 1}',
                                style: codeStyle.copyWith(
                                  color: AppColors.codeComment,
                                ),
                              ),
                            ),
                            Expanded(
                              child: Text.rich(
                                TextSpan(
                                  style: codeStyle.copyWith(
                                    height: 1.5,
                                    color: st.ink,
                                  ),
                                  // baris yang ditandai ditulis polos agar terbaca di latar terang
                                  children: marked
                                      ? [TextSpan(text: q.code[i])]
                                      : highlightPython(q.code[i]),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        options(),
      ],
    );
  }
}
