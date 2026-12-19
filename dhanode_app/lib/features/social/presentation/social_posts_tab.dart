import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../core/theme/app_colors.dart';
import 'social_live_posts.dart';
import 'social_screen.dart';
import 'social_shared.dart';

const _filters = [
  ('draft', 'Drafts'),
  ('scheduled,queued,processing', 'Scheduled'),
  ('published,partially_published', 'Published'),
  ('failed', 'Failed'),
  ('', 'All'),
];

/// Posts saved in Dhanode for this business, with what can be done to each.
class SocialPostsTab extends StatefulWidget {
  final SoCtx ctx;
  const SocialPostsTab({super.key, required this.ctx});
  @override
  State<SocialPostsTab> createState() => _SocialPostsTabState();
}

class _SocialPostsTabState extends State<SocialPostsTab>
    with AutomaticKeepAliveClientMixin {
  String _filter = 'draft';
  // 'mine': posts made in Dhanode; 'live': the account's posts read from Instagram or Threads.
  String _mode = 'mine';
  final _items = <Map<String, dynamic>>[];
  int _page = 1, _pages = 1;
  bool _loading = true;
  String? _error;
  final _search = TextEditingController();

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load({bool reset = false}) async {
    if (reset) {
      _page = 1;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.ctx.repo.get(widget.ctx.business, '/posts', query: {
        if (_filter.isNotEmpty) 'status': _filter,
        if (widget.ctx.provider != null) 'provider': widget.ctx.provider,
        if (_search.text.trim().isNotEmpty) 'q': _search.text.trim(),
        'page': _page,
      });
      if (!mounted) return;
      setState(() {
        if (reset) _items.clear();
        _items.addAll(soList(data['items']));
        _pages = (data['pages'] as num?)?.toInt() ?? 1;
      });
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final provider = widget.ctx.provider;
    // Instagram and Threads also show the account's own posts, read live (as on the website).
    if (provider != 'instagram' && provider != 'threads') return _saved();
    return Column(children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
        child: SizedBox(
          width: double.infinity,
          child: SegmentedButton<String>(
            showSelectedIcon: false,
            segments: [
              const ButtonSegment(
                  value: 'mine', icon: Icon(Icons.collections_outlined), label: Text('In Dhanode')),
              ButtonSegment(
                  value: 'live',
                  icon: Icon(soProviderIcon(provider)),
                  label: Text('On ${soProviderLabel(provider)}')),
            ],
            selected: {_mode},
            onSelectionChanged: (s) => setState(() => _mode = s.first),
          ),
        ),
      ),
      Expanded(child: _mode == 'live' ? SoLivePosts(ctx: widget.ctx) : _saved()),
    ]);
  }

  Widget _saved() {
    return RefreshIndicator(
      onRefresh: () => _load(reset: true),
      child: ListView(padding: const EdgeInsets.all(16), children: [
        TextField(
          controller: _search,
          textInputAction: TextInputAction.search,
          onSubmitted: (_) => _load(reset: true),
          decoration: const InputDecoration(
              isDense: true,
              prefixIcon: Icon(Icons.search),
              hintText: 'Search caption or title'),
        ),
        const SizedBox(height: 10),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(children: [
            for (final f in _filters)
              Padding(
                padding: const EdgeInsets.only(right: 8),
                child: ChoiceChip(
                    label: Text(f.$2),
                    selected: _filter == f.$1,
                    onSelected: (_) {
                      setState(() => _filter = f.$1);
                      _load(reset: true);
                    }),
              ),
          ]),
        ),
        const SizedBox(height: 10),
        if (_error != null)
          SoMessage(_error!,
              icon: Icons.cloud_off,
              color: DhanodeColors.error,
              action: TextButton(
                  onPressed: () => _load(reset: true),
                  child: const Text('Try again')))
        else if (_loading && _items.isEmpty)
          const Padding(
              padding: EdgeInsets.all(32),
              child: Center(child: CircularProgressIndicator()))
        else if (_items.isEmpty)
          const SoMessage('No posts here yet.', icon: Icons.inbox_outlined)
        else ...[
          for (final p in _items)
            SoPostCard(
                post: p,
                onTap: () async {
                  if (await showPostActions(context, widget.ctx, p)) {
                    await _load(reset: true);
                  }
                }),
          if (_page < _pages)
            Center(
              child: TextButton(
                  onPressed: _loading
                      ? null
                      : () {
                          _page++;
                          _load();
                        },
                  child: const Text('Load more')),
            ),
        ],
        const SizedBox(height: 80),
      ]),
    );
  }
}

