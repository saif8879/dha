<?php

namespace App\Services\Billing;

use InvalidArgumentException;

/**
 * The Monthly Bundle price list (config/monthly-bundle.json, v1.1 of 15 Dec 2026).
 *
 * Money is kept in minor units (paise, cents). Credits are kept in wallet units: one unit is 0.01 credit,
 * so a rupee buys 100 units and a dollar buys 8,000 units. Whole numbers everywhere, so nothing is lost to rounding.
 */
final class MonthlyBundle
{
    public const CURRENCIES = ['INR', 'USD'];

    public const UNITS_PER_CREDIT = 100;

    /** Plan limits that are counted for the whole account. */
    public const RESOURCES = ['users', 'whatsapp_numbers', 'businesses', 'branches', 'customer_records'];

    private static ?array $data = null;

    public static function data(): array
    {
        return self::$data ??= self::load();
    }

    /** For tests that change the file. */
    public static function forget(): void
    {
        self::$data = null;
    }

    public static function version(): string
    {
        return (string) self::data()['version'];
    }

    /** @return array<int, array<string, mixed>> */
    public static function packages(): array
    {
        return self::data()['packages'];
    }

    /** @return array<int, string> Launch, Grow and Scale. */
    public static function checkoutCodes(): array
    {
        return array_values(array_map(fn (array $p) => $p['code'], array_filter(self::packages(), fn (array $p) => $p['self_checkout'])));
    }

    public static function has(?string $code): bool
    {
        return $code !== null && self::find($code) !== null;
    }

    public static function package(string $code): array
    {
        return self::find($code) ?? throw new InvalidArgumentException("Unknown package [$code].");
    }

    public static function name(string $code): string
    {
        return self::find($code)['name'] ?? ucfirst($code);
    }

    public static function isCustomQuote(string $code): bool
    {
        return (bool) (self::package($code)['custom_quote'] ?? false);
    }

    public static function price(string $code, string $currency): int
    {
        $price = self::package($code)['price_minor']['INR'] ?? null;
        if ($price === null) {
            throw new InvalidArgumentException("The {$code} package has no published price. It is sold by custom quote.");
        }

        return self::currency($currency) === 'USD' ? self::usdFromInr($price) : $price;
    }

    public static function includedUnits(string $code): int
    {
        $credits = self::package($code)['included_credits'] ?? null;

        return $credits === null ? 0 : self::creditsToUnits((string) $credits);
    }

    /** @return array<string, int>|null Null for a custom quote. */
    public static function limits(string $code): ?array
    {
        return self::package($code)['limits'] ?? null;
    }

    public static function limit(string $code, string $resource): ?int
    {
        $limits = self::limits($code);

        return $limits === null ? null : (int) $limits[$resource];
    }

    /** Users, WhatsApp numbers and branches can be bought on top of the package. Businesses and records go to review. */
    public static function isAddOn(string $resource): bool
    {
        return array_key_exists($resource, self::data()['add_ons']);
    }

    /** @return array<string, array{name: string, price_minor: array<string, int>}> */
    public static function addOns(): array
    {
        return self::data()['add_ons'];
    }

    public static function addOnPrice(string $resource, string $currency): int
    {
        $addOn = self::data()['add_ons'][$resource] ?? throw new InvalidArgumentException("No add-on for [$resource].");

        $price = $addOn['price_minor']['INR'];

        return self::currency($currency) === 'USD' ? self::usdFromInr($price) : $price;
    }

    public static function growExampleAddOns(string $currency): int
    {
        return 2 * self::addOnPrice('users', $currency)
            + self::addOnPrice('whatsapp_numbers', $currency)
            + self::addOnPrice('branches', $currency);
    }

    /** Usage rate in wallet units: an AI reply is 25 units (0.25 credit), an AI image is 800 units (8 credits). */
    public static function rateUnits(string $service): int
    {
        $rate = self::data()['usage_rates'][$service] ?? throw new InvalidArgumentException("No usage rate for [$service].");

        return self::creditsToUnits((string) $rate['credits']);
    }

    /** @return array<string, array{name: string, credits: string}> */
    public static function usageRates(): array
    {
        return self::data()['usage_rates'];
    }

    public static function trialDays(): int
    {
        return (int) self::data()['trial']['days'];
    }

    public static function trialUnits(): int
    {
        return self::creditsToUnits((string) self::data()['trial']['credits']);
    }

    /** @return array<int, int> */
    public static function alertPercents(): array
    {
        return array_map('intval', self::data()['allowance_alert_percents']);
    }

    /** Wallet units bought by one minor unit: 1 unit per paisa, 80 units per cent. */
    public static function unitsPerMinor(string $currency): int
    {
        return self::creditsToUnits((string) self::data()['currencies'][self::currency($currency)]['credits_per_unit']) / 100;
    }

