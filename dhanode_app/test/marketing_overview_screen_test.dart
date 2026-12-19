import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/features/marketing/presentation/screens/marketing_overview_screen.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

class _Tenant extends TenantNotifier {
  _Tenant() {
    final business = BusinessModel(id: 'biz-1', name: 'Parity Shop');
    state = TenantState(activeBusiness: business, availableBusinesses: [business]);
  }
}

/// What GET /businesses/{business}/marketing/overview answers (the same shape as the server's test checks).
Map<String, dynamic> _overview({bool published = true, bool ads = true}) => {
      'period': {'key': '30d', 'from': '2026-11-20', 'to': '2026-12-19', 'days': 30, 'label': 'Last 30 days'},
      'timezone': 'Asia/Kolkata',
      'today': '2026-12-19',
      'ranges': {'today': 'Today', '7d': '7 days', '30d': '30 days', '90d': '90 days', 'custom': 'Custom'},
      'max_days': 366,
      'can': {'social': true, 'linkedin': true, 'youtube': true, 'meta': ads, 'meta_create': ads},
      'totals': {
        'accounts': 1,
        'accounts_attention': 1,
        'published': published ? 1 : 0,
        'scheduled': 1,
        'failed': 0,
        'drafts': 0,
        'followers': 1250
      },
      'channels': [
        {
          'key': 'instagram',
          'pf': 'instagram',
          'name': 'Instagram',
          'state': 'on',
          'sub': '@parity.shop',
          'stats': [
            {'label': 'Published', 'value': published ? 1 : 0},
            {'label': 'Scheduled', 'value': 1},
            {'label': 'Followers', 'value': 1250},
          ],
          'attention': 1,
          'target': 'instagram',
          'href': 'https://dhanode.test/admin/instagram',
        },
        {
          'key': 'linkedin',
          'pf': 'linkedin',
          'name': 'LinkedIn',
          'state': 'off',
          'sub': 'No profile connected',
          'stats': [
            {'label': 'Published', 'value': 0},
            {'label': 'Scheduled', 'value': 0},
          ],
          'attention': 0,
          'target': 'linkedin',
          'href': 'https://dhanode.test/admin/linkedin',
        },
        if (ads)
          {
            'key': 'meta',
            'pf': 'meta',
            'name': 'FB & Insta Ads',
            'state': 'off',
            'sub': 'Facebook not connected',
            'stats': [
              {'label': 'Active', 'value': 0},
              {'label': 'Paused', 'value': 0},
              {'label': 'Drafts', 'value': 0},
            ],
            'attention': 0,
            'target': 'meta.campaigns',
            'href': 'https://dhanode.test/admin/meta-ads/campaign-list',
          },
      ],
      'chart': {
        'step': 1,
        'max': 1,
        'total': published ? 1 : 0,
        'series': ['instagram', 'threads'],
        'buckets': [
          for (var d = 0; d < 30; d++)
            {
              'date': '2026-11-${20 + d}',
              'label': '${d + 1} Dec',
              'counts': {'instagram': published && d == 28 ? 1 : 0, 'threads': 0},
            }
        ],
      },
      'upcoming': [
        {
          'at': '2026-12-20T10:00:00+05:30',
          'when': 'Tomorrow, 10:00 AM',
          'pf': 'instagram',
          'channel': 'Instagram',
          'title': 'Weekend sale teaser',
          'target': 'social.calendar',
          'href': 'https://dhanode.test/admin/social?tab=calendar',
        }
      ],
      'attention': [
        {
          'tone': 'warn',
          'pf': 'instagram',
          'text': 'Instagram access for @parity.shop ends in 3 days',
          'action': 'Reconnect',
          'target': 'social.accounts',
          'href': 'https://dhanode.test/admin/social?tab=accounts',
        }
      ],
      'ads': ads
          ? {
              'connected': false,
              'ad_accounts': 0,
              'campaigns': {'active': 0, 'paused': 0, 'draft': 0, 'total': 0},
              'lead_events': 0,
              'results': null,
              'several_currencies': false,
            }
          : null,
    };

