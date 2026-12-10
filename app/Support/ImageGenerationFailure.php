<?php

namespace App\Support;

use Illuminate\Http\Client\RequestException;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ImageGenerationFailure
{
    public const POLICY_MESSAGE = 'We could not create this image because the request does not meet our content safety guidelines. Please edit your prompt and try again.';
    public const GENERIC_MESSAGE = 'We could not create your image right now. Please try again in a moment. If this keeps happening, contact support.';

    public static function describe(Throwable $error): array
    {
        $blocked = false;
        if ($error instanceof RequestException) {
            $code = strtolower((string) ($error->response->json('error.code') ?? $error->response->json('error.type') ?? ''));
            $blocked = in_array($code, ['content_policy_violation', 'safety_violation', 'moderation_blocked', 'image_generation_user_error'], true)
                && ($code !== 'image_generation_user_error' || str_contains(strtolower($error->response->body()), 'safety'));
        }
        if ($error instanceof ValidationException) {
            $blocked = collect($error->errors()['prompt'] ?? [])->contains(fn ($message) => str_contains($message, 'content cannot be generated') || $message === self::POLICY_MESSAGE);
        }
        return ['code' => $blocked ? 'IMAGE_CONTENT_BLOCKED' : 'IMAGE_GENERATION_FAILED',
            'message' => $blocked ? self::POLICY_MESSAGE : self::GENERIC_MESSAGE];
    }
}
