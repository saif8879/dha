<?php

namespace App\Services\LinkedIn;

use RuntimeException;

/**
 * A LinkedIn call that did not succeed, already turned into a message a business user can act on.
 * The raw LinkedIn body is never put in the message: it can quote tokens or personal data.
 *
 *  retryable  nothing was created at LinkedIn; the same call can be tried again later
 *  uncertain  LinkedIn may have accepted the request (timeout / 5xx after sending): never resend blindly
 *  reconnect  the token is no longer valid; the member must connect again
 */
class LinkedInApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly ?int $status = null,
        public readonly bool $retryable = false,
        public readonly bool $uncertain = false,
        public readonly bool $reconnect = false,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    public static function fromStatus(int $status, bool $requestMayHaveCreated = false, ?int $retryAfter = null, string $serviceCode = ''): self
    {
        return match (true) {
            $status === 401 => new self('LinkedIn no longer accepts this connection. Reconnect the LinkedIn account and try again.', 'LINKEDIN_TOKEN_INVALID', 401, reconnect: true),
            $status === 403 => new self('LinkedIn refused this action. The account may lack permission for this page, or the app is not approved for it.', 'LINKEDIN_PERMISSION_DENIED', 403),
            $status === 404 => new self('LinkedIn could not find this item. It may have been deleted on LinkedIn.', 'LINKEDIN_NOT_FOUND', 404),
            $status === 409 => new self('LinkedIn reported a conflict. Check the post on LinkedIn before trying again.', 'LINKEDIN_CONFLICT', 409),
            $status === 413 => new self('The file is too large for LinkedIn.', 'LINKEDIN_PAYLOAD_TOO_LARGE', 413),
            $status === 422, $status === 400 => new self('LinkedIn rejected the post content'.($serviceCode === 'DUPLICATE_POST' ? ' as a duplicate of a recent post' : '').'. Edit the post and try again.', $serviceCode === 'DUPLICATE_POST' ? 'LINKEDIN_DUPLICATE' : 'LINKEDIN_INVALID_REQUEST', $status),
            $status === 429 => new self('LinkedIn rate limit reached. The post will be tried again automatically later.', 'LINKEDIN_RATE_LIMITED', 429, retryable: true, retryAfter: $retryAfter),
            $status >= 500 => $requestMayHaveCreated
                ? new self('LinkedIn did not confirm the result. It may have published the post. Check LinkedIn before publishing again.', 'LINKEDIN_UNCERTAIN', $status, uncertain: true)
                : new self('LinkedIn is temporarily unavailable. It will be tried again automatically.', 'LINKEDIN_UNAVAILABLE', $status, retryable: true),
            default => new self('LinkedIn returned an unexpected answer ('.$status.').', 'LINKEDIN_UNEXPECTED', $status),
        };
    }
}
