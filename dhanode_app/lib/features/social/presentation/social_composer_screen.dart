import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import '../../../core/theme/app_colors.dart';
import 'social_screen.dart';
import 'social_shared.dart';

/// A file chosen on the phone, before it is uploaded.
class SoPickedFile {
  final String path;
  final String name;
  const SoPickedFile(this.path, this.name);
}

/// Picks photos ("photo"), one video ("video") or one cover photo ("cover").
typedef SoFilePicker = Future<List<SoPickedFile>> Function(String kind);

Future<List<SoPickedFile>> _systemPicker(String kind) async {
  final picker = ImagePicker();
  if (kind == 'photo') {
    final files = await picker.pickMultiImage(imageQuality: 95);
    return [for (final f in files) SoPickedFile(f.path, f.name)];
  }
  final file = kind == 'video'
      ? await picker.pickVideo(source: ImageSource.gallery)
      : await picker.pickImage(source: ImageSource.gallery, imageQuality: 95);
  return file == null ? [] : [SoPickedFile(file.path, file.name)];
}

/// Writes or edits one post for one or more Instagram and Threads accounts.
/// Nothing is published until the person taps Publish now or Schedule.
class SocialComposerScreen extends StatefulWidget {
  final SoCtx ctx;
  final Map<String, dynamic>? post;
  final String? initialFormat;
  final SoFilePicker? pickFiles;
  const SocialComposerScreen(
      {super.key,
      required this.ctx,
      this.post,
      this.initialFormat,
      this.pickFiles});

  @override
  State<SocialComposerScreen> createState() => _SocialComposerScreenState();
}

class _Dest {
  bool on;
  String format;
  String? caption;
  _Dest(this.on, this.format, this.caption);
}

class _SocialComposerScreenState extends State<SocialComposerScreen> {
  final _title = TextEditingController();
  final _caption = TextEditingController();
  final _link = TextEditingController();
  final _topic = TextEditingController();
  final _alt = TextEditingController();
  final List<TextEditingController> _parts = [];
  final Map<String, _Dest> _dests = {};
  // Destinations on accounts this screen does not show (another provider) are kept as they are.
  final List<Map<String, dynamic>> _others = [];
  String _replyControl = 'everyone';
  bool _shareToFeed = true;
  Map<String, dynamic>? _post;
  List<Map<String, dynamic>> _media = [];
  final Map<String, double> _uploads = {};
  bool _busy = false, _dirty = false;
  String? _error;

  SoCtx get ctx => widget.ctx;
  String get _business => ctx.business;
  bool get _editable =>
      _post == null || ['draft', 'scheduled'].contains(_post!['status']);

  List<Map<String, dynamic>> get _accounts => ctx.connected();

  @override
  void initState() {
    super.initState();
    _post = widget.post;
    final post = _post;
    final destinations = soList(post?['destinations']);
    for (final a in _accounts) {
      final existing = destinations.firstWhere(
          (d) => soMap(d['account'])['id'] == a['id'],
          orElse: () => <String, dynamic>{});
      final formats = _formats(a['provider'].toString());
      final wanted = existing['format']?.toString() ?? widget.initialFormat;
      _dests[a['id'].toString()] = _Dest(
          existing.isNotEmpty || (post == null && _accounts.length == 1),
          formats.contains(wanted) ? wanted! : formats.first,
          existing['caption']?.toString());
    }
    for (final d in destinations) {
      if (!_dests.containsKey(soMap(d['account'])['id'])) _others.add(d);
    }
    if (post != null) {
      _title.text = (post['title'] ?? '').toString();
      _caption.text = (post['caption'] ?? '').toString();
      final options = soMap(post['options']);
      for (final part in (options['thread_parts'] as List? ?? const [])) {
        _parts.add(TextEditingController(text: part.toString()));
      }
      _link.text = (options['link_attachment'] ?? '').toString();
      _topic.text = (options['topic_tag'] ?? '').toString();
      _alt.text = (options['alt_text'] ?? '').toString();
      _replyControl = (options['reply_control'] ?? 'everyone').toString();
      _shareToFeed = options['share_to_feed'] != false;
      _media = soList(post['media']);
    }
    for (final c in [_title, _caption, _link, _topic, _alt, ..._parts]) {
      c.addListener(_changed);
    }
  }

