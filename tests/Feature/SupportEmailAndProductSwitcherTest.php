<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** support@dhanode.com replaced connect@dhanode.com (19 December 2026), and the product switcher on the Dhanode logo. */
class SupportEmailAndProductSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_old_contact_address_is_gone_from_the_code(): void
    {
        $folders = [app_path(), config_path(), resource_path('js'), resource_path('views'), database_path(), base_path('dhanode_app/lib')];
        foreach ($folders as $folder) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->isFile()) {
                    $this->assertStringNotContainsStringIgnoringCase('connect@dhanode.com', file_get_contents($file->getPathname()), $file->getPathname());
                }
            }
        }
        $this->assertStringNotContainsStringIgnoringCase('connect@dhanode.com', file_get_contents(base_path('.env.example')));
    }

    public function test_the_app_asks_customers_to_write_to_the_support_address(): void
    {
        $this->assertSame('support@dhanode.com', config('company.email'));

        $this->getJson('/api/v1/auth/access-help')->assertOk()->assertJsonPath('data.email', 'support@dhanode.com');
    }

    public function test_the_home_page_lists_dhanode_first_and_marks_it_as_the_current_product(): void
    {
        config(['product_switcher.products.shruu.url' => 'https://shruu.ai', 'product_switcher.products.rendreem.url' => 'https://rendreem.com']);

        $this->withoutVite()->get('/')->assertOk()->assertInertia(fn ($page) => $page
            ->where('products', fn ($products) => array_keys($products->all()) === ['dhanode', 'shruu', 'rendreem'])
            ->where('products.dhanode.current', true)
            ->where('products.dhanode.url', '/')
            ->where('products.shruu.name', 'Shruu AI')
            ->where('products.shruu.description', 'AI Workspace')
            ->where('products.shruu.url', 'https://shruu.ai')
            ->where('products.shruu.current', false)
            ->where('products.rendreem.name', 'Rendreem')
            ->where('products.rendreem.description', 'AI Media & Creative Platform')
            ->where('products.rendreem.url', 'https://rendreem.com')
            ->where('products.rendreem.current', false)
            ->where('products.rendreem.logo', asset('assets/images/products/rendreem.png')));
    }

    public function test_the_pricing_and_contact_pages_have_the_same_product_switcher(): void
    {
        $home = $this->withoutVite()->get('/')->assertOk()->inertiaProps('products');

        foreach (['/pricing', '/contact'] as $path) {
            $this->withoutVite()->get($path)->assertOk()->assertInertia(fn ($page) => $page->where('products', $home));
        }
    }

    public function test_a_product_link_that_is_not_a_web_address_or_a_path_here_is_not_shown(): void
    {
        foreach (['javascript:alert(1)', '//evil.example', '/\\evil.example', 'ftp://shruu.ai', 'shruu.ai', ''] as $url) {
            config(['product_switcher.products.shruu.url' => $url]);

            $this->withoutVite()->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('products.shruu.url', null));
        }
    }

    public function test_the_policy_and_resources_pages_have_the_product_switcher_too(): void
    {
        config(['product_switcher.products.shruu.url' => 'https://shruu.ai', 'product_switcher.products.rendreem.url' => 'https://rendreem.com']);
        $pages = [...array_map(fn (string $route): string => route($route, [], false), array_keys(config('legal.policies'))), '/resources'];

        foreach ($pages as $path) {
            $html = $this->get($path)->assertOk()
                ->assertSee('<details class="product-switcher" data-product-switcher>', false)
                ->assertSee('aria-label="Dhanode: switch product"', false)
                ->assertSeeInOrder(['Dhanode', 'AI WhatsApp CRM', '(current product)', 'Shruu AI', 'AI Workspace', 'Rendreem', 'AI Media &amp; Creative Platform', 'Powered by'], false)
                ->assertSee('/assets/website/product-switcher.js?v=', false)
                ->assertDontSee('logo-full.webp', false)
                ->getContent();
            // Dhanode is the page being read; the other products open in a new tab, so this page and the sign-in stay.
            $this->assertMatchesRegularExpression('~<a class="product-switcher-item" href="/"\s+aria-current="true"\s*>~', $html, $path);
            $this->assertMatchesRegularExpression('~href="https://shruu\.ai"\s+target="_blank" rel="noopener noreferrer"~', $html, $path);
            $this->assertMatchesRegularExpression('~href="https://rendreem\.com"\s+target="_blank" rel="noopener noreferrer"~', $html, $path);
        }
    }

    public function test_the_policy_pages_also_hide_a_product_link_that_is_not_safe(): void
    {
        config(['product_switcher.products.shruu.url' => 'javascript:alert(1)']);

        $this->get('/privacy-policy')->assertOk()
            ->assertDontSee('javascript:alert', false)
            ->assertSee('<span class="product-switcher-item" aria-disabled="true">', false)
            ->assertSee('Unavailable');
    }
}
