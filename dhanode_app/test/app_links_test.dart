import 'package:dhanode_app/core/links/app_link_service.dart';
import 'package:dhanode_app/core/links/provider_links.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

GoRouter _router() => GoRouter(routes: [
      GoRoute(path: '/', builder: (_, __) => const SizedBox()),
      GoRoute(path: '/app-link', builder: (_, __) => const SizedBox()),
    ]);

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('AppLinkTarget', () {
    test('maps our /open/ links to the app screens', () {
      final t = AppLinkTarget.parse(Uri.parse(
          'https://dhanode.com/open/integrations/linkedin?result=connected&business=biz-1'))!;
      expect(t.location, '/linkedin');
      expect(t.provider, 'linkedin');
      expect(t.result, 'connected');
      expect(t.business, 'biz-1');
      expect(
          AppLinkTarget.parse(
                  Uri.parse('https://dhanode.com/open/integrations/instagram'))!
              .location,
          '/instagram?tab=accounts');
      expect(
          AppLinkTarget.parse(
                  Uri.parse('https://dhanode.com/open/integrations/meta-ads'))!
              .location,
          '/marketing/social-accounts');
      expect(AppLinkTarget.parse(Uri.parse('https://dhanode.com/open/'))!.location,
          '/dashboard');
    });

    test('refuses other hosts, schemes, paths and values', () {
      for (final link in [
        'http://dhanode.com/open/dashboard',
        'https://evil.example/open/dashboard',
        'https://dhanode.com.evil.example/open/dashboard',
        'https://dhanode.com/admin/linkedin',
        'https://dhanode.com/open/integrations/unknown',
      ]) {
        expect(AppLinkTarget.parse(Uri.parse(link)), isNull, reason: link);
      }
      final t = AppLinkTarget.parse(Uri.parse(
          'https://dhanode.com/open/integrations/youtube?result=%3Cscript%3E&business=..%2Fx'))!;
      expect(t.result, isNull);
      expect(t.business, isNull);
      expect(t.notice, isNull);
    });

    test('says only that the sign-in ended; the screen loads the real status', () {
      String? notice(String result) => AppLinkTarget.parse(Uri.parse(
              'https://dhanode.com/open/integrations/threads?result=$result'))!
          .notice;
      expect(notice('cancelled'), 'Threads sign-in was cancelled. Nothing was changed.');
      expect(notice('connected'),
          'Back from Threads sign-in. Showing the latest connection status.');
    });
  });

  group('AppLinkService', () {
    setUp(AppLinkService.resetForTest);

    test('a screen waiting for that sign-in gets the link; nothing navigates', () {
      final service = AppLinkService(router: _router(), isSignedIn: () => true);
      String? got;
      final stop =
          AppLinkService.awaitSignIn('linkedin', (t) => got = t.result ?? '');
      expect(
          service.handle(Uri.parse(
              'https://dhanode.com/open/integrations/linkedin?result=cancelled')),
          isTrue);
      expect(got, 'cancelled');
      stop();
      expect(AppLinkService.takePending(), isNull);
    });

    test('signed out: the link waits for sign-in and opens once', () {
      final service = AppLinkService(router: _router(), isSignedIn: () => false);
      service.handle(Uri.parse(
          'https://dhanode.com/open/integrations/threads?result=connected'));
      final pending = AppLinkService.takePending();
      expect(pending, startsWith('/app-link?u='));
      expect(Uri.parse(pending!).queryParameters['u'],
          'https://dhanode.com/open/integrations/threads?result=connected');
      expect(AppLinkService.takePending(), isNull);

      expect(service.handle(Uri.parse('https://example.com/open/dashboard')),
          isFalse);
      expect(AppLinkService.takePending(), isNull);
    });
  });

  group('ProviderLinks', () {
    late List<(Uri, LaunchMode)> calls;
    setUp(() => calls = []);
    tearDown(() {
      ProviderLinks.opener = (uri, mode) => launchUrl(uri, mode: mode);
      ProviderLinks.platformOverride = null;
      ProviderLinks.signInOpener = null;
    });

    test('opens the provider app first, then the browser', () async {
      ProviderLinks.opener = (uri, mode) async {
        calls.add((uri, mode));
        return mode == LaunchMode.externalApplication;
      };
      expect(
          await ProviderLinks.open(
              'linkedin', 'https://www.linkedin.com/feed/update/urn:li:share:1/'),
          ProviderLinkResult.browser);
      expect(calls.map((c) => c.$2), [
        LaunchMode.externalNonBrowserApplication,
        LaunchMode.externalApplication,
      ]);

      calls.clear();
      ProviderLinks.opener = (uri, mode) async {
        calls.add((uri, mode));
        return true;
      };
      expect(
          await ProviderLinks.open('youtube', 'https://www.youtube.com/watch?v=abc'),
          ProviderLinkResult.providerApp);
      expect(calls, hasLength(1));
    });

    test("refuses addresses that are not the provider's own", () async {
      ProviderLinks.opener = (uri, mode) async {
        calls.add((uri, mode));
        return true;
      };
      for (final url in [
        'http://www.linkedin.com/in/x',
        'https://linkedin.com.evil.example/in/x',
        'https://user@www.linkedin.com/in/x',
        'https://www.linkedin.com:8443/in/x',
        'javascript:alert(1)',
        null,
      ]) {
        expect(await ProviderLinks.open('linkedin', url),
            ProviderLinkResult.refused,
            reason: '$url');
      }
      expect(
          await ProviderLinks.open('instagram', 'https://www.facebook.com/p/1'),
          ProviderLinkResult.refused);
      expect(calls, isEmpty);
      expect(ProviderLinks.providerOf('https://www.threads.net/@shop/post/1'),
          'threads');
      expect(ProviderLinks.providerOf('https://evil.example/x'), isNull);
    });

    test('Android sign-in goes to the browser package, never the provider app',
        () async {
      ProviderLinks.platformOverride = TargetPlatform.android;
      final native = <MethodCall>[];
      const channel = MethodChannel('com.dhanode.ai/app_links');
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(channel, (call) async {
        native.add(call);
        return true;
      });
      addTearDown(() => TestDefaultBinaryMessengerBinding
          .instance.defaultBinaryMessenger
          .setMockMethodCallHandler(channel, null));

      final url = Uri.parse(
          'https://www.instagram.com/oauth/authorize?client_id=1&state=abc');
      expect(await ProviderLinks.openSignIn(url), isTrue);
      expect(native.single.method, 'openSignIn');
      expect(native.single.arguments, {'url': url.toString()});

      expect(await ProviderLinks.openSignIn(Uri.parse('http://example.com/')),
          isFalse);
      expect(native, hasLength(1));
    });
  });
}
