import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/features/leads/presentation/screens/followups_screen.dart';

class _Tenant extends TenantNotifier {
  _Tenant() {
    final b = BusinessModel(id: 'biz', name: 'Follow-up business');
    state = TenantState(activeBusiness: b, availableBusinesses: [b]);
  }
}

void main() {
  late List<RequestOptions> requests;
  setUp(() {
    requests = [];
    ApiClient().rawDio.interceptors.clear();
    ApiClient().rawDio.interceptors.add(InterceptorsWrapper(onRequest: (r, h) {
      requests.add(r);
      h.resolve(Response(requestOptions: r, statusCode: 200, data: {
        'success': true,
        'data': r.method == 'GET'
            ? {
                'can_schedule': true,
                'default_assigned_to': 7,
                'employees': [
                  {'id': 7, 'name': 'Lead owner'},
                  {'id': 8, 'name': 'Another employee'}
                ],
                'counts': {
                  'today': 1,
                  'upcoming': 2,
                  'overdue': 1,
                  'history': 3
                },
                'items': {
                  'last_page': 2,
                  'data': [
                    {
                      'id': 4,
                      'lead_name': 'Customer',
                      'followup_type': 'call',
                      'assigned_name': 'Lead owner',
                      'assigned_to': 7,
                      'scheduled_at': '2026-09-13T11:00:00+05:30',
                      'display_status': 'overdue',
                      'status': 'pending',
                      'notes': 'Confirm quantity',
                      'can_act': true,
                    }
                  ]
                }
              }
            : {'id': 4}
      }));
    }));
  });
  Future<void> mount(WidgetTester tester, Widget widget) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(ProviderScope(
        overrides: [tenantProvider.overrideWith((ref) => _Tenant())],
        child: MaterialApp(home: widget)));
    await tester.pumpAndSettle();
  }

  testWidgets('lists groups, pages and saves done result on the same screen',
      (tester) async {
    await mount(tester, const FollowupsScreen());
    expect(find.text('Today (1)'), findsOneWidget);
    expect(find.text('13 Sep 2026, 11:00 AM IST'), findsOneWidget);
    await tester.tap(find.text('Mark done'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(find.text('Please enter a short result or reason'), findsOneWidget);
    await tester.enterText(
        find.byType(TextFormField), 'Interested; send quotation');
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    final put = requests.firstWhere((r) => r.method == 'PUT');
    expect(put.path, '/businesses/biz/followups/4');
    expect(put.data['result_note'], 'Interested; send quotation');
    expect(
        find.text('Done — result saved. Schedule the next action when needed.'),
        findsOneWidget);
    await tester.tap(find.byIcon(Icons.chevron_right));
    await tester.pumpAndSettle();
    expect(requests.last.queryParameters['page'], 2);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });
  testWidgets(
      'schedule form defaults employee and requires date, supports reassignment',
      (tester) async {
    await mount(tester, const FollowupsScreen(leadId: 'lead'));
    await tester.tap(find.text('Schedule Follow-up'));
    await tester.pumpAndSettle();
    expect(find.text('Lead owner'), findsWidgets);
    final employee = find.byWidgetPredicate((w) =>
        w is DropdownButtonFormField<int> &&
        w.decoration.labelText == 'Responsible employee');
    tester.widget<DropdownButtonFormField<int>>(employee).onChanged!(8);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(find.text('Choose a date and time.'), findsOneWidget);
    expect(requests.where((r) => r.method == 'POST'), isEmpty);
    await tester.tap(find.text('Choose date & time (IST)'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    final post = requests.firstWhere((r) => r.method == 'POST');
    expect(post.path, '/businesses/biz/leads/lead/followups');
    expect(post.data['assigned_to'], 8);
    expect(post.data['followup_type'], 'call');
    expect(post.data['reminder_minutes'], 15);
    expect(post.data['request_key'], isNotEmpty);
    expect(post.data.containsKey('auto_reply_enabled'), isFalse);
    expect(DateTime.parse(post.data['scheduled_at']).isUtc, isTrue);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });
  testWidgets(
      'reschedule requests a reason and new date instead of overwriting locally',
      (tester) async {
    await mount(tester, const FollowupsScreen());
    await tester.tap(find.text('Reschedule'));
    await tester.pumpAndSettle();
    await tester.enterText(
        find.byType(TextFormField), 'Customer requested tomorrow');
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(find.text('Choose a date and time.'), findsOneWidget);
    expect(requests.where((r) => r.method == 'PUT'), isEmpty);
    await tester.tap(find.text('Choose date & time (IST)'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('OK'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    final put = requests.firstWhere((r) => r.method == 'PUT');
    expect(put.data['action'], 'reschedule');
    expect(put.data['result_note'], 'Customer requested tomorrow');
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });
}
