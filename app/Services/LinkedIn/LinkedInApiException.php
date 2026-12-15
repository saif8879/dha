<?php

namespace App\Services\LinkedIn;

use RuntimeException;

/**
 * A LinkedIn call that did not succeed, turned into a message a business user can act on.
 * LinkedIn's own explanation (its "message" field) is kept in $detail and shown with the message,
 * after LinkedInClient::cleanDetail() removed anything that looks like a token.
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
        public readonly ?string $detail = null,
    ) {
        parent::__construct($message);
    }

    /**
     * @param  string  $action  what was being done, e.g. "the post" or "the image upload"
     * @param  string|null  $detail  LinkedIn's own explanation, already cleaned
     */
    public static function fromStatus(int $status, bool $requestMayHaveCreated = false, ?int $retryAfter = null, string $serviceCode = '', ?string $detail = null, string $action = 'the post'): self
    {
        $said = $detail ? ' LinkedIn said: "'.$detail.'"' : '';
        $make = fn (string $text, string $code, bool $retryable = false, bool $uncertain = false, bool $reconnect = false) => new self(
            $text.$said.' (HTTP '.$status.')', $code, $status, $retryable, $uncertain, $reconnect, $retryAfter, $detail);

        return match (true) {
            $status === 401 => $make('LinkedIn no longer accepts this connection. Reconnect the LinkedIn account and try again.', 'LINKEDIN_TOKEN_INVALID', reconnect: true),
            $status === 403 => $make('LinkedIn refused '.$action.'. The account may lack permission for this profile or page, or the LinkedIn app is not approved for it.', 'LINKEDIN_PERMISSION_DENIED'),
            $status === 404 => $make('LinkedIn could not find what '.$action.' refers to. It may have been deleted on LinkedIn.', 'LINKEDIN_NOT_FOUND'),
            $status === 409 => $make('LinkedIn reported a conflict for '.$action.'. Check LinkedIn before trying again.', 'LINKEDIN_CONFLICT'),
            $status === 413 => $make('The file is too large for LinkedIn.', 'LINKEDIN_PAYLOAD_TOO_LARGE'),
            // LinkedIn answers a call made with an old or unknown Linkedin-Version header with 426.
            $status === 426 => $make('LinkedIn no longer accepts the API version this server uses ('.config('linkedin.api_version').'). The administrator must set LINKEDIN_API_VERSION to a current version.', 'LINKEDIN_VERSION'),
            $status === 422, $status === 400 => $serviceCode === 'DUPLICATE_POST'
                ? $make('LinkedIn rejected '.$action.' as a duplicate of a recent post. Change the text and try again.', 'LINKEDIN_DUPLICATE')
                : $make('LinkedIn rejected '.$action.'. Edit it and try again.', 'LINKEDIN_INVALID_REQUEST'),
            $status === 429 => $make('LinkedIn rate limit reached. It will be tried again automatically later.', 'LINKEDIN_RATE_LIMITED', retryable: true),
            $status >= 500 => $requestMayHaveCreated
                ? $make('LinkedIn did not confirm the result. It may have published the post. Check LinkedIn before publishing again.', 'LINKEDIN_UNCERTAIN', uncertain: true)
                : $make('LinkedIn is temporarily unavailable. It will be tried again automatically.', 'LINKEDIN_UNAVAILABLE', retryable: true),
            default => $make('LinkedIn returned an unexpected answer for '.$action.'.', 'LINKEDIN_UNEXPECTED'),
        };
    }
}
