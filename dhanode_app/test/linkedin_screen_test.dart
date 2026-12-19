import 'package:dio/dio.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/core/theme/app_theme.dart';
import 'package:dhanode_app/features/linkedin/presentation/linkedin_screen.dart';
import 'package:dhanode_app/features/linkedin/presentation/linkedin_accounts_tab.dart';
import 'package:dhanode_app/features/linkedin/presentation/linkedin_shared.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

/// Any FilledButton, also those made with FilledButton.icon (a subclass).
final _filled = find.byWidgetPredicate((w) => w is FilledButton);

class _Tenant extends TenantNotifier {
  _Tenant() {
    final business = BusinessModel(id: 'biz-1', name: 'LinkedIn test business');
    state = TenantState(activeBusiness: business, availableBusinesses: [business]);
  }
}

/// A fake Dhanode server. LinkedIn itself is never called by the app.
class _FakeServer {
  bool configured = true;
  bool canManage = true;
  int connected = 1;
  // The connected account.
  String tokenState = 'valid';
  int expiresInDays = 53;
  bool connectedByMe = true;
  bool withPage = false;
  String? lastError;
  int? accountLimit = 5;
  // Posts waiting in the queue for more than 5 minutes.
  int stuck = 0;
  bool schedulerHealthy = true;
  String connectUrl = 'https://www.linkedin.com/oauth/v2/authorization?response_type=code&state=abc';
  final requests = <RequestOptions>[];
  final postStatus = <String, String>{'p-draft': 'draft', 'p-failed': 'failed', 'p-check': 'verification_required'};

  Map<String, dynamic> post(String id, {String? text}) {
    final status = postStatus[id] ?? 'draft';
    return {
      'id': id,
      'title': 'Post $id',
      'commentary': text ?? 'Hello LinkedIn #Dhanode',
      'post_type': 'text',
      'status': status,
      'timezone': 'Asia/Kolkata',
      'destination': {'id': 'dest-1', 'type': 'person', 'name': 'Asha Patel'},
      'media': [],
      'last_error': status == 'failed' ? 'LinkedIn is limiting requests right now.' : null,
      'published_at': status == 'published' ? '2026-12-15T10:00:00+05:30' : null,
      'linkedin_post_url': status == 'published' ? 'https://www.linkedin.com/feed/update/urn:li:share:1/' : null,
      'actions': {
        'edit': ['draft', 'failed'].contains(status),
        'delete': ['draft', 'failed'].contains(status),
        'publish': status == 'draft',
        'schedule': ['draft', 'failed'].contains(status),
        'retry': status == 'failed',
        'verify': status == 'verification_required',
        'duplicate': true,
        'view': status == 'published',
      },
    };
  }

  Map<String, dynamic> connection() => {
        'id': 'conn-1',
        'name': 'Asha Patel',
        'picture_url': null,
        'status': tokenState == 'reconnect_required' ? 'reconnect_required' : 'connected',
        'connected_by_me': connectedByMe,
        'connected_by': 'Asha Patel',
        'token_state': tokenState,
        'expires_at': '2027-02-10T10:00:00+05:30',
        'expires_in_days': expiresInDays,
        'auto_refresh': false,
        'last_checked_at': null,
        'last_error': lastError,
        'connected_at': '2026-12-12T10:00:00+05:30',
        'can_post_profile': true,
        'can_post_pages': withPage,
        'analytics_access': false,
        'scopes': ['openid', 'profile', 'w_member_social', if (withPage) 'w_organization_social'],
        'destinations': [
          {'id': 'dest-1', 'type': 'person', 'name': 'Asha Patel', 'role': 'MEMBER', 'is_active': true},
          if (withPage) {'id': 'dest-2', 'type': 'organization', 'name': 'Patel Traders', 'role': 'ADMINISTRATOR', 'is_active': true},
        ],
      };

  Map<String, dynamic> overview() => {
        'configured': configured,
        'setup_message': configured ? null : 'LinkedIn is not set up on this server yet.',
        'permissions': {'view': true, 'create': true, 'update': true, 'delete': true, 'manage': canManage},
        'plan': {'accounts': accountLimit, 'company_pages': withPage},
        'usage': {'accounts': connected > 0 ? 1 : 0},
        'capabilities': {'company_pages': withPage},
        'connections': [if (connected > 0) connection()],
        'destinations': [
          if (connected > 0) {'id': 'dest-1', 'type': 'person', 'name': 'Asha Patel'}
        ],
        'summary': {
          'connected_accounts': connected,
          'published': 3,
          'failed': 1,
          'drafts': 2,
          'scheduled': 1,
          'verification_required': 1,
          'upcoming_7_days': 1,
          'success_rate': 75.0,
          'impressions': null,
          'engagement': null,
          'followers': null,
        },
        'upcoming': [],
        'settings': {'automation_paused': false, 'timezone': 'Asia/Kolkata'},
        'scheduler': {'healthy': schedulerHealthy},
        'queue': {'stuck': stuck},
        'templates': {'product_promotion': 'Product promotion', 'hiring': 'Hiring announcement'},
        'tones': ['professional', 'founder'],
        'limits': {'commentary_max': 3000, 'schedule_max_days': 30, 'max_images': 20, 'image_max_mb': 10, 'video_max_mb': 500, 'document_max_mb': 100},
      };

