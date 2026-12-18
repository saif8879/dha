<?php

namespace App\Services\Billing;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PackageGst
{
    private const STATES = [
        '01' => 'Jammu and Kashmir', '02' => 'Himachal Pradesh', '03' => 'Punjab', '04' => 'Chandigarh',
        '05' => 'Uttarakhand', '06' => 'Haryana', '07' => 'Delhi', '08' => 'Rajasthan', '09' => 'Uttar Pradesh',
        '10' => 'Bihar', '11' => 'Sikkim', '12' => 'Arunachal Pradesh', '13' => 'Nagaland', '14' => 'Manipur',
        '15' => 'Mizoram', '16' => 'Tripura', '17' => 'Meghalaya', '18' => 'Assam', '19' => 'West Bengal',
        '20' => 'Jharkhand', '21' => 'Odisha', '22' => 'Chhattisgarh', '23' => 'Madhya Pradesh', '24' => 'Gujarat',
        '25' => 'Daman and Diu', '26' => 'Dadra and Nagar Haveli and Daman and Diu', '27' => 'Maharashtra',
        '28' => 'Andhra Pradesh (old)', '29' => 'Karnataka', '30' => 'Goa', '31' => 'Lakshadweep', '32' => 'Kerala',
        '33' => 'Tamil Nadu', '34' => 'Puducherry', '35' => 'Andaman and Nicobar Islands', '36' => 'Telangana',
        '37' => 'Andhra Pradesh', '38' => 'Ladakh',
    ];

    /** The tax amounts saved with the order, in paise or cents. */
    public function lines(int $businessId, string $currency, int $taxable): array
    {
        $supplier = (string) config('billing.package_gst.supplier_state');
        if (! isset(self::STATES[$supplier])) {
            throw new \LogicException('Invalid billing GST supplier state code.');
        }
        $state = $this->placeOfSupply($businessId, $currency, $supplier);
        if ($state === null) {
            return [];
        }

        $localTax = in_array($state, ['04', '25', '26', '31', '35', '38'], true) ? 'UTGST' : 'SGST';
        $rates = $state === $supplier
            ? ['CGST' => 900, $localTax => 900]
            : ['IGST' => 1800];
        $lines = [];
        foreach ($rates as $name => $rate) {
            $lines[] = ['type' => 'tax', 'name' => $name.' ('.($rate / 100).'%)',
                'amount_minor' => intdiv($taxable * $rate + 5000, 10000), 'place_of_supply' => self::STATES[$state]];
        }

        return $lines;
    }

    private function placeOfSupply(int $businessId, string $currency, string $supplier): ?string
    {
        $gstin = strtoupper(trim((string) DB::table('businesses')->where('id', $businessId)->value('gst_number')));
        $state = substr($gstin, 0, 2);
        if (preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/D', $gstin) && isset(self::STATES[$state])) {
            return $state;
        }

        $address = DB::table('business_addresses as address')->join('countries', 'countries.id', '=', 'address.country_id')
            ->leftJoin('states', 'states.id', '=', 'address.state_id')->where('address.business_id', $businessId)
            ->orderByRaw("CASE WHEN address.address_type = 'billing' THEN 0 ELSE 1 END")->orderByDesc('address.is_primary')->orderBy('address.id')
            ->first(['countries.iso2', 'states.name as state', 'address.state_name']);
        if ($address && $address->iso2 !== 'IN') {
            return null;
        }
        if ($address) {
            $name = Str::slug(str_replace('&', 'and', $address->state ?: ($address->state_name ?? '')));
            $state = match ($name) {
                'orissa' => '21', 'pondicherry' => '34', 'nct-of-delhi', 'new-delhi' => '07',
                'uttaranchal' => '05', 'andaman-and-nicobar' => '35', 'chattisgarh' => '22',
                'dadra-and-nagar-haveli', 'daman-and-diu' => '26',
                default => array_search($name, array_map(Str::slug(...), self::STATES), true),
            };
            if ($state === false && $name !== '') {
                throw ValidationException::withMessages(['billing_address' => 'Update the state in your business billing address before paying.']);
            }

            return $state === false ? $supplier : (string) $state;
        }

        return $currency === 'INR' ? $supplier : null;
    }
}
