import 'dart:async';

import 'package:flutter/material.dart';

import '../../models/api_models.dart';
import '../../services/api_client.dart';
import '../../state/app_state.dart';
import '../../theme/app_theme.dart';
import '../../widgets/code_input.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/motion.dart';
import '../home/main_shell.dart';
import 'target_screen.dart' show OnboardTop;

/// Langkah terakhir mendaftar: masukkan kode 6 angka dari email.
/// Kode langsung diperiksa begitu angka keenam diketik (POST /api/auth/register/verify).
///
/// Layar ditutup dengan pesan (String) kalau kodenya hangus dan pemain harus mendaftar ulang.
class VerifyEmailScreen extends StatefulWidget {
  final PendingRegistration pending;
  const VerifyEmailScreen({super.key, required this.pending});

  @override
  State<VerifyEmailScreen> createState() => _VerifyEmailScreenState();
}

class _VerifyEmailScreenState extends State<VerifyEmailScreen> {
  final _code = TextEditingController();
  final _focus = FocusNode();
  Timer? _timer;
  late DateTime _resendAt;
  int _wait = 0; // detik sampai boleh kirim ulang
  int _wrong = 0; // naik tiap kode salah, memicu animasi getar
  bool loading = false;
  bool codeRejected = false; // kotak merah sampai pemain mengetik lagi
  String? error;
  String? info;

  @override
  void initState() {
    super.initState();
    _startWait(widget.pending.resendIn);
  }

  @override
  void dispose() {
    _timer?.cancel();
    _code.dispose();
    _focus.dispose();
    super.dispose();
  }

  void _startWait(Duration wait) {
    _timer?.cancel();
    _resendAt = DateTime.now().add(wait);
    _wait = wait.inSeconds;
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      final ms = _resendAt.difference(DateTime.now()).inMilliseconds;
      setState(() => _wait = ms <= 0 ? 0 : (ms / 1000).ceil());
      if (_wait == 0) timer.cancel();
    });
  }

  Future<void> _run(Future<void> Function(ApiClient api) task) async {
    if (loading) return;
    setState(() {
      loading = true;
      error = null;
      info = null;
    });
    try {
      await task(ApiClient.instance);
    } on ApiException catch (e) {
      if (!mounted) return;
      if (e.code == 'registration_expired') {
        Navigator.of(context).pop(e.message);
        return;
      }
      setState(() {
        error = e.isOffline
            ? 'Tidak bisa terhubung ke server. Cek internetmu.'
            : e.message;
        if (e.code == 'invalid_code') {
          codeRejected = true;
          _wrong++;
          _code.clear();
          _focus.requestFocus();
        }
      });
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> _verify() => _run((api) async {
    AppState.user.value = await api.verifyRegistration(
      widget.pending.id,
      _code.text,
    );
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const MainShell()),
      (_) => false,
    );
  });

  Future<void> _resend() => _run((api) async {
    final next = await api.resendRegistration(widget.pending.id);
    if (!mounted) return;
    setState(() {
      _code.clear();
      codeRejected = false;
      info = 'Kode baru sudah dikirim. Kode lama tidak berlaku lagi.';
      _startWait(next.resendIn);
    });
    _focus.requestFocus();
  });

  void _typed(String value) {
    if (codeRejected || error != null) {
      setState(() {
        codeRejected = false;
        error = null;
      });
    }
    if (value.length == CodeInput.length) _verify();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            const OnboardTop(progress: 1),
            Expanded(
              // Isi berada di tengah, dan bisa digulir kalau keyboard menutupi layar kecil.
              child: LayoutBuilder(
                builder: (context, box) => SingleChildScrollView(
                  padding: const EdgeInsets.symmetric(horizontal: 20),
                  child: ConstrainedBox(
                    constraints: BoxConstraints(minHeight: box.maxHeight),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: _content(),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  List<Widget> _content() => [
    const CircleAvatar(
      radius: 32,
      backgroundColor: AppColors.soft,
      child: Icon(
        Icons.mark_email_unread_outlined,
        size: 30,
        color: AppColors.accent,
      ),
    ),
    const SizedBox(height: 20),
    const Text('Cek emailmu', style: AppText.h1, textAlign: TextAlign.center),
    const SizedBox(height: 8),
    Text.rich(
      TextSpan(
        style: AppText.lead,
        children: [
          const TextSpan(text: 'Masukkan kode 6 angka yang kami kirim ke '),
          TextSpan(
            text: widget.pending.email,
            style: const TextStyle(
              fontWeight: FontWeight.w600,
              color: AppColors.text,
            ),
          ),
        ],
      ),
      textAlign: TextAlign.center,
    ),
    const SizedBox(height: 28),
    Shake(
      trigger: _wrong,
      child: CodeInput(
        controller: _code,
        focusNode: _focus,
        isError: codeRejected,
        onChanged: _typed,
      ),
    ),
    if (loading)
      const Padding(
        padding: EdgeInsets.only(top: 16),
        child: Text('Memproses...', style: AppText.small),
      )
    else if (error != null)
      FormMessage(error!)
    else if (info != null)
      FormMessage(info!, isError: false),
    const SizedBox(height: 16),
    TextButton(
      onPressed: loading || _wait > 0 ? null : _resend,
      style: TextButton.styleFrom(
        foregroundColor: AppColors.accent,
        disabledForegroundColor: AppColors.muted,
      ),
      child: Text(
        _wait > 0 ? 'Kirim ulang kode ($_wait detik)' : 'Kirim ulang kode',
        style: const TextStyle(fontWeight: FontWeight.w600),
      ),
    ),
    const Text(
      'Tidak ada di kotak masuk? Cek folder spam.\nSalah email? Tekan tombol kembali di kiri atas.',
      style: AppText.small,
      textAlign: TextAlign.center,
    ),
    const SizedBox(height: 24),
  ];
}
