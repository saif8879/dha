import 'dart:async';
import 'package:flutter/material.dart';
import '../../../core/theme/app_colors.dart';
import 'social_engagement_tabs.dart';
import 'social_screen.dart';
import 'social_shared.dart';

/// One Instagram conversation. Replies go through the Dhanode server, which
/// keeps Instagram's 24-hour rule: after that only the customer can restart the chat.
class SocialConversationScreen extends StatefulWidget {
  final SoCtx ctx;
  final String conversationId;
  final Duration refreshEvery;
  const SocialConversationScreen(
      {super.key,
      required this.ctx,
      required this.conversationId,
      this.refreshEvery = const Duration(seconds: 15)});

  @override
  State<SocialConversationScreen> createState() => _SocialConversationScreenState();
}

class _SocialConversationScreenState extends State<SocialConversationScreen> {
  Map<String, dynamic> _c = {};
  List<Map<String, dynamic>> _messages = [];
  bool _loading = true, _busy = false;
  String? _error;
  final _text = TextEditingController();
  Timer? _timer;

  SoCtx get ctx => widget.ctx;
  String get _base => '/conversations/${widget.conversationId}';

  @override
  void initState() {
    super.initState();
    _load(markRead: true);
    _timer = Timer.periodic(widget.refreshEvery, (_) {
      if (!_busy) _load(quiet: true);
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    _text.dispose();
    super.dispose();
  }

  Future<void> _load({bool markRead = false, bool quiet = false}) async {
    if (!quiet) {
      setState(() {
        _loading = _c.isEmpty;
        _error = null;
      });
    }
    try {
      final results = await Future.wait([
        ctx.repo.get(ctx.business, _base),
        ctx.repo.getList(ctx.business, '$_base/messages'),
      ]);
      if (!mounted) return;
      setState(() {
        _c = results[0] as Map<String, dynamic>;
        _messages = results[1] as List<Map<String, dynamic>>;
      });
      if (markRead && (_c['unread_count'] ?? 0) != 0) {
        await ctx.repo.post(ctx.business, '$_base/read');
      }
    } catch (e) {
      if (mounted && !quiet) setState(() => _error = e.toString());
    } finally {
      if (mounted && !quiet) setState(() => _loading = false);
    }
  }

  Future<void> _do(Future<String?> Function() call) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      final message = await call();
      if (message != null) ctx.notice(message);
      await _load(quiet: true);
    } catch (e) {
      ctx.notice(e.toString());
      await _load(quiet: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _send() async {
    final text = _text.text.trim();
    if (text.isEmpty) return;
    await _do(() async {
      await ctx.repo.post(ctx.business, '$_base/messages', {'text': text});
      _text.clear();
      return null;
    });
  }

  Future<String?> _prompt(String title, String label, {int maxLines = 4, int max = 2000}) async {
    final text = TextEditingController();
    final result = await showDialog<String>(
        context: context,
        builder: (c) => AlertDialog(
              title: Text(title),
              content: TextField(controller: text, maxLines: maxLines, maxLength: max, decoration: InputDecoration(labelText: label)),
              actions: [
                TextButton(onPressed: () => Navigator.pop(c), child: const Text('Back')),
                FilledButton(onPressed: () => Navigator.pop(c, text.text.trim()), child: const Text('Save')),
              ],
            ));
    text.dispose();
    return result == null || result.isEmpty ? null : result;
  }

  Future<void> _menu(String action) async {
    final me = ctx.me['id']?.toString();
    final assigned = soMap(_c['assigned_to'])['public_id']?.toString();
    switch (action) {
      case 'takeover':
        return _do(() async {
          await ctx.repo.post(ctx.business, '$_base/takeover');
          return 'You are replying now. AI is paused for this chat.';
        });
      case 'release':
        return _do(() async {
          await ctx.repo.post(ctx.business, '$_base/release');
          return 'Handed back to AI.';
        });
      case 'assign':
        return _do(() async {
          await ctx.repo.put(ctx.business, _base, {'assigned_to': assigned == me ? null : me});
          return assigned == me ? 'Unassigned.' : 'Assigned to you.';
        });
      case 'assign-to':
        final ({String id, String name})? pick;
        try {
          pick = await soPickMember(context, ctx.repo, ctx.business, current: assigned);
        } catch (e) {
          ctx.notice(e.toString());
          return;
        }
        if (pick == null || pick.id == (assigned ?? '')) return;
        final chosen = pick;
        return _do(() async {
          await ctx.repo.put(ctx.business, _base, {'assigned_to': chosen.id.isEmpty ? null : chosen.id});
          return chosen.id.isEmpty ? 'Unassigned.' : 'Given to ${chosen.id == me ? 'you' : chosen.name}.';
        });
      case 'ai':
        return _do(() async {
          await ctx.repo.put(ctx.business, _base, {'ai_enabled': _c['ai_enabled'] != true});
          return _c['ai_enabled'] == true ? 'AI switched off for this chat.' : 'AI switched on for this chat.';
        });
      case 'tags':
        final tags = await _prompt('Tags', 'Separated by commas', maxLines: 1, max: 400);
        if (tags == null) return;
        return _do(() async {
          await ctx.repo.put(ctx.business, _base, {
            'tags': tags.split(',').map((t) => t.trim()).where((t) => t.isNotEmpty).toList(),
          });
          return 'Tags saved.';
        });
      case 'note':
        final note = await _prompt('Internal note', 'Only your team sees this');
        if (note == null) return;
        return _do(() async {
          await ctx.repo.post(ctx.business, '$_base/notes', {'body': note});
          return 'Note added.';
        });
      case 'summary':
        return _do(() async {
          final r = await ctx.repo.post(ctx.business, '$_base/summarize');
          return (r.data['summary'] ?? 'Summary saved.').toString();
        });
      case 'suggest':
        return _do(() async {
          final r = await ctx.repo.post(ctx.business, '$_base/suggest');
          _text.text = (r.data['text'] ?? '').toString();
          return 'AI draft added below. Check it before sending.';
        });
      case 'close':
        return _do(() async {
          await ctx.repo.put(ctx.business, _base, {'status': _c['status'] == 'closed' ? 'open' : 'closed'});
          return _c['status'] == 'closed' ? 'Reopened.' : 'Closed.';
        });
      case 'lead':
        final id = _c['lead_id']?.toString();
        if (id != null) openSocialLead(context, id);
    }
  }

  Widget _bubble(Map<String, dynamic> m) {
    final out = m['direction'] == 'outbound';
    final failed = m['status'] == 'failed';
    final who = out ? (m['sender_type'] == 'ai' ? 'AI' : (m['sender_type'] == 'automation' ? 'Automatic' : 'Team')) : null;
    return Align(
      alignment: out ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.symmetric(vertical: 4),
        padding: const EdgeInsets.all(10),
        constraints: BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * .78),
        decoration: BoxDecoration(
            color: failed ? DhanodeColors.error.withValues(alpha: .08) : (out ? instagramPink : const Color(0xFFF1F5F9)),
            borderRadius: BorderRadius.circular(14),
            border: failed ? Border.all(color: DhanodeColors.error) : null),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(
              (m['text'] ?? '').toString().isNotEmpty ? m['text'].toString() : '[${m['type'] ?? 'attachment'}]',
              style: TextStyle(color: out && !failed ? Colors.white : DhanodeColors.textPrimaryLight)),
          const SizedBox(height: 4),
          Text(
              [if (who != null) who, soWhen(m['sent_at']?.toString())].join(' · '),
              style: TextStyle(fontSize: 11, color: out && !failed ? Colors.white70 : DhanodeColors.textSecondaryLight)),
          if (failed)
            Text('Not sent: ${m['error'] ?? 'Instagram refused it.'}',
                style: const TextStyle(fontSize: 12, color: DhanodeColors.error)),
        ]),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final participant = soMap(_c['participant']);
    final canReply = _c['can_reply'] == true;
    final me = ctx.me['id']?.toString();
    final assigned = soMap(_c['assigned_to']);
    return Scaffold(
      appBar: AppBar(
        title: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text((participant['name'] ?? '@${participant['username'] ?? ''}').toString(), maxLines: 1, overflow: TextOverflow.ellipsis),
          if (_c.isNotEmpty)
            Text(
                '${_c['handling_mode'] == 'ai' ? 'AI is replying' : 'Your team is replying'}${assigned['public_id'] != null ? ' · ${soAssignee(assigned, me)}' : ''}',
                style: const TextStyle(fontSize: 12)),
        ]),
        actions: [
          if (_c.isNotEmpty)
            PopupMenuButton<String>(
              onSelected: _menu,
              itemBuilder: (_) => [
                PopupMenuItem(
                    value: _c['handling_mode'] == 'ai' ? 'takeover' : 'release',
                    child: Text(_c['handling_mode'] == 'ai' ? 'Take over from AI' : 'Hand back to AI')),
                PopupMenuItem(value: 'assign', child: Text(assigned['public_id'] == me ? 'Unassign me' : 'Assign to me')),
                const PopupMenuItem(value: 'assign-to', child: Text('Assign to a team member…')),
                PopupMenuItem(value: 'ai', child: Text(_c['ai_enabled'] == true ? 'Switch AI off for this chat' : 'Switch AI on for this chat')),
                const PopupMenuItem(value: 'suggest', child: Text('Draft a reply with AI')),
                const PopupMenuItem(value: 'tags', child: Text('Tags')),
                const PopupMenuItem(value: 'note', child: Text('Add note')),
                const PopupMenuItem(value: 'summary', child: Text('AI summary')),
                if (_c['lead_id'] != null) const PopupMenuItem(value: 'lead', child: Text('Open CRM lead')),
                PopupMenuItem(value: 'close', child: Text(_c['status'] == 'closed' ? 'Reopen' : 'Close conversation')),
              ],
            ),
        ],
      ),
      body: SafeArea(
        child: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(
                    child: SoMessage(_error!,
                        icon: Icons.cloud_off, color: DhanodeColors.error, action: TextButton(onPressed: _load, child: const Text('Try again'))))
                : Column(children: [
                    if (_busy) const LinearProgressIndicator(),
                    if ((_c['ai_summary'] ?? '').toString().isNotEmpty)
                      Padding(
                          padding: const EdgeInsets.fromLTRB(12, 8, 12, 0),
                          child: SoBanner('Summary: ${_c['ai_summary']}', color: const Color(0xFF0A5CE6))),
                    Expanded(
                      child: RefreshIndicator(
                        onRefresh: _load,
                        child: ListView(
                          padding: const EdgeInsets.all(12),
                          children: [
                            if (_messages.isEmpty) const SoMessage('No messages yet.', icon: Icons.chat_bubble_outline),
                            for (final m in _messages) _bubble(m),
                          ],
                        ),
                      ),
                    ),
                    if (!canReply)
                      const Padding(
                        padding: EdgeInsets.all(12),
                        child: SoBanner(
                            'Instagram allows replies only within 24 hours of the customer\'s last message. Wait for them to write again.'),
                      )
                    else
                      Padding(
                        padding: const EdgeInsets.fromLTRB(12, 4, 12, 12),
                        child: Row(children: [
                          Expanded(
                            child: TextField(
                              controller: _text,
                              minLines: 1,
                              maxLines: 4,
                              maxLength: 1000,
                              decoration: InputDecoration(
                                  hintText: 'Reply as @${soMap(_c['account'])['username'] ?? ''}', counterText: ''),
                            ),
                          ),
                          const SizedBox(width: 8),
                          IconButton.filled(
                              tooltip: 'Send',
                              style: IconButton.styleFrom(backgroundColor: instagramPink),
                              onPressed: _busy ? null : _send,
                              icon: const Icon(Icons.send)),
                        ]),
                      ),
                  ]),
      ),
    );
  }
}
