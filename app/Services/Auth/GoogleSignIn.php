<?php

namespace App\Services\Auth;

use App\Actions\Tenant\CreateBusinessAction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Decides who a verified Google account signs in as.
 *
 * 1. A Google account already linked (by its stable "sub" id) signs in as that user.
 * 2. Otherwise the Google email is matched to an account. The account is linked and signed in
 *    only when Google is authoritative for the address (Gmail or Google Workspace) and the account's
 *    own email is verified. An account whose email was never verified first confirms one emailed code,
 *    so nobody who typed someone else's email at sign-up gets that person's Google sign-in.
 * 3. No account: a new, ready-to-use account and business are created.
 *
 * Rows are written in one transaction. The database refuses a second user for the same email and a
 * second link for the same Google account, so a repeated callback signs in to the same account.
 */
final class GoogleSignIn
{
    public const PROVIDER = 'google';

    public const CONSENT_SOURCE = 'google_oauth';

    public const UNVERIFIED = 'Google has not verified this email address. Verify it in your Google account, or sign in with a one-time code.';

    public const NOT_AUTHORITATIVE = 'Google cannot confirm this email address for Dhanode. Sign in or create an account with a one-time code instead.';

    public const OTHER_GOOGLE = 'This Dhanode account is linked to a different Google account. Use that Google account, or sign in with a one-time code.';

    public const TWO_FACTOR = 'Your account uses two-step verification. Sign in with a one-time code and your authenticator app.';

    public const UNAVAILABLE = 'This account cannot sign in with Google. Use your one-time code or contact Dhanode support.';

    /** How long a "confirm your email once, then Google is linked" offer stays open. */
    private const LINK_MINUTES = 10;

    public function __construct(private readonly CreateBusinessAction $businesses) {}

    /**
     * @param  array{sub: string, email: string, hd: mixed, email_verified?: bool, name?: ?string}  $account
     * @return array{status: 'login'|'confirm'|'refused', user?: User, message?: string}
     */
    public function resolve(array $account): array
    {
        if (($account['email_verified'] ?? false) !== true) {
            return self::refused(self::UNVERIFIED);
        }
        $account['email'] = Str::lower(trim($account['email']));
        $attempt = fn (): array => DB::transaction(fn (): array => $this->decide($account));

        try {
            return $attempt();
        } catch (UniqueConstraintViolationException) {
            // Another callback for the same Google account (double click, retry) wrote the rows first.
            return $attempt();
        }
    }

    /**
     * After the person entered the code emailed to their account address: link the Google account they
     * came from, if it is the same address and the offer is still open.
     */
    public function linkAfterEmailCode(User $user, Request $request): void
    {
        $pending = $request->session()->pull('google_link');
        if (! is_array($pending) || (int) ($pending['user_id'] ?? 0) !== $user->id
            || (int) ($pending['until'] ?? 0) <= now()->timestamp
            || ! hash_equals(Str::lower(trim((string) $user->email)), (string) ($pending['email'] ?? ''))) {
            return;
        }
        // Ignored when the Google account or the user is linked already (unique keys).
        DB::table('user_oauth_identities')->insertOrIgnore($this->identityRow($user, (string) $pending['sub'], $pending['email']));
    }

    /** Remember, for this browser only, which Google account to link once the emailed code is entered. */
    public function offerLink(User $user, array $account, Request $request): void
    {
        $request->session()->put('google_link', [
            'user_id' => $user->id, 'sub' => $account['sub'], 'email' => Str::lower(trim($account['email'])),
            'until' => now()->addMinutes(self::LINK_MINUTES)->timestamp,
        ]);
    }

    /** Gmail addresses, and Workspace accounts (hd claim), are owned and verified by Google itself. */
    public static function googleOwnsEmail(array $account): bool
    {
        return str_ends_with(Str::lower($account['email']), '@gmail.com')
            || (is_string($account['hd'] ?? null) && filled($account['hd']));
    }

    private function decide(array $account): array
    {
        $identity = DB::table('user_oauth_identities')->where('provider', self::PROVIDER)
            ->where('provider_user_id', $account['sub'])->first();
        if ($identity) {
            $user = User::withTrashed()->whereKey($identity->user_id)->lockForUpdate()->first();
            if ($refusal = $this->refusal($user)) {
                return $refusal;
            }
            DB::table('user_oauth_identities')->where('id', $identity->id)
                ->update(['email' => $account['email'], 'last_used_at' => now(), 'updated_at' => now()]);

            return $user->status === 'pending' ? self::login($this->finishRegistration($user, $account)) : self::login($user);
        }

        $user = User::withTrashed()->whereRaw('LOWER(email) = ?', [$account['email']])->lockForUpdate()->first();
        if (! self::googleOwnsEmail($account)) {
            return self::refused(self::NOT_AUTHORITATIVE);
        }
        if (! $user) {
            return self::login($this->register($account));
        }
        if ($refusal = $this->refusal($user)) {
            return $refusal;
        }
        $linked = DB::table('user_oauth_identities')->where('user_id', $user->id)->where('provider', self::PROVIDER)->first();
        if ($linked && ! hash_equals((string) $linked->provider_user_id, (string) $account['sub'])) {
            return self::refused(self::OTHER_GOOGLE);
        }
        if ($user->status === 'pending') {
            return self::login($this->finishRegistration($user, $account));
        }
        if (! $user->email_verified_at) {
            return ['status' => 'confirm', 'user' => $user];
        }
        if (! $linked) {
            DB::table('user_oauth_identities')->insert($this->identityRow($user, $account['sub'], $account['email']));
        }

        return self::login($user);
    }

