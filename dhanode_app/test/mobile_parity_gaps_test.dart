import 'package:dhanode_app/core/auth/auth_notifier.dart';
import 'package:dhanode_app/core/config/app_config.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/models/user_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/network/api_exceptions.dart';
import 'package:dhanode_app/core/storage/secure_storage_service.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/generated_videos_screen.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/youtube_publish_screen.dart';
import 'package:dhanode_app/features/marketing/presentation/screens/marketing_ads_screens.dart';
import 'package:dhanode_app/features/social/data/social_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

class _Tenant extends TenantNotifier {
  _Tenant() {
    final business = BusinessModel(id: 'business', name: 'Dhanode');
    state = TenantState(activeBusiness: business, availableBusinesses: [business]);
  }
}

AuthNotifier _signedIn(List<String> permissions) => AuthNotifier(
    checkAuthOnInit: false,
    initialState: AuthState(
        status: AuthStatus.authenticated,
        user: UserModel(id: 'u1', role: 'employee', permissions: permissions)));

/// Answers every API call from [data]; records the calls.
List<RequestOptions> _api(Object? Function(RequestOptions) data) {
  final calls = <RequestOptions>[];
  final dio = ApiClient().rawDio;
  dio.interceptors.clear();
  dio.interceptors.add(InterceptorsWrapper(onRequest: (r, h) {
    calls.add(r);
    h.resolve(Response(
        requestOptions: r, statusCode: 200, data: {'success': true, 'data': r.path == '/businesses' ? [] : data(r)}));
  }));
  return calls;
}

