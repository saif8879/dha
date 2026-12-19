import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import 'package:video_player/video_player.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../../../core/widgets/overlay_feedback_banner.dart';
import '../../data/video_generation_repository.dart';
import '../widgets/generation_placeholder.dart';
import 'youtube_publish_screen.dart';

class _DownloadResult {
  const _DownloadResult({required this.success, required this.message});

  final bool success;
  final String message;
}

class GeneratedVideosScreen extends ConsumerStatefulWidget {
  const GeneratedVideosScreen({super.key});
  @override
  ConsumerState<GeneratedVideosScreen> createState() =>
      _GeneratedVideosScreenState();
}

class _GeneratedVideosScreenState extends ConsumerState<GeneratedVideosScreen> {
  static const _downloads = MethodChannel('com.dhanode.ai/downloads');
  final _repository = VideoGenerationRepository();
  late Future<List<Map<String, dynamic>>> _future;
  Timer? _pollTimer;
  bool _fetching = false;
  bool _hasPending = false;
  int _loadVersion = 0;

  @override
  void initState() {
    super.initState();
    _reload();
    _pollTimer = Timer.periodic(const Duration(seconds: 8), (_) {
      if (mounted && _hasPending && !_fetching) setState(_reload);
    });
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  /// YouTube publishing needs videos.create, as on the website. While the role is not known yet the
  /// buttons stay and the server decides.
  bool get _canYouTube {
    final user = ref.read(authProvider).user;
    return user == null || user.hasPermission('videos.create');
  }

  void _openYouTube([String? assetId]) {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return;
    Navigator.of(context).push(MaterialPageRoute(
        builder: (_) =>
            YouTubePublishScreen(businessId: business.id, assetId: assetId)));
  }

  void _reload() {
    final tenant = ref.read(tenantProvider);
    final version = ++_loadVersion;
    _fetching = true;
    _future = tenant.activeBusiness == null
        ? Future.value([])
        : _repository.generatedVideos(tenant.activeBusiness!.id,
            branchId: tenant.activeBranch?.id);
    _future = _future.then((items) {
      if (version == _loadVersion) {
        _hasPending = items.any((item) =>
            const {'pending', 'queued', 'processing'}.contains(item['status']));
      }
      return items;
    }).whenComplete(() {
      if (version == _loadVersion) _fetching = false;
    });
  }

  Future<void> _refresh() async {
    setState(_reload);
    await _future;
  }

  double _ratio(Map<String, dynamic> item, int index) {
    switch ('${item['aspect_ratio']}') {
      case '9:16':
        return .62;
      case '16:9':
        return 1.58;
      default:
        return index.isEven ? .78 : 1.12;
    }
  }

  Future<_DownloadResult> _download(
    Map<String, dynamic> item, {
    bool showMessage = true,
  }) async {
    final url = '${item['video_url'] ?? ''}';
    if (url.isEmpty) {
      const result = _DownloadResult(
        success: false,
        message: 'Video is not available for download.',
      );
      if (showMessage && mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(result.message)));
      }
      return result;
    }
    final id = '${item['asset_id'] ?? DateTime.now().millisecondsSinceEpoch}'
        .replaceAll(RegExp(r'[^a-zA-Z0-9_-]'), '');
    try {
      await _downloads.invokeMethod('downloadVideo', {
        'url': url,
        'fileName': 'Dhanode-$id.mp4',
      });
      const result = _DownloadResult(
        success: true,
        message: 'Video download started. Check your Downloads folder.',
      );
      if (showMessage && mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(result.message)));
      }
      return result;
    } catch (error) {
      final result = _DownloadResult(
        success: false,
        message: error is PlatformException
            ? (error.message ?? 'Video download failed. Please try again.')
            : 'Video download failed. Please try again.',
      );
      if (showMessage && mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(result.message)));
      }
      return result;
    }
  }

  Future<void> _openPlayer(Map<String, dynamic> item) => showDialog<void>(
      context: context,
      barrierColor: Colors.black,
      builder: (_) => Dialog.fullscreen(
          backgroundColor: Colors.black,
          child: _InAppVideoPlayer(
              url: '${item['video_url']}',
              title: '${item['model_name'] ?? 'Generated video'}',
              prompt: '${item['prompt'] ?? ''}',
              credits: '${item['credits_charged'] ?? 0}',
              aspectRatio: '${item['aspect_ratio'] ?? ''}',
              resolution: '${item['resolution'] ?? ''}',
              queuedAt: '${item['queued_at'] ?? ''}',
              startedAt: '${item['started_at'] ?? ''}',
              completedAt: '${item['completed_at'] ?? ''}',
              onDownload: () => _download(item, showMessage: false))));

  Widget _videoTile(Map<String, dynamic> item, int index) {
    if (item['status'] != 'ready') {
      return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: GenerationPlaceholder(
              kind: 'Video',
              prompt: '${item['prompt'] ?? ''}',
              modelName: item['model_name']?.toString(),
              status: '${item['status'] ?? 'processing'}'));
    }
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Material(
        color: const Color(0xFF071D46),
        borderRadius: BorderRadius.circular(18),
        clipBehavior: Clip.antiAlias,
        elevation: 1,
        shadowColor: Colors.black26,
        child: InkWell(
          onTap: () => _openPlayer(item),
          child: AspectRatio(
            aspectRatio: _ratio(item, index),
            child: Stack(fit: StackFit.expand, children: [
              _VideoThumbnail(url: '${item['video_url']}'),
              if (_canYouTube)
              Positioned(
                  left: 8,
                  top: 8,
                  child: IconButton.filled(
                    tooltip: 'Post or schedule on YouTube',
                    style: IconButton.styleFrom(
                        backgroundColor: Colors.red.shade700,
                        foregroundColor: Colors.white),
                    icon: const Icon(Icons.smart_display_outlined, size: 20),
                    onPressed: () => _openYouTube('${item['asset_id']}'),
                  )),
              Positioned(
                  right: 8,
                  top: 8,
                  child: IconButton.filled(
                      tooltip: 'Download video',
                      style: IconButton.styleFrom(
                          backgroundColor: Colors.black54,
                          foregroundColor: Colors.white),
                      onPressed: () => _download(item),
                      icon: const Icon(Icons.download_rounded, size: 20))),
              Positioned(
                  left: 9,
                  bottom: 9,
                  child: DecoratedBox(
                      decoration: BoxDecoration(
                          color: Colors.black54,
                          borderRadius: BorderRadius.circular(12)),
                      child: Padding(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 8, vertical: 4),
                          child: Text(
                              item['duration_seconds'].toString() == '-1'
                                  ? 'Auto'
                                  : '${item['duration_seconds'] ?? 8}s',
                              style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700))))),
            ]),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    // Rebuild when the role changes (e.g. after switching business).
    ref.watch(authProvider.select((s) => s.user));
    return _page(context);
  }

  Widget _page(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xFFF7F7F9),
        appBar: DhanodeAuthenticatedHeader(
            title: 'Video Library',
            subtitle: 'Your generated creative video collection',
            actions: [
              if (ref.watch(tenantProvider).activeBusiness != null && _canYouTube)
                IconButton(
                    tooltip: 'Manage YouTube channel',
                    onPressed: _openYouTube,
                    icon: const Icon(Icons.smart_display_rounded,
                        color: Colors.white)),
            ],
            showScopeFilters: true,
            onScopeChanged: () => setState(_reload)),
        body: FutureBuilder<List<Map<String, dynamic>>>(
            future: _future,
            builder: (_, snapshot) {
              if (snapshot.connectionState != ConnectionState.done &&
                  !snapshot.hasData) {
                return const Center(child: CircularProgressIndicator());
              }
              final items = snapshot.data ?? [];
              if (snapshot.hasError && items.isEmpty) {
                return Center(
                    child: TextButton(
                        onPressed: () => setState(_reload),
                        child: const Text(
                            'Could not load videos. Tap to retry.')));
              }
              if (items.isEmpty) {
                return RefreshIndicator(
                    onRefresh: _refresh,
                    child: ListView(children: [
                      const SizedBox(height: 130),
                      const Icon(Icons.video_library_outlined,
                          size: 72, color: Colors.grey),
                      const SizedBox(height: 12),
                      const Text('No generated videos yet.',
                          textAlign: TextAlign.center),
                      if (ref.read(tenantProvider).activeBusiness != null && _canYouTube)
                        Center(
                          child: TextButton.icon(
                              onPressed: _openYouTube,
                              icon: const Icon(Icons.smart_display_rounded),
                              label: const Text('YouTube Publishing')),
                        ),
                    ]));
              }
              final left = <MapEntry<int, Map<String, dynamic>>>[];
              final right = <MapEntry<int, Map<String, dynamic>>>[];
              for (var index = 0; index < items.length; index++) {
                (index.isEven ? left : right)
                    .add(MapEntry(index, items[index]));
              }
              return RefreshIndicator(
                  onRefresh: _refresh,
                  child: ListView(
                      padding: const EdgeInsets.fromLTRB(10, 10, 10, 90),
                      children: [
                        Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Expanded(
                                  child: Column(
                                      children: left
                                          .map((entry) => _videoTile(
                                              entry.value, entry.key))
                                          .toList())),
                              const SizedBox(width: 10),
                              Expanded(
                                  child: Column(
                                      children: right
                                          .map((entry) => _videoTile(
                                              entry.value, entry.key))
                                          .toList())),
                            ])
                      ]));
            }),
      );
}