    /** Accounts Google never signs in to: closed, suspended, platform staff, or protected by two-step verification. */
    private function refusal(?User $user): ?array
    {
        if (! $user || $user->trashed() || ! in_array($user->status, ['active', 'pending'], true) || $user->platform_role !== 'user') {
            return self::refused(self::UNAVAILABLE);
        }
        if ($user->two_factor_confirmed_at) {
            return self::refused(self::TWO_FACTOR);
        }

        return null;
    }

    /** A brand-new person: account, consent record, business and Google link, ready for the dashboard. */
    private function register(array $account): User
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => $this->displayName($account),
            'email' => $account['email'],
            'email_verified_at' => now(),
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
            'onboarding_completed_at' => now(),
        ] + $this->consent());
        $this->createWorkspace($user, null);
        DB::table('user_oauth_identities')->insert($this->identityRow($user, $account['sub'], $account['email']));

        return $user;
    }

    /**
     * Someone started signing up with this email but never finished. Google proves the email belongs
     * to this person. If the email was never verified, whoever typed the rest of the form may have been
     * someone else, so their name and mobile number are not kept.
     */
    private function finishRegistration(User $user, array $account): User
    {
        $ownedBefore = (bool) $user->email_verified_at;
        $profile = DB::table('registration_profiles')->where('user_id', $user->id)->first();
        $changes = ['email_verified_at' => $user->email_verified_at ?? now(), 'status' => 'active', 'onboarding_completed_at' => now()];
        if (! $ownedBefore) {
            $changes += ['name' => $this->displayName($account), 'mobile' => null, 'mobile_verified_at' => null];
        }
        // An earlier confirmation from the sign-up form stays as it was.
        if (! $user->terms_accepted_at || ! $ownedBefore) {
            $changes += $this->consent();
        }
        $user->forceFill($changes)->save();
        $this->createWorkspace($user, $ownedBefore ? $profile : null);
        if (! DB::table('user_oauth_identities')->where('user_id', $user->id)->where('provider', self::PROVIDER)->exists()) {
            DB::table('user_oauth_identities')->insert($this->identityRow($user, $account['sub'], $account['email']));
        }

        return $user;
    }

    /** The first business, owned by the user, with an empty credit wallet (same as the sign-up form). */
    private function createWorkspace(User $user, ?object $profile): void
    {
        $name = filled($profile?->organization_name ?? null)
            ? $profile->organization_name
            : Str::limit($user->name, 170, '')."'s Business";
        $category = ($profile?->business_category_id ?? null)
            ?: DB::table('business_categories')->where('code', 'other')->value('id')
            ?: DB::table('business_categories')->value('id');
        $businessId = $this->businesses->execute($user->id, ['name' => $name, 'category_id' => $category]);
        DB::table('business_user')->where('business_id', $businessId)->where('user_id', $user->id)->update(['is_primary' => 1]);

        $finished = ['organization_name' => $name, 'onboarding_step' => 8, 'completed_at' => now(), 'updated_at' => now()];
        if ($profile || DB::table('registration_profiles')->where('user_id', $user->id)->exists()) {
            DB::table('registration_profiles')->where('user_id', $user->id)->update($finished);
        } else {
            DB::table('registration_profiles')->insert($finished + [
                'user_id' => $user->id, 'completed_steps' => json_encode(['google_sign_up']), 'created_at' => now(),
            ]);
        }
    }

    /** 18 or older and the policies accepted: the notice next to the Google button says so. */
    private function consent(): array
    {
        return [
            'terms_accepted_at' => now(),
            'terms_version' => (string) config('legal.version'),
            'terms_accepted_via' => self::CONSENT_SOURCE,
        ];
    }

    private function identityRow(User $user, string $sub, string $email): array
    {
        return [
            'user_id' => $user->id, 'provider' => self::PROVIDER, 'provider_user_id' => $sub, 'email' => $email,
            'linked_at' => now(), 'last_used_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ];
    }

    private function displayName(array $account): string
    {
        $name = trim((string) preg_replace('/[\p{C}\s]+/u', ' ', (string) ($account['name'] ?? '')));

        return Str::limit($name !== '' ? $name : Str::before($account['email'], '@'), 100, '');
    }

    private static function login(User $user): array
    {
        return ['status' => 'login', 'user' => $user];
    }

    private static function refused(string $message): array
    {
        return ['status' => 'refused', 'message' => $message];
    }
}
