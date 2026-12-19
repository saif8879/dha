<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AccountActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationOnboardingController extends Controller
{
    // SECURITY FIX: the old unrouted processStart()/processVerify() (verify marked email as verified
    // without checking any OTP) were removed. Every onboarding step now requires a pending user from
    // this session who has verified an email or mobile OTP. Before this, the steps could be posted
    // straight after "registration start" without any OTP, and the last step could be replayed to
    // create unlimited businesses, each with a new credit wallet.
    private function verifiedPendingUser(): ?User
    {
        $userId = session('registration_user_id');
        $user = $userId ? User::find($userId) : null;
        if (! $user || $user->status !== 'pending' || (! $user->email_verified_at && ! $user->mobile_verified_at)) {
            return null;
        }

        return $user;
    }

    private function restartRegistration()
    {
        return redirect()->route('admin.registration-onboarding.registration-start')
            ->withErrors(['contact' => 'Please verify your email or mobile OTP to continue registration.']);
    }

    // Screen 009: Organization Setup
    public function showOrgSetup()
    {
        if (! $this->verifiedPendingUser()) {
            return $this->restartRegistration();
        }
        $categories = DB::table('business_categories')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('admin.registration-onboarding.organization-setup', compact('categories'));
    }

    public function processOrgSetup(Request $request)
    {
        $request->validate([
            'organization_name' => ['required', 'string', 'max:190'],
            'team_size' => 'sometimes|nullable|string',
            'team_size_range' => 'sometimes|nullable|string',
            'category_id' => ['required', 'integer', Rule::exists('business_categories', 'id')->where('is_active', true)],
        ], ['category_id.required' => 'Please choose your business type.']);

        $registrationUser = $this->verifiedPendingUser();
        if (! $registrationUser) {
            return $this->restartRegistration();
        }
        $userId = $registrationUser->id;
        $orgName = $request->organization_name;
        $teamSize = $request->input('team_size_range', $request->input('team_size', '1-10'));
        session(['org_name' => $orgName]);

        DB::table('registration_profiles')->updateOrInsert(
            ['user_id' => $userId],
            [
                'organization_name' => $orgName,
                'team_size_range' => $teamSize,
                'business_category_id' => $request->integer('category_id'),
                'onboarding_step' => 4,
                'updated_at' => now(),
            ]
        );

        return redirect()->route('admin.registration-onboarding.customer-source-selection');
    }

    // Screen 010: Customer Source Selection
    public function showCustomerSources()
    {
        if (! $this->verifiedPendingUser()) {
            return $this->restartRegistration();
        }
        return view('admin.registration-onboarding.customer-source-selection');
    }

    public function processCustomerSources(Request $request)
    {
        $data = $request->validate([
            'sources' => ['required', 'array', 'min:1'],
            'sources.*' => ['required', 'string', 'max:50'],
        ]);
        $registrationUser = $this->verifiedPendingUser();
        if (! $registrationUser) {
            return $this->restartRegistration();
        }
        $userId = $registrationUser->id;
        $profile = DB::table('registration_profiles')->where('user_id', $userId)->first();
        abort_unless($profile, 422, 'Registration profile is unavailable.');
        $aliases = ['meta_ads' => 'facebook', 'referrals' => 'referral'];
        $codes = collect($data['sources'])->map(fn ($code) => $aliases[$code] ?? $code)->unique()->values();
        $ids = DB::table('customer_sources')->where('is_active', true)->whereIn('code', $codes)->pluck('id');
        if ($ids->count() !== $codes->count()) {
            throw ValidationException::withMessages(['sources' => 'One or more selected customer channels are unavailable.']);
        }
        DB::transaction(function () use ($profile, $ids): void {
            DB::table('registration_customer_sources')->where('registration_profile_id', $profile->id)->delete();
            foreach ($ids as $id) {
                DB::table('registration_customer_sources')->insert(['registration_profile_id' => $profile->id, 'customer_source_id' => $id]);
            }
            DB::table('registration_profiles')->where('id', $profile->id)->update(['onboarding_step' => 5, 'updated_at' => now()]);
        });

        return redirect()->route('admin.registration-onboarding.active-dhanode-tools');
    }

    // Screen 011: Active Dhanode Tools
    public function showActiveTools()
    {
        if (! $this->verifiedPendingUser()) {
            return $this->restartRegistration();
        }
        return view('admin.registration-onboarding.active-dhanode-tools');
    }

    public function processActiveTools(Request $request)
    {
        $data = $request->validate([
            'tools' => ['required', 'array', 'min:1'],
            'tools.*' => ['required', 'string', 'max:60'],
        ]);
        $registrationUser = $this->verifiedPendingUser();
        if (! $registrationUser) {
            return $this->restartRegistration();
        }
        $userId = $registrationUser->id;
        $profile = DB::table('registration_profiles')->where('user_id', $userId)->first();
        abort_unless($profile, 422, 'Registration profile is unavailable.');
        $aliases = ['ai_training' => 'ai_customer_agent', 'whatsapp_bot' => 'whatsapp_automation', 'meta_ads_sync' => 'meta_ads'];
        $codes = collect($data['tools'])->map(fn ($code) => $aliases[$code] ?? $code)->unique()->values();
        $ids = DB::table('dhanode_tools')->where('is_active', true)->whereIn('code', $codes)->pluck('id');
        if ($ids->count() !== $codes->count()) {
            throw ValidationException::withMessages(['tools' => 'One or more selected workspace tools are unavailable.']);
        }
        DB::transaction(function () use ($profile, $ids): void {
            DB::table('registration_tool_usages')->where('registration_profile_id', $profile->id)->delete();
            foreach ($ids as $id) {
                DB::table('registration_tool_usages')->insert(['registration_profile_id' => $profile->id, 'tool_id' => $id, 'usage_level' => 'active']);
            }
            DB::table('registration_profiles')->where('id', $profile->id)->update(['onboarding_step' => 6, 'updated_at' => now()]);
        });

        return redirect()->route('admin.registration-onboarding.discovery-source-company-role');
    }

    // Screen 012: Discovery Source & Company Role
    public function showDiscovery()
    {
        if (! $this->verifiedPendingUser()) {
            return $this->restartRegistration();
        }
        return view('admin.registration-onboarding.discovery-source-company-role');
    }

    public function processDiscovery(Request $request)
    {
        $user = $this->verifiedPendingUser();
        if (! $user) {
            return $this->restartRegistration();
        }

        $businessId = DB::transaction(function () use ($user) {
            // Lock the user row so a double/replayed submit cannot create a second business.
            $locked = DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            abort_unless($locked && $locked->status === 'pending', 409, 'Registration is already complete. Please sign in.');
            $profile = DB::table('registration_profiles')->where('user_id', $user->id)->first();
            if ($profile) {
                DB::table('registration_profiles')->where('id', $profile->id)->update([
                    'completed_at' => now(),
                    'onboarding_step' => 8,
                    'updated_at' => now(),
                ]);
            }

            $categoryId = $profile?->business_category_id ?: DB::table('business_categories')->where('code', 'other')->value('id') ?: DB::table('business_categories')->value('id');
            $defaultLangId = DB::table('languages')->value('id') ?? 1;
            $role = DB::table('roles')->where('code', 'business_owner')->whereNull('business_id')->first();
            abort_unless($role, 500, 'The business owner role is not set up.');
            $roleId = $role->id;
            $orgName = session('org_name') ?? $profile?->organization_name ?? ($user->name.' Business');

            $businessId = DB::table('businesses')->insertGetId([
                'public_id' => (string) \Illuminate\Support\Str::ulid(),
                'owner_user_id' => $user->id,
                'category_id' => $categoryId,
                'name' => $orgName,
                'slug' => \Illuminate\Support\Str::slug($orgName).'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)),
                'default_language_id' => $defaultLangId,
                'timezone' => 'Asia/Kolkata',
                'currency_code' => 'INR',
                'date_format' => 'd-m-Y',
                'status' => 'active',
                'created_by' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('business_user')->updateOrInsert(
                ['business_id' => $businessId, 'user_id' => $user->id],
                [
                    'role_id' => $roleId,
                    'employment_status' => 'active',
                    'joined_at' => now(),
                    'is_primary' => 1,
                    'created_by' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            DB::table('credit_wallets')->updateOrInsert(
                ['business_id' => $businessId],
                [
                    // No free sign-up credits (owner decision, 10 Dec 2026): same as app sign-up.
                    'balance' => 0,
                    'reserved_balance' => 0,
                    'lifetime_purchased' => 0,
                    'lifetime_consumed' => 0,
                    'version' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $user->update([
                'status' => 'active',
                'onboarding_completed_at' => now(),
            ]);

            return $businessId;
        });
        app(AccountActivityLog::class)->businessCreated((int) $businessId, (int) $user->id, $request, 'website');

        session()->forget(['registration_user_id', 'org_name']);

        return redirect()->route('admin.registration-onboarding.registration-complete');
    }

    // Screen 013: Registration Complete
    public function showComplete()
    {
        return view('admin.registration-onboarding.registration-complete');
    }
}
