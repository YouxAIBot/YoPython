import 'package:audioplayers/audioplayers.dart';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Efek suara YoPython. Berkasnya ada di `assets/sounds/<nama>.mp3`.
enum Sfx { correct, wrong, welcome }

/// Memutar efek suara dan menyimpan pilihan suara nyala/mati di perangkat.
class SoundService {
  SoundService._();
  static final SoundService instance = SoundService._();

  static const _mutedKey = 'yopython_muted';

  /// Dipantau tombol Suara di Profil.
  final ValueNotifier<bool> muted = ValueNotifier<bool>(false);
  final AudioPlayer _player = AudioPlayer();

  Future<void> load() async {
    final prefs = await SharedPreferences.getInstance();
    muted.value = prefs.getBool(_mutedKey) ?? false;
  }

  Future<void> setMuted(bool value) async {
    muted.value = value;
    if (value) await _player.stop();
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_mutedKey, value);
  }

  Future<void> play(Sfx sound) async {
    if (muted.value) return;
    try {
      await _player.stop();
      await _player.play(AssetSource('sounds/${sound.name}.mp3'));
    } catch (e) {
      // Contoh: browser menahan suara sebelum pengguna mengetuk layar. Aplikasi tetap jalan tanpa suara.
      debugPrint('Suara $sound tidak bisa diputar: $e');
    }
  }
}
