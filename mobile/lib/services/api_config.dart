import 'dart:io' show Platform;

import 'package:flutter/foundation.dart' show kIsWeb;

/// Alamat API backend YoPython (Laravel di Docker).
///
/// - Emulator Android : http://10.0.2.2/api  (10.0.2.2 = laptop dari dalam emulator)
/// - Windows / web    : http://127.0.0.1/api
/// - HP asli          : jalankan dengan
///   `flutter run --dart-define=API_URL=http://<IP-laptop>/api`
class ApiConfig {
  static const _override = String.fromEnvironment('API_URL');

  static String get baseUrl {
    if (_override.isNotEmpty) return _override;
    if (!kIsWeb && Platform.isAndroid) return 'http://10.0.2.2/api';
    return 'http://127.0.0.1/api';
  }
}
