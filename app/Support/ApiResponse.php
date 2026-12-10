<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

final class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200, array $meta = []): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data, 'meta' => array_merge(['request_id' => request()->attributes->get('request_id')], $meta)], $status);
    }

    public static function error(string $message, string $code, int $status, array $fields = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message, 'error' => array_filter(['code' => $code, 'fields' => $fields]), 'meta' => ['request_id' => request()->attributes->get('request_id')]], $status);
    }
}
