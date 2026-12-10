import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/website_training_screen.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/youtube_publish_screen.dart';

void main() {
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
