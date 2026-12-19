<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\User;
use App\Services\AI\MarketingVideoService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Exceptions\RegisterErrorViewPaths;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\BundleAccounts;
use Tests\TestCase;

/** The public website points from the deep test report (DN-01 to DN-10, website side). */
class DeepTestWebsiteTest extends TestCase
{
    use BundleAccounts, RefreshDatabase;

    /** DN-01: the website names only channels the app has. Messenger, X and Facebook page posting do not exist. */
    public function test_the_website_does_not_sell_channels_the_app_does_not_have(): void
    {
        $files = ['js/website/data/content.js', 'js/website/components/Features.jsx', 'js/website/components/PostDemo.jsx', 'views/app.blade.php'];
        foreach ($files as $file) {
            $text = file_get_contents(resource_path($file));
            $this->assertStringNotContainsString('Messenger', $text, $file);
            $this->assertDoesNotMatchRegularExpression("/name: '(X|Facebook)'/", $text, $file);
        }
        $content = file_get_contents(resource_path('js/website/data/content.js'));
        foreach (['WhatsApp', 'Instagram DM', 'Meta Lead Ads', 'Google Ads lead forms', 'Website forms', 'IndiaMART', 'Justdial'] as $channel) {
            $this->assertStringContainsString("name: '$channel'", $content);
        }
    }

    /** DN-02: "Start Grow" keeps the package. A signed-in owner lands on Billing with it picked; a new customer gets there after signing in. */
    public function test_start_a_package_opens_billing_with_that_package_picked(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = $this->bundleUser();
        $business = $this->bundleBusiness($owner);
        $start = route('admin.registration-onboarding.registration-start');

        $this->actingAs($owner)->get($start.'?plan=grow')->assertRedirect(route('admin.billing-credits.plan-comparison', ['plan' => 'grow']));
        $this->actingAs($owner)->get($start.'?plan=trial')->assertRedirect(route('admin.billing-credits.plan-comparison', ['plan' => 'trial']));
        $this->actingAs($owner)->get($start.'?plan=gold')->assertRedirect(route('admin.dashboard.owner-dashboard'));

        $this->actingAs($owner)->withSession(['active_business_id' => $business])->get(route('admin.billing-credits.plan-comparison', ['plan' => 'grow']))->assertOk()
            ->assertSee('You picked Grow on our website.')->assertSee('Your pick')
            ->assertSee('$28')->assertDontSee('₹2,499');
        $this->actingAs($owner)->withSession(['active_business_id' => $business])->get(route('admin.billing-credits.plan-comparison', ['plan' => 'trial']))->assertOk()
            ->assertSee('You picked the free trial on our website.');
    }

    public function test_a_new_customer_keeps_the_chosen_package_until_the_first_sign_in(): void
    {
        $start = route('admin.registration-onboarding.registration-start');

        $this->get($start.'?plan=scale')->assertOk()->assertSessionHas('url.intended', route('admin.billing-credits.plan-comparison', ['plan' => 'scale']));
        $this->flushSession();
        $this->get($start.'?plan=unknown')->assertOk()->assertSessionMissing('url.intended');

        $pricing = file_get_contents(resource_path('js/website/components/Pricing.jsx'));
        $this->assertStringContainsString('href={startLink(p.code)}', $pricing);
        $this->assertStringContainsString("href={startLink('trial')}", $pricing);
    }

