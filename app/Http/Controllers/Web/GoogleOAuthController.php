<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\GoogleOAuth;
use App\Services\Auth\WebAuthenticationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class GoogleOAuthController extends Controller
{
    private const SIGN_IN = 'login';

    private const DEMOS = 'super-admin.operations-support.demo-requests';

    public function __construct(private readonly GoogleOAuth $google) {}

    public function start(Request $request, string $flow): RedirectResponse
    {
        if (! GoogleOAuth::configured($flow)) {
            return $this->failure($flow, 'Google connection is not configured yet.');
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

    private function login(Request $request, array $account): RedirectResponse
    {
        $email = $account['email'];
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        // A Google account created with an external mailbox may no longer own that mailbox.
        $hosted = str_ends_with($email, '@gmail.com') || (is_string($account['hd']) && filled($account['hd']));
        if (! $hosted || ! $user || $user->status !== 'active' || $user->platform_role !== 'user'
            || ! $user->email_verified_at || $user->two_factor_confirmed_at) {
            return redirect()->route(self::SIGN_IN)->withInput(['login' => $email])
                ->with('status', 'Continue with your sign-in code or create an account.');
        }

        return app(WebAuthenticationService::class)->completeLogin($user, $request);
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

    private function failure(string $flow, string $message): RedirectResponse
    {
        if ($flow === 'login') {
            return redirect()->route(self::SIGN_IN)->with('status', $message);
        }

        return redirect()->route(match ($flow) {
            'visitor', 'booking' => 'website.demo.google.result',
            'calendar' => self::DEMOS,
            'ads', 'sheets' => 'admin.integrations-system.connect-integration',
        })->with('error', $message);
    }
}
