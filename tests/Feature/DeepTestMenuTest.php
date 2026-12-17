<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Deep test report (17 Dec 2026), the business menu: plain names (Appendix A), the same menu on every page
 * (DN-16), the right page highlighted (DN-25, DN-46, DN-51, DN-54), page search beyond menu names (DN-53),
 * and connections that are not set up kept out of the menu (DN-35).
 */
class DeepTestMenuTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = (int) DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
    }

    public function test_the_menu_uses_the_plain_names(): void
    {
        $page = $this->web()->get('/admin/leads/lead-list')->assertOk();
        $labels = $this->labels($page);

        foreach (['Leads', 'Sales Board', 'WhatsApp Chats', 'WhatsApp Numbers', 'Add WhatsApp Number', 'Teach AI', 'FAQs', 'AI Settings',
            'Test Your AI', 'Products', 'AI Faces', 'AI Images', 'AI Videos', 'Animate Photo', 'My Creations', 'Content Planner',
            'FB & Insta Ads', 'YouTube', 'Schedule Posts', 'AI Calling', 'Business Details', 'Staff', 'Wallet', 'My Plan', 'Settings'] as $label) {
            $this->assertContains($label, $labels);
        }
        foreach (['Leads CRM', 'Credit Wallet', 'Billing & Plans', 'System Settings', 'Team & Access', 'AI Model Setup'] as $old) {
            $this->assertNotContains($old, $labels);
        }
        $page->assertSee('Daily Work')->assertSee('Marketing')->assertSee('Account &amp; Team', false)
            ->assertDontSee('Core Apps')->assertDontSee('AI Studio &amp; Ads', false)
            ->assertSee('Switch Business')->assertSee('All Branches')->assertDontSee('Switch Context')
            ->assertSee('My Profile')->assertSee('Logged-in Devices');
        // The Social Media icon is a real icon, not the "?" fallback.
        $this->assertStringNotContainsString('?', \App\Support\LucideIcons::shape('share-2'));
        $this->assertNotSame(\App\Support\LucideIcons::shape('circle-help'), \App\Support\LucideIcons::shape('share-2'));
    }

    public function test_privacy_pages_show_the_same_menu_as_other_pages(): void
    {
        $leads = $this->keys($this->web()->get('/admin/leads/lead-list')->assertOk());
        foreach (['/admin/integrations-system/privacy-data-controls', '/admin/integrations-system/data-exports', '/admin/integrations-system/account-deletion-request'] as $url) {
            $this->assertSame($leads, $this->keys($this->web()->get($url)->assertOk()), $url);
        }
        $this->assertContains('reports', $leads);
        $this->assertContains('credit-wallet', $leads);
    }

    public function test_each_page_highlights_its_own_menu_item(): void
    {
        $this->assertSame(['sales-board'], $this->active($this->web()->get('/admin/leads/pipeline-kanban')));
        $this->assertSame(['leads'], $this->active($this->web()->get('/admin/leads/lead-list')));
        $this->assertSame(['credit-wallet'], $this->active($this->web()->get('/admin/billing-credits/buy-credit-pack')));
        $this->assertSame(['billing-plans'], $this->active($this->web()->get('/admin/billing-credits/current-plan')));
        $this->assertSame(['test-ai'], $this->active($this->web()->get('/admin/ai-content/prompt-studio')));
        // Help & Support is an account page: it must not light up Settings.
        $this->assertSame([], $this->active($this->web()->get('/admin/integrations-system/support-tickets')));
        $this->assertSame(['system-settings'], $this->active($this->web()->get('/admin/integrations-system/integration-connections')));
        $this->assertSame(['activity-log'], $this->active($this->web()->get('/admin/integrations-system/activity-log')));
    }

    public function test_page_search_knows_more_than_menu_names(): void
    {
        $page = $this->web()->get('/admin/leads/lead-list')->assertOk();
        $xpath = $this->xpath($page);

        $myPlan = $xpath->query('//a[@data-nav-key="billing-plans"]')->item(0);
        $this->assertStringContainsString('invoice', $myPlan->getAttribute('data-nav-keywords'));
        // Account pages and actions are search results only: present, but hidden until something is typed.
        $invoices = $xpath->query('//a[@data-nav-search-only][contains(., "Invoices")]')->item(0);
        $this->assertNotNull($invoices);
        $this->assertTrue($invoices->hasAttribute('hidden'));
        $this->assertNotNull($xpath->query('//a[@data-nav-search-only][contains(., "My Profile")]')->item(0));
    }

    public function test_connections_without_server_keys_stay_out_of_the_menu(): void
    {
        config(['instagram.enabled' => false, 'threads.enabled' => false]);
        $keys = $this->keys($this->web()->get('/admin/leads/lead-list')->assertOk());

        $this->assertNotContains('instagram', $keys);
        $this->assertNotContains('threads', $keys);
        $this->assertContains('social-media', $keys);
    }

    private function web(): static
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business]);
    }

    private function xpath(TestResponse $page): DOMXPath
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML($page->getContent());
        libxml_clear_errors();

        return new DOMXPath($document);
    }

    /** @return list<string> the desktop menu's page keys, in order */
    private function keys(TestResponse $page): array
    {
        $tree = $this->xpath($page)->query('//aside//div[@data-nav-tree]')->item(0);
        $this->assertNotNull($tree, 'The page has no business menu.');

        return array_map(fn ($link) => $link->getAttribute('data-nav-key'), iterator_to_array((new DOMXPath($tree->ownerDocument))->query('.//a[@data-nav-key]', $tree)));
    }

    /** @return list<string> */
    private function labels(TestResponse $page): array
    {
        $xpath = $this->xpath($page);

        return array_map(fn ($node) => trim($node->textContent), iterator_to_array($xpath->query('//aside//div[@data-nav-tree]//a[@data-nav-key]//span[contains(@class, "dn-nav-label")]')));
    }

    /** @return list<string> the menu items marked active in the desktop menu */
    private function active(TestResponse $page): array
    {
        $page->assertOk();
        $xpath = $this->xpath($page);

        return array_map(fn ($link) => $link->getAttribute('data-nav-key'), iterator_to_array($xpath->query('//aside//div[@data-nav-tree]//a[@data-nav-key][contains(concat(" ", normalize-space(@class), " "), " active ")]')));
    }
}