class _VideoThumbnail extends StatefulWidget {
  const _VideoThumbnail({required this.url});
  final String url;

  @override
  State<_VideoThumbnail> createState() => _VideoThumbnailState();
}

class _VideoThumbnailState extends State<_VideoThumbnail> {
  late final Future<Uint8List?> _thumbnail;

  @override
  void initState() {
    super.initState();
    _thumbnail = const MethodChannel('com.dhanode.ai/downloads')
        .invokeMethod<Uint8List>('videoThumbnail', {'url': widget.url});
  }

  @override
  Widget build(BuildContext context) => ColoredBox(
      color: const Color(0xFF071D46),
      child: Stack(fit: StackFit.expand, children: [
        FutureBuilder<Uint8List?>(
            future: _thumbnail,
            builder: (_, snapshot) {
              final bytes = snapshot.data;
              if (bytes != null && bytes.isNotEmpty) {
                return Image.memory(bytes,
                    fit: BoxFit.cover, gaplessPlayback: true);
              }
              if (snapshot.connectionState != ConnectionState.done) {
                return const Center(
                    child: CircularProgressIndicator(color: Colors.white));
              }
              return const Center(
                  child: Icon(Icons.videocam_outlined,
                      color: Colors.white70, size: 42));
            }),
        const Center(
            child: CircleAvatar(
                radius: 28,
                backgroundColor: Colors.white,
                child: Icon(Icons.play_arrow_rounded,
                    color: Color(0xFF0D6EFD), size: 38))),
      ]));
}

