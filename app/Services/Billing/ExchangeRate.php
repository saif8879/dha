<?php

namespace App\Services\Billing;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

#[Scoped]
final class ExchangeRate
{
    public const SCALE = 10000;

    private const KEY = 'billing:ecb:inr-per-usd';

    private ?int $rate = null;

    public function inrPerUsd(): int
    {
        return $this->rate ??= (int) Cache::get(self::KEY, MonthlyBundle::data()['usd_rule']['inr_per_usd'] * self::SCALE);
    }

    public function refresh(): bool
    {
        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8)
                ->get('https://api.frankfurter.dev/v2/providers/ecb/rates', ['base' => 'EUR', 'quotes' => 'INR,USD']);
        } catch (ConnectionException) {
            return false;
        }

        if (! $response->successful() || ! is_array($response->json())) {
            return false;
        }
        $rates = collect($response->json())->keyBy('quote');
        $inr = $rates->get('INR');
        $usd = $rates->get('USD');
        $date = $inr['date'] ?? '';
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            || $date < now()->subWeek()->toDateString() || $date > now()->toDateString()
            || ($inr['base'] ?? null) !== 'EUR' || ($usd['base'] ?? null) !== 'EUR'
            || $date !== ($usd['date'] ?? null) || ! is_numeric($inr['rate'] ?? null)
            || ! is_numeric($usd['rate'] ?? null) || $inr['rate'] <= 0 || $usd['rate'] <= 0) {
            return false;
        }

        $rate = (int) round($inr['rate'] / $usd['rate'] * self::SCALE);
        if ($rate <= 0) {
            return false;
        }

        Cache::put(self::KEY, $rate, now()->addWeeks(2));
        $this->rate = $rate;

        return true;
    }
}
