import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../widgets/code_view.dart';
import 'question_views.dart';

/// Tulis kode: editor kecil + baris tombol simbol, karena simbol seperti ( ) " : sulit diketik di HP.
/// Benar/salahnya dinilai server (jawaban dirapikan dulu, kode tidak dijalankan).
class WriteCodeView extends StatefulWidget {
  final WriteCodeQuestion q;
  final bool locked;
  final Solution? solution;
  final ValueChanged<QAnswer> onChanged;
  const WriteCodeView({
    super.key,
    required this.q,
    required this.locked,
    required this.solution,
    required this.onChanged,
  });

  @override
  State<WriteCodeView> createState() => _WriteCodeViewState();
}

class _WriteCodeViewState extends State<WriteCodeView> {
  late final TextEditingController _code = TextEditingController(
    text: widget.q.starter.isEmpty ? '' : '${widget.q.starter.join('\n')}\n',
  );
  final FocusNode _focus = FocusNode();

  /// (label tombol, teks yang disisipkan, mundur berapa karakter supaya kursor di dalam kurung/kutip)
  static const _symbols = [
    ('( )', '()', 1),
    ('" "', '""', 1),
    ("' '", "''", 1),
    (':', ':', 0),
    ('=', ' = ', 0),
    ('[ ]', '[]', 1),
    ('{ }', '{}', 1),
    ('+', ' + ', 0),
    ('Tab', '    ', 0),
  ];

  @override
  void initState() {
    super.initState();
    _code.addListener(_emit);
    // Kabari layar kuis setelah frame pertama (tidak boleh setState saat build).
    WidgetsBinding.instance.addPostFrameCallback((_) => _emit());
  }

  @override
  void dispose() {
    _code.dispose();
    _focus.dispose();
    super.dispose();
  }

  void _emit() {
    final text = _code.text;
    final typed =
        text.trim().isNotEmpty &&
        text.trim() != widget.q.starter.join('\n').trim();
    widget.onChanged(QAnswer(ready: typed, code: text, text: text.trim()));
  }

  void _insert(String text, int back) {
    if (widget.locked) return;
    final value = _code.value;
    final sel = value.selection;
    final start = sel.isValid ? sel.start : value.text.length;
    final end = sel.isValid ? sel.end : value.text.length;
    final next = value.text.replaceRange(start, end, text);
    _code.value = TextEditingValue(
      text: next,
      selection: TextSelection.collapsed(offset: start + text.length - back),
    );
    _focus.requestFocus();
  }

  @override
  Widget build(BuildContext context) {
    final example = widget.solution?.code;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          decoration: BoxDecoration(
            color: AppColors.code,
            borderRadius: BorderRadius.circular(AppTheme.radius),
          ),
          child: TextField(
            controller: _code,
            focusNode: _focus,
            readOnly: widget.locked,
            minLines: 4,
            maxLines: 12,
            keyboardType: TextInputType.multiline,
            autocorrect: false,
            enableSuggestions: false,
            smartQuotesType:
                SmartQuotesType.disabled, // kutip lurus, bukan kutip miring
            smartDashesType: SmartDashesType.disabled,
            textCapitalization: TextCapitalization.none,
            inputFormatters: [LengthLimitingTextInputFormatter(2000)],
            cursorColor: AppColors.codeInk,
            style: AppText.mono.copyWith(color: AppColors.codeInk, height: 1.5),
            decoration: InputDecoration.collapsed(
              hintText: '# tulis kodemu di sini',
              hintStyle: AppText.mono.copyWith(color: AppColors.codeComment),
            ),
          ),
        ),
        if (!widget.locked) ...[
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final (label, text, back) in _symbols)
                ActionChip(
                  label: Text(label, style: AppText.mono),
                  onPressed: () => _insert(text, back),
                  backgroundColor: AppColors.surface,
                  side: const BorderSide(color: AppColors.control),
                ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            widget.q.fix
                ? 'Kode di atas masih salah. Ubah langsung di editor sampai hasilnya sama dengan target output.'
                : 'Spasi dan jenis tanda kutip tidak berpengaruh. Huruf besar dan kecil berpengaruh.',
            style: AppText.small,
          ),
        ],
        if (widget.locked && example != null && example.isNotEmpty) ...[
          const SizedBox(height: 14),
          const Text('Contoh jawaban yang benar:', style: AppText.small),
          const SizedBox(height: 6),
          CodeBlock(example.split('\n')),
        ],
      ],
    );
  }
}
