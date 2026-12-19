import 'dart:async';

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_colors.dart';
import 'social_conversation_screen.dart';
import 'social_screen.dart';
import 'social_shared.dart';

/// Opens a CRM lead when the app router is there (it is not in widget tests).
void openSocialLead(BuildContext context, String id) {
  GoRouter.maybeOf(context)?.push('/leads/detail/$id');
}

/// Why messages or comments cannot be shown, or null when they can.
String? _blocked(SoCtx ctx, String provider, String capability) {
  final prov = ctx.prov(provider);
  if (prov['configured'] != true) return 'Setup required: ${soProviderLabel(provider)} is not set up on this server yet.';
  if (soMap(prov['capabilities'])[capability] != true) {
    return 'This is switched off on this server. Ask the platform administrator to turn it on.';
  }
  if (capability == 'messaging' && soMap(prov['plan'])['messaging'] == false) {
    return 'Instagram messages are not part of your plan.';
  }
  if (!ctx.can('inbox')) return 'You do not have permission to answer messages and comments.';
  if (ctx.connected(provider).isEmpty) return 'Connect a ${soProviderLabel(provider)} account first.';
  return null;
}

// ---- Messages ---------------------------------------------------------------------------------

class SocialMessagesTab extends StatefulWidget {
  final SoCtx ctx;

  /// This tab's place in the screen's tabs: the list refreshes itself only while it is the open tab.
  final int? tabIndex;

  /// How often the open list asks for new messages. The website uses 15 seconds.
  final Duration refreshEvery;
  const SocialMessagesTab(
      {super.key, required this.ctx, this.tabIndex, this.refreshEvery = const Duration(seconds: 15)});
  @override
  State<SocialMessagesTab> createState() => _SocialMessagesTabState();
}

class _SocialMessagesTabState extends State<SocialMessagesTab> with AutomaticKeepAliveClientMixin {
  String _status = 'open';
  // '' anyone, 'me', 'none' or a team member's id.
  String _assigned = '';
  String? _assignedName;
  // '' AI and team, 'ai' the AI is replying, 'human' the team is replying.
  String _mode = '';
  bool _unread = false, _loading = true, _refreshing = false;
  String? _error;
  List<Map<String, dynamic>> _items = [];
  final _search = TextEditingController();
  Timer? _timer;

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    if (_blocked(widget.ctx, 'instagram', 'messaging') == null) {
      _load();
      _timer = Timer.periodic(widget.refreshEvery, (_) => _refreshQuietly());
    } else {
      _loading = false;
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _search.dispose();
    super.dispose();
  }

  Map<String, dynamic> get _query => {
        'status': _status,
        if (_mode.isNotEmpty) 'mode': _mode,
        if (_assigned.isNotEmpty) 'assigned': _assigned,
        if (_unread) 'unread': 1,
        if (_search.text.trim().isNotEmpty) 'q': _search.text.trim(),
      };

  /// True while this list is what the person is looking at: app in front, this screen on top, this tab open.
  bool get _onScreen {
    if (!mounted) return false;
    final app = WidgetsBinding.instance.lifecycleState;
    if (app != null && app != AppLifecycleState.resumed) return false;
    if (ModalRoute.of(context)?.isCurrent == false) return false;
    final tabs = DefaultTabController.maybeOf(context);
    return tabs == null || widget.tabIndex == null || tabs.index == widget.tabIndex;
  }

