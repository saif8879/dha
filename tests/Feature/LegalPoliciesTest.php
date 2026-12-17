<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The seven published policies (config/legal.php) and the promises the product keeps for them. */
class LegalPoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_policy_page_is_public_dated_and_names_the_grievance_officer(): void
    {
        foreach (config('legal.policies') as $route => $title) {
            $this->get(route($route))->assertOk()
                ->assertSee('<h1>'.$title.'</h1>', false)
                ->assertSee('Last updated: '.config('legal.updated_on'))
                ->assertSee('Version '.config('legal.version'))
                ->assertSee('Grievance Officer')
                ->assertSee(config('legal.grievance_officer.title'))
                ->assertSee(config('legal.grievance_officer.email'))
                ->assertSee('data-cookie-preferences', false)
                ->assertSee('/assets/website/consent.js', false);
        }
        foreach (['/terms-of-service' => '/terms', '/cookies' => '/cookie-policy', '/refund-policy' => '/refund-and-cancellation-policy', '/grievance' => '/grievance-redressal-policy'] as $from => $to) {
            $this->get($from)->assertRedirect($to);
        }
    }

    public function test_the_grievance_officer_is_named_only_when_the_server_sets_a_name(): void
    {
        config(['legal.grievance_officer.name' => null]);
        $this->get(route('website.privacy'))->assertOk()
            ->assertSee('<dd>'.config('legal.grievance_officer.title').'</dd>', false);

        config(['legal.grievance_officer.name' => 'Test Officer']);
        $this->get(route('website.privacy'))->assertOk()
            ->assertSee('<dd>Test Officer, '.config('legal.grievance_officer.title').'</dd>', false);
    }

    public function test_the_website_footer_links_every_policy(): void
    {
        $footer = file_get_contents(resource_path('js/website/data/content.js'));
        foreach (array_keys(config('legal.policies')) as $route) {
            $this->assertStringContainsString("href: '".parse_url(route($route), PHP_URL_PATH)."'", $footer);
        }
        $this->assertStringContainsString('data-cookie-preferences', file_get_contents(resource_path('js/website/components/Footer.jsx')));
    }

    public function test_the_meta_pixel_waits_for_the_visitors_choice(): void
    {
        $this->withoutVite();
        $page = $this->get('/')->assertOk()->getContent();
        // No pixel code in the page itself: only the consent script, which loads it after "Allow".
        $this->assertStringNotContainsString("fbq('init'", $page);
        $this->assertStringNotContainsString('facebook.com/tr', $page);
        $this->assertStringContainsString('/assets/website/consent.js', $page);
        $script = file_get_contents(public_path('assets/website/consent.js'));
        $this->assertStringContainsString("fbq('consent', 'revoke')", $script);
    }

    public function test_sign_up_needs_the_18_plus_and_terms_box_and_records_it(): void
    {
        $this->get('/admin/registration-onboarding/registration-start')->assertOk()
            ->assertSee('name="accept_terms"', false)->assertSee('I am 18 or older');
        $this->post('/admin/registration-onboarding/registration-start', ['name' => 'No Tick', 'email' => 'no-tick@example.test'])
            ->assertSessionHasErrors('accept_terms');
        $this->assertDatabaseMissing('users', ['email' => 'no-tick@example.test']);

        $this->post('/admin/registration-onboarding/registration-start', ['name' => 'Ticked', 'email' => 'ticked@example.test', 'accept_terms' => '1'])
            ->assertRedirect('/admin/registration-onboarding/verify-email-and-mobile');
        $user = User::where('email', 'ticked@example.test')->firstOrFail();
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame(config('legal.version'), $user->terms_version);
    }

    public function test_the_sign_in_cookie_ends_when_the_browser_closes(): void
    {
        $this->assertTrue(config('session.expire_on_close'));
    }
}
