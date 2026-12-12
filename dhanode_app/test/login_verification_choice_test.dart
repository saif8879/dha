import 'package:dhanode_app/core/auth/auth_notifier.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/storage/secure_storage_service.dart';
import 'package:dhanode_app/features/auth/presentation/screens/login_otp_screen.dart';
import 'package:dhanode_app/features/auth/presentation/screens/login_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:go_router/go_router.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'support/fixture_adapter.dart';

void main() {
  testWidgets('login opens with mobile SMS and submits the mobile channel',
      (tester) async {
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    await StorageService().init();
    final api = ApiClient().rawDio;
    final original = api.httpClientAdapter;
    final calls = <String>[];
    api.httpClientAdapter = FixtureAdapter((options) async {
      calls.add(options.path);
      expectSync(options.path, '/auth/login/request-otp');
      expectSync(options.data['channel'], 'mobile');
      expectSync(options.data['country_code'], '+91');
      expectSync(options.data['mobile'], '9000000001');
      expectSync(options.data.containsKey('email'), isFalse);
      return fixtureResponse(200, {
        'data': {
          'login_token': 'sms-login-fixture',
          'current_method': 'mobile',
          'masked_destination': '********0001',
        },
      });
    });
    final notifier = AuthNotifier(checkAuthOnInit: false);
    final router = GoRouter(routes: [
      GoRoute(path: '/', builder: (_, __) => const LoginScreen()),
      GoRoute(
        path: '/login-otp',
        builder: (_, __) => const Scaffold(body: Text('SMS verification')),
      ),
    ]);
    addTearDown(() {
      api.httpClientAdapter = original;
      router.dispose();
    });

    await tester.pumpWidget(ProviderScope(
      overrides: [authProvider.overrideWith((ref) => notifier)],
      child: MaterialApp.router(routerConfig: router),
    ));
    await tester.pumpAndSettle();
    expect(find.text('Mobile OTP'), findsOneWidget);
    expect(find.text('Send mobile OTP'), findsOneWidget);
    await tester.enterText(find.byType(TextField).first, '9000000001');
    await tester.ensureVisible(find.text('Send mobile OTP'));
    await tester.tap(find.text('Send mobile OTP'));
    for (var frame = 0; frame < 30; frame++) {
      await tester.pump(const Duration(milliseconds: 100));
      if (find.text('SMS verification').evaluate().isNotEmpty) break;
    }
    expect(find.text('SMS verification'), findsOneWidget);
    expect(notifier.state.activeLoginMethod, 'mobile');
    expect(calls, ['/auth/login/request-otp']);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('OTP screen visibly offers one method and a 2FA switch',
      (tester) async {
    final notifier = AuthNotifier(
      checkAuthOnInit: false,
      initialState: AuthState(
        status: AuthStatus.unauthenticated,
        twoFactorRequired: true,
        availableLoginMethods: const ['email', 'mobile', 'authenticator'],
        maskedLoginDestinations: const {
          'email': 'u***@example.test',
          'mobile': '*********0033',
        },
        activeLoginMethod: 'email',
        maskedLoginDestination: 'u***@example.test',
      ),
    );

    await tester.pumpWidget(
      ProviderScope(
        overrides: [authProvider.overrideWith((ref) => notifier)],
        child: const MaterialApp(
          home: LoginOtpScreen(
            extraData: {'type': 'email', 'contact': 'u***@example.test'},
          ),
        ),
      ),
    );

    expect(find.text('SELECTED METHOD'), findsOneWidget);
    expect(find.text('Email OTP'), findsOneWidget);
    expect(find.text('Switch to Authenticator (2FA)'), findsOneWidget);
    expect(find.text('Trust this device for 30 days'), findsOneWidget);
    expect(
      find.text('Stay signed in without OTP on this device'),
      findsOneWidget,
    );
    expect(
      find.text('Try another way (Email, Mobile or 2FA)'),
      findsOneWidget,
    );

    await tester.tap(find.text('Try another way (Email, Mobile or 2FA)'));
    await tester.pumpAndSettle();
    expect(
      find.text('Choose one verification method to continue.'),
      findsOneWidget,
    );
    expect(find.text('Mobile OTP'), findsOneWidget);
    expect(find.text('Authenticator (2FA)'), findsOneWidget);
    await tester.tap(find.text('Continue'));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Switch to Authenticator (2FA)'));
    await tester.pumpAndSettle();

    expect(find.text('Authenticator Verification'), findsOneWidget);
    expect(find.text('Authenticator (2FA)'), findsOneWidget);
    expect(find.text('6-digit authenticator code'), findsOneWidget);

    final verificationStack = tester.widget<Stack>(
      find.byKey(const ValueKey('login-verification-full-height-stack')),
    );
    expect(verificationStack.fit, StackFit.expand);
    expect(
      tester
          .getBottomRight(
            find.byKey(const ValueKey('login-verification-full-height-stack')),
          )
          .dy,
      tester.getBottomRight(find.byType(Scaffold)).dy,
    );

    await tester.pumpWidget(const SizedBox.shrink());
  });
}
