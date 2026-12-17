<?php

namespace App\Services\Auth;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class GoogleOAuth
{
    private static function client(string $flow): array
    {
        // Booking uses the visitor callback to verify the invitee's email only.
        return $flow === 'booking' ? ['scope' => null] + config('google.visitor') : config("google.$flow");
    }

    public static function configured(string $flow): bool
    {
        if ($flow === 'ads' && ! config('google.ads_enabled')) {
            return false;
        }

        $client = self::client($flow);

        return filled($client['client_id']) && filled($client['client_secret'])
            && filter_var($client['redirect_uri'], FILTER_VALIDATE_URL);
    }

    public function start(Request $request, string $flow): RedirectResponse
    {
        $client = self::client($flow);
        $state = Str::random(64);
        $verifier = Str::random(64);
        $request->session()->put("google_oauth.$flow", [
            'state' => $state,
            'verifier' => $verifier,
            'until' => now()->addMinutes(10)->timestamp,
            'context' => $this->context($request, $flow),
        ]);

        $params = [
            'client_id' => $client['client_id'],
            'redirect_uri' => $client['redirect_uri'],
            'response_type' => 'code',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            // Sign-in also asks for the basic profile: a new account is named after the Google name.
            'scope' => match ($flow) {
                'visitor' => $client['scope'],
                'login' => 'openid email profile',
                default => trim('openid email '.$client['scope']),
            },
            'prompt' => 'select_account',
        ];
        if (in_array($flow, ['calendar', 'ads', 'sheets'], true)) {
            $params['access_type'] = 'offline';
            $params['prompt'] = 'select_account consent';
        }

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986));
    }

    private function context(Request $request, string $flow): array
    {
        $context = ['user' => $request->user()?->id];
        if (in_array($flow, ['ads', 'sheets'], true)) {
            $context['business'] = $request->session()->get('active_business_id');
            $context['branch'] = $request->session()->get('active_branch_id');
        }
        if (in_array($flow, ['visitor', 'booking'], true)) {
            $context['demo'] = $request->session()->get('demo_calendar');
        }

        return $context;
    }

    /** Only accept a single return to the originating browser, user, business and flow. */
    public function finish(Request $request, string $flow): ?array
    {
        $key = "google_oauth.$flow";
        $pending = $request->session()->get($key);
        $state = $request->query('state');
        if (! $pending || ! is_string($state) || ! hash_equals($pending['state'], $state)) {
            return null;
        }
        $request->session()->forget($key);
        $code = $request->query('code');
        if ($pending['until'] <= now()->timestamp || $pending['context'] !== $this->context($request, $flow)
            || $request->has('error') || ! is_string($code) || blank($code) || ! self::configured($flow)) {
            return null;
        }

        $client = self::client($flow);
        try {
            $response = Http::asForm()->acceptJson()->withoutRedirecting()->timeout(12)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'code_verifier' => $pending['verifier'],
                    'client_id' => $client['client_id'],
                    'client_secret' => $client['client_secret'],
                    'redirect_uri' => $client['redirect_uri'],
                ]);
            $access = $response->json('access_token');
            $scope = $response->json('scope');
            if (! $response->successful() || ! is_string($access) || blank($access)
                || ($client['scope'] && (! is_string($scope) || ! in_array($client['scope'], explode(' ', $scope), true)))) {
                return null;
            }

            if ($flow === 'visitor') {
                return ['access_token' => $access];
            }

            $profile = Http::withToken($access)->acceptJson()->withoutRedirecting()->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
            $verified = $profile->json('email_verified') === true;
            // Sign-in reports an unverified email itself (GoogleSignIn refuses it); every other flow stops here.
            if (! $profile->successful() || (! $verified && $flow !== 'login')
                || ! is_string($profile->json('sub')) || blank($profile->json('sub'))
                || ! filter_var($profile->json('email'), FILTER_VALIDATE_EMAIL)) {
                return null;
            }

            $identity = [
                'sub' => $profile->json('sub'),
                'email' => Str::lower($profile->json('email')),
                'hd' => $profile->json('hd'),
            ];
            if ($flow === 'login') {
                return $identity + [
                    'email_verified' => $verified,
                    'name' => is_string($profile->json('name')) ? $profile->json('name') : null,
                ];
            }
            if ($flow === 'booking') {
                return $identity;
            }

            $refresh = $response->json('refresh_token');
            if (! is_string($refresh) || blank($refresh)) {
                return null;
            }

            return $identity + ['refresh_token' => $refresh];
        } catch (ConnectionException) {
            return null;
        }
    }
}
