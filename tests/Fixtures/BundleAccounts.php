<?php

namespace Tests\Fixtures;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Builds owners, businesses and Monthly Bundle subscriptions for billing tests. Needs the DatabaseSeeder data. */
trait BundleAccounts
{
    protected function bundleUser(string $name = 'Bundle Owner'): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => $name, 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
    }

    protected function bundleBusiness(User $owner, string $name = 'Bundle Business'): int
    {
        $id = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => $name, 'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $id, 'user_id' => $owner->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** Puts the business on a package for one month from $start (default now). */
    protected function bundleSubscribe(int $businessId, string $code, string $currency = 'INR', ?Carbon $start = null, array $addOns = [], array $metadata = []): int
    {
        $start ??= now();

        return DB::table('subscriptions')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'plan_id' => DB::table('plans')->where('code', $code)->value('id'),
            'currency' => $currency, 'provider' => 'test', 'status' => 'active', 'starts_at' => $start, 'current_period_start' => $start,
            'current_period_end' => $code === 'trial' ? $start->copy()->addDays(14) : $start->copy()->addMonth(), 'auto_renew' => false,
            'add_ons' => $addOns ? json_encode($addOns) : null, 'metadata' => $metadata ? json_encode($metadata) : null, 'created_at' => now(), 'updated_at' => now()]);
    }
}
