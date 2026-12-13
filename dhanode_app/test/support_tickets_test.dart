import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/features/more/presentation/notification_destination.dart';
import 'package:dhanode_app/features/more/presentation/screens/settings_and_billing_screens.dart';
import 'package:dhanode_app/features/support/presentation/screens/support_ticket_screens.dart';

Map<String, dynamic> _ticket(String id, String subject, String status) => {
      'public_id': id,
      'user_id': 7,
      'ticket_number': 'TCK-$id',
      'subject': subject,
      'description': 'Where is it?',
      'status': status,
      'created_at': '2026-12-13T12:36:00+00:00',
    };

Map<String, dynamic> _message(int sender, String text,
        {List<Map<String, dynamic>> files = const []}) =>
    {
      'sender_user_id': sender,
      'message': text,
      'created_at': '2026-12-13T12:36:00+00:00',
      'attachments': files,
    };

void main() {
  late List<RequestOptions> requests;
  late Map<String, dynamic> Function(RequestOptions request) answer;
  late int? failWith;
  late String failMessage;

  setUp(() {
    requests = [];
    failWith = null;
    failMessage = 'Server is busy';
    ApiClient().rawDio.interceptors.clear();
    ApiClient().rawDio.interceptors.add(InterceptorsWrapper(onRequest: (r, h) {
      requests.add(r);
      if (failWith != null) {
        h.reject(DioException(
            requestOptions: r,
            type: DioExceptionType.badResponse,
            response: Response(
                requestOptions: r,
                statusCode: failWith,
                data: <String, dynamic>{'message': failMessage})));
        return;
      }
      h.resolve(Response(
          requestOptions: r,
          statusCode: 200,
          data: <String, dynamic>{'success': true, ...answer(r)}));
    }));
  });

  Future<void> mount(WidgetTester tester, String location) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(MaterialApp.router(
        routerConfig: GoRouter(initialLocation: location, routes: [
      GoRoute(
          path: '/support',
          builder: (_, __) => const SupportAndTrainingScreen()),
      GoRoute(
          path: '/support/tickets',
          builder: (_, __) => const SupportTicketsScreen()),
      GoRoute(
          path: '/support/tickets/:ticketId',
          builder: (_, state) => SupportTicketDetailsScreen(
              ticketId: state.pathParameters['ticketId']!)),
      GoRoute(
          path: '/support/create-ticket',
          builder: (_, __) => const Scaffold(body: Text('Create form'))),
    ])));
    await tester.pumpAndSettle();
  }

  testWidgets('lists own tickets, loads more and opens one', (tester) async {
    answer = (r) {
      if (r.path == '/support-tickets') {
        final second = r.queryParameters['page'] == 2;
        return {
          'data': [
            second
                ? _ticket('B', 'Old question', 'closed')
                : _ticket('A', 'Invoice is missing', 'waiting')
          ],
          'meta': {
            'pagination': {'last_page': 2}
          }
        };
      }
      return {
        'data': {
          'ticket': _ticket('A', 'Invoice is missing', 'waiting'),
          'messages': [
            _message(7, 'Where is it?', files: [
              {'name': 'bill.pdf'}
            ]),
            _message(1, 'We sent it again'),
          ]
        }
      };
    };
    await mount(tester, '/support/tickets');
    expect(find.text('Invoice is missing'), findsOneWidget);
    expect(find.text('Waiting for your reply'), findsOneWidget);
    await tester.tap(find.text('Show more'));
    await tester.pumpAndSettle();
    expect(find.text('Old question'), findsOneWidget);
    expect(find.text('Closed'), findsOneWidget);
    expect(find.text('Show more'), findsNothing);

    await tester.tap(find.text('Invoice is missing'));
    await tester.pumpAndSettle();
    expect(requests.last.path, '/support-tickets/A');
    expect(find.text('You'), findsOneWidget);
    expect(find.text('Dhanode team'), findsOneWidget);
    expect(find.text('We sent it again'), findsOneWidget);
    expect(find.text('bill.pdf'), findsOneWidget);
    expect(find.textContaining('DHN-24817'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('sends a reply once and keeps the text when it fails',
      (tester) async {
    var sent = false;
    answer = (r) {
      if (r.method == 'POST') {
        sent = true;
        return {'data': <String, dynamic>{}};
      }
      return {
        'data': {
          'ticket':
              _ticket('A', 'Invoice is missing', sent ? 'open' : 'waiting'),
          'messages': [
            _message(7, 'Where is it?'),
            if (sent) _message(7, 'Found it'),
          ]
        }
      };
    };
    await mount(tester, '/support/tickets/A');
    await tester.tap(find.byTooltip('Send reply'));
    await tester.pumpAndSettle();
    expect(find.text('Write a message first.'), findsOneWidget);
    expect(requests.where((r) => r.method == 'POST'), isEmpty);

    await tester.enterText(
        find.byKey(const ValueKey('ticket-reply')), ' Found it ');
    failWith = 500;
    await tester.tap(find.byTooltip('Send reply'));
    await tester.pumpAndSettle();
    expect(find.text('Server is busy'), findsOneWidget);
    expect(find.text(' Found it '), findsOneWidget);

    failWith = null;
    await tester.tap(find.byTooltip('Send reply'));
    await tester.pumpAndSettle();
    final posts = requests.where((r) => r.method == 'POST').toList();
    expect(posts.length, 2);
    expect(posts.last.path, '/support-tickets/A/messages');
    expect(posts.last.data, {'message': 'Found it'});
    expect(posts.first.headers['Idempotency-Key'], isNotEmpty);
    expect(posts.last.headers['Idempotency-Key'],
        posts.first.headers['Idempotency-Key']);
    expect(find.text('Found it'), findsOneWidget);
    expect(find.text('Open'), findsOneWidget);
    expect(
        tester
            .widget<TextField>(find.byKey(const ValueKey('ticket-reply')))
            .controller!
            .text,
        isEmpty);
    expect(tester.takeException(), isNull);
  });

  testWidgets('a closed ticket takes no reply', (tester) async {
    answer = (_) => {
          'data': {
            'ticket': _ticket('A', 'Invoice is missing', 'closed'),
            'messages': [_message(7, 'Where is it?')]
          }
        };
    await mount(tester, '/support/tickets/A');
    expect(find.byKey(const ValueKey('ticket-reply')), findsNothing);
    expect(find.textContaining('This ticket is closed.'), findsOneWidget);
    await tester.tap(find.text('Create ticket'));
    await tester.pumpAndSettle();
    expect(find.text('Create form'), findsOneWidget);
  });

  testWidgets('shows empty and error states and tries again', (tester) async {
    answer = (_) => {'data': <dynamic>[]};
    failWith = 500;
    await mount(tester, '/support/tickets');
    expect(find.text('Server is busy'), findsOneWidget);
    failWith = null;
    await tester.tap(find.text('Try again'));
    await tester.pumpAndSettle();
    expect(find.text('No tickets yet'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('a ticket that cannot be opened says why', (tester) async {
    failWith = 404;
    failMessage = 'Support ticket not found';
    await mount(tester, '/support/tickets/X');
    expect(find.text('Support ticket not found'), findsOneWidget);
    expect(find.text('Try again'), findsOneWidget);
  });

  testWidgets('help page leads to the tickets and promises no time',
      (tester) async {
    answer = (_) => {'data': <dynamic>[]};
    await mount(tester, '/support');
    expect(find.textContaining('2 hours'), findsNothing);
    await tester.ensureVisible(find.text('My Support Tickets'));
    await tester.tap(find.text('My Support Tickets'));
    await tester.pumpAndSettle();
    expect(find.text('No tickets yet'), findsOneWidget);
  });

  test('an answer opens its own ticket, whatever its text says', () {
    final item = {
      'type': 'support_reply',
      'data': {
        'category': 'support',
        'ticket_id': '01TICKET',
        'route': '/support/help',
        'message': 'Your video invoice: check the lead'
      }
    };
    expect(NotificationDestination.kindFor(item), NotificationKind.support);
    expect(
        NotificationDestination.routeFor(item), '/support/tickets/01TICKET');
  });
}