class _InAppVideoPlayer extends StatefulWidget {
  const _InAppVideoPlayer(
      {required this.url,
      required this.title,
      required this.prompt,
      required this.credits,
      required this.aspectRatio,
      required this.resolution,
      required this.queuedAt,
      required this.startedAt,
      required this.completedAt,
      required this.onDownload});
  final String url;
  final String title;
  final String prompt;
  final String credits;
  final String aspectRatio;
  final String resolution;
  final String queuedAt;
  final String startedAt;
  final String completedAt;
  final Future<_DownloadResult> Function() onDownload;
  @override
  State<_InAppVideoPlayer> createState() => _InAppVideoPlayerState();
}

class _InAppVideoPlayerState extends State<_InAppVideoPlayer> {
  late final VideoPlayerController _controller;
  Object? _error;
  Timer? _feedbackTimer;
  String? _feedbackMessage;
  OverlayFeedbackType _feedbackType = OverlayFeedbackType.info;
  bool _downloading = false;

  String _formatTimestamp(String value) {
    if (value.trim().isEmpty) return 'Not recorded';
    final parsed = DateTime.tryParse(value);
    if (parsed == null) return value;

    return DateFormat('dd MMM yyyy, hh:mm:ss a').format(parsed.toLocal());
  }

  Future<void> _copyPrompt() async {
    await Clipboard.setData(ClipboardData(text: widget.prompt));
    _showFeedback('Prompt copied.');
  }

  void _showFeedback(
    String message, {
    OverlayFeedbackType type = OverlayFeedbackType.info,
  }) {
    _feedbackTimer?.cancel();
    if (!mounted) return;
    setState(() {
      _feedbackMessage = message;
      _feedbackType = type;
    });
    _feedbackTimer = Timer(const Duration(seconds: 4), () {
      if (mounted) setState(() => _feedbackMessage = null);
    });
  }