class SoPostCard extends StatelessWidget {
  final Map<String, dynamic> post;
  final VoidCallback onTap;
  const SoPostCard({super.key, required this.post, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final destinations = soList(post['destinations']);
    final caption = (post['caption'] ?? '').toString();
    final title = (post['title'] ?? '').toString();
    final media = soList(post['media']);
    final when = post['scheduled_at'] ?? post['published_at'];
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Expanded(
                  child: Text(
                      title.isNotEmpty
                          ? title
                          : (caption.isEmpty ? '(no caption)' : caption),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontWeight: FontWeight.w700))),
              const SizedBox(width: 8),
              SoChip.status(post['status']?.toString()),
            ]),
            if (title.isNotEmpty && caption.isNotEmpty)
              Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(caption,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                          fontSize: 13,
                          color: DhanodeColors.textSecondaryLight))),
            const SizedBox(height: 8),
            Wrap(spacing: 6, runSpacing: 6, children: [
              for (final d in destinations)
                SoChip(
                    '${soProviderLabel(d['provider']?.toString())} ${soFormatLabel(d['format']?.toString())} · ${soStatusLabel(d['status']?.toString())}',
                    soStatusColor(d['status']?.toString())),
              if (media.isNotEmpty)
                SoChip('${media.length} file${media.length == 1 ? '' : 's'}',
                    DhanodeColors.textSecondaryLight),
            ]),
            if (when != null)
              Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(
                      '${post['published_at'] != null ? 'Published' : 'Scheduled'}: ${soWhen(when.toString())}',
                      style: const TextStyle(fontSize: 12))),
            for (final d in destinations)
              if ((d['error'] ?? '').toString().isNotEmpty &&
                  d['status'] != 'published')
                Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(
                        '${soAccountLabel(soMap(d['account']))}: ${d['error']}',
                        style: const TextStyle(
                            fontSize: 12, color: DhanodeColors.error))),
          ]),
        ),
      ),
    );
  }
}

