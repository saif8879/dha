import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/links/app_link_service.dart';
import '../../../../core/links/provider_links.dart';
import '../../../../core/network/api_client.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';

/// True when an upload has waited longer than the server's recovery interval (10 minutes): the website
/// then says the upload worker is behind.
bool youTubeStillQueued(Map post, DateTime now) {
  if (post['status'] != 'queued') return false;
  final created = DateTime.tryParse('${post['created_at'] ?? ''}');
  return created != null && now.difference(created) > const Duration(minutes: 10);
}

class YouTubePublishScreen extends ConsumerStatefulWidget {
  const YouTubePublishScreen(
      {super.key, required this.businessId, this.assetId});
  final String businessId;
  final String? assetId;
  @override
  ConsumerState<YouTubePublishScreen> createState() => _YouTubePublishScreenState();
}

class _YouTubePublishScreenState extends ConsumerState<YouTubePublishScreen> {
  final _api = ApiClient();
  final _title = TextEditingController();
  final _description = TextEditingController();
  final _form = GlobalKey<FormState>();
  Map<String, dynamic> _overview = {};
  bool _busy = false;
  bool _loading = true;
  bool _scheduled = false;
  bool? _kids;
  String _privacy = 'private';
  DateTime? _publishAt;
  String? _message;
  String _key = DateTime.now().microsecondsSinceEpoch.toString();
  Timer? _timer;
  VoidCallback? _stopAwaiting;
  String get _base => '/businesses/${widget.businessId}/youtube';
  @override
  void initState() {
    super.initState();
    _load();
    _timer = Timer.periodic(const Duration(seconds: 8), (_) {
      if (!_busy) _load();
    });
  }

