import 'package:flutter/material.dart';

import 'screens/start/splash_screen.dart';
import 'services/api_client.dart';
import 'services/sound_service.dart';
import 'theme/app_theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await ApiClient.instance
      .loadToken(); // token login tersimpan dari sesi sebelumnya
  await SoundService.instance.load(); // pilihan suara nyala/mati
  runApp(const YoPythonApp());
}

class YoPythonApp extends StatelessWidget {
  const YoPythonApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'YoPython',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      home: const SplashScreen(),
    );
  }
}