/// Shows what can be done to a post, as the server allows it. Returns true when something changed.
Future<bool> showPostActions(
    BuildContext context, SoCtx ctx, Map<String, dynamic> post) async {
  final status = (post['status'] ?? '').toString();
  final destinations = soList(post['destinations']);
  final id = post['id'];
  final canCancel = destinations.any((d) => d['can_cancel'] == true);
  final canRetry = destinations.any((d) => d['can_retry'] == true);
  final toCheck =
      destinations.where((d) => d['status'] == 'verification_required').toList();
  final links = destinations
      .where((d) => (d['permalink'] ?? '').toString().startsWith('https://'))
      .toList();
  final canDelete = ['draft', 'cancelled', 'failed'].contains(status) &&
      !destinations.any((d) => d['status'] == 'published');

  final choice = await showModalBottomSheet<String>(
    context: context,
    showDragHandle: true,
    builder: (c) => SafeArea(
      child: SingleChildScrollView(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          if (ctx.can('update') && ['draft', 'scheduled'].contains(status))
            _option(c, 'edit', Icons.edit_outlined, 'Edit'),
          if (ctx.can('create') && status == 'draft')
            _option(c, 'publish', Icons.send_outlined, 'Publish now'),
          if (ctx.can('update') && status == 'scheduled')
            _option(c, 'unschedule', Icons.undo, 'Back to draft'),
          if (ctx.can('update') && canCancel)
            _option(c, 'cancel', Icons.block, 'Cancel scheduled publishing'),
          if (ctx.can('create') && canRetry)
            _option(c, 'retry', Icons.refresh, 'Retry failed accounts'),
          for (final d in toCheck)
            _option(c, 'check:${d['id']}', Icons.help_outline,
                'Check ${soAccountLabel(soMap(d['account']))} on ${soProviderLabel(d['provider']?.toString())}'),
          for (final d in links)
            _option(c, 'open:${d['permalink']}', Icons.open_in_new,
                'Open on ${soProviderLabel(d['provider']?.toString())} (${soAccountLabel(soMap(d['account']))})'),
          if (ctx.can('create'))
            _option(c, 'duplicate', Icons.copy_outlined, 'Duplicate as new draft'),
          if (ctx.can('delete') && canDelete)
            _option(c, 'delete', Icons.delete_outline, 'Delete', danger: true),
        ]),
      ),
    ),
  );
  if (choice == null || !context.mounted) return false;

  Future<bool> run(Future<String?> Function() call) async {
    try {
      final message = await call();
      ctx.notice(message ?? 'Done.');
      return true;
    } catch (e) {
      ctx.notice(e.toString());
      return false;
    }
  }

  if (choice == 'edit') return ctx.compose(post);
  if (choice.startsWith('open:')) {
    await soOpenPermalink(ctx.notice, choice.substring(5));
    return false;
  }
  if (choice.startsWith('check:')) {
    return _checkResult(context, ctx, choice.substring(6));
  }
  switch (choice) {
    case 'publish':
      final names = destinations
          .map((d) => '${soAccountLabel(soMap(d['account']))} (${soProviderLabel(d['provider']?.toString())})')
          .join(', ');
      if (!await _confirm(context, 'Publish now?',
          'This approves the post and sends it to $names. It is marked published only when ${destinations.length > 1 ? 'they confirm' : 'it confirms'} it.',
          'Publish')) {
        return false;
      }
      return run(() async =>
          (await ctx.repo.post(ctx.business, '/posts/$id/publish')).message ??
          'Sent for publishing.');
    case 'unschedule':
      return run(() async =>
          (await ctx.repo.post(ctx.business, '/posts/$id/unschedule')).message ??
          'Moved back to drafts.');
    case 'cancel':
      if (!await _confirm(context, 'Cancel this post?',
          'Accounts that have not started publishing will not get it.', 'Cancel post',
          danger: true)) {
        return false;
      }
      return run(() async =>
          (await ctx.repo.post(ctx.business, '/posts/$id/cancel')).message ??
          'Cancelled.');
    case 'retry':
      return run(() async =>
          (await ctx.repo.post(ctx.business, '/posts/$id/retry')).message ??
          'Sent again for the failed accounts.');
    case 'duplicate':
      return run(() async =>
          (await ctx.repo.post(ctx.business, '/posts/$id/duplicate')).message ??
          'Copied as a new draft.');
    case 'delete':
      if (!await _confirm(context, 'Delete this post?',
          'The draft and its files are removed from Dhanode.', 'Delete',
          danger: true)) {
        return false;
      }
      return run(() => ctx.repo.delete(ctx.business, '/posts/$id'));
  }
  return false;
}

Widget _option(BuildContext c, String value, IconData icon, String label,
        {bool danger = false}) =>
    ListTile(
      leading: Icon(icon, color: danger ? DhanodeColors.error : null),
      title: Text(label,
          style: danger ? const TextStyle(color: DhanodeColors.error) : null),
      onTap: () => Navigator.pop(c, value),
    );

Future<bool> _confirm(BuildContext context, String title, String text,
    String action,
    {bool danger = false}) async {
  final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
            title: Text(title),
            content: Text(text),
            actions: [
              TextButton(
                  onPressed: () => Navigator.pop(c, false),
                  child: const Text('Back')),
              FilledButton(
                  style: danger
                      ? FilledButton.styleFrom(backgroundColor: DhanodeColors.error)
                      : null,
                  onPressed: () => Navigator.pop(c, true),
                  child: Text(action)),
            ],
          ));
  return ok == true;
}

