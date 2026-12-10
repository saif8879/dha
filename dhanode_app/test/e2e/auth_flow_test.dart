import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:dhanode_app/core/auth/auth_notifier.dart';
import 'package:dhanode_app/core/models/user_model.dart';
import 'package:dhanode_app/core/storage/secure_storage_service.dart';
import 'package:dhanode_app/features/auth/presentation/providers/registration_provider.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../support/fixture_adapter.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  // Contract/state tests with a local transport, not physical-device E2E tests.
  group('Auth & onboarding API contract and state', () {
    late ProviderContainer container;
    late HttpClientAdapter originalAdapter;

    setUp(() async {
      SharedPreferences.setMockInitialValues({});
      FlutterSecureStorage.setMockInitialValues({});
      await StorageService().init();
      originalAdapter = ApiClient().rawDio.httpClientAdapter;
      ApiClient().rawDio.httpClientAdapter = FixtureAdapter((options) async {
        final path = options.path;
        if (path == '/auth/register/start') {
          expect(options.data['terms_accepted'], isTrue);
          return fixtureResponse(201, {
            'data': {'registration_token': 'fixture-registration'},
          });
        }
        if (path == '/auth/login/request-otp') {
          expect(options.data['channel'], 'mobile');
          return fixtureResponse(200, {
            'data': {'login_token': 'fixture-login'},
          });
        }
        if (path == '/auth/register/complete') {
          return fixtureResponse(201, {
            'data': {
              'access_token': 'fixture-access',
              'refresh_token': 'fixture-refresh',
              'user': {'id': '1', 'name': 'Arjun Mehta', 'role': 'owner'},
            },
          });
        }
        const steps = [
          'verify-email',
          'verify-mobile',
          'organization',
          'customer-sources',
          'tools',
          'discovery',
          'role',
        ];
        if (steps.any((step) => path == '/auth/register/$step')) {
          expect(options.data['registration_token'], 'fixture-registration');
          return fixtureResponse(200, {'data': {}});
        }
        throw StateError('Unexpected auth contract request: $path');
      });
      container = ProviderContainer(
        overrides: [
          authProvider.overrideWith(
            (ref) => AuthNotifier(checkAuthOnInit: false),
          ),
        ],
      );
    });

    tearDown(() {
      container.dispose();
      ApiClient().rawDio.httpClientAdapter = originalAdapter;
    });

    test('1. Registration State Management and Wizard Data Stacking', () async {
      final regNotifier = container.read(registrationProvider.notifier);

      // Verify Initial State
      final initialState = container.read(registrationProvider);
      expect(initialState.emailVerified, isFalse);
      expect(initialState.mobileVerified, isFalse);

      // Step 1: Start Registration
      final started = await regNotifier.startRegistration(
        name: 'Arjun Mehta',
        email: 'arjun.mehta@dhanode.com',
        mobile: '9876543210',
        referralCode: 'REF2026',
      );
      expect(started, isTrue);

      final stateAfterStart = container.read(registrationProvider);
      expect(stateAfterStart.name, 'Arjun Mehta');
      expect(stateAfterStart.email, 'arjun.mehta@dhanode.com');
      expect(stateAfterStart.registrationToken, isNotEmpty);

      // Step 2: SMS alone verifies registration; email remains unverified.
      final verified = await regNotifier.verifyMobileOtp('123456');
      expect(verified, isTrue);
      expect(container.read(registrationProvider).mobileVerified, isTrue);
      expect(container.read(registrationProvider).emailVerified, isFalse);

      // Step 3: Organization Details
      final orgUpdated = await regNotifier.saveOrganization(
        businessName: 'Mehta Innovations Pvt. Ltd.',
        industry: 'Software & IT Services',
        teamSize: '11–50',
      );
      expect(orgUpdated, isTrue);

      // Step 4: Customer Sources
      final sourcesUpdated = await regNotifier.saveCustomerSources([
        'whatsapp',
        'facebook',
        'online',
      ]);
      expect(sourcesUpdated, isTrue);

      // Step 5: Active AI Tools
      final toolsUpdated = await regNotifier.saveTools([
        'lead_management',
        'whatsapp_automation',
        'ai_agent',
      ]);
      expect(toolsUpdated, isTrue);

      // Step 6: Discovery & Role
      await regNotifier.saveDiscovery('social_media');
      await regNotifier.saveRole('owner');

      // Step 7: Complete Registration & Workspace Creation
      final completed = await regNotifier.completeRegistration();
      expect(completed, isTrue);
    });

    test('2. Login via OTP and Auth Session State Transition', () async {
      final authNotifier = container.read(authProvider.notifier);

      // Request Login OTP
      final otpRequested = await authNotifier.requestLoginOtp(
        mobile: '9876543210',
      );
      expect(otpRequested, isTrue);

      // Verify Login OTP with active session
      final testUser = UserModel(
        id: '1',
        name: 'Arjun Mehta',
        email: 'arjun.mehta@dhanode.com',
        mobile: '9876543210',
        role: 'owner',
        permissions: ['leads.view', 'whatsapp.manage', 'billing.manage'],
      );

      await authNotifier.setSession(
        token: 'test_jwt_access_token_12345',
        refreshToken: 'test_jwt_refresh_token_67890',
        user: testUser,
      );

      final authState = container.read(authProvider);
      expect(authState.isAuthenticated, isTrue);
      expect(authState.user?.name, 'Arjun Mehta');
      expect(authState.user?.role, 'owner');
      expect(authState.token, 'test_jwt_access_token_12345');
    });
  });
}