  /// New messages without a spinner, the same as the website's inbox. Nothing changes on a failure;
  /// the next round tries again.
  Future<void> _refreshQuietly() async {
    if (_loading || _refreshing || !_onScreen) return;
    _refreshing = true;
    final query = _query;
    try {
      final data = await widget.ctx.repo.get(widget.ctx.business, '/conversations', query: query);
      // A filter changed meanwhile: that load shows the right list.
      if (mounted && !_loading && query.toString() == _query.toString()) {
        setState(() {
          _items = soList(data['items']);
          _error = null;
        });
      }
    } catch (_) {
    } finally {
      _refreshing = false;
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.ctx.repo.get(widget.ctx.business, '/conversations', query: _query);
      if (mounted) setState(() => _items = soList(data['items']));
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final blocked = _blocked(widget.ctx, 'instagram', 'messaging');
    if (blocked != null) return Center(child: SoMessage(blocked, icon: Icons.lock_outline));
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        TextField(
          controller: _search,
          textInputAction: TextInputAction.search,
          onSubmitted: (_) => _load(),
          decoration: const InputDecoration(isDense: true, prefixIcon: Icon(Icons.search), hintText: 'Search people or messages'),
        ),
        const SizedBox(height: 8),
        Wrap(spacing: 8, crossAxisAlignment: WrapCrossAlignment.center, children: [
          for (final s in const [('open', 'Open'), ('closed', 'Closed'), ('all', 'All')])
            ChoiceChip(
                label: Text(s.$2),
                selected: _status == s.$1,
                onSelected: (_) {
                  setState(() => _status = s.$1);
                  _load();
                }),
          FilterChip(
              label: const Text('Unread'),
              selected: _unread,
              onSelected: (v) {
                setState(() => _unread = v);
                _load();
              }),
        ]),
        const SizedBox(height: 4),
        Wrap(spacing: 8, children: [
          for (final m in const [('', 'AI and team'), ('ai', 'AI replying'), ('human', 'Team replying')])
            ChoiceChip(
                label: Text(m.$2),
                selected: _mode == m.$1,
                onSelected: (_) {
                  setState(() => _mode = m.$1);
                  _load();
                }),
        ]),
        const SizedBox(height: 4),
        SoAssignedFilter(
            ctx: widget.ctx,
            value: _assigned,
            memberName: _assignedName,
            onChanged: (value, name) {
              setState(() {
                _assigned = value;
                _assignedName = name;
              });
              _load();
            }),
        const SizedBox(height: 8),
        if (_loading)
          const Padding(padding: EdgeInsets.all(32), child: Center(child: CircularProgressIndicator()))
        else if (_error != null)
          SoMessage(_error!, icon: Icons.cloud_off, color: DhanodeColors.error, action: TextButton(onPressed: _load, child: const Text('Try again')))
        else if (_items.isEmpty)
          const SoMessage('No conversations here. New Instagram messages appear here as they arrive.', icon: Icons.chat_bubble_outline)
        else
          for (final c in _items)
            Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: ListTile(
                leading: SoAvatar(
                    url: soMap(c['participant'])['picture_url']?.toString(),
                    name: (soMap(c['participant'])['name'] ?? soMap(c['participant'])['username'] ?? '?').toString(),
                    provider: 'instagram'),
                title: Text(
                    (soMap(c['participant'])['name'] ?? '@${soMap(c['participant'])['username'] ?? ''}').toString(),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontWeight: (c['unread_count'] ?? 0) != 0 ? FontWeight.w800 : FontWeight.w600)),
                subtitle: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text((c['last_message'] ?? '').toString(), maxLines: 1, overflow: TextOverflow.ellipsis),
                  const SizedBox(height: 4),
                  Wrap(spacing: 6, runSpacing: 4, children: [
                    SoChip(c['handling_mode'] == 'ai' ? 'AI' : 'Team',
                        c['handling_mode'] == 'ai' ? DhanodeColors.success : const Color(0xFF0A5CE6)),
                    for (final t in (c['tags'] as List? ?? const [])) SoChip(t.toString(), DhanodeColors.textSecondaryLight),
                    if (soMap(c['assigned_to'])['public_id'] != null)
                      SoChip(soAssignee(c['assigned_to'], widget.ctx.me['id']?.toString()), const Color(0xFF6F42C1)),
                  ]),
                ]),
                trailing: (c['unread_count'] ?? 0) != 0
                    ? CircleAvatar(
                        radius: 11,
                        backgroundColor: instagramPink,
                        child: Text('${c['unread_count']}', style: const TextStyle(color: Colors.white, fontSize: 11)))
                    : null,
                onTap: () async {
                  await Navigator.of(context).push(MaterialPageRoute(
                      builder: (_) => SocialConversationScreen(ctx: widget.ctx, conversationId: c['id'].toString())));
                  if (mounted) _load();
                },
              ),
            ),
        const SizedBox(height: 80),
      ]),
    );
  }
}

