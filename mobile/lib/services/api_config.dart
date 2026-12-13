import 'dart:io' show Platform;

import 'package:flutter/foundation.dart' show kIsWeb;

/// Alamat API backend YoPython (Laravel di Docker).
///
/// - Emulator Android : http://10.0.2.2/api  (10.0.2.2 = laptop dari dalam emulator)
/// - Windows          : http://127.0.0.1/api
/// - Web/PWA (build)  : server yang sama dengan halamannya, contoh https://yopython.test/api
/// - `flutter run -d chrome` : http://127.0.0.1/api (halaman dilayani server dev Flutter di port lain)
/// - HP asli (aplikasi) : jalankan dengan
///   `flutter run --dart-define=API_URL=http://<IP-laptop>/api`
class ApiConfig {
  static const _override = String.fromEnvironment('API_URL');

  static String get baseUrl {
    if (_override.isNotEmpty) return _override;
    if (kIsWeb) {
      final page = Uri.base;
      final devServer = page.hasPort && page.port != 80 && page.port != 443;
      return devServer
          ? 'http://127.0.0.1/api'
          : page.resolve('/api').toString();
    }
    if (Platform.isAndroid) return 'http://10.0.2.2/api';
    return 'http://127.0.0.1/api';
  }
}
