<?php

namespace App\Actions\Commerce;

use App\Services\Billing\CreditReservationService;
use App\Services\Commerce\BrandAmbassadorMarketplaceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseBrandAmbassadorAction
{
    public function __construct(
        private readonly CreditReservationService $reservations,
        private readonly BrandAmbassadorMarketplaceService $marketplace,
    ) {}

    public function execute(int $businessId, int $userId, string $ambassadorPublicId, ?string $idempotencyKey = null): array
    {
        return DB::transaction(function () use ($businessId, $userId, $ambassadorPublicId, $idempotencyKey): array {
            $item = DB::table('brand_ambassadors')->where('public_id', $ambassadorPublicId)->lockForUpdate()->first();
            abort_unless($item, 404);
            $subscription = DB::table('brand_ambassador_subscriptions')
                ->where('brand_ambassador_id', $item->id)->where('business_id', $businessId)->lockForUpdate()->first();
            if ($subscription && $subscription->status === 'active' && Carbon::parse($subscription->current_period_end)->isFuture()) {
                return $this->result($item, $subscription, true);
            }
            if ($item->is_exclusive) {
                abort_if($item->status !== 'available' || ($item->purchased_by_business_id && (int) $item->purchased_by_business_id !== $businessId), 409, 'This exclusive ambassador has already been purchased.');
            } else {
                abort_unless($item->status === 'available', 409, 'This ambassador is not currently available.');
            }
            // A face without a monthly price (for example an old record imported with 0) must not be given away free.
            abort_if((int) $item->monthly_credits < 1, 409, 'This AI face cannot be added yet. Its price is not set.');

            // SECURITY FIX (second pass): the payment key is always tied to THIS billing period. Before this, sending
            // the same Idempotency-Key header again after the month ended reused the old (already paid) reservation,
            // so the subscription renewed every month without any credits being charged.
            $period = $subscription ? 'renewal:'.$subscription->id.':'.$subscription->current_period_end : 'initial';
            $key = 'ambassador:'.$businessId.':'.$item->id.':'.$period.($idempotencyKey ? ':'.substr(hash('sha256', $idempotencyKey), 0, 32) : '');
            $reservation = $this->reservations->reserve($businessId, (int) $item->monthly_credits, 'brand_ambassador_subscription', 'brand_ambassador', $item->public_id, $key);
            $transactionId = $this->reservations->consume($reservation->id, (int) $item->monthly_credits, null, $userId, 'brand_ambassador_subscription', 'brand_ambassador', $businessId.':'.$item->public_id.':'.$reservation->id, 'Brand ambassador monthly subscription', ['ambassador_id' => $item->public_id]);
            $values = [
                'public_id' => $subscription?->public_id ?: (string) Str::ulid(),
                'credit_transaction_id' => $transactionId,
                'monthly_credits' => (int) $item->monthly_credits,
                'status' => 'active',
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
                'updated_at' => now(),
            ];
            if ($subscription) {
                DB::table('brand_ambassador_subscriptions')->where('id', $subscription->id)->update($values);
                $subscriptionId = $subscription->id;
            } else {
                $subscriptionId = DB::table('brand_ambassador_subscriptions')->insertGetId($values + ['brand_ambassador_id' => $item->id, 'business_id' => $businessId, 'created_at' => now()]);
            }
            if ($item->is_exclusive) {
                DB::table('brand_ambassadors')->where('id', $item->id)->update(['status' => 'sold', 'purchased_by_business_id' => $businessId, 'purchased_at' => now(), 'updated_at' => now()]);
                $item->status = 'sold';
                $item->purchased_by_business_id = $businessId;
            }
            $this->marketplace->forget();
            $active = DB::table('brand_ambassador_subscriptions')->find($subscriptionId);

            return $this->result($item, $active, false);
        }, 3);
    }

    private function result(object $item, object $subscription, bool $alreadyOwned): array
    {
        return [
            'id' => $item->public_id,
            'owned' => true,
            'already_owned' => $alreadyOwned,
            'is_exclusive' => (bool) $item->is_exclusive,
            'monthly_credits' => (int) $item->monthly_credits,
            'subscription_ends_at' => $subscription->current_period_end,
        ];
    }
}
