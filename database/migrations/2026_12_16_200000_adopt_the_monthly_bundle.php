<?php

use App\Services\Billing\PlanCatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Monthly Bundle v1.1 (15 Dec 2026): Launch, Grow, Scale and Empire, one subscription and one wallet per account,
 * credits counted to 0.01 (one wallet unit), included credits kept apart from bought credits.
 *
 * Decided with the owner on 16 Dec 2026:
 * - Starter becomes Launch, Professional (growth) becomes Grow and Business becomes Scale now. Paid dates stay; the
 *   new price applies from the next renewal.
 * - Every customer keeps the same number of credits, as bought credits that never expire.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->bigInteger('price_usd_minor')->nullable()->after('currency');
        });
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->char('currency', 3)->nullable()->after('plan_id');
            $table->json('add_ons')->nullable()->after('auto_renew');
        });
        Schema::table('credit_wallets', function (Blueprint $table) {
            $table->bigInteger('included_units')->default(0);
            $table->bigInteger('purchased_units')->default(0);
            $table->bigInteger('reserved_units')->default(0);
            $table->bigInteger('allowance_units')->default(0);
            $table->string('cycle_key', 80)->nullable();
            $table->unsignedSmallInteger('alerted_percent')->default(0);
        });
        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->bigInteger('units')->nullable();
            $table->bigInteger('included_change')->default(0);
            $table->bigInteger('purchased_change')->default(0);
            $table->bigInteger('included_after')->nullable();
            $table->bigInteger('purchased_after')->nullable();
            $table->string('cycle_key', 80)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->bigInteger('rate_units')->nullable();
        });
        Schema::table('credit_reservations', function (Blueprint $table) {
            $table->bigInteger('units')->nullable();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->json('line_items')->nullable();
        });
        Schema::create('account_limit_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_user_id');
            $table->unsignedBigInteger('business_id');
            $table->string('resource', 40);
            $table->bigInteger('limit_value');
            $table->bigInteger('usage_value');
            $table->string('status', 20)->default('open');
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['owner_user_id', 'resource'], 'uq_account_limit_reviews_owner_resource');
            $table->index(['status', 'last_seen_at'], 'idx_account_limit_reviews_status');
        });

        // The same plan rows get the new names, so every subscription keeps its paid dates.
        foreach (['starter' => 'launch', 'growth' => 'grow', 'business' => 'scale'] as $old => $new) {
            if (! DB::table('plans')->where('code', $new)->exists()) {
                DB::table('plans')->where('code', $old)->update(['code' => $new, 'updated_at' => now()]);
            }
        }
        app(PlanCatalogService::class)->syncFromBundle(true);
        DB::table('subscriptions')->whereNull('currency')->update(['currency' => 'INR']);

        // Customers keep the same number of credits, as bought credits.
        DB::table('credit_wallets')->update([
            'purchased_units' => DB::raw('balance * 100'), 'reserved_units' => DB::raw('reserved_balance * 100'), 'included_units' => 0,
        ]);
        DB::table('credit_reservations')->whereNull('units')->update(['units' => DB::raw('credits * 100')]);
        $this->moveCreditsToOneWalletPerAccount();

        // ₹1 = 1 credit: top-ups replace the old packs. The old packs stay for the orders that used them.
        DB::table('credit_packs')->whereIn('code', ['starter', 'growth', 'scale'])->update(['is_active' => false, 'is_featured' => false, 'updated_at' => now()]);
        foreach ([['topup_500', 'Top up ₹500', 500, false], ['topup_1000', 'Top up ₹1,000', 1000, true], ['topup_2500', 'Top up ₹2,500', 2500, false]] as $i => [$code, $name, $credits, $featured]) {
            DB::table('credit_packs')->updateOrInsert(['code' => $code], [
                'public_id' => (string) Str::ulid(), 'name' => $name, 'credits' => $credits, 'price_minor' => $credits * 100, 'currency' => 'INR',
                'is_active' => true, 'is_featured' => $featured, 'sort_order' => 10 + $i, 'metadata' => json_encode(['top_up' => true]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // A standard AI image (1,024 px) is 8 credits. The admin page (Generation control) edits the same price per model,
        // so each model keeps one rate row and its settings show the same number.
        DB::table('credit_rate_cards')->where('feature_code', 'ai_image_generation')->where('is_active', '1')
            ->update(['credits_per_unit' => 8, 'minimum_credits' => 8, 'effective_from' => now(), 'updated_at' => now()]);
        DB::table('ai_models')->where('model_type', 'image')->get(['id', 'settings'])->each(function ($model): void {
            $settings = json_decode((string) $model->settings, true) ?: [];
            $settings['credits'] = 8;
            DB::table('ai_models')->where('id', $model->id)->update(['settings' => json_encode($settings), 'updated_at' => now()]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_limit_reviews');
        foreach (['launch' => 'starter', 'grow' => 'growth', 'scale' => 'business'] as $new => $old) {
            DB::table('plans')->where('code', $new)->update(['code' => $old]);
        }
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('line_items'));
        Schema::table('credit_reservations', fn (Blueprint $table) => $table->dropColumn('units'));
        Schema::table('credit_transactions', fn (Blueprint $table) => $table->dropColumn(['units', 'included_change', 'purchased_change', 'included_after', 'purchased_after', 'cycle_key', 'quantity', 'rate_units']));
        Schema::table('credit_wallets', fn (Blueprint $table) => $table->dropColumn(['included_units', 'purchased_units', 'reserved_units', 'allowance_units', 'cycle_key', 'alerted_percent']));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn(['currency', 'add_ons']));
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('price_usd_minor'));
    }

    /**
     * One wallet per account: credits that are not held by a running job move to the wallet of the account's main
     * business. Both sides are written to the ledger, so the move can be traced.
     */
    private function moveCreditsToOneWalletPerAccount(): void
    {
        $owners = DB::table('businesses')->whereNull('deleted_at')->groupBy('owner_user_id')->havingRaw('count(*) > 1')->pluck('owner_user_id');
        foreach ($owners as $owner) {
            $ids = DB::table('businesses')->where('owner_user_id', $owner)->whereNull('deleted_at')->orderBy('id')->pluck('id');
            $anchor = (int) (DB::table('subscriptions')->whereIn('business_id', $ids)->orderByRaw("case when status in ('active','trialing','trial') then 0 else 1 end")->orderByDesc('id')->value('business_id') ?: $ids->first());
            $target = DB::table('credit_wallets')->where('business_id', $anchor)->first();
            if (! $target) {
                DB::table('credit_wallets')->insert(['business_id' => $anchor, 'balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
                $target = DB::table('credit_wallets')->where('business_id', $anchor)->first();
            }
            foreach (DB::table('credit_wallets')->whereIn('business_id', $ids)->where('business_id', '!=', $anchor)->get() as $wallet) {
                $units = max(0, (int) $wallet->purchased_units - (int) $wallet->reserved_units);
                if ($units < 1) {
                    continue;
                }
                $target = DB::table('credit_wallets')->where('id', $target->id)->first();
                $leftAfter = (int) $wallet->purchased_units - $units;
                $targetAfter = (int) $target->purchased_units + $units;
                DB::table('credit_wallets')->where('id', $wallet->id)->update(['purchased_units' => $leftAfter, 'balance' => intdiv($leftAfter, 100), 'version' => $wallet->version + 1, 'updated_at' => now()]);
                DB::table('credit_wallets')->where('id', $target->id)->update(['purchased_units' => $targetAfter, 'balance' => intdiv($targetAfter + (int) $target->included_units, 100), 'version' => $target->version + 1, 'updated_at' => now()]);
                foreach ([[$wallet, 'debit', -$units, $leftAfter, $anchor], [$target, 'credit', $units, $targetAfter, $wallet->business_id]] as [$row, $direction, $change, $after, $other]) {
                    DB::table('credit_transactions')->insert([
                        'public_id' => (string) Str::ulid(), 'business_id' => $row->business_id, 'wallet_id' => $row->id, 'transaction_type' => 'account_transfer',
                        'direction' => $direction, 'credits' => intdiv($units, 100), 'balance_before' => intdiv($after - $change, 100), 'balance_after' => intdiv($after, 100),
                        'reference_type' => 'business', 'reference_id' => (string) $other, 'idempotency_key' => 'account-transfer:'.$row->id.':'.$direction.':2026-12-16',
                        'description' => 'Moved to the account wallet (Monthly Bundle)', 'created_by' => null, 'metadata' => json_encode(['owner_user_id' => $owner]),
                        'created_at' => now(), 'units' => $units, 'purchased_change' => $change, 'purchased_after' => $after, 'included_change' => 0,
                    ]);
                }
            }
        }
    }
};