/// Pumps the screen inside a router; [opened] collects the screens it opens.
Future<List<RequestOptions>> _pump(WidgetTester tester,
    {Object? Function(RequestOptions)? answer, List<String>? opened, int? status}) async {
  tester.view.physicalSize = const Size(400, 4000);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);
  final requests = <RequestOptions>[];
  final dio = ApiClient().rawDio;
  final original = dio.interceptors.toList();
  dio.interceptors.clear();
  dio.interceptors.add(InterceptorsWrapper(onRequest: (r, h) {
    requests.add(r);
    if (status != null) {
      h.reject(DioException(
          requestOptions: r,
          type: DioExceptionType.badResponse,
          response: Response(
              requestOptions: r,
              statusCode: status,
              data: {'success': false, 'message': 'Your assigned role does not allow this action.'})));
      return;
    }
    h.resolve(Response(
        requestOptions: r, statusCode: 200, data: {'success': true, 'message': 'OK', 'data': (answer ?? (_) => _overview())(r)}));
  }));
  addTearDown(() {
    dio.interceptors.clear(keepImplyContentTypeInterceptor: false);
    dio.interceptors.addAll(original);
  });
  final router = GoRouter(routes: [
    GoRoute(path: '/', builder: (_, __) => const MarketingOverviewScreen()),
    for (final path in ['/social', '/instagram', '/linkedin', '/marketing/campaigns', '/marketing/social-accounts'])
      GoRoute(
          path: path,
          builder: (_, state) {
            opened?.add(state.uri.toString());
            return Scaffold(body: Text('Opened ${state.uri}'));
          }),
  ]);
  await tester.pumpWidget(ProviderScope(
      overrides: [tenantProvider.overrideWith((ref) => _Tenant())], child: MaterialApp.router(routerConfig: router)));
  await tester.pumpAndSettle();
  return requests;
}

void main() {
  testWidgets('shows the website overview: numbers, channels, attention, coming up and advertising', (tester) async {
    final requests = await _pump(tester);
    expect(requests.single.path, '/businesses/biz-1/marketing/overview');
    expect(requests.single.queryParameters['range'], '30d');
    expect(find.text('Last 30 days · times in Asia/Kolkata'), findsOneWidget);
    expect(find.text('1,250'), findsOneWidget);
    expect(find.text('1 need attention'), findsOneWidget);
    expect(find.text('Publishing activity'), findsOneWidget);
    expect(find.text('Instagram access for @parity.shop ends in 3 days'), findsOneWidget);
    expect(find.text('FB & Insta Ads'), findsOneWidget);
    expect(find.text('Published 1 · Scheduled 1 · Followers 1,250'), findsOneWidget);
    expect(find.text('1 to fix'), findsOneWidget);
    expect(find.text('Weekend sale teaser'), findsOneWidget);
    expect(find.text('Instagram · Tomorrow, 10:00 AM'), findsOneWidget);
    expect(find.textContaining('Ad results are not available in Dhanode yet.'), findsOneWidget);
    expect(find.textContaining('TikTok, X, LinkedIn Ads and YouTube Ads are not connected yet'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('choosing dates asks the server for them', (tester) async {
    final requests = await _pump(tester);
    await tester.tap(find.text('7 days'));
    await tester.pumpAndSettle();
    expect(requests.last.queryParameters['range'], '7d');
    expect(requests.last.queryParameters.containsKey('from'), isFalse);
  });

  testWidgets('links open the matching app screen', (tester) async {
    final opened = <String>[];
    await _pump(tester, opened: opened);
    await tester.tap(find.widgetWithText(OutlinedButton, 'Reconnect'));
    await tester.pumpAndSettle();
    expect(opened, ['/social?tab=accounts']);
    expect(find.text('Opened /social?tab=accounts'), findsOneWidget);
  });

  testWidgets('nothing published and no ads: empty chart and no Advertising section', (tester) async {
    await _pump(tester, answer: (_) => _overview(published: false, ads: false));
    expect(find.text('Nothing published in these dates'), findsOneWidget);
    expect(find.text('Create a post'), findsNWidgets(2)); // empty chart button and quick action
    expect(find.text('Advertising'), findsNothing);
    expect(find.text('New ad campaign'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('a role that cannot open any channel sees the server message and can try again', (tester) async {
    final requests = await _pump(tester, status: 403);
    expect(find.text('Your assigned role does not allow this action.'), findsOneWidget);
    await tester.tap(find.text('Try again'));
    await tester.pumpAndSettle();
    expect(requests.length, 2);
  });
}
