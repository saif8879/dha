<?php

namespace App\Services\Billing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class VisitorCurrency
{
    public function for(Request $request): string
    {
        $country = $request->attributes->get('trusted_ip_country');
        if (! $this->validCountry($country)) {
            $ip = $request->ip();
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                return 'USD';
            }

            $key = 'billing:country:'.hash_hmac('sha256', $ip, (string) config('app.key'));
            $country = Cache::get($key);
            if ($country === null) {
                $country = $this->lookup($ip);
                Cache::put($key, $country ?? 'unknown', $country === null ? now()->addMinutes(5) : now()->addDay());
            }
        }

        return $country === 'IN' ? 'INR' : 'USD';
    }

    private function lookup(string $ip): ?string
    {
        try {
            $response = Http::withoutRedirecting()->connectTimeout(1)->timeout(2)
                ->get('https://ipapi.co/'.rawurlencode($ip).'/country/');
        } catch (ConnectionException) {
            return null;
        }

        $country = trim($response->body());

        return $response->successful() && $this->validCountry($country) ? $country : null;
    }

    private function validCountry(mixed $country): bool
    {
        return is_string($country) && preg_match('/^[A-Z]{2}$/D', $country) && $country !== 'XX';
    }
}
