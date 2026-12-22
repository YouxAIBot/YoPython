<?php

namespace App\Services\MiniPython;

use RuntimeException;

/** Fitur Python yang belum dikenal. Penilai lalu kembali ke pencocokan jawaban, bukan menebak. */
class Unsupported extends RuntimeException {}