  Future<void> _downloadFromPreview() async {
    if (_downloading) return;
    setState(() => _downloading = true);
    try {
      final result = await widget.onDownload();
      _showFeedback(
        result.message,
        type: result.success
            ? OverlayFeedbackType.success
            : OverlayFeedbackType.error,
      );
    } catch (_) {
      _showFeedback(
        'Video download failed. Please try again.',
        type: OverlayFeedbackType.error,
      );
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  Widget _timelineRow(IconData icon, String label, String timestamp) => Padding(
        padding: const EdgeInsets.only(top: 8),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(icon, color: const Color(0xFF65B5FF), size: 16),
          const SizedBox(width: 8),
          Expanded(
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                Text(label,
                    style: const TextStyle(
                        color: Colors.white60,
                        fontSize: 10,
                        fontWeight: FontWeight.w600)),
                const SizedBox(height: 1),
                Text(_formatTimestamp(timestamp),
                    style: const TextStyle(
                        color: Colors.white,
                        fontSize: 12,
                        fontWeight: FontWeight.w600)),
              ])),
        ]),
      );

  @override
  void initState() {
    super.initState();
    _controller = VideoPlayerController.networkUrl(
      Uri.parse(widget.url),
      videoPlayerOptions: VideoPlayerOptions(
        mixWithOthers: true,
        allowBackgroundPlayback: true,
      ),
    );
    _controller.initialize().then((_) {
      if (mounted) setState(() {});
      _controller.play();
    }).catchError((Object error) {
      if (mounted) setState(() => _error = error);
    });
  }

  @override
  void dispose() {
    _feedbackTimer?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => SafeArea(
        child: Column(children: [
          Row(children: [
            IconButton.filledTonal(
                onPressed: () => Navigator.pop(context),
                icon: const Icon(Icons.close)),
            const Spacer(),
            IconButton.filledTonal(
                tooltip: 'Download video',
                onPressed: _downloading ? null : _downloadFromPreview,
                icon: _downloading
                    ? const SizedBox.square(
                        dimension: 18,
                        child: CircularProgressIndicator(strokeWidth: 2))
                    : const Icon(Icons.download_rounded)),
          ]),
          if (_feedbackMessage != null)
            Padding(
              key: const ValueKey('video-preview-feedback'),
              padding: const EdgeInsets.all(12),
              child: OverlayFeedbackBanner(
                  message: _feedbackMessage!, type: _feedbackType),
            ),
          Expanded(
              child: SingleChildScrollView(
            child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (_error != null)
                    const Padding(
                        padding: EdgeInsets.all(32),
                        child: Text('Video could not be loaded.',
                            style: TextStyle(color: Colors.white)))
                  else if (!_controller.value.isInitialized)
                    const Padding(
                        padding: EdgeInsets.all(32),
                        child: Center(
                            child:
                                CircularProgressIndicator(color: Colors.white)))
                  else ...[
                    GestureDetector(
                      onTap: () => setState(() => _controller.value.isPlaying
                          ? _controller.pause()
                          : _controller.play()),
                      child: AspectRatio(
                        aspectRatio: _controller.value.aspectRatio,
                        child: Stack(alignment: Alignment.center, children: [
                          VideoPlayer(_controller),
                          if (!_controller.value.isPlaying)
                            const CircleAvatar(
                                radius: 32,
                                backgroundColor: Colors.white,
                                child: Icon(Icons.play_arrow_rounded,
                                    size: 44, color: Color(0xFF0D6EFD))),
                        ]),
                      ),
                    ),
                    VideoProgressIndicator(_controller,
                        allowScrubbing: true,
                        colors: const VideoProgressColors(
                            playedColor: Color(0xFF0D6EFD))),
                  ],
                  Padding(
                    key: const ValueKey('video-details-below-player'),
                    padding: const EdgeInsets.all(20),
                    child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(widget.title,
                              style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 18,
                                  fontWeight: FontWeight.w800)),
                          const SizedBox(height: 12),
                          Wrap(spacing: 8, runSpacing: 8, children: [
                            _detailChip('Aspect ratio', widget.aspectRatio),
                            _detailChip('Resolution', widget.resolution),
                            _detailChip(
                                'Duration',
                                _controller.value.isInitialized
                                    ? '${(_controller.value.duration.inMilliseconds / 1000).toStringAsFixed(1)}s'
                                    : 'Not loaded'),
                            _detailChip('Credits', widget.credits),
                          ]),
                          const SizedBox(height: 16),
                          Row(children: [
                            const Expanded(
                                child: Text('Prompt',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontWeight: FontWeight.w800))),
                            IconButton(
                                tooltip: 'Copy prompt',
                                onPressed:
                                    widget.prompt.isEmpty ? null : _copyPrompt,
                                icon: const Icon(Icons.copy_rounded,
                                    color: Color(0xFF8DC8FF))),
                          ]),
                          SelectableText(widget.prompt,
                              style: const TextStyle(
                                  color: Colors.white70,
                                  fontSize: 14,
                                  height: 1.5)),
                          const Divider(color: Colors.white24, height: 28),
                          const Text('Generation timeline',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w800)),
                          _timelineRow(Icons.schedule_send_rounded,
                              'Request queued', widget.queuedAt),
                          _timelineRow(Icons.movie_creation_outlined,
                              'Generation started', widget.startedAt),
                          _timelineRow(Icons.task_alt_rounded, 'Completed',
                              widget.completedAt),
                        ]),
                  ),
                ]),
          )),
        ]),
      );

  Widget _detailChip(String label, String value) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
            color: const Color(0xFF10284A),
            borderRadius: BorderRadius.circular(10)),
        child: Text('$label: ${value.isEmpty ? 'Not recorded' : value}',
            style: const TextStyle(color: Colors.white, fontSize: 12)),
      );
}
