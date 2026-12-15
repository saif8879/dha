import 'dart:io';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:uuid/uuid.dart';
import '../../../core/theme/app_colors.dart';
import '../data/linkedin_repository.dart';
import 'linkedin_shared.dart';

/// Create or edit one LinkedIn post: text, photos, a video, a document or a link,
/// with a live preview. Nothing reaches LinkedIn until the person taps Publish now
/// or Schedule and confirms.
class LinkedInComposerScreen extends StatefulWidget {
  final String business;
  final Map<String, dynamic> overview;
  final Map<String, dynamic>? post;
  final String? initialText;
  final String? initialTitle;
  final LinkedInRepository? repository;
  const LinkedInComposerScreen(
      {super.key,
      required this.business,
      required this.overview,
      this.post,
      this.initialText,
      this.initialTitle,
      this.repository});
  @override
  State<LinkedInComposerScreen> createState() => _LinkedInComposerScreenState();
}

class _LinkedInComposerScreenState extends State<LinkedInComposerScreen> {
  late final LinkedInRepository _repo =
      widget.repository ?? LinkedInRepository();
  final _title = TextEditingController(),
      _text = TextEditingController(),
      _url = TextEditingController(),
      _urlTitle = TextEditingController(),
      _urlText = TextEditingController(),
      _alt = TextEditingController();
  final _key = const Uuid().v4();
  String? _id, _destination, _status, _error;
  String _kind = 'text', _language = 'English';
  List<Map<String, dynamic>> _media = [];
  bool _busy = false, _dirty = false;
  double? _progress;

  Map<String, dynamic> get _limits => liMap(widget.overview['limits']);
  Map<String, dynamic> get _permissions =>
      liMap(widget.overview['permissions']);
  List<Map<String, dynamic>> get _destinations =>
      liList(widget.overview['destinations']);
  String get _timezone =>
      (liMap(widget.overview['settings'])['timezone'] ?? 'Asia/Kolkata')
          .toString();
  int get _max => (_limits['commentary_max'] as num?)?.toInt() ?? 3000;
  Map<String, dynamic>? get _chosen {
    for (final d in _destinations) {
      if (d['id'] == _destination) return d;
    }
    return null;
  }

  @override
  void initState() {
    super.initState();
    final p = widget.post;
    if (p != null) {
      _apply(p);
    } else {
      _text.text = widget.initialText ?? '';
      _title.text = widget.initialTitle ?? '';
      if (_destinations.isNotEmpty) _destination = _destinations.first['id'];
    }
    for (final c in [_title, _text, _url, _urlTitle, _urlText]) {
      c.addListener(() {
        if (!_dirty && mounted) setState(() => _dirty = true);
      });
    }
    _text.addListener(() => setState(() {}));
  }

  void _apply(Map<String, dynamic> p) {
    _id = p['id']?.toString();
    _status = p['status']?.toString();
    _title.text = (p['title'] ?? '').toString();
    _text.text = (p['commentary'] ?? '').toString();
    _url.text = (p['article_url'] ?? '').toString();
    _urlTitle.text = (p['article_title'] ?? '').toString();
    _urlText.text = (p['article_description'] ?? '').toString();
    _language = (p['language'] ?? 'English').toString();
    _media = liList(p['media']);
    final type = (p['post_type'] ?? 'text').toString();
    _kind = type == 'multi_image' ? 'image' : type;
    final dest = liMap(p['destination']);
    _destination = dest['id']?.toString() ??
        (_destinations.isNotEmpty ? _destinations.first['id'] : null);
    _dirty = false;
  }

  @override
  void dispose() {
    for (final c in [_title, _text, _url, _urlTitle, _urlText, _alt]) {
      c.dispose();
    }
    super.dispose();
  }

