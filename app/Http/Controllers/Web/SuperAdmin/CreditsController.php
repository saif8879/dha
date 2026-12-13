<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\ListsPlatformRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class CreditsController extends Controller
{
    use ListsPlatformRecords;

    // 218: Credit Ledger
    public function ledger(): View
    {
        $rows = DB::table('credit_transactions')->leftJoin('businesses', 'businesses.id', '=', 'credit_transactions.business_id')->orderByDesc('credit_transactions.id')
            ->select('credit_transactions.id', 'credit_transactions.created_at', 'businesses.name as business_name', 'credit_transactions.transaction_type', 'credit_transactions.direction', 'credit_transactions.credits', 'credit_transactions.balance_after', 'credit_transactions.description')->paginate(25)
            ->through(function ($row) {
                $row->credits = ($row->direction === 'debit' ? '-' : '+').abs((int) $row->credits);

                return $this->labels($this->dates($row, ['created_at']), ['transaction_type']);
            });

        return $this->platformPage('Credit Ledger', 'Every credit added to or used by a business, newest first.', $rows,
            ['created_at' => 'Date', 'business_name' => 'Business', 'transaction_type' => 'Type', 'credits' => 'Credits', 'balance_after' => 'Balance after', 'description' => 'Details'], $this->links());
    }

    // 219: Credit Reservations
    public function reservations(): View
    {
        $rows = DB::table('credit_reservations')->leftJoin('businesses', 'businesses.id', '=', 'credit_reservations.business_id')->orderByDesc('credit_reservations.id')
            ->select('credit_reservations.id', 'credit_reservations.reserved_at', 'businesses.name as business_name', 'credit_reservations.credits', 'credit_reservations.purpose', 'credit_reservations.status', 'credit_reservations.expires_at')->paginate(25)
            ->through(fn ($row) => $this->labels($this->dates($row, ['reserved_at', 'expires_at']), ['purpose', 'status']));

        return $this->platformPage('Reserved Credits', 'Credits held for work that is not finished.', $rows,
            ['reserved_at' => 'Reserved', 'business_name' => 'Business', 'credits' => 'Credits', 'purpose' => 'For', 'status' => 'Status', 'expires_at' => 'Held until'], $this->links());
    }

    // 220: Credit Rate Cards
    public function rateCards(): View
    {
        $rows = DB::table('credit_rate_cards')->leftJoin('ai_models', 'ai_models.id', '=', 'credit_rate_cards.model_id')->orderBy('credit_rate_cards.feature_code')->orderBy('credit_rate_cards.id')
            ->select('credit_rate_cards.id', 'credit_rate_cards.feature_code', 'ai_models.name as model_name', 'credit_rate_cards.unit_size', 'credit_rate_cards.unit_type', 'credit_rate_cards.credits_per_unit', 'credit_rate_cards.minimum_credits', 'credit_rate_cards.is_active')->paginate(25)
            ->through(function ($row) {
                $row->model_name ??= 'All models';
                $row->unit = trim($row->unit_size.' '.str_replace('_', ' ', (string) $row->unit_type));

                return $this->switches($this->labels($row, ['feature_code']), ['is_active']);
            });

        return $this->platformPage('Credit Prices', 'How many credits each feature costs.', $rows,
            ['feature_code' => 'Feature', 'model_name' => 'Model', 'unit' => 'For every', 'credits_per_unit' => 'Credits', 'minimum_credits' => 'At least', 'is_active' => 'Setting'],
            $this->links() + ['Change image and video prices' => route('platform-admin.generation-control')]);
    }

    private function links(): array
    {
        return ['Balances' => route('platform-admin.credits')];
    }
}
