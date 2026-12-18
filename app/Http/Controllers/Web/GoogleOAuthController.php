<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\GoogleOAuth;
use App\Services\Auth\GoogleSignIn;
use App\Services\Auth\WebAuthenticationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use RuntimeException;

final class GoogleOAuthController extends Controller
{
    private const SIGN_IN = 'login';

    private const DEMOS = 'super-admin.operations-support.demo-requests';

    public function __construct(
        private readonly GoogleOAuth $google,
        private readonly GoogleSignIn $signIn,
        private readonly WebAuthenticationService $auth,
    ) {}

    public function start(Request $request, string $flow): RedirectResponse
    {
        if (! GoogleOAuth::configured($flow)) {
            return $this->failure($flow, 'Google connection is not configured yet.');
        }
        if ($flow === self::SIGN_IN) {
            $callback = Uri::of(config('google.login.redirect_uri'));
            // Start on the callback hostname so its host-only cookie can carry the OAuth state back.
            if ($request->getHost() !== $callback->host()) {
                $start = $callback->withPath(route('google.redirect', absolute: false))->replaceQuery([])->withoutFragment();

                return redirect()->away((string) $start);
            }
        }
        if (in_array($flow, ['visitor', 'booking'], true) && ($request->session()->get('demo_calendar.until', 0) <= now()->timestamp
            || $request->query('request') !== $request->session()->get('demo_calendar.id'))) {
            return $this->failure($flow, 'The reminder link has expired.');
        }

        return $this->google->start($request, $flow);
    }

    public function callback(Request $request, string $flow): RedirectResponse
    {
        if ($flow === 'visitor' && is_string($request->query('state'))
            && hash_equals((string) $request->session()->get('google_oauth.booking.state'), $request->query('state'))) {
            $flow = 'booking';
        }
        $account = $this->google->finish($request, $flow);
        if (! $account) {
            return $this->failure($flow, 'Google authorization was cancelled, expired or incomplete. Please try again.');
        }

        if ($flow === 'booking') {
            $request->session()->put('demo_calendar.email', $account['email']);

            return redirect()->route('website.demo.slots');
        }

        return match ($flow) {
            'login' => $this->login($request, $account),
            'visitor' => $this->reminder($request, $account['access_token']),
            'calendar' => $this->calendar($request, $account),
            'ads', 'sheets' => $this->connect($request, $flow, $account),
        };
    }

    /** Existing and new users go straight to the dashboard. See GoogleSignIn for who is linked and when. */
    private function login(Request $request, array $account): RedirectResponse
    {
        $result = $this->signIn->resolve($account);

        return match ($result['status']) {
            'login' => $this->auth->completeLogin($result['user'], $request),
            'confirm' => $this->confirmEmailOnce($request, $result['user'], $account),
            default => $this->failure('login', $result['message'], $account['email']),
        };
    }

    /**
     * The account's email was never verified. One code to that address proves it belongs to the person
     * who owns the Google account; the Google account is then linked and later sign-ins skip this step.
     */
    private function confirmEmailOnce(Request $request, User $user, array $account): RedirectResponse
    {
        try {
            $otp = $this->auth->requestOtp($user, 'email', (string) $user->email, 'login', $request);
        } catch (RuntimeException $e) {
            return $this->failure('login', $e->getMessage(), $account['email']);
        }
        $request->session()->forget('login_unknown');
        $request->session()->put(['login_user_id' => $user->id, 'login_channel' => 'email', 'login_otp_request_id' => $otp['id']]);
        $this->signIn->offerLink($user, $account, $request);

        return redirect()->route('admin.authentication.otp-verification')
            ->with('status', 'Confirm your email once: enter the code we sent to '.$account['email'].'. After this, Continue with Google signs you straight in.')
            ->with('debug_otp', $otp['debug_otp']);
    }

    private function connect(Request $request, string $flow, array $account): RedirectResponse
    {
        $business = $request->session()->get('active_business_id');
        DB::transaction(function () use ($request, $business, $flow, $account) {
            DB::table('businesses')->where('id', $business)->lockForUpdate()->first();
            $key = [
                'business_id' => $business, 'branch_id' => $request->session()->get('active_branch_id'),
                'provider' => 'google_'.$flow, 'connection_name' => $account['email'], 'connected_by' => $request->user()->id,
            ];
            $values = [
                'credentials_encrypted' => Crypt::encryptString(json_encode($account, JSON_THROW_ON_ERROR)),
                'connected_by' => $request->user()->id, 'connected_at' => now(),
                'status' => 'connected', 'updated_at' => now(),
            ];
            $existing = DB::table('integration_connections')->where($key)->first(['id']);
            if ($existing) {
                DB::table('integration_connections')->where('id', $existing->id)->update($values);
            } else {
                DB::table('integration_connections')->insert($key + $values + [
                    'public_id' => (string) Str::ulid(), 'created_at' => now(),
                ]);
            }
        });

        return redirect()->route('admin.integrations-system.integration-connections')
            ->with('success', 'Google '.ucfirst($flow).' connected.');
    }

    private function calendar(Request $request, array $account): RedirectResponse
    {
        DB::table('google_calendar_connections')->upsert([[
            'user_id' => $request->user()->id,
            'credentials_encrypted' => Crypt::encryptString(json_encode($account, JSON_THROW_ON_ERROR)),
            'created_at' => now(), 'updated_at' => now(),
            'availability' => null,
        ]], ['user_id'], ['credentials_encrypted', 'updated_at', 'availability']);

        return redirect()->route(self::DEMOS)->with('success', 'Google Calendar connected. Publish availability in Google Calendar and demo slots.');
    }

    private function reminder(Request $request, string $token): RedirectResponse
    {
        $demo = $request->session()->pull('demo_calendar');
        if (! $demo || $demo['until'] <= now()->timestamp) {
            return $this->failure('visitor', 'The reminder link has expired.');
        }
        // A private follow-up only. No invitees, customer details or confirmed meeting time.
        $start = now()->utc()->addDay();
        try {
            $response = Http::withToken($token)->withoutRedirecting()->timeout(10)
                ->post('https://www.googleapis.com/calendar/v3/calendars/primary/events', [
                    'id' => $demo['id'],
                    'summary' => 'Follow up on my Dhanode demo request',
                    'visibility' => 'private',
                    'start' => ['dateTime' => $start->toRfc3339String()],
                    'end' => ['dateTime' => $start->copy()->addMinutes(10)->toRfc3339String()],
                    'reminders' => ['useDefault' => false, 'overrides' => [['method' => 'popup', 'minutes' => 0]]],
                ]);
            if ($response->successful()) {
                return redirect()->route('website.demo.google.result')->with('success', 'Your follow-up reminder was added to Google Calendar.');
            }
        } catch (ConnectionException) {
            // A timeout should not ask the visitor to submit the demo request again.
        }

        return $this->failure('visitor', 'Could not confirm the reminder. Check your Google Calendar.');
    }

    private function failure(string $flow, string $message, ?string $email = null): RedirectResponse
    {
        if ($flow === 'login') {
            return redirect()->route(self::SIGN_IN)->withInput(array_filter(['login' => $email]))->with('google_error', $message);
        }

        return redirect()->route(match ($flow) {
            'visitor', 'booking' => 'website.demo.google.result',
            'calendar' => self::DEMOS,
            'ads', 'sheets' => 'admin.integrations-system.connect-integration',
        })->with('error', $message);
    }
}
