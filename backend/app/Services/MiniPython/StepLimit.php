<?php

namespace App\Services\MiniPython;

use RuntimeException;

/** Kode terlalu lama atau hasilnya terlalu besar, biasanya perulangan yang tidak pernah berhenti. */
class StepLimit extends RuntimeException {}
