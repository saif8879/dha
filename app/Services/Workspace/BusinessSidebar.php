<?php

namespace App\Services\Workspace;

use App\Services\Auth\RbacService;
use App\Services\LinkedIn\LinkedInOAuthService;
use App\Services\Platform\FeatureReadiness;
use App\Services\Social\SocialOAuthService;
use Illuminate\Http\Request;

/**
 * The business panel's menu (desktop sidebar and mobile menu): which pages it lists and in which order.
 *
 * Each person can move a page up or down inside its section and hide pages they rarely use. Hidden pages
 * wait under "Hidden", right below System Settings, and can be restored from there. A page keeps its place
 * in the order while hidden, so it comes back where it was. Permissions still decide which pages a person
 * sees at all: arranging the menu never shows a page their role does not allow.
 */
class BusinessSidebar
{
    /** Always in the menu: "Hidden" sits right below it, so it cannot be hidden itself. */
    public const PINNED = 'system-settings';

    /**
     * Sections and their pages in the standard order. The keys are stored in people's saved layouts:
     * renaming one resets that page to its standard place for everyone who moved it.
     *
     * active: path patterns for Request::is(), active_route: a route-name pattern, inactive: paths that
     * never mark the page active, permission: needed to see the page, soon: the feature that is not
     * ready yet ("Soon" badge), setup: the connection that still needs app keys ("Setup required" badge).
     */
    private const MENU = [
        'main' => ['label' => 'Main', 'items' => [
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'layout-grid', 'href' => '/admin/dashboard/owner-dashboard', 'active' => 'admin/dashboard*'],
        ]],
        'core' => ['label' => 'Core Apps', 'items' => [
            'leads' => ['label' => 'Leads CRM', 'icon' => 'filter', 'href' => '/admin/leads/lead-list', 'active' => 'admin/leads*'],
            'reports' => ['label' => 'Reports', 'icon' => 'chart-column-increasing', 'route' => 'admin.business-reports.index', 'active' => 'admin/business-reports*', 'permission' => 'analytics.view'],
            'customers' => ['label' => 'Customers', 'icon' => 'users', 'href' => '/admin/customers/customer-list', 'active' => 'admin/customers*'],
            'whatsapp-inbox' => ['label' => 'WhatsApp Inbox', 'icon' => 'whatsapp', 'href' => '/admin/whatsapp/whatsapp-inbox', 'active' => 'admin/whatsapp/whatsapp-inbox'],
            'whatsapp-accounts' => ['label' => 'WhatsApp Accounts', 'icon' => 'smartphone', 'href' => '/admin/whatsapp/whatsapp-accounts', 'active' => 'admin/whatsapp/whatsapp-accounts'],
            'bulk-whatsapp' => ['label' => 'Bulk WhatsApp', 'icon' => 'megaphone', 'route' => 'admin.whatsapp.msgking', 'active' => 'admin/whatsapp/msgking*'],
            'connect-whatsapp' => ['label' => 'Connect WhatsApp', 'icon' => 'qr-code', 'href' => '/admin/whatsapp/connect-whatsapp-account', 'active' => 'admin/whatsapp/connect-whatsapp-account'],
            'ai-training' => ['label' => 'AI Training', 'icon' => 'bot', 'href' => '/admin/ai-training/training-session', 'active' => 'admin/ai-training/training-session'],
            'business-qa' => ['label' => 'Business Q&A', 'icon' => 'message-square-text', 'href' => '/admin/ai-training/business-qa', 'active' => 'admin/ai-training/business-qa'],
            'ai-model-setup' => ['label' => 'AI Model Setup', 'icon' => 'cpu', 'href' => '/admin/ai-training/ai-provider-settings', 'active' => 'admin/ai-training/ai-provider-settings'],
            'product-catalog' => ['label' => 'Product Catalog', 'icon' => 'package', 'href' => '/admin/ai-content/product-catalog', 'active' => 'admin/ai-content/product-catalog'],
        ]],
        'studio' => ['label' => 'AI Studio & Ads', 'items' => [
            'brand-ambassadors' => ['label' => 'Brand Ambassadors', 'icon' => 'contact-round', 'href' => '/admin/ai-content/brand-ambassadors', 'active' => 'admin/ai-content/brand-ambassadors'],
            'ai-image-generator' => ['label' => 'AI Image Generator', 'icon' => 'image', 'href' => '/admin/ai-content/image-generation', 'active' => 'admin/ai-content/image-generation'],
            'ai-video-generator' => ['label' => 'AI Video Generator', 'icon' => 'video', 'href' => '/admin/ai-content/video-generation', 'active' => 'admin/ai-content/video-generation', 'soon' => 'video'],
            'ai-motion-studio' => ['label' => 'AI Motion Studio', 'icon' => 'clapperboard', 'href' => '/admin/ai-content/motion-studio', 'active' => 'admin/ai-content/motion-studio', 'soon' => 'video'],
            'ai-library' => ['label' => 'AI Library', 'icon' => 'library', 'href' => '/admin/ai-content/generated-assets', 'active' => 'admin/ai-content/generated-assets'],
            'ai-content-studio' => ['label' => 'AI Content Studio', 'icon' => 'wand-sparkles', 'href' => '/admin/ai-content/content-projects', 'active' => 'admin/ai-content/content-projects'],
            'meta-ads' => ['label' => 'Meta Ads', 'icon' => 'meta', 'href' => '/admin/meta-ads/campaign-list', 'active' => 'admin/meta-ads*'],
            'youtube' => ['label' => 'YouTube Publishing', 'icon' => 'youtube', 'route' => 'admin.youtube.index', 'active_route' => 'admin.youtube.*', 'permission' => 'videos.create'],
            'social-media' => ['label' => 'Social Media', 'icon' => 'share-2', 'route' => 'admin.social', 'active_route' => 'admin.social', 'permission' => 'social.view'],
            'instagram' => ['label' => 'Instagram', 'icon' => 'instagram', 'route' => 'admin.instagram', 'active_route' => 'admin.instagram', 'permission' => 'social.view', 'setup' => 'instagram'],
            'threads' => ['label' => 'Threads', 'icon' => 'threads', 'route' => 'admin.threads', 'active_route' => 'admin.threads', 'permission' => 'social.view', 'setup' => 'threads'],
            'linkedin' => ['label' => 'LinkedIn Automation', 'icon' => 'linkedin', 'route' => 'admin.linkedin', 'active_route' => 'admin.linkedin', 'permission' => 'linkedin.view', 'setup' => 'linkedin'],
        ]],
        'management' => ['label' => 'Management', 'items' => [
            'voice-calling' => ['label' => 'Voice Calling', 'icon' => 'phone-outgoing', 'route' => 'admin.voice-calling', 'active_route' => 'admin.voice-calling', 'permission' => 'voice.view', 'soon' => 'voice'],
            'business-profile' => ['label' => 'Business Profile', 'icon' => 'building-2', 'href' => '/admin/business-setup/business-profile', 'active' => 'admin/business-setup*'],
            'branches' => ['label' => 'Branches', 'icon' => 'network', 'href' => '/admin/branches/branch-list', 'active' => 'admin/branches*'],
            'team-access' => ['label' => 'Team & Access', 'icon' => 'shield-check', 'href' => '/admin/team-access/employee-list', 'active' => 'admin/team-access*'],
            'credit-wallet' => ['label' => 'Credit Wallet', 'icon' => 'wallet', 'route' => 'admin.billing-credits.credit-wallet', 'active' => 'admin/billing-credits/credit-*', 'permission' => 'billing.view'],
            'billing-plans' => ['label' => 'Billing & Plans', 'icon' => 'credit-card', 'href' => '/admin/billing-credits/current-plan', 'active' => 'admin/billing-credits*', 'inactive' => 'admin/billing-credits/credit-*'],
            'system-settings' => ['label' => 'System Settings', 'icon' => 'settings', 'href' => '/admin/integrations-system/integration-connections', 'active' => 'admin/integrations-system*'],
        ]],
    ];

    public function __construct(private readonly RbacService $rbac, private readonly FeatureReadiness $features) {}

    /**
     * The menu for one person, arranged the way they left it.
     *
     * @param  array<int, string>  $permissions  the person's permission codes in the active business
     * @param  mixed  $saved  their saved layout (the JSON column, an array, or null for the standard menu)
     * @return array{
     *     sections: list<array{key: string, label: string, items: list<array<string, mixed>>}>,
     *     hidden: list<array<string, mixed>>,
     *     layout: array{order: list<string>, hidden: list<string>}
     * }
     */
    public function build(array $permissions, mixed $saved, ?Request $request = null): array
    {
        $request ??= request();
        $layout = self::normalize($saved);
        $hiddenKeys = array_flip($layout['hidden']);
        $sections = [];
        $hidden = [];
        foreach (self::MENU as $sectionKey => $section) {
            $items = [];
            foreach (self::arrange(array_keys($section['items']), $layout['order']) as $key) {
                $item = $section['items'][$key];
                if (isset($item['permission']) && ! $this->rbac->allows($permissions, $item['permission'])) {
                    continue;
                }
                $entry = $this->present($key, $sectionKey, $item, $request);
                if (isset($hiddenKeys[$key])) {
                    $hidden[] = $entry;
                } else {
                    $items[] = $entry;
                }
            }
            $sections[] = ['key' => $sectionKey, 'label' => $section['label'], 'items' => $items];
        }

        return ['sections' => $sections, 'hidden' => $hidden, 'layout' => $layout];
    }

    /**
     * Every page key, in the standard order.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_merge(...array_values(array_map(fn (array $section) => array_keys($section['items']), self::MENU)));
    }

    /**
     * Cleans a saved or posted layout: known pages only, each once, System Settings never hidden.
     * The order comes back complete (every page, section by section), so the browser can move any page.
     *
     * @return array{order: list<string>, hidden: list<string>}
     */
    public static function normalize(mixed $saved): array
    {
        if (is_string($saved)) {
            $saved = json_decode($saved, true);
        }
        $saved = is_array($saved) ? $saved : [];
        $known = array_flip(self::keys());
        $clean = fn (mixed $keys): array => array_values(array_unique(array_filter(
            is_array($keys) ? $keys : [],
            fn (mixed $key) => is_string($key) && isset($known[$key]),
        )));

        $saidOrder = $clean($saved['order'] ?? []);
        $order = [];
        foreach (self::MENU as $section) {
            array_push($order, ...self::arrange(array_keys($section['items']), $saidOrder));
        }
        $hidden = array_flip(array_diff($clean($saved['hidden'] ?? []), [self::PINNED]));

        return ['order' => $order, 'hidden' => array_values(array_filter($order, fn (string $key) => isset($hidden[$key])))];
    }

    /** True when the layout is the standard menu, so nothing needs to be stored. */
    public static function isStandard(array $layout): bool
    {
        return $layout === self::normalize(null);
    }

    /**
     * Puts pages in the person's order. Pages the order does not mention (for example a page added after
     * they last arranged the menu) keep their standard place; the others fill the remaining places in order.
     *
     * @param  list<string>  $standard
     * @param  list<string>  $order
     * @return list<string>
     */
    public static function arrange(array $standard, array $order): array
    {
        $rank = array_flip($order);
        $mentioned = array_values(array_filter($standard, fn (string $key) => isset($rank[$key])));
        usort($mentioned, fn (string $a, string $b) => $rank[$a] <=> $rank[$b]);
        $arranged = [];
        foreach ($standard as $key) {
            $arranged[] = isset($rank[$key]) ? array_shift($mentioned) : $key;
        }

        return $arranged;
    }

    /** @return array<string, mixed> what the menu item component needs */
    private function present(string $key, string $section, array $item, Request $request): array
    {
        $active = (isset($item['active']) && $request->is($item['active']))
            || (isset($item['active_route']) && $request->routeIs($item['active_route']));
        if (isset($item['inactive']) && $request->is($item['inactive'])) {
            $active = false;
        }

        return [
            'key' => $key,
            'section' => $section,
            'label' => $item['label'],
            'icon' => $item['icon'],
            'href' => isset($item['route']) ? route($item['route']) : $item['href'],
            'active' => $active,
            'soon' => match ($item['soon'] ?? null) {
                'video' => ! $this->features->video(),
                'voice' => ! $this->features->voice(),
                default => false,
            },
            'badge' => isset($item['setup']) && ! $this->configured($item['setup']) ? 'Setup required' : null,
        ];
    }

    private function configured(string $service): bool
    {
        return $service === 'linkedin' ? LinkedInOAuthService::configured() : SocialOAuthService::configured($service);
    }
}
