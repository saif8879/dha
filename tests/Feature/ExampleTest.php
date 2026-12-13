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
}
