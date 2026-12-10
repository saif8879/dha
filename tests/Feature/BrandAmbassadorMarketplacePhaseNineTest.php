<?php

namespace Tests\Feature;

use App\Actions\Commerce\PurchaseBrandAmbassadorAction;
use App\Models\User;
use App\Services\Commerce\BrandAmbassadorMarketplaceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BrandAmbassadorMarketplacePhaseNineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_purchase_is_idempotent_and_moves_item_from_available_to_owned(): void
    {
        [$user, $business] = $this->tenant('market-owner@example.test');
        $ambassador = $this->ambassador(false);
        DB::table('credit_wallets')->insert(['business_id' => $business->id, 'balance' => 1000, 'reserved_balance' => 0, 'lifetime_purchased' => 1000, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $action = app(PurchaseBrandAmbassadorAction::class);
        $first = $action->execute($business->id, $user->id, $ambassador->public_id, 'checkout-1');
        $second = $action->execute($business->id, $user->id, $ambassador->public_id, 'checkout-1');

        $this->assertFalse($first['already_owned']);
        $this->assertTrue($second['already_owned']);
        $this->assertSame(1, DB::table('brand_ambassador_subscriptions')->where('business_id', $business->id)->where('brand_ambassador_id', $ambassador->id)->count());
        $this->assertSame(1, DB::table('credit_transactions')->where('business_id', $business->id)->where('transaction_type', 'brand_ambassador_subscription')->count());
        $this->assertSame(900, (int) DB::table('credit_wallets')->where('business_id', $business->id)->value('balance'));
        $inventory = app(BrandAmbassadorMarketplaceService::class)->forBusiness($business->id);
        $this->assertCount(0, $inventory['available']);
        $this->assertSame($ambassador->public_id, $inventory['owned'][0]['id']);
    }

    public function test_exclusive_ambassador_cannot_be_oversold_to_another_business(): void
    {
        [$ownerA, $businessA] = $this->tenant('exclusive-a@example.test');
        [$ownerB, $businessB] = $this->tenant('exclusive-b@example.test');
        foreach ([$businessA, $businessB] as $business) {
            DB::table('credit_wallets')->insert(['business_id' => $business->id, 'balance' => 1000, 'reserved_balance' => 0, 'lifetime_purchased' => 1000, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        $ambassador = $this->ambassador(true);
        app(PurchaseBrandAmbassadorAction::class)->execute($businessA->id, $ownerA->id, $ambassador->public_id, 'exclusive-a');

        $this->expectException(HttpException::class);
        try {
            app(PurchaseBrandAmbassadorAction::class)->execute($businessB->id, $ownerB->id, $ambassador->public_id, 'exclusive-b');
        } finally {
            $this->assertSame(1, DB::table('brand_ambassador_subscriptions')->where('brand_ambassador_id', $ambassador->id)->count());
            $this->assertSame(1000, (int) DB::table('credit_wallets')->where('business_id', $businessB->id)->value('balance'));
        }
    }

    public function test_web_listing_has_no_purchase_action_and_detail_requires_confirmation(): void
    {
        [$user, $business] = $this->tenant('market-web@example.test');
        $ambassador = $this->ambassador(false);
        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->get('/admin/ai-content/brand-ambassadors')->assertOk()->assertSee($ambassador->name)->assertDontSee('Confirm purchase');
        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->get('/admin/ai-content/brand-ambassadors/'.$ambassador->public_id)->assertOk()->assertSee('Confirm purchase')->assertSee('Type');
    }

    public function test_unowned_ambassador_is_rejected_at_image_generation_boundary(): void
    {
        [$user, $business] = $this->tenant('market-generation@example.test');
        $ambassador = $this->ambassador(false);
        $this->actingAs($user)->withSession(['active_business_id' => $business->id])
            ->postJson('/admin/ai-content/image-generation/jobs', ['prompt' => 'Campaign portrait', 'aspect_ratio' => '1:1', 'style' => 'editorial', 'model_id' => 1, 'use_brand_ambassador' => true, 'brand_ambassador_id' => $ambassador->public_id])
            ->assertStatus(422)->assertSee('not owned or its license has expired');
    }

    private function ambassador(bool $exclusive): object
    {
        $id = DB::table('brand_ambassadors')->insertGetId(['public_id' => (string) Str::ulid(), 'name' => $exclusive ? 'Exclusive Ava' : 'Ava Studio', 'tagline' => 'Campaign-ready talent', 'industry' => 'Lifestyle', 'description' => 'Premium ambassador profile.', 'appearance_prompt' => 'Preserve exact identity.', 'image_url' => 'https://example.test/ava.jpg', 'video_url' => 'https://example.test/ava.mp4', 'video_mime_type' => 'video/mp4', 'video_size_bytes' => 1000, 'monthly_credits' => 100, 'is_exclusive' => $exclusive, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
        app(BrandAmbassadorMarketplaceService::class)->forget();

        return DB::table('brand_ambassadors')->find($id);
    }

    private function tenant(string $email): array
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Marketplace Owner', 'email' => $email, 'platform_role' => 'user', 'status' => 'active', 'timezone' => 'Asia/Kolkata']);
        $id = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Marketplace '.Str::random(5), 'slug' => 'market-'.Str::lower(Str::random(8)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $id, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return [$user, DB::table('businesses')->find($id)];
    }
}