Future<void> _show(WidgetTester tester, Widget screen, List<String> permissions, {double height = 850}) async {
  tester.view.physicalSize = Size(360, height);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);
  await tester.pumpWidget(ProviderScope(overrides: [
    tenantProvider.overrideWith((ref) => _Tenant()),
    authProvider.overrideWith((ref) => _signedIn(permissions)),
  ], child: MaterialApp(home: screen)));
  await tester.pumpAndSettle();
}

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
  });

  group('large videos go up in parts, like the website', () {
    test('16 MB parts, then the media; progress covers the whole file', () async {
      const size = 40 * 1024 * 1024;
      final parts = <(int, int)>[];
      final progress = <double>[];
      final media = await SocialRepository.sendInParts(
        size: size,
        onProgress: progress.add,
        send: (offset, end, report) async {
          parts.add((offset, end));
          report(1);
          return end == size ? {'id': 'm1'} : {'received': end};
        },
      );
      expect(media['id'], 'm1');
      expect(parts, [
        (0, 16 * 1024 * 1024),
        (16 * 1024 * 1024, 32 * 1024 * 1024),
        (32 * 1024 * 1024, size),
      ]);
      expect(progress.last, 1.0);
    });

    test('a dropped part is sent again; a part the server finds too large is halved', () async {
      const size = 20 * 1024 * 1024;
      final parts = <(int, int)>[];
      final waits = <Duration>[];
      var dropped = false, refused = false;
      final media = await SocialRepository.sendInParts(
        size: size,
        wait: (d) async => waits.add(d),
        send: (offset, end, report) async {
          parts.add((offset, end));
          if (!dropped) {
            dropped = true;
            throw UploadPartException('No connection.');
          }
          if (!refused && end - offset > 8 * 1024 * 1024) {
            refused = true;
            throw UploadPartException('Too large', statusCode: 413);
          }
          return end == size ? {'id': 'm2'} : {'received': end};
        },
      );
      expect(media['id'], 'm2');
      const mb = 1024 * 1024;
      // Dropped and sent again, then refused as too large and halved to 8 MB parts; nothing received is resent.
      expect(parts, [(0, 16 * mb), (0, 16 * mb), (0, 8 * mb), (8 * mb, 16 * mb), (16 * mb, size)]);
      expect(waits, [const Duration(seconds: 1)]);
    });

    test('too many requests waits for Retry-After; a third failure stops', () async {
      final waits = <Duration>[];
      var calls = 0;
      await expectLater(
        SocialRepository.sendInParts(
          size: 1024 * 1024,
          wait: (d) async => waits.add(d),
          send: (offset, end, report) async {
            calls++;
            throw UploadPartException('Slow down', statusCode: 429, retryAfter: const Duration(seconds: 7));
          },
        ),
        throwsA(isA<ApiException>()),
      );
      expect(calls, 3);
      expect(waits, [const Duration(seconds: 7), const Duration(seconds: 7)]);
    });

    test('a server that skips bytes is never trusted', () async {
      await expectLater(
        SocialRepository.sendInParts(
          size: 20 * 1024 * 1024,
          send: (offset, end, report) async => {'received': end - 1},
        ),
        throwsA(isA<ApiException>()),
      );
    });

    test('upload ids are 26 lowercase hex characters, as the server route requires', () {
      for (var i = 0; i < 20; i++) {
        expect(SocialRepository.newUploadId(), matches(RegExp(r'^[a-f0-9]{26}$')));
      }
      expect(SocialRepository.isVideoName('Clip.MOV'), isTrue);
      expect(SocialRepository.isVideoName('photo.jpg'), isFalse);
    });
  });

  group('YouTube follows the same permissions as the website and API', () {
    test('an upload waiting more than 10 minutes gets the "still waiting" note', () {
      final now = DateTime.utc(2026, 12, 19, 10);
      expect(youTubeStillQueued({'status': 'queued', 'created_at': '2026-12-19T09:45:00Z'}, now), isTrue);
      expect(youTubeStillQueued({'status': 'queued', 'created_at': '2026-12-19T09:55:00Z'}, now), isFalse);
      expect(youTubeStillQueued({'status': 'uploaded', 'created_at': '2026-12-19T09:00:00Z'}, now), isFalse);
    });

    testWidgets('without content.create: no connect, no upload, an explanation instead', (tester) async {
      _api((r) => {'configured': true, 'connection': null, 'posts': []});
      await _show(tester, const YouTubePublishScreen(businessId: 'business', assetId: 'video'), ['videos.create']);
      final connect = tester.widget<FilledButton>(
          find.ancestor(of: find.text('Connect YouTube'), matching: find.byWidgetPredicate((w) => w is FilledButton)));
      expect(connect.onPressed, isNull);
      expect(find.textContaining('cannot connect a channel or upload videos'), findsOneWidget);
      await tester.pumpWidget(const SizedBox());
    });

    testWidgets('failed upload: retry only with content.update; stuck upload explained', (tester) async {
      _api((r) => {
            'configured': true,
            'connection': {'status': 'connected', 'channel_title': 'Shop'},
            'posts': [
              {'public_id': 'p1', 'title': 'Failed one', 'status': 'failed'},
              {'public_id': 'p2', 'title': 'Waiting one', 'status': 'queued', 'created_at': '2020-01-01T00:00:00Z'},
            ],
          });
      // Tall enough that both upload cards are built.
      await _show(tester, const YouTubePublishScreen(businessId: 'business'), ['videos.create', 'content.create'],
          height: 2000);
      expect(find.text('Failed one'), findsOneWidget);
      expect(find.text('Retry existing upload'), findsNothing);
      expect(find.textContaining("Still waiting for the server's upload worker"), findsOneWidget);
      await tester.pumpWidget(const SizedBox());
    });

    testWidgets('video library hides YouTube without videos.create', (tester) async {
      _api((r) => r.path.endsWith('/generated-videos') ? [] : {});
      await _show(tester, const GeneratedVideosScreen(), ['videos.view']);
      expect(find.text('No generated videos yet.'), findsOneWidget);
      expect(find.text('YouTube Publishing'), findsNothing);
      expect(find.byTooltip('Manage YouTube channel'), findsNothing);
      await tester.pumpWidget(const SizedBox());
    });
  });

  group('Meta Ads buttons follow meta.* permissions', () {
    setUp(() async {
      SharedPreferences.setMockInitialValues({AppConfig.storageBusinessKey: 'business'});
      await StorageService().init();
      // The storage keeps its first preferences object, so set the business on it directly.
      await StorageService().saveActiveBusiness('business');
    });

    testWidgets('without meta.update the Facebook account cannot be connected or disconnected', (tester) async {
      _api((r) => [
            {
              'public_id': 'fb1',
              'account_name': 'Shop ads',
              'status': 'connected',
              'token_expires_at': '2020-01-01 00:00:00',
              'ad_account_count': 1,
              'pages': [],
            }
          ]);
      await _show(tester, const SocialConnectedAccountsScreen(), ['meta.view']);
      expect(find.text('Shop ads'), findsOneWidget);
      expect(find.text('Reconnect'), findsNothing);
      expect(find.text('Reconnect / refresh permissions'), findsNothing);
      expect(find.byType(PopupMenuButton<String>), findsNothing);
      await tester.pumpWidget(const SizedBox());
    });

    testWidgets('with meta.update an expired account offers Reconnect', (tester) async {
      _api((r) => [
            {
              'public_id': 'fb1',
              'account_name': 'Shop ads',
              'status': 'connected',
              'token_expires_at': '2020-01-01 00:00:00',
              'ad_account_count': 1,
              'pages': [],
            }
          ]);
      await _show(tester, const SocialConnectedAccountsScreen(), ['meta.view', 'meta.update']);
      expect(find.text('Reconnect'), findsOneWidget);
      expect(find.byType(PopupMenuButton<String>), findsOneWidget);
      await tester.pumpWidget(const SizedBox());
    });

    testWidgets('Launch Ad needs meta.create', (tester) async {
      _api((r) => <dynamic>[]);
      await _show(tester, const MetaAdsManagerScreen(), ['meta.view']);
      expect(find.text('Launch Ad'), findsNothing);
      await tester.pumpWidget(const SizedBox());
    });
  });
}
