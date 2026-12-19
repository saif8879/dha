<?php

namespace App\Services\Billing;

use Illuminate\Http\Request;

/**
 * Where a business is billed decides how it pays: a business in India pays in rupees with 18% GST,
 * a business outside India pays in US dollars without Indian GST.
 *
 * The billing country is the country of the business's billing address. A business without an address but with a
 * GSTIN is in India. Only when neither is known does the country the person is browsing from decide.
 */
final class BillingCountry
{
    public function __construct(private readonly VisitorCurrency $visitor) {}

    /** The ISO country code the business is billed in, or null when it has no billing address and no GSTIN. */
    public static function of(int $businessId): ?string
    {
        $address = BillingAccount::billingAddress($businessId);
        if ($address) {
            return strtoupper((string) $address->iso2);
        }

        return PackageGst::gstinState($businessId) !== null ? 'IN' : null;
    }

    public static function currencyFor(string $country): string
    {
        return strtoupper($country) === 'IN' ? 'INR' : 'USD';
    }

    /** The currency every price, checkout and payment for this business uses. */
    public function currency(Request $request, int $businessId): string
    {
        $country = self::of($businessId);

        return $country === null ? $this->visitor->for($request) : self::currencyFor($country);
    }
}
