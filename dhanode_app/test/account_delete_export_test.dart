import 'package:dhanode_app/core/auth/auth_notifier.dart';
import 'package:dhanode_app/core/config/app_config.dart';
import 'package:dhanode_app/core/models/user_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/storage/secure_storage_service.dart';
import 'package:dhanode_app/features/more/data/privacy_repository.dart';
import 'package:dhanode_app/features/more/presentation/screens/account_security_screens.dart';
import 'package:dhanode_app/features/more/presentation/screens/app_settings_screens.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'support/fixture_adapter.dart';

const _scheduledAt = '2027-01-09T10:00:00+00:00';

Map<String, dynamic> _deletion({
  String status = 'scheduled',
  String scope = 'account',
}) =>
    {
      'id': '01DELETION',
      'status': status,
      'scope': scope,
      'requested_at': '2026-12-10T10:00:00+00:00',
      'scheduled_deletion_at': _scheduledAt,
      'cancellation_deadline': status == 'scheduled' ? _scheduledAt : null,
      'cancelled_at': null,
      'completed_at': null,
    };

Map<String, dynamic> _export(
  String status, {
  String scope = 'personal',
  bool securityLog = false,
  String? downloadUrl,
  String? failureReason,
}) =>
    {
      'id': '01EXPORT',
      'status': status,
      'scope': scope,
      'include_security_log': securityLog,
      'created_at': '2026-12-10T10:00:00+00:00',
      'completed_at': status == 'ready' ? '2026-12-10T10:02:00+00:00' : null,
      'expires_at': status == 'ready' ? '2026-12-17T10:02:00+00:00' : null,
      'failure_reason': failureReason,
      'download_url': downloadUrl,
      'download_url_expires_at': null,
    };

Map<String, dynamic> _privacy({Object? deletion, Object? export}) => {
      'data': {
        'data_exports': export == null ? 0 : 1,
        'deletion_request': deletion,
        'latest_export': export,
      },
    };

ResponseBody _error(int status, String message) =>
    fixtureResponse(status, {'success': false, 'message': message});

/// A link on the server the app is configured for, like the real API returns.
String _downloadLink() {
  final api = Uri.parse(AppConfig.apiBaseUrl);
  return api
      .replace(
          path: '${api.path}/data-exports/01EXPORT/download',
          query: 'expires=1&signature=fixture')
      .toString();
}

class _Call {
  _Call(this.method, this.path, this.data, this.idempotencyKey);
  final String method;
  final String path;
  final dynamic data;
  final String? idempotencyKey;

  @override
  String toString() => '$method $path';
}

class _Harness {
  final calls = <_Call>[];
  List<String> get log => calls.map((call) => '$call').toList();
}

/// Routes every API call of the screen to [respond]; nothing leaves the test.
Future<_Harness> _pumpScreen(
  WidgetTester tester, {
  required Widget screen,
  required String role,
  required Future<ResponseBody> Function(_Call call) respond,
}) async {
  SharedPreferences.setMockInitialValues({});
  FlutterSecureStorage.setMockInitialValues({});
  await StorageService().init();
  await StorageService().saveToken('fixture-token');

  final harness = _Harness();
  final api = ApiClient().rawDio;
  final original = api.httpClientAdapter;
  api.httpClientAdapter = FixtureAdapter((options) async {
    final call = _Call(
      options.method,
      options.path,
      options.data,
      options.headers['Idempotency-Key']?.toString(),
    );
    harness.calls.add(call);
    return respond(call);
  });

  final notifier = AuthNotifier(
    checkAuthOnInit: false,
    initialState: AuthState(
      status: AuthStatus.authenticated,
      token: 'fixture-token',
      user: UserModel(
        id: '1',
        name: 'Fixture User',
        email: 'user@example.test',
        mobile: '9000000001',
        role: role,
      ),
    ),
  );
  Widget signedOut(BuildContext context, GoRouterState state) => const Scaffold(body: Text('SIGNED OUT PAGE'));
  final router = GoRouter(routes: [
    GoRoute(path: '/', builder: (context, state) => screen),
    GoRoute(path: '/auth/login', builder: signedOut),
    GoRoute(path: '/login', builder: signedOut),
    GoRoute(path: '/welcome', builder: signedOut),
  ]);
  addTearDown(() {
    api.httpClientAdapter = original;
    router.dispose();
  });

  await tester.pumpWidget(ProviderScope(
    overrides: [authProvider.overrideWith((ref) => notifier)],
    child: MaterialApp.router(routerConfig: router),
  ));
  await _settle(tester);
  return harness;
}

