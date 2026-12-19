import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import 'social_screen.dart';
import 'social_shared.dart';

/// The account's posts read live from Instagram or Threads, including posts made outside Dhanode.
/// Same as "On Instagram" / "On Threads" in the website's Posts tab.
class SoLivePosts extends StatefulWidget {
  final SoCtx ctx;
  const SoLivePosts({super.key, required this.ctx});

  @override
  State<SoLivePosts> createState() => _SoLivePostsState();
}

class _SoLivePostsState extends State<SoLivePosts> {
  String? _account;
  final _items = <Map<String, dynamic>>[];
  String? _next, _error;
  bool _loading = false;

  String get _provider => widget.ctx.provider ?? 'instagram';
  List<Map<String, dynamic>> get _accounts => widget.ctx.connected(_provider);

  @override
  void initState() {
    super.initState();
    final accounts = _accounts;
    if (accounts.isNotEmpty) {
      _account = accounts.first['id']?.toString();
      _load();
    }
  }

  Future<void> _load({bool more = false}) async {
    final account = _account;
    if (account == null || (_loading && more)) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.ctx.repo.get(widget.ctx.business, '/accounts/$account/posts',
          query: {if (more && _next != null) 'after': _next});
      if (!mounted || account != _account) return;
      setState(() {
        if (!more) _items.clear();
        _items.addAll(soList(data['data']));
        final next = data['next']?.toString();
        _next = next == null || next.isEmpty ? null : next;
      });
    } catch (e) {
      if (mounted && account == _account) setState(() => _error = e.toString());
    } finally {
      if (mounted && account == _account) setState(() => _loading = false);
    }
  }

  Future<void> _comments(Map<String, dynamic> post) async {
    final account = _account;
    final media = post['id']?.toString() ?? '';
    if (account == null || !RegExp(r'^\d{5,30}$').hasMatch(media)) return;
    try {
      final rows = await widget.ctx.repo
          .getList(widget.ctx.business, '/accounts/$account/media/$media/comments');
      if (!mounted) return;
      await showModalBottomSheet<void>(
        context: context,
        showDragHandle: true,
        isScrollControlled: true,
        builder: (c) => SafeArea(
          child: ConstrainedBox(
            constraints: BoxConstraints(maxHeight: MediaQuery.of(c).size.height * .75),
            child: ListView(shrinkWrap: true, padding: const EdgeInsets.fromLTRB(16, 0, 16, 16), children: [
              const Text('Comments on this post',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 4),
              const Text('Answer, hide or save them as leads in the Comments tab.',
                  style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
              const SizedBox(height: 10),
              if (rows.isEmpty)
                const Text('No comments yet.')
              else
                for (final r in rows) _comment(r),
            ]),
          ),
        ),
      );
    } catch (e) {
      widget.ctx.notice(e.toString());
    }
  }

  Widget _comment(Map<String, dynamic> c) => Container(
        margin: const EdgeInsets.only(bottom: 8),
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(
            border: Border.all(color: DhanodeColors.lightBorder),
            borderRadius: BorderRadius.circular(10)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(
                child: Text('@${c['author'] ?? 'unknown'}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w700))),
            Text(soWhen(c['commented_at']?.toString()),
                style: const TextStyle(fontSize: 11, color: DhanodeColors.textSecondaryLight)),
          ]),
          const SizedBox(height: 4),
          Text((c['text'] ?? '').toString()),
          if ((c['reply_text'] ?? '').toString().isNotEmpty)
            Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text('Your reply: ${c['reply_text']}',
                    style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight))),
          if (c['hidden'] == true)
            const Padding(
                padding: EdgeInsets.only(top: 4),
                child: Text('Hidden', style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight))),
        ]),
      );

  /// Only https pictures; a video shows its cover picture, never the video itself.
  static String? _picture(Map<String, dynamic> p) {
    bool https(Object? v) => (v ?? '').toString().startsWith('https://');
    if (https(p['thumbnail_url'])) return p['thumbnail_url'].toString();
    if (https(p['media_url']) && p['media_type'] != 'VIDEO') return p['media_url'].toString();
    return null;
  }

  Widget _card(Map<String, dynamic> p) {
    final picture = _picture(p);
    final text = (p['caption'] ?? p['text'] ?? '').toString();
    final type = (p['media_product_type'] ?? p['media_type'] ?? '').toString().toLowerCase();
    final permalink = p['permalink']?.toString();
    final comments = _provider == 'instagram' && widget.ctx.can('inbox');
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      clipBehavior: Clip.antiAlias,
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        if (picture != null)
          AspectRatio(
            aspectRatio: 16 / 10,
            child: Image.network(picture,
                fit: BoxFit.cover,
                errorBuilder: (_, __, ___) => Container(
                    color: DhanodeColors.lightBorder,
                    alignment: Alignment.center,
                    child: const Icon(Icons.image_not_supported_outlined))),
          ),
        Padding(
          padding: const EdgeInsets.all(12),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(text.isEmpty ? '(no caption)' : text, maxLines: 3, overflow: TextOverflow.ellipsis),
            const SizedBox(height: 4),
            Text([soWhen(p['timestamp']?.toString()), if (type.isNotEmpty) type].join(' · '),
                style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
            if (p['like_count'] != null || p['comments_count'] != null)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text('${soNumber(p['like_count'])} likes · ${soNumber(p['comments_count'])} comments',
                    style: const TextStyle(fontSize: 12)),
              ),
            Wrap(spacing: 8, children: [
              if (permalink != null && permalink.startsWith('https://'))
                TextButton.icon(
                    onPressed: () => soOpenPermalink(widget.ctx.notice, permalink, provider: _provider),
                    icon: const Icon(Icons.open_in_new, size: 18),
                    label: Text('Open on ${soProviderLabel(_provider)}')),
              if (comments)
                TextButton.icon(
                    onPressed: () => _comments(p),
                    icon: const Icon(Icons.mode_comment_outlined, size: 18),
                    label: const Text('Comments')),
            ]),
          ]),
        ),
      ]),
    );
  }

  @override
  Widget build(BuildContext context) {
    final accounts = _accounts;
    if (accounts.isEmpty) {
      return ListView(padding: const EdgeInsets.all(16), children: [
        SoMessage('Connect a ${soProviderLabel(_provider)} account to see its posts here.',
            icon: Icons.grid_on_outlined),
      ]);
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        if (accounts.length > 1)
          DropdownButtonFormField<String>(
            initialValue: _account,
            isExpanded: true,
            decoration: const InputDecoration(isDense: true, labelText: 'Account'),
            items: [
              for (final a in accounts)
                DropdownMenuItem(
                    value: a['id']?.toString(),
                    child: Text(soAccountLabel(a), overflow: TextOverflow.ellipsis)),
            ],
            onChanged: (v) {
              if (v == null || v == _account) return;
              setState(() {
                _account = v;
                _items.clear();
                _next = null;
                _loading = false;
              });
              _load();
            },
          ),
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 8),
          child: Text('Read live from ${soProviderLabel(_provider)}, including posts made outside Dhanode.',
              style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
        ),
        if (_error != null)
          SoMessage(_error!,
              icon: Icons.cloud_off,
              color: DhanodeColors.error,
              action: TextButton(onPressed: () => _load(more: _items.isNotEmpty), child: const Text('Try again')))
        else if (_loading && _items.isEmpty)
          const Padding(padding: EdgeInsets.all(32), child: Center(child: CircularProgressIndicator()))
        else if (_items.isEmpty)
          const SoMessage('No posts on this account yet. Published posts appear here.',
              icon: Icons.grid_on_outlined),
        for (final p in _items) _card(p),
        if (_next != null && _error == null)
          Center(
              child: TextButton(
                  onPressed: _loading ? null : () => _load(more: true), child: const Text('Load more'))),
        const SizedBox(height: 80),
      ]),
    );
  }
}
