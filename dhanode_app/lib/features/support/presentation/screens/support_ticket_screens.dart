import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:uuid/uuid.dart';
import '../../../../core/network/api_exceptions.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/widgets/dhanode_empty_state.dart';
import '../../data/support_ticket.dart';

const _bar = Color(0xFF0A1B39);

String _errorText(Object error) => error is ApiException
    ? error.message
    : 'Something went wrong. Please try again.';

bool _isDark(BuildContext context) =>
    Theme.of(context).brightness == Brightness.dark;

Color _muted(BuildContext context) => _isDark(context)
    ? DhanodeColors.textSecondaryDark
    : DhanodeColors.textSecondaryLight;

BoxDecoration _card(BuildContext context) => BoxDecoration(
      color: _isDark(context) ? DhanodeColors.darkCard : Colors.white,
      borderRadius: BorderRadius.circular(14),
      border: Border.all(
          color: _isDark(context)
              ? DhanodeColors.darkBorder
              : DhanodeColors.lightBorder),
    );

class _StatusBadge extends StatelessWidget {
  const _StatusBadge(this.ticket);
  final SupportTicket ticket;

  @override
  Widget build(BuildContext context) {
    final (background, text) = ticket.isFinished
        ? (const Color(0xFFE2E8F0), const Color(0xFF334155))
        : ticket.needsReply
            ? (DhanodeColors.warningLight, const Color(0xFF92400E))
            : (DhanodeColors.successLight, const Color(0xFF065F46));
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
          color: background, borderRadius: BorderRadius.circular(8)),
      child: Text(ticket.statusLabel,
          style: TextStyle(
              fontSize: 12, fontWeight: FontWeight.w700, color: text)),
    );
  }
}

/// The signed-in person's own support tickets.
class SupportTicketsScreen extends StatefulWidget {
  const SupportTicketsScreen({super.key});

  @override
  State<SupportTicketsScreen> createState() => _SupportTicketsScreenState();
}

class _SupportTicketsScreenState extends State<SupportTicketsScreen> {
  final _api = const SupportTicketApi();
  List<SupportTicket>? _tickets;
  int _page = 1;
  bool _hasMore = false;
  bool _loadingMore = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final result = await _api.list();
      if (!mounted) return;
      setState(() {
        _tickets = result.tickets;
        _hasMore = result.hasMore;
        _page = 1;
        _error = null;
      });
    } catch (error) {
      if (mounted) setState(() => _error = _errorText(error));
    }
  }

  Future<void> _loadMore() async {
    setState(() => _loadingMore = true);
    try {
      final result = await _api.list(page: _page + 1);
      if (!mounted) return;
      setState(() {
        final known = {for (final ticket in _tickets!) ticket.id};
        _tickets = [
          ..._tickets!,
          ...result.tickets.where((ticket) => !known.contains(ticket.id)),
        ];
        _hasMore = result.hasMore;
        _page++;
      });
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(_errorText(error))));
      }
    } finally {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  Future<void> _open(String path) async {
    await context.push(path);
    if (mounted) await _load();
  }

  @override
  Widget build(BuildContext context) {
    final tickets = _tickets;
    return Scaffold(
      appBar: AppBar(
        backgroundColor: _bar,
        foregroundColor: Colors.white,
        title: const Text('My Support Tickets',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
        actions: [
          IconButton(
            tooltip: 'Create ticket',
            onPressed: () => _open('/support/create-ticket'),
            icon: const Icon(Icons.add_rounded),
          ),
        ],
      ),
      body: SafeArea(
        child: tickets == null
            ? _error == null
                ? const Center(child: CircularProgressIndicator())
                : _LoadError(message: _error!, onRetry: _retry)
            : RefreshIndicator(
                onRefresh: _load,
                child: ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(16),
                  children: [
                    if (_error != null) _ErrorLine(_error!),
                    if (tickets.isEmpty)
                      DhanodeEmptyState(
                        icon: Icons.confirmation_number_outlined,
                        title: 'No tickets yet',
                        description:
                            'Tell us what is wrong and our team will answer here.',
                        actionText: 'New ticket',
                        onAction: () => _open('/support/create-ticket'),
                      ),
                    for (final ticket in tickets) _ticketCard(ticket),
                    if (_hasMore)
                      TextButton(
                        onPressed: _loadingMore ? null : _loadMore,
                        child: Text(_loadingMore ? 'Loading…' : 'Show more'),
                      ),
                  ],
                ),
              ),
      ),
    );
  }

  void _retry() {
    setState(() => _error = null);
    _load();
  }

  Widget _ticketCard(SupportTicket ticket) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: () =>
              _open('/support/tickets/${Uri.encodeComponent(ticket.id)}'),
          child: Container(
            padding: const EdgeInsets.all(16),
            decoration: _card(context),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(ticket.title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                        fontSize: 15, fontWeight: FontWeight.w700)),
                const SizedBox(height: 4),
                Text(
                    [ticket.number, ticket.sentAt]
                        .where((part) => part.isNotEmpty)
                        .join(' • '),
                    style: TextStyle(fontSize: 12, color: _muted(context))),
                const SizedBox(height: 10),
                _StatusBadge(ticket),
              ],
            ),
          ),
        ),
      );
}

/// One ticket with the whole conversation and a reply box.
class SupportTicketDetailsScreen extends StatefulWidget {
  const SupportTicketDetailsScreen({super.key, required this.ticketId});
  final String ticketId;

  @override
  State<SupportTicketDetailsScreen> createState() =>
      _SupportTicketDetailsScreenState();
}