/// "Assigned to" filter for chats and comments: anyone, mine, nobody, or one team member.
class SoAssignedFilter extends StatelessWidget {
  final SoCtx ctx;
  final String value;
  final String? memberName;
  final void Function(String value, String? name) onChanged;
  const SoAssignedFilter({super.key, required this.ctx, required this.value, this.memberName, required this.onChanged});

  @override
  Widget build(BuildContext context) {
    final member = value.isNotEmpty && value != 'me' && value != 'none';
    return Wrap(spacing: 8, runSpacing: 4, crossAxisAlignment: WrapCrossAlignment.center, children: [
      for (final o in const [('', 'Anyone'), ('me', 'Mine'), ('none', 'Unassigned')])
        ChoiceChip(label: Text(o.$2), selected: value == o.$1, onSelected: (_) => onChanged(o.$1, null)),
      ChoiceChip(
          avatar: const Icon(Icons.person_search_outlined, size: 18),
          label: Text(member ? (memberName ?? 'Team member') : 'Team member…', maxLines: 1, overflow: TextOverflow.ellipsis),
          selected: member,
          onSelected: (_) async {
            try {
              final pick = await soPickMember(context, ctx.repo, ctx.business,
                  current: member ? value : null, allowNobody: false, title: 'Show chats and comments given to');
              if (pick != null) onChanged(pick.id == ctx.me['id'] ? 'me' : pick.id, pick.name);
            } catch (e) {
              ctx.notice(e.toString());
            }
          }),
    ]);
  }
}

// ---- Comments and Threads replies -----------------------------------------------------------

class SocialCommentsTab extends StatefulWidget {
  final SoCtx ctx;
  const SocialCommentsTab({super.key, required this.ctx});
  @override
  State<SocialCommentsTab> createState() => _SocialCommentsTabState();
}

class _SocialCommentsTabState extends State<SocialCommentsTab> with AutomaticKeepAliveClientMixin {
  String _status = 'new';
  String _assigned = '';
  String? _assignedName;
  bool _loading = true, _busy = false;
  String? _error;
  List<Map<String, dynamic>> _items = [];

