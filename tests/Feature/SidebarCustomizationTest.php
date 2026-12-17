<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Workspace\BusinessSidebar;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Each person can reorder and hide pages of the business menu; hidden pages wait under "Hidden", below System Settings. */
class SidebarCustomizationTest extends TestCase
{
    use RefreshDatabase;

    private const SAVE = '/admin/authentication/sidebar-preferences';

    private const PAGE = '/admin/leads/lead-list';

    private User $owner;

    private int $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = (int) DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
    }

    public function test_the_standard_menu_has_hidden_right_below_system_settings(): void
    {
        $menu = $this->menu($this->web()->get(self::PAGE)->assertOk());

        $this->assertSame(['dashboard'], array_slice($menu['shown'], 0, 1));
        $this->assertSame([], $menu['hidden']);
        $this->assertSame('system-settings', end($menu['shown']));
        $this->assertTrue($menu['hiddenFollowsSettings']);
        // Both copies (sidebar and mobile menu) can be arranged.
        $this->assertSame(2, substr_count($this->web()->get(self::PAGE)->getContent(), 'data-nav-tree'));
    }

    public function test_the_order_and_hidden_pages_are_kept_after_signing_out_and_in(): void
    {
        $order = $this->standardWith(['customers', 'leads']);
        $this->web()->putJson(self::SAVE, ['order' => $order, 'hidden' => ['meta-ads', 'ai-library']])
            ->assertOk()->assertJsonPath('hidden', ['ai-library', 'meta-ads']);

        $this->post('/admin/authentication/logout');
        $this->assertGuest();

        $menu = $this->menu($this->web()->get(self::PAGE)->assertOk());
        $this->assertLessThan(array_search('leads', $menu['shown']), array_search('customers', $menu['shown']));
        $this->assertNotContains('meta-ads', $menu['shown']);
        $this->assertSame(['ai-library', 'meta-ads'], $menu['hidden']);
        $this->assertTrue($menu['hiddenFollowsSettings']);
    }

    public function test_a_restored_page_comes_back_to_its_saved_place(): void
    {
        // Customers moved to the top of Core Apps, then hidden.
        $order = $this->standardWith(['customers', 'leads']);
        $this->web()->putJson(self::SAVE, ['order' => $order, 'hidden' => ['customers']])->assertOk();
        $this->assertNotContains('customers', $this->menu($this->web()->get(self::PAGE))['shown']);

        $this->web()->putJson(self::SAVE, ['order' => $order, 'hidden' => []])->assertOk();
        $shown = $this->menu($this->web()->get(self::PAGE))['shown'];
        $this->assertSame(['dashboard', 'customers', 'leads'], array_slice($shown, 0, 3));
    }

    public function test_system_settings_can_move_and_hidden_moves_with_it(): void
    {
        $order = array_values(array_diff(BusinessSidebar::keys(), ['system-settings']));
        array_splice($order, array_search('business-profile', $order), 0, ['system-settings']);
        $this->web()->putJson(self::SAVE, ['order' => $order, 'hidden' => ['branches']])->assertOk();

        $menu = $this->menu($this->web()->get(self::PAGE));
        $this->assertSame('business-profile', $menu['shown'][array_search('system-settings', $menu['shown']) + 1]);
        $this->assertTrue($menu['hiddenFollowsSettings']);
        $this->assertSame(['branches'], $menu['hidden']);
    }

    public function test_each_person_has_their_own_menu(): void
    {
        $this->web()->putJson(self::SAVE, ['order' => $this->standardWith(['customers', 'leads']), 'hidden' => ['reports']])->assertOk();

        $manager = User::where('email', 'parity.manager@example.test')->firstOrFail();
        $menu = $this->menu($this->web($manager)->get(self::PAGE)->assertOk());
        $this->assertSame([], $menu['hidden']);
        $this->assertLessThan(array_search('customers', $menu['shown']), array_search('leads', $menu['shown']));
    }

    public function test_arranging_the_menu_never_shows_a_page_the_role_does_not_allow(): void
    {
        $employee = User::where('email', 'parity.employee@example.test')->firstOrFail();
        $order = $this->standardWith(['linkedin', 'brand-ambassadors']);
        $this->web($employee)->putJson(self::SAVE, ['order' => $order, 'hidden' => ['linkedin', 'customers']])->assertOk();

        $page = $this->web($employee)->get(self::PAGE)->assertOk()->assertDontSee('LinkedIn Automation');
        $menu = $this->menu($page);
        $this->assertNotContains('linkedin', $menu['shown']);
        $this->assertSame(['customers'], $menu['hidden']);
        $this->web($employee)->get('/admin/linkedin')->assertForbidden();
    }

    public function test_the_standard_menu_is_stored_as_empty(): void
    {
        $this->web()->putJson(self::SAVE, ['order' => $this->standardWith(['customers', 'leads']), 'hidden' => ['reports']])->assertOk();
        $this->assertNotNull(DB::table('user_ui_preferences')->where('user_id', $this->owner->id)->value('sidebar_layout'));

        // "Reset menu" sends the standard order with nothing hidden.
        $this->web()->putJson(self::SAVE, ['order' => BusinessSidebar::keys(), 'hidden' => []])->assertOk();
        $this->assertNull(DB::table('user_ui_preferences')->where('user_id', $this->owner->id)->value('sidebar_layout'));
        // WhatsApp Broadcast, Instagram, Threads and LinkedIn are not set up in tests, so they stay out of the menu.
        $this->assertSame(array_values(array_diff(BusinessSidebar::keys(), ['bulk-whatsapp', 'instagram', 'threads', 'linkedin'])), $this->menu($this->web()->get(self::PAGE))['shown']);
    }

    public function test_other_display_choices_are_left_alone(): void
    {
        DB::table('user_ui_preferences')->insert(['user_id' => $this->owner->id, 'layout_density' => 'compact', 'sidebar_mode' => 'collapsed', 'theme' => 'dark', 'created_at' => now(), 'updated_at' => now()]);
        $this->web()->putJson(self::SAVE, ['order' => [], 'hidden' => ['reports']])->assertOk();

        $this->assertDatabaseHas('user_ui_preferences', ['user_id' => $this->owner->id, 'layout_density' => 'compact', 'sidebar_mode' => 'collapsed', 'theme' => 'dark']);
        $this->assertSame(1, DB::table('user_ui_preferences')->where('user_id', $this->owner->id)->count());
    }

    public function test_bad_layouts_are_refused(): void
    {
        $this->web()->putJson(self::SAVE, ['order' => ['leads', 'not-a-page'], 'hidden' => []])->assertUnprocessable()->assertJsonValidationErrors('order.1');
        $this->web()->putJson(self::SAVE, ['order' => ['leads', 'leads'], 'hidden' => []])->assertUnprocessable()->assertJsonValidationErrors('order.0');
        $this->web()->putJson(self::SAVE, ['order' => [], 'hidden' => ['system-settings']])->assertUnprocessable()
            ->assertJsonValidationErrors(['hidden.0' => 'Settings always stays in the menu.']);
        $this->web()->putJson(self::SAVE, ['order' => 'leads', 'hidden' => []])->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->web()->putJson(self::SAVE, ['hidden' => []])->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertDatabaseMissing('user_ui_preferences', ['user_id' => $this->owner->id]);
    }

    public function test_signed_out_visitors_cannot_save_a_menu(): void
    {
        $this->putJson(self::SAVE, ['order' => [], 'hidden' => ['reports']])->assertUnauthorized();
        $this->assertSame(0, DB::table('user_ui_preferences')->count());
    }

    private function web(?User $user = null): static
    {
        return $this->actingAs($user ?? $this->owner)->withSession(['active_business_id' => $this->business]);
    }

    /** The standard order with $first placed right before $before. */
    private function standardWith(array $pair): array
    {
        [$first, $before] = $pair;
        $order = array_values(array_diff(BusinessSidebar::keys(), [$first]));
        array_splice($order, array_search($before, $order), 0, [$first]);

        return $order;
    }

    /**
     * The desktop sidebar's pages as the page lists them: shown ones in order, the ones under Hidden in order,
     * and whether "Hidden" comes right after System Settings.
     *
     * @return array{shown: list<string>, hidden: list<string>, hiddenFollowsSettings: bool}
     */
    private function menu(TestResponse $page): array
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML($page->getContent());
        libxml_clear_errors();
        $xpath = new DOMXPath($document);
        $tree = $xpath->query('//div[@data-nav-tree]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $tree, 'The page has no business menu.');

        $shown = $hidden = [];
        foreach ($xpath->query('.//a[@data-nav-key]', $tree) as $link) {
            $underHidden = $xpath->query('ancestor::*[@data-nav-hidden-list]', $link)->length > 0;
            $underHidden ? $hidden[] = $link->getAttribute('data-nav-key') : $shown[] = $link->getAttribute('data-nav-key');
        }
        $next = $xpath->query('.//a[@data-nav-key="system-settings"]/following-sibling::*[1]', $tree)->item(0);

        return ['shown' => $shown, 'hidden' => $hidden, 'hiddenFollowsSettings' => $next instanceof DOMElement && $next->hasAttribute('data-nav-hidden')];
    }
}
