import 'package:flutter/foundation.dart';

import '../models/api_models.dart';

/// Data pemain yang dipakai banyak layar sekaligus (header, profil, nyawa).
/// Layar yang perlu ikut berubah cukup membungkus widget-nya dengan
/// `ValueListenableBuilder(valueListenable: AppState.user, ...)`.
class AppState {
  AppState._();

  static final ValueNotifier<UserStats?> user = ValueNotifier<UserStats?>(null);

  /// Naik setiap kali sesi kuis selesai, supaya Home dan Peringkat memuat ulang datanya.
  static final ValueNotifier<int> progressTick = ValueNotifier<int>(0);

  static void afterQuiz(UserStats updated) {
    user.value = updated;
    progressTick.value++;
  }
}
