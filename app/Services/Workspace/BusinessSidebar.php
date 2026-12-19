<?php

namespace App\Services\Workspace;

use App\Services\Auth\RbacService;
use App\Services\LinkedIn\LinkedInOAuthService;
use App\Services\Platform\FeatureReadiness;
use App\Services\Social\SocialOAuthService;
use App\Services\WhatsApp\MsgKingApiGateway;
use Illuminate\Http\Request;

/**
 * The business panel's menu (desktop sidebar and mobile menu): which pages it lists and in which order.
 *
 * Each person can move a page up or down inside its section and hide pages they rarely use. Hidden pages
 * wait under "Hidden", right below Settings, and can be restored from there. A page keeps its place
 * in the order while hidden, so it comes back where it was. Permissions still decide which pages a person
 * sees at all: arranging the menu never shows a page their role does not allow.
 */
class BusinessSidebar
{
    /** Always in the menu: "Hidden" sits right below it, so it cannot be hidden itself. */
    public const PINNED = 'system-settings';

    /** Account pages that are not in the menu itself but are found by the page search. */
    private const ACCOUNT_PAGES = [
        'admin/integrations-system/notifications*', 'admin/integrations-system/notification-preferences*',
        'admin/integrations-system/support-tickets*', 'admin/integrations-system/create-support-ticket*',
        'admin/integrations-system/ticket-conversation*', 'admin/integrations-system/support-attachments*',
        'admin/integrations-system/product-training*', 'admin/integrations-system/privacy-data-controls*',
        'admin/integrations-system/data-exports*', 'admin/integrations-system/account-deletion-request*',
        'admin/integrations-system/audit-logs*', 'admin/integrations-system/activity-log*',
    ];

    /** The wallet's own pages (balance, usage, top-up). Every other billing page belongs to "My Plan". */
    private const WALLET_PAGES = ['admin/billing-credits/credit-*', 'admin/billing-credits/buy-credit-pack*'];