  @override
  void dispose() {
    _stopAwaiting?.call();
    _timer?.cancel();
    _title.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final r = await _api.get<Map<String, dynamic>>(_base,
          fromJson: (j) => Map<String, dynamic>.from(j as Map));
      if (mounted) {
        setState(() {
          _overview = r.data ?? {};
          if (_overview['connection']?['status'] == 'connected' &&
              _message == _signInMessage) {
            _message = null;
          }
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _message = e.toString();
          _loading = false;
        });
      }
    }
  }

  Future<void> _action(Future<void> Function() action) async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _message = null;
    });
    try {
      await action();
    } catch (e) {
      if (mounted) setState(() => _message = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  static const _signInMessage =
      'Complete Google sign-in, then return and refresh the connection.';

  Future<void> _connect() => _action(() async {
        final r = await _api.post<Map<String, dynamic>>('$_base/connect',
            fromJson: (j) => Map<String, dynamic>.from(j as Map));
        final url = Uri.parse(r.data!['url'] as String);
        if (url.scheme != 'https' || url.host != 'accounts.google.com') {
          throw Exception('Google sign-in could not be started.');
        }
        // "Return to Dhanode" on the result page refreshes this screen in place (Android App Link).
        _stopAwaiting?.call();
        _stopAwaiting = AppLinkService.awaitSignIn('youtube', (t) {
          _stopAwaiting = null;
          if (!mounted) return;
          setState(() => _message = t.result == 'connected' ? null : t.notice);
          _load();
        });
        // A system browser session (Custom Tab / Safari view), as Google requires for sign-in.
        if (!await ProviderLinks.openSignIn(url)) {
          _stopAwaiting?.call();
          _stopAwaiting = null;
          throw Exception('Could not open Google sign-in.');
        }
        if (mounted) {
          setState(() => _message = _signInMessage);
        }
      });

  Future<void> _openOnYouTube(String url) async {
    final text = ProviderLinks.failureText(
        await ProviderLinks.open('youtube', url), 'YouTube');
    if (text != null && mounted) setState(() => _message = text);
  }
  Future<void> _chooseTime() async {
    final indianNow =
        DateTime.now().toUtc().add(const Duration(hours: 5, minutes: 30));
    final date = await showDatePicker(
        context: context,
        initialDate: indianNow.add(const Duration(days: 1)),
        firstDate: indianNow,
        lastDate: indianNow.add(const Duration(days: 365)));
    if (date == null || !mounted) return;
    final time = await showTimePicker(
        context: context, initialTime: const TimeOfDay(hour: 12, minute: 0));
    if (time != null && mounted) {
      setState(() {
        _publishAt = DateTime.utc(
                date.year, date.month, date.day, time.hour, time.minute)
            .subtract(const Duration(hours: 5, minutes: 30));
        _key = DateTime.now().microsecondsSinceEpoch.toString();
      });
    }
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    if (_scheduled &&
        (_publishAt == null ||
            !_publishAt!
                .isAfter(DateTime.now().add(const Duration(minutes: 10))))) {
      setState(
          () => _message = 'Choose a time at least 10 minutes in the future.');
      return;
    }
    final confirmation = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
                title: Text(_scheduled
                    ? 'Schedule YouTube video?'
                    : 'Upload to YouTube?'),
                content: Text(
                    'Channel: ${_overview['connection']?['channel_title']}\n${_title.text}\n${_scheduled ? 'Public at the selected time' : 'Visibility: $_privacy'}'),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(ctx, false),
                      child: const Text('Cancel')),
                  FilledButton(
                      onPressed: () => Navigator.pop(ctx, true),
                      child: const Text('Confirm'))
                ]));
    if (confirmation != true || !mounted) return;
    await _action(() async {
      await _api.post('$_base/posts', data: {
        'asset_id': widget.assetId,
        'title': _title.text.trim(),
        'description': _description.text.trim(),
        'privacy_status': _scheduled ? 'public' : _privacy,
        'made_for_kids': _kids,
        if (_scheduled) 'publish_at': _publishAt!.toUtc().toIso8601String(),
        'idempotency_key': _key
      });
      if (mounted) {
        setState(() {
          _message =
              'Upload queued. Track confirmation below; your original generated video is uploaded unchanged.';
        });
      }
      await _load();
    });
  }

  /// The same checks as the server: connecting, uploading and disconnecting need content.create,
  /// retrying content.update. While the role is not known yet the buttons stay on and the server decides.
  bool _can(String permission) {
    final user = ref.watch(authProvider).user;
    return user == null || user.hasPermission(permission);
  }

  @override
  Widget build(BuildContext context) {
    final connected = _overview['connection']?['status'] == 'connected';
    final canChange = _can('content.create');
    final canRetry = _can('content.update');
    final posts = (_overview['posts'] as List? ?? []).whereType<Map>().toList();
    return Scaffold(
        backgroundColor: const Color(0xFFF5F7FB),
        appBar: const DhanodeAuthenticatedHeader(
            title: 'YouTube Publishing',
            subtitle: 'Your channel · original generated videos'),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : ListView(padding: const EdgeInsets.all(16), children: [
                Card(
                    child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Text(
                                  connected
                                      ? '${_overview['connection']['channel_title']}'
                                      : 'Connect your YouTube channel',
                                  style: const TextStyle(
                                      fontSize: 20,
                                      fontWeight: FontWeight.w700)),
                              if (_overview['configured'] != true)
                                const Text(
                                    'Administrator setup required: YouTube OAuth credentials and API access.'),
                              if (!canChange)
                                const Padding(
                                    padding: EdgeInsets.symmetric(vertical: 6),
                                    child: Text(
                                        'Your role can see YouTube uploads but cannot connect a channel or upload videos. Ask the business owner.')),
                              if (!connected)
                                FilledButton.icon(
                                    onPressed: _busy ||
                                            _overview['configured'] != true ||
                                            !canChange
                                        ? null
                                        : _connect,
                                    icon: const Icon(Icons.play_circle_outline),
                                    label: const Text('Connect YouTube')),
                              if (connected &&
                                  RegExp(r'^[A-Za-z0-9_-]{10,40}$').hasMatch(
                                      '${_overview['connection']['channel_id'] ?? ''}'))
                                TextButton.icon(
                                    onPressed: () => _openOnYouTube(
                                        'https://www.youtube.com/channel/${_overview['connection']['channel_id']}'),
                                    icon: const Icon(Icons.open_in_new, size: 18),
                                    label: const Text('Open channel on YouTube')),
                              TextButton(
                                  onPressed: _busy ? null : _load,
                                  child: const Text('Refresh connection')),
                              if (connected && canChange)
                                TextButton(
                                    onPressed: _busy
                                        ? null
                                        : () async {
                                            final confirm = await showDialog<
                                                    bool>(
                                                context: context,
                                                builder: (ctx) => AlertDialog(
                                                        title: const Text(
                                                            'Disconnect YouTube?'),
                                                        content: const Text(
                                                            'Queued uploads will stop. Already uploaded videos and YouTube schedules remain in YouTube Studio.'),
                                                        actions: [
                                                          TextButton(
                                                              onPressed: () =>
                                                                  Navigator.pop(
                                                                      ctx,
                                                                      false),
                                                              child: const Text(
                                                                  'Cancel')),
                                                          TextButton(
                                                              onPressed: () =>
                                                                  Navigator.pop(
                                                                      ctx,
                                                                      true),
                                                              child: const Text(
                                                                  'Disconnect'))
                                                        ]));
                                            if (confirm == true) {
                                              await _action(() async {
                                                await _api
                                                    .post('$_base/disconnect');
                                                await _load();
                                              });
                                            }
                                          },
                                    child: const Text('Disconnect channel')),
                            ]))),
                if (_message != null)
                  Padding(
                      padding: const EdgeInsets.all(12),
                      child: Text(_message!,
                          style: const TextStyle(fontWeight: FontWeight.w600))),
                if (connected && widget.assetId == null)
                  const Padding(
                      padding: EdgeInsets.all(12),
                      child: Text(
                          'To upload a video, select the YouTube icon on a completed video in your Video Library.')),
                if (connected &&
                    canChange &&
                    widget.assetId != null &&
                    _overview['configured'] == true)
                  Card(
                      child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Form(
                              key: _form,
                              onChanged: () {
                                if (!_busy) {
                                  _key = DateTime.now()
                                      .microsecondsSinceEpoch
                                      .toString();
                                }
                              },
                              child: Column(
                                  crossAxisAlignment:
                                      CrossAxisAlignment.stretch,
                                  children: [
                                    TextFormField(
                                        controller: _title,
                                        enabled: !_busy,
                                        maxLength: 100,
                                        decoration: const InputDecoration(
                                            labelText: 'Video title'),
                                        validator: (v) =>
                                            v == null || v.trim().isEmpty
                                                ? 'Enter a title'
                                                : null),
                                    TextFormField(
                                        controller: _description,
                                        enabled: !_busy,
                                        maxLength: 5000,
                                        minLines: 3,
                                        maxLines: 5,
                                        decoration: const InputDecoration(
                                            labelText:
                                                'Description (optional)')),
                                    DropdownButtonFormField<bool>(
                                        isExpanded: true,
                                        decoration: const InputDecoration(
                                            labelText: 'Audience'),
                                        items: const [
                                          DropdownMenuItem(
                                              value: false,
                                              child: Text('Not made for kids')),
                                          DropdownMenuItem(
                                              value: true,
                                              child: Text('Made for kids'))
                                        ],
                                        onChanged: _busy
                                            ? null
                                            : (v) => setState(() => _kids = v),
                                        validator: (v) => v == null
                                            ? 'Select the correct audience'
                                            : null),
                                    SwitchListTile(
                                        contentPadding: EdgeInsets.zero,
                                        title: const Text(
                                            'Schedule automatic publishing'),
                                        subtitle: const Text(
                                            'Uploads privately first; YouTube publishes at your chosen time.'),
                                        value: _scheduled,
                                        onChanged: _busy
                                            ? null
                                            : (v) => setState(() {
                                                  _scheduled = v;
                                                  _key = DateTime.now()
                                                      .microsecondsSinceEpoch
                                                      .toString();
                                                })),
                                    if (_scheduled)
                                      OutlinedButton.icon(
                                          onPressed: _busy ? null : _chooseTime,
                                          icon:
                                              const Icon(Icons.calendar_month),
                                          label: Text(_publishAt == null
                                              ? 'Select date & time (IST)'
                                              : '${DateFormat('dd MMM yyyy, hh:mm a').format(_publishAt!.toUtc().add(const Duration(hours: 5, minutes: 30)))} IST')),
                                    if (!_scheduled)
                                      DropdownButtonFormField<String>(
                                          isExpanded: true,
                                          initialValue: _privacy,
                                          decoration: const InputDecoration(
                                              labelText: 'Visibility'),
                                          items: [
                                            for (final value in [
                                              'private',
                                              'unlisted',
                                              'public'
                                            ])
                                              DropdownMenuItem(
                                                  value: value,
                                                  child: Text(value))
                                          ],
                                          onChanged: _busy
                                              ? null
                                              : (v) => setState(
                                                  () => _privacy = v!)),
                                    const SizedBox(height: 16),
                                    const Text(
                                        'AI-generated content is disclosed to YouTube. Google project verification or YouTube processing may restrict public availability.'),
                                    const SizedBox(height: 12),
                                    FilledButton.icon(
                                        onPressed: _busy ? null : _submit,
                                        icon: const Icon(Icons.upload),
                                        label: Text(_busy
                                            ? 'Please wait...'
                                            : (_scheduled
                                                ? 'Schedule video'
                                                : 'Upload video now'))),
                                  ])))),
                if (posts.isNotEmpty)
                  const Padding(
                      padding: EdgeInsets.all(12),
                      child: Text('Your uploads & schedules',
                          style: TextStyle(fontWeight: FontWeight.w700))),
                for (final post in posts)
                  Card(
                      child: Padding(
                          padding: const EdgeInsets.all(12),
                          child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Text('${post['title']}',
                                    style: const TextStyle(
                                        fontWeight: FontWeight.w700)),
                                Text('Status: ${post['status']}'),
                                if (youTubeStillQueued(post, DateTime.now()))
                                  const Text(
                                      "Still waiting for the server's upload worker. Dhanode sends it again automatically every few minutes; if it keeps waiting, contact support.",
                                      style: TextStyle(
                                          fontSize: 12, color: Colors.black54)),
                                if (post['publish_at'] != null)
                                  Text(
                                      'Scheduled: ${DateFormat('dd MMM yyyy, hh:mm a').format(DateTime.parse(post['publish_at']).toUtc().add(const Duration(hours: 5, minutes: 30)))} IST'),
                                if (post['error_message'] != null)
                                  Text('${post['error_message']}',
                                      style:
                                          const TextStyle(color: Colors.red)),
                                if (post['youtube_video_id'] != null)
                                  TextButton(
                                      onPressed: () => _openOnYouTube(Uri.https(
                                              'www.youtube.com', '/watch', {
                                        'v': '${post['youtube_video_id']}'
                                      }).toString()),
                                      child: const Text('Open on YouTube')),
                                if (post['status'] == 'failed' && canRetry)
                                  TextButton(
                                      onPressed: _busy
                                          ? null
                                          : () => _action(() async {
                                                await _api.post(
                                                    '$_base/posts/${post['public_id']}/retry');
                                                await _load();
                                              }),
                                      child:
                                          const Text('Retry existing upload')),
                              ]))),
              ]));
  }
}
