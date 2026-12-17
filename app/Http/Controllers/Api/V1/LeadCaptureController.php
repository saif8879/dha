<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Crm\LeadCaptureService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The secret lead capture address of a business. Website forms, Google Ads lead forms, IndiaMART and
 * Justdial send new enquiries here; each one becomes a lead in the CRM. No sign-in: the key in the
 * address is the proof, and an unknown key is answered like a page that does not exist.
 */
class LeadCaptureController extends Controller
{
    /** Leads one business may receive per minute, whatever the source. */
    private const PER_MINUTE = 30;

    public function __invoke(Request $request, string $token, string $source, LeadCaptureService $capture): JsonResponse
    {
        $endpoint = $capture->resolve($token);
        abort_unless($endpoint, 404, 'This lead capture link is not valid. Copy the link again from Dhanode.');

        $key = 'lead-capture:'.$endpoint->id;
        abort_if(RateLimiter::tooManyAttempts($key, self::PER_MINUTE), 429, 'Too many leads at once. Please send again in a minute.');
        RateLimiter::hit($key, 60);

        // Some senders post JSON without saying so; read the raw body then.
        $raw = json_decode((string) $request->getContent(), true);
        $saved = $capture->receive($endpoint, $source, $request->all() ?: (is_array($raw) ? $raw : []));

        // The sender (often a visitor's browser) learns nothing about the CRM: only how many were taken.
        return ApiResponse::success([
            'received' => count($saved), 'new' => count(array_filter($saved, fn (array $row) => $row['created'])),
        ], 'Lead received.');
    }
}
