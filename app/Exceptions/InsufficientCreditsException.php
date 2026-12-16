<?php

namespace App\Exceptions;

use App\Services\Billing\MonthlyBundle;
use App\Support\ApiResponse;
use RuntimeException;

class InsufficientCreditsException extends RuntimeException
{
    /** Exact amounts in wallet units (0.01 credit). */
    public int $availableUnits;

    public int $requiredUnits;

    public function __construct(public readonly int $balance, public readonly int $required, ?int $availableUnits = null, ?int $requiredUnits = null)
    {
        $this->availableUnits = $availableUnits ?? $balance * 100;
        $this->requiredUnits = $requiredUnits ?? $required * 100;
        parent::__construct('You have low credits. Please add credits.');
    }

    /** From exact wallet units. The whole-credit numbers stay for older screens and the app. */
    public static function units(int $available, int $required): self
    {
        return new self(intdiv($available, 100), intdiv($required + 99, 100), $available, $required);
    }

    /** Units still missing for this action. */
    public function gapUnits(): int
    {
        return max(0, $this->requiredUnits - $this->availableUnits);
    }

    public function render()
    {
        $request = request();
        // A form in the business panel goes to the wallet, which shows the top-up that covers the gap.
        if (! $request->expectsJson() && ! $request->is('api/*') && $request->isMethod('post') && session()->has('active_business_id')) {
            return redirect()->route('admin.billing-credits.credit-wallet')->with('credit_shortfall_units', $this->gapUnits())
                ->with('error', 'You need '.MonthlyBundle::credits($this->gapUnits()).' more credits for this. Please top up the wallet.');
        }

        return ApiResponse::error($this->getMessage(), 'LOW_CREDITS', 402, [
            'balance' => $this->balance,
            'required_credits' => $this->required,
            'balance_credits' => MonthlyBundle::credits($this->availableUnits),
            'required_credits_exact' => MonthlyBundle::credits($this->requiredUnits),
            'shortfall_credits' => MonthlyBundle::credits($this->gapUnits()),
        ]);
    }
}
