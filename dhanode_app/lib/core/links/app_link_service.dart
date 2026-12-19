import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../auth/auth_notifier.dart';
import '../config/app_config.dart';
import '../router/app_router.dart';

/// A verified "open in app" link: https://dhanode.com/open/<destination>?result=&business=
class AppLinkTarget {
  /// Website destination => app screen. Mirrors App\Support\AppLinks::DESTINATIONS on the server.
  static const routes = <String, String>{
    'dashboard': '/dashboard',
    'notifications': '/more/notifications',
    'integrations/linkedin': '/linkedin',
    'integrations/instagram': '/instagram?tab=accounts',
    'integrations/threads': '/threads?tab=accounts',
    'integrations/facebook': '/social?tab=accounts',
    'integrations/social': '/social?tab=accounts',
    'integrations/youtube': '/ai-studio/video-library',
    'integrations/meta-ads': '/marketing/social-accounts',
  };

  static const results = {
    'connected',
    'cancelled',
    'error',
    'permissions',
    'channel',
    'failed',
  };

  static const labels = {
    'linkedin': 'LinkedIn',
    'instagram': 'Instagram',
    'threads': 'Threads',
    'facebook': 'Facebook',
    'social': 'Social Media',
    'youtube': 'YouTube',
    'meta-ads': 'Facebook Ads',
  };

  final String destination;
  final String location;

  /// For integrations: the provider whose sign-in finished.
  final String? provider;
  final String? result;

  /// Public id of the business the sign-in was for.
  final String? business;

  const AppLinkTarget._(this.destination, this.location, this.provider,
      this.result, this.business);

  /// Hosts the app accepts links from: the production host the manifest claims and the API host of this build.
  static Set<String> get hosts =>
      {'dhanode.com', Uri.parse(AppConfig.apiBaseUrl).host};

  /// Null for anything that is not one of our https /open/ links.
  static AppLinkTarget? parse(Uri? uri) {
    if (uri == null ||
        uri.scheme != 'https' ||
        !hosts.contains(uri.host.toLowerCase()) ||
        uri.pathSegments.isEmpty ||
        uri.pathSegments.first != 'open') {
      return null;
    }
    final rest = uri.pathSegments.skip(1).where((s) => s.isNotEmpty).toList();
    final destination = rest.isEmpty ? 'dashboard' : rest.join('/');
    final location = routes[destination];
    if (location == null) return null;
    final result = uri.queryParameters['result'];
    final business = uri.queryParameters['business'];
    return AppLinkTarget._(
      destination,
      location,
      destination.startsWith('integrations/') ? rest.last : null,
      results.contains(result) ? result : null,
      business != null && RegExp(r'^[A-Za-z0-9_-]{1,64}$').hasMatch(business)
          ? business
          : null,
    );
  }

  String get label => labels[provider] ?? 'Dhanode';

  /// What to tell the person when they land on the screen from a sign-in page. The screen
  /// itself loads the real status from the server; the link only says the sign-in ended.
  String? get notice => switch (result) {
        null => null,
        'cancelled' => '$label sign-in was cancelled. Nothing was changed.',
        'permissions' =>
          'Some $label permissions were not granted. Connect again and allow them.',
        _ => 'Back from $label sign-in. Showing the latest connection status.',
      };
}

/// Receives Android App Links from the platform (MainActivity) and opens the matching screen.
///
/// * A screen that started a sign-in for that provider is told directly and refreshes in place,
///   so nothing it pushed on top is lost.
/// * Signed out, or still restoring the session: the link waits and opens after sign-in.
/// * Otherwise the app goes to `/app-link`, which switches to the link's business when the
///   person belongs to it and then opens the screen.
class AppLinkService {
  AppLinkService({required this.router, required this.isSignedIn});

  static const _channel = MethodChannel('com.dhanode.ai/app_links');

  final GoRouter router;
  final bool Function() isSignedIn;

  static final Map<String, void Function(AppLinkTarget target)> _awaiting = {};
  static String? _pending;

  /// A screen that opened a sign-in for [provider] wants the return link instead of a navigation.
  /// Call the returned function to stop listening (on dispose).
  static VoidCallback awaitSignIn(
      String provider, void Function(AppLinkTarget target) onReturn) {
    _awaiting[provider] = onReturn;
    return () {
      if (identical(_awaiting[provider], onReturn)) _awaiting.remove(provider);
    };
  }

  /// The location of a link that arrived before sign-in, once. Used by the router after sign-in.
  static String? takePending() {
    final pending = _pending;
    _pending = null;
    return pending;
  }

  /// Keeps one of our links to open after sign-in. Anything else is ignored.
  static void keepForLater(Uri link) {
    if (AppLinkTarget.parse(link) != null) _pending = handoffLocation(link);
  }

  @visibleForTesting
  static void resetForTest() {
    _awaiting.clear();
    _pending = null;
  }

  static String handoffLocation(Uri link) =>
      Uri(path: '/app-link', queryParameters: {'u': link.toString()})
          .toString();

  Future<void> start() async {
    _channel.setMethodCallHandler((call) async {
      if (call.method == 'onLink' && call.arguments is String) {
        handle(Uri.tryParse(call.arguments as String));
      }
      return null;
    });
    try {
      final initial = await _channel.invokeMethod<String>('initialLink');
      if (initial != null) handle(Uri.tryParse(initial));
    } on MissingPluginException catch (_) {
      // iOS and tests: no App Links channel.
    } on PlatformException catch (_) {}
  }

  void dispose() => _channel.setMethodCallHandler(null);

  /// Returns true when the link was ours and was acted on.
  bool handle(Uri? link) {
    final target = AppLinkTarget.parse(link);
    if (target == null) return false;
    final waiting = target.provider == null ? null : _awaiting[target.provider];
    if (waiting != null && isSignedIn()) {
      _awaiting.remove(target.provider);
      waiting(target);
      return true;
    }
    if (isSignedIn()) {
      router.go(handoffLocation(link!));
    } else {
      // Opens after the session is restored or after sign-in (see the router's redirect).
      keepForLater(link!);
    }
    return true;
  }
}

final appLinkServiceProvider = Provider<AppLinkService>((ref) {
  final service = AppLinkService(
    router: ref.watch(routerProvider),
    isSignedIn: () => ref.read(authProvider).isAuthenticated,
  );
  unawaited(service.start());
  ref.onDispose(service.dispose);
  return service;
});