/// When Instagram or Threads did not answer in time, a person checks whether the post appeared.
Future<bool> _checkResult(
    BuildContext context, SoCtx ctx, String destinationId) async {
  final link = TextEditingController();
  String? error;
  final done = await showDialog<bool>(
    context: context,
    builder: (c) => StatefulBuilder(
      builder: (c, setState) => AlertDialog(
        title: const Text('Did the post appear?'),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          const Text(
              'Open the account and look for the post. If it is there, paste its link. If it is not, mark it as not there and retry.'),
          const SizedBox(height: 12),
          TextField(
              controller: link,
              keyboardType: TextInputType.url,
              decoration: InputDecoration(
                  labelText: 'Link of the post', errorText: error)),
        ]),
        actions: [
          TextButton(
              onPressed: () async {
                try {
                  await ctx.repo.post(ctx.business,
                      '/destinations/$destinationId/resolve', {'published': false});
                  if (c.mounted) Navigator.pop(c, true);
                } catch (e) {
                  setState(() => error = e.toString());
                }
              },
              child: const Text('Not there')),
          FilledButton(
              onPressed: () async {
                try {
                  await ctx.repo.post(
                      ctx.business, '/destinations/$destinationId/resolve',
                      {'published': true, 'permalink': link.text.trim()});
                  if (c.mounted) Navigator.pop(c, true);
                } catch (e) {
                  setState(() => error = e.toString());
                }
              },
              child: const Text('It is there')),
        ],
      ),
    ),
  );
  link.dispose();
  if (done == true) ctx.notice('Saved.');
  return done == true;
}

/// Scheduled and published posts by day, for one month.
class SocialCalendarTab extends StatefulWidget {
  final SoCtx ctx;
  const SocialCalendarTab({super.key, required this.ctx});
  @override
  State<SocialCalendarTab> createState() => _SocialCalendarTabState();
}

class _SocialCalendarTabState extends State<SocialCalendarTab>
    with AutomaticKeepAliveClientMixin {
  DateTime _month = DateTime(DateTime.now().year, DateTime.now().month);
  List<Map<String, dynamic>> _posts = [];
  bool _loading = true;
  String? _error;

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final from = DateFormat('yyyy-MM-dd').format(_month);
    final to = DateFormat('yyyy-MM-dd')
        .format(DateTime(_month.year, _month.month + 1, 0));
    try {
      final posts = await widget.ctx.repo.getList(widget.ctx.business, '/calendar',
          query: {
            'from': from,
            'to': to,
            if (widget.ctx.provider != null) 'provider': widget.ctx.provider,
          });
      if (mounted) setState(() => _posts = posts);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _move(int months) {
    setState(() => _month = DateTime(_month.year, _month.month + months));
    _load();
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final byDay = <String, List<Map<String, dynamic>>>{};
    for (final p in _posts) {
      final iso = (p['scheduled_at'] ?? p['published_at'])?.toString();
      final when = iso == null ? null : DateTime.tryParse(iso)?.toLocal();
      if (when == null) continue;
      byDay.putIfAbsent(DateFormat('EEE, d MMM').format(when), () => []).add(p);
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        Row(children: [
          IconButton(
              tooltip: 'Previous month',
              onPressed: () => _move(-1),
              icon: const Icon(Icons.chevron_left)),
          Expanded(
              child: Text(DateFormat('MMMM yyyy').format(_month),
                  textAlign: TextAlign.center,
                  style: Theme.of(context).textTheme.titleMedium)),
          IconButton(
              tooltip: 'Next month',
              onPressed: () => _move(1),
              icon: const Icon(Icons.chevron_right)),
        ]),
        Text('Times are shown in your phone\'s time. Posts go out at the time set in ${widget.ctx.timezone}.',
            textAlign: TextAlign.center,
            style: const TextStyle(
                fontSize: 12, color: DhanodeColors.textSecondaryLight)),
        const SizedBox(height: 12),
        if (_loading)
          const Padding(
              padding: EdgeInsets.all(32),
              child: Center(child: CircularProgressIndicator()))
        else if (_error != null)
          SoMessage(_error!,
              icon: Icons.cloud_off,
              color: DhanodeColors.error,
              action:
                  TextButton(onPressed: _load, child: const Text('Try again')))
        else if (byDay.isEmpty)
          const SoMessage('Nothing scheduled or published this month.',
              icon: Icons.calendar_month_outlined)
        else
          for (final entry in byDay.entries) ...[
            Padding(
                padding: const EdgeInsets.only(top: 6, bottom: 6),
                child: Text(entry.key,
                    style: const TextStyle(fontWeight: FontWeight.w800))),
            for (final p in entry.value)
              SoPostCard(
                  post: p,
                  onTap: () async {
                    if (await showPostActions(context, widget.ctx, p)) {
                      await _load();
                    }
                  }),
          ],
        const SizedBox(height: 80),
      ]),
    );
  }
}