    /** Wallet units for a top-up: ₹100 adds 100 credits, $1 adds 80 credits. */
    public static function unitsForPayment(int $minor, string $currency): int
    {
        return $minor * self::unitsPerMinor($currency);
    }

    /**
     * The smallest payment that covers a shortfall. Only the gap is rounded up, to the paisa or the cent.
     * A gap of 25 units costs ₹0.25 or $0.01; the dollar buys 80 units, so 55 stay in the wallet.
     */
    public static function topUpForGap(int $gapUnits, string $currency): int
    {
        if ($gapUnits <= 0) {
            return 0;
        }
        $per = self::unitsPerMinor($currency);

        return intdiv($gapUnits + $per - 1, $per);
    }

    /** Converts INR catalog prices with the reference rate, published markup and whole-dollar rounding. */
    public static function usdFromInr(int $inrMinor): int
    {
        $rule = self::data()['usd_rule'];
        // Whole numbers only: dollars = ceil(inr * (100 + markup) / (100 * rate)).
        $numerator = $inrMinor * (100 + (int) $rule['markup_percent']) * ExchangeRate::SCALE;
        $denominator = 100 * 100 * app(ExchangeRate::class)->inrPerUsd();

        return intdiv($numerator + $denominator - 1, $denominator) * 100;
    }

    public static function symbol(string $currency): string
    {
        return (string) self::data()['currencies'][self::currency($currency)]['symbol'];
    }

    public static function currency(?string $currency): string
    {
        $currency = strtoupper((string) $currency);
        if (! in_array($currency, self::CURRENCIES, true)) {
            throw new InvalidArgumentException("Unsupported currency [$currency].");
        }

        return $currency;
    }

    public static function creditsToUnits(string $credits): int
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', trim($credits), $m)) {
            throw new InvalidArgumentException("Credits must be a number with at most two decimals, [$credits] given.");
        }

        return (int) $m[1] * self::UNITS_PER_CREDIT + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /** 145925 units -> "1,459.25". Rupee amounts and records use Indian digit groups (1,00,000). */
    public static function credits(int $units, bool $alwaysDecimals = true): string
    {
        $sign = $units < 0 ? '-' : '';
        $units = abs($units);
        $whole = self::group(intdiv($units, self::UNITS_PER_CREDIT), true);
        $cents = $units % self::UNITS_PER_CREDIT;

        return $sign.$whole.($alwaysDecimals || $cents ? '.'.str_pad((string) $cents, 2, '0', STR_PAD_LEFT) : '');
    }

    /** ₹2,499 / $30 / ₹5,999.25 / $72.01 — decimals only when there are paise or cents. */
    public static function money(int $minor, string $currency): string
    {
        $currency = self::currency($currency);
        $sign = $minor < 0 ? '-' : '';
        $minor = abs($minor);
        $whole = self::group(intdiv($minor, 100), $currency === 'INR');
        $fraction = $minor % 100 ? '.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT) : '';

        return $sign.self::symbol($currency).$whole.$fraction;
    }

    /** A booked amount is displayed in the currency recorded on the transaction. */
    public static function recordedMoney(int $minor, string $currency): string
    {
        $currency = strtoupper($currency);

        return in_array($currency, self::CURRENCIES, true)
            ? self::money($minor, $currency)
            : $currency.' '.number_format($minor / 100, 2);
    }

    /** 100000 -> "1,00,000" in Indian groups, "100,000" otherwise. */
    public static function count(int $number, bool $indian = true): string
    {
        return self::group($number, $indian);
    }

    public static function label(string $group, string $key): string
    {
        return (string) (self::data()['labels'][$group][$key] ?? ucfirst(str_replace('_', ' ', $key)));
    }

    /** @return array<int, string> */
    public static function includedEverywhere(): array
    {
        return self::data()['included_in_all_packages'];
    }

    private static function group(int $number, bool $indian): string
    {
        $digits = (string) $number;
        if (! $indian || strlen($digits) <= 3) {
            return number_format($number);
        }
        $rest = substr($digits, 0, -3);
        $pairs = str_split(strlen($rest) % 2 ? '0'.$rest : $rest, 2);
        $pairs[0] = ltrim($pairs[0], '0');

        return implode(',', $pairs).','.substr($digits, -3);
    }

    private static function find(string $code): ?array
    {
        foreach (self::packages() as $package) {
            if ($package['code'] === $code) {
                return $package;
            }
        }

        return null;
    }

    private static function load(): array
    {
        $data = json_decode((string) file_get_contents(config_path('monthly-bundle.json')), true, 32, JSON_THROW_ON_ERROR);
        foreach (['version', 'currencies', 'usd_rule', 'trial', 'usage_rates', 'packages', 'add_ons'] as $key) {
            if (! array_key_exists($key, $data)) {
                throw new InvalidArgumentException("monthly-bundle.json has no [$key].");
            }
        }

        return $data;
    }
}
