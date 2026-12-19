import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/generated_videos_screen.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/website_training_screen.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/youtube_publish_screen.dart';

class _PublishingTenant extends TenantNotifier {
  _PublishingTenant() {
    final business = BusinessModel(id: 'business', name: 'Dhanode');
    state =
        TenantState(activeBusiness: business, availableBusinesses: [business]);
  }
}

void main() {
  // The YouTube screens read the sign-in state; with nothing stored it is "signed out" and the server decides.
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
  });

  void api(Object? Function(RequestOptions) data) {
    ApiClient().rawDio.interceptors.clear();
    ApiClient().rawDio.interceptors.add(InterceptorsWrapper(
        onRequest: (r, h) => h.resolve(Response(
                requestOptions: r,
                statusCode: 200,
                data: {
                  'success': true,
                  'data': r.path == '/businesses' ? [] : data(r)
                }))));
  }

  Future<void> show(WidgetTester tester, Widget widget) async {
    tester.view.physicalSize = const Size(360, 850);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(ProviderScope(child: MaterialApp(home: widget)));
    await tester.pumpAndSettle();
  }

  testWidgets(
      'YouTube setup missing is actionable and does not show upload form',
      (tester) async {
    api((r) => {'configured': false, 'connection': null, 'posts': []});
    await show(tester,
        const YouTubePublishScreen(businessId: 'business', assetId: 'video'));
    expect(find.textContaining('Administrator setup required'), findsOneWidget);
    expect(find.text('Upload video now'), findsNothing);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('Empty library opens channel management', (tester) async {
    api((r) => r.path.endsWith('/generated-videos')
        ? []
        : {'configured': true, 'connection': null, 'posts': []});
    await tester.pumpWidget(ProviderScope(
        overrides: [tenantProvider.overrideWith((ref) => _PublishingTenant())],
        child: const MaterialApp(home: GeneratedVideosScreen())));
    await tester.pumpAndSettle();
    expect(find.text('No generated videos yet.'), findsOneWidget);
    await tester.tap(find.text('YouTube Publishing'));
    await tester.pumpAndSettle();
    expect(find.text('Connect YouTube'), findsOneWidget);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('YouTube works before selecting a video', (tester) async {
    api((r) => {'configured': true, 'connection': null, 'posts': []});
    await show(tester, const YouTubePublishScreen(businessId: 'business'));
    expect(find.text('Connect YouTube'), findsOneWidget);
    api((r) => {
          'configured': true,
          'connection': {
            'status': 'connected',
            'channel_title': 'Demo channel'
          },
          'posts': []
        });
    await tester.tap(find.text('Refresh connection'));
    await tester.pumpAndSettle();
    expect(find.text('Demo channel'), findsOneWidget);
    expect(find.text('Upload video now'), findsNothing);
    expect(find.textContaining('completed video'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets(
      'Connected YouTube shows manual upload and IST schedule without overflow',
      (tester) async {
    api((r) => {
          'configured': true,
          'connection': {
            'status': 'connected',
            'channel_title': 'My business YouTube channel'
          },
          'posts': []
        });
    await show(tester,
        const YouTubePublishScreen(businessId: 'business', assetId: 'video'));
    expect(find.text('My business YouTube channel'), findsOneWidget);
    final schedule = find.byType(SwitchListTile);
    await tester.ensureVisible(schedule);
    await tester.tap(schedule);
    await tester.pumpAndSettle();
    expect(find.text('Select date & time (IST)'), findsOneWidget);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets(
      'Website import validates URL and displays review before approval',
      (tester) async {
    var approved = false;
    api((r) {
      if (r.path.endsWith('/approve')) {
        approved = true;
        return {};
      }
      if (r.path.endsWith('/knowledge-sources')) return {'data': []};
      return {
        'id': 1,
        'public_id': 'source',
        'title': 'Business services',
        'source_type': 'website',
        'status': approved ? 'approved' : 'pending_approval',
        'documents': [
          {
            'content':
                'Installation, pricing and service hours extracted from the website.'
          }
        ]
      };
    });
    await show(tester, const WebsiteTrainingScreen(businessId: 'business'));
    await tester.tap(find.text('Fetch website content'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Enter a complete public website URL'),
        findsOneWidget);
    await tester.enterText(
        find.byType(TextField), 'https://example.test/services');
    await tester.tap(find.text('Fetch website content'));
    await tester.pumpAndSettle();
    expect(find.text('Approve content & train AI'), findsOneWidget);
    expect(approved, isFalse);
    await tester.ensureVisible(find.text('Approve content & train AI'));
    await tester.tap(find.text('Approve content & train AI'));
    await tester.pumpAndSettle();
    expect(approved, isTrue);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });
}
