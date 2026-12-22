import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../services/api_client.dart';
import '../../state/app_state.dart';
import '../../theme/app_theme.dart';
import '../../widgets/common.dart';
import '../../widgets/form_fields.dart';
import 'forgot_password_screen.dart';
import 'target_screen.dart';
import 'verify_email_screen.dart';
import '../home/main_shell.dart';

/// 03 Registrasi: pilihan Daftar | Masuk dan form. StatefulWidget karena ada input.
///
/// Form divalidasi di aplikasi, lalu dikirim ke POST /api/auth/register atau /api/auth/login.
/// Setelah mendaftar, pemain memasukkan kode dari email di VerifyEmailScreen.
/// Pesan error dari server (email sudah dipakai, password salah, terlalu banyak percobaan) tampil di bawah form.
class RegisterScreen extends StatefulWidget {
  final int dailyGoalXp;
  final bool startWithLogin;
  const RegisterScreen({
    super.key,
    this.dailyGoalXp = 20,
    this.startWithLogin = false,
  });

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _pass = TextEditingController();
  late int mode = widget.startWithLogin ? 1 : 0; // 0 = Daftar, 1 = Masuk
  bool loading = false;
  String? serverError;

  bool get isRegister => mode == 0;

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _pass.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (loading || !_form.currentState!.validate()) return;
    setState(() {
      loading = true;
      serverError = null;
    });
    try {
      final api = ApiClient.instance;
      if (isRegister) {
        final pending = await api.register(
          name: _name.text.trim(),
          email: _email.text.trim(),
          password: _pass.text,
          dailyTarget: widget.dailyGoalXp,
        );
        if (mounted) await _verify(pending);
        return;
      }
      AppState.user.value = await api.login(
        email: _email.text.trim(),
        password: _pass.text,
      );
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const MainShell()),
        (_) => false,
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(
        () => serverError = e.isOffline
            ? 'Tidak bisa terhubung ke server. Cek internetmu.'
            : e.message,
      );
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  /// Buka layar kode verifikasi. Kalau berhasil, layar itu langsung pindah ke Home.
  /// Kalau kodenya hangus, layar itu ditutup dengan pesan yang ditampilkan di form ini.
  Future<void> _verify(PendingRegistration pending) async {
    setState(() => loading = false);
    final message = await Navigator.of(context).push<String>(
      MaterialPageRoute(builder: (_) => VerifyEmailScreen(pending: pending)),
    );
    if (mounted && message != null) setState(() => serverError = message);
  }

  Future<void> _forgot() async {
    final changed = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => ForgotPasswordScreen(initialEmail: _email.text.trim()),
      ),
    );
    if (changed != true || !mounted) return;
    setState(() {
      mode = 1;
      serverError = null;
      _pass.clear();
    });
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text(
          'Kata sandi sudah diganti. Masuk dengan kata sandi baru.',
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Form(
          key: _form,
          child: Column(
            children: [
              OnboardTop(progress: isRegister ? 0.75 : 1),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
                  children: [
                    SegmentedChoice(
                      options: const ['Daftar', 'Masuk'],
                      selected: mode,
                      onChanged: (i) => setState(() {
                        mode = i;
                        serverError =
                            null; // pesan error tab lain tidak ikut terbawa
                      }),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      isRegister ? 'Buat akunmu' : 'Masuk ke akunmu',
                      style: AppText.h1,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      isRegister
                          ? 'Simpan progres dan streak-mu di perangkat mana pun.'
                          : 'Lanjutkan streak dan progres belajarmu.',
                      style: AppText.lead,
                    ),
                    if (isRegister) ...[
                      const FieldLabel('Nama panggilan'),
                      TextFormField(
                        controller: _name,
                        textInputAction: TextInputAction.next,
                        decoration: yoInput('Contoh: Rina'),
                        validator: (v) => (v == null || v.trim().isEmpty)
                            ? 'Nama panggilan wajib diisi'
                            : null,
                      ),
                    ],
                    const FieldLabel('Email'),
                    TextFormField(
                      controller: _email,
                      keyboardType: TextInputType.emailAddress,
                      textInputAction: TextInputAction.next,
                      decoration: yoInput('nama@email.com'),
                      validator: validateEmail,
                    ),
                    const FieldLabel('Kata sandi'),
                    PasswordField(controller: _pass),
                    if (!isRegister)
                      Align(
                        alignment: Alignment.centerLeft,
                        child: TextButton(
                          onPressed: _forgot,
                          style: TextButton.styleFrom(
                            foregroundColor: AppColors.ink,
                            padding: EdgeInsets.zero,
                          ),
                          child: const Text(
                            'Lupa kata sandi?',
                            style: TextStyle(fontWeight: FontWeight.w600),
                          ),
                        ),
                      ),
                    if (serverError != null) FormMessage(serverError!),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
                child: AppButton(
                  loading ? 'Memproses...' : (isRegister ? 'Daftar' : 'Masuk'),
                  onPressed: loading ? null : _submit,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
