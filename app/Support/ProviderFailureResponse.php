<?php

namespace App\Support;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;

final class ProviderFailureResponse
{
    public static function render(RequestException $error): JsonResponse
    {
        $status = $error->response->status();
        $failure = ImageGenerationFailure::describe($error);
        if ($failure['code'] === 'IMAGE_CONTENT_BLOCKED') {
            return ApiResponse::error($failure['message'], $failure['code'], 422);
        }
        $body = strtolower($error->response->body());
        $billing = str_contains($body, 'prepayment credits are depleted')
            || str_contains($body, 'insufficient_quota')
            || str_contains($body, 'billing_hard_limit_reached');
        if ($billing) {
            return ApiResponse::error('The AI provider balance or quota is exhausted. Please contact support to restore generation. Adding app credits will not resolve this provider issue.', 'AI_PROVIDER_QUOTA_EXHAUSTED', 503);
        }
        if (str_contains($body, 'ip is not in the allowed list')) {
            return ApiResponse::error('APIMart rejected this server because its IP is not allowed for the selected API key. Ask an administrator to update the APIMart key IP allowlist.', 'AI_PROVIDER_IP_NOT_ALLOWED', 503);
        }
        if (str_contains($body, 'payment requests are not enabled')) {
            return ApiResponse::error('Instamojo payment requests are not enabled for this merchant account. Please contact support to activate online payments.', 'PAYMENT_PROVIDER_NOT_ENABLED', 503);
        }
        if ($status === 429) {
            return ApiResponse::error('The AI provider is receiving too many requests. Please wait a minute before trying again.', 'AI_PROVIDER_RATE_LIMITED', 429)->header('Retry-After', '60');
        }

        return ApiResponse::error('The external service could not complete this request. Please try again later or contact support if this continues.', 'UPSTREAM_SERVICE_ERROR', 503);
    }
}
