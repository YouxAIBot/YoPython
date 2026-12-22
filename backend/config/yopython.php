<?php

// Aturan permainan YoPython. Ubah angka di sini, bukan di .env
// (.env di container boilerplate ditimpa setiap container dijalankan ulang).
return [
    'max_hearts' => 5,
    'heart_refill_minutes' => 5,     // 1 nyawa kembali tiap 5 menit
    'xp_first_correct' => 10,       // soal benar pertama kali (PRD §8)
    'xp_repeat_correct' => 5,       // soal ulangan dan mode latihan
    'xp_perfect_bonus' => 5,         // bonus kalau semua soal lesson benar
    'practice_size' => 10,           // maksimal soal di sesi "Ulangi soal yang salah"
    'leaderboard_size' => 20,
    'reset_code_minutes' => 15,      // masa berlaku kode email: verifikasi pendaftaran dan lupa kata sandi
    // Final lesson berwaktu (penutup topik) dan ujian tahap.
    'final_seconds_per_question' => 30, // dipakai kalau admin tidak mengisi batas waktu
    'final_pass_percent' => 80,
    'final_grace_seconds' => 5,         // toleransi jaringan setelah waktu habis
    'xp_final_pass' => 30,
    'xp_final_fast_bonus' => 10,        // lulus dengan sisa waktu >= 25%
    'xp_exam_pass' => 80,
    // Tes lompat ke unit yang masih terkunci. Lulus tidak memberi XP.
    'skip_questions_per_unit' => 5,     // soal acak dari setiap unit sebelum tujuan
    'skip_min_questions' => 10,         // lompat dekat tetap minimal sekian soal
    'skip_seconds_per_question' => 45,
    'skip_pass_percent' => 80,
    'promote_zone' => 4,             // 4 teratas naik divisi
    'divisions' => [                 // XP minimal => nama divisi
        0 => 'Divisi Perunggu',
        500 => 'Divisi Perak',
        1500 => 'Divisi Emas',
        3000 => 'Divisi Berlian',
    ],
];
