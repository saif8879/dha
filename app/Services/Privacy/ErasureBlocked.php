<?php

namespace App\Services\Privacy;

use RuntimeException;

/** The account must not be erased automatically (for example a super admin). */
final class ErasureBlocked extends RuntimeException {}
