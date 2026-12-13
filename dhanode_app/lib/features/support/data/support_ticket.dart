import 'package:dio/dio.dart';
import 'package:intl/intl.dart';
import '../../../core/network/api_client.dart';

String _text(Object? value) => value?.toString().trim() ?? '';

/// The server sends times with their zone; the phone shows its own local time.
String formatTicketTime(Object? value) {
  final time = DateTime.tryParse(_text(value));
  return time == null
      ? ''
      : DateFormat('dd MMM yyyy, hh:mm a').format(time.toLocal());
}

class SupportTicket {
  SupportTicket({
    required this.id,
    required this.number,
    required this.subject,
    required this.description,
    required this.status,
    required this.sentAt,
  });

  factory SupportTicket.fromJson(Map<String, dynamic> json) => SupportTicket(
        id: _text(json['public_id']),
        number: _text(json['ticket_number']),
        subject: _text(json['subject']),
        description: _text(json['description']),
        status: _text(json['status']),
        sentAt: formatTicketTime(json['created_at']),
      );

  final String id;
  final String number;
  final String subject;
  final String description;
  final String status;
  final String sentAt;

  String get title => subject.isEmpty ? 'Support ticket' : subject;
  bool get isFinished => status == 'resolved' || status == 'closed';
  bool get needsReply => status == 'waiting';
  String get statusLabel => switch (status) {
        'waiting' => 'Waiting for your reply',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
        _ => 'Open',
      };
}

class SupportMessage {
  SupportMessage({
    required this.text,
    required this.fromTeam,
    required this.sentAt,
    required this.files,
  });

  final String text;
  final bool fromTeam;
  final String sentAt;
  final List<String> files;
}

class SupportConversation {
  SupportConversation({required this.ticket, required this.messages});

  factory SupportConversation.fromJson(Map<String, dynamic> json) {
    final raw = Map<String, dynamic>.from(json['ticket'] as Map);
    final ticket = SupportTicket.fromJson(raw);
    final owner = _text(raw['user_id']);
    final messages = [
      for (final row in json['messages'] as List? ?? const [])
        SupportMessage(
          text: _text(row['message']),
          // Every message not written by the ticket's owner is an answer.
          fromTeam: _text(row['sender_user_id']) != owner,
          sentAt: formatTicketTime(row['created_at']),
          files: [
            for (final file in row['attachments'] as List? ?? const [])
              _text(file['name']).isEmpty ? 'File' : _text(file['name']),
          ],
        ),
    ];
    if (!messages.any((message) => !message.fromTeam)) {
      messages.insert(
          0,
          SupportMessage(
              text: ticket.description,
              fromTeam: false,
              sentAt: ticket.sentAt,
              files: const []));
    }
    return SupportConversation(ticket: ticket, messages: messages);
  }

  final SupportTicket ticket;
  final List<SupportMessage> messages;
}

class SupportTicketPage {
  SupportTicketPage(this.tickets, {required this.hasMore});
  final List<SupportTicket> tickets;
  final bool hasMore;
}

class SupportTicketApi {
  const SupportTicketApi();

  Future<SupportTicketPage> list({int page = 1}) async {
    final response = await ApiClient().get<List<SupportTicket>>(
      '/support-tickets',
      queryParameters: {'page': page},
      fromJson: (json) => [
        for (final row in json as List)
          SupportTicket.fromJson(Map<String, dynamic>.from(row as Map)),
      ],
    );
    final pagination = response.meta?['pagination'];
    final last = pagination is Map ? pagination['last_page'] : null;
    return SupportTicketPage(response.data ?? const [],
        hasMore: last is int && page < last);
  }

  Future<SupportConversation> open(String id) async {
    final response = await ApiClient().get<SupportConversation>(
      '/support-tickets/${Uri.encodeComponent(id)}',
      fromJson: (json) => SupportConversation.fromJson(
          Map<String, dynamic>.from(json as Map)),
    );
    return response.data!;
  }

  /// [requestKey] stays the same on a retry, so a message is never sent twice.
  Future<void> reply(String id, String message, String requestKey) =>
      ApiClient().request<void>(
        path: '/support-tickets/${Uri.encodeComponent(id)}/messages',
        method: 'POST',
        data: {'message': message},
        options: Options(headers: {'Idempotency-Key': requestKey}),
        fromJson: (_) {},
      );
}
