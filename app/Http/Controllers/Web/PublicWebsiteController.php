<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleOAuth;
use App\Services\Billing\PlanCatalogService;
use App\Services\Platform\FeatureReadiness;
use App\Services\Website\DemoRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The public website: one page, plus the "Book free demo" form with an SMS code. */
class PublicWebsiteController extends Controller
{
    private const VERIFIED = 'website_demo_verified';

    private const VERIFIED_MINUTES = 10;

    public function home(PlanCatalogService $catalog, FeatureReadiness $ready): Response
    {
        return Inertia::render('Website/Home', [
            'plans' => $catalog->forWebsite(),
            'ready' => ['voice' => $ready->voice(), 'video' => $ready->video()],
        ]);
    }

    public function sendDemoCode(Request $request, DemoRequestService $demo): JsonResponse
    {
        [$countryCode, $phone] = $this->phone($request);
        $demo->sendCode($countryCode, $phone);

        return response()->json(['ok' => true, 'resend_after' => (int) config('auth_otp.resend_after_seconds')]);
    }

    public function verifyDemoCode(Request $request, DemoRequestService $demo): JsonResponse
    {
        [$countryCode, $phone] = $this->phone($request);
        $demo->checkCode($countryCode, $phone, $request->validate(['code' => ['required', 'digits:6']])['code']);
        $request->session()->put(self::VERIFIED, ['phone' => $countryCode.$phone, 'until' => now()->addMinutes(self::VERIFIED_MINUTES)->timestamp]);

        return response()->json(['ok' => true]);
    }

    public function requestDemo(Request $request, DemoRequestService $demo): JsonResponse
    {
        [$countryCode, $phone] = $this->phone($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'business' => ['nullable', 'string', 'max:190'],
            'industry' => ['required', 'string', 'max:60'],
        ]);
        $verified = $request->session()->get(self::VERIFIED);
        abort_unless($verified && $verified['phone'] === $countryCode.$phone && $verified['until'] >= now()->timestamp, 422, 'Please verify your mobile number again.');

        $demo->save($data, $countryCode, $phone);
        $request->session()->forget(self::VERIFIED); // One verified number, one request.

        if (GoogleOAuth::configured('visitor')) {
            $id = bin2hex(random_bytes(16));
            $request->session()->put('demo_calendar', ['id' => $id, 'until' => now()->addMinutes(10)->timestamp]);

            return response()->json(['ok' => true, 'calendar' => route('website.demo.google.connect', ['request' => $id], false)]);
        }

        return response()->json(['ok' => true]);
    }

    /** @return array{0: string, 1: string} Country code with "+", and the number without it. */
    private function phone(Request $request): array
    {
        $data = $request->validate([
            'cc' => ['required', Rule::in(['91', '971'])],
            'phone' => ['required', 'string', $request->input('cc') === '971' ? 'regex:/^5\d{8}$/D' : 'regex:/^[6-9]\d{9}$/D'],
        ], ['phone.regex' => 'Enter a valid mobile number.']);

        return ['+'.$data['cc'], $data['phone']];
    }
}
