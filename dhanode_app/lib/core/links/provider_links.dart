import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

/// Where an "Open in …" link ended up.
enum ProviderLinkResult { providerApp, browser, refused, failed }

typedef UrlOpener = Future<bool> Function(Uri uri, LaunchMode mode);
typedef SignInOpener = Future<bool> Function(Uri uri);

/// Opening social posts, videos, profiles and pages, and starting provider sign-in.
///
/// "Open in app" and "Connect account" are deliberately different:
/// * [open] hands an exact https page to the provider's official app when it is
///   installed and handles that address, otherwise to the system browser.
/// * [openSignIn] always uses a system browser session (Custom Tab on Android,
///   Safari view on iOS) so the provider's app cannot catch the sign-in page and
///   strand the person outside the OAuth flow.
class ProviderLinks {
  ProviderLinks._();

  /// The official https hosts each provider's links may use. Anything else is refused.
  static const hosts = <String, Set<String>>{
    'linkedin': {'www.linkedin.com', 'linkedin.com'},
    'youtube': {
      'www.youtube.com',
      'youtube.com',
      'm.youtube.com',
      'youtu.be',
      'studio.youtube.com',
    },
    'instagram': {'www.instagram.com', 'instagram.com'},
    'threads': {
      'www.threads.net',
      'threads.net',
      'www.threads.com',
      'threads.com',
    },
    'facebook': {
      'www.facebook.com',
      'facebook.com',
      'm.facebook.com',
      'business.facebook.com',
    },
    'meta-ads': {
      'adsmanager.facebook.com',
      'business.facebook.com',
      'www.facebook.com',
    },
  };

  @visibleForTesting
  static UrlOpener opener = (uri, mode) => launchUrl(uri, mode: mode);

  @visibleForTesting
  static SignInOpener? signInOpener;

  @visibleForTesting
  static TargetPlatform? platformOverride;

  static const _channel = MethodChannel('com.dhanode.ai/app_links');

  /// The link as an official https address of [provider], or null.
  static Uri? safeUri(String provider, Object? url) {
    final uri = Uri.tryParse((url ?? '').toString().trim());
    final allowed = hosts[provider];
    if (uri == null ||
        allowed == null ||
        uri.scheme != 'https' ||
        uri.userInfo.isNotEmpty ||
        (uri.hasPort && uri.port != 443) ||
        !allowed.contains(uri.host.toLowerCase())) {
      return null;
    }
    return uri;
  }

  /// Which provider an address belongs to, for links that do not say (e.g. a pasted permalink).
  static String? providerOf(Object? url) {
    final host = Uri.tryParse((url ?? '').toString().trim())?.host.toLowerCase();
    if (host == null || host.isEmpty) return null;
    for (final entry in hosts.entries) {
      if (entry.key != 'meta-ads' && entry.value.contains(host)) {
        return entry.key;
      }
    }
    return null;
  }

  /// Opens the exact post, video, profile or page: in the provider's official app when the
  /// device has it and it handles this address, otherwise the same page in the browser.
  static Future<ProviderLinkResult> open(String provider, Object? url) async {
    final uri = safeUri(provider, url);
    if (uri == null) return ProviderLinkResult.refused;
    try {
      // Android 11+ and iOS: only a non-browser app (the provider's) may take it.
      if (await opener(uri, LaunchMode.externalNonBrowserApplication)) {
        return ProviderLinkResult.providerApp;
      }
    } catch (_) {
      // No app handles it: fall through to the browser.
    }
    try {
      if (await opener(uri, LaunchMode.externalApplication)) {
        return ProviderLinkResult.browser;
      }
    } catch (_) {}
    return ProviderLinkResult.failed;
  }

  /// A message for a link that could not be opened, or null when it opened.
  static String? failureText(ProviderLinkResult result, String label) =>
      switch (result) {
        ProviderLinkResult.refused =>
          'This is not a $label address, so Dhanode did not open it.',
        ProviderLinkResult.failed =>
          'Could not open $label. Check that a browser is installed.',
        _ => null,
      };

  /// Provider sign-in (OAuth) in a system browser session, never in the provider's app.
  static Future<bool> openSignIn(Uri uri) async {
    if (uri.scheme != 'https') return false;
    final override = signInOpener;
    if (override != null) return override(uri);
    final platform = platformOverride ?? defaultTargetPlatform;
    if (!kIsWeb && platform == TargetPlatform.android) {
      try {
        // Native: a Custom Tab pinned to the default browser package, so an installed
        // LinkedIn/Instagram/Facebook app cannot intercept the sign-in address.
        final opened = await _channel
            .invokeMethod<bool>('openSignIn', {'url': uri.toString()});
        if (opened == true) return true;
      } on MissingPluginException catch (_) {
      } on PlatformException catch (_) {}
    }
    return launchUrl(uri, mode: LaunchMode.inAppBrowserView);
  }
}