  void _notice(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(text)));
  }

  /// Checks what can be checked on the phone. The server checks everything again.
  String? _problem({required bool sending}) {
    final text = _text.text;
    if (text.characters.length > _max) {
      return 'Post text is too long ($_max characters at most).';
    }
    if (_kind == 'article') {
      final uri = Uri.tryParse(_url.text.trim());
      if (uri == null || uri.scheme != 'https' || uri.host.isEmpty) {
        return 'Enter a link that starts with https://';
      }
    }
    if (!sending) return null;
    if (_destination == null) return 'Choose where to post.';
    if (text.trim().isEmpty && _media.isEmpty) return 'Write the post text.';
    if (_kind == 'image' && !_media.any((m) => m['kind'] == 'image')) {
      return 'Add at least one photo.';
    }
    if (_kind == 'video' && !_media.any((m) => m['kind'] == 'video')) {
      return 'Add a video.';
    }
    if (_kind == 'document' && !_media.any((m) => m['kind'] == 'document')) {
      return 'Add a document.';
    }
    return null;
  }

  Map<String, dynamic> _body() => {
        'title': _title.text.trim().isEmpty ? null : _title.text.trim(),
        'commentary': _text.text,
        'post_type': _kind,
        'destination_id': _destination,
        'language': _language,
        'timezone': _timezone,
        if (_kind == 'article') ...{
          'article_url': _url.text.trim(),
          'article_title':
              _urlTitle.text.trim().isEmpty ? null : _urlTitle.text.trim(),
          'article_description':
              _urlText.text.trim().isEmpty ? null : _urlText.text.trim(),
        },
      };

  Future<bool> _save({bool quiet = false}) async {
    final problem = _problem(sending: false);
    if (problem != null) {
      setState(() => _error = problem);
      return false;
    }
    final result = _id == null
        ? await _repo.post(widget.business, '/posts', {
            ..._body(),
            'idempotency_key': _key,
          })
        : await _repo.put(widget.business, '/posts/$_id', _body());
    if (!mounted) return false;
    setState(() {
      _apply(result.data);
      _error = null;
    });
    if (!quiet) _notice(result.message ?? 'Draft saved.');
    return true;
  }

  Future<void> _run(Future<void> Function() action) async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await action();
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) {
        setState(() {
          _busy = false;
          _progress = null;
        });
      }
    }
  }

  bool _readyToSend() {
    final problem = _problem(sending: true);
    if (problem != null) setState(() => _error = problem);
    return problem == null;
  }

  Future<void> _publish() async {
    if (_busy || !_readyToSend()) return;
    final ok = await liConfirm(
        context,
        'Publish now?',
        'This post goes to ${liDestinationLabel(_chosen)} on LinkedIn right away. '
            'Publishing also records your approval of this text and media.',
        confirm: 'Publish now');
    if (!ok || !mounted) return;
    await _run(() async {
      if (!await _save(quiet: true)) return;
      await _repo.post(widget.business, '/posts/$_id/publish', {'confirm': true});
      if (!mounted) return;
      setState(() => _status = 'queued');
      final post = await liWaitForResult(_repo, widget.business, _id!);
      if (!mounted) return;
      _notice(liResultMessage(post));
      Navigator.pop(context, true);
    });
  }

  Future<void> _schedule() async {
    if (_busy || !_readyToSend()) return;
    final when = await liPickSchedule(context, _timezone,
        (_limits['schedule_max_days'] as num?)?.toInt() ?? 30);
    if (when == null || !mounted) return;
    await _run(() async {
        if (!await _save(quiet: true)) return;
        final r = await _repo.post(widget.business, '/posts/$_id/schedule',
            {'scheduled_at': when, 'timezone': _timezone});
        if (!mounted) return;
        _notice(r.message ?? 'Scheduled.');
        Navigator.pop(context, true);
    });
  }

  int _maxMb(String kind) =>
      ((_limits['${kind}_max_mb'] as num?) ??
              (kind == 'video' ? 500 : kind == 'document' ? 100 : 10))
          .toInt();

  Future<List<({String path, String name})>> _pick() async {
    final files = <({String path, String name})>[];
    if (_kind == 'image') {
      final picked = await ImagePicker().pickMultiImage();
      files.addAll(picked.map((f) => (path: f.path, name: f.name)));
    } else if (_kind == 'video') {
      final picked = await ImagePicker().pickVideo(source: ImageSource.gallery);
      if (picked != null) files.add((path: picked.path, name: picked.name));
    } else {
      final picked = await FilePicker.platform.pickFiles(
          type: FileType.custom,
          allowedExtensions: ['pdf', 'doc', 'docx', 'ppt', 'pptx']);
      final f = picked?.files.single;
      if (f?.path != null) files.add((path: f!.path!, name: f.name));
    }
    return files;
  }

  Future<void> _addMedia() async {
    if (_busy) return;
    List<({String path, String name})> files;
    try {
      files = await _pick();
    } catch (_) {
      setState(() => _error = 'Could not open the file picker. Please try again.');
      return;
    }
    if (files.isEmpty || !mounted) return;
    await _run(() async {
        if (_kind == 'image') {
          final room = ((_limits['max_images'] as num?)?.toInt() ?? 20) -
              _media.where((m) => m['kind'] == 'image').length;
          if (files.length > room) {
            throw Exception('You can add $room more photo(s).');
          }
        }
        for (final f in files) {
          final mb = await File(f.path).length() / (1024 * 1024);
          if (mb > _maxMb(_kind)) {
            throw Exception('${f.name} is larger than ${_maxMb(_kind)} MB.');
          }
        }
        if (_id == null && !await _save(quiet: true)) return;
        for (final f in files) {
          if (!mounted) return;
          setState(() => _progress = 0);
          await _repo.upload(widget.business, _id!, f.path, f.name,
              altText: _kind == 'image' ? _alt.text : null,
              onProgress: (v) {
            if (mounted) setState(() => _progress = v);
          });
        }
        final fresh = await _repo.get(widget.business, '/posts/$_id');
        if (!mounted) return;
        setState(() {
          _media = liList(fresh['media']);
          _status = fresh['status']?.toString();
        });
        _notice('Added. Files go to LinkedIn only when the post is published.');
    });
  }

  Future<void> _removeMedia(Map<String, dynamic> m) => _run(() async {
        await _repo.delete(widget.business, '/posts/$_id/media/${m['id']}');
        if (mounted) {
          setState(() => _media.removeWhere((x) => x['id'] == m['id']));
        }
      });

  Widget _field(TextEditingController c, String label,
          {int lines = 1, int? max, String? hint, TextInputType? keyboard}) =>
      Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: TextField(
            controller: c,
            minLines: lines,
            maxLines: lines == 1 ? 1 : lines + 6,
            maxLength: max,
            keyboardType: keyboard,
            onTapOutside: (_) => FocusManager.instance.primaryFocus?.unfocus(),
            decoration: InputDecoration(labelText: label, hintText: hint)),
      );

  @override
  Widget build(BuildContext context) {
    final canSend = _permissions['create'] == true;
    final sending = {'queued', 'publishing'}.contains(_status);
    return PopScope(
      canPop: !_busy,
      child: Scaffold(
        backgroundColor: DhanodeColors.lightBackground,
        appBar: AppBar(
            title: Text(_id == null ? 'New LinkedIn post' : 'Edit LinkedIn post'),
            actions: [
              if (_status != null)
                Padding(
                    padding: const EdgeInsets.only(right: 12),
                    child: Center(child: LiStatusChip(_status))),
            ]),
        body: SafeArea(
          child: Column(children: [
            if (_busy) LinearProgressIndicator(value: _progress),
            Expanded(
              child: ListView(padding: const EdgeInsets.all(16), children: [
                if (_destinations.isEmpty)
                  const _Note(
                      'Connect a LinkedIn account first. You can still save a draft.'),
                DropdownButtonFormField<String>(
                  key: ValueKey('dest-$_destination'),
                  initialValue: _destination,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Post as'),
                  items: _destinations
                      .map((d) => DropdownMenuItem<String>(
                          value: d['id'].toString(),
                          child: Text(liDestinationLabel(d),
                              overflow: TextOverflow.ellipsis)))
                      .toList(),
                  onChanged: sending
                      ? null
                      : (v) => setState(() {
                            _destination = v;
                            _dirty = true;
                          }),
                ),
                const SizedBox(height: 14),
                const Text('Post type',
                    style: TextStyle(fontWeight: FontWeight.w700)),
                const SizedBox(height: 6),
                Wrap(spacing: 8, runSpacing: 6, children: [
                  for (final t in const [
                    ('text', 'Text', Icons.notes),
                    ('image', 'Photos', Icons.photo_library_outlined),
                    ('video', 'Video', Icons.videocam_outlined),
                    ('document', 'Document', Icons.description_outlined),
                    ('article', 'Link', Icons.link),
                  ])
                    ChoiceChip(
                      avatar: Icon(t.$3, size: 16),
                      label: Text(t.$2),
                      selected: _kind == t.$1,
                      onSelected: sending ||
                              (_media.isNotEmpty && t.$1 != _kind)
                          ? null
                          : (_) => setState(() {
                                _kind = t.$1;
                                _dirty = true;
                              }),
                    ),
                ]),
                if (_media.isNotEmpty)
                  const Padding(
                      padding: EdgeInsets.only(top: 4),
                      child: Text('Remove the files to change the post type.',
                          style: TextStyle(
                              fontSize: 12,
                              color: DhanodeColors.textSecondaryLight))),
                const SizedBox(height: 14),
                _field(_title, 'Internal title (only you see this)', max: 150),
                _field(_text, 'Post text',
                    lines: 5,
                    max: _max,
                    hint:
                        'Line breaks, emoji, #hashtags, Hindi and English all work.',
                    keyboard: TextInputType.multiline),
                DropdownButtonFormField<String>(
                  initialValue: const ['English', 'Hindi', 'Hinglish']
                          .contains(_language)
                      ? _language
                      : 'English',
                  decoration: const InputDecoration(labelText: 'Language'),
                  items: const ['English', 'Hindi', 'Hinglish']
                      .map((l) => DropdownMenuItem(value: l, child: Text(l)))
                      .toList(),
                  onChanged: (v) => setState(() {
                    _language = v ?? 'English';
                    _dirty = true;
                  }),
                ),
                const SizedBox(height: 14),
                if (_kind == 'article') ...[
                  _field(_url, 'Link (https://...)',
                      keyboard: TextInputType.url),
                  _field(_urlTitle, 'Link title (optional)', max: 200),
                  _field(_urlText, 'Link description (optional)', max: 300),
                ],
                if ({'image', 'video', 'document'}.contains(_kind)) ...[
                  Text(
                      _kind == 'image'
                          ? 'Photos: JPG, PNG or GIF, up to ${_maxMb('image')} MB each, up to ${_limits['max_images'] ?? 20}.'
                          : _kind == 'video'
                              ? 'One MP4 video, up to ${_maxMb('video')} MB.'
                              : 'One PDF, DOC, DOCX, PPT or PPTX, up to ${_maxMb('document')} MB.',
                      style: const TextStyle(
                          fontSize: 12,
                          color: DhanodeColors.textSecondaryLight)),
                  const SizedBox(height: 8),
                  if (_kind == 'image')
                    _field(_alt, 'Photo description for screen readers (optional)',
                        max: 300),
                  for (final m in _media)
                    Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        leading: Icon(m['kind'] == 'video'
                            ? Icons.videocam_outlined
                            : m['kind'] == 'document'
                                ? Icons.description_outlined
                                : Icons.image_outlined),
                        title: Text((m['name'] ?? m['kind']).toString(),
                            overflow: TextOverflow.ellipsis),
                        subtitle: Text(
                            '${((m['size_bytes'] as num? ?? 0) / (1024 * 1024)).toStringAsFixed(1)} MB'
                            '${m['upload_status'] == 'failed' ? ' · ${m['error'] ?? 'Upload failed'}' : ''}'),
                        trailing: IconButton(
                            tooltip: 'Remove',
                            onPressed: _busy || sending
                                ? null
                                : () => _removeMedia(m),
                            icon: const Icon(Icons.delete_outline)),
                      ),
                    ),
                  OutlinedButton.icon(
                      onPressed: _busy || sending ? null : _addMedia,
                      icon: const Icon(Icons.upload_file),
                      label: Text(_kind == 'image'
                          ? 'Add photos'
                          : _kind == 'video'
                              ? 'Choose video'
                              : 'Choose document')),
                  if (_progress != null)
                    Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text(
                            'Uploading ${(_progress! * 100).round()}%')),
                  const SizedBox(height: 14),
                ],
                const Text('Preview',
                    style:
                        TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                const SizedBox(height: 8),
                LiPreviewCard(
                    destination: _chosen,
                    text: _text.text,
                    media: _media,
                    articleUrl: _kind == 'article' ? _url.text : null),
                const SizedBox(height: 6),
                Text(
                    'LinkedIn shortens long posts with "…see more" after about 210 characters. '
                    'Times are in $_timezone.',
                    style: const TextStyle(
                        fontSize: 12, color: DhanodeColors.textSecondaryLight)),
                if (_error != null)
                  Padding(
                      padding: const EdgeInsets.only(top: 12),
                      child: Text(_error!,
                          style: const TextStyle(color: DhanodeColors.error))),
              ]),
            ),
            Material(
              color: Colors.white,
              elevation: 6,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 10),
                child: Row(children: [
                  Expanded(
                      child: OutlinedButton(
                          onPressed: _busy || sending
                              ? null
                              : () => _run(() async {
                                    await _save();
                                  }),
                          child: const Text('Save draft'))),
                  const SizedBox(width: 8),
                  Expanded(
                      child: OutlinedButton(
                          onPressed:
                              _busy || sending || !canSend ? null : _schedule,
                          child: const Text('Schedule'))),
                  const SizedBox(width: 8),
                  Expanded(
                      child: FilledButton(
                          style: FilledButton.styleFrom(
                              backgroundColor: linkedInBlue),
                          onPressed:
                              _busy || sending || !canSend ? null : _publish,
                          child: const Text('Publish now'))),
                ]),
              ),
            ),
          ]),
        ),
      ),
    );
  }
}

class _Note extends StatelessWidget {
  final String text;
  const _Note(this.text);
  @override
  Widget build(BuildContext context) => Container(
        margin: const EdgeInsets.only(bottom: 14),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
            color: DhanodeColors.warningLight,
            borderRadius: BorderRadius.circular(10)),
        child: Text(text),
      );
}
