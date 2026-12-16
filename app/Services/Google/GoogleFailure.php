<?php

namespace App\Services\Google;

/** Only safe, local messages may be shown to users or saved on a sync source. */
final class GoogleFailure extends \RuntimeException {}
