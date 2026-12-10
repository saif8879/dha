import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/features/more/presentation/notification_destination.dart';
import 'package:dhanode_app/features/more/presentation/screens/app_settings_screens.dart';

void main() {
  test('Every lead event opens its own lead', () {
    for (final type in [
      'new_lead',
      'lead_assigned',
      'hot_lead',
      'warm_lead',
      'cold_lead',
      'lead_won',
      'lead_status_changed'
    ]) {
      final notification = {
        'type': type,
        'data': {
          'category': 'lead',
          'lead_id': '01TESTLEAD',
          'message': 'Video product enquiry'
        }
      };
      expect(
          NotificationDestination.kindFor(notification), NotificationKind.lead);
      expect(NotificationDestination.routeFor(notification),
          '/leads/detail/01TESTLEAD');
    }
  });

  testWidgets('Lead preferences load and save all statuses on a narrow screen',
      (tester) async {
    tester.view.physicalSize = const Size(360, 1000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    Map<String, dynamic>? saved;
    ApiClient().rawDio.interceptors.clear();
    ApiClient().rawDio.interceptors.add(InterceptorsWrapper(onRequest: (r, h) {
      if (r.method == 'PUT') saved = Map<String, dynamic>.from(r.data as Map);
      h.resolve(Response(requestOptions: r, statusCode: 200, data: {
        'success': true,
        'data': [
          {'notification_type': 'warm_lead', 'in_app_enabled': '0'}
        ]
      }));
    }));
    final router = GoRouter(routes: [
      GoRoute(
          path: '/',
          builder: (c, s) => Scaffold(
              body: TextButton(
                  onPressed: () => c.push('/prefs'),
                  child: const Text('Open preferences')))),
      GoRoute(
          path: '/prefs',
          builder: (c, s) => const NotificationPreferencesScreen()),
    ]);
    addTearDown(router.dispose);
    await tester.pumpWidget(MaterialApp.router(routerConfig: router));
    await tester.tap(find.text('Open preferences'));
    await tester.pumpAndSettle();
    for (final label in [
      'Warm Lead',
      'Cold Lead',
      'Won Lead',
      'Other Status Changes'
    ]) {
      expect(find.text(label), findsOneWidget);
    }
    expect(find.text('96 / 120'), findsNothing);
    final warmRow = find
        .ancestor(of: find.text('Warm Lead'), matching: find.byType(Row))
        .first;
    final warmSwitch =
        find.descendant(of: warmRow, matching: find.byType(Switch));
    expect(tester.widget<Switch>(warmSwitch).value, isFalse);
    await tester.tap(warmSwitch);
    await tester.ensureVisible(find.text('Save Preferences'));
    await tester.tap(find.text('Save Preferences'));
    await tester.pumpAndSettle();
    final preferences = saved!['preferences'] as List;
    expect(
        preferences
            .where((p) => p['notification_type'] == 'warm_lead')
            .single['in_app_enabled'],
        isTrue);
    expect(
        preferences.map((p) => p['notification_type']),
        containsAll([
          'new_lead',
          'lead_assigned',
          'hot_lead',
          'warm_lead',
          'cold_lead',
          'lead_won',
          'lead_status_changed'
        ]));
    expect(tester.takeException(), isNull);
  });
}
