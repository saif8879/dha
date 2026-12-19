import 'dart:async';
import 'dart:convert';
import 'package:dio/dio.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/core/theme/app_theme.dart';
import 'package:dhanode_app/features/social/data/social_repository.dart';
import 'package:dhanode_app/features/social/presentation/social_composer_screen.dart';
import 'package:dhanode_app/features/social/presentation/social_insights_tab.dart';
import 'package:dhanode_app/features/social/presentation/social_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class _Tenant extends TenantNotifier {
  _Tenant() {
    final business = BusinessModel(id: 'biz-1', name: 'Social test business');
    state = TenantState(activeBusiness: business, availableBusinesses: [business]);
  }
}

/// A fake Dhanode server. Instagram and Threads are never called by the app.
class _FakeServer {
  bool configured = true;
  bool insights = false;
  bool facebook = false;
  bool canReply = true;
  String connectUrl = 'https://www.instagram.com/oauth/authorize?client_id=1&state=abc';
  final requests = <RequestOptions>[];
  final postStatus = <String, String>{'p-draft': 'draft', 'p-failed': 'failed'};

  Map<String, dynamic> account(String provider) => {
        'id': '$provider-1',
        'provider': provider,
        'username': provider == 'threads' ? 'shop.threads' : 'shop.insta',
        'name': provider == 'facebook' ? 'Shop Facebook Page' : 'Shop',
        'picture_url': null,
        'followers': 1280,
        'status': 'connected',
        'health': 'healthy',
        'expires_at': '2027-02-10T10:00:00+05:30',
        'webhooks': provider == 'instagram' ? 'subscribed' : null,
        'scopes': const [],
      };

  Map<String, dynamic> post(String id, {Map? body}) {
    final status = postStatus[id] ?? 'draft';
    return {
      'id': id,
      'title': body?['title'] ?? 'Post $id',
      'caption': body?['caption'] ?? 'New kurtas #Diwali',
      'status': status,
      'timezone': 'Asia/Kolkata',
      'options': const {},
      'destinations': [
        {
          'id': 'd-$id',
          'provider': 'instagram',
          'format': 'image',
          'account': {'id': 'instagram-1', 'username': 'shop.insta'},
          'status': status == 'failed' ? 'failed' : (status == 'draft' ? 'pending' : status),
          'error': status == 'failed' ? 'Instagram is limiting requests right now.' : null,
          'can_retry': status == 'failed',
          'can_cancel': false,
        }
      ],
      'media': id == 'p-new' && uploaded ? [
        {'id': 'm1', 'kind': 'image', 'role': 'item', 'name': 'kurta.jpg', 'size_bytes': 2097152, 'width': 1080, 'height': 1350}
      ] : [],
    };
  }

  bool uploaded = false;
  bool followers = true;

  /// A real 1×1 PNG, so the photo thumbnail is a real picture.
  static final png = base64Decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

  final comment = <String, dynamic>{
    'id': 'cm1', 'provider': 'instagram', 'kind': 'comment', 'author': 'priya.shops', 'text': 'Price?', 'status': 'new',
    'assigned_to': {'public_id': 'user-2', 'name': 'Asha Verma'}, 'can_private_reply': true, 'is_own': false,
  };

  Map<String, dynamic> overview() => {
        'providers': {
          for (final p in ['instagram', 'threads', if (facebook) 'facebook'])
            p: {
              'configured': configured,
              'setup_message': configured ? null : '${p == 'threads' ? 'Threads' : 'Instagram'} is not set up on this server yet.',
              'capabilities': p == 'instagram'
                  ? {'publishing': true, 'messaging': true, 'comments': true, 'insights': insights}
                  : {'publishing': true, 'replies': true, 'insights': insights},
              'formats': p == 'instagram' ? ['image', 'carousel', 'reel', 'story'] : ['text', 'image', 'video', 'carousel'],
              'plan': {'publishing': true, 'accounts': 5, 'monthly_posts': 300, 'analytics': true, 'messaging': true, 'monthly_ai_replies': 1000},
              'usage': {'accounts': 1, 'monthly_posts': 4},
              'accounts': configured ? [account(p)] : [],
              'summary': {'published': 3, 'scheduled': 1, 'failed': 1, 'verification_required': 0, 'unread_messages': p == 'instagram' ? 2 : null, 'new_comments': 1},
            }
        },
        'posts': {'drafts': 1, 'scheduled': 1, 'partially_published': 0},
        'permissions': {'view': true, 'create': true, 'update': true, 'delete': true, 'manage': true, 'inbox': true},
        'scheduler': {'running': true},
        'me': {'id': 'user-1', 'name': 'Owner'},
        'timezone': 'Asia/Kolkata',
      };

