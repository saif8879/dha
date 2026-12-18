<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Actions\Tenant\CreateBusinessAction;
use App\Rules\MobileNumber;
use App\Services\Auth\WebTenantAccessService;
use App\Services\Billing\BillingAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BusinessSetupController
{
    public function __construct(private readonly WebTenantAccessService $access, private readonly CreateBusinessAction $businesses) {}

    public function showProfile(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.view');
        $business = DB::table('businesses')->where('id', $c->business_id)->first();

        $categories = DB::table('business_categories')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $business->category_id))->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $owner = DB::table('users')->where('id', $business->owner_user_id)->first(['name', 'email', 'mobile_country_code', 'mobile']);
        $address = DB::table('business_addresses')->where('business_id', $c->business_id)->where('is_primary', true)->first();
        // Empty boxes are filled in from the owner's sign-up details. Nothing is saved until Save is pressed.
        $prefill = [
            'email' => $business->email ?: $owner?->email,
            'phone' => $business->phone ?: $owner?->mobile,
            'phone_country_code' => $business->phone ? ($business->phone_country_code ?: '+91') : ($owner?->mobile_country_code ?: '+91'),
        ];
        $prefilled = (! $business->email && $owner?->email) || (! $business->phone && $owner?->mobile);
        $logoUrl = $business->logo_path ? Storage::disk('public')->url($business->logo_path) : null;
        $countryCodes = array_values(array_unique(array_filter([...array_keys(MobileNumber::DIGITS), $prefill['phone_country_code']])));

        return view('admin.business-setup.business-profile', compact('business', 'categories', 'owner', 'address', 'prefill', 'prefilled', 'logoUrl', 'countryCodes'));
    }

    public function updateProfile(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.update');
        $business = DB::table('businesses')->where('id', $c->business_id)->first();
        $address = DB::table('business_addresses')->where('business_id', $c->business_id)->where('is_primary', true)->first();
        $india = DB::table('countries')->where('iso2', 'IN')->value('id');
        $indianAddress = ! $address || (int) $address->country_id === (int) $india;
        // GST numbers are saved in capital letters without spaces, like on the GST certificate.
        $r->merge(['gst_number' => ($gst = strtoupper(preg_replace('/\s+/', '', (string) $r->input('gst_number')))) !== '' ? $gst : null]);
        $cc = (string) $r->input('phone_country_code', $business->phone_country_code ?: '+91');
        $d = $r->validate([
            'name' => ['required', 'string', 'max:190'], 'legal_name' => ['nullable', 'string', 'max:190'], 'website' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone_country_code' => ['nullable', Rule::in(array_filter([...array_keys(MobileNumber::DIGITS), $business->phone_country_code]))],
            'phone' => ['nullable', new MobileNumber($cc, $business->phone)],
            'description' => ['nullable', 'string', 'max:5000'], 'category_id' => ['sometimes', 'required', 'integer', 'exists:business_categories,id'],
            'gst_number' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', Rule::unique('businesses', 'gst_number')->ignore($c->business_id)],
            'line1' => ['nullable', 'required_with:line2,city_name,state_name,postal_code', 'string', 'max:255'], 'line2' => ['nullable', 'string', 'max:255'],
            'city_name' => ['nullable', 'required_with:line1', 'string', 'max:150'], 'state_name' => ['nullable', 'required_with:line1', 'string', 'max:150'],
            'postal_code' => ['nullable', ...($indianAddress ? ['digits:6'] : ['string', 'max:20'])],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], 'remove_logo' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Please enter your brand name.', 'name.max' => 'The brand name is too long. Keep it under 190 letters.',
            'legal_name.max' => 'The legal name is too long. Keep it under 190 letters.', 'website.max' => 'The website address is too long.',
            'email.email' => 'Enter a valid email address, like name@example.com.', 'email.max' => 'The email address is too long.',
            'phone_country_code.in' => 'Choose a country code from the list.',
            'description.max' => 'The description is too long. Keep it under 5,000 letters.',
            'category_id.required' => 'Please choose your business type.', 'category_id.exists' => 'Please choose your business type from the list.',
            'gst_number.regex' => 'Enter a valid 15-character GSTIN, like 27ABCDE1234F1Z5.', 'gst_number.unique' => 'This GSTIN is already used by another business on Dhanode.',
            'line1.required_with' => 'Please add address line 1.', 'line1.max' => 'Address line 1 is too long.', 'line2.max' => 'Address line 2 is too long.',
            'city_name.required_with' => 'Please enter the city.', 'state_name.required_with' => 'Please enter the state.',
            'city_name.max' => 'The city name is too long.', 'state_name.max' => 'The state name is too long.',
            'postal_code.digits' => 'The PIN code has 6 digits.', 'postal_code.max' => 'The postal code is too long.',
            'logo.image' => 'The logo must be a picture.', 'logo.mimes' => 'Upload the logo as a JPG, PNG or WEBP picture.', 'logo.max' => 'The logo is too big. Use a picture under 5 MB.',
            'logo.uploaded' => 'The logo could not be uploaded. Use a picture under 5 MB.',
        ]);
        $website = blank($d['website'] ?? null) ? null : (preg_match('#^https?://#i', $d['website']) ? $d['website'] : 'https://'.$d['website']);
        if ($website && ! filter_var($website, FILTER_VALIDATE_URL)) {
            return back()->withInput()->withErrors(['website' => 'Enter a valid website, like example.com.']);
        }

        $logo = [];
        if ($r->hasFile('logo')) {
            $logo = ['logo_path' => $r->file('logo')->store("businesses/{$business->public_id}/logo", 'public')];
        } elseif ($r->boolean('remove_logo')) {
            $logo = ['logo_path' => null];
        }
        DB::transaction(function () use ($c, $d, $website, $logo, $address, $india) {
            DB::table('businesses')->where('id', $c->business_id)->update(['name' => $d['name'], 'legal_name' => $d['legal_name'] ?? null, 'website_url' => $website,
                'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null, 'phone_country_code' => filled($d['phone'] ?? null) ? ($d['phone_country_code'] ?? '+91') : null,
                'gst_number' => $d['gst_number'] ?? null, 'description' => $d['description'] ?? null, 'updated_at' => now()]
                + (isset($d['category_id']) ? ['category_id' => $d['category_id']] : []) + $logo);
            // The address is the business's main address (the same one as on the Address page). Empty boxes keep the saved address.
            if (filled($d['line1'] ?? null)) {
                $values = ['line1' => $d['line1'], 'line2' => $d['line2'] ?? null, 'city_name' => $d['city_name'], 'state_name' => $d['state_name'], 'postal_code' => $d['postal_code'] ?? null, 'updated_at' => now()];
                $address
                    ? DB::table('business_addresses')->where('id', $address->id)->update($values)
                    : DB::table('business_addresses')->insert($values + ['business_id' => $c->business_id, 'address_type' => 'registered', 'is_primary' => true,
                        'country_id' => $india ?: DB::table('countries')->orderBy('id')->value('id'), 'created_at' => now()]);
            }
        });
        if (array_key_exists('logo_path', $logo) && $business->logo_path && $business->logo_path !== $logo['logo_path']) {
            Storage::disk('public')->delete($business->logo_path);
        }

        return back()->with('success', 'Business details saved.');
    }

    public function showAddress(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.view');
        $address = BillingAccount::billingAddress((int) $c->business_id);

        $countries = DB::table('countries')->orderBy('name')->get(['id', 'name']);

        return view('admin.business-setup.business-address', compact('address', 'countries'));
    }

    public function updateAddress(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'business.update');
        $d = $r->validate(['line1' => ['required', 'string', 'max:255'], 'line2' => ['nullable', 'string', 'max:255'], 'city_name' => ['required', 'string', 'max:150'], 'state_name' => ['required', 'string', 'max:150'], 'country_id' => ['required', 'integer', 'exists:countries,id'], 'postal_code' => ['nullable', 'string', 'max:20']]);
        $address = BillingAccount::billingAddress((int) $c->business_id);
        $values = $d + ['updated_at' => now()];
        if ($address) {
            $sameCountry = (int) $d['country_id'] === (int) $address->country_id;
            $values['city_id'] = $sameCountry && $d['city_name'] === $address->city_name ? $address->city_id : null;
            $values['state_id'] = $sameCountry && $d['state_name'] === ($address->state_name ?? $address->state) ? $address->state_id : null;
            DB::table('business_addresses')->where('id', $address->id)->update($values);
        } else {
            DB::table('business_addresses')->insert($values + [
                'business_id' => $c->business_id, 'address_type' => 'registered', 'is_primary' => true, 'created_at' => now(),
            ]);
        }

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