    /**
     * Sections and their pages in the standard order. The keys are stored in people's saved layouts:
     * renaming one resets that page to its standard place for everyone who moved it. Labels can change freely.
     *
     * active: path pattern(s) for Request::is(), active_route: a route-name pattern, inactive: paths that
     * never mark the page active, permission: needed to see the page (a list means any one of them), soon: the feature that is not
     * ready yet ("Soon" badge), setup: the connection that needs app keys on the server (the page stays out
     * of the menu until they are added), ready: a feature that must be set up for this business first (also
     * kept out of the menu until then), keywords: other words the page search finds it by.
     * A section without a label shows no heading.
     */
    private const MENU = [
        'main' => ['label' => '', 'items' => [
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'layout-grid', 'href' => '/admin/dashboard/owner-dashboard', 'active' => 'admin/dashboard*', 'keywords' => 'home today overview summary recent activity team attendance'],
        ]],
        'core' => ['label' => 'Daily Work', 'items' => [
            'leads' => ['label' => 'Leads', 'icon' => 'filter', 'href' => '/admin/leads/lead-list', 'active' => 'admin/leads*', 'inactive' => 'admin/leads/pipeline-kanban*', 'keywords' => 'enquiries enquiry crm sales prospects follow-ups followups reminders call back download export'],
            'sales-board' => ['label' => 'Sales Board', 'icon' => 'square-kanban', 'route' => 'admin.leads.pipeline-kanban', 'active' => 'admin/leads/pipeline-kanban*', 'keywords' => 'pipeline kanban lead stages board deals'],
            'reports' => ['label' => 'Reports', 'icon' => 'chart-column-increasing', 'route' => 'admin.business-reports.index', 'active' => 'admin/business-reports*', 'permission' => 'analytics.view', 'keywords' => 'analytics charts performance numbers sales report'],
            'customers' => ['label' => 'Customers', 'icon' => 'users', 'href' => '/admin/customers/customer-list', 'active' => ['admin/customers*', 'admin/feedback-re-engagement*'], 'keywords' => 'clients contacts buyers customer history'],
            'whatsapp-inbox' => ['label' => 'WhatsApp Chats', 'icon' => 'whatsapp', 'href' => '/admin/whatsapp/whatsapp-inbox', 'active' => ['admin/whatsapp/whatsapp-inbox', 'admin/whatsapp/conversation-details*', 'admin/whatsapp/message-composer*', 'admin/whatsapp/media-attachments*', 'admin/whatsapp/human-takeover-assignment*', 'admin/whatsapp/whatsapp-automation-rules*', 'admin/whatsapp/template-*', 'admin/whatsapp/create-edit-template*'], 'keywords' => 'inbox messages conversations reply auto reply'],
            'whatsapp-accounts' => ['label' => 'WhatsApp Numbers', 'icon' => 'smartphone', 'href' => '/admin/whatsapp/whatsapp-accounts', 'active' => ['admin/whatsapp/whatsapp-accounts', 'admin/whatsapp/webhook-event-monitor*'], 'keywords' => 'whatsapp accounts phone numbers'],
            'bulk-whatsapp' => ['label' => 'WhatsApp Broadcast', 'icon' => 'megaphone', 'route' => 'admin.whatsapp.msgking', 'active' => 'admin/whatsapp/msgking*', 'ready' => 'broadcast', 'keywords' => 'bulk whatsapp campaign send to many templates'],
            'connect-whatsapp' => ['label' => 'Add WhatsApp Number', 'icon' => 'qr-code', 'href' => '/admin/whatsapp/connect-whatsapp-account', 'active' => 'admin/whatsapp/connect-whatsapp-account', 'keywords' => 'connect whatsapp qr scan link'],
            'official-whatsapp' => ['label' => 'Official WhatsApp', 'icon' => 'shield-check', 'href' => '/admin/whatsapp/official', 'active' => 'admin/whatsapp/official*', 'keywords' => 'official whatsapp business api meta cloud kyc verification documents green tick'],
            'ai-training' => ['label' => 'Teach AI', 'icon' => 'bot', 'href' => '/admin/ai-training/training-session', 'active' => 'admin/ai-training*', 'inactive' => ['admin/ai-training/business-qa*', 'admin/ai-training/ai-provider-settings*', 'admin/ai-training/test-ai-playground*'], 'keywords' => 'ai training train knowledge documents website'],
            'business-qa' => ['label' => 'FAQs', 'icon' => 'message-square-text', 'href' => '/admin/ai-training/business-qa', 'active' => 'admin/ai-training/business-qa*', 'keywords' => 'business q&a questions answers ready answers'],
            'ai-model-setup' => ['label' => 'AI Settings', 'icon' => 'cpu', 'href' => '/admin/ai-training/ai-provider-settings', 'active' => 'admin/ai-training/ai-provider-settings*', 'keywords' => 'ai model setup engine'],
            'test-ai' => ['label' => 'Test Your AI', 'icon' => 'flask-conical', 'route' => 'admin.ai-content.prompt-studio', 'active' => ['admin/ai-content/prompt-studio*', 'admin/ai-training/test-ai-playground*'], 'permission' => 'content.view', 'keywords' => 'ai prompt studio try reply chat test'],
            'product-catalog' => ['label' => 'Products', 'icon' => 'package', 'href' => '/admin/ai-content/product-catalog', 'active' => ['admin/ai-content/product-catalog*', 'admin/ai-content/catalog*'], 'keywords' => 'product catalog price list services sku stock'],
        ]],
        'studio' => ['label' => 'AI Studio', 'items' => [
            'brand-ambassadors' => ['label' => 'AI Faces', 'icon' => 'contact-round', 'href' => '/admin/ai-content/brand-ambassadors', 'active' => 'admin/ai-content/brand-ambassadors*', 'keywords' => 'brand ambassadors ai models avatar'],
            'ai-image-generator' => ['label' => 'AI Images', 'icon' => 'image', 'href' => '/admin/ai-content/image-generation', 'active' => ['admin/ai-content/image-generation*', 'admin/ai-content/brand-kits*', 'admin/ai-content/create-edit-brand-kit*'], 'keywords' => 'image generator pictures posters photos make images'],
            'ai-video-generator' => ['label' => 'AI Videos', 'icon' => 'video', 'href' => '/admin/ai-content/video-generation', 'active' => 'admin/ai-content/video-generation*', 'soon' => 'video', 'keywords' => 'video generator reels make videos'],
            'ai-motion-studio' => ['label' => 'Animate Photo', 'icon' => 'clapperboard', 'href' => '/admin/ai-content/motion-studio', 'active' => 'admin/ai-content/motion-studio*', 'soon' => 'video', 'keywords' => 'ai motion studio moving photo animation'],
            'ai-library' => ['label' => 'My Creations', 'icon' => 'library', 'href' => '/admin/ai-content/generated-assets', 'active' => ['admin/ai-content/generated-assets*', 'admin/ai-content/image-library*', 'admin/ai-content/asset-preview-download*', 'admin/ai-content/generation-job-status*'], 'keywords' => 'ai library saved files media'],
            'ai-content-studio' => ['label' => 'Content Planner', 'icon' => 'wand-sparkles', 'href' => '/admin/ai-content/content-projects', 'active' => ['admin/ai-content/content-projects*', 'admin/ai-content/create-content-project*'], 'keywords' => 'ai content studio projects post ideas'],
        ]],
        // Social accounts and ads. The overview opens for anyone who can open at least one of the pages below it.
        'marketing' => ['label' => 'Marketing', 'items' => [
            'marketing-overview' => ['label' => 'Marketing Overview', 'icon' => 'trending-up', 'route' => 'admin.marketing', 'active_route' => 'admin.marketing', 'permission' => ['social.view', 'linkedin.view', 'videos.create', 'meta.view'], 'keywords' => 'marketing dashboard social media ads performance followers reach channels'],
            'social-media' => ['label' => 'Schedule Posts', 'icon' => 'share-2', 'route' => 'admin.social', 'active_route' => 'admin.social', 'permission' => 'social.view', 'keywords' => 'social media posts calendar facebook instagram'],
            'instagram' => ['label' => 'Instagram', 'icon' => 'instagram', 'route' => 'admin.instagram', 'active_route' => 'admin.instagram', 'permission' => 'social.view', 'setup' => 'instagram', 'keywords' => 'instagram posts reels stories'],
            'threads' => ['label' => 'Threads', 'icon' => 'threads', 'route' => 'admin.threads', 'active_route' => 'admin.threads', 'permission' => 'social.view', 'setup' => 'threads', 'keywords' => 'threads posts'],
            'linkedin' => ['label' => 'LinkedIn', 'icon' => 'linkedin', 'route' => 'admin.linkedin', 'active_route' => 'admin.linkedin', 'permission' => 'linkedin.view', 'setup' => 'linkedin', 'keywords' => 'linkedin automation posts'],
            'youtube' => ['label' => 'YouTube', 'icon' => 'youtube', 'route' => 'admin.youtube.index', 'active_route' => 'admin.youtube.*', 'permission' => 'videos.create', 'keywords' => 'youtube publishing videos upload'],
            'meta-ads' => ['label' => 'FB & Insta Ads', 'icon' => 'meta', 'href' => '/admin/meta-ads/campaign-list', 'active' => 'admin/meta-ads*', 'permission' => 'meta.view', 'keywords' => 'meta facebook instagram ads campaigns'],
        ]],
        'management' => ['label' => 'Account & Team', 'items' => [
            'voice-calling' => ['label' => 'AI Calling', 'icon' => 'phone-outgoing', 'route' => 'admin.voice-calling', 'active_route' => 'admin.voice-calling', 'permission' => 'voice.view', 'soon' => 'voice', 'keywords' => 'voice calling calls phone'],
            'business-profile' => ['label' => 'Business Details', 'icon' => 'building-2', 'href' => '/admin/business-setup/business-profile', 'active' => 'admin/business-setup*', 'keywords' => 'business profile company gst address logo'],
            'branches' => ['label' => 'Branches', 'icon' => 'network', 'href' => '/admin/branches/branch-list', 'active' => 'admin/branches*', 'keywords' => 'outlets locations stores'],
            'team-access' => ['label' => 'Staff', 'icon' => 'shield-check', 'href' => '/admin/team-access/employee-list', 'active' => 'admin/team-access*', 'keywords' => 'team access employees roles permissions invite users'],
            'activity-log' => ['label' => 'Activity Log', 'icon' => 'history', 'route' => 'admin.integrations-system.activity-log', 'active' => ['admin/integrations-system/activity-log*', 'admin/integrations-system/audit-logs*'], 'permission' => 'settings.view', 'keywords' => 'audit history who did what changes log'],
            'credit-wallet' => ['label' => 'Wallet', 'icon' => 'wallet', 'route' => 'admin.billing-credits.credit-wallet', 'active' => self::WALLET_PAGES, 'permission' => 'billing.view', 'keywords' => 'credits credit wallet balance top up topup recharge usage'],
            'billing-plans' => ['label' => 'My Plan', 'icon' => 'credit-card', 'href' => '/admin/billing-credits/current-plan', 'active' => 'admin/billing-credits*', 'inactive' => self::WALLET_PAGES, 'keywords' => 'billing plans subscription invoice invoices bills payments upgrade receipts'],
            'system-settings' => ['label' => 'Settings', 'icon' => 'settings', 'href' => '/admin/integrations-system/integration-connections', 'active' => 'admin/integrations-system*', 'inactive' => self::ACCOUNT_PAGES, 'keywords' => 'system settings connected apps integrations connect webhooks lead capture'],
        ]],
    ];

    /**
     * Pages and actions that live outside the menu (the account menu, buttons inside pages). They are shown
     * only as page-search results, so a search for "invoice" or "password" still finds the right page.
     */
    private const SEARCH_ONLY = [
        ['label' => 'Add Lead', 'icon' => 'plus', 'route' => 'admin.leads.create-lead', 'keywords' => 'new lead create enquiry'],
        ['label' => 'Follow-ups', 'icon' => 'calendar-check', 'route' => 'admin.leads.follow-up-calendar', 'keywords' => 'reminders call back follow up schedule'],
        ['label' => 'Add Customer', 'icon' => 'user-plus', 'route' => 'admin.customers.create-edit-customer', 'keywords' => 'new customer create client'],
        ['label' => 'Top up Wallet', 'icon' => 'wallet', 'route' => 'admin.billing-credits.buy-credit-pack', 'permission' => 'billing.view', 'keywords' => 'top up topup recharge buy credits add money pay'],
        ['label' => 'Invoices', 'icon' => 'file-text', 'route' => 'admin.billing-credits.invoices', 'permission' => 'billing.view', 'keywords' => 'invoice bills gst receipt tax'],
        ['label' => 'Payments', 'icon' => 'indian-rupee', 'route' => 'admin.billing-credits.payments', 'permission' => 'billing.view', 'keywords' => 'payment history transactions paid'],
        ['label' => 'Notifications', 'icon' => 'bell', 'route' => 'admin.integrations-system.notifications', 'keywords' => 'alerts bell unread'],
        ['label' => 'My Profile', 'icon' => 'user', 'href' => '/admin/authentication/profile-security', 'keywords' => 'profile security account name email mobile password two factor 2fa authenticator login'],
        ['label' => 'Logged-in Devices', 'icon' => 'laptop', 'href' => '/admin/authentication/session-device-management', 'keywords' => 'sessions devices sign out log out other devices'],
        ['label' => 'Notification Settings', 'icon' => 'bell', 'href' => '/admin/authentication/notification-preferences', 'keywords' => 'alert settings email sms preferences low credit'],
        ['label' => 'Language', 'icon' => 'languages', 'route' => 'admin.authentication.display-preferences', 'keywords' => 'hindi english layout theme dark mode display'],
        ['label' => 'Privacy', 'icon' => 'shield-check', 'route' => 'admin.integrations-system.privacy-data-controls', 'keywords' => 'privacy my data consent'],
        ['label' => 'Download My Data', 'icon' => 'download', 'route' => 'admin.integrations-system.data-exports', 'keywords' => 'data exports export copy'],
        ['label' => 'Delete Account', 'icon' => 'circle-alert', 'route' => 'admin.integrations-system.account-deletion-request', 'keywords' => 'account deletion close account remove'],
        ['label' => 'Help & Support', 'icon' => 'circle-help', 'route' => 'admin.integrations-system.support-tickets', 'keywords' => 'help support ticket complaint problem contact grievance'],
        ['label' => 'Book Product Training', 'icon' => 'calendar', 'route' => 'admin.integrations-system.product-training', 'keywords' => 'training demo learn how to'],
        ['label' => 'Switch Business', 'icon' => 'repeat', 'href' => '/admin/business-setup/business-switcher', 'keywords' => 'change business switch context'],
        ['label' => 'Switch Branch', 'icon' => 'map-pin', 'href' => '/admin/branches/branch-switcher', 'keywords' => 'change branch outlet location all branches'],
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
     *     layout: array{order: list<string>, hidden: list<string>},
     *     search_only: list<array{label: string, icon: string, href: string, keywords: string}>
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
                if (! $this->visible($item, $permissions)) {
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

        $searchOnly = [];
        foreach (self::SEARCH_ONLY as $page) {
            if (isset($page['permission']) && ! $this->rbac->allows($permissions, $page['permission'])) {
                continue;
            }
            $searchOnly[] = ['label' => $page['label'], 'icon' => $page['icon'], 'href' => self::href($page), 'keywords' => $page['keywords']];
        }

        return ['sections' => $sections, 'hidden' => $hidden, 'layout' => $layout, 'search_only' => $searchOnly];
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

    /** The menu name of a page, e.g. "Settings" for the pinned page. */
    public static function label(string $key): string
    {
        foreach (self::MENU as $section) {
            if (isset($section['items'][$key])) {
                return $section['items'][$key]['label'];
            }
        }

        return $key;
    }

    /**
     * Cleans a saved or posted layout: known pages only, each once, Settings never hidden.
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

    /**
     * Whether the page belongs in this person's menu: their role allows it, and it can actually be used.
     * A connection whose app keys are not on the server yet stays out of the menu (instead of a page that
     * only says "setup required"); Settings > Connect an app says it is coming.
     */
    private function visible(array $item, array $permissions): bool
    {
        if (isset($item['permission']) && ! collect((array) $item['permission'])->contains(fn (string $code) => $this->rbac->allows($permissions, $code))) {
            return false;
        }

        if (($item['ready'] ?? null) === 'broadcast' && ! MsgKingApiGateway::readyFor((int) session('active_business_id'))) {
            return false;
        }

        return ! isset($item['setup']) || $this->configured($item['setup']);
    }

    /** @return array<string, mixed> what the menu item component needs */
    private function present(string $key, string $section, array $item, Request $request): array
    {
        $active = (isset($item['active']) && $request->is(...(array) $item['active']))
            || (isset($item['active_route']) && $request->routeIs($item['active_route']));
        if (isset($item['inactive']) && $request->is(...(array) $item['inactive'])) {
            $active = false;
        }

        return [
            'key' => $key,
            'section' => $section,
            'label' => $item['label'],
            'icon' => $item['icon'],
            'href' => self::href($item),
            'active' => $active,
            'soon' => match ($item['soon'] ?? null) {
                'video' => ! $this->features->video(),
                'voice' => ! $this->features->voice(),
                default => false,
            },
            'badge' => null,
            'keywords' => $item['keywords'] ?? '',
        ];
    }

    private static function href(array $item): string
    {
        return isset($item['route']) ? route($item['route']) : $item['href'];
    }

    private function configured(string $service): bool
    {
        return $service === 'linkedin' ? LinkedInOAuthService::configured() : SocialOAuthService::configured($service);
    }
}
