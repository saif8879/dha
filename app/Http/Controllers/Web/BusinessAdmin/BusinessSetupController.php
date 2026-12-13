<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Actions\Tenant\CreateBusinessAction;
use App\Services\Auth\WebTenantAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessSetupController
{
    public function __construct(private readonly WebTenantAccessService $access, private readonly CreateBusinessAction $businesses) {}

    public function showProfile(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.view');
        $business = DB::table('businesses')->where('id', $c->business_id)->first();

        $categories = DB::table('business_categories')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $business->category_id))->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('admin.business-setup.business-profile', compact('business', 'categories'));
    }

    public function updateProfile(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.update');
        $d = $r->validate(['name' => ['required', 'string', 'max:190'], 'legal_name' => ['nullable', 'string', 'max:190'], 'website' => ['nullable', 'string', 'max:500'], 'email' => ['nullable', 'email', 'max:190'], 'phone' => ['nullable', 'digits:10'], 'description' => ['nullable', 'string', 'max:5000'], 'category_id' => ['sometimes', 'required', 'integer', 'exists:business_categories,id']]);
        $website = blank($d['website'] ?? null) ? null : (preg_match('#^https?://#i', $d['website']) ? $d['website'] : 'https://'.$d['website']);
        if ($website && ! filter_var($website, FILTER_VALIDATE_URL)) {
            return back()->withInput()->withErrors(['website' => 'Enter a valid domain or URL.']);
        }DB::table('businesses')->where('id', $c->business_id)->update(['name' => $d['name'], 'legal_name' => $d['legal_name'] ?? null, 'website_url' => $website, 'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null, 'description' => $d['description'] ?? null, 'updated_at' => now()] + (isset($d['category_id']) ? ['category_id' => $d['category_id']] : []));

        return back()->with('success', 'Business profile updated.');
    }

    public function showAddress(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.view');
        $address = DB::table('business_addresses')->where('business_id', $c->business_id)->where('is_primary', true)->first();

        $countries = DB::table('countries')->orderBy('name')->get(['id', 'name']);

        return view('admin.business-setup.business-address', compact('address', 'countries'));
    }

    public function updateAddress(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.update');
        $d = $r->validate(['line1' => ['required', 'string', 'max:255'], 'line2' => ['nullable', 'string', 'max:255'], 'city_name' => ['required', 'string', 'max:150'], 'state_name' => ['required', 'string', 'max:150'], 'country_id' => ['required', 'integer', 'exists:countries,id'], 'postal_code' => ['nullable', 'string', 'max:20']]);
        DB::table('business_addresses')->updateOrInsert(['business_id' => $c->business_id, 'is_primary' => true], $d + ['address_type' => 'registered', 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Address updated.');
    }

    public function showSocialLinks(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.view');
        $social = DB::table('business_social_links')->where('business_id', $c->business_id)->get()->keyBy('platform');

        return view('admin.business-setup.business-social-links', compact('social'));
    }

    public function updateSocialLinks(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.update');
        $d = $r->validate(['links' => ['nullable', 'array'], 'links.*' => ['nullable', 'url', 'max:500']]);
        DB::transaction(function () use ($c, $d) {
            foreach ($d['links'] ?? [] as $platform => $url) {
                abort_unless(in_array($platform, ['facebook', 'instagram', 'linkedin', 'twitter', 'youtube'], true), 422);
                DB::table('business_social_links')->where(['business_id' => $c->business_id, 'platform' => $platform])->delete();
                if ($url) {
                    DB::table('business_social_links')->insert(['business_id' => $c->business_id, 'platform' => $platform, 'url' => $url, 'is_verified' => false, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });

        return back()->with('success', 'Social links saved.');
    }

    public function showWorkingHours(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.view');
        $hours = DB::table('business_working_hours')->where('business_id', $c->business_id)->get()->keyBy('day_of_week');

        return view('admin.business-setup.business-working-hours', compact('hours'));
    }

    public function updateWorkingHours(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.update');
        $d = $r->validate(['days' => ['required', 'array', 'size:7'], 'days.*.closed' => ['nullable', 'boolean'], 'days.*.opens_at' => ['nullable', 'date_format:H:i'], 'days.*.closes_at' => ['nullable', 'date_format:H:i']]);
        DB::transaction(function () use ($c, $d) {
            foreach ($d['days'] as $day => $row) {
                DB::table('business_working_hours')->updateOrInsert(['business_id' => $c->business_id, 'day_of_week' => (int) $day], ['is_closed' => (bool) ($row['closed'] ?? false), 'opens_at' => $row['opens_at'] ?? null, 'closes_at' => $row['closes_at'] ?? null, 'timezone' => 'Asia/Kolkata', 'created_at' => now(), 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'Working hours updated.');
    }

    public function showSettings(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.view');
        $settings = DB::table('business_settings')->where('business_id', $c->business_id)->first();

        return view('admin.business-setup.business-settings', compact('settings'));
    }

    public function updateSettings(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.update');
        $d = $r->validate(['auto_assignment_enabled' => ['nullable', 'boolean'], 'default_assignment_mode' => ['required', 'in:round_robin,manual,least_loaded'], 'lead_duplicate_window_days' => ['required', 'integer', 'min:0', 'max:365'], 'default_followup_minutes' => ['required', 'integer', 'min:5', 'max:525600'], 'customer_data_retention_days' => ['nullable', 'integer', 'min:30', 'max:3650']]);
        DB::table('business_settings')->updateOrInsert(['business_id' => $c->business_id], $d + ['ai_auto_reply_enabled' => false, 'ai_confidence_threshold' => 75, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Settings saved.');
    }

    public function showScrapeResult(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.view');
        $scrapes = DB::table('website_scrape_jobs')->where('business_id', $c->business_id)->latest()->get();

        return view('admin.business-setup.website-auto-fill-scrape-result', compact('scrapes'));
    }

    public function showSwitcher(Request $r)
    {
        $businesses = DB::table('business_user')->join('businesses', 'businesses.id', '=', 'business_user.business_id')->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')->where('business_user.user_id', $r->user()->id)->where('business_user.employment_status', 'active')->get(['businesses.*', 'roles.name as role', 'business_user.is_primary as is_default']);

        return view('admin.business-setup.business-switcher', compact('businesses'));
    }

    public function switchBusiness(Request $r, int $id)
    {
        abort_unless(DB::table('business_user')->where(['business_id' => $id, 'user_id' => $r->user()->id])->where('employment_status', 'active')->exists(), 403);
        $business = DB::table('businesses')->where('id', $id)->whereNull('deleted_at')->first();
        abort_unless($business, 404);
        session(['active_business_id' => $id, 'active_business_name' => $business->name]);
        session()->forget(['active_branch_id', 'active_branch_name']);

        return redirect()->route('admin.dashboard.owner-dashboard');
    }

    public function createBusiness(Request $r)
    {
        $this->access->owner($r->user());
        $categories = DB::table('business_categories')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.business-setup.create-business', compact('categories'));
    }

    public function storeBusiness(Request $r)
    {
        $this->access->owner($r->user());
        $d = $r->validate(['name' => ['required', 'string', 'max:190'], 'category_id' => ['required', 'integer', 'exists:business_categories,id']]);
        $id = $this->businesses->execute($r->user()->id, $d);
        session(['active_business_id' => $id, 'active_business_name' => $d['name']]);
        session()->forget(['active_branch_id', 'active_branch_name']);

        return redirect()->route('admin.business-setup.business-profile')->with('success', 'Business registered. You are now working in '.$d['name'].'. Complete its profile here.');
    }
}
