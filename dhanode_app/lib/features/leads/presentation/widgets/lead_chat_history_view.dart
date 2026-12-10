import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

class LeadChatHistoryView extends StatelessWidget {
  const LeadChatHistoryView({
    super.key,
    required this.leadName,
    required this.conversationId,
    required this.messages,
    required this.loading,
    required this.onRetry,
    this.unreadCount = 0,
    this.error,
    this.onOpenConversation,
  });

  final String leadName;
  final String? conversationId;
  final List<Map<String, dynamic>> messages;
  final bool loading;
  final int unreadCount;
  final String? error;
  final Future<void> Function() onRetry;
  final VoidCallback? onOpenConversation;

  static const _blue = Color(0xFF165DFA);
  static const _navy = Color(0xFF0C2348);
  static const _muted = Color(0xFF64748B);

  DateTime? _messageDate(Map<String, dynamic> message) {
    final raw = '${message['created_at'] ?? message['sent_at'] ?? ''}'.trim();
    return DateTime.tryParse(raw)?.toLocal();
  }

  bool _sameDay(DateTime? first, DateTime? second) =>
      first != null &&
      second != null &&
      first.year == second.year &&
      first.month == second.month &&
      first.day == second.day;

  String _messageText(Map<String, dynamic> message) {
    final text = '${message['text_body'] ?? message['text'] ?? ''}'.trim();
    if (text.isNotEmpty) return text;
    final type = '${message['message_type'] ?? 'message'}'.trim();
    return switch (type) {
      'image' => 'Photo',
      'video' => 'Video',
      'audio' => 'Audio message',
      'document' => 'Document',
      'sticker' => 'Sticker',
      'location' => 'Location',
      _ => 'Message',
    };
  }

  IconData? _mediaIcon(Map<String, dynamic> message) =>
      switch ('${message['message_type'] ?? ''}') {
        'image' || 'sticker' => Icons.image_outlined,
        'video' => Icons.videocam_outlined,
        'audio' => Icons.mic_none_rounded,
        'document' => Icons.description_outlined,
        'location' => Icons.location_on_outlined,
        _ => null,
      };

  String _dayLabel(DateTime date) {
    final now = DateTime.now();
    final yesterday = now.subtract(const Duration(days: 1));
    if (_sameDay(date, now)) return 'Today';
    if (_sameDay(date, yesterday)) return 'Yesterday';
    return DateFormat('dd MMM yyyy').format(date);
  }