  String get _provider => widget.ctx.provider ?? 'instagram';
  String get _capability => _provider == 'threads' ? 'replies' : 'comments';

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    if (_blocked(widget.ctx, _provider, _capability) == null) {
      _load();
    } else {
      _loading = false;
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.ctx.repo.get(widget.ctx.business, '/comments', query: {'provider': _provider, 'status': _status, if (_assigned.isNotEmpty) 'assigned': _assigned});
      if (mounted) setState(() => _items = soList(data['items']));
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _do(Future<String?> Function() call) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      widget.ctx.notice(await call() ?? 'Done.');
      await _load();
    } catch (e) {
      widget.ctx.notice(e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Asks for the text of a reply or private message; "Suggest" asks the AI for a draft.
  Future<String?> _ask(String title, Map<String, dynamic> comment, {int max = 2200}) async {
    final text = TextEditingController();
    String? error;
    bool thinking = false;
    final result = await showDialog<String>(
      context: context,
      builder: (c) => StatefulBuilder(
        builder: (c, setState) => AlertDialog(
          title: Text(title),
          content: Column(mainAxisSize: MainAxisSize.min, children: [
            Text('"${comment['text'] ?? ''}"', maxLines: 3, overflow: TextOverflow.ellipsis, style: const TextStyle(fontStyle: FontStyle.italic)),
            const SizedBox(height: 8),
            TextField(controller: text, maxLines: 5, maxLength: max, decoration: InputDecoration(errorText: error)),
            if (thinking) const LinearProgressIndicator(),
          ]),
          actions: [
            TextButton(
                onPressed: thinking
                    ? null
                    : () async {
                        setState(() => thinking = true);
                        try {
                          final r = await widget.ctx.repo.post(widget.ctx.business, '/comments/${comment['id']}/suggest');
                          text.text = (r.data['text'] ?? '').toString();
                          setState(() => error = null);
                        } catch (e) {
                          setState(() => error = e.toString());
                        } finally {
                          setState(() => thinking = false);
                        }
                      },
                child: const Text('Suggest with AI')),
            TextButton(onPressed: () => Navigator.pop(c), child: const Text('Back')),
            FilledButton(
                onPressed: () {
                  if (text.text.trim().isNotEmpty) Navigator.pop(c, text.text.trim());
                },
                child: const Text('Send')),
          ],
        ),
      ),
    );
    text.dispose();
    return result;
  }

  Future<void> _assign(Map<String, dynamic> c) async {
    final current = soMap(c['assigned_to'])['public_id']?.toString();
    final ({String id, String name})? pick;
    try {
      pick = await soPickMember(context, widget.ctx.repo, widget.ctx.business, current: current);
    } catch (e) {
      widget.ctx.notice(e.toString());
      return;
    }
    if (pick == null || pick.id == (current ?? '')) return;
    final chosen = pick;
    await _do(() async {
      await widget.ctx.repo.put(widget.ctx.business, '/comments/${c['id']}', {'assigned_to': chosen.id.isEmpty ? null : chosen.id});
      return chosen.id.isEmpty ? 'Unassigned.' : 'Given to ${chosen.id == widget.ctx.me['id'] ? 'you' : chosen.name}.';
    });
  }

  Future<void> _sync() => _do(() async {
        final r = await widget.ctx.repo.postList(widget.ctx.business, '/threads/sync');
        final problems = r.data.where((x) => (x['error'] ?? '').toString().isNotEmpty).map((x) => '@${x['account']}: ${x['error']}');
        return problems.isNotEmpty ? problems.join('\n') : (r.message ?? 'Threads replies updated.');
      });

  Widget _card(Map<String, dynamic> c) {
    final id = c['id'];
    final ig = c['provider'] == 'instagram';
    final hidden = c['hidden'] == true;
    final lead = c['lead_id']?.toString();
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(child: Text('@${c['author'] ?? 'unknown'}', style: const TextStyle(fontWeight: FontWeight.w700))),
            if (c['kind'] == 'mention') const SoChip('Mention', threadsBlack),
            if (hidden) const SoChip('Hidden', DhanodeColors.warning),
            if (c['status'] == 'replied') const SoChip('Replied', DhanodeColors.success),
            if (soMap(c['assigned_to'])['public_id'] != null) ...[
              const SizedBox(width: 4),
              SoChip(soAssignee(c['assigned_to'], widget.ctx.me['id']?.toString()), const Color(0xFF6F42C1)),
            ],
          ]),
          Text('${soFormatLabel(c['media_type']?.toString().toLowerCase())} · ${soWhen(c['commented_at']?.toString())}',
              style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          const SizedBox(height: 6),
          Text((c['text'] ?? '').toString()),
          if ((c['reply_text'] ?? '').toString().isNotEmpty)
            Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text('Your reply: ${c['reply_text']}', style: const TextStyle(fontSize: 13, color: DhanodeColors.success))),
          if (c['is_own'] != true)
            Wrap(spacing: 4, children: [
              TextButton(
                  onPressed: _busy
                      ? null
                      : () async {
                          final text = await _ask('Reply in public', c, max: ig ? 2200 : 500);
                          if (text == null) return;
                          await _do(() async {
                            await widget.ctx.repo.post(widget.ctx.business, '/comments/$id/reply', {'text': text});
                            return 'Reply sent.';
                          });
                        },
                  child: const Text('Reply')),
              if (ig && c['can_private_reply'] == true)
                TextButton(
                    onPressed: _busy
                        ? null
                        : () async {
                            final text = await _ask('Private message', c, max: 1000);
                            if (text == null) return;
                            await _do(() async {
                              await widget.ctx.repo.post(widget.ctx.business, '/comments/$id/private-reply', {'text': text});
                              return 'Private message sent.';
                            });
                          },
                    child: const Text('Private message')),
              TextButton(
                  onPressed: _busy
                      ? null
                      : () => _do(() async {
                            await widget.ctx.repo.post(widget.ctx.business, '/comments/$id/hide', {'hide': !hidden});
                            return hidden ? 'Shown again.' : 'Hidden.';
                          }),
                  child: Text(hidden ? 'Unhide' : 'Hide')),
              if (ig)
                TextButton(
                    style: TextButton.styleFrom(foregroundColor: DhanodeColors.error),
                    onPressed: _busy
                        ? null
                        : () async {
                            final ok = await showDialog<bool>(
                                context: context,
                                builder: (d) => AlertDialog(
                                      title: const Text('Delete this comment?'),
                                      content: const Text('It is deleted on Instagram and cannot be brought back.'),
                                      actions: [
                                        TextButton(onPressed: () => Navigator.pop(d, false), child: const Text('Keep')),
                                        FilledButton(
                                            style: FilledButton.styleFrom(backgroundColor: DhanodeColors.error),
                                            onPressed: () => Navigator.pop(d, true),
                                            child: const Text('Delete')),
                                      ],
                                    ));
                            if (ok != true) return;
                            await _do(() async {
                              await widget.ctx.repo.delete(widget.ctx.business, '/comments/$id');
                              return 'Comment deleted.';
                            });
                          },
                    child: const Text('Delete')),
              TextButton(
                  onPressed: _busy ? null : () => _assign(c),
                  child: Text(soMap(c['assigned_to'])['public_id'] == null ? 'Assign' : 'Reassign')),
              if (lead != null)
                TextButton(onPressed: () => openSocialLead(context, lead), child: const Text('Open lead'))
              else
                TextButton(
                    onPressed: _busy
                        ? null
                        : () => _do(() async {
                              await widget.ctx.repo.post(widget.ctx.business, '/comments/$id/lead');
                              return 'Saved as a CRM lead.';
                            }),
                    child: const Text('Make lead')),
              if ((c['permalink'] ?? '').toString().startsWith('https://'))
                TextButton(
                    onPressed: () => soOpenPermalink(widget.ctx.notice, c['permalink']),
                    child: const Text('Open post')),
            ]),
        ]),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final blocked = _blocked(widget.ctx, _provider, _capability);
    if (blocked != null) return Center(child: SoMessage(blocked, icon: Icons.lock_outline));
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        Wrap(spacing: 8, runSpacing: 8, crossAxisAlignment: WrapCrossAlignment.center, children: [
          for (final s in const [('new', 'New'), ('replied', 'Replied'), ('hidden', 'Hidden'), ('all', 'All')])
            ChoiceChip(
                label: Text(s.$2),
                selected: _status == s.$1,
                onSelected: (_) {
                  setState(() => _status = s.$1);
                  _load();
                }),
          if (_provider == 'threads')
            OutlinedButton.icon(
                onPressed: _busy ? null : _sync, icon: const Icon(Icons.sync, size: 18), label: const Text('Get new replies')),
        ]),
        const SizedBox(height: 4),
        SoAssignedFilter(
            ctx: widget.ctx,
            value: _assigned,
            memberName: _assignedName,
            onChanged: (value, name) {
              setState(() {
                _assigned = value;
                _assignedName = name;
              });
              _load();
            }),
        if (_busy) const Padding(padding: EdgeInsets.only(top: 8), child: LinearProgressIndicator()),
        const SizedBox(height: 8),
        if (_loading)
          const Padding(padding: EdgeInsets.all(32), child: Center(child: CircularProgressIndicator()))
        else if (_error != null)
          SoMessage(_error!, icon: Icons.cloud_off, color: DhanodeColors.error, action: TextButton(onPressed: _load, child: const Text('Try again')))
        else if (_items.isEmpty)
          SoMessage(_provider == 'threads' ? 'No replies here.' : 'No comments here.', icon: Icons.mode_comment_outlined)
        else
          for (final c in _items) _card(c),
        const SizedBox(height: 80),
      ]),
    );
  }
}

