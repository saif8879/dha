<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleOAuth;
use App\Services\Google\DemoCalendar;
use App\Services\Billing\PlanCatalogService;
use App\Services\Billing\VisitorCurrency;
use App\Services\Platform\FeatureReadiness;
use App\Services\Website\ContactMessageService;
use App\Services\Website\DemoRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The public website: home, pricing and contact pages, the "Book free demo" form with an SMS code, and the contact form. */
class PublicWebsiteController extends Controller
{
    private const VERIFIED = 'website_demo_verified';

    private const VERIFIED_MINUTES = 10;

    public function home(Request $request, FeatureReadiness $ready): Response
    {
        return Inertia::render('Website/Home', [
            'ready' => ['voice' => $ready->voice(), 'video' => $ready->video()],
        ] + $this->site($request));
    }

    /** @return array<string, array{name: string, description: string, logo: string, url: string|null, current: bool}> */
    private function launcherProducts(): array
    {
        $products = config('product_switcher.products', []);
        $current = config('product_switcher.current');
        foreach ($products as $key => $product) {
            $url = $product['url'] ?? null;
            // A path on this site ("/", not "//host" or "/\host", which browsers read as another site), or a full http(s) address.
            $local = is_string($url) && preg_match('#^/(?![/\\\\])#', $url) === 1;
            $products[$key]['url'] = $local || (is_string($url)
                && filter_var($url, FILTER_VALIDATE_URL)
                && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))
                ? $url
                : null;
            $products[$key]['logo'] = asset($product['logo']);
            $products[$key]['current'] = $key === $current;
        }

        return $products;
    }

    public function pricing(Request $request, PlanCatalogService $catalog, VisitorCurrency $visitor): \Symfony\Component\HttpFoundation\Response
    {
        return Inertia::render('Website/Pricing', ['bundle' => $catalog->forWebsite($visitor->for($request))] + $this->site($request))
            ->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function contact(Request $request): Response
    {
        return Inertia::render('Website/Contact', [
            'topics' => collect(ContactMessageService::TOPICS)->map(fn ($label, $code) => ['code' => $code, 'label' => $label])->values()->all(),
        ] + $this->site($request));
    }

    /**
     * What every website page needs from the server: our contact details (config/company.php, the same ones the
     * policy pages show), for a signed-in visitor where "Go to dashboard" leads instead of "Log in", and the products
     * in the logo's product switcher.
     *
     * @return array{company: array<string, string>, dashboard: string|null, products: array<string, array<string, mixed>>}
     */
    private function site(Request $request): array
    {
        $user = $request->user();

        return [
            'company' => ['company' => (string) config('company.name'), 'address' => (string) config('company.address'),
                'phone' => (string) config('company.phone'), 'email' => (string) config('company.email')],
            'dashboard' => $user === null ? null : ($user->platform_role === 'super_admin'
                ? route('platform-admin.dashboard', [], false) : route('admin.dashboard.owner-dashboard', [], false)),
            // The logo's product switcher, on every website page.
            'products' => $this->launcherProducts(),
        ];
    }

    public function sendContactMessage(Request $request, ContactMessageService $messages): JsonResponse
    {
        // People never see the "website" field. Bots fill it, and their message is dropped without saying so.
        if (filled($request->input('website'))) {
            return response()->json(['ok' => true]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{7,20}$/D'],
            'business' => ['nullable', 'string', 'max:190'],
            'topic' => ['required', Rule::in(array_keys(ContactMessageService::TOPICS))],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], ['phone.regex' => 'Enter a valid phone number.', 'message.min' => 'Please tell us a little more (at least 10 characters).']);

        $messages->save($data);

        return response()->json(['ok' => true]);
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

        $target = $demo->save($data, $countryCode, $phone);
        $request->session()->forget(self::VERIFIED); // One verified number, one request.

        if (GoogleOAuth::configured('visitor')) {
            $id = bin2hex(random_bytes(16));
            $host = app(DemoCalendar::class)->host();
            $request->session()->put('demo_calendar', ['id' => $id, 'until' => now()->addMinutes(10)->timestamp,
                'host' => $host?->id, 'target' => $target]);

            return response()->json(['ok' => true, 'calendar' => route('website.demo.google.connect', ['request' => $id], false),
                'booking' => $host ? route('website.demo.google.booking', ['request' => $id], false) : null]);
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
