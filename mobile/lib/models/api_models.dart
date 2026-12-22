// Model untuk data dari API Laravel YoPython.
import 'models.dart';

/// Statistik pemain dari GET /api/me (dipakai Home, Profil, Nyawa Habis).
class UserStats {
  final int id;
  final String name;
  final String email;
  final DateTime? joinedAt;
  final String division;
  final int xp;
  final int hearts;
  final int maxHearts;
  final Duration? nextHeartIn; // null kalau nyawa penuh
  final int streak;
  final int bestStreak;
  final int lessonsToday;
  final int lessonsDone;
  final int accuracy; // persen
  final int wrongToPractice;
  final List<int> activity; // 14 hari terakhir, 0-4

  const UserStats({
    required this.id,
    required this.name,
    required this.email,
    required this.joinedAt,
    required this.division,
    required this.xp,
    required this.hearts,
    required this.maxHearts,
    required this.nextHeartIn,
    required this.streak,
    required this.bestStreak,
    required this.lessonsToday,
    required this.lessonsDone,
    required this.accuracy,
    required this.wrongToPractice,
    required this.activity,
  });

  factory UserStats.fromJson(Map<String, dynamic> j) => UserStats(
    id: j['id'] as int,
    name: j['name'] as String,
    email: j['email'] as String,
    joinedAt: j['joined_at'] == null
        ? null
        : DateTime.tryParse(j['joined_at'] as String),
    division: j['division'] as String? ?? '',
    xp: j['xp'] as int,
    hearts: j['hearts'] as int,
    maxHearts: j['max_hearts'] as int,
    nextHeartIn: j['next_heart_in'] == null
        ? null
        : Duration(seconds: j['next_heart_in'] as int),
    streak: j['streak'] as int,
    bestStreak: j['best_streak'] as int,
    lessonsToday: j['lessons_today'] as int? ?? 0,
    lessonsDone: j['lessons_done'] as int,
    accuracy: j['accuracy'] as int,
    wrongToPractice: j['wrong_to_practice'] as int? ?? 0,
    activity: [for (final a in (j['activity'] as List? ?? const [])) a as int],
  );
}

/// Pendaftaran yang menunggu kode dari email (POST /auth/register). Akun belum dibuat.
class PendingRegistration {
  final String id;
  final String email;
  final Duration resendIn; // jeda sebelum boleh meminta kode lagi
  const PendingRegistration({
    required this.id,
    required this.email,
    required this.resendIn,
  });

  factory PendingRegistration.fromJson(Map<String, dynamic> j) =>
      PendingRegistration(
        id: j['registration_id'] as String,
        email: j['email'] as String,
        resendIn: Duration(seconds: j['resend_in'] as int),
      );
}

// ------------------------------------------------------------ Kurikulum & kuis

List<String> _strings(dynamic list) => [
  for (final s in (list as List? ?? const [])) s.toString(),
];

/// Hasil GET /api/curriculum.
class CurriculumData {
  final List<Track> tracks;
  final String? currentLessonId;
  const CurriculumData({required this.tracks, required this.currentLessonId});

  List<Unit> get units => [for (final t in tracks) ...t.units];
  List<Lesson> get allLessons => [for (final u in units) ...u.lessons];

  factory CurriculumData.fromJson(Map<String, dynamic> j) => CurriculumData(
    currentLessonId: j['current_lesson'] as String?,
    tracks: [
      for (final t in j['tracks'] as List)
        Track(
          number: (t as Map<String, dynamic>)['number'] as int,
          title: t['title'] as String,
          description: t['description'] as String?,
          units: [
            for (final u in t['units'] as List)
              Unit(
                id: (u as Map<String, dynamic>)['id'] as int,
                number: u['number'] as int,
                title: u['title'] as String,
                skipTest: _skipTestFromJson(
                  u['skip_test'] as Map<String, dynamic>?,
                ),
                lessons: [
                  for (final l in u['lessons'] as List)
                    lessonFromJson(l as Map<String, dynamic>),
                ],
              ),
          ],
        ),
    ],
  );
}

