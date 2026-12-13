import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

// Komponen form yang dipakai bersama oleh layar Daftar/Masuk dan Lupa kata sandi (DRY).

/// Gaya kotak isian YoPython.
InputDecoration yoInput(String hint, {Widget? suffix}) {
  OutlineInputBorder border(Color color, [double width = 1]) =>
      OutlineInputBorder(
        borderRadius: BorderRadius.circular(AppTheme.radius),
        borderSide: BorderSide(color: color, width: width),
      );
  return InputDecoration(
    hintText: hint,
    filled: true,
    fillColor: AppColors.surface,
    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
    suffixIcon: suffix,
    enabledBorder: border(AppColors.control),
    focusedBorder: border(AppColors.accent, 2),
    errorBorder: border(AppColors.neg),
    focusedErrorBorder: border(AppColors.neg, 2),
  );
}

/// Validasi email sederhana di aplikasi (server tetap memvalidasi ulang).
String? validateEmail(String? value) {
  final t = value?.trim() ?? '';
  if (t.isEmpty) return 'Email wajib diisi';
  if (!RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(t)) {
    return 'Format email belum benar';
  }
  return null;
}

/// Judul kecil di atas kotak isian.
class FieldLabel extends StatelessWidget {
  final String text;
  const FieldLabel(this.text, {super.key});

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 6, top: 14),
    child: Text(
      text,
      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w500),
    ),
  );
}

/// Kotak pesan di bawah form: merah untuk error, hijau untuk info.
class FormMessage extends StatelessWidget {
  final String message;
  final bool isError;
  const FormMessage(this.message, {super.key, this.isError = true});

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 16),
    child: Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isError ? AppColors.negSoft : AppColors.posSoft,
        borderRadius: BorderRadius.circular(AppTheme.radius),
      ),
      child: Text(
        message,
        style: TextStyle(color: isError ? AppColors.negInk : AppColors.posInk),
      ),
    ),
  );
}

/// Isian kata sandi dengan tombol lihat/sembunyikan, minimal 8 karakter.
class PasswordField extends StatefulWidget {
  final TextEditingController controller;
  final String hint;
  const PasswordField({
    super.key,
    required this.controller,
    this.hint = 'Minimal 8 karakter',
  });

  @override
  State<PasswordField> createState() => _PasswordFieldState();
}

class _PasswordFieldState extends State<PasswordField> {
  bool hidden = true;

  @override
  Widget build(BuildContext context) => TextFormField(
    controller: widget.controller,
    obscureText: hidden,
    decoration: yoInput(
      widget.hint,
      suffix: IconButton(
        tooltip: hidden ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi',
        icon: Icon(
          hidden ? Icons.visibility_outlined : Icons.visibility_off_outlined,
        ),
        onPressed: () => setState(() => hidden = !hidden),
      ),
    ),
    validator: (v) =>
        (v == null || v.length < 8) ? 'Kata sandi minimal 8 karakter' : null,
  );
}
