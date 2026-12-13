<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    // The home page shows the live price list from the plans table.
    use RefreshDatabase;

    public function test_the_application_renders_the_public_homepage(): void
    {
        $this->withoutVite()->get('/')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Website/Home'));
    }

    public function test_website_contact_requires_valid_fields_and_limits_repeated_submissions(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->from('/website/contact')->post('/website/contact')
                ->assertRedirect('/website/contact')
                ->assertSessionHasErrors(['full_name', 'phone', 'email', 'business_name', 'message']);
        }

        $this->post('/website/contact')->assertTooManyRequests()->assertHeader('Retry-After');
    }
}