  @override
  void dispose() {
    for (final c in [_title, _caption, _link, _topic, _alt, ..._parts]) {
      c.dispose();
    }
    super.dispose();
  }

  void _changed() {
    if (!_dirty) setState(() => _dirty = true);
  }

  List<String> _formats(String provider) =>
      (ctx.prov(provider)['formats'] as List? ?? const [])
          .map((e) => e.toString())
          .toList();

  Iterable<Map<String, dynamic>> get _chosen =>
      _accounts.where((a) => _dests[a['id']]?.on == true);

  bool get _hasThreads => _chosen.any((a) => a['provider'] == 'threads');
  bool get _hasInstagram => _chosen.any((a) => a['provider'] == 'instagram');
  bool get _hasFacebook => _chosen.any((a) => a['provider'] == 'facebook');
  bool _hasFormat(String f) => _chosen.any((a) => _dests[a['id']]!.format == f);

  int get _limit => _chosen
      .where((a) => _dests[a['id']]!.caption == null)
      .fold(5000, (max, a) {
        final limit = _captionLimit(a['provider']);
        return limit < max ? limit : max;
      });

  int _captionLimit(Object? provider) => switch (provider) {
        'threads' => 500,
        'facebook' => 5000,
        _ => 2200,
      };

  void _notice(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(text)));
  }

  Map<String, dynamic> _payload() => {
        'title': _title.text.trim().isEmpty ? null : _title.text.trim(),
        'caption': _caption.text,
        'timezone': ctx.timezone,
        'destinations': [
          for (final a in _chosen)
            {
              'connection_id': a['id'],
              'format': _dests[a['id']]!.format,
              if (_dests[a['id']]!.caption != null)
                'caption': _dests[a['id']]!.caption,
            },
          for (final d in _others)
            {
              'connection_id': soMap(d['account'])['id'],
              'format': d['format'],
              if (d['caption'] != null) 'caption': d['caption'],
              if (d['options'] is Map) 'options': d['options'],
            },
        ],
        if (_hasThreads) ...{
          'thread_parts': [
            for (final p in _parts)
              if (p.text.trim().isNotEmpty) p.text.trim()
          ],
          'topic_tag': _topic.text.trim().isEmpty ? null : _topic.text.trim(),
          'reply_control': _replyControl,
        },
        if (_hasThreads || _hasFacebook)
          'link_attachment': _link.text.trim().isEmpty ? null : _link.text.trim(),
        if (_hasInstagram) ...{
          'alt_text': _alt.text.trim().isEmpty ? null : _alt.text.trim(),
          if (_hasFormat('reel')) 'share_to_feed': _shareToFeed,
        },
      };

  /// Saves the draft (or the scheduled post). Returns false when the server refused it.
  Future<bool> _save({bool quiet = false}) async {
    if (_chosen.isEmpty && _others.isEmpty) {
      setState(() => _error = 'Choose at least one account to publish to.');
      return false;
    }
    try {
      final r = _post == null
          ? await ctx.repo.post(_business, '/posts', _payload())
          : await ctx.repo.put(_business, '/posts/${_post!['id']}', _payload());
      if (!mounted) return false;
      setState(() {
        _post = r.data;
        _media = soList(r.data['media']);
        _dirty = false;
        _error = null;
      });
      if (!quiet) _notice('Draft saved.');
      return true;
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
      return false;
    }
  }

  Future<void> _run(Future<void> Function() action) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await action();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _addFiles(String kind) => _run(() async {
        final files = await (widget.pickFiles ?? _systemPicker)(kind);
        if (files.isEmpty) return;
        if (_post == null || _dirty) {
          if (!await _save(quiet: true)) return;
        }
        for (final f in files) {
          setState(() => _uploads[f.name] = 0);
          try {
            await ctx.repo.upload(_business, _post!['id'].toString(), f.path, f.name,
                role: kind == 'cover' ? 'cover' : 'item',
                onProgress: (v) {
                  if (mounted) setState(() => _uploads[f.name] = v);
                });
            _notice('${f.name} added.');
          } catch (e) {
            _notice('${f.name}: $e');
          } finally {
            if (mounted) setState(() => _uploads.remove(f.name));
          }
        }
        final fresh = await ctx.repo.get(_business, '/posts/${_post!['id']}');
        if (mounted) setState(() => _media = soList(fresh['media']));
      });

  Future<void> _removeFile(Map<String, dynamic> m) => _run(() async {
        try {
          await ctx.repo.delete(_business, '/posts/${_post!['id']}/media/${m['id']}');
          setState(() => _media.removeWhere((x) => x['id'] == m['id']));
        } catch (e) {
          _notice(e.toString());
        }
      });

  Future<void> _publish() async {
    if (!await _save(quiet: true)) return;
    if (!mounted) return;
    final count = _chosen.length + _others.length;
    final ok = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
              title: const Text('Publish now?'),
              content: Text(
                  'This approves the post and sends it to $count account${count == 1 ? '' : 's'}. The post is marked published after confirmation.'),
              actions: [
                TextButton(
                    onPressed: () => Navigator.pop(c, false),
                    child: const Text('Back')),
                FilledButton(
                    onPressed: () => Navigator.pop(c, true),
                    child: const Text('Publish')),
              ],
            ));
    if (ok != true) return;
    await _run(() async {
      try {
        final r = await ctx.repo.post(_business, '/posts/${_post!['id']}/publish');
        ctx.notice(r.message ?? 'Sent for publishing.');
        if (mounted) Navigator.of(context).pop(true);
      } catch (e) {
        if (mounted) setState(() => _error = e.toString());
      }
    });
  }

  Future<void> _schedule() async {
    final now = DateTime.now();
    final day = await showDatePicker(
        context: context,
        initialDate: now.add(const Duration(days: 1)),
        firstDate: now,
        lastDate: now.add(const Duration(days: 30)));
    if (day == null || !mounted) return;
    final time = await showTimePicker(
        context: context, initialTime: const TimeOfDay(hour: 10, minute: 0));
    if (time == null) return;
    final when = DateTime(day.year, day.month, day.day, time.hour, time.minute);
    if (!await _save(quiet: true)) return;
    await _run(() async {
      try {
        final r = await ctx.repo.post(_business, '/posts/${_post!['id']}/schedule', {
          'scheduled_at': DateFormat("yyyy-MM-dd'T'HH:mm").format(when),
          'timezone': ctx.timezone,
        });
        ctx.notice(r.message ??
            'Scheduled for ${DateFormat('d MMM yyyy, h:mm a').format(when)} (${ctx.timezone}).');
        if (mounted) Navigator.of(context).pop(true);
      } catch (e) {
        if (mounted) setState(() => _error = e.toString());
      }
    });
  }

  Future<void> _ai() async {
    final platform = (_chosen.firstOrNull?['provider'] ?? ctx.provider ?? 'instagram').toString();
    final topic = TextEditingController();
    String tone = 'friendly', language = 'English';
    List<Map<String, dynamic>> items = [];
    String? error;
    bool loading = false;
    final picked = await showDialog<String>(
      context: context,
      builder: (c) => StatefulBuilder(builder: (c, setState) {
        Future<void> generate() async {
          setState(() {
            loading = true;
            error = null;
          });
          try {
            final r = await ctx.repo.post(_business, '/ai/captions', {
              'mode': _caption.text.trim().isEmpty ? 'caption' : 'rewrite',
              'platform': platform,
              'format': _chosen.isEmpty ? null : _dests[_chosen.first['id']]!.format,
              'topic': topic.text.trim(),
              if (_caption.text.trim().isNotEmpty) 'text': _caption.text.trim(),
              'tone': tone,
              'language': language,
              'count': 3,
            });
            setState(() => items = soList(r.data['items']));
          } catch (e) {
            setState(() => error = e.toString());
          } finally {
            setState(() => loading = false);
          }
        }

        return AlertDialog(
          title: const Text('Write with AI'),
          content: SizedBox(
            width: 420,
            child: SingleChildScrollView(
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                TextField(
                    controller: topic,
                    maxLines: 2,
                    decoration: const InputDecoration(
                        labelText: 'What is the post about?')),
                const SizedBox(height: 8),
                DropdownButtonFormField<String>(
                    initialValue: tone,
                    decoration: const InputDecoration(labelText: 'Tone'),
                    items: [
                      for (final t in ['friendly', 'professional', 'educational', 'promotional', 'storytelling', 'festive', 'witty'])
                        DropdownMenuItem(value: t, child: Text(t)),
                    ],
                    onChanged: (v) => setState(() => tone = v ?? tone)),
                DropdownButtonFormField<String>(
                    initialValue: language,
                    decoration: const InputDecoration(labelText: 'Language'),
                    items: [
                      for (final l in ['English', 'Hindi', 'Hinglish'])
                        DropdownMenuItem(value: l, child: Text(l)),
                    ],
                    onChanged: (v) => setState(() => language = v ?? language)),
                const SizedBox(height: 8),
                const Text(
                    'AI uses your business details only. Check facts, prices and offers before publishing.',
                    style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
                if (error != null)
                  Padding(
                      padding: const EdgeInsets.only(top: 8),
                      child: Text(error!, style: const TextStyle(color: DhanodeColors.error))),
                if (loading) const Padding(padding: EdgeInsets.all(12), child: CircularProgressIndicator()),
                for (final item in items)
                  Card(
                    child: ListTile(
                      title: Text(_aiText(item)),
                      trailing: TextButton(
                          onPressed: () => Navigator.pop(c, _aiText(item)),
                          child: const Text('Use')),
                    ),
                  ),
              ]),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(c), child: const Text('Close')),
            FilledButton(
                onPressed: loading ? null : generate,
                child: Text(items.isEmpty ? 'Write' : 'Write again')),
          ],
        );
      }),
    );
    topic.dispose();
    if (picked != null) _caption.text = picked;
  }

  String _aiText(Map<String, dynamic> item) {
    final tags = (item['hashtags'] as List? ?? const [])
        .map((t) => '#$t')
        .join(' ');
    return [item['caption']?.toString() ?? '', tags]
        .where((s) => s.isNotEmpty)
        .join('\n\n');
  }

  Future<void> _ownCaption(Map<String, dynamic> a) async {
    final d = _dests[a['id']]!;
    final text = TextEditingController(text: d.caption ?? _caption.text);
    final result = await showDialog<String?>(
        context: context,
        builder: (c) => AlertDialog(
              title: Text('Caption for ${soAccountLabel(a)}'),
              content: TextField(
                  controller: text,
                  maxLines: 8,
                  maxLength: _captionLimit(a['provider'])),
              actions: [
                TextButton(
                    onPressed: () => Navigator.pop(c, ''),
                    child: const Text('Use main caption')),
                FilledButton(
                    onPressed: () => Navigator.pop(c, text.text),
                    child: const Text('Save')),
              ],
            ));
    text.dispose();
    if (result == null) return;
    setState(() {
      d.caption = result.isEmpty ? null : result;
      _dirty = true;
    });
  }

  Widget _destinations() {
    if (_accounts.isEmpty) {
      return const SoBanner(
          'Connect a Page or account in Accounts before publishing.');
    }
    return Column(children: [
      for (final a in _accounts)
        Builder(builder: (context) {
          final d = _dests[a['id']]!;
          final p = a['provider'].toString();
          return Card(
            margin: const EdgeInsets.only(bottom: 8),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              child: Column(children: [
                Row(children: [
                  Checkbox(
                      value: d.on,
                      onChanged: _editable
                          ? (v) => setState(() {
                                d.on = v == true;
                                _dirty = true;
                              })
                          : null),
                  Icon(soProviderIcon(p), color: soProviderColor(p), size: 18),
                  const SizedBox(width: 6),
                  Expanded(
                      child: Text(soAccountLabel(a),
                          maxLines: 1, overflow: TextOverflow.ellipsis)),
                  DropdownButton<String>(
                      value: d.format,
                      underline: const SizedBox.shrink(),
                      items: [
                        for (final f in _formats(p))
                          DropdownMenuItem(value: f, child: Text(soFormatLabel(f)))
                      ],
                      onChanged: _editable
                          ? (v) => setState(() {
                                d.format = v ?? d.format;
                                _dirty = true;
                              })
                          : null),
                ]),
                if (d.on)
                  Align(
                    alignment: Alignment.centerRight,
                    child: TextButton(
                        onPressed: _editable ? () => _ownCaption(a) : null,
                        child: Text(d.caption == null ? 'Own caption' : 'Own caption set · edit')),
                  ),
              ]),
            ),
          );
        }),
      for (final d in _others)
        Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: Text(
              'Also goes to ${soAccountLabel(soMap(d['account']))} (${soProviderLabel(d['provider']?.toString())}). Edit it on the Social Media screen.',
              style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
        ),
    ]);
  }

  Widget _mediaSection() {
    final needsVideo = _hasFormat('reel') || _hasFormat('video');
    final textOnly = _chosen.isNotEmpty && _chosen.every((a) => _dests[a['id']]!.format == 'text');
    if (textOnly) return const SizedBox.shrink();
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text('Photos and videos', style: Theme.of(context).textTheme.titleSmall),
      const SizedBox(height: 6),
      Wrap(spacing: 8, runSpacing: 8, children: [
        OutlinedButton.icon(
            onPressed: _busy || !_editable ? null : () => _addFiles('photo'),
            icon: const Icon(Icons.photo_library_outlined),
            label: const Text('Add photos')),
        OutlinedButton.icon(
            onPressed: _busy || !_editable ? null : () => _addFiles('video'),
            icon: const Icon(Icons.videocam_outlined),
            label: const Text('Add video')),
        if (_hasFormat('reel'))
          OutlinedButton.icon(
              onPressed: _busy || !_editable ? null : () => _addFiles('cover'),
              icon: const Icon(Icons.image_outlined),
              label: const Text('Reel cover')),
      ]),
      if (needsVideo)
        const Padding(
            padding: EdgeInsets.only(top: 6),
            child: Text('Reels: MP4 or MOV, 3 seconds to 15 minutes, best in 9:16.',
                style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight))),
      for (final entry in _uploads.entries)
        Padding(
          padding: const EdgeInsets.only(top: 8),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('Uploading ${entry.key} · ${(entry.value * 100).round()}%',
                style: const TextStyle(fontSize: 12)),
            LinearProgressIndicator(value: entry.value),
          ]),
        ),
      for (final m in _media)
        ListTile(
          contentPadding: EdgeInsets.zero,
          leading: _post == null
              ? Icon(m['kind'] == 'video' ? Icons.movie_outlined : Icons.image_outlined)
              : SoMediaThumb(repo: ctx.repo, business: _business, postId: _post!['id'].toString(), media: m),
          title: Text('${m['role'] == 'cover' ? 'Cover: ' : ''}${m['name'] ?? 'File'}',
              maxLines: 1, overflow: TextOverflow.ellipsis),
          subtitle: Text([
            if (m['width'] != null) '${m['width']}×${m['height']}',
            if (m['duration_seconds'] != null) '${m['duration_seconds']} s',
            if (m['size_bytes'] is num) '${((m['size_bytes'] as num) / 1048576).toStringAsFixed(1)} MB',
          ].join(' · ')),
          trailing: _editable
              ? IconButton(
                  tooltip: 'Remove',
                  onPressed: _busy ? null : () => _removeFile(m),
                  icon: const Icon(Icons.close))
              : null,
        ),
    ]);
  }

  Widget _threadsOptions() {
    if (!_hasThreads) return const SizedBox.shrink();
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      const SizedBox(height: 12),
      Text('Threads', style: Theme.of(context).textTheme.titleSmall),
      for (var i = 0; i < _parts.length; i++)
        Padding(
          padding: const EdgeInsets.only(top: 8),
          child: TextField(
            controller: _parts[i],
            enabled: _editable,
            maxLength: 500,
            maxLines: 3,
            minLines: 1,
            decoration: InputDecoration(
                labelText: 'Part ${i + 2} of the thread',
                suffixIcon: IconButton(
                    tooltip: 'Remove part',
                    onPressed: !_editable
                        ? null
                        : () => setState(() {
                              _parts.removeAt(i).dispose();
                              _dirty = true;
                            }),
                    icon: const Icon(Icons.close))),
          ),
        ),
      if (_parts.length < 9)
        TextButton.icon(
            onPressed: !_editable
                ? null
                : () => setState(() {
                      _parts.add(TextEditingController()..addListener(_changed));
                      _dirty = true;
                    }),
            icon: const Icon(Icons.add),
            label: const Text('Add to thread')),
      TextField(
          controller: _topic,
          enabled: _editable,
          maxLength: 50,
          decoration: const InputDecoration(labelText: 'Topic')),
      DropdownButtonFormField<String>(
          initialValue: _replyControl,
          decoration: const InputDecoration(labelText: 'Who can reply'),
          items: const [
            DropdownMenuItem(value: 'everyone', child: Text('Everyone')),
            DropdownMenuItem(value: 'accounts_you_follow', child: Text('Accounts you follow')),
            DropdownMenuItem(value: 'mentioned_only', child: Text('Mentioned only')),
            DropdownMenuItem(value: 'followers_only', child: Text('Followers only')),
          ],
          onChanged: !_editable
              ? null
              : (v) => setState(() {
                    _replyControl = v ?? _replyControl;
                    _dirty = true;
                  })),
    ]);
  }

  Widget _instagramOptions() {
    if (!_hasInstagram) return const SizedBox.shrink();
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      const SizedBox(height: 12),
      Text('Instagram', style: Theme.of(context).textTheme.titleSmall),
      TextField(
          controller: _alt,
          enabled: _editable,
          maxLength: 1000,
          decoration: const InputDecoration(labelText: 'Alt text for photos')),
      if (_hasFormat('reel'))
        SwitchListTile(
            contentPadding: EdgeInsets.zero,
            value: _shareToFeed,
            title: const Text('Also show the Reel in the feed'),
            onChanged: !_editable
                ? null
                : (v) => setState(() {
                      _shareToFeed = v;
                      _dirty = true;
                    })),
    ]);
  }

  /// The photos and videos as they will be posted: one large picture, or a swipeable row for a carousel.
  Widget _previewMedia() {
    final items = _media.where((m) => m['role'] != 'cover').toList();
    final cover = _media.where((m) => m['role'] == 'cover').firstOrNull;
    final postId = _post!['id'].toString();
    return LayoutBuilder(builder: (context, box) {
      final width = box.maxWidth;
      if (items.length == 1) {
        final shown = items.first['kind'] == 'video' && cover != null ? cover : items.first;
        return Padding(
          padding: const EdgeInsets.only(top: 8),
          child: SoMediaThumb(
              repo: ctx.repo, business: _business, postId: postId, media: shown, size: width, radius: BorderRadius.circular(8)),
        );
      }
      final side = (width * .8).clamp(120.0, 320.0);
      return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const SizedBox(height: 8),
        SizedBox(
          height: side,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: items.length,
            separatorBuilder: (_, __) => const SizedBox(width: 6),
            itemBuilder: (_, i) => SoMediaThumb(
                repo: ctx.repo, business: _business, postId: postId, media: items[i], size: side, radius: BorderRadius.circular(8)),
          ),
        ),
        Padding(
            padding: const EdgeInsets.only(top: 4),
            child: Text('${items.length} items · swipe to see all',
                style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight))),
      ]);
    });
  }

  Widget _preview() {
    final first = _chosen.isEmpty ? null : _chosen.first;
    final caption = first == null ? _caption.text : (_dests[first['id']]!.caption ?? _caption.text);
    final tag = RegExp(r'(#[\p{L}\p{M}\p{N}_]+)', unicode: true);
    final spans = <TextSpan>[];
    var last = 0;
    for (final m in tag.allMatches(caption)) {
      spans.add(TextSpan(text: caption.substring(last, m.start)));
      spans.add(TextSpan(
          text: m.group(1),
          style: const TextStyle(color: Color(0xFF00376B), fontWeight: FontWeight.w600)));
      last = m.end;
    }
    spans.add(TextSpan(text: caption.substring(last)));
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            SoAvatar(
                url: first?['picture_url']?.toString(),
                name: (first?['username'] ?? '?').toString(),
                size: 32,
                provider: first?['provider']?.toString()),
            const SizedBox(width: 8),
            Text(first == null ? 'Preview' : soAccountLabel(first),
                style: const TextStyle(fontWeight: FontWeight.w700)),
            const Spacer(),
            if (first != null) Text(soFormatLabel(_dests[first['id']]!.format), style: const TextStyle(fontSize: 12)),
          ]),
          if (_media.isNotEmpty && _post != null) _previewMedia(),
          const SizedBox(height: 8),
          Text.rich(TextSpan(style: const TextStyle(fontSize: 14, height: 1.4), children: spans)),
          for (final p in _parts)
            if (p.text.trim().isNotEmpty)
              Container(
                margin: const EdgeInsets.only(top: 8),
                padding: const EdgeInsets.only(left: 10),
                decoration: const BoxDecoration(
                    border: Border(left: BorderSide(color: Color(0xFFCBD5E1), width: 2))),
                child: Text(p.text),
              ),
        ]),
      ),
    );
  }

  Future<bool> _discard() async {
    if (!_dirty) return true;
    final ok = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
              title: const Text('Leave without saving?'),
              content: const Text('Your changes to this post are not saved.'),
              actions: [
                TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Stay')),
                FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Leave')),
              ],
            ));
    return ok == true;
  }

  @override
  Widget build(BuildContext context) {
    final length = _caption.text.characters.length;
    final hashtags = RegExp(r'#[\p{L}\p{M}\p{N}_]+', unicode: true).allMatches(_caption.text).length;
    final status = _post?['status']?.toString();
    final canPublish = ctx.can('create') && _editable && status != 'scheduled';
    return PopScope(
      canPop: !_dirty,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        if (await _discard() && context.mounted) Navigator.of(context).pop(false);
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(_post == null
              ? (ctx.provider == 'threads' ? 'New thread' : 'New post')
              : (_editable ? 'Edit post' : 'Post')),
          actions: [
            if (status != null)
              Padding(padding: const EdgeInsets.only(right: 12), child: Center(child: SoChip.status(status))),
          ],
        ),
        body: SafeArea(
          child: ListView(padding: const EdgeInsets.all(16), children: [
            if (!_editable)
              const SoBanner('Only drafts and scheduled posts can be edited. Duplicate this post to change it.'),
            if (_error != null) SoBanner(_error!, color: DhanodeColors.error),
            TextField(
                controller: _title,
                enabled: _editable,
                maxLength: 150,
                decoration: const InputDecoration(labelText: 'Internal title (only your team sees this)')),
            Text('Publish to', style: Theme.of(context).textTheme.titleSmall),
            const SizedBox(height: 6),
            _destinations(),
            const SizedBox(height: 8),
            Row(children: [
              Expanded(child: Text('Caption', style: Theme.of(context).textTheme.titleSmall)),
              if (ctx.can('create'))
                Flexible(
                  child: TextButton.icon(
                      onPressed: _busy || !_editable ? null : _ai,
                      icon: const Icon(Icons.auto_awesome, size: 18),
                      label: const Text('Write with AI', overflow: TextOverflow.ellipsis)),
                ),
            ]),
            TextField(
              controller: _caption,
              enabled: _editable,
              minLines: 4,
              maxLines: 12,
              decoration: const InputDecoration(hintText: 'Write your caption. Hashtags, emojis and Hindi are fine.'),
            ),
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text('$length / $_limit characters · $hashtags hashtag${hashtags == 1 ? '' : 's'}',
                  style: TextStyle(
                      fontSize: 12,
                      color: length > _limit || hashtags > 30 ? DhanodeColors.error : DhanodeColors.textSecondaryLight)),
            ),
            const SizedBox(height: 12),
            _mediaSection(),
            _threadsOptions(),
            if (_hasThreads || _hasFacebook)
              TextField(
                  controller: _link,
                  enabled: _editable,
                  keyboardType: TextInputType.url,
                  decoration: const InputDecoration(labelText: 'Link (text posts, HTTPS)')),
            _instagramOptions(),
            const SizedBox(height: 16),
            Text('Preview', style: Theme.of(context).textTheme.titleSmall),
            const SizedBox(height: 6),
            _preview(),
            const SizedBox(height: 16),
            if (_busy) const LinearProgressIndicator(),
            const SizedBox(height: 8),
            Wrap(spacing: 8, runSpacing: 8, children: [
              OutlinedButton(
                  onPressed: _busy || !_editable ? null : () => _run(() async => _save()),
                  child: Text(status == 'scheduled' ? 'Save changes' : 'Save draft')),
              OutlinedButton.icon(
                  onPressed: _busy || !_editable || !ctx.can('create') ? null : _schedule,
                  icon: const Icon(Icons.schedule, size: 18),
                  label: Text(status == 'scheduled' ? 'Reschedule' : 'Schedule')),
              FilledButton.icon(
                  onPressed: _busy || !canPublish ? null : _publish,
                  icon: const Icon(Icons.send, size: 18),
                  label: const Text('Publish now')),
            ]),
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text('Scheduled times are in ${ctx.timezone}.',
                  style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
            ),
          ]),
        ),
      ),
    );
  }
}
