import 'package:dhanode_app/features/leads/presentation/widgets/lead_chat_history_view.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('shows lead conversation with inbound and outbound messages',
      (tester) async {
    await tester.binding.setSurfaceSize(const Size(360, 800));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    var opened = false;

    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: LeadChatHistoryView(
          leadName: 'Dan Dsouza',
          conversationId: 'conversation-1',
          unreadCount: 2,
          loading: false,
          onRetry: () async {},
          onOpenConversation: () => opened = true,
          messages: const [
            {
              'public_id': 'message-1',
              'direction': 'inbound',
              'message_type': 'text',
              'text_body': 'Can you engrave this wooden board?',
              'status': 'received',
              'created_at': '2099-05-10T09:00:00Z',
            },
            {
              'public_id': 'message-2',
              'direction': 'outbound',
              'message_type': 'text',
              'text_body': 'Yes, please share the required size.',
              'status': 'read',
              'created_at': '2099-05-10T09:05:00Z',
            },
          ],
        ),
      ),
    ));
    await tester.pumpAndSettle();

    expect(find.text('Chat with Dan Dsouza'), findsOneWidget);
    expect(find.text('2 messages • 2 unread'), findsOneWidget);
    expect(find.text('Can you engrave this wooden board?'), findsOneWidget);
    expect(find.text('Yes, please share the required size.'), findsOneWidget);
    expect(find.text('Team'), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.tap(find.byKey(const ValueKey('open-lead-full-chat')));
    expect(opened, isTrue);
  });

  testWidgets('shows a clear state when no WhatsApp chat is linked',
      (tester) async {
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: LeadChatHistoryView(
          leadName: 'Manual Lead',
          conversationId: null,
          messages: const [],
          loading: false,
          onRetry: () async {},
        ),
      ),
    ));

    expect(find.text('No WhatsApp chat linked'), findsOneWidget);
  });
}
