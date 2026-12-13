import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../services/api_client.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import '../../widgets/form_fields.dart';
import 'target_screen.dart' show OnboardTop;

/// Lupa kata sandi (FR-U-05), dua langkah:
/// 1. isi email, server mengirim kode 6 angka (POST /api/auth/forgot-password)
/// 2. isi kode dan kata sandi baru (POST /api/auth/reset-password)
/// Setelah berhasil, layar ditutup dengan hasil `true` dan pemain masuk lagi dengan kata sandi baru.
class ForgotPasswordScreen extends StatefulWidget {
  final String initialEmail;
  const ForgotPasswordScreen({super.key, this.initialEmail = ''});

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  final _form = GlobalKey<FormState>();
  late final _email = TextEditingController(text: widget.initialEmail);
  final _code = TextEditingController();
  final _pass = TextEditingController();
  bool codeSent = false;
  bool loading = false;
  String? error;
  String? info;

  @override
  void dispose() {
    _email.dispose();
    _code.dispose();
    _pass.dispose();
    super.dispose();
  }

  /// Menjalankan satu permintaan ke server dengan status loading dan pesan error yang sama.
  Future<void> _run(
    Future<void> Function(ApiClient api) task, {
    bool validate = true,
  }) async {
    if (loading || (validate && !_form.currentState!.validate())) return;
    setState(() {
      loading = true;
      error = null;
    });
    try {
      await task(ApiClient.instance);
    } on ApiException catch (e) {
      if (mounted) {
        setState(
          () => error = e.isOffline
              ? 'Tidak bisa terhubung ke server. Cek internetmu.'
              : e.message,
        );
      }
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  // Kirim ulang tidak memeriksa isian kode/kata sandi yang mungkin masih kosong.
  Future<void> _sendCode({bool resend = false}) => _run((api) async {
    final message = await api.forgotPassword(_email.text.trim());
    if (!mounted) return;
    setState(() {
      codeSent = true;
      info = message;
      _code.clear();
    });
  }, validate: !resend);

  Future<void> _reset() => _run((api) async {
    await api.resetPassword(
      email: _email.text.trim(),
      code: _code.text.trim(),
      password: _pass.text,
    );
    if (mounted) Navigator.of(context).pop(true);
  });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Form(
          key: _form,
          child: Column(
            children: [
              OnboardTop(progress: codeSent ? 1 : 0.5),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
                  children: [
                    const Text('Lupa kata sandi', style: AppText.h1),
                    const SizedBox(height: 6),
                    Text(
                      codeSent
                          ? 'Masukkan kode 6 angka dari email, lalu buat kata sandi baru.'
                          : 'Kami kirim kode 6 angka ke emailmu untuk mengganti kata sandi.',
                      style: AppText.lead,
                    ),
                    const FieldLabel('Email'),
                    TextFormField(
                      controller: _email,
                      enabled: !codeSent,
                      keyboardType: TextInputType.emailAddress,
                      decoration: yoInput('nama@email.com'),
                      validator: validateEmail,
                    ),
                    if (codeSent) ...[
                      const FieldLabel('Kode dari email'),
                      TextFormField(
                        controller: _code,
                        keyboardType: TextInputType.number,
                        maxLength: 6,
                        inputFormatters: [
                          FilteringTextInputFormatter.digitsOnly,
                        ],
                        style: const TextStyle(fontSize: 20, letterSpacing: 6),
                        decoration: yoInput('123456').copyWith(counterText: ''),
                        validator: (v) => (v ?? '').length == 6
                            ? null
                            : 'Kode berisi 6 angka',
                      ),
                      const FieldLabel('Kata sandi baru'),
                      PasswordField(controller: _pass),
                      Align(
                        alignment: Alignment.centerLeft,
                        child: TextButton(
                          onPressed: loading
                              ? null
                              : () => _sendCode(resend: true),
                          style: TextButton.styleFrom(
                            foregroundColor: AppColors.ink,
                            padding: EdgeInsets.zero,
                          ),
                          child: const Text(
                            'Kirim ulang kode',
                            style: TextStyle(fontWeight: FontWeight.w600),
                          ),
                        ),
                      ),
                    ],
                    if (error != null)
                      FormMessage(error!)
                    else if (info != null)
                      FormMessage(info!, isError: false),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
                child: AppButton(
                  loading
                      ? 'Memproses...'
                      : (codeSent ? 'Ganti kata sandi' : 'Kirim kode'),
                  onPressed: loading ? null : (codeSent ? _reset : _sendCode),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
