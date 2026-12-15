<?php

namespace App\Services\LinkedIn;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** The only place that talks to api.linkedin.com. Adds the documented version headers and maps failures. */
class LinkedInClient
{
    /** A new request each time: Laravel merges headers into a reused request instead of replacing them. */
    public function rest(string $token): PendingRequest
    {
        return Http::withToken($token)->acceptJson()->connectTimeout(10)->timeout(60)->withHeaders([
            'Linkedin-Version' => (string) config('linkedin.api_version'),
            'X-Restli-Protocol-Version' => '2.0.0',
        ]);
    }

    public function url(string $path): string
    {
        return rtrim((string) config('linkedin.api_base'), '/').'/'.ltrim($path, '/');
    }

    /**
     * Runs a call and returns the response, or throws a LinkedInApiException.
     * $creates = true marks calls whose failure after sending may still have created something (the post itself).
     * $action names the step for messages and the log, e.g. "the post" or "the image upload".
     */
    public function send(callable $call, bool $creates = false, string $action = 'the request'): Response
    {
        try {
            $response = $call();
        } catch (ConnectionException $e) {
            Log::warning('LinkedIn API not reachable', ['action' => $action, 'error' => self::cleanDetail($e->getMessage())]);
            // A timeout after the request was sent is not proof that nothing was created.
            if ($creates) {
                throw new LinkedInApiException('LinkedIn did not answer in time. It may have published the post. Check LinkedIn before publishing again.', 'LINKEDIN_TIMEOUT', null, uncertain: true);
            }
            throw new LinkedInApiException('Could not reach LinkedIn for '.$action.'. It will be tried again automatically.', 'LINKEDIN_NETWORK', null, retryable: true);
        }
        if ($response->successful()) {
            return $response;
        }
        $retryAfter = is_numeric($response->header('Retry-After')) ? (int) $response->header('Retry-After') : null;
        $detail = self::cleanDetail($response->json('message') ?? $response->json('error_description') ?? null);
        $code = is_string($response->json('code')) ? $response->json('code') : null;

        // LinkedIn answers a repeated post with a 422 whose message names the duplicate.
        $duplicate = $response->status() === 422 && str_contains(strtolower((string) $detail), 'duplicate');

        Log::warning('LinkedIn API error', array_filter([
            'action' => $action, 'status' => $response->status(), 'code' => $code,
            'service_error_code' => $response->json('serviceErrorCode'), 'message' => $detail,
            'request_id' => $response->header('x-li-uuid') ?: $response->header('x-restli-request-id') ?: null,
        ], fn ($v) => $v !== null && $v !== ''));

        throw LinkedInApiException::fromStatus($response->status(), $creates, $retryAfter, $duplicate ? 'DUPLICATE_POST' : '', $detail, $action);
    }

    /**
     * LinkedIn's error text, safe to show and log: one line, at most 300 characters,
     * anything that looks like a token, secret or long id replaced.
     */
    public static function cleanDetail(mixed $text): ?string
    {
        if (! is_string($text) || trim($text) === '') {
            return null;
        }
        $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '';
        $text = preg_replace('/\bBearer\s+\S+/i', 'Bearer [hidden]', $text) ?? '';
        $text = preg_replace('/\b(access_token|refresh_token|id_token|client_secret|client_id|code)(\s*[=:]\s*)"?[^\s",}&]+/i', '$1$2[hidden]', $text) ?? '';
        $text = preg_replace('/[A-Za-z0-9_\-.~+\/]{40,}=*/', '[hidden]', $text) ?? '';
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return $text === '' ? null : Str::limit($text, 300);
    }

    /** Only https URLs on LinkedIn hosts may receive file bytes (upload URLs come back from LinkedIn). */
    public static function isLinkedInUploadUrl(?string $url): bool
    {
        $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));

        return parse_url((string) $url, PHP_URL_SCHEME) === 'https' && ($host === 'linkedin.com' || str_ends_with($host, '.linkedin.com') || str_ends_with($host, '.licdn.com'));
    }
}