// ---- AI automation (Instagram) --------------------------------------------------------------

class SocialAutomationTab extends StatefulWidget {
  final SoCtx ctx;
  const SocialAutomationTab({super.key, required this.ctx});
  @override
  State<SocialAutomationTab> createState() => _SocialAutomationTabState();
}

class _SocialAutomationTabState extends State<SocialAutomationTab> with AutomaticKeepAliveClientMixin {
  Map<String, dynamic> _settings = {};
  List<Map<String, dynamic>> _rules = [];
  bool _loading = true, _busy = false;
  String? _error;
  final _welcome = TextEditingController();

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _welcome.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        widget.ctx.repo.get(widget.ctx.business, '/settings/instagram'),
        widget.ctx.repo.getList(widget.ctx.business, '/rules', query: {'provider': 'instagram'}),
      ]);
      if (!mounted) return;
      setState(() {
        _settings = results[0] as Map<String, dynamic>;
        _rules = results[1] as List<Map<String, dynamic>>;
        _welcome.text = (_settings['welcome_message'] ?? '').toString();
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _save(Map<String, dynamic> changes) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      final r = await widget.ctx.repo.put(widget.ctx.business, '/settings/instagram', changes);
      setState(() => _settings = r.data.isEmpty ? {..._settings, ...changes} : r.data);
      widget.ctx.notice('Settings saved.');
    } catch (e) {
      widget.ctx.notice(e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _addRule() async {
    final keywords = TextEditingController();
    final text = TextEditingController();
    String trigger = 'comment_keyword', action = 'private_reply';
    String? error;
    final saved = await showDialog<bool>(
      context: context,
      builder: (c) => StatefulBuilder(
        builder: (c, setState) => AlertDialog(
          title: const Text('New keyword rule'),
          content: SingleChildScrollView(
            child: Column(mainAxisSize: MainAxisSize.min, children: [
              DropdownButtonFormField<String>(
                  initialValue: trigger,
                  decoration: const InputDecoration(labelText: 'When'),
                  items: const [
                    DropdownMenuItem(value: 'comment_keyword', child: Text('A comment has the word')),
                    DropdownMenuItem(value: 'dm_keyword', child: Text('A message has the word')),
                  ],
                  onChanged: (v) => setState(() {
                        trigger = v ?? trigger;
                        if (trigger == 'dm_keyword' && action == 'private_reply') action = 'reply';
                      })),
              TextField(controller: keywords, decoration: const InputDecoration(labelText: 'Words, separated by commas', hintText: 'price, kitna')),
              DropdownButtonFormField<String>(
                  initialValue: action,
                  decoration: const InputDecoration(labelText: 'Then'),
                  items: [
                    if (trigger == 'comment_keyword') const DropdownMenuItem(value: 'private_reply', child: Text('Send a private message')),
                    const DropdownMenuItem(value: 'reply', child: Text('Reply with this text')),
                    const DropdownMenuItem(value: 'ai_reply', child: Text('Let AI reply')),
                    const DropdownMenuItem(value: 'escalate', child: Text('Hand to the team')),
                  ],
                  onChanged: (v) => setState(() => action = v ?? action)),
              if (action == 'reply' || action == 'private_reply')
                TextField(controller: text, maxLines: 3, maxLength: 1000, decoration: const InputDecoration(labelText: 'Message')),
              if (error != null) Text(error!, style: const TextStyle(color: DhanodeColors.error)),
            ]),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Back')),
            FilledButton(
                onPressed: () async {
                  try {
                    await widget.ctx.repo.post(widget.ctx.business, '/rules', {
                      'provider': 'instagram',
                      'trigger': trigger,
                      'keywords': keywords.text.split(',').map((k) => k.trim()).where((k) => k.isNotEmpty).toList(),
                      'action': action,
                      if (text.text.trim().isNotEmpty) 'response_text': text.text.trim(),
                      'create_lead': true,
                      'is_active': true,
                    });
                    if (c.mounted) Navigator.pop(c, true);
                  } catch (e) {
                    setState(() => error = e.toString());
                  }
                },
                child: const Text('Save rule')),
          ],
        ),
      ),
    );
    keywords.dispose();
    text.dispose();
    if (saved == true) {
      widget.ctx.notice('Rule saved.');
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final manage = widget.ctx.can('manage');
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return Center(
          child: SoMessage(_error!, icon: Icons.cloud_off, color: DhanodeColors.error, action: TextButton(onPressed: _load, child: const Text('Try again'))));
    }
    Widget toggle(String key, String title, String subtitle) => SwitchListTile(
          value: _settings[key] == true,
          title: Text(title),
          subtitle: Text(subtitle, style: const TextStyle(fontSize: 12)),
          onChanged: !manage || _busy ? null : (v) => _save({key: v}),
        );
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        if (!manage) const SoBanner('Only owners and admins can change automation.'),
        if (soMap(widget.ctx.prov('instagram')['plan'])['monthly_ai_replies'] == 0)
          const SoBanner('AI replies are not part of your plan. Keyword replies still work.'),
        Card(
          child: Column(children: [
            toggle('auto_reply', 'AI replies to messages', 'AI answers new Instagram messages from your business details. A person can take over any chat.'),
            toggle('comment_ai_reply', 'AI replies to comments', 'AI answers questions in comments on your posts.'),
            toggle('pause_ai_on_app_reply', 'Pause AI when the team replies', 'When someone replies from the Instagram app, AI stops for that chat.'),
            toggle('confidence_fallback', 'Hand over when AI is unsure', 'Unsure answers go to the team instead of the customer.'),
            ListTile(
              title: const Text('When AI answers'),
              trailing: DropdownButton<String>(
                  value: _settings['ai_hours'] == 'outside_hours' ? 'outside_hours' : 'always',
                  items: const [
                    DropdownMenuItem(value: 'always', child: Text('Always')),
                    DropdownMenuItem(value: 'outside_hours', child: Text('Outside business hours')),
                  ],
                  onChanged: !manage || _busy ? null : (v) => _save({'ai_hours': v})),
            ),
          ]),
        ),
        const SizedBox(height: 12),
        TextField(
            controller: _welcome,
            enabled: manage,
            maxLines: 3,
            maxLength: 900,
            decoration: const InputDecoration(labelText: 'Welcome message for a first message')),
        Align(
            alignment: Alignment.centerRight,
            child: OutlinedButton(
                onPressed: !manage || _busy ? null : () => _save({'welcome_message': _welcome.text.trim().isEmpty ? null : _welcome.text.trim()}),
                child: const Text('Save message'))),
        const SizedBox(height: 16),
        Row(children: [
          Expanded(child: Text('Keyword rules', style: Theme.of(context).textTheme.titleMedium)),
          if (manage) TextButton.icon(onPressed: _busy ? null : _addRule, icon: const Icon(Icons.add), label: const Text('Add rule')),
        ]),
        const Text('Example: a comment says "PRICE" → a private message with the price, and the person is saved as a lead. Each person gets one automatic message per post.',
            style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
        const SizedBox(height: 8),
        if (_rules.isEmpty)
          const SoMessage('No keyword rules yet.', icon: Icons.rule)
        else
          for (final r in _rules)
            Card(
              child: ListTile(
                title: Text((r['keywords'] as List? ?? const []).join(', ')),
                subtitle: Text(
                    '${r['trigger'] == 'dm_keyword' ? 'Message' : 'Comment'} → ${switch (r['action']) {
                      'private_reply' => 'private message',
                      'reply' => 'reply',
                      'ai_reply' => 'AI reply',
                      _ => 'hand to the team',
                    }} · used ${r['times_used'] ?? 0} times${r['is_active'] == true ? '' : ' · off'}'),
                trailing: manage
                    ? IconButton(
                        tooltip: 'Delete rule',
                        icon: const Icon(Icons.delete_outline),
                        onPressed: _busy
                            ? null
                            : () async {
                                try {
                                  await widget.ctx.repo.delete(widget.ctx.business, '/rules/${r['id']}');
                                  widget.ctx.notice('Rule deleted.');
                                  await _load();
                                } catch (e) {
                                  widget.ctx.notice(e.toString());
                                }
                              })
                    : null,
              ),
            ),
        const SizedBox(height: 80),
      ]),
    );
  }
}

