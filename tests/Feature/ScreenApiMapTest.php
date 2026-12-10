<?php

namespace Tests\Feature;

use Tests\TestCase;

class ScreenApiMapTest extends TestCase
{
    public function test_screen_api_map_covers_the_full_mobile_plan(): void
    {
        $screens = config('screen_api_map.screens');

        $this->assertCount(120, $screens);
        $this->assertSame(range(1, 120), array_keys($screens));
    }

    public function test_every_screen_api_reference_exists_in_the_api_contract(): void
    {
        $contractEndpoints = config('api_contract.endpoints');
        $screenApiNumbers = collect(config('screen_api_map.screens'))
            ->flatMap(fn (array $screen): array => $screen['api_numbers'])
            ->unique()
            ->sort()
            ->values()
            ->all();

        foreach ($screenApiNumbers as $apiNumber) {
            $this->assertArrayHasKey($apiNumber, $contractEndpoints);
        }
    }

    public function test_all_contract_apis_are_mapped_to_at_least_one_screen(): void
    {
        $contractApiNumbers = array_keys(config('api_contract.endpoints'));
        $screenApiNumbers = collect(config('screen_api_map.screens'))
            ->flatMap(fn (array $screen): array => $screen['api_numbers'])
            ->unique()
            ->sort()
            ->values()
            ->all();

        $this->assertSame($contractApiNumbers, $screenApiNumbers);
    }

    public function test_screen_modules_are_grouped_in_development_flow(): void
    {
        $modules = collect(config('screen_api_map.screens'))
            ->groupBy('module')
            ->map->count()
            ->all();

        $this->assertSame([
            'Authentication and onboarding' => 12,
            'Business and branch management' => 13,
            'Employees, roles and assignment' => 10,
            'Lead management' => 10,
            'WhatsApp automation' => 9,
            'AI model training' => 6,
            'Customers, feedback and re-engagement' => 10,
            'AI content and Meta setup' => 10,
            'Campaign analytics and ad leads' => 5,
            'Plans, credits and billing' => 9,
            'Notifications, settings and support' => 10,
            'Security, privacy and integrations' => 9,
            'Role dashboards' => 7,
        ], $modules);
    }
}