class _SupportTicketDetailsScreenState
    extends State<SupportTicketDetailsScreen> {
  final _api = const SupportTicketApi();
  final _reply = TextEditingController();
  SupportConversation? _conversation;
  String? _error;
  String? _replyError;
  String? _requestKey;
  bool _sending = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _reply.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final conversation = await _api.open(widget.ticketId);
      if (!mounted) return;
      setState(() {
        _conversation = conversation;
        _error = null;
      });
    } catch (error) {
      if (mounted) setState(() => _error = _errorText(error));
    }
  }

  Future<void> _send() async {
    final text = _reply.text.trim();
    if (_sending) return;
    if (text.isEmpty) {
      setState(() => _replyError = 'Write a message first.');
      return;
    }
    FocusManager.instance.primaryFocus?.unfocus();
    setState(() {
      _sending = true;
      _replyError = null;
    });
    _requestKey ??= const Uuid().v4();
    try {
      await _api.reply(widget.ticketId, text, _requestKey!);
      _requestKey = null;
      _reply.clear();
      await _load();
    } catch (error) {
      if (mounted) setState(() => _replyError = _errorText(error));
      // The team may have closed the ticket in the meantime.
      if (error is ValidationException) await _load();
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final conversation = _conversation;
    return Scaffold(
      appBar: AppBar(
        backgroundColor: _bar,
        foregroundColor: Colors.white,
        title: const Text('Support Ticket',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
      ),
      body: SafeArea(
        child: conversation == null
            ? _error == null
                ? const Center(child: CircularProgressIndicator())
                : _LoadError(
                    message: _error!,
                    onRetry: () {
                      setState(() => _error = null);
                      _load();
                    })
            : Column(
                children: [
                  Expanded(
                    child: RefreshIndicator(
                      onRefresh: _load,
                      child: ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.all(16),
                        children: [
                          if (_error != null) _ErrorLine(_error!),
                          _header(conversation.ticket),
                          const SizedBox(height: 16),
                          for (final message in conversation.messages)
                            _bubble(message),
                        ],
                      ),
                    ),
                  ),
                  conversation.ticket.isFinished
                      ? _finished(conversation.ticket)
                      : _replyBox(),
                ],
              ),
      ),
    );
  }

  Widget _header(SupportTicket ticket) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(ticket.title,
              style:
                  const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
          const SizedBox(height: 4),
          SelectableText(ticket.number,
              style: TextStyle(fontSize: 12, color: _muted(context))),
          const SizedBox(height: 10),
          _StatusBadge(ticket),
        ],
      );

  Widget _bubble(SupportMessage message) => Container(
        margin: EdgeInsets.only(
            bottom: 12,
            left: message.fromTeam ? 0 : 32,
            right: message.fromTeam ? 32 : 0),
        padding: const EdgeInsets.all(12),
        decoration: message.fromTeam
            ? _card(context).copyWith(
                color: _isDark(context)
                    ? DhanodeColors.darkSurface
                    : DhanodeColors.primaryLight)
            : _card(context),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(message.fromTeam ? 'Dhanode team' : 'You',
                style:
                    const TextStyle(fontSize: 13, fontWeight: FontWeight.w800)),
            if (message.sentAt.isNotEmpty)
              Text(message.sentAt,
                  style: TextStyle(fontSize: 11, color: _muted(context))),
            const SizedBox(height: 6),
            SelectableText(message.text, style: const TextStyle(fontSize: 14)),
            for (final file in message.files)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Row(children: [
                  Icon(Icons.attach_file_rounded,
                      size: 16, color: _muted(context)),
                  const SizedBox(width: 4),
                  Expanded(
                      child: Text(file,
                          style:
                              TextStyle(fontSize: 12, color: _muted(context)))),
                ]),
              ),
          ],
        ),
      );

  Widget _finished(SupportTicket ticket) => Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
                'This ticket is ${ticket.status}. Create a new ticket if you still need help.',
                textAlign: TextAlign.center,
                style: TextStyle(color: _muted(context))),
            const SizedBox(height: 8),
            OutlinedButton(
                onPressed: () => context.push('/support/create-ticket'),
                child: const Text('Create ticket')),
          ],
        ),
      );

  Widget _replyBox() => Padding(
        padding: const EdgeInsets.fromLTRB(16, 8, 8, 12),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            Expanded(
              child: TextField(
                key: const ValueKey('ticket-reply'),
                controller: _reply,
                enabled: !_sending,
                minLines: 1,
                maxLines: 5,
                maxLength: 10000,
                onChanged: (_) {
                  _requestKey = null;
                  if (_replyError != null) setState(() => _replyError = null);
                },
                decoration: InputDecoration(
                  hintText: 'Write a reply',
                  counterText: '',
                  errorText: _replyError,
                  errorMaxLines: 3,
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14)),
                ),
              ),
            ),
            const SizedBox(width: 4),
            IconButton(
              tooltip: 'Send reply',
              onPressed: _sending ? null : _send,
              color: DhanodeColors.primary,
              icon: _sending
                  ? const SizedBox.square(
                      dimension: 20,
                      child: CircularProgressIndicator(strokeWidth: 2))
                  : const Icon(Icons.send_rounded),
            ),
          ],
        ),
      );
}

class _ErrorLine extends StatelessWidget {
  const _ErrorLine(this.message);
  final String message;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child:
            Text(message, style: const TextStyle(color: DhanodeColors.error)),
      );
}

class _LoadError extends StatelessWidget {
  const _LoadError({required this.message, required this.onRetry});
  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
        child: DhanodeEmptyState(
          icon: Icons.cloud_off_rounded,
          title: 'Could not load',
          description: message,
          actionText: 'Try again',
          onAction: onRetry,
        ),
      );
}
