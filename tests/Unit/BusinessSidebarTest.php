<?php

namespace Tests\Unit;

use App\Services\Workspace\BusinessSidebar;
use PHPUnit\Framework\TestCase;

/** The rules that put a person's saved menu order together. */
class BusinessSidebarTest extends TestCase
{
    public function test_pages_follow_the_saved_order(): void
    {
        $this->assertSame(['c', 'a', 'b'], BusinessSidebar::arrange(['a', 'b', 'c'], ['c', 'a', 'b']));
    }

    public function test_a_page_the_saved_order_does_not_mention_keeps_its_standard_place(): void
    {
        // "new" was added to the menu after the person arranged it.
        $this->assertSame(['c', 'new', 'a'], BusinessSidebar::arrange(['a', 'new', 'c'], ['c', 'a']));
        $this->assertSame(['a', 'b'], BusinessSidebar::arrange(['a', 'b'], []));
    }

    public function test_a_layout_is_cleaned_and_made_complete(): void
    {
        $layout = BusinessSidebar::normalize(json_encode([
            'order' => ['customers', 'leads', 'not-a-page', 'customers', 7],
            'hidden' => ['reports', 'system-settings', 'not-a-page', 'reports', 'dashboard'],
        ]));

        $this->assertSame(count(BusinessSidebar::keys()), count($layout['order']));
        $this->assertSame([], array_diff(BusinessSidebar::keys(), $layout['order']));
        $this->assertLessThan(array_search('leads', $layout['order']), array_search('customers', $layout['order']));
        // System Settings is never hidden, and hidden pages follow the menu order.
        $this->assertSame(['dashboard', 'reports'], $layout['hidden']);
    }

    public function test_anything_unreadable_is_the_standard_menu(): void
    {
        $standard = ['order' => BusinessSidebar::keys(), 'hidden' => []];
        foreach ([null, '', 'not json', '[1,2]', ['order' => 'leads'], 42] as $saved) {
            $this->assertSame($standard, BusinessSidebar::normalize($saved));
        }
        $this->assertTrue(BusinessSidebar::isStandard(BusinessSidebar::normalize(null)));
        $this->assertFalse(BusinessSidebar::isStandard(BusinessSidebar::normalize(['hidden' => ['reports']])));
    }

    public function test_pages_never_change_section(): void
    {
        // Dashboard asked to come after System Settings: it stays the only page of "Main".
        $layout = BusinessSidebar::normalize(['order' => ['leads', 'system-settings', 'dashboard']]);
        $this->assertSame('dashboard', $layout['order'][0]);
        $this->assertSame('system-settings', end($layout['order']));
    }

    public function test_keys_are_unique(): void
    {
        $this->assertSame(BusinessSidebar::keys(), array_values(array_unique(BusinessSidebar::keys())));
        $this->assertContains(BusinessSidebar::PINNED, BusinessSidebar::keys());
    }
}
