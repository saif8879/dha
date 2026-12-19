import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/storage/secure_storage_service.dart';
import 'package:dhanode_app/features/billing/presentation/screens/package_checkout_screen.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'support/fixture_adapter.dart';

const _plans = [
  {
    'code': 'launch',
    'name': 'Launch',
    'price_minor': 99900,
    'price_usd_minor': 1100,
    'currency': 'INR',
  },
];

/// What POST /businesses/{business}/subscription/preview-change answers (BundleCheckout::buildPackage summary).
Map<String, dynamic> _summary(String currency) {
  final india = currency == 'INR';
  final base = india ? 99900 : 1100;
  return {
    'plan': 'launch',
    'plan_name': 'Launch',
    'currency': currency,
    'items': [
      {'type': 'base', 'name': 'Launch monthly fee', 'quantity': 1, 'amount_minor': base},
    ],
    'subtotal_minor': base,
    'discount_minor': 0,
    'taxable_minor': base,
    'tax_minor': india ? 17982 : 0,
    'tax_lines': india
        ? [
            {'type': 'tax', 'name': 'CGST (9%)', 'amount_minor': 8991, 'place_of_supply': 'Maharashtra'},
            {'type': 'tax', 'name': 'SGST (9%)', 'amount_minor': 8991, 'place_of_supply': 'Maharashtra'},
          ]
        : [],
    'total_minor': india ? 117882 : 1100,
    'coupon': null,
    'quote': 'signed-quote',
  };
}

/// Opens the package list for a business the server bills in [currency]; returns the requests the screen made.
Future<List<RequestOptions>> _pump(WidgetTester tester, String currency) async {
  SharedPreferences.setMockInitialValues({});
  FlutterSecureStorage.setMockInitialValues({});
  await StorageService().init();
  await StorageService().saveToken('fixture-token');
  await StorageService().saveActiveBusiness('biz-1');

  final calls = <RequestOptions>[];
  final api = ApiClient().rawDio;
  final original = api.httpClientAdapter;
  addTearDown(() => api.httpClientAdapter = original);
  api.httpClientAdapter = FixtureAdapter((options) async {
    calls.add(options);
    if (options.path == '/plans') {
      return fixtureResponse(200, {'success': true, 'data': _plans});
    }
    if (options.path == '/businesses/biz-1/credits') {
      return fixtureResponse(200, {
        'success': true,
        'data': {
          'package': {'code': null, 'name': 'No active package'},
          'billing': {
            'country': currency == 'USD' ? 'US' : 'IN',
            'currency': currency,
            'gst_percent': currency == 'USD' ? 0 : 18,
          },
        },
      });
    }
    if (options.path == '/businesses/biz-1/subscription/preview-change') {
      return fixtureResponse(200, {'success': true, 'data': _summary(currency)});
    }
    return fixtureResponse(404, {'success': false, 'message': 'Unexpected ${options.path}'});
  });

  tester.view.physicalSize = const Size(800, 1600);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);
  await tester.pumpWidget(const MaterialApp(home: PackagePlansScreen()));
  await tester.pumpAndSettle();
  return calls;
}

Finder _row(String label) => find.widgetWithText(ListTile, label);

void main() {
  testWidgets('a business billed in India sees rupees, 18% GST and the total before paying', (tester) async {
    final calls = await _pump(tester, 'INR');

    expect(find.byType(DropdownButtonFormField<String>), findsNothing, reason: 'the server picks the currency');
    expect(find.textContaining('billed in India'), findsOneWidget);
    expect(find.text('₹999 per month + 18% GST'), findsOneWidget);

    await tester.tap(find.text('Choose'));
    await tester.pumpAndSettle();

    final preview = calls.lastWhere((c) => c.path.endsWith('/preview-change'));
    expect((preview.data as Map)['currency'], 'INR');
    expect(find.descendant(of: _row('Base price'), matching: find.text('₹999')), findsOneWidget);
    expect(find.descendant(of: _row('GST (18%)'), matching: find.text('₹179.82')), findsOneWidget);
    expect(find.descendant(of: _row('CGST (9%)'), matching: find.text('₹89.91')), findsOneWidget);
    expect(find.descendant(of: _row('SGST (9%)'), matching: find.text('₹89.91')), findsOneWidget);
    expect(find.descendant(of: _row('Total payable'), matching: find.text('₹1,178.82')), findsOneWidget);
    expect(find.text('Billed in India, in rupees. Place of supply · Maharashtra.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('a business billed outside India sees US dollars and no GST', (tester) async {
    final calls = await _pump(tester, 'USD');

    expect(find.textContaining('billed outside India'), findsOneWidget);
    expect(find.text('\$11 per month, no GST'), findsOneWidget);

    await tester.tap(find.text('Choose'));
    await tester.pumpAndSettle();

    final preview = calls.lastWhere((c) => c.path.endsWith('/preview-change'));
    expect((preview.data as Map)['currency'], 'USD');
    expect(find.descendant(of: _row('Base price'), matching: find.text('\$11')), findsOneWidget);
    expect(find.descendant(of: _row('GST'), matching: find.text('Not charged')), findsOneWidget);
    expect(find.textContaining('GST (18%)'), findsNothing);
    expect(find.descendant(of: _row('Total payable'), matching: find.text('\$11')), findsOneWidget);
    expect(find.text('Billed outside India, in US dollars. No Indian GST is charged.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