  /// Returns the data, or throws a DioException for a refused request.
  dynamic answer(RequestOptions r) {
    final path = r.path.replaceFirst('/businesses/biz-1/social', '');
    if (path == '') return overview();
    if (path.startsWith('/connect/')) return {'url': connectUrl};
    if (path == '/posts' && r.method == 'GET') {
      final status = (r.queryParameters['status'] ?? '').toString();
      final ids = postStatus.keys.where((id) => status.isEmpty || status.split(',').contains(postStatus[id])).toList();
      return {'items': ids.map(post).toList(), 'page': 1, 'pages': 1, 'total': ids.length};
    }
    if (path == '/posts' && r.method == 'POST') {
      postStatus['p-new'] = 'draft';
      return post('p-new', body: r.data as Map);
    }
    if (path == '/posts/p-new/media') {
      uploaded = true;
      return {'id': 'm1'};
    }
    final action = RegExp(r'^/posts/([\w-]+)/(publish|retry)$').firstMatch(path);
    if (action != null) {
      postStatus[action.group(1)!] = 'queued';
      return post(action.group(1)!);
    }
    final one = RegExp(r'^/posts/([\w-]+)$').firstMatch(path);
    if (one != null) return post(one.group(1)!, body: r.data is Map ? r.data as Map : null);
    if (path == '/calendar') return <dynamic>[];
    if (path == '/analytics') {
      return {
        'local': {'published': 3, 'failed': 1, 'scheduled': 1, 'success_rate': 75.0},
        'provider_metrics': insights
            ? {
                'available': true,
                'followers': 1280,
                'totals': {'reach': 2940, 'likes': null},
                'top_posts': [],
                'last_synced_at': '2026-12-16T10:00:00+05:30',
              }
            : {'available': false, 'reason': 'Meta metrics need the insights permission.', 'totals': {}, 'top_posts': []},
        'ads': {'available': true, 'currency': 'USD', 'spend_minor': 12550, 'leads': 5, 'cost_per_lead_minor': 2510},
        'followers_growth': followers
            ? {
                'available': true,
                'follow_changes': {'available': true, 'reason': null},
                'total': {'start': 1250, 'end': 1280, 'change': 30, 'change_percent': 2.4, 'follows': 47, 'unfollows': 9},
                'series': [
                  {'date': '2026-12-14', 'followers': null, 'follows': null, 'unfollows': null},
                  {'date': '2026-12-15', 'followers': 1250, 'follows': 12, 'unfollows': 4},
                  {'date': '2026-12-16', 'followers': 1280, 'follows': 35, 'unfollows': 5},
                ],
                'accounts': [
                  {'username': 'shop.insta', 'current': 1280, 'end': 1280, 'change': 30, 'change_percent': 2.4, 'follows': 47, 'unfollows': 9,
                    'note': 'Counted by Dhanode since 15 Dec 2026.'},
                ],
              }
            : {
                'available': false,
                'reason': 'No follower count has been read yet.',
                'follow_changes': null,
                'total': {'start': null, 'end': null, 'change': null},
                'series': [],
                'accounts': [],
              },
      };
    }
    if (path == '/conversations') {
      return {
        'items': [
          {'id': 'c1', 'participant': {'name': 'Priya Sharma', 'username': 'priya.shops'}, 'last_message': 'Price?', 'unread_count': 1, 'handling_mode': 'ai', 'tags': ['price']},
        ],
      };
    }
    if (path == '/conversations/c1') {
      return {
        'id': 'c1',
        'participant': {'name': 'Priya Sharma', 'username': 'priya.shops'},
        'account': {'id': 'instagram-1', 'username': 'shop.insta'},
        'handling_mode': 'ai',
        'ai_enabled': true,
        'status': 'open',
        'unread_count': 1,
        'can_reply': canReply,
        'assigned_to': null,
      };
    }
    if (path == '/conversations/c1/messages' && r.method == 'GET') {
      return [
        {'id': 'm1', 'direction': 'inbound', 'text': 'Price of the blue kurta?', 'status': 'received', 'sent_at': '2026-12-16T10:00:00+05:30'},
      ];
    }
    if (path == '/conversations/c1/messages' && r.method == 'POST') {
      throw DioException(
          requestOptions: r,
          response: Response(requestOptions: r, statusCode: 422, data: {
            'success': false,
            'message': 'Instagram is having problems. Try again in a few minutes.',
            'errors': {'text': ['Instagram is having problems. Try again in a few minutes.']},
          }));
    }
    if (path == '/conversations/c1/read') return <String, dynamic>{};
    if (path == '/comments') return {'items': [comment]};
    if (path == '/team') {
      return [
        {'id': 'user-1', 'name': 'Owner', 'role': 'Business owner', 'is_me': true},
        {'id': 'user-2', 'name': 'Asha Verma', 'role': 'Sales employee', 'is_me': false},
      ];
    }
    // The account's posts read live from Instagram, and one post's comments.
    if (path == '/accounts/instagram-1/posts') {
      return {
        'data': [
          {
            'id': '17890000000000001',
            'caption': 'Live from Instagram',
            'media_type': 'VIDEO',
            'media_product_type': 'REELS',
            'permalink': 'https://www.instagram.com/reel/abc/',
            'timestamp': '2026-12-18T10:00:00+0000',
            'like_count': 12,
            'comments_count': 1,
          }
        ],
        'next': null,
      };
    }
    if (path == '/accounts/instagram-1/media/17890000000000001/comments') return [comment];
    if (path == '/lead-forms') {
      if (r.method == 'PUT') savedLeadForm = Map<String, dynamic>.from(r.data as Map);
      return {
        'meta_connected': true,
        'webhook_ready': true,
        'form_discovery': false,
        'webhook_url': 'https://dhanode.test/api/v1/webhooks/meta/lead-ads',
        'forms': [
          {
            'form_id': '123456789',
            'name': 'Diwali offer form',
            'status': 'active',
            'field_mapping': {'budget_question': 'requirement'},
            'pipeline_id': null,
            'last_lead_at': '2026-12-18 10:00:00',
            'leads': 4,
          }
        ],
        'events': [
          {'id': 1, 'form_id': '123456789', 'status': 'processed', 'error': null, 'received_at': '2026-12-18 10:00:00', 'platform': 'ig', 'lead_id': 'lead-1'},
        ],
        'pipelines': [
          {'id': 'pipe-1', 'name': 'Sales'}
        ],
        'summary': {'instagram_leads': 4, 'facebook_leads': 0, 'failed': 0},
      };
    }
    return <String, dynamic>{};
  }

