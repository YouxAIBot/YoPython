// Memastikan JSON dari API Laravel terbaca jadi objek yang benar.
// Bentuk JSON dijelaskan di docs/API-DAN-DATA.md. Jalankan: flutter test
import 'package:flutter_test/flutter_test.dart';
import 'package:yopython/models/api_models.dart';
import 'package:yopython/models/models.dart';

Map<String, dynamic> soal(String type, [Map<String, dynamic> isi = const {}]) =>
    {'id': 'u1l1q1', 'type': type, 'prompt': 'Soal?', ...isi};

Map<String, dynamic> sesi(String mode, [Map<String, dynamic> isi = const {}]) =>
    {'attempt_id': 7, 'mode': mode, 'questions': <dynamic>[], ...isi};

void main() {
  group('questionFromJson mengenali semua jenis soal', () {
    const pilihan = {
      'code': ['print(1)'],
      'choices': ['1', '2'],
    };

    test('output', () {
      final q = questionFromJson(soal('output', pilihan)) as OutputQuestion;
      expect(q.choices, ['1', '2']);
      expect(q.targetOutput, isNull);
    });

    test('fill', () {
      final q = questionFromJson(
        soal('fill', {...pilihan, 'target_output': '1'}),
      ) as FillQuestion;
      expect(q.targetOutput, '1');
    });

    test('spot_bug', () {
      final q = questionFromJson(soal('spot_bug', pilihan)) as SpotBugQuestion;
      expect(q.code, ['print(1)']);
    });

    test('parsons', () {
      final q = questionFromJson(
        soal('parsons', {
          'fixed_top': ['n = 3'],
          'bank': ['print(n)', 'n = 4'],
          'answer_length': 1,
        }),
      ) as ParsonsQuestion;
      expect(q.bank.length, 2);
      expect(q.answerLength, 1);
    });

    test('write_code dan fix_code memakai editor yang sama', () {
      final tulis = questionFromJson(
        soal('write_code', {'starter': <String>[]}),
      ) as WriteCodeQuestion;
      final perbaiki = questionFromJson(
        soal('fix_code', {
          'starter': ['print("Halo"'],
        }),
      ) as WriteCodeQuestion;
      expect(tulis.fix, isFalse);
      expect(perbaiki.fix, isTrue);
      expect(perbaiki.starter, ['print("Halo"']);
    });
  });

  group('QuizSession.usesHearts', () {
    test('mengikuti server', () {
      expect(
        QuizSession.fromJson(sesi('lesson', {'uses_hearts': true})).usesHearts,
        isTrue,
      );
      // Mengulang lesson yang sudah tamat.
      expect(
        QuizSession.fromJson(sesi('lesson', {'uses_hearts': false})).usesHearts,
        isFalse,
      );
    });

    test('server lama tanpa uses_hearts: hanya mode lesson', () {
      expect(QuizSession.fromJson(sesi('lesson')).usesHearts, isTrue);
      expect(QuizSession.fromJson(sesi('practice')).usesHearts, isFalse);
      expect(QuizSession.fromJson(sesi('final')).usesHearts, isFalse);
    });
  });

  group('tes lompat', () {
    test('sesi skip berwaktu dan tanpa nyawa', () {
      final s = QuizSession.fromJson(
        sesi('skip', {'seconds_left': 2250, 'pass_percent': 80}),
      );
      expect(s.isTest, isTrue);
      expect(s.practice, isFalse);
      expect(s.usesHearts, isFalse);
    });

    test('kurikulum membawa keterangan tes dan status open', () {
      Map<String, dynamic> unit(int n, String status, dynamic tes) => {
        'id': 100 + n,
        'number': n,
        'title': 'Unit',
        'skip_test': tes,
        'lessons': [
          {
            'id': 'u${n}l1',
            'unit_number': n,
            'number': 1,
            'title': 'Lesson',
            'status': status,
            'intro': {'heading': 'H', 'body': 'B'},
            'questions': <dynamic>[],
          },
        ],
      };
      final d = CurriculumData.fromJson({
        'tracks': [
          {
            'number': 1,
            'title': 'Beginner 1',
            'units': [
              unit(1, 'open', null),
              unit(11, 'locked', {
                'questions': 50,
                'time_limit_seconds': 2250,
                'pass_percent': 80,
                'unit_count': 10,
              }),
            ],
          },
        ],
      });
      expect(d.units[0].skipTest, isNull);
      expect(d.units[0].lessons.single.status, LessonStatus.open);
      expect(d.units[1].id, 111);
      expect(d.units[1].skipTest!.minCorrect, 40);
      expect(d.units[1].skipTest!.minutes, 38);
    });
  });

  test('jawaban final tidak membawa benar/salah', () {
    final a = answerCheckFromJson({'hidden': true, 'answered': 1});
    expect(a.hidden, isTrue);
    expect(a.hearts, isNull);
  });

  test('jawaban lesson membawa penjelasan, kunci, dan sisa nyawa', () {
    final a = answerCheckFromJson({
      'correct': false,
      'note': 'Kurungnya belum ditutup.',
      'solution': {'code': 'print("Halo")'},
      'hearts': 4,
      'next_heart_in': 300,
      'retry_later': true,
    });
    expect(a.note, 'Kurungnya belum ditutup.');
    expect(a.solution.code, 'print("Halo")');
    expect(a.hearts, 4);
    expect(a.nextHeartIn, const Duration(minutes: 5));
    expect(a.retryLater, isTrue);
  });

  test('pendaftaran yang menunggu kode', () {
    final p = PendingRegistration.fromJson({
      'registration_id': 'abc',
      'email': 'rina@email.com',
      'resend_in': 60,
    });
    expect(p.id, 'abc');
    expect(p.email, 'rina@email.com');
    expect(p.resendIn, const Duration(minutes: 1));
  });
}
