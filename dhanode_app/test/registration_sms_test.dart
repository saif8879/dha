import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/storage/secure_storage_service.dart';
import 'package:dhanode_app/core/widgets/dhanode_otp_field.dart';
import 'package:dhanode_app/features/auth/presentation/providers/registration_provider.dart';
import 'package:dhanode_app/features/auth/presentation/screens/verify_otp_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'support/fixture_adapter.dart';

void main() {
  testWidgets('registration verifies only the SMS code on iOS', (tester) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    await StorageService().init();
    final api = ApiClient().rawDio;
    final original = api.httpClientAdapter;
    final calls = <String>[];
    api.httpClientAdapter = FixtureAdapter((options) async {
      calls.add(options.path);
      if (options.path == '/auth/register/start') {
        return fixtureResponse(201, {
          'data': {'registration_token': 'sms-registration-fixture'},
        });
      }
      expectSync(options.path, '/auth/register/verify-mobile');
      expectSync(options.data['otp'], '654321');
      expectSync(options.data['registration_token'], 'sms-registration-fixture');
      return fixtureResponse(200, {
        'data': {'mobile_verified': true},
      });
    });
    final container = ProviderContainer();
    final router = GoRouter(
      routes: [
        GoRoute(path: '/', builder: (_, __) => const VerifyOtpScreen()),
        GoRoute(
          path: '/onboarding/organization',
          builder: (_, __) => const Scaffold(body: Text('Organization step')),
        ),
      ],
    );
    addTearDown(() {
      api.httpClientAdapter = original;
      router.dispose();
      container.dispose();
    });
    await tester.runAsync(
      () => container
          .read(registrationProvider.notifier)
          .startRegistration(
            name: 'SMS Fixture',
            email: 'fixture@example.test',
            mobile: '9000000001',
          ),
    );
    await tester.pumpWidget(
      UncontrolledProviderScope(
        container: container,
        child: MaterialApp.router(routerConfig: router),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Email Verification'), findsNothing);
    expect(find.byType(DhanodeOtpField), findsOneWidget);
    for (var index = 0; index < 6; index++) {
      await tester.enterText(
        find.byType(TextField).at(index),
        '654321'[index],
      );
    }
    await tester.pumpAndSettle();
    expect(
      tester
          .widgetList<TextField>(find.byType(TextField))
          .map((field) => field.controller!.text)
          .join(),
      '654321',
    );
    await tester.ensureVisible(find.text('Verify & Continue'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Verify & Continue'));
    for (
      var frame = 0;
      frame < 30 && !container.read(registrationProvider).mobileVerified;
      frame++
    ) {
      await tester.pump(const Duration(milliseconds: 100));
    }
    expect(
      container.read(registrationProvider).mobileVerified,
      isTrue,
      reason: container.read(registrationProvider).errorMessage,
    );
    await tester.pumpAndSettle();
    expect(find.text('Organization step'), findsOneWidget);
    expect(calls, ['/auth/register/start', '/auth/register/verify-mobile']);
    expect(container.read(registrationProvider).emailVerified, isFalse);
    await tester.pumpWidget(const SizedBox.shrink());
  }, variant: TargetPlatformVariant.only(TargetPlatform.iOS));
}