/// Threads defaults: who can reply to new threads, and AI reply suggestions.
class ThreadsSettingsCard extends StatefulWidget {
  final SoCtx ctx;
  const ThreadsSettingsCard({super.key, required this.ctx});
  @override
  State<ThreadsSettingsCard> createState() => _ThreadsSettingsCardState();
}

class _ThreadsSettingsCardState extends State<ThreadsSettingsCard> {
  Map<String, dynamic>? _settings;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    widget.ctx.repo.get(widget.ctx.business, '/settings/threads').then((s) {
      if (mounted) setState(() => _settings = s);
    }).catchError((_) {
      if (mounted) setState(() => _settings = {});
    });
  }

  Future<void> _save(Map<String, dynamic> changes) async {
    setState(() => _busy = true);
    try {
      final r = await widget.ctx.repo.put(widget.ctx.business, '/settings/threads', changes);
      setState(() => _settings = r.data.isEmpty ? {...?_settings, ...changes} : r.data);
      widget.ctx.notice('Settings saved.');
    } catch (e) {
      widget.ctx.notice(e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final s = _settings;
    final manage = widget.ctx.can('manage');
    if (s == null) return const Padding(padding: EdgeInsets.all(12), child: LinearProgressIndicator());
    return Card(
      margin: const EdgeInsets.only(top: 12),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Padding(padding: EdgeInsets.fromLTRB(16, 12, 16, 0), child: Text('Threads settings', style: TextStyle(fontWeight: FontWeight.w800))),
        ListTile(
          title: const Text('Who can reply to new threads'),
          subtitle: DropdownButton<String>(
              isExpanded: true,
              value: (s['default_reply_control'] ?? 'everyone').toString(),
              items: const [
                DropdownMenuItem(value: 'everyone', child: Text('Everyone')),
                DropdownMenuItem(value: 'accounts_you_follow', child: Text('Accounts you follow')),
                DropdownMenuItem(value: 'mentioned_only', child: Text('Mentioned only')),
                DropdownMenuItem(value: 'followers_only', child: Text('Followers only')),
              ],
              onChanged: !manage || _busy ? null : (v) => _save({'default_reply_control': v})),
        ),
        SwitchListTile(
            value: s['reply_ai_suggestions'] == true,
            title: const Text('AI reply suggestions'),
            onChanged: !manage || _busy ? null : (v) => _save({'reply_ai_suggestions': v})),
      ]),
    );
  }
}
