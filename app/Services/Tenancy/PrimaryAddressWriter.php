<?php

namespace App\Services\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrimaryAddressWriter
{
    public function save(string $domain, int $id, ?string $address): void
    {
        if (blank($address)) {
            return;
        }
        if (! in_array($domain, ['business', 'branch'], true)) {
            throw new \InvalidArgumentException('Unsupported address domain.');
        }
        $table = $domain === 'business' ? 'business_addresses' : 'branch_addresses';
        $scope = [$domain.'_id' => $id, 'is_primary' => true];
        $existing = DB::table($table)->where($scope)->first();
        // The app's creation flow uses India (+91); retain an existing country.
        $countryId = $existing?->country_id ?? DB::table('countries')->where('iso2', 'IN')->value('id');
        if (! $countryId) {
            throw ValidationException::withMessages(['address' => 'Address country configuration is unavailable. Please contact support.']);
        }
        $values = ['line1' => trim($address), 'country_id' => $countryId, 'updated_at' => now()];
        if ($existing) {
            DB::table($table)->where('id', $existing->id)->update($values);
        } else {
            DB::table($table)->insert(array_merge($scope, $values, ['created_at' => now()], $domain === 'business' ? ['address_type' => 'business'] : []));
        }
    }
}
