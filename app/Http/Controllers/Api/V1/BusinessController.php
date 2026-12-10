<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\StoreBusinessRequest;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class BusinessController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getBusinesses(Request $request): Response
    {
        return $this->endpoints->execute($request, 20);
    }

    public function createBusinesses(StoreBusinessRequest $request): Response
    {
        $user = $request->user();
        $hasMembership = DB::table('business_user')
            ->where('user_id', $user->id)
            ->where('employment_status', 'active')
            ->exists();
        $isOwner = DB::table('business_user')
            ->join('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.user_id', $user->id)
            ->where('business_user.employment_status', 'active')
            ->where('roles.code', 'business_owner')
            ->exists();

        abort_if(
            $hasMembership && ! $isOwner && $user->platform_role !== 'super_admin',
            403,
            'Only a Business Owner can add a new business.'
        );

        return $this->endpoints->execute($request, 21);
    }

    public function getBusinesses2(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $row = DB::table('businesses')
            ->leftJoin('business_categories', 'business_categories.id', '=', 'businesses.category_id')
            ->leftJoin('languages', 'languages.id', '=', 'businesses.default_language_id')
            ->where('businesses.id', $business->id)
            ->select([
                'businesses.*',
                'business_categories.name as category',
                'business_categories.public_id as category_public_id',
                'languages.code as language_code',
                'languages.name as language_name',
            ])
            ->first();

        $address = DB::table('business_addresses')
            ->leftJoin('countries', 'countries.id', '=', 'business_addresses.country_id')
            ->where('business_addresses.business_id', $business->id)
            ->orderByDesc('business_addresses.is_primary')
            ->first([
                'business_addresses.line1',
                'business_addresses.line2',
                'business_addresses.city_name',
                'business_addresses.state_name',
                'business_addresses.postal_code',
                'countries.name as country_name',
            ]);

        $data = (array) $row;
        $data['logo_url'] = $row->logo_path
            ? Storage::disk('public')->url($row->logo_path)
            : null;
        $data['is_default'] = DB::table('business_user')
            ->where('business_id', $business->id)
            ->where('user_id', $request->user()->id)
            ->value('is_primary') ?? false;
        $data['branch_count'] = DB::table('branches')
            ->where('business_id', $business->id)
            ->whereNull('deleted_at')
            ->count();
        $data['employee_count'] = DB::table('business_user')
            ->where('business_id', $business->id)
            ->where('employment_status', 'active')
            ->count();
        $data['address'] = $address
            ? trim(implode(', ', array_filter([$address->line1, $address->line2])))
            : null;
        $data['city'] = $address?->city_name;
        $data['state'] = $address?->state_name;
        $data['country'] = $address?->country_name;
        $data['postal_code'] = $address?->postal_code;

        return ApiResponse::success($data, 'Business details loaded');
    }

    public function updateBusinesses(Request $request): Response
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 404);

        $website = trim((string) $request->input('website_url', ''));
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $request->merge(['website_url' => 'https://'.preg_replace('#^www\.#i', '', $website)]);
        }
        $gstNumber = strtoupper(trim((string) $request->input('gst_number', '')));
        $request->merge(['gst_number' => $gstNumber !== '' ? $gstNumber : null]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'legal_name' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url:http,https', 'max:500'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'phone_country_code' => ['nullable', 'regex:/^\+[1-9]\d{0,3}$/', 'max:8'],
            'phone' => ['nullable', 'regex:/^[0-9]{8,15}$/', 'max:20'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'category_public_id' => ['required', 'string', 'exists:business_categories,public_id'],
        ]);

        $categoryId = DB::table('business_categories')->where('public_id', $validated['category_public_id'])->value('id');
        if (filled($validated['gst_number'] ?? null)) {
            abort_if(
                DB::table('businesses')->where('gst_number', $validated['gst_number'])
                    ->where('id', '!=', $business->id)->whereNull('deleted_at')->exists(),
                422,
                'GST number is already registered to another business.'
            );
        }
        unset($validated['category_public_id']);
        $validated['category_id'] = $categoryId;
        $validated['updated_at'] = now();

        DB::table('businesses')->where('id', $business->id)->update($validated);

        return $this->getBusinesses2($request);
    }

    public function deleteBusinesses(Request $request): Response
    {
        $business = $request->attributes->get('business');
        abort_unless($business, 404);
        abort_unless(
            (int) $business->owner_user_id === (int) $request->user()->id
                || $request->user()->platform_role === 'super_admin',
            403,
            'Only the business owner can deactivate this business.'
        );

        DB::transaction(function () use ($business): void {
            DB::table('businesses')->where('id', $business->id)->update([
                'status' => 'inactive',
                'updated_at' => now(),
            ]);
            DB::table('business_user')->where('business_id', $business->id)->update([
                'employment_status' => 'inactive',
                'updated_at' => now(),
            ]);
        });

        return ApiResponse::success(null, 'Business deactivated successfully');
    }

    public function createBusinessesLogo(Request $request): Response
    {
        $validated = $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $business = $request->attributes->get('business');
        $path = $validated['logo']->store("businesses/{$business->public_id}/logo", 'public');

        if ($business->logo_path && Storage::disk('public')->exists($business->logo_path)) {
            Storage::disk('public')->delete($business->logo_path);
        }

        DB::table('businesses')->where('id', $business->id)->update([
            'logo_path' => $path,
            'updated_at' => now(),
        ]);

        return ApiResponse::success([
            'logo_path' => $path,
            'logo_url' => Storage::disk('public')->url($path),
        ], 'Business logo updated');
    }

    public function getBusinessesProfileCompletion(Request $request): Response
    {
        return $this->endpoints->execute($request, 26);
    }

    public function updateBusinessesAddress(Request $request): Response
    {
        return $this->endpoints->execute($request, 27);
    }

    public function updateBusinessesSocialLinks(Request $request): Response
    {
        return $this->endpoints->execute($request, 28);
    }

    public function updateBusinessesWorkingHours(Request $request): Response
    {
        return $this->endpoints->execute($request, 29);
    }

    public function getBusinessesSettings(Request $request): Response
    {
        return $this->endpoints->execute($request, 30);
    }

    public function updateBusinessesSettings(Request $request): Response
    {
        return $this->endpoints->execute($request, 31);
    }
}
