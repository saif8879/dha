import 'package:dio/dio.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/core/theme/app_theme.dart';
import 'package:dhanode_app/features/voice/presentation/voice_calling_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class _VoiceTenant extends TenantNotifier {
  _VoiceTenant() {
    final business =
        BusinessModel(id: 'voice-test', name: 'Voice test business');
    state =
        TenantState(activeBusiness: business, availableBusinesses: [business]);
  }
}

void main() {
  testWidgets(
      'voice workspace exposes four tabs, blocks unconfigured calling and fits mobile',
      (tester) async {
    tester.view.physicalSize = const Size(360, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    final dio = ApiClient().rawDio;
    final original = dio.interceptors.toList();
    dio.interceptors.clear();
    dio.interceptors.add(InterceptorsWrapper(onRequest: (request, handler) {
      final overview = request.path.endsWith('/voice-calling');
      handler.resolve(Response(requestOptions: request, statusCode: 200, data: {
        'success': true,
        'data': overview
            ? {
                'configured': false,
                'can_manage': true,
                'can_approve': true,
                'stats': {'campaigns': 0, 'awaiting_report': 0},
                'status_breakdown': [],
                'dtmf_breakdown': [],
              }
            : request.path.endsWith('/campaigns')
                ? {
                    'data': [
                      {
                        'public_id': 'draft-1',
                        'name': 'Draft campaign',
                        'status': 'draft',
                        'start_date': '2026-09-11',
                        'end_date': '2026-09-12',
                        'start_time': '12:00:00',
                        'is_dtmf': true
                      }
                    ],
                    'current_page': 1,
                    'last_page': 1,
                  }
                : {
                    'data': [],
                    'current_page': 1,
                    'last_page': 1,
                    'wallet_balance': 0
                  },
      }));
    }));
    addTearDown(() {
      dio.interceptors.clear();
      dio.interceptors.addAll(original);
    });
    await tester.pumpWidget(ProviderScope(
        overrides: [tenantProvider.overrideWith((ref) => _VoiceTenant())],
        child: MaterialApp(
            theme: DhanodeTheme.lightTheme, home: const VoiceCallingScreen())));
    await tester.pumpAndSettle();
    expect(find.textContaining('Calling setup pending'), findsOneWidget);
    expect(tester.takeException(), isNull);
    await tester.tap(find.text('Templates'));
    await tester.pumpAndSettle();
    expect(find.text('Upload voice template'), findsOneWidget);
    await tester.tap(find.text('Upload voice template'));
    await tester.pumpAndSettle();
    expect(find.textContaining('up to 30 seconds'), findsOneWidget);
    await tester.tap(find.byIcon(Icons.close).last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Campaigns'));
    await tester.pumpAndSettle();
    expect(
        tester
            .widget<FilledButton>(
                find.widgetWithText(FilledButton, 'Register campaign'))
            .onPressed,
        isNull);
    await tester.ensureVisible(find.text('Reports').first);
    await tester.tap(find.text('Reports').first);
    await tester.pumpAndSettle();
    expect(find.text('Export CSV'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
