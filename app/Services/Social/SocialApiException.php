<?php

namespace App\Services\Social;

use RuntimeException;

/**
 * A failed Instagram or Threads call, with a message that is safe to show.
 *  - retryable: try again later (network, 5xx, rate limit);
 *  - uncertain: the request may have created something (never repeat blindly);
 *  - reconnect: the sign-in is no longer valid.
 */
class SocialApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly ?int $status = null,
        public readonly bool $retryable = false,
        public readonly bool $uncertain = false,
        public readonly bool $reconnect = false,
        public readonly ?int $retryAfter = null,
        public readonly ?string $detail = null,
    ) {
        parent::__construct($message);
    }
}
