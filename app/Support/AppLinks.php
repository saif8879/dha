<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * "Open in app" links. The Android app claims https://<host>/open/... as App Links,
 * verified through /.well-known/assetlinks.json. Without the app (or on a computer)
 * the same address opens the matching website page, so a link never leads nowhere.
 */
final class AppLinks
{
    public const PREFIX = '/open';

    /** App destination => the website page that shows the same thing. Nothing else is opened. */
    public const DESTINATIONS = [
        'dashboard' => '/dashboard',
        'notifications' => '/admin/integrations-system/notifications',
        'integrations/linkedin' => '/admin/linkedin',
        'integrations/instagram' => '/admin/instagram',
        'integrations/threads' => '/admin/threads',
        'integrations/facebook' => '/admin/social',
        'integrations/social' => '/admin/social',
        'integrations/youtube' => '/admin/youtube',
        'integrations/meta-ads' => '/admin/meta-ads/social-accounts',
    ];

    /** Outcomes an OAuth sign-in can return to the app. Anything else is reported as "error". */
    public const RESULTS = ['connected', 'cancelled', 'error', 'permissions', 'channel', 'failed'];

    private const PACKAGE = '/^[a-zA-Z][a-zA-Z0-9_]*(\.[a-zA-Z][a-zA-Z0-9_]*)+$/';

    private const SHA256 = '/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/';

    /** The Digital Asset Links statements served at /.well-known/assetlinks.json. */
    public static function statements(?string $config = null): array
    {
        $statements = [];
        foreach (self::androidApps($config ?? (string) config('app_links.android', '')) as $package => $fingerprints) {
            $statements[] = [
                'relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => [
                    'namespace' => 'android_app',
                    'package_name' => $package,
                    'sha256_cert_fingerprints' => $fingerprints,
                ],
            ];
        }

        return $statements;
    }

    /**
     * Reads "package=SHA256[,SHA256];package=SHA256". Malformed packages or fingerprints are left out,
     * so one typo cannot publish a statement Android would reject.
     *
     * @return array<string, list<string>>
     */
    public static function androidApps(string $config): array
    {
        $apps = [];
        foreach (preg_split('/\s*;\s*/', trim($config), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $entry) {
            [$package, $list] = array_pad(explode('=', $entry, 2), 2, '');
            $package = trim($package);
            if (! preg_match(self::PACKAGE, $package)) {
                continue;
            }
            foreach (explode(',', $list) as $fingerprint) {
                $fingerprint = strtoupper(trim($fingerprint));
                if (preg_match(self::SHA256, $fingerprint) && ! in_array($fingerprint, $apps[$package] ?? [], true)) {
                    $apps[$package][] = $fingerprint;
                }
            }
        }

        return $apps;
    }

    /** https://<host>/open/<destination>?<query>, or null for a destination the app does not have. */
    public static function url(string $destination, array $query = []): ?string
    {
        $destination = trim($destination, '/');
        if (! array_key_exists($destination, self::DESTINATIONS)) {
            return null;
        }
        $query = array_filter($query, fn ($value) => $value !== null && $value !== '');

        return 'https://'.config('app_links.host').self::PREFIX.'/'.$destination.($query === [] ? '' : '?'.http_build_query($query));
    }

    /** Where a sign-in started in the app returns: its integration screen, the outcome and the business it was for. */
    public static function integrationReturn(string $provider, string $result, ?int $businessId = null): ?string
    {
        $business = $businessId ? DB::table('businesses')->where('id', $businessId)->value('public_id') : null;

        return self::url('integrations/'.$provider, [
            'result' => in_array($result, self::RESULTS, true) ? $result : 'error',
            'business' => $business,
        ]);
    }

    public static function webPath(string $destination): ?string
    {
        return self::DESTINATIONS[trim($destination, '/')] ?? null;
    }

    /**
     * The "Return to Dhanode" button is offered on Android once an app is listed in ANDROID_APP_LINKS,
     * where the link opens the app. Elsewhere the person switches back to the app themselves.
     */
    public static function offersReturn(?string $userAgent): bool
    {
        return is_string($userAgent) && str_contains($userAgent, 'Android') && self::statements() !== [];
    }
}