  dynamic answer(RequestOptions r) {
    final path = r.path.replaceFirst('/businesses/biz-1/linkedin', '');
    if (path == '') return overview();
    if (path == '/connect') return {'url': connectUrl};
    if (path == '/accounts/conn-1/check') return connection();
    if (path == '/accounts/conn-1/disconnect') {
      connected = 0;
      return {'cancelled_posts': 0};
    }
    if (path == '/posts' && r.method == 'GET') {
      final status = (r.queryParameters['status'] ?? '').toString();
      final ids = postStatus.keys.where((id) => status.isEmpty || status.split(',').contains(postStatus[id])).toList();
      return {'data': ids.map(post).toList(), 'current_page': 1, 'last_page': 1};
    }
    if (path == '/posts' && r.method == 'POST') {
      postStatus['p-new'] = 'draft';
      return post('p-new', text: (r.data as Map)['commentary']);
    }
    final publish = RegExp(r'^/posts/([\w-]+)/publish$').firstMatch(path);
    if (publish != null) {
      postStatus[publish.group(1)!] = 'published';
      return {...post(publish.group(1)!), 'status': 'queued'};
    }
    final retry = RegExp(r'^/posts/([\w-]+)/retry$').firstMatch(path);
    if (retry != null) {
      postStatus[retry.group(1)!] = 'published';
      return {...post(retry.group(1)!), 'status': 'queued'};
    }
    final one = RegExp(r'^/posts/([\w-]+)$').firstMatch(path);
    if (one != null) return post(one.group(1)!);
    if (path == '/calendar') return {'timezone': 'Asia/Kolkata', 'posts': [], 'slots': []};
    if (path == '/analytics') {
      return {
        'local': {'published': 3, 'failed': 1, 'verification_required': 1, 'success_rate': 75.0},
        'linkedin': {
          'availability': {'available': false, 'reason': 'LinkedIn analytics needs LinkedIn approval.'},
          'totals': null,
          'best_posts': [],
        },
      };
    }
    return <String, dynamic>{};
  }
}

Future<_FakeServer> _pump(WidgetTester tester, {void Function(_FakeServer)? setup, List<Uri>? opened}) async {
  tester.view.physicalSize = const Size(360, 800);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);
  final server = _FakeServer();
  setup?.call(server);
  final dio = ApiClient().rawDio;
  final original = dio.interceptors.toList();
  dio.interceptors.clear();
  dio.interceptors.add(InterceptorsWrapper(onRequest: (request, handler) {
    server.requests.add(request);
    handler.resolve(Response(
        requestOptions: request,
        statusCode: 200,
        data: {'success': true, 'message': null, 'data': server.answer(request)}));
  }));
  addTearDown(() {
    dio.interceptors.clear();
    dio.interceptors.addAll(original);
  });
  await tester.pumpWidget(ProviderScope(
      overrides: [tenantProvider.overrideWith((ref) => _Tenant())],
      child: MaterialApp(
          theme: DhanodeTheme.lightTheme,
          home: LinkedInScreen(openBrowser: (url) async {
            opened?.add(url);
            return true;
          }))));
  await tester.pumpAndSettle();
  return server;
}

