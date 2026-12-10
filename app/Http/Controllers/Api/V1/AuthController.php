<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Api\ApiEndpointService;
use App\Services\Auth\OtpDeliveryService;
use App\Services\Auth\RbacService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly ApiEndpointService $endpoints,
        private readonly OtpDeliveryService $otpDelivery,
        private readonly RbacService $rbac,
    ) {}

    public function execute(Request $request, int $number)
    {
        return match ($number) {
            2 => $this->registerStart($request),3 => $this->resendRegistrationOtp($request),4 => $this->verifyRegistrationOtp($request, 'email'),5 => $this->verifyRegistrationOtp($request, 'mobile'),
            6 => $this->registrationOrganization($request),7 => $this->registrationPivot($request, 'registration_customer_sources', 'customer_source_id', 'customer_source_ids'),8 => $this->registrationPivot($request, 'registration_tool_usages', 'tool_id', 'tool_ids'),9 => $this->registrationDiscovery($request),10 => $this->registrationRole($request),11 => $this->registrationComplete($request),220 => $this->registrationAccount($request),
            12 => $this->loginRequestOtp($request),13 => $this->loginVerifyOtp($request),14 => $this->refresh($request),15 => $this->logout($request),16 => $this->logoutAll($request),17 => $this->accessHelp(),18 => $this->accessHelpRequest($request),19 => $this->me($request),
            42 => $this->switchContext($request),43 => $this->context($request),197 => $this->updateProfile($request),198 => $this->updateAppearance($request),208 => $this->security($request),209 => $this->changePassword($request),210 => $this->twoFactorSetup($request),211 => $this->twoFactorVerify($request),212 => $this->twoFactorDisable($request),213 => $this->sessions($request),214 => $this->revokeSession($request),215 => $this->privacy($request),
            default => $this->endpoints->execute($request, $number),
        };
    }

    private function registerStart(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'email' => 'nullable|email|max:190', 'mobile_country_code' => 'required_with:mobile|string|max:8', 'mobile' => 'nullable|string|max:20', 'referral_code' => 'nullable|string|max:50', 'terms_accepted' => 'accepted']);
        abort_if(empty($data['email']) && empty($data['mobile']), 422, 'Email or mobile is required.');
        $data['email'] = isset($data['email']) ? Str::lower(trim($data['email'])) : null;
        $data['mobile'] = isset($data['mobile']) ? preg_replace('/\D+/', '', $data['mobile']) : null;
        $data['mobile_country_code'] = $data['mobile_country_code'] ?? '+91';
        $user = DB::transaction(function () use ($data) {
            $matches = User::query()->where(function ($query) use ($data) {
                if (! empty($data['email'])) {
                    $query->where('email', $data['email']);
                }
                if (! empty($data['mobile'])) {
                    $query->{empty($data['email']) ? 'where' : 'orWhere'}(fn ($mobile) => $mobile->where('mobile_country_code', $data['mobile_country_code'])->where('mobile', $data['mobile']));
                }
            })->lockForUpdate()->get();
            abort_if($matches->count() > 1, 409, 'Email and mobile are already linked to different accounts.');
            $user = $matches->first();
            if ($user && $user->status !== 'pending') {
                abort(409, 'Account already registered.');
            }
            // SECURITY: once a pending registration has a verified email or mobile, nobody
            // may restart it with a different email or mobile (stops pending-account takeover).
            if ($user) {
                $emailChanged = (string) $user->email !== (string) ($data['email'] ?? '');
                $storedMobile = filled($user->mobile) ? $user->mobile_country_code.$user->mobile : '';
                $requestedMobile = filled($data['mobile'] ?? null) ? $data['mobile_country_code'].$data['mobile'] : '';
                $mobileChanged = $storedMobile !== $requestedMobile;
                abort_if(
                    ($user->email_verified_at || $user->mobile_verified_at) && ($emailChanged || $mobileChanged),
                    409,
                    'A registration with these details is already in progress. Continue with the same email and mobile.'
                );
            }
            $user ??= new User(['public_id' => (string) Str::ulid()]);
            $user->fill(['name' => $data['name'], 'email' => $data['email'] ?? null, 'mobile_country_code' => $data['mobile_country_code'] ?? '+91', 'mobile' => $data['mobile'] ?? null, 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'pending']);
            $user->save();
            DB::table('registration_profiles')->updateOrInsert(['user_id' => $user->id], ['referral_code_entered' => $data['referral_code'] ?? null, 'onboarding_step' => 1, 'completed_steps' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);

            return $user;
        });
        // Mobile registrations use the working SMS provider independently of email.
        $channel = $user->mobile ? 'mobile' : 'email';
        $destination = $channel === 'mobile' ? $user->mobile_country_code.$user->mobile : $user->email;
        $this->issueOtpUnlessRecent($user, $channel, $destination, 'register');
        $delivery = [$channel => 'sent'];
        $user->tokens()->where('name', 'registration')->delete();
        $token = $user->createToken('registration', ['registration'], now()->addHours(2))->plainTextToken;

        return ApiResponse::success(['registration_token' => $token, 'masked_email' => $this->mask($user->email), 'masked_mobile' => $this->mask($user->mobile), 'otp_delivery' => $delivery, 'otp_expires_in' => config('auth_otp.expires_minutes') * 60, 'resend_after' => config('auth_otp.resend_after_seconds')], 'Registration started', 201);
    }

    private function registrationUser(Request $request): User
    {
        $plain = $request->input('registration_token') ?: $request->bearerToken();
        $token = $plain ? PersonalAccessToken::findToken((string) $plain) : null;
        // SECURITY: findToken() does not check expiry, so check it here. Registration
        // tokens only work while the account is still pending.
        abort_unless(
            $token
                && $token->name === 'registration'
                && $token->can('registration')
                && (! $token->expires_at || $token->expires_at->isFuture())
                && $token->tokenable instanceof User
                && $token->tokenable->status === 'pending',
            401,
            'Invalid registration token.'
        );

        return $token->tokenable;
    }

    private function resendRegistrationOtp(Request $request)
    {
        $user = $this->registrationUser($request);
        $data = $request->validate(['channel' => 'sometimes|in:email,mobile']);
        $channel = $data['channel'] ?? ($user->mobile ? 'mobile' : 'email');
        $destination = $channel === 'email' ? $user->email : $user->mobile_country_code.$user->mobile;
        abort_unless($destination, 422, 'Destination unavailable.');
        $this->issueOtp($user, $channel, $destination, 'register');

        return ApiResponse::success(['otp_expires_in' => config('auth_otp.expires_minutes') * 60, 'resend_after' => config('auth_otp.resend_after_seconds'), 'remaining_resends' => 4], 'OTP resent');
    }

    private function verifyRegistrationOtp(Request $request, string $channel)
    {
        $user = $this->registrationUser($request);
        $otp = $request->validate(['otp' => 'required|digits:6'])['otp'];
        $destination = $channel === 'email' ? $user->email : $user->mobile_country_code.$user->mobile;
        $this->consumeOtp($user, $destination, 'register', $otp);
        $field = $channel.'_verified_at';
        $user->{$field} = now();
        $user->save();
        $this->markRegistrationStep($user, $channel.'_verified', $channel === 'email' ? 2 : 3);

        return ApiResponse::success([
            $channel.'_verified' => true,
            'onboarding_step' => 3,
            'verification_requirement_met' => true,
            'next_action' => 'organization',
        ], 'OTP verified');
    }

    private function registrationAccount(Request $request)
    {
        $user = $this->registrationUser($request);
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:190',
            'mobile_country_code' => 'required_with:mobile|string|max:8',
            'mobile' => 'nullable|string|max:20',
        ]);
        abort_if(empty($data['email']) && empty($data['mobile']), 422, 'Email or mobile is required.');
        $email = isset($data['email']) ? Str::lower(trim($data['email'])) : null;
        $mobile = isset($data['mobile']) ? preg_replace('/\D+/', '', $data['mobile']) : null;
        $countryCode = $data['mobile_country_code'] ?? '+91';
        abort_if($email && User::whereKeyNot($user->id)->where('email', $email)->exists(), 422, 'Email is already registered.');
        abort_if($mobile && User::whereKeyNot($user->id)->where('mobile_country_code', $countryCode)->where('mobile', $mobile)->exists(), 422, 'Mobile is already registered.');

        $emailChanged = $email !== $user->email;
        $mobileChanged = $mobile !== $user->mobile || $countryCode !== $user->mobile_country_code;
        $user->fill(['name' => $data['name'], 'email' => $email, 'mobile' => $mobile, 'mobile_country_code' => $countryCode]);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        if ($mobileChanged) {
            $user->mobile_verified_at = null;
        }
        $user->save();
        if ($emailChanged && $email && ! $mobile) {
            $this->issueOtpUnlessRecent($user, 'email', $email, 'register');
        }
        if ($mobile && ($mobileChanged || ($emailChanged && ! $user->mobile_verified_at))) {
            $this->issueOtpUnlessRecent($user, 'mobile', $countryCode.$mobile, 'register');
        }

        return ApiResponse::success([
            'email_verified' => (bool) $user->email_verified_at,
            'mobile_verified' => (bool) $user->mobile_verified_at,
            'verification_requirement_met' => (bool) ($user->email_verified_at || $user->mobile_verified_at),
        ], 'Account details updated');
    }

    private function registrationOrganization(Request $request)
    {
        $u = $this->registrationUser($request);
        $d = $request->validate([
            'organization_name' => 'sometimes|required|string|max:190',
            'business_name' => 'sometimes|required|string|max:190',
            'business_category_id' => 'sometimes|required|integer',
            'industry' => 'sometimes|required|string|max:150',
            'language_id' => 'sometimes|required|integer',
            'team_size_range' => 'sometimes|required|string|max:30',
            'team_size' => 'sometimes|required|string|max:30',
        ]);
        $organizationName = $d['organization_name'] ?? $d['business_name'] ?? null;
        abort_unless($organizationName, 422, 'Organization name is required.');
        $businessCategoryId = $d['business_category_id'] ?? $this->resolveMasterId('business_categories', $d['industry'] ?? null, 'other');
        $languageId = $d['language_id'] ?? $this->defaultMasterId('languages', 'en');
        $teamSize = $d['team_size_range'] ?? $d['team_size'] ?? '1-10 Employees';
        $profile = DB::table('registration_profiles')->where('user_id', $u->id)->first();
        $organization = [
            'organization_name' => $organizationName,
            'business_category_id' => $businessCategoryId,
            'language_id' => $languageId,
            'team_size_range' => $teamSize,
        ];
        $steps = array_merge((array) json_decode($profile->completed_steps ?? '[]', true), ['organization' => $organization]);
        DB::table('registration_profiles')->where('user_id', $u->id)->update(['organization_name' => $organizationName, 'team_size_range' => $teamSize, 'onboarding_step' => 4, 'completed_steps' => json_encode($steps), 'updated_at' => now()]);
        $this->markRegistrationStep($u, 'organization', 4, $organization);

        return ApiResponse::success(['onboarding_step' => 4, 'completion_percent' => 40, 'next_action' => 'customer_sources'], 'Organization saved');
    }

    private function registrationPivot(Request $r, string $table, string $column, string $input)
    {
        $u = $this->registrationUser($r);
        $raw = $r->input($input);
        if ($raw === null && $input === 'customer_source_ids') {
            $raw = $r->input('sources');
        }
        if ($raw === null && $input === 'tool_ids') {
            $raw = $r->input('tools');
        }
        abort_unless(is_array($raw) && count($raw) > 0 && count($raw) <= 100, 422, ucfirst(str_replace('_', ' ', $input)).' is required.');
        $masterTable = $column === 'customer_source_id' ? 'customer_sources' : 'dhanode_tools';
        $ids = collect($raw)
            ->map(fn ($value) => is_numeric($value) ? (int) $value : $this->resolveMasterId($masterTable, (string) $value))
            ->filter()
            ->unique()
            ->values()
            ->all();
        abort_unless(count($ids) > 0, 422, 'Select at least one valid option.');
        $profile = DB::table('registration_profiles')->where('user_id', $u->id)->first();
        DB::transaction(function () use ($table, $column, $ids, $profile) {
            DB::table($table)->where('registration_profile_id', $profile->id)->delete();
            DB::table($table)->insert(array_map(fn ($id) => ['registration_profile_id' => $profile->id, $column => $id], $ids));
        });
        $step = $input === 'customer_source_ids' ? 5 : 6;
        $this->markRegistrationStep($u, $input, $step, $ids);

        return ApiResponse::success([$input => $ids, 'onboarding_step' => $step, 'next_action' => $step === 5 ? 'tools' : 'discovery'], 'Selections saved');
    }

    private function registrationDiscovery(Request $r)
    {
        $u = $this->registrationUser($r);
        $d = $r->validate([
            'acquisition_source_id' => 'sometimes|required|integer',
            'source' => 'sometimes|required|string|max:190',
            'other_source' => 'nullable|string|max:190',
            'referral_code' => 'nullable|string|max:50',
        ]);
        $sourceId = $d['acquisition_source_id'] ?? $this->resolveMasterId('acquisition_sources', $d['source'] ?? $d['other_source'] ?? null, 'other');
        DB::table('registration_profiles')->where('user_id', $u->id)->update(['heard_from_id' => $sourceId, 'onboarding_step' => 7, 'updated_at' => now()]);
        $this->markRegistrationStep($u, 'discovery', 7, ['acquisition_source_id' => $sourceId]);

        return ApiResponse::success(['onboarding_step' => 7, 'next_action' => 'role'], 'Discovery source saved');
    }

    private function registrationRole(Request $r)
    {
        $u = $this->registrationUser($r);
        $d = $r->validate([
            'company_role_id' => 'sometimes|required|integer',
            'role' => 'sometimes|required|string|max:100',
        ]);
        $roleId = $d['company_role_id'] ?? $this->resolveMasterId('company_roles', $d['role'] ?? null, 'other');
        DB::table('registration_profiles')->where('user_id', $u->id)->update(['current_role_id' => $roleId, 'onboarding_step' => 8, 'updated_at' => now()]);
        $this->markRegistrationStep($u, 'role', 8, ['company_role_id' => $roleId]);

        return ApiResponse::success(['onboarding_step' => 8, 'completion_percent' => 90, 'next_action' => 'complete'], 'Role saved');
    }

    private function registrationComplete(Request $r)
    {
        $u = $this->registrationUser($r);
        abort_unless($u->email_verified_at || $u->mobile_verified_at, 422, 'Verify email or mobile first.');
        $profile = DB::table('registration_profiles')->where('user_id', $u->id)->first();
        $steps = (array) json_decode($profile->completed_steps ?? '[]', true);
        if (! array_key_exists('tool_ids', $steps)) {
            $toolId = $this->defaultMasterId('dhanode_tools');
            DB::table('registration_tool_usages')->insertOrIgnore(['registration_profile_id' => $profile->id, 'tool_id' => $toolId]);
            $this->markRegistrationStep($u, 'tool_ids', 6, [$toolId]);
        }
        if (! array_key_exists('discovery', $steps)) {
            $sourceId = $this->resolveMasterId('acquisition_sources', 'other', 'other');
            DB::table('registration_profiles')->where('id', $profile->id)->update(['heard_from_id' => $sourceId, 'updated_at' => now()]);
            $this->markRegistrationStep($u, 'discovery', 7, ['acquisition_source_id' => $sourceId]);
        }
        if (! array_key_exists('role', $steps)) {
            $roleId = $this->resolveMasterId('company_roles', 'owner', 'other');
            DB::table('registration_profiles')->where('id', $profile->id)->update(['current_role_id' => $roleId, 'updated_at' => now()]);
            $this->markRegistrationStep($u, 'role', 8, ['company_role_id' => $roleId]);
        }
        $profile = DB::table('registration_profiles')->where('user_id', $u->id)->first();
        $steps = (array) json_decode($profile->completed_steps ?? '[]', true);
        $org = $steps['organization'] ?? null;
        $requiredSteps = ['organization', 'customer_source_ids', 'tool_ids', 'discovery', 'role'];
        $missingSteps = array_values(array_filter($requiredSteps, fn ($step) => ! array_key_exists($step, $steps)));
        abort_if($missingSteps !== [], 422, 'Registration steps incomplete: '.implode(', ', $missingSteps).'.');
        [$business,$access,$refresh] = DB::transaction(function () use ($u, $profile, $org, $r) {
            $businessId = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $u->id, 'category_id' => $org['business_category_id'], 'name' => $profile->organization_name, 'slug' => Str::slug($profile->organization_name).'-'.Str::lower(Str::random(6)), 'default_language_id' => $org['language_id'], 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_by' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
            $role = DB::table('roles')->where('code', 'business_owner')->whereNull('business_id')->first();
            DB::table('business_user')->insert(['business_id' => $businessId, 'user_id' => $u->id, 'role_id' => $role->id, 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_by' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('credit_wallets')->insert(['business_id' => $businessId, 'balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $u->update(['status' => 'active', 'onboarding_completed_at' => now()]);
            $u->tokens()->where('name', 'registration')->delete();
            DB::table('registration_profiles')->where('id', $profile->id)->update(['completed_at' => now(), 'training_call_requested' => $r->boolean('training_call_requested'), 'updated_at' => now()]);
            $access = $u->createToken('app', ['*'], now()->addHour())->plainTextToken;
            $refresh = $this->createRefreshToken($u, $r);
            $this->recordUserSession($u, $access, $r, 'registration');

            return [DB::table('businesses')->where('id', $businessId)->first(), $access, $refresh];
        });

        if ($u->email_verified_at) {
            try {
                $this->otpDelivery->sendRegistrationSuccess($u->email);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return ApiResponse::success(['user' => $this->safeUser($u), 'business' => $this->safeRow($business), 'access_token' => $access, 'refresh_token' => $refresh, 'expires_in' => 3600], 'Registration complete', 201);
    }

    private function loginRequestOtp(Request $r)
    {
        $d = $r->validate([
            'channel' => 'required|in:email,mobile',
            'login_token' => 'nullable|string',
            'country_code' => 'nullable|string|max:8',
            'mobile' => 'nullable|string|max:20',
            'email' => 'nullable|email',
        ]);
        $previousToken = null;
        if (! empty($d['login_token'])) {
            $previousToken = $this->loginOtpToken($d['login_token']);
            $u = $previousToken->tokenable;
        } else {
            abort_if($d['channel'] === 'email' && empty($d['email']), 422, 'Email is required.');
            abort_if($d['channel'] === 'mobile' && empty($d['mobile']), 422, 'Mobile number is required.');
            $u = $d['channel'] === 'email'
                ? User::where('email', $d['email'])->first()
                : User::where('mobile_country_code', $d['country_code'] ?? '+91')->where('mobile', $d['mobile'])->first();
        }
        if (! $u || $u->status !== 'active') {
            return ApiResponse::error('Account unavailable', 'ACCOUNT_UNAVAILABLE', 404);
        }
        abort_if($d['channel'] === 'email' && blank($u->email), 422, 'Email OTP is not available for this account.');
        abort_if($d['channel'] === 'mobile' && blank($u->mobile), 422, 'Mobile OTP is not available for this account.');
        $destination = $d['channel'] === 'email' ? $u->email : $u->mobile_country_code.$u->mobile;
        $existing = DB::table('otp_requests')->where('user_id', $u->id)->where('channel', $d['channel'])
            ->where('destination', $destination)->where('purpose', 'login')->whereNull('verified_at')
            ->where('expires_at', '>', now())->whereColumn('attempts', '<', 'max_attempts')
            ->where('created_at', '>', now()->subSeconds(config('auth_otp.resend_after_seconds')))->latest('id')->first();
        if (! $existing) {
            $this->issueOtp($u, $d['channel'], $destination, 'login');
        }
        $token = $u->createToken('login-otp', ['login-otp', 'otp-channel:'.$d['channel']], now()->addMinutes(15))->plainTextToken;
        $previousToken?->delete();

        $maskedDestinations = array_filter([
            'email' => filled($u->email) ? $this->mask($u->email) : null,
            'mobile' => filled($u->mobile) ? $this->mask($u->mobile_country_code.$u->mobile) : null,
        ]);
        $availableMethods = array_keys($maskedDestinations);
        if ($u->two_factor_confirmed_at && filled($u->two_factor_secret)) {
            $availableMethods[] = 'authenticator';
        }

        return ApiResponse::success(['login_token' => $token, 'masked_destination' => $this->mask($destination),
            'masked_destinations' => $maskedDestinations, 'available_methods' => $availableMethods, 'current_method' => $d['channel'],
            'otp_expires_in' => $existing ? max(0, (int) now()->diffInSeconds(Carbon::parse($existing->expires_at), false)) : config('auth_otp.expires_minutes') * 60,
            'resend_after' => $existing ? max(0, (int) now()->diffInSeconds(Carbon::parse($existing->created_at)->addSeconds(config('auth_otp.resend_after_seconds')), false)) : config('auth_otp.resend_after_seconds'),
            'otp_reused' => (bool) $existing, 'two_factor_required' => (bool) $u->two_factor_confirmed_at], $existing ? 'Enter the OTP already sent to you.' : 'OTP sent');
    }

    private function loginVerifyOtp(Request $r)
    {
        $d = $r->validate(['login_token' => 'required|string', 'verification_method' => 'nullable|in:otp,authenticator', 'otp' => 'nullable|digits:6', 'device_uuid' => 'required|string|max:190', 'device_name' => 'nullable|string|max:150', 'platform' => 'required|in:android,ios,web', 'app_version' => 'nullable|string|max:30', 'fcm_token' => 'nullable|string', 'two_factor_code' => 'nullable|digits:6', 'trust_device' => 'nullable|boolean']);
        $token = $this->loginOtpToken($d['login_token']);
        $u = $token->tokenable;
        abort_unless($u->status === 'active', 403, 'Account unavailable.');
        $verificationMethod = $d['verification_method'] ?? 'legacy';
        $twoFactorEnabled = $u->two_factor_confirmed_at && filled($u->two_factor_secret);
        if ($verificationMethod === 'authenticator') {
            abort_unless($twoFactorEnabled, 422, 'Authenticator verification is not enabled for this account.');
            $this->assertAuthenticatorCode($u, $d['two_factor_code'] ?? null, 'login');
        } else {
            abort_unless(! empty($d['otp']), 422, 'A valid 6-digit OTP is required.');
            $channel = collect($token->abilities)->first(fn ($ability) => str_starts_with($ability, 'otp-channel:'));
            $otp = DB::table('otp_requests')->where('user_id', $u->id)->where('purpose', 'login')->whereNull('verified_at')
                ->when($channel, fn ($query) => $query->where('channel', substr($channel, strlen('otp-channel:'))))->latest('id')->first();
            abort_unless($otp, 422, 'OTP unavailable.');
            // SECURITY: when the user has turned on two-factor, an SMS/email OTP alone is not
            // enough (earlier the 'otp' method skipped the authenticator check).
            if ($twoFactorEnabled) {
                $this->assertAuthenticatorCode($u, $d['two_factor_code'] ?? null, 'login');
            }
            $this->consumeOtp($u, $otp->destination, 'login', $d['otp']);
        }
        $token->delete();
        $trustAndroidDevice = $d['platform'] === 'android' && ($d['trust_device'] ?? false);
        $trustedUntil = $trustAndroidDevice ? now()->addDays(30) : null;
        $refreshExpiresAt = $d['platform'] === 'android'
            ? ($trustedUntil ?? now()->addHour())
            : null;
        $access = $u->createToken($d['device_uuid'], ['*'], now()->addHour())->plainTextToken;
        $refresh = $this->createRefreshToken($u, $r, $d['device_uuid'], $refreshExpiresAt);
        $this->recordUserSession($u, $access, $r, $d['device_name'] ?? null, $d['platform'], $d['app_version'] ?? null);
        if (filled($d['fcm_token'] ?? null)) {
            // One phone = one account for push messages (see NotificationController::upsertPushToken).
            DB::table('user_devices')->where('fcm_token', $d['fcm_token'])->where('user_id', '!=', $u->id)->update(['fcm_token' => '', 'updated_at' => now()]);
        }
        DB::table('user_devices')->updateOrInsert(['user_id' => $u->id, 'device_uuid' => $d['device_uuid']], ['fcm_token' => $d['fcm_token'] ?? '', 'platform' => $d['platform'], 'app_version' => $d['app_version'] ?? null, 'last_seen_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
        $u->update(['last_login_at' => now(), 'last_login_ip' => $r->ip()]);

        return ApiResponse::success(['user' => $this->safeUser($u), 'memberships' => $this->memberships($u), 'access_token' => $access, 'refresh_token' => $refresh, 'expires_in' => 3600, 'trusted_device' => $trustAndroidDevice, 'trusted_device_until' => $trustedUntil?->toIso8601String()], 'Login successful');
    }

    private function refresh(Request $r)
    {
        $d = $r->validate(['refresh_token' => 'required|string', 'device_uuid' => 'nullable|string|max:190']);
        $hash = hash('sha256', $d['refresh_token']);
        $row = DB::table('api_refresh_tokens')->where('token_hash', $hash)->first();
        // SECURITY (second pass): a refresh token is single-use. If an already-used one comes back, a copy
        // was stolen (or leaked), so every session of that device is ended and the real user signs in again.
        if ($row && $row->revoked_at && $row->last_used_at && filled($row->device_name)) {
            DB::table('api_refresh_tokens')->where('user_id', $row->user_id)->where('device_name', $row->device_name)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            PersonalAccessToken::where('tokenable_type', User::class)->where('tokenable_id', $row->user_id)->where('name', $row->device_name)->delete();
        }
        abort_unless($row && ! $row->revoked_at && Carbon::parse($row->expires_at)->isFuture(), 401, 'Invalid refresh token.');
        if (filled($row->device_name)) {
            abort_unless(filled($d['device_uuid']) && hash_equals((string) $row->device_name, (string) $d['device_uuid']), 401, 'Refresh token does not belong to this device.');
        }
        $u = User::findOrFail($row->user_id);
        // A suspended or deactivated account cannot keep renewing its session.
        abort_unless($u->status === 'active', 401, 'Invalid refresh token.');
        // Atomic single use: only the request that flips revoked_at gets new tokens.
        $claimed = DB::table('api_refresh_tokens')->where('id', $row->id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'last_used_at' => now()]);
        abort_unless($claimed === 1, 401, 'Invalid refresh token.');

        $access = $u->createToken($d['device_uuid'] ?? 'refresh', ['*'], now()->addHour())->plainTextToken;
        $this->recordUserSession($u, $access, $r, $row->device_name, $this->platformFromUserAgent($r->userAgent()));

        return ApiResponse::success(['access_token' => $access, 'refresh_token' => $this->createRefreshToken($u, $r, $d['device_uuid'] ?? null, Carbon::parse($row->expires_at)), 'expires_in' => 3600], 'Token rotated');
    }

    private function logout(Request $r)
    {
        $token = $r->user()->currentAccessToken();
        if ($token) {
            DB::table('user_sessions')->where('user_id', $r->user()->id)->where('token_id', (string) $token->id)->update(['revoked_at' => now(), 'updated_at' => now()]);
            // Logging out also ends this device's refresh token (it used to stay valid on the server).
            if (filled($token->name ?? null)) {
                DB::table('api_refresh_tokens')->where('user_id', $r->user()->id)->where('device_name', $token->name)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                // ...and this phone stops getting this account's push notifications.
                DB::table('user_devices')->where('user_id', $r->user()->id)->where('device_uuid', $token->name)->update(['fcm_token' => '', 'updated_at' => now()]);
            }
        }
        $token?->delete();

        return ApiResponse::success(['logged_out' => true], 'Logged out');
    }

    private function logoutAll(Request $r)
    {
        $u = $r->user();
        $count = $u->tokens()->count();
        $u->tokens()->delete();
        DB::table('user_sessions')->where('user_id', $u->id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
        DB::table('api_refresh_tokens')->where('user_id', $u->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

        return ApiResponse::success(['revoked_sessions_count' => $count], 'All sessions revoked');
    }

    private function me(Request $r)
    {
        return ApiResponse::success(['user' => $this->safeUser($r->user(), (string) $r->header('X-Business-Id')), 'memberships' => $this->memberships($r->user()), 'context' => $this->currentContext($r->user())]);
    }

    private function accessHelp()
    {
        return ApiResponse::success(['channels' => ['support_ticket', 'email'], 'email' => config('mail.from.address')]);
    }

    private function accessHelpRequest(Request $r)
    {
        $data = $r->validate([
            'email' => 'required|email',
            'mobile' => 'nullable|string|max:20',
            'message' => 'nullable|string|max:2000',
            'description' => 'nullable|string|max:2000',
        ]);
        abort_unless($data['message'] ?? $data['description'] ?? null, 422, 'Message is required.');

        return ApiResponse::success(['submitted' => true], 'Access request submitted', 202);
    }

    private function switchContext(Request $r)
    {
        $d = $r->validate(['business_id' => 'required|string', 'branch_id' => 'nullable|string']);
        $b = DB::table('businesses')->where('public_id', $d['business_id'])->where('status', 'active')->whereNull('deleted_at')->first();
        abort_unless($b && DB::table('business_user')->where('business_id', $b->id)->where('user_id', $r->user()->id)->exists(), 403);
        if ($r->hasSession()) {
            $r->session()->put(['business_public_id' => $b->public_id, 'branch_public_id' => $d['branch_id'] ?? null]);
        }

        return ApiResponse::success(['business' => $this->safeRow($b), 'branch_id' => $d['branch_id'] ?? null], 'Context switched');
    }

    private function context(Request $r)
    {
        return ApiResponse::success($this->currentContext($r->user()));
    }

    private function updateProfile(Request $r)
    {
        $d = $r->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:30', 'regex:/^[\pL\pM\s.\'-]+$/u'],
            'email' => ['sometimes', 'nullable', 'email', 'max:40'],
            'mobile_country_code' => ['sometimes', 'required_with:mobile', 'regex:/^\+[1-9]\d{0,3}$/'],
            'mobile' => ['sometimes', 'nullable', 'digits_between:7,15'],
            'preferred_language_id' => ['sometimes', 'integer'],
            'timezone' => ['sometimes', 'timezone'],
        ]);
        $user = $r->user();
        // SECURITY: with two-factor on, changing the login email/mobile needs the authenticator code.
        $contactChange = (array_key_exists('email', $d) && Str::lower(trim((string) $d['email'])) !== Str::lower((string) $user->email))
            || (array_key_exists('mobile', $d) && (string) $d['mobile'] !== (string) $user->mobile);
        if ($contactChange && $user->two_factor_confirmed_at && filled($user->two_factor_secret)) {
            $this->assertAuthenticatorCode($user, (string) $r->input('two_factor_code', ''), 'profile');
        }
        if (array_key_exists('email', $d)) {
            $d['email'] = filled($d['email']) ? Str::lower(trim($d['email'])) : null;
            abort_if(
                $d['email'] && User::whereKeyNot($user->id)->where('email', $d['email'])->exists(),
                422,
                'Email is already registered.'
            );
            if ($d['email'] !== $user->email) {
                $d['email_verified_at'] = null;
            }
        }
        if (array_key_exists('mobile', $d)) {
            $countryCode = $d['mobile_country_code'] ?? $user->mobile_country_code ?? '+91';
            abort_if(
                $d['mobile'] && User::whereKeyNot($user->id)
                    ->where('mobile_country_code', $countryCode)
                    ->where('mobile', $d['mobile'])
                    ->exists(),
                422,
                'Mobile number is already registered.'
            );
            if ($d['mobile'] !== $user->mobile || $countryCode !== $user->mobile_country_code) {
                $d['mobile_verified_at'] = null;
            }
            $d['mobile_country_code'] = $countryCode;
        }
        $user->update($d);

        return ApiResponse::success($this->safeUser($user->fresh()), 'Profile updated');
    }

    private function updateAppearance(Request $r)
    {
        $d = $r->validate(['theme' => 'required|in:light,dark,system', 'locale' => 'nullable|string|max:10']);

        return ApiResponse::success($d, 'Appearance updated');
    }

    private function security(Request $r)
    {
        $u = $r->user();

        return ApiResponse::success(['two_factor_enabled' => (bool) $u->two_factor_confirmed_at, 'active_sessions' => $u->tokens()->count(), 'last_login_at' => $u->last_login_at]);
    }

    private function changePassword(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|string', 'password' => 'required|string|min:12|confirmed']);
        abort_unless($r->user()->password && Hash::check($d['current_password'], $r->user()->password), 422, 'Current password is invalid.');
        $r->user()->update(['password' => $d['password']]);
        $r->user()->tokens()->delete();

        return ApiResponse::success(['changed' => true], 'Password changed; sessions revoked');
    }

    private function twoFactorSetup(Request $r)
    {
        $user = $r->user();
        // SECURITY: a stolen session must not be able to replace an active authenticator.
        // When two-factor is already on, the current authenticator code is required.
        if ($user->two_factor_confirmed_at && filled($user->two_factor_secret)) {
            $this->assertAuthenticatorCode($user, (string) $r->input('code', ''), 'setup');
        }
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();
        $plainCodes = array_map(fn () => Str::upper(Str::random(10)), range(1, 8));
        // Recovery codes are stored hashed (same format the web login already checks).
        $user->update(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => array_map(fn ($code) => Hash::make($code), $plainCodes), 'two_factor_confirmed_at' => null]);

        return ApiResponse::success(['secret' => $secret, 'otpauth_url' => $google2fa->getQRCodeUrl(config('app.name'), $user->email ?: $user->public_id, $secret), 'recovery_codes' => $plainCodes], 'Two-factor setup initiated');
    }

    private function twoFactorVerify(Request $r)
    {
        $code = $r->validate(['code' => 'required|digits:6'])['code'];
        abort_unless($r->user()->two_factor_secret, 422, 'Setup not initiated.');
        $this->assertAuthenticatorCode($r->user(), $code, 'verify');
        $r->user()->update(['two_factor_confirmed_at' => now()]);

        return ApiResponse::success(['enabled' => true], 'Two-factor enabled');
    }

    private function twoFactorDisable(Request $r)
    {
        $data = $r->validate(['password' => 'nullable|string', 'code' => 'nullable|digits:6']);
        $rateLimitKey = '2fa:disable:'.$r->user()->id;
        abort_if(RateLimiter::tooManyAttempts($rateLimitKey, 5), 429, 'Too many attempts. Please try again later.');
        $passwordValid = ! empty($data['password']) && $r->user()->password && Hash::check($data['password'], $r->user()->password);
        $totpValid = ! empty($data['code']) && $r->user()->two_factor_secret && (new Google2FA)->verifyKey($r->user()->two_factor_secret, $data['code'], 1);
        if (! ($passwordValid || $totpValid)) {
            RateLimiter::hit($rateLimitKey, 900);
        }
        abort_unless($passwordValid || $totpValid, 422, 'Valid password or authenticator code required.');
        RateLimiter::clear($rateLimitKey);
        $r->user()->update(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null]);

        return ApiResponse::success(['enabled' => false], 'Two-factor disabled');
    }

    private function sessions(Request $r)
    {
        $currentId = (string) $r->user()->currentAccessToken()->id;
        DB::table('user_sessions')->where('user_id', $r->user()->id)->where('token_id', $currentId)->update(['last_activity_at' => now(), 'updated_at' => now()]);
        $sessions = DB::table('user_sessions')->join('personal_access_tokens', function ($join) {
            $join->on('personal_access_tokens.id', '=', 'user_sessions.token_id')->where('personal_access_tokens.tokenable_type', User::class);
        })->where('user_sessions.user_id', $r->user()->id)->whereNull('user_sessions.revoked_at')->where(fn ($query) => $query->whereNull('user_sessions.expires_at')->orWhere('user_sessions.expires_at', '>', now()))->where(fn ($query) => $query->whereNull('personal_access_tokens.expires_at')->orWhere('personal_access_tokens.expires_at', '>', now()))
            ->select('user_sessions.*', 'personal_access_tokens.last_used_at as token_last_used_at')->orderByDesc('user_sessions.last_activity_at')->get()->map(function ($session) use ($currentId) {
                $platform = $session->platform ?: $this->platformFromUserAgent($session->user_agent);

                return ['public_id' => (string) $session->token_id, 'device_name' => $session->device_name ?: $this->defaultDeviceName($platform), 'device_type' => $session->device_type ?: $platform, 'platform' => $platform, 'app_version' => $session->app_version, 'ip_address' => $session->ip_address, 'last_activity_at' => $session->token_last_used_at ?: $session->last_activity_at, 'created_at' => $session->created_at, 'expires_at' => $session->expires_at, 'is_current' => (string) $session->token_id === $currentId, 'is_active' => true];
            })->values();

        return ApiResponse::success($sessions, 'Active sessions loaded', 200, ['active_count' => $sessions->count()]);
    }

    private function revokeSession(Request $r)
    {
        $sessionId = (string) $r->route('session');
        $currentId = (string) $r->user()->currentAccessToken()->id;
        if ($sessionId === 'others') {
            $ids = DB::table('user_sessions')->join('personal_access_tokens', 'personal_access_tokens.id', '=', 'user_sessions.token_id')->where('user_sessions.user_id', $r->user()->id)->whereNull('user_sessions.revoked_at')->where('user_sessions.token_id', '!=', $currentId)->where(fn ($query) => $query->whereNull('user_sessions.expires_at')->orWhere('user_sessions.expires_at', '>', now()))->where(fn ($query) => $query->whereNull('personal_access_tokens.expires_at')->orWhere('personal_access_tokens.expires_at', '>', now()))->pluck('user_sessions.token_id');
            DB::table('user_sessions')->where('user_id', $r->user()->id)->whereIn('token_id', $ids)->update(['revoked_at' => now(), 'updated_at' => now()]);
            $r->user()->tokens()->whereIn('id', $ids)->delete();

            return ApiResponse::success(['revoked_count' => $ids->count()], 'Other sessions signed out');
        }
        abort_if($sessionId === $currentId, 422, 'Use logout to end the current session.');
        $session = DB::table('user_sessions')->where('user_id', $r->user()->id)->where('token_id', $sessionId)->whereNull('revoked_at')->first();
        abort_unless($session, 404);
        DB::table('user_sessions')->where('id', $session->id)->update(['revoked_at' => now(), 'updated_at' => now()]);
        $r->user()->tokens()->whereKey($sessionId)->delete();

        return response()->noContent();
    }

    private function privacy(Request $r)
    {
        return ApiResponse::success(['data_exports' => DB::table('data_exports')->where('requested_by', $r->user()->id)->count(), 'deletion_request' => DB::table('account_deletion_requests')->where('user_id', $r->user()->id)->latest('id')->first()]);
    }

    private function resolveMasterId(string $table, ?string $value, ?string $fallbackCode = null): int
    {
        $normalized = Str::slug((string) $value, '_');
        $alias = $this->masterAlias($table, $normalized);
        $query = DB::table($table)->where('is_active', true);

        $hasPublicId = Schema::hasColumn($table, 'public_id');
        $record = (clone $query)
            ->where(function ($q) use ($value, $normalized, $alias, $hasPublicId) {
                $q->where('code', $normalized)->orWhere('name', $value);
                if ($alias) {
                    $q->orWhere('code', $alias);
                }
                if ($hasPublicId && $value && strlen($value) === 26) {
                    $q->orWhere('public_id', $value);
                }
            })
            ->first();

        if (! $record && $fallbackCode) {
            $record = (clone $query)->where('code', $fallbackCode)->first();
        }

        $record ??= (clone $query)->orderBy('sort_order')->first();
        abort_unless($record, 422, 'Required master data is unavailable.');

        return (int) $record->id;
    }

    private function defaultMasterId(string $table, ?string $preferredCode = null): int
    {
        return $this->resolveMasterId($table, $preferredCode);
    }

    private function masterAlias(string $table, string $normalized): ?string
    {
        return match ($table) {
            'business_categories' => match (true) {
                str_contains($normalized, 'retail') || str_contains($normalized, 'commerce') => 'retail',
                str_contains($normalized, 'real_estate') || str_contains($normalized, 'property') => 'real_estate',
                str_contains($normalized, 'health') || str_contains($normalized, 'clinic') => 'healthcare',
                str_contains($normalized, 'education') || str_contains($normalized, 'coaching') => 'education',
                str_contains($normalized, 'auto') => 'automobile',
                str_contains($normalized, 'hospital') || str_contains($normalized, 'restaurant') => 'hospitality',
                default => 'other',
            },
            'customer_sources' => match (true) {
                str_contains($normalized, 'whatsapp') => 'whatsapp',
                str_contains($normalized, 'facebook') || str_contains($normalized, 'meta') => 'facebook',
                str_contains($normalized, 'instagram') => 'instagram',
                str_contains($normalized, 'website') => 'website',
                str_contains($normalized, 'google') || str_contains($normalized, 'search') => 'online',
                str_contains($normalized, 'referral') || str_contains($normalized, 'word') => 'referral',
                str_contains($normalized, 'walk') || str_contains($normalized, 'store') => 'offline',
                default => 'other',
            },
            'dhanode_tools' => match (true) {
                str_contains($normalized, 'whatsapp') => 'whatsapp_automation',
                str_contains($normalized, 'crm') || str_contains($normalized, 'sheet') || str_contains($normalized, 'excel') || str_contains($normalized, 'zoho') || str_contains($normalized, 'hubspot') || str_contains($normalized, 'salesforce') => 'lead_management',
                str_contains($normalized, 'image') || str_contains($normalized, 'canva') || str_contains($normalized, 'midjourney') => 'ai_content',
                str_contains($normalized, 'chatgpt') || str_contains($normalized, 'openai') => 'ai_customer_agent',
                default => 'lead_management',
            },
            'acquisition_sources' => match (true) {
                str_contains($normalized, 'google') => 'google_search',
                str_contains($normalized, 'youtube') || str_contains($normalized, 'video') => 'youtube',
                str_contains($normalized, 'friend') || str_contains($normalized, 'referral') || str_contains($normalized, 'colleague') => 'referral',
                str_contains($normalized, 'instagram') || str_contains($normalized, 'facebook') || str_contains($normalized, 'linkedin') || str_contains($normalized, 'whatsapp') || str_contains($normalized, 'social') => 'social_media',
                default => 'other',
            },
            'company_roles' => match (true) {
                str_contains($normalized, 'owner') || str_contains($normalized, 'founder') => 'owner',
                str_contains($normalized, 'branch_manager') || str_contains($normalized, 'manager') => 'manager',
                str_contains($normalized, 'sales') => 'sales_executive',
                str_contains($normalized, 'support') => 'support_executive',
                default => 'other',
            },
            default => null,
        };
    }

    private function issueOtp(User $u, string $channel, string $destination, string $purpose): void
    {
        $key = 'otp:'.$purpose.':'.$destination;
        $maxRequests = config('auth_otp.max_requests');
        $resendAfter = config('auth_otp.resend_after_seconds');

        abort_if(RateLimiter::tooManyAttempts($key, $maxRequests), 429, 'Too many OTP requests. Please try again later.');
        abort_if(
            DB::table('otp_requests')->where('user_id', $u->id)->where('destination', $destination)
                ->where('purpose', $purpose)->where('created_at', '>', now()->subSeconds($resendAfter))->exists(),
            429,
            'Please wait before requesting another OTP.'
        );

        $temporaryCode = config('auth_otp.temporary_enabled') && app()->environment(['local', 'testing'])
            ? config('auth_otp.temporary_code')
            : null;
        $otp = is_string($temporaryCode) && preg_match('/^\d{6}$/', $temporaryCode)
            ? $temporaryCode
            : (string) random_int(100000, 999999);

        $requestId = DB::table('otp_requests')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'user_id' => $u->id,
            'channel' => $channel,
            'destination' => $destination,
            'purpose' => $purpose,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(config('auth_otp.expires_minutes')),
            'request_ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->otpDelivery->send($channel, $destination, $otp, $purpose);
            RateLimiter::hit($key, 3600);
        } catch (Throwable $exception) {
            DB::table('otp_requests')->where('id', $requestId)->delete();
            report($exception);
            abort(503, 'Unable to deliver OTP right now. Please try again.');
        }

        logger()->info('OTP dispatched', [
            'channel' => $channel,
            'destination' => $this->mask($destination),
            'purpose' => $purpose,
        ]);
    }

    private function issueOtpUnlessRecent(User $user, string $channel, string $destination, string $purpose): void
    {
        $recent = DB::table('otp_requests')->where('user_id', $user->id)->where('destination', $destination)
            ->where('purpose', $purpose)->whereNull('verified_at')->where('expires_at', '>', now())
            ->where('created_at', '>', now()->subSeconds(config('auth_otp.resend_after_seconds')))->exists();
        if (! $recent) {
            $this->issueOtp($user, $channel, $destination, $purpose);
        }
    }

    private function consumeOtp(User $u, string $destination, string $purpose, string $otp): void
    {
        // SECURITY: the old code increased 'attempts' and then aborted inside the same
        // transaction, so the rollback undid the count and OTPs could be guessed without limit.
        // The result is now decided inside the transaction and the error is thrown after commit.
        $result = DB::transaction(function () use ($u, $destination, $purpose, $otp) {
            $row = DB::table('otp_requests')
                ->where('user_id', $u->id)
                ->where('destination', $destination)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $row) {
                return 'missing';
            }
            if (Carbon::parse($row->expires_at)->isPast()) {
                return 'expired';
            }
            if ($row->attempts >= $row->max_attempts) {
                return 'locked';
            }
            if (! Hash::check($otp, $row->otp_hash)) {
                DB::table('otp_requests')->where('id', $row->id)->increment('attempts');

                return 'invalid';
            }

            DB::table('otp_requests')->where('id', $row->id)->update([
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

            return 'ok';
        });

        abort_if($result === 'missing', 422, 'OTP unavailable. Request a new code.');
        abort_if($result === 'expired', 422, 'OTP expired. Request a new code.');
        abort_if($result === 'locked', 429, 'OTP attempts exceeded. Request a new code.');
        abort_if($result === 'invalid', 422, 'Invalid OTP.');
    }

    /** Looks up a short-lived login token and checks its type and expiry (findToken() ignores expiry). */
    private function loginOtpToken(string $plain): PersonalAccessToken
    {
        $token = PersonalAccessToken::findToken($plain);
        abort_unless(
            $token
                && $token->name === 'login-otp'
                && $token->can('login-otp')
                && (! $token->expires_at || $token->expires_at->isFuture())
                && $token->tokenable instanceof User,
            401,
            'Invalid login token.'
        );

        return $token;
    }

    /** Checks an authenticator code with a per-user limit of 5 wrong tries per 5 minutes. */
    private function assertAuthenticatorCode(User $user, ?string $code, string $purpose): void
    {
        $rateLimitKey = '2fa:'.$purpose.':'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($rateLimitKey, 5), 429, 'Too many authenticator attempts. Please try again later.');
        $valid = filled($code)
            && preg_match('/^\d{6}$/', (string) $code)
            && filled($user->two_factor_secret)
            && (new Google2FA)->verifyKey($user->two_factor_secret, (string) $code, 1);
        if (! $valid) {
            RateLimiter::hit($rateLimitKey, 300);
            abort(422, 'Valid authenticator code required.');
        }
        RateLimiter::clear($rateLimitKey);
    }

    private function recordUserSession(User $user, string $plainToken, Request $request, ?string $device = null, ?string $platform = null, ?string $appVersion = null): void
    {
        DB::table('user_sessions')->updateOrInsert(
            ['token_id' => Str::before($plainToken, '|')],
            [
                'user_id' => $user->id,
                'device_name' => $device ?: $this->defaultDeviceName($platform),
                'device_type' => $platform ?: $this->platformFromUserAgent($request->userAgent()),
                'platform' => $platform ?: $this->platformFromUserAgent($request->userAgent()),
                'app_version' => $appVersion,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'last_activity_at' => now(),
                'expires_at' => now()->addHour(),
                'revoked_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    private function platformFromUserAgent(?string $userAgent): string
    {
        $agent = Str::lower((string) $userAgent);

        return match (true) {
            str_contains($agent, 'android') => 'android', str_contains($agent, 'iphone') || str_contains($agent, 'ipad') => 'ios', default => 'web'
        };
    }

    private function defaultDeviceName(?string $platform): string
    {
        return match ($platform) {
            'android' => 'Dhanode Android App', 'ios' => 'Dhanode iOS App', default => 'Web Browser'
        };
    }

    private function markRegistrationStep(User $user, string $key, int $step, mixed $payload = true): void
    {
        $profile = DB::table('registration_profiles')->where('user_id', $user->id)->lockForUpdate()->first();
        abort_unless($profile, 422, 'Registration profile unavailable.');

        $completed = (array) json_decode($profile->completed_steps ?? '[]', true);
        $completed[$key] = $payload;

        DB::table('registration_profiles')->where('id', $profile->id)->update([
            'onboarding_step' => max((int) $profile->onboarding_step, $step),
            'completed_steps' => json_encode($completed, JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);
    }

    private function createRefreshToken(User $u, Request $r, ?string $device = null, ?Carbon $expiresAt = null): string
    {
        $plain = Str::random(80);
        DB::table('api_refresh_tokens')->insert(['user_id' => $u->id, 'token_hash' => hash('sha256', $plain), 'device_name' => $device, 'ip_address' => $r->ip(), 'user_agent' => $r->userAgent(), 'expires_at' => $expiresAt ?? now()->addDays(30), 'created_at' => now(), 'updated_at' => now()]);

        return $plain;
    }

    private function memberships(User $u)
    {
        return DB::table('business_user')->join('businesses', 'businesses.id', '=', 'business_user.business_id')->where('business_user.user_id', $u->id)->where('business_user.employment_status', 'active')->select('businesses.public_id', 'businesses.name', 'business_user.is_primary')->get();
    }

    private function currentContext(User $u)
    {
        $m = $this->memberships($u)->first();

        return ['business' => $m, 'branch' => null];
    }

    private function safeUser(User $u, ?string $businessPublicId = null)
    {
        $data = collect($u->toArray())->except(['id', 'two_factor_secret', 'two_factor_recovery_codes'])->all();
        $membership = DB::table('business_user')->join('roles', 'roles.id', '=', 'business_user.role_id')
            ->join('businesses', 'businesses.id', '=', 'business_user.business_id')
            ->leftJoin('employee_profiles', function ($join) use ($u): void {
                $join->on('employee_profiles.business_id', '=', 'business_user.business_id')->where('employee_profiles.user_id', $u->id)->whereNull('employee_profiles.deleted_at');
            })
            ->where('business_user.user_id', $u->id)->where('business_user.employment_status', 'active')->orderByDesc('business_user.is_primary')
            ->when(filled($businessPublicId), fn ($query) => $query->where('businesses.public_id', $businessPublicId))
            ->first(['business_user.business_id', 'roles.id as role_id', 'roles.name as role_name', 'roles.code as role_code', 'roles.is_system', 'employee_profiles.designation']);
        if ($membership) {
            $permissions = $this->rbac->effectivePermissions(
                $u->id,
                $membership->business_id,
                $membership->role_id
            );
            if ($membership->is_system && in_array($membership->role_code, ['business_owner', 'business_admin', 'owner', 'admin'], true)) {
                $permissions = ['*'];
            }
            $data['role'] = ['name' => $membership->role_name, 'slug' => $membership->role_code];
            $data['designation'] = $membership->designation ?: $membership->role_name;
            $data['permissions'] = $permissions;
        }

        return $data;
    }

    private function safeRow(object $r)
    {
        return collect((array) $r)->reject(fn ($v, $k) => $k === 'id' || str_ends_with($k, '_id') || str_contains($k, 'encrypted') || str_contains($k, 'secret'))->all();
    }

    private function mask(?string $v): ?string
    {
        if (! $v) {
            return null;
        }$at = strpos($v, '@');

        return $at !== false ? substr($v, 0, 1).'***'.substr($v, $at) : str_repeat('*', max(0, strlen($v) - 4)).substr($v, -4);
    }
}