  Map<String, dynamic>? savedLeadForm;
}

/// Uses the fake server for everything except the file upload, which needs a real file.
class _UploadRepo extends SocialRepository {
  final _FakeServer server;
  String? uploadedTo;
  final _done = Completer<void>();
  _UploadRepo(this.server);
  void finish() => _done.complete();

  @override
  Future<Map<String, dynamic>> upload(String business, String postId, String path, String name,
      {String role = 'item', void Function(double)? onProgress}) async {
    onProgress?.call(.5);
    await _done.future;
    uploadedTo = postId;
    server.uploaded = true;
    return {'id': 'm1'};
  }
}

Future<_FakeServer> _pump(WidgetTester tester,
    {String? provider = 'instagram', String? tab, void Function(_FakeServer)? setup, List<Uri>? opened}) async {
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
    if (request.path.endsWith('/file')) {
      handler.resolve(Response(requestOptions: request, statusCode: 200, data: _FakeServer.png));
      return;
    }
    try {
      handler.resolve(Response(
          requestOptions: request, statusCode: 200, data: {'success': true, 'message': null, 'data': server.answer(request)}));
    } on DioException catch (e) {
      handler.reject(e);
    }
  }));
  addTearDown(() {
    // Put back exactly the original list. A plain clear() keeps Dio's content-type step, and adding the
    // original list on top would double that step after every test.
    dio.interceptors.clear(keepImplyContentTypeInterceptor: false);
    dio.interceptors.addAll(original);
  });
  await tester.pumpWidget(ProviderScope(
      overrides: [tenantProvider.overrideWith((ref) => _Tenant())],
      child: MaterialApp(
          theme: DhanodeTheme.lightTheme,
          home: SocialScreen(
              provider: provider,
              initialTab: tab,
              openBrowser: (url) async {
                opened?.add(url);
                return true;
              }))));
  await tester.pumpAndSettle();
  return server;
}