SkipTestInfo? _skipTestFromJson(Map<String, dynamic>? j) => j == null
    ? null
    : SkipTestInfo(
        questions: j['questions'] as int,
        timeLimitSeconds: j['time_limit_seconds'] as int,
        passPercent: j['pass_percent'] as int,
        unitCount: j['unit_count'] as int,
      );

Lesson lessonFromJson(Map<String, dynamic> j) {
  final intro = j['intro'] as Map<String, dynamic>;
  return Lesson(
    id: j['id'] as String,
    unitNumber: j['unit_number'] as int,
    number: j['number'] as int,
    title: j['title'] as String,
    status: LessonStatus.values.byName(j['status'] as String),
    bestCorrect: j['best_correct'] as int?,
    kind: j['kind'] as String? ?? 'lesson',
    timeLimitSeconds: j['time_limit_seconds'] as int?,
    passPercent: j['pass_percent'] as int?,
    intro: LessonIntro(
      heading: intro['heading'] as String,
      body: intro['body'] as String,
      code: _strings(intro['code']),
      output: intro['output'] as String? ?? '',
    ),
    questions: [
      for (final q in j['questions'] as List)
        questionFromJson(q as Map<String, dynamic>),
    ],
  );
}

Question questionFromJson(Map<String, dynamic> j) {
  final id = j['id'] as String;
  final prompt = j['prompt'] as String;
  final target = j['target_output'] as String?;
  switch (j['type']) {
    case 'parsons':
      return ParsonsQuestion(
        id: id,
        prompt: prompt,
        targetOutput: target,
        fixedTop: _strings(j['fixed_top']),
        bank: _strings(j['bank']),
        answerLength: j['answer_length'] as int,
      );
    case 'fill':
      return FillQuestion(
        id: id,
        prompt: prompt,
        targetOutput: target,
        code: _strings(j['code']),
        choices: _strings(j['choices']),
      );
    case 'write_code' || 'fix_code':
      return WriteCodeQuestion(
        id: id,
        prompt: prompt,
        targetOutput: target,
        starter: _strings(j['starter']),
        fix: j['type'] == 'fix_code',
      );
    case 'spot_bug':
      return SpotBugQuestion(
        id: id,
        prompt: prompt,
        targetOutput: target,
        code: _strings(j['code']),
        choices: _strings(j['choices']),
      );
    default:
      return OutputQuestion(
        id: id,
        prompt: prompt,
        code: _strings(j['code']),
        choices: _strings(j['choices']),
      );
  }
}

/// Sesi kuis dari POST /lessons/{id}/start, /practice/start, atau /units/{id}/skip/start.
class QuizSession {
  final int attemptId;
  final bool practice;
  final bool isTest; // berwaktu: final topik, ujian tahap, tes lompat
  final bool usesHearts; // false: latihan, tes, dan mengulang lesson tamat
  final int? secondsLeft; // sisa waktu tes menurut server
  final int? passPercent;
  final List<Question> questions;
  const QuizSession({
    required this.attemptId,
    required this.practice,
    required this.questions,
    this.isTest = false,
    this.usesHearts = true,
    this.secondsLeft,
    this.passPercent,
  });

  factory QuizSession.fromJson(Map<String, dynamic> j) => QuizSession(
    attemptId: j['attempt_id'] as int,
    practice: j['mode'] == 'practice',
    isTest: j['mode'] == 'final' || j['mode'] == 'skip',
    usesHearts: j['uses_hearts'] as bool? ?? j['mode'] == 'lesson',
    secondsLeft: j['seconds_left'] as int?,
    passPercent: j['pass_percent'] as int?,
    questions: [
      for (final q in j['questions'] as List)
        questionFromJson(q as Map<String, dynamic>),
    ],
  );
}