void main() {
  testWidgets('setup required: no connect button action, LinkedIn numbers shown as not available', (tester) async {
    await _pump(tester, setup: (s) {
      s.configured = false;
      s.connected = 0;
    });
    expect(find.textContaining('Setup required'), findsOneWidget);
    expect(find.text('Not available'), findsNWidgets(2));
    expect(find.textContaining('may already be on LinkedIn'), findsOneWidget);
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    final connect = tester.widget<FilledButton>(find.ancestor(of: find.text('Connect LinkedIn'), matching: _filled));
    expect(connect.onPressed, isNull);
    expect(find.textContaining('not set up on this server'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('like the website: a stuck queue is explained on the overview', (tester) async {
    await _pump(tester, setup: (s) => s.stuck = 2);
    expect(find.textContaining('2 post(s) have been waiting to publish'), findsOneWidget);
    expect(find.textContaining('are not being sent'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('a scheduler that does not run is explained on the overview', (tester) async {
    await _pump(tester, setup: (s) => s.schedulerHealthy = false);
    expect(find.textContaining('are not being sent'), findsOneWidget);
    expect(find.textContaining('waiting to publish'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('connect opens LinkedIn sign-in in the browser and refreshes on return', (tester) async {
    final opened = <Uri>[];
    final server = await _pump(tester, opened: opened);
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    final card = find.byKey(const ValueKey('li-account-conn-1'));
    expect(card, findsOneWidget);
    expect(find.descendant(of: card, matching: find.text('Asha Patel')), findsWidgets);
    expect(find.descendant(of: card, matching: find.text('Connected')), findsOneWidget);
    expect(find.text('Connected by you · 12 Dec 2026'), findsOneWidget);
    expect(find.text('53 days left'), findsOneWidget);
    expect(find.text('1 of 5 on your plan'), findsOneWidget);
    await tester.tap(find.text('Add account'));
    await tester.pumpAndSettle();
    expect(opened.single.toString(), startsWith('https://www.linkedin.com/oauth/v2/authorization?'));
    expect(server.requests.any((r) => r.path.endsWith('/connect') && (r.data as Map)['client'] == 'mobile'), isTrue);
    expect(find.text('Finish signing in on LinkedIn'), findsOneWidget);

    server.connected = 2;
    tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.inactive);
    tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
    await tester.pumpAndSettle();
    expect(find.text('LinkedIn connected.'), findsOneWidget);
    expect(find.text('Finish signing in on LinkedIn'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('a sign-in address that is not LinkedIn is never opened', (tester) async {
    final opened = <Uri>[];
    await _pump(tester, opened: opened, setup: (s) => s.connectUrl = 'https://evil.example.com/oauth');
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Add account'));
    await tester.pumpAndSettle();
    expect(opened, isEmpty);
    expect(find.text('LinkedIn sign-in could not be started.'), findsOneWidget);
    expect(find.text('Finish signing in on LinkedIn'), findsNothing);
  });

  testWidgets('no account yet: the overview points to Accounts, which explains how to connect', (tester) async {
    await _pump(tester, setup: (s) => s.connected = 0);
    expect(find.text('Connect a LinkedIn account to start posting.'), findsOneWidget);
    await tester.tap(find.text('Connect'));
    await tester.pumpAndSettle();
    expect(find.text('Connect your LinkedIn'), findsOneWidget);
    expect(find.text('Sign in on LinkedIn'), findsOneWidget);
    expect(find.text('Dhanode never sees your LinkedIn password.'), findsOneWidget);
    final connect = tester.widget<FilledButton>(find.ancestor(of: find.text('Connect LinkedIn'), matching: _filled));
    expect(connect.onPressed, isNotNull);
    expect(tester.takeException(), isNull);
  });

  testWidgets('only owners and admins can connect: the button says why it is off', (tester) async {
    await _pump(tester, setup: (s) {
      s.connected = 0;
      s.canManage = false;
    });
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    final connect = tester.widget<FilledButton>(find.ancestor(of: find.text('Connect LinkedIn'), matching: _filled));
    expect(connect.onPressed, isNull);
    expect(find.textContaining('Only owners and admins can connect LinkedIn'), findsOneWidget);
  });

  testWidgets('a full plan turns off Add account and says why', (tester) async {
    await _pump(tester, setup: (s) => s.accountLimit = 1);
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    expect(find.text('1 of 1 on your plan'), findsOneWidget);
    final add = tester.widget<FilledButton>(find.ancestor(of: find.text('Add account'), matching: _filled));
    expect(add.onPressed, isNull);
    expect(find.textContaining('Your plan allows 1 LinkedIn account.'), findsOneWidget);
  });

  testWidgets('a sign-in about to end asks the person who connected it to reconnect', (tester) async {
    final opened = <Uri>[];
    await _pump(tester, opened: opened, setup: (s) {
      s.tokenState = 'expiring';
      s.expiresInDays = 4;
    });
    expect(find.textContaining('needs to be reconnected'), findsOneWidget, reason: 'the overview warns too');
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    expect(find.text('Ends in 4 days'), findsOneWidget);
    expect(find.text('Access ends in 4 days'), findsOneWidget);
    expect(find.text('4 days left'), findsOneWidget);
    await tester.tap(find.ancestor(of: find.text('Reconnect'), matching: _filled));
    await tester.pumpAndSettle();
    expect(opened, hasLength(1));
    expect(tester.takeException(), isNull);
  });

  testWidgets('a sign-in someone else connected says who can reconnect it', (tester) async {
    await _pump(tester, setup: (s) {
      s.tokenState = 'reconnect_required';
      s.connectedByMe = false;
      s.lastError = 'LinkedIn access was removed.';
    });
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    expect(find.text('Reconnect needed'), findsOneWidget);
    expect(find.text('LinkedIn access was removed.'), findsOneWidget);
    expect(find.textContaining('Only Asha Patel can reconnect it'), findsOneWidget);
    expect(find.ancestor(of: find.text('Reconnect'), matching: _filled), findsNothing);
  });

  testWidgets('account details list access, pages and permissions, and check asks the server', (tester) async {
    final server = await _pump(tester, setup: (s) => s.withPage = true);
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    expect(find.text('Patel Traders'), findsOneWidget);
    expect(find.text('Company page · Admin'), findsOneWidget);

    await tester.tap(find.text('53 days left'));
    await tester.pumpAndSettle();
    expect(find.text('WHAT DHANODE MAY DO'), findsOneWidget);
    expect(find.text('Post on company pages'), findsOneWidget);
    expect(find.text('Reconnect about every 60 days'), findsOneWidget);
    await tester.ensureVisible(find.text('Check connection'));
    await tester.tap(find.text('Check connection'));
    await tester.pumpAndSettle();
    expect(server.requests.any((r) => r.path.endsWith('/accounts/conn-1/check')), isTrue);
    expect(find.text('Connection checked.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('disconnect says what happens before it calls the server', (tester) async {
    final server = await _pump(tester, setup: (s) => s.withPage = true);
    await tester.tap(find.text('Accounts'));
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.byTooltip('More for Asha Patel'));
    await tester.tap(find.byTooltip('More for Asha Patel'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Disconnect'));
    await tester.pumpAndSettle();
    expect(find.text('Disconnect Asha Patel?'), findsOneWidget);
    expect(find.textContaining('Scheduled posts for Asha Patel, Patel Traders are cancelled'), findsOneWidget);
    expect(find.text('Posts already published stay on LinkedIn.'), findsOneWidget);
    expect(server.requests.any((r) => r.path.endsWith('/disconnect')), isFalse, reason: 'nothing is sent before confirming');

    await tester.tap(find.text('Disconnect'));
    await tester.pumpAndSettle();
    expect(server.requests.any((r) => r.path.endsWith('/accounts/conn-1/disconnect')), isTrue);
    expect(find.text('Disconnected.'), findsOneWidget);
    expect(find.text('Connect your LinkedIn'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  test('account states and problems are said in words', () {
    expect(liAccountStatus({'token_state': 'valid'}).label, 'Connected');
    expect(liAccountStatus({'token_state': 'expiring', 'expires_in_days': 1}).label, 'Ends tomorrow');
    expect(liAccountStatus({'token_state': 'reconnect_required'}).label, 'Reconnect needed');
    expect(liAccountProblem({'token_state': 'valid'}), isNull);
    expect(liAccountProblem({'token_state': 'expiring', 'expires_in_days': 3, 'auto_refresh': true}), isNull,
        reason: 'a sign-in that renews itself needs nothing');
    expect(liAccountProblem({'token_state': 'expiring', 'expires_in_days': 3})!.title, 'Access ends in 3 days');
    final busy = liAccountProblem({'token_state': 'valid', 'last_error': 'LinkedIn is busy.'})!;
    expect(busy.reconnect, isFalse);
    expect(busy.text, 'LinkedIn is busy.');
    final now = DateTime.utc(2026, 12, 19, 12);
    expect(liAgo('2026-12-19T11:58:00Z', now: now), '2 min ago');
    expect(liAgo('2026-12-18T11:00:00Z', now: now), 'yesterday');
    expect(liRoleLabel('CONTENT_ADMINISTRATOR'), 'Content admin');
    expect(liScopeLabel('w_member_social'), 'Post on your profile');
  });

  testWidgets('composer saves a draft, previews hashtags and reports publishing only after confirmation', (tester) async {
    final server = await _pump(tester);
    await tester.tap(find.text('Create post'));
    await tester.pumpAndSettle();
    expect(find.text('New LinkedIn post'), findsOneWidget);
    expect(find.text('Your post text appears here.'), findsOneWidget);
    await tester.enterText(find.widgetWithText(TextField, 'Post text'), 'नमस्ते LinkedIn #SmallBusiness');
    await tester.pump();
    expect(find.textContaining('#SmallBusiness', findRichText: true), findsWidgets);
    expect(tester.takeException(), isNull);

    await tester.tap(find.text('Publish now'));
    await tester.pumpAndSettle();
    expect(find.text('Publish now?'), findsOneWidget);
    await tester.tap(find.widgetWithText(FilledButton, 'Publish now').last);
    await tester.pumpAndSettle();
    final saved = server.requests.firstWhere((r) => r.path.endsWith('/posts') && r.method == 'POST');
    expect((saved.data as Map)['commentary'], 'नमस्ते LinkedIn #SmallBusiness');
    expect((saved.data as Map)['destination_id'], 'dest-1');
    final publish = server.requests.firstWhere((r) => r.path.endsWith('/posts/p-new/publish'));
    expect((publish.data as Map)['confirm'], isTrue);
    expect(find.text('Published on LinkedIn.'), findsOneWidget);
    expect(find.text('New LinkedIn post'), findsNothing, reason: 'composer closes after the server confirms');
  });

  testWidgets('failed and uncertain posts offer retry and manual check, not a blind resend', (tester) async {
    final server = await _pump(tester);
    await tester.tap(find.text('Posts'));
    await tester.pumpAndSettle();
    await tester.dragUntilVisible(find.text('Needs attention'), find.byKey(const Key('linkedin-post-filters')), const Offset(-120, 0));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Needs attention'));
    await tester.pumpAndSettle();
    expect(find.text('Check on LinkedIn'), findsOneWidget);
    expect(find.text('Failed'), findsOneWidget);

    await tester.tap(find.text('Post p-check'));
    await tester.pumpAndSettle();
    expect(find.text('Resolve'), findsOneWidget);
    expect(find.text('Retry'), findsNothing);
    expect(find.text('Publish now'), findsNothing);
    await tester.tap(find.byTooltip('Close'));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Post p-failed'));
    await tester.pumpAndSettle();
    expect(find.textContaining('limiting requests'), findsWidgets);
    await tester.tap(find.text('Retry'));
    await tester.pumpAndSettle();
    expect(server.requests.any((r) => r.path.endsWith('/posts/p-failed/retry')), isTrue);
    expect(find.text('Published on LinkedIn.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  test('publish result messages repeat what the server knows and never claim success early', () {
    expect(liResultMessage({'status': 'published'}), 'Published on LinkedIn.');
    expect(liResultMessage({'status': 'failed', 'last_error': 'LinkedIn said: "Not enough permissions" (HTTP 403)'}),
        'Not published: LinkedIn said: "Not enough permissions" (HTTP 403)');
    // A video LinkedIn is still processing: say so instead of a generic "still sending".
    final video = liResultMessage({'status': 'queued', 'last_error': 'LinkedIn is processing the video. Dhanode publishes the post automatically when it is ready.'});
    expect(video, startsWith('LinkedIn is processing the video.'));
    expect(video, isNot(contains('Published')));
    expect(liResultMessage({'status': 'queued'}), 'Still sending. Pull to refresh in a minute to see the result.');
    expect(liResultMessage({'status': 'verification_required'}), contains('Check LinkedIn before trying again'));
  });

  test('scheduler message says why scheduled posts wait, also for older servers', () {
    expect(liSchedulerText({'state': 'running', 'healthy': true}, 'Asia/Kolkata'), 'Scheduler running. Times are in Asia/Kolkata.');
    expect(liSchedulerText({'state': 'not_running', 'healthy': false}, 'Asia/Kolkata'), contains('not running'));
    expect(liSchedulerText({'state': 'linkedin_stopped', 'healthy': false}, 'Asia/Kolkata'), contains('not its LinkedIn step'));
    expect(liSchedulerText({'state': 'failing', 'healthy': true}, 'Asia/Kolkata'), contains('failed'));
    expect(liSchedulerText({'healthy': false}, 'Asia/Kolkata'), contains('not running'));
    expect(liSchedulerText({'healthy': true}, 'Asia/Kolkata'), startsWith('Scheduler running'));
  });

  testWidgets('calendar, AI writer and analytics tabs render on a small phone', (tester) async {
    await _pump(tester);
    for (final tab in ['Calendar', 'AI Writer', 'Analytics']) {
      await tester.ensureVisible(find.text(tab));
      await tester.pumpAndSettle();
      await tester.tap(find.text(tab));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull, reason: tab);
    }
    expect(find.textContaining('LinkedIn numbers are not available'), findsOneWidget);
    expect(find.text('75.0%'), findsOneWidget);
  });
}
