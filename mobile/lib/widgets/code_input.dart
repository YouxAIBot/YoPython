import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../theme/app_theme.dart';

/// Isian kode angka berbentuk kotak-kotak, dengan keyboard angka.
///
/// Sebenarnya satu TextField transparan di atas kotak-kotak itu, jadi hapus, tempel (paste),
/// dan saran kode dari keyboard bekerja seperti isian biasa.
class CodeInput extends StatelessWidget {
  static const length = 6;

  final TextEditingController controller;
  final FocusNode focusNode;
  final bool isError;
  final ValueChanged<String>? onChanged;
  const CodeInput({
    super.key,
    required this.controller,
    required this.focusNode,
    this.isError = false,
    this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: 336),
      child: Stack(
        children: [
          ExcludeSemantics(
            child: ListenableBuilder(
              listenable: Listenable.merge([controller, focusNode]),
              builder: (context, _) => Row(
                children: [
                  for (var i = 0; i < length; i++) ...[
                    if (i > 0) const SizedBox(width: 8),
                    Expanded(child: _box(i)),
                  ],
                ],
              ),
            ),
          ),
          Positioned.fill(
            child: Opacity(
              opacity: 0,
              alwaysIncludeSemantics: true,
              child: Semantics(
                label: 'Kode verifikasi $length angka',
                child: TextField(
                  controller: controller,
                  focusNode: focusNode,
                  autofocus: true,
                  expands: true,
                  maxLines: null,
                  keyboardType: TextInputType.number,
                  textInputAction: TextInputAction.done,
                  autofillHints: const [AutofillHints.oneTimeCode],
                  inputFormatters: [
                    FilteringTextInputFormatter.digitsOnly,
                    LengthLimitingTextInputFormatter(length),
                  ],
                  enableSuggestions: false,
                  autocorrect: false,
                  showCursor: false,
                  decoration: const InputDecoration(border: InputBorder.none),
                  onChanged: onChanged,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _box(int i) {
    final code = controller.text;
    final filled = i < code.length;
    // Kotak yang sedang diisi; kalau sudah penuh, kotak terakhir.
    final active =
        focusNode.hasFocus &&
        i == (code.length < length ? code.length : length - 1);
    final color = isError
        ? AppColors.neg
        : active || filled
        ? AppColors.accent
        : AppColors.control;
    return AnimatedContainer(
      duration: const Duration(milliseconds: 120),
      height: 60,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: active ? AppColors.soft : AppColors.surface,
        borderRadius: BorderRadius.circular(AppTheme.radius),
        border: Border.all(color: color, width: active || isError ? 2 : 1),
      ),
      child: Text(
        filled ? code[i] : '',
        style: const TextStyle(
          fontSize: 26,
          height: 1.1,
          fontWeight: FontWeight.w600,
          color: AppColors.text,
        ),
      ),
    );
  }
}