Solution _solutionFromJson(Map<String, dynamic>? j) {
  final s = j ?? const <String, dynamic>{};
  return Solution(
    choice: s['choice'] as int?,
    line: s['line'] as int?,
    order: s['order'] == null
        ? null
        : [for (final o in s['order'] as List) o as int],
    code: s['code'] as String?,
  );
}

AnswerCheck answerCheckFromJson(Map<String, dynamic> j) {
  if (j['hidden'] == true) {
    return const AnswerCheck(
      correct: false,
      note: '',
      solution: Solution(),
      hearts: null,
      nextHeartIn: null,
      retryLater: false,
      hidden: true,
    );
  }
  return AnswerCheck(
    correct: j['correct'] as bool,
    note: j['note'] as String? ?? '',
    solution: _solutionFromJson(j['solution'] as Map<String, dynamic>?),
    hearts: j['hearts'] as int,
    nextHeartIn: j['next_heart_in'] == null
        ? null
        : Duration(seconds: j['next_heart_in'] as int),
    retryLater: j['retry_later'] as bool? ?? false,
  );
}

/// Hasil POST /attempts/{id}/finish.
class FinishResult {
  final int xpEarned;
  final int correct; // benar di percobaan pertama
  final int retriedCorrect; // benar setelah diulang
  final int total;
  final bool completed;
  final bool perfect;
  final UserStats user;
  // Khusus final topik, ujian tahap, dan tes lompat:
  final bool? passed; // null = bukan tes
  final int? passPercent;
  final bool timeUp;
  final List<ReviewItem> review;
  const FinishResult({
    required this.xpEarned,
    required this.correct,
    required this.retriedCorrect,
    required this.total,
    required this.completed,
    required this.perfect,
    required this.user,
    this.passed,
    this.passPercent,
    this.timeUp = false,
    this.review = const [],
  });

  bool get isTest => passed != null;

  factory FinishResult.fromJson(Map<String, dynamic> j) => FinishResult(
    xpEarned: j['xp_earned'] as int,
    correct: j['correct'] as int,
    retriedCorrect: j['retried_correct'] as int? ?? 0,
    total: j['total'] as int,
    completed: j['completed'] as bool,
    perfect: j['perfect'] as bool,
    user: UserStats.fromJson(j['user'] as Map<String, dynamic>),
    passed: j['passed'] as bool?,
    passPercent: j['pass_percent'] as int?,
    timeUp: j['time_up'] as bool? ?? false,
    review: [
      for (final r in (j['review'] as List? ?? const []))
        ReviewItem(
          question: questionFromJson(
            (r as Map<String, dynamic>)['question'] as Map<String, dynamic>,
          ),
          answered: r['answered'] as bool,
          correct: r['correct'] as bool,
          solution: _solutionFromJson(r['solution'] as Map<String, dynamic>?),
          note: r['note'] as String? ?? '',
        ),
    ],
  );
}

class LeaderboardEntry {
  final int rank;
  final String name;
  final int xp;
  final bool isMe;
  const LeaderboardEntry({
    required this.rank,
    required this.name,
    required this.xp,
    required this.isMe,
  });

  factory LeaderboardEntry.fromJson(Map<String, dynamic> j) => LeaderboardEntry(
    rank: j['rank'] as int,
    name: j['name'] as String,
    xp: j['xp'] as int,
    isMe: j['is_me'] as bool,
  );
}

class Leaderboard {
  final List<LeaderboardEntry> entries;
  final LeaderboardEntry? me;
  final int promoteZone;
  const Leaderboard({
    required this.entries,
    required this.me,
    required this.promoteZone,
  });

  factory Leaderboard.fromJson(Map<String, dynamic> j) => Leaderboard(
    entries: [
      for (final e in j['entries'] as List)
        LeaderboardEntry.fromJson(e as Map<String, dynamic>),
    ],
    me: j['me'] == null
        ? null
        : LeaderboardEntry.fromJson(j['me'] as Map<String, dynamic>),
    promoteZone: j['promote_zone'] as int,
  );
}