bool _called(_FakeServer s, String method, String path) =>
    s.requests.any((r) => r.method == method && r.path == '/businesses/biz-1/social$path');

void main() {
  testWidgets('setup required: banner shown, connect blocked, messages locked', (tester) async {
    await _pump(tester, tab: 'accounts', setup: (s) => s.configured = false);
    expect(find.text('Setup required'), findsOneWidget);
    final connect = tester.widget<FilledButton>(find.ancestor(of: find.text('Connect'), matching: find.byWidgetPredicate((w) => w is FilledButton)));
    expect(connect.onPressed, isNull);
    expect(find.text('Create post'), findsNothing);
    await tester.ensureVisible(find.text('Messages'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Messages'));
    await tester.pumpAndSettle();
    expect(find.text('Setup required: Instagram is not set up on this server yet.'), findsOneWidget);
  });

  testWidgets('connect opens only the official Instagram sign-in page', (tester) async {
    final opened = <Uri>[];
    final server = await _pump(tester, tab: 'accounts', opened: opened);
    expect(find.text('@shop.insta'), findsOneWidget);
    expect(find.text('Connected'), findsOneWidget);
    expect(find.text('Followers: 1,280'), findsOneWidget);
    // An Instagram account is already connected: like the website, the button adds another one
    // and asks Instagram to show its sign-in again.
    expect(find.text('Instagram asks you to sign in, so you can choose a different account.'), findsOneWidget);
    await tester.tap(find.text('Add another'));
    await tester.pumpAndSettle();
    expect(opened.single.host, 'www.instagram.com');
    expect(_called(server, 'POST', '/connect/instagram'), isTrue);
    expect((server.requests.last.data as Map)['client'], 'mobile');
    expect((server.requests.last.data as Map)['another_account'], isTrue);

    server.connectUrl = 'https://evil.example/oauth?state=abc';
    await tester.tap(find.text('Add another'));
    await tester.pumpAndSettle();
    expect(opened.length, 1);
    expect(find.text('Instagram sign-in could not be started.'), findsOneWidget);
  });

  testWidgets('Social Media opens Facebook Page sign-in from Accounts', (tester) async {
    final opened = <Uri>[];
    final server = await _pump(tester, provider: null, tab: 'accounts', opened: opened,
        setup: (s) {
      s.facebook = true;
      s.connectUrl = 'https://www.facebook.com/v23.0/dialog/oauth?client_id=1&state=abc';
    });
    await tester.scrollUntilVisible(find.text('Facebook Pages'), 260,
        scrollable: find.descendant(of: find.byType(ListView), matching: find.byType(Scrollable)).first);
    final section = find.ancestor(of: find.text('Facebook Pages'), matching: find.byType(Row));
    final connect = find.descendant(of: section.first, matching: find.widgetWithText(FilledButton, 'Connect'));
    await tester.ensureVisible(connect);
    await tester.tap(connect);
    await tester.pumpAndSettle();
    expect(opened.single.host, 'www.facebook.com');
    expect(_called(server, 'POST', '/connect/facebook'), isTrue);

    server.connectUrl = 'https://www.facebook.com.example.test/v23.0/dialog/oauth?state=abc';
    await tester.tap(connect);
    await tester.pumpAndSettle();
    expect(opened, hasLength(1));
    expect(find.text('Facebook sign-in could not be started.'), findsOneWidget);
  });

  testWidgets('failed post retries only through the server and shows the reason', (tester) async {
    final server = await _pump(tester, tab: 'posts');
    await tester.ensureVisible(find.text('Failed'));
    await tester.tap(find.text('Failed'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Instagram is limiting requests right now.'), findsOneWidget);
    await tester.tap(find.text('Post p-failed'));
    await tester.pumpAndSettle();
    expect(find.text('Edit'), findsNothing, reason: 'Failed posts are duplicated, not edited.');
    await tester.tap(find.text('Retry failed accounts'));
    await tester.pumpAndSettle();
    expect(_called(server, 'POST', '/posts/p-failed/retry'), isTrue);
  });

  testWidgets('composer saves a draft, uploads with progress and publishes after confirming', (tester) async {
    final server = await _pump(tester);
    await tester.tap(find.text('Create post'));
    await tester.pumpAndSettle();
    expect(find.text('New post'), findsOneWidget);
    // The only connected Instagram account is chosen; Threads is not on the Instagram screen.
    expect(find.text('@shop.insta'), findsWidgets);
    expect(find.text('@shop.threads'), findsNothing);
    await tester.enterText(find.widgetWithText(TextField, 'Write your caption. Hashtags, emojis and Hindi are fine.'), 'नई कुर्ती ✨ #Diwali');
    await tester.pump();
    expect(find.textContaining('/ 2200 characters · 1 hashtag'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('Save draft'), 300,
        scrollable: find.descendant(of: find.byType(SocialComposerScreen), matching: find.byType(Scrollable)).first);
    await tester.tap(find.text('Save draft'));
    await tester.pumpAndSettle();
    final create = server.requests.lastWhere((r) => r.method == 'POST' && r.path.endsWith('/posts'));
    final body = create.data as Map;
    expect(body['caption'], 'नई कुर्ती ✨ #Diwali');
    expect((body['destinations'] as List).single, {'connection_id': 'instagram-1', 'format': 'image'});
    expect(find.text('Draft saved.'), findsOneWidget);
    expect(find.text('Leave without saving?'), findsNothing);
  });

  testWidgets('upload saves the draft first, shows progress and lists the file', (tester) async {
    final server = await _pump(tester);
    final repo = _UploadRepo(server);
    final ctx = SoCtx(
        repo: repo,
        business: 'biz-1',
        provider: 'instagram',
        overview: server.overview(),
        reload: () async {},
        notice: (_) {},
        compose: (post, {format}) async => false);
    await tester.pumpWidget(MaterialApp(
        theme: DhanodeTheme.lightTheme,
        home: SocialComposerScreen(ctx: ctx, pickFiles: (kind) async => [const SoPickedFile('/phone/kurta.jpg', 'kurta.jpg')])));
    await tester.pumpAndSettle();
    await tester.enterText(find.widgetWithText(TextField, 'Write your caption. Hashtags, emojis and Hindi are fine.'), 'Kurta');
    await tester.ensureVisible(find.text('Add photos'));
    await tester.tap(find.text('Add photos'));
    for (var i = 0; i < 10; i++) {
      await tester.pump(const Duration(milliseconds: 50));
    }
    expect(find.text('Uploading kurta.jpg · 50%'), findsOneWidget);
    repo.finish();
    await tester.pumpAndSettle();
    // The draft is saved before the file is sent, so the file belongs to a real post.
    expect(_called(server, 'POST', '/posts'), isTrue);
    expect(repo.uploadedTo, 'p-new');
    expect(find.text('kurta.jpg'), findsOneWidget);
    expect(find.text('1080×1350 · 2.0 MB'), findsOneWidget);
    expect(find.textContaining('Uploading'), findsNothing);
    // The photo is shown in the list and in the preview, and downloaded once through Dhanode.
    final photos = find.byWidgetPredicate((w) => w is Image && w.image is ResizeImage && (w.image as ResizeImage).imageProvider is MemoryImage);
    expect(photos, findsNWidgets(2));
    expect(server.requests.where((r) => r.path == '/businesses/biz-1/social/posts/p-new/media/m1/file').length, 1);
    expect(find.bySemanticsLabel('Photo kurta.jpg'), findsWidgets);
    expect(tester.takeException(), isNull);
  });
  testWidgets('publish now asks first and is marked only from the server answer', (tester) async {
    final server = await _pump(tester, tab: 'posts');
    await tester.tap(find.text('Post p-draft'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Publish now'));
    await tester.pumpAndSettle();
    expect(find.text('Publish now?'), findsOneWidget);
    await tester.tap(find.text('Back'));
    await tester.pumpAndSettle();
    expect(_called(server, 'POST', '/posts/p-draft/publish'), isFalse);

    await tester.tap(find.text('Post p-draft'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Publish now'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Publish'));
    await tester.pumpAndSettle();
    expect(_called(server, 'POST', '/posts/p-draft/publish'), isTrue);
    expect(find.text('Sent for publishing.'), findsOneWidget);
  });

  testWidgets('insights: missing Meta numbers are "Not available", never 0; ad spend keeps its currency', (tester) async {
    await _pump(tester, tab: 'insights');
    expect(find.text('75.0%'), findsOneWidget);
    final list = find.descendant(of: find.byType(SocialInsightsTab), matching: find.byType(Scrollable)).first;
    await tester.scrollUntilVisible(find.textContaining('Not available. Meta metrics need the insights permission.'), 300, scrollable: list);
    expect(find.textContaining('Not available. Meta metrics need the insights permission.'), findsOneWidget);
    await tester.scrollUntilVisible(find.textContaining('125.50'), 300,
        scrollable: find.descendant(of: find.byType(SocialInsightsTab), matching: find.byType(Scrollable)).first);
    expect(find.textContaining('125.50'), findsOneWidget);
    expect(find.textContaining('25.10'), findsOneWidget);
    expect(find.textContaining('₹'), findsNothing);
  });

  testWidgets('insights with permission: numbers from Meta and Not available for the rest', (tester) async {
    await _pump(tester, tab: 'insights', setup: (s) => s.insights = true);
    expect(find.text('1,280'), findsWidgets);
    await tester.scrollUntilVisible(find.text('2,940'), 300,
        scrollable: find.descendant(of: find.byType(SocialInsightsTab), matching: find.byType(Scrollable)).first);
    expect(find.text('2,940'), findsOneWidget);
    expect(find.text('Not available'), findsWidgets);
  });

  testWidgets('conversation: refused reply keeps the text and shows why; closed window blocks replies', (tester) async {
    final server = await _pump(tester, tab: 'messages');
    expect(find.text('Priya Sharma'), findsOneWidget);
    await tester.tap(find.text('Priya Sharma'));
    await tester.pumpAndSettle();
    expect(_called(server, 'POST', '/conversations/c1/read'), isTrue);
    await tester.enterText(find.byType(TextField).last, 'It is Rs 1,499.');
    await tester.tap(find.byTooltip('Send'));
    await tester.pumpAndSettle();
    expect(find.text('Instagram is having problems. Try again in a few minutes.'), findsWidgets);
    expect(find.text('It is Rs 1,499.'), findsOneWidget);
    await tester.pageBack();
    await tester.pumpAndSettle();

    server.canReply = false;
    await tester.tap(find.text('Priya Sharma'));
    await tester.pumpAndSettle();
    expect(find.textContaining('only within 24 hours'), findsOneWidget);
    expect(find.byTooltip('Send'), findsNothing);
  });

  testWidgets('followers: growth from real counts with charts; unavailable is said, not 0', (tester) async {
    await _pump(tester, tab: 'insights');
    final list = find.descendant(of: find.byType(SocialInsightsTab), matching: find.byType(Scrollable)).first;
    await tester.scrollUntilVisible(find.byKey(const ValueKey('followers-chart')), 200, scrollable: list);
    expect(find.text('+30 (+2.4%)'), findsWidgets);
    expect(find.text('47'), findsOneWidget);
    expect(find.bySemanticsLabel('Followers: 1,250 on 2026-12-15, 1,280 on 2026-12-16'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('@shop.insta'), 200, scrollable: list);
    expect(find.byKey(const ValueKey('follow-changes-chart')), findsOneWidget);
    expect(find.textContaining('Counted by Dhanode since 15 Dec 2026.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('followers not read yet: the reason is shown and no chart', (tester) async {
    await _pump(tester, tab: 'insights', setup: (s) => s.followers = false);
    expect(find.text('Not available. No follower count has been read yet.'), findsOneWidget);
    expect(find.byKey(const ValueKey('followers-chart')), findsNothing);
  });

  testWidgets('chat can be given to a team member from the server list', (tester) async {
    final server = await _pump(tester, tab: 'messages');
    await tester.tap(find.text('Priya Sharma'));
    await tester.pumpAndSettle();
    await tester.tap(find.byType(PopupMenuButton<String>));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Assign to a team member…'));
    await tester.pumpAndSettle();
    expect(_called(server, 'GET', '/team'), isTrue);
    expect(find.text('Owner (you)'), findsOneWidget);
    await tester.tap(find.text('Asha Verma'));
    await tester.pumpAndSettle();
    final put = server.requests.lastWhere((r) => r.method == 'PUT' && r.path.endsWith('/conversations/c1'));
    expect(put.data, {'assigned_to': 'user-2'});
    expect(tester.takeException(), isNull);
  });

  testWidgets('comments show who has them, can be reassigned and filtered by team member', (tester) async {
    final server = await _pump(tester, tab: 'comments');
    final card = find.ancestor(of: find.text('Price?'), matching: find.byType(Card));
    expect(find.descendant(of: card, matching: find.text('Asha Verma')), findsOneWidget);
    await tester.tap(find.descendant(of: card, matching: find.text('Reassign')));
    await tester.pumpAndSettle();
    await tester.tap(find.descendant(of: find.byType(BottomSheet), matching: find.text('Nobody')));
    await tester.pumpAndSettle();
    final put = server.requests.lastWhere((r) => r.method == 'PUT' && r.path.endsWith('/comments/cm1'));
    expect(put.data, {'assigned_to': null});

    await tester.tap(find.text('Mine'));
    await tester.pumpAndSettle();
    expect(server.requests.last.queryParameters['assigned'], 'me');
    await tester.tap(find.text('Team member…'));
    await tester.pumpAndSettle();
    await tester.tap(find.descendant(of: find.byType(BottomSheet), matching: find.text('Asha Verma')));
    await tester.pumpAndSettle();
    expect(server.requests.last.queryParameters['assigned'], 'user-2');
    expect(find.widgetWithText(ChoiceChip, 'Asha Verma'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('threads screen offers only Threads tabs and connects with the Threads page', (tester) async {
    final opened = <Uri>[];
    await _pump(tester, provider: 'threads', tab: 'accounts', setup: (s) => s.connectUrl = 'https://threads.net/oauth/authorize?client_id=1&state=abc', opened: opened);
    expect(find.text('Replies'), findsOneWidget);
    expect(find.text('Messages'), findsNothing);
    await tester.tap(find.text('Connect'));
    await tester.pumpAndSettle();
    expect(opened.single.host, 'threads.net');
  });

  testWidgets('posts tab also shows the account posts read live from Instagram, with their comments', (tester) async {
    final server = await _pump(tester, tab: 'posts');
    await tester.tap(find.text('On Instagram'));
    await tester.pumpAndSettle();
    expect(find.text('Live from Instagram'), findsOneWidget);
    expect(find.text('Open on Instagram'), findsOneWidget);
    await tester.tap(find.ancestor(of: find.text('Comments'), matching: find.byWidgetPredicate((w) => w is TextButton)));
    await tester.pumpAndSettle();
    expect(find.text('Comments on this post'), findsOneWidget);
    expect(find.text('@priya.shops'), findsOneWidget);
    expect(_called(server, 'GET', '/accounts/instagram-1/media/17890000000000001/comments'), isTrue);
    expect(tester.takeException(), isNull);
  });

  testWidgets('Lead Ads tab shows forms and leads and keeps the question mapping when saving', (tester) async {
    final server = await _pump(tester, tab: 'leadads');
    expect(find.text('Instagram Lead Ads leads'), findsOneWidget);
    expect(find.text('Diwali offer form'), findsOneWidget);
    expect(find.text('Open lead'), findsOneWidget);
    await tester.tap(find.byTooltip('Form settings'));
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.text('Save'));
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(server.savedLeadForm?['form_id'], '123456789');
    expect(server.savedLeadForm?['field_mapping'], {'budget_question': 'requirement'});
    expect(find.text('Form saved.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('messages filter by who is answering and refresh themselves while open', (tester) async {
    final server = await _pump(tester, tab: 'messages');
    await tester.tap(find.text('Team replying'));
    await tester.pumpAndSettle();
    final conversations = server.requests.where((r) => r.path.endsWith('/conversations')).toList();
    expect(conversations.last.queryParameters['mode'], 'human');
    await tester.pump(const Duration(seconds: 16));
    await tester.pumpAndSettle();
    final after = server.requests.where((r) => r.path.endsWith('/conversations')).toList();
    expect(after.length, conversations.length + 1);
    expect(after.last.queryParameters['mode'], 'human');
    expect(tester.takeException(), isNull);
  });

  testWidgets('social overview fits a small phone with both platforms', (tester) async {
    await _pump(tester, provider: null);
    expect(find.text('Social Media'), findsOneWidget);
    expect(find.text('Instagram'), findsOneWidget);
    await tester.drag(find.byType(ListView).first, const Offset(0, -700));
    await tester.pumpAndSettle();
    expect(find.text('Threads'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