    /** DN-03 and DN-04: currency-specific prices for every paid AI action. */
    public function test_the_pricing_page_prices_every_paid_ai_action(): void
    {
        config(['services.apimart.key' => null, 'services.apimart.keys' => [],
            'services.gemini.api_key' => null, 'services.seedance.api_key' => null, 'services.minimax.api_key' => null]);
        $this->seed(DatabaseSeeder::class);
        foreach ([[300, 'available'], [500, 'available'], [900, 'sold']] as $i => [$credits, $status]) {
            DB::table('brand_ambassadors')->insert(['public_id' => (string) Str::ulid(), 'name' => "Ambassador $i", 'appearance_prompt' => 'Friendly', 'image_url' => 'https://example.test/a.png',
                'monthly_credits' => $credits, 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
        }
        // The video price is what the video maker charges per model (no model has a key here, so every listed one counts).
        $videos = AiModel::where('model_type', 'video')->where('is_active', true)->get()->map(fn (AiModel $m) => (int) app(MarketingVideoService::class)->creditsForModel($m))->filter();
        $this->assertNotEmpty($videos, 'The migrations price at least one video model.');
        $video = $videos->min() === $videos->max() ? (string) $videos->min() : $videos->min().' to '.$videos->max();

        $response = $this->withoutVite()->get('/pricing')->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Website/Pricing')
            ->where('bundle.currency_rule.credits_per.INR', '1')->where('bundle.currency_rule.credits_per.USD', '80')
            ->where('bundle.currency_rule.credit_price.INR', '₹1')->where('bundle.currency_rule.credit_price.USD', '$0.0125')
            ->where('bundle.currency', 'USD')->where('bundle.currency_rule.markup_percent', 0)->where('bundle.currency_rule.gst_percent', 18)
            ->where('bundle.packages.0.price_with_gst', '₹1,178.82'));

        $rates = collect($response->viewData('page')['props']['bundle']['more_rates'])->keyBy('code');
        $this->assertSame(['ai_video', 'ai_prompt', 'social_caption', 'linkedin_post', 'brand_ambassador'], $rates->keys()->all());
        $this->assertSame($video, $rates['ai_video']['credits']);
        $this->assertFalse($rates['ai_video']['ready'], 'No video key on a test server, so the page says "Coming soon".');
        $this->assertSame(['300 to 500', '₹300 to ₹500', '$3.75 to $6.25'], [$rates['brand_ambassador']['credits'], $rates['brand_ambassador']['price']['INR'], $rates['brand_ambassador']['price']['USD']]);
        $this->assertSame((string) config('instagram.ai_credits_per_caption'), $rates['social_caption']['credits']);
        $this->assertSame('per month', $rates['brand_ambassador']['unit']);

        $pricing = file_get_contents(resource_path('js/website/components/Pricing.jsx'));
        $this->assertStringNotContainsString('₹92', $pricing, 'The backend supplies the converted prices.');
        $this->assertStringContainsString('bundle.more_rates.map', $pricing);
    }

    /** DN-06: one customer email, from config/company.php, everywhere a customer sees one. */
    public function test_every_customer_facing_page_shows_the_one_customer_email(): void
    {
        $this->assertSame('connect@dhanode.com', config('company.email'));
        $this->assertSame(config('company.email'), config('legal.grievance_officer.email'));

        $this->withoutVite()->get('/contact')->assertOk()->assertSee('connect@dhanode.com')
            ->assertInertia(fn ($page) => $page->where('company.email', 'connect@dhanode.com')->where('company.phone', config('company.phone')));
        $this->withoutVite()->get('/')->assertInertia(fn ($page) => $page->where('company.email', 'connect@dhanode.com'));
        $this->get(route('website.refunds'))->assertOk()->assertSee('connect@dhanode.com')->assertDontSee('hr@dhanode.com');

        foreach (['js/website/data/content.js', 'views/admin-panel/invoices/pdf.blade.php', 'views/admin-panel/invoices/show.blade.php', 'views/website/_site-footer.blade.php', 'views/website/_site-header.blade.php'] as $file) {
            $text = file_get_contents(resource_path($file));
            $this->assertDoesNotMatchRegularExpression('/(hr|support|billing)@dhanode\.com/', $text, $file);
        }
    }

    /** DN-07: "Resources" opens a real help page instead of jumping to the FAQ. */
    public function test_the_resources_menu_opens_a_help_page(): void
    {
        $this->get('/resources')->assertOk()->assertSee('<h1>Help and resources</h1>', false)
            ->assertSee('Set up Dhanode in six steps')->assertSee('href="/#faq"', false)->assertSee('href="/support"', false)
            ->assertSee('href="'.route('website.grievance').'"', false)->assertSee('href="'.route('website.copyright').'"', false)
            ->assertSee(config('company.email'))->assertSee('href="/resources"', false);

        $this->assertStringContainsString("{ id: 'resources', label: 'Resources', href: '/resources' }", file_get_contents(resource_path('js/website/data/content.js')));
    }

    /** DN-09: a wrong address gets a Dhanode page with a way back, on the website and inside the app. */
    public function test_a_wrong_address_shows_the_branded_page_not_found(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound()
            ->assertSee('Page not found')->assertSee('Error 404')->assertSee('/assets/images/logo-full.webp', false)
            ->assertSee('<a class="btn pri" href="/">Go home</a>', false)->assertSee(config('company.email'))
            ->assertDontSee('could not be found');

        $this->get('/admin/this-page-does-not-exist')->assertNotFound()
            ->assertSee('<a class="btn pri" href="/admin/dashboard/owner-dashboard">Back to dashboard</a>', false);

        $admin = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Platform', 'email' => 'platform@example.test', 'status' => 'active', 'platform_role' => 'super_admin']);
        $this->actingAs($admin)->get('/admin/this-page-does-not-exist')->assertNotFound()
            ->assertSee('<a class="btn pri" href="/admin/dashboard">Back to dashboard</a>', false);

        // Apps and scripts still get JSON.
        $this->getJson('/this-page-does-not-exist')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_other_errors_use_the_same_branded_page(): void
    {
        // Laravel adds the errors:: views only when it shows an error, so add them here as it does.
        (new RegisterErrorViewPaths)();
        foreach (['403', '404', '419', '429', '500', '503', '4xx', '5xx'] as $view) {
            $this->assertTrue(view()->exists("errors::$view"), "errors/$view.blade.php");
        }
        // Rendered with no request, no session and no user, as in maintenance mode.
        $html = view('errors::419')->render();
        $this->assertStringContainsString('This page has expired', $html);
        $this->assertStringContainsString('Go home', $html);

        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Viewer', 'email' => 'viewer@example.test', 'status' => 'active']);
        $this->actingAs($user)->get('/super-admin/operations-support/contact-messages')->assertForbidden()
            ->assertSee('You cannot open this page')->assertSee('<a class="btn pri" href="/admin/dashboard/owner-dashboard">Back to dashboard</a>', false);
    }

    /** DN-10: a signed-in visitor sees "Go to dashboard" instead of "Log in". */
    public function test_a_signed_in_visitor_is_offered_the_dashboard(): void
    {
        $this->withoutVite()->get('/pricing')->assertInertia(fn ($page) => $page->where('dashboard', null));
        $this->get(route('website.terms'))->assertSee('>Log in</a>', false)->assertDontSee('Go to dashboard');

        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Owner', 'email' => 'owner@example.test', 'status' => 'active', 'platform_role' => 'user']);
        $this->actingAs($user);
        $this->withoutVite()->get('/')->assertInertia(fn ($page) => $page->where('dashboard', '/admin/dashboard/owner-dashboard'));
        $this->get(route('website.terms'))->assertSee('href="/admin/dashboard/owner-dashboard">Go to dashboard</a>', false);

        $user->update(['platform_role' => 'super_admin']);
        $this->withoutVite()->get('/contact')->assertInertia(fn ($page) => $page->where('dashboard', '/admin/dashboard'));

        $nav = file_get_contents(resource_path('js/website/components/Nav.jsx'));
        $this->assertStringContainsString("label: 'Go to dashboard'", $nav);
        $this->assertStringNotContainsString('href={LOGIN_URL}', $nav, 'Both the bar and the phone menu use the same link.');
    }

    /** DN-08: the demo form checks every field before it stops, so all missing fields show together. */
    public function test_the_demo_form_marks_every_missing_field_at_once(): void
    {
        $modal = file_get_contents(resource_path('js/website/components/DemoModal.jsx'));
        $this->assertStringContainsString('Please enter your mobile number.', $modal);
        $this->assertStringContainsString('{bad.name && ', $modal);
        $this->assertStringContainsString('{bad.phone && ', $modal);
    }
}
