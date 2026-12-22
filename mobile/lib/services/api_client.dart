import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../models/api_models.dart';
import '../models/models.dart';
import 'api_config.dart';

/// Error dari API. [code] sama dengan field "code" dari Laravel,
/// contoh: no_hearts, lesson_locked, already_answered.
/// [status] 0 artinya tidak ada koneksi ke server.
class ApiException implements Exception {
  final int status;
  final String code;
  final String message;
  const ApiException(this.status, this.code, this.message);

  bool get isUnauthorized => status == 401;
  bool get isOffline => status == 0;

  @override
  String toString() => message;
}

/// Satu-satunya pintu ke backend (aturan DRY): semua layar memanggil API lewat kelas ini.
/// Panggil `await ApiClient.instance.loadToken();` sekali di main().
class ApiClient {
  ApiClient._();
  static final ApiClient instance = ApiClient._();

  static const _tokenKey = 'yopython_token';
  final http.Client _http = http.Client();
  String? _token;

  bool get isLoggedIn => _token != null;

  Future<void> loadToken() async {
    final prefs = await SharedPreferences.getInstance();
    _token = prefs.getString(_tokenKey);
  }

  Future<void> _saveToken(String? token) async {
    _token = token;
    final prefs = await SharedPreferences.getInstance();
    if (token == null) {
      await prefs.remove(_tokenKey);
    } else {
      await prefs.setString(_tokenKey, token);
    }
  }

  Future<Map<String, dynamic>> send(
    String method,
    String path, [
    Map<String, dynamic>? body,
  ]) async {
    final request = http.Request(method, Uri.parse('${ApiConfig.baseUrl}$path'))
      ..headers.addAll({
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (_token != null) 'Authorization': 'Bearer $_token',
      });
    if (body != null) request.body = jsonEncode(body);

    final http.Response res;
    try {
      res = await http.Response.fromStream(
        await _http.send(request).timeout(const Duration(seconds: 15)),
      );
    } on TimeoutException {
      throw const ApiException(
        0,
        'timeout',
        'Server tidak merespons. Coba lagi sebentar.',
      );
    } catch (_) {
      throw const ApiException(0, 'offline', 'Tidak bisa terhubung ke server.');
    }

    final dynamic data = res.body.isEmpty
        ? <String, dynamic>{}
        : jsonDecode(res.body);
    final map = data is Map<String, dynamic>
        ? data
        : <String, dynamic>{'data': data};

    if (res.statusCode >= 400) {
      if (res.statusCode == 401) await _saveToken(null);
      var message =
          map['message']?.toString() ??
          'Terjadi kesalahan (${res.statusCode}).';
      final errors = map['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) message = first.first.toString();
      }
      throw ApiException(
        res.statusCode,
        map['code']?.toString() ?? 'http_${res.statusCode}',
        message,
      );
    }
    return map;
  }

  // ------------------------------------------------------------ Akun

  /// Mendaftar langkah 1: kirim data diri. Server mengirim kode 6 angka ke email itu.
  Future<PendingRegistration> register({
    required String name,
    required String email,
    required String password,
    required int dailyTarget,
  }) async => PendingRegistration.fromJson(
    await send('POST', '/auth/register', {
      'name': name,
      'email': email,
      'password': password,
      'daily_target': dailyTarget,
    }),
  );

  /// Mendaftar langkah 2: kode benar, akun dibuat dan pemain langsung masuk.
  Future<UserStats> verifyRegistration(String id, String code) =>
      _signIn('/auth/register/verify', {'registration_id': id, 'code': code});

  Future<PendingRegistration> resendRegistration(String id) async =>
      PendingRegistration.fromJson(
        await send('POST', '/auth/register/resend', {'registration_id': id}),
      );

  Future<UserStats> login({required String email, required String password}) =>
      _signIn('/auth/login', {'email': email, 'password': password});

  /// Endpoint yang membalas token login: simpan tokennya, kembalikan data pemain.
  Future<UserStats> _signIn(String path, Map<String, dynamic> body) async {
    final j = await send('POST', path, {
      ...body,
      'device_name': 'yopython-app',
    });
    await _saveToken(j['token'] as String);
    return UserStats.fromJson(j['user'] as Map<String, dynamic>);
  }

  Future<void> logout() async {
    try {
      await send('POST', '/auth/logout');
    } finally {
      await _saveToken(null);
    }
  }

  /// Lupa kata sandi langkah 1: minta kode 6 angka ke email. Mengembalikan pesan dari server.
  Future<String> forgotPassword(String email) async =>
      (await send('POST', '/auth/forgot-password', {'email': email}))['message']
          as String;

  /// Lupa kata sandi langkah 2: ganti kata sandi dengan kode dari email.
  Future<String> resetPassword({
    required String email,
    required String code,
    required String password,
  }) async =>
      (await send('POST', '/auth/reset-password', {
            'email': email,
            'code': code,
            'password': password,
          }))['message']
          as String;

  Future<UserStats> me() async => UserStats.fromJson(await send('GET', '/me'));

  Future<UserStats> updateMe({String? name, int? dailyTarget}) async =>
      UserStats.fromJson(
        await send('PATCH', '/me', {
          'name': ?name,
          'daily_target': ?dailyTarget,
        }),
      );

  // ------------------------------------------------------------ Materi & kuis

  Future<CurriculumData> curriculum() async =>
      CurriculumData.fromJson(await send('GET', '/curriculum'));

  Future<QuizSession> startLesson(String lessonId) async =>
      QuizSession.fromJson(await send('POST', '/lessons/$lessonId/start'));

  Future<QuizSession> startPractice() async =>
      QuizSession.fromJson(await send('POST', '/practice/start'));

  /// Kirim jawaban. Isi [choice] untuk soal pilihan, [line] + [choice] untuk temukan bug,
  /// [order] untuk susun kode, atau [code] untuk tulis kode.
  Future<AnswerCheck> answer(
    int attemptId,
    String questionId, {
    int? choice,
    int? line,
    List<int>? order,
    String? code,
    int? durationMs,
  }) async => answerCheckFromJson(
    await send('POST', '/attempts/$attemptId/answer', {
      'question': questionId,
      'choice': ?choice,
      'line': ?line,
      'order': ?order,
      'code': ?code,
      'duration_ms': ?durationMs,
    }),
  );

  Future<FinishResult> finish(int attemptId) async =>
      FinishResult.fromJson(await send('POST', '/attempts/$attemptId/finish'));

  Future<Leaderboard> leaderboard() async =>
      Leaderboard.fromJson(await send('GET', '/leaderboard'));
}