  @override
  Widget build(BuildContext context) {
    if (conversationId == null) {
      return _emptyState(
        icon: Icons.chat_bubble_outline_rounded,
        title: 'No WhatsApp chat linked',
        message:
            'When this lead starts a WhatsApp conversation, the complete chat will appear here.',
      );
    }
    if (loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (error != null) {
      return _emptyState(
        icon: Icons.sync_problem_rounded,
        title: 'Unable to load chats',
        message: error!,
        action: FilledButton.icon(
          onPressed: onRetry,
          icon: const Icon(Icons.refresh_rounded),
          label: const Text('Retry'),
        ),
      );
    }

    return Column(children: [
      Container(
        margin: const EdgeInsets.fromLTRB(12, 12, 12, 6),
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Row(children: [
          Container(
            padding: const EdgeInsets.all(9),
            decoration: BoxDecoration(
              color: const Color(0xFFDCFCE7),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Icon(Icons.chat_rounded,
                color: Color(0xFF168A47), size: 21),
          ),
          const SizedBox(width: 10),
          Expanded(
            child:
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('Chat with $leadName',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                      color: _navy, fontSize: 14, fontWeight: FontWeight.w800)),
              const SizedBox(height: 2),
              Text(
                  '${messages.length} ${messages.length == 1 ? 'message' : 'messages'}${unreadCount > 0 ? ' • $unreadCount unread' : ''}',
                  style: const TextStyle(color: _muted, fontSize: 11)),
            ]),
          ),
          FilledButton.icon(
            key: const ValueKey('open-lead-full-chat'),
            onPressed: onOpenConversation,
            style: FilledButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 11),
              minimumSize: const Size(0, 40),
            ),
            icon: const Icon(Icons.open_in_new_rounded, size: 15),
            label: const Text('Open', style: TextStyle(fontSize: 11)),
          ),
        ]),
      ),
      Expanded(
        child: messages.isEmpty
            ? _emptyState(
                icon: Icons.forum_outlined,
                title: 'No messages yet',
                message: 'This conversation does not have any messages yet.',
                action: TextButton.icon(
                  onPressed: onOpenConversation,
                  icon: const Icon(Icons.chat_rounded),
                  label: const Text('Open conversation'),
                ),
              )
            : RefreshIndicator(
                onRefresh: onRetry,
                child: ListView.builder(
                  key: const ValueKey('lead-chat-message-list'),
                  padding: const EdgeInsets.fromLTRB(12, 6, 12, 22),
                  itemCount: messages.length,
                  itemBuilder: (context, index) {
                    final message = messages[index];
                    final date = _messageDate(message);
                    final previous =
                        index == 0 ? null : _messageDate(messages[index - 1]);
                    return Column(children: [
                      if (date != null && !_sameDay(date, previous))
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          child: Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 10, vertical: 4),
                            decoration: BoxDecoration(
                              color: const Color(0xFFE9EEF6),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Text(_dayLabel(date),
                                style: const TextStyle(
                                    color: _muted,
                                    fontSize: 9,
                                    fontWeight: FontWeight.w700)),
                          ),
                        ),
                      _bubble(context, message, date),
                    ]);
                  },
                ),
              ),
      ),
    ]);
  }

  Widget _bubble(BuildContext context, Map<String, dynamic> message,
      DateTime? messageDate) {
    final outgoing = '${message['direction']}' == 'outbound';
    final icon = _mediaIcon(message);
    final status = '${message['status'] ?? ''}'.trim();
    return Align(
      key: ValueKey('lead-message-${message['public_id'] ?? message['id']}'),
      alignment: outgoing ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(bottom: 7),
        padding: const EdgeInsets.fromLTRB(12, 9, 10, 7),
        constraints:
            BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * .78),
        decoration: BoxDecoration(
          color: outgoing ? const Color(0xFFDDEBFF) : Colors.white,
          borderRadius: BorderRadius.only(
            topLeft: const Radius.circular(15),
            topRight: const Radius.circular(15),
            bottomLeft: Radius.circular(outgoing ? 15 : 4),
            bottomRight: Radius.circular(outgoing ? 4 : 15),
          ),
          border: Border.all(
            color: outgoing ? const Color(0xFFBBD3FA) : const Color(0xFFE2E8F0),
          ),
        ),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(outgoing ? 'Team' : leadName,
              style: TextStyle(
                  color: outgoing ? _blue : const Color(0xFF168A47),
                  fontSize: 9,
                  fontWeight: FontWeight.w800)),
          const SizedBox(height: 4),
          Row(mainAxisSize: MainAxisSize.min, children: [
            if (icon != null) ...[
              Icon(icon, size: 17, color: _muted),
              const SizedBox(width: 6),
            ],
            Flexible(
              child: Text(_messageText(message),
                  style: const TextStyle(
                      color: Color(0xFF263548), fontSize: 12.5, height: 1.35)),
            ),
          ]),
          const SizedBox(height: 4),
          Row(mainAxisSize: MainAxisSize.min, children: [
            if (messageDate != null)
              Text(DateFormat('hh:mm a').format(messageDate),
                  style: const TextStyle(color: _muted, fontSize: 8.5)),
            if (outgoing && status.isNotEmpty) ...[
              const SizedBox(width: 5),
              Icon(
                status == 'read' ? Icons.done_all_rounded : Icons.done_rounded,
                color: status == 'read' ? _blue : _muted,
                size: 13,
              ),
            ],
          ]),
        ]),
      ),
    );
  }

  Widget _emptyState({
    required IconData icon,
    required String title,
    required String message,
    Widget? action,
  }) =>
      ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 30, vertical: 70),
        children: [
          Icon(icon, color: _blue, size: 46),
          const SizedBox(height: 14),
          Text(title,
              textAlign: TextAlign.center,
              style: const TextStyle(
                  color: _navy, fontSize: 17, fontWeight: FontWeight.w800)),
          const SizedBox(height: 7),
          Text(message,
              textAlign: TextAlign.center,
              style: const TextStyle(color: _muted, height: 1.5, fontSize: 12)),
          if (action != null) ...[
            const SizedBox(height: 15),
            Center(child: action),
          ],
        ],
      );
}
