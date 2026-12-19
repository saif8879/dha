<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The top bar always names the open page, and the menu keeps that page's item in view. */
class CurrentPagePinnedTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_top_bar_pins_the_name_of_the_open_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Owner', 'email' => Str::ulid().'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $businessId = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'Pinned Page Shop', 'slug' => 'pinned-page-'.Str::lower(Str::random(6)), 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $businessId, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'),
            'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);
        $web = fn () => $this->actingAs($user)->withSession(['active_business_id' => $businessId]);

        // A page with a page header: its title is pinned.
        $page = $web()->get('/admin/whatsapp/whatsapp-accounts')->assertOk()->assertSee('data-current-page', false);
        $this->assertMatchesRegularExpression('/data-current-page[^>]*>.*?<span>WhatsApp Numbers<\/span>/s', $page->getContent());
        // The open menu item sticks inside the menu instead of scrolling away.
        $page->assertSee('.dn-nav-tree .nav-link.active,.offcanvas .dn-nav-tree .nav-link.active { position:sticky;', false);
        $this->assertMatchesRegularExpression('/<a href="\/admin\/whatsapp\/whatsapp-accounts" class="nav-link active"/', $page->getContent());
    }
}