Future<void> _settle(WidgetTester tester) async {
  for (var frame = 0; frame < 6; frame++) {
    await tester.pump(const Duration(milliseconds: 50));
  }
}

Finder _button(String label) => find.ancestor(
      of: find.text(label),
      matching: find.byWidgetPredicate((widget) => widget is ButtonStyleButton),
    );

bool _enabled(WidgetTester tester, String label) =>
    tester.widget<ButtonStyleButton>(_button(label)).enabled;

Future<void> _tap(WidgetTester tester, Finder finder) async {
  await tester.ensureVisible(finder);
  await tester.pump();
  await tester.tap(finder);
  await _settle(tester);
}

String _deletionSentence() => 'Your account will be deleted on '
    '${formatPrivacyDate(DateTime.parse(_scheduledAt).toLocal())}. '
    'You can cancel until then.';

void main() {
  group('Delete account', () {
    testWidgets(
        'OTP step, phrase check, scheduled date without sign-out, then cancel',
        (tester) async {
      final harness = await _pumpScreen(
        tester,
        screen: const DeleteAccountConfirmationScreen(),
        role: 'Business Owner',
        respond: (call) async {
          if (call.method == 'GET' && call.path == '/me/privacy') {
            return fixtureResponse(200, _privacy());
          }
          if (call.method == 'POST' &&
              call.path == '/account-deletion-requests') {
            if (call.data['otp'] == null) {
              return fixtureResponse(202, {
                'data': {
                  'otp_sent': true,
                  'channel': call.data['channel'],
                  'otp_expires_in': 600,
                  'confirmation_phrase': 'DELETE MY ACCOUNT',
                },
              });
            }
            final request = _deletion(scope: 'account_and_businesses');
            return fixtureResponse(201, {
              'data': {
                'request': request,
                'scheduled_deletion_at': _scheduledAt,
                'cancellation_deadline': _scheduledAt,
              },
            });
          }
          if (call.method == 'DELETE' &&
              call.path == '/account-deletion-requests/01DELETION') {
            return fixtureResponse(200, {
              'data': {
                'request': _deletion(status: 'cancelled'),
                'cancelled_at': '2026-12-11T10:00:00+00:00',
              },
            });
          }
          throw StateError('Unexpected request: $call');
        },
      );

      // Step 1: owner warning and channel choice; nothing sent yet.
      expect(find.byKey(const ValueKey('delete-owner-warning')), findsOneWidget);
      expect(find.textContaining('Your whole business will be deleted too'),
          findsOneWidget);
      expect(find.byKey(const ValueKey('delete-account-otp')), findsNothing);
      expect(harness.log, ['GET /me/privacy']);

      await _tap(tester, find.byKey(const ValueKey('delete-channel-mobile')));
      await _tap(tester, _button('Send OTP'));
      expect(harness.calls.last.data, {'channel': 'mobile'});

      // Step 2: OTP and phrase. A wrong phrase keeps the button disabled.
      expect(find.byKey(const ValueKey('delete-account-otp')), findsOneWidget);
      expect(find.textContaining('valid for 10 minutes'), findsOneWidget);
      await tester.enterText(
          find.byKey(const ValueKey('delete-account-otp')), '123456');
      await tester.enterText(
          find.byKey(const ValueKey('delete-account-phrase')), 'DELETE MY');
      await tester.pump();
      expect(_enabled(tester, 'Schedule Account Deletion'), isFalse);
      expect(find.text('Type DELETE MY ACCOUNT exactly.'), findsOneWidget);
      await _tap(tester, _button('Schedule Account Deletion'));
      expect(harness.calls, hasLength(2));

      // A short OTP also blocks it, even with the right phrase.
      await tester.enterText(
          find.byKey(const ValueKey('delete-account-phrase')),
          'DELETE MY ACCOUNT');
      await tester.enterText(
          find.byKey(const ValueKey('delete-account-otp')), '12345');
      await tester.pump();
      expect(_enabled(tester, 'Schedule Account Deletion'), isFalse);

      await tester.enterText(
          find.byKey(const ValueKey('delete-account-otp')), '123456');
      await tester.enterText(
          find.byKey(const ValueKey('delete-account-reason')), ' Closing shop ');
      await tester.pump();
      expect(_enabled(tester, 'Schedule Account Deletion'), isTrue);
      await _tap(tester, _button('Schedule Account Deletion'));
      expect(harness.calls.last.data, {
        'channel': 'mobile',
        'otp': '123456',
        'confirmation': 'DELETE MY ACCOUNT',
        'reason': 'Closing shop',
      });

      // Success: the date and a cancel button. The user stays signed in.
      expect(find.text(_deletionSentence()), findsOneWidget);
      expect(
          find.textContaining('Your business and all of its data will be deleted'),
          findsOneWidget);
      expect(find.text('SIGNED OUT PAGE'), findsNothing);
      expect(await StorageService().getToken(), 'fixture-token');
      expect(harness.log.where((call) => call.contains('logout')), isEmpty);

      await _tap(tester, _button('Cancel Account Deletion'));
      expect(harness.log.last, 'DELETE /account-deletion-requests/01DELETION');
      expect(
          find.text('Account deletion cancelled. Your account stays active.'),
          findsOneWidget);
      expect(find.text(_deletionSentence()), findsNothing);
      expect(_button('Send OTP'), findsOneWidget);
      expect(find.text('SIGNED OUT PAGE'), findsNothing);

      await tester.pumpWidget(const SizedBox.shrink());
    });

    testWidgets('a wrong OTP shows the server message and schedules nothing',
        (tester) async {
      final harness = await _pumpScreen(
        tester,
        screen: const DeleteAccountConfirmationScreen(),
        role: 'Sales Executive',
        respond: (call) async {
          if (call.method == 'GET') return fixtureResponse(200, _privacy());
          if (call.data['otp'] == null) {
            return fixtureResponse(202, {
              'data': {'otp_sent': true, 'channel': 'email'},
            });
          }
          return _error(422, 'Invalid OTP.');
        },
      );

      // Not an owner in this context: only the general business note.
      expect(find.byKey(const ValueKey('delete-owner-warning')), findsNothing);
      expect(find.byKey(const ValueKey('delete-business-note')), findsOneWidget);

      await _tap(tester, _button('Send OTP'));
      expect(harness.calls.last.data, {'channel': 'email'});
      await tester.enterText(
          find.byKey(const ValueKey('delete-account-otp')), '000000');
      await tester.enterText(
          find.byKey(const ValueKey('delete-account-phrase')),
          'delete my account');
      await tester.pump();
      await _tap(tester, _button('Schedule Account Deletion'));

      expect(harness.calls.last.data.containsKey('reason'), isFalse);
      expect(find.text('Invalid OTP.'), findsOneWidget);
      expect(find.byKey(const ValueKey('delete-account-otp')), findsOneWidget);
      expect(find.textContaining('Your account will be deleted on'), findsNothing);
      expect(find.text('SIGNED OUT PAGE'), findsNothing);

      await tester.pumpWidget(const SizedBox.shrink());
    });

    testWidgets('OTP limit and super admin refusals are shown, not hidden',
        (tester) async {
      var status = 429;
      await _pumpScreen(
        tester,
        screen: const DeleteAccountConfirmationScreen(),
        role: 'Sales Executive',
        respond: (call) async {
          if (call.method == 'GET') return fixtureResponse(200, _privacy());
          return status == 429
              ? _error(429, 'Too many OTP requests. Please try again later.')
              : _error(403, 'Super admin accounts cannot be self-deleted.');
        },
      );

      await _tap(tester, _button('Send OTP'));
      expect(find.text('Too many OTP requests. Please try again later.'),
          findsOneWidget);
      expect(find.byKey(const ValueKey('delete-account-otp')), findsNothing);

      status = 403;
      await _tap(tester, _button('Send OTP'));
      expect(find.text('Super admin accounts cannot be self-deleted.'),
          findsOneWidget);
      expect(find.byKey(const ValueKey('delete-account-otp')), findsNothing);

      await tester.pumpWidget(const SizedBox.shrink());
    });

    testWidgets('an already scheduled deletion opens on the scheduled state',
        (tester) async {
      var cancelled = false;
      final harness = await _pumpScreen(
        tester,
        screen: const DeleteAccountConfirmationScreen(),
        role: 'Sales Executive',
        respond: (call) async {
          if (call.method == 'GET') {
            return fixtureResponse(
                200,
                _privacy(
                    deletion: _deletion(
                        status: cancelled ? 'completed' : 'scheduled')));
          }
          cancelled = true;
          return _error(
              409, 'This deletion request can no longer be cancelled.');
        },
      );

      expect(find.text(_deletionSentence()), findsOneWidget);
      expect(_button('Send OTP'), findsNothing);

      // 409: the server's reason is shown and the state is read again.
      await _tap(tester, _button('Cancel Account Deletion'));
      expect(find.text('This deletion request can no longer be cancelled.'),
          findsOneWidget);
      expect(harness.log, [
        'GET /me/privacy',
        'DELETE /account-deletion-requests/01DELETION',
        'GET /me/privacy',
      ]);

      await tester.pumpWidget(const SizedBox.shrink());
    });

    testWidgets('Data & Privacy shows the scheduled deletion and cancels it',
        (tester) async {
      var scheduled = true;
      final harness = await _pumpScreen(
        tester,
        screen: const DataAndPrivacyScreen(),
        role: 'Business Owner',
        respond: (call) async {
          if (call.method == 'GET') {
            return fixtureResponse(
                200,
                _privacy(
                    deletion: scheduled
                        ? _deletion(scope: 'account_and_businesses')
                        : _deletion(status: 'cancelled')));
          }
          scheduled = false;
          return fixtureResponse(200, {
            'data': {'request': _deletion(status: 'cancelled')},
          });
        },
      );

      expect(find.text('Account deletion scheduled'), findsOneWidget);
      expect(find.text(_deletionSentence()), findsOneWidget);
      expect(find.text('Delete Account'), findsNothing);

      await _tap(tester, _button('Cancel Account Deletion'));
      expect(harness.log[1], 'DELETE /account-deletion-requests/01DELETION');
      expect(find.text('Account deletion scheduled'), findsNothing);
      expect(find.text('Delete Account'), findsOneWidget);
      expect(find.text('SIGNED OUT PAGE'), findsNothing);

      await tester.pumpWidget(const SizedBox.shrink());
    });
  });

  group('Export my data', () {
    testWidgets('owner requests with the security log, then downloads when ready',
        (tester) async {
      var ready = false;
      final opened = <Uri>[];
      final harness = await _pumpScreen(
        tester,
        screen: ExportYourDataScreen(
          pollInterval: const Duration(milliseconds: 100),
          openUrl: (uri) async {
            opened.add(uri);
            return true;
          },
        ),
        role: 'Business Owner',
        respond: (call) async {
          if (call.path == '/me/privacy') {
            return fixtureResponse(200, _privacy());
          }
          if (call.method == 'POST' && call.path == '/data-exports') {
            return fixtureResponse(202, {
              'data': {
                'export': _export('queued',
                    scope: 'personal_and_business', securityLog: true),
              },
            });
          }
          if (call.method == 'GET' && call.path == '/data-exports/01EXPORT') {
            return fixtureResponse(200, {
              'data': {
                'export': ready
                    ? _export('ready',
                        scope: 'personal_and_business',
                        securityLog: true,
                        downloadUrl: _downloadLink())
                    : _export('processing', scope: 'personal_and_business'),
              },
            });
          }
          throw StateError('Unexpected request: $call');
        },
      );

      // One ZIP: the old format choice is gone.
      expect(find.textContaining('Excel'), findsNothing);
      expect(find.textContaining('PDF (.pdf)'), findsNothing);
      expect(find.textContaining('One ZIP file'), findsOneWidget);

      final toggle = find.byKey(const ValueKey('export-security-log-switch'));
      expect(
          find.text('Include business security log (staff IP addresses)'),
          findsOneWidget);
      expect(tester.widget<SwitchListTile>(toggle).value, isFalse);
      await _tap(tester, toggle);
      expect(tester.widget<SwitchListTile>(toggle).value, isTrue);

      await tester.ensureVisible(_button('Request Export'));
      await tester.tap(_button('Request Export'));
      await tester.pump(const Duration(milliseconds: 20));
      await tester.pump(const Duration(milliseconds: 20));
      final request = harness.calls.last;
      expect('$request', 'POST /data-exports');
      expect(request.data, {'include_security_log': true});
      expect(
          request.idempotencyKey,
          matches(RegExp(
              r'^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$')));
      expect(find.text('Export requested'), findsOneWidget);
      expect(find.text('Download (link valid 7 days)'), findsNothing);
      // While it is being prepared a second request is not possible.
      expect(_enabled(tester, 'Request Export'), isFalse);

      // Polling picks up the progress and then the finished export.
      await tester.pump(const Duration(milliseconds: 120));
      await _settle(tester);
      expect(find.text('Preparing your export'), findsOneWidget);
      ready = true;
      await _settle(tester);
      expect(find.text('Your export is ready'), findsOneWidget);
      expect(find.text('Download (link valid 7 days)'), findsOneWidget);

      // Polling has stopped now.
      final before = harness.calls.length;
      await tester.pump(const Duration(seconds: 2));
      expect(harness.calls, hasLength(before));

      // Download fetches a fresh link first, then opens it.
      await _tap(tester, _button('Download (link valid 7 days)'));
      expect(harness.calls, hasLength(before + 1));
      expect(harness.log.last, 'GET /data-exports/01EXPORT');
      expect(opened, [Uri.parse(_downloadLink())]);

      await tester.pumpWidget(const SizedBox.shrink());
    });

    testWidgets('staff see no security log switch and get the daily limit note',
        (tester) async {
      final harness = await _pumpScreen(
        tester,
        screen: const ExportYourDataScreen(),
        role: 'Sales Executive',
        respond: (call) async {
          if (call.path == '/me/privacy') {
            return fixtureResponse(200, _privacy(export: _export('expired')));
          }
          return _error(429,
              'You can request up to 3 data exports in 24 hours. Please try again later.');
        },
      );

      expect(find.byKey(const ValueKey('export-security-log-switch')),
          findsNothing);
      expect(find.text('Export expired'), findsOneWidget);
      expect(find.text('Download (link valid 7 days)'), findsNothing);

      await _tap(tester, _button('Request Export'));
      expect(harness.calls.last.data, {'include_security_log': false});
      expect(find.text('Daily limit reached'), findsOneWidget);
      expect(
          find.text(
              'You can request up to 3 data exports in 24 hours. Please try again later.'),
          findsOneWidget);
      // The earlier export is still shown as it was.
      expect(find.text('Export expired'), findsOneWidget);

      await tester.pumpWidget(const SizedBox.shrink());
    });

    testWidgets('failed export shows the reason; refresh reads the status again',
        (tester) async {
      var status = 'failed';
      final harness = await _pumpScreen(
        tester,
        screen: const ExportYourDataScreen(),
        role: 'Sales Executive',
        respond: (call) async {
          final export = _export(status,
              failureReason:
                  status == 'failed' ? 'The export took too long.' : null);
          if (call.path == '/me/privacy') {
            return fixtureResponse(200, _privacy(export: export));
          }
          return fixtureResponse(200, {
            'data': {'export': export},
          });
        },
      );

      expect(find.text('Export failed'), findsOneWidget);
      expect(find.textContaining('The export took too long.'), findsOneWidget);
      expect(_enabled(tester, 'Request Export'), isTrue);

      status = 'expired';
      await _tap(tester, find.byTooltip('Refresh'));
      expect(harness.log.last, 'GET /data-exports/01EXPORT');
      expect(find.text('Export expired'), findsOneWidget);

      await tester.pumpWidget(const SizedBox.shrink());
    });

    testWidgets('checking stops after the limit and a foreign link is refused',
        (tester) async {
      var status = 'processing';
      final opened = <Uri>[];
      final harness = await _pumpScreen(
        tester,
        screen: ExportYourDataScreen(
          pollInterval: const Duration(milliseconds: 100),
          maxPolls: 3,
          openUrl: (uri) async {
            opened.add(uri);
            return true;
          },
        ),
        role: 'Sales Executive',
        respond: (call) async {
          final export = _export(status,
              downloadUrl: status == 'ready'
                  ? 'https://downloads.example.test/export.zip'
                  : null);
          if (call.path == '/me/privacy') {
            return fixtureResponse(200, _privacy(export: export));
          }
          return fixtureResponse(200, {
            'data': {'export': export},
          });
        },
      );

      await tester.pump(const Duration(seconds: 2));
      await _settle(tester);
      expect(harness.log.where((call) => call.contains('/data-exports/')),
          hasLength(3));
      expect(find.textContaining('Tap Refresh to check again'), findsOneWidget);

      status = 'ready';
      await _tap(tester, find.byTooltip('Refresh'));
      await _tap(tester, _button('Download (link valid 7 days)'));
      expect(opened, isEmpty);
      expect(find.byKey(const ValueKey('export-error')), findsOneWidget);

      await tester.pumpWidget(const SizedBox.shrink());
    });
  });

  test('download links are only accepted on the configured API server', () {
    final good = _downloadLink();
    expect(PrivacyRepository.safeDownloadUri(good), Uri.parse(good));
    expect(PrivacyRepository.safeDownloadUri(null), isNull);
    expect(PrivacyRepository.safeDownloadUri(''), isNull);
    expect(
        PrivacyRepository.safeDownloadUri(good.replaceFirst('https', 'http')),
        isNull);
    expect(
        PrivacyRepository.safeDownloadUri('https://example.test/export.zip'),
        isNull);
    expect(PrivacyRepository.safeDownloadUri('javascript:alert(1)'), isNull);
    final api = Uri.parse(AppConfig.apiBaseUrl);
    expect(
        PrivacyRepository.safeDownloadUri(
            'https://${api.host}@example.test/export.zip'),
        isNull);
  });
}
