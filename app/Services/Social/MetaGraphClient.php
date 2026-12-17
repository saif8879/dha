<?php

namespace App\Services\Social;

use App\Services\LinkedIn\LinkedInClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The only place that talks to graph.instagram.com and graph.threads.net.
 * Tokens travel in the Authorization header, never in a logged URL; Meta's error text is cleaned before it is shown or logged.
 */
class MetaGraphClient
{
    /** Meta error codes that mean "slow down" (application, user and business-use-case rate limits). */
    private const RATE_LIMIT_CODES = [4, 17, 32, 613, 80001, 80002, 80006, 80008];

    public function request(?string $token = null): PendingRequest
    {
        $request = Http::acceptJson()->connectTimeout(10)->timeout(60);

        return $token ? $request->withToken($token) : $request;
    }

    public function url(string $provider, string $path): string
    {
        $base = rtrim((string) config($provider.'.graph_base'), '/');
        $version = $provider === 'threads' ? config('threads.api_version') : config('instagram.graph_version');

        return $base.'/'.trim((string) $version, '/').'/'.ltrim($path, '/');
    }

    /** Unversioned endpoints (token exchange and refresh). */
    public function rootUrl(string $provider, string $path): string
    {
        return rtrim((string) config($provider.'.graph_base'), '/').'/'.ltrim($path, '/');
    }

    /**
     * Runs a call; returns the response or throws SocialApiException.
     * $creates marks calls whose failure after sending may still have published something.
     */
    public function send(string $provider, callable $call, bool $creates = false, string $action = 'the request'): Response
    {
        $name = $provider === 'threads' ? 'Threads' : 'Instagram';
        try {
            $response = $call();
        } catch (ConnectionException $e) {
            Log::warning($name.' API not reachable', ['action' => $action, 'error' => self::cleanDetail($e->getMessage())]);
            if ($creates) {
                throw new SocialApiException($name.' did not answer in time. It may have published the post. Check '.$name.' before publishing again.', 'META_TIMEOUT', null, uncertain: true);
            }
            throw new SocialApiException('Could not reach '.$name.' for '.$action.'. It will be tried again automatically.', 'META_NETWORK', null, retryable: true);
        }
        if ($response->successful() && ! is_array($response->json('error'))) {
            return $response;
        }

        $error = (array) $response->json('error', []);
        $code = isset($error['code']) ? (int) $error['code'] : null;
        $subcode = isset($error['error_subcode']) ? (int) $error['error_subcode'] : null;
        $detail = self::cleanDetail($error['error_user_msg'] ?? $error['message'] ?? $response->json('error_message') ?? null);
        $status = $response->status();
        Log::warning($name.' API error', array_filter([
            'action' => $action, 'status' => $status, 'code' => $code, 'subcode' => $subcode, 'type' => $error['type'] ?? null,
            'message' => $detail, 'trace_id' => $error['fbtrace_id'] ?? null,
        ], fn ($v) => $v !== null && $v !== ''));

        $retryAfter = is_numeric($response->header('Retry-After')) ? (int) $response->header('Retry-After') : null;
        $suffix = $detail ? ' '.$name.' said: '.$detail : '';
        if ($status === 429 || in_array($code, self::RATE_LIMIT_CODES, true)) {
            throw new SocialApiException($name.' rate limit reached. It will be tried again later.'.$suffix, 'META_RATE_LIMITED', $status, retryable: true, retryAfter: $retryAfter ?? 900, detail: $detail);
        }
        if ($code === 190 || $status === 401 || in_array($subcode, [458, 459, 460, 463, 464, 467], true)) {
            throw new SocialApiException('The '.$name.' sign-in expired or was removed. Reconnect the account.'.$suffix, 'META_TOKEN_INVALID', $status, reconnect: true, detail: $detail);
        }
        if ($code === 10 || ($code !== null && $code >= 200 && $code < 300) || $status === 403) {
            throw new SocialApiException($name.' did not allow this action: a permission is missing or was not approved for this app.'.$suffix, 'META_PERMISSION', $status, detail: $detail);
        }
        if ($status >= 500 || $code === 1 || $code === 2) {
            if ($creates) {
                throw new SocialApiException($name.' had a problem while publishing. It may have published the post. Check '.$name.' before publishing again.'.$suffix, 'META_SERVER_UNCERTAIN', $status, uncertain: true, detail: $detail);
            }
            throw new SocialApiException($name.' is having problems. It will be tried again automatically.'.$suffix, 'META_SERVER', $status, retryable: true, retryAfter: $retryAfter ?? 300, detail: $detail);
        }
        if ($status === 404 || $code === 100 && str_contains(strtolower((string) $detail), 'does not exist')) {
            throw new SocialApiException($name.' could not find this item. It may have been deleted.'.$suffix, 'META_NOT_FOUND', $status, detail: $detail);
        }

        throw new SocialApiException($name.' refused '.$action.'.'.($suffix ?: ' No reason was given.'), 'META_REJECTED', $status, detail: $detail);
    }

    public static function cleanDetail(mixed $detail): ?string
    {
        if (is_string($detail)) {
            // Meta can echo signed download URLs in both errors and container status messages.
            $detail = preg_replace('~(https?://[^\s<>?"\']+)\?[^\s<>"\']+~i', '$1?[hidden]', $detail);
        }

        return LinkedInClient::cleanDetail($detail);
    }
}
