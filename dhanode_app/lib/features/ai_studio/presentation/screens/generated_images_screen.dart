import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../../../core/widgets/overlay_feedback_banner.dart';
import '../../data/image_generation_repository.dart';
import '../providers/image_generation_jobs_provider.dart';

class GeneratedImagesScreen extends ConsumerStatefulWidget {
  const GeneratedImagesScreen({super.key});

  @override
  ConsumerState<GeneratedImagesScreen> createState() =>
      _GeneratedImagesScreenState();
}

class _GeneratedImagesScreenState extends ConsumerState<GeneratedImagesScreen> {
  static const _pageSize = 20;

  final _repository = ImageGenerationRepository();
  final _scrollController = ScrollController();
  final List<Map<String, dynamic>> _images = [];

  bool _loadingInitial = true;
  bool _loadingMore = false;
  bool _hasMore = true;
  Object? _error;
  int _nextPage = 1;
  int _total = 0;

  List<Map<String, dynamic>> _currentImages = const [];

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    Future.microtask(_reload);
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients || !_hasMore || _loadingMore) return;
    final position = _scrollController.position;
    if (position.pixels >= position.maxScrollExtent - 700) {
      _loadNextPage();
    }
  }

  Future<void> _reload() async {
    if (!mounted) return;
    setState(() {
      _images.clear();
      _currentImages = const [];
      _nextPage = 1;
      _total = 0;
      _hasMore = true;
      _error = null;
      _loadingInitial = true;
      _loadingMore = false;
    });
    await _loadNextPage(initial: true);
  }

  Future<void> _refresh() => _reload();

  Future<void> _loadNextPage({bool initial = false}) async {
    if (_loadingMore || (!_hasMore && !initial)) return;
    final tenant = ref.read(tenantProvider);
    final business = tenant.activeBusiness;
    if (business == null) {
      if (!mounted) return;
      setState(() {
        _loadingInitial = false;
        _loadingMore = false;
        _error = 'Select a business first.';
      });
      return;
    }

    if (!initial) {
      setState(() => _loadingMore = true);
    }

    try {
      final page = await _repository.generatedImagesPage(
        business.id,
        branchId: tenant.activeBranch?.id,
        page: _nextPage,
        limit: _pageSize,
      );
      if (!mounted) return;
      final existingIds = _images.map((item) => '${item['public_id']}').toSet();
      final nextItems = page.items
          .where((item) => !existingIds.contains('${item['public_id']}'))
          .toList();
      setState(() {
        _images.addAll(nextItems);
        _currentImages = List<Map<String, dynamic>>.unmodifiable(_images);
        _nextPage = page.currentPage + 1;
        _hasMore = page.hasMore;
        _total = page.total;
        _error = null;
        _loadingInitial = false;
        _loadingMore = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loadingInitial = false;
        _loadingMore = false;
      });
    }
  }

  double _ratio(Map<String, dynamic> asset, int index) {
    switch ('${asset['aspect_ratio']}') {
      case '9:16':
        return .66;
      case '16:9':
        return 1.48;
      case '1:1':
        return 1;
      default:
        return index.isEven ? .78 : 1.12;
    }
  }

  Widget _imageTile(Map<String, dynamic> asset, int index) {
    final url = (asset['thumbnail_url'] ?? asset['image_url']).toString();
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Material(
        color: const Color(0xFFE9ECF3),
        borderRadius: BorderRadius.circular(18),
        clipBehavior: Clip.antiAlias,
        elevation: 1,
        shadowColor: Colors.black26,
        child: InkWell(
          onTap: () => context.push('/ai-studio/generated-images/preview',
              extra: {'images': _currentImages, 'index': index}),
          child: AspectRatio(
            aspectRatio: _ratio(asset, index),
            child: Hero(
              tag: 'generated-image-${asset['public_id']}',
              child: CachedNetworkImage(
                imageUrl: url,
                fit: BoxFit.cover,
                placeholder: (_, __) => const ColoredBox(
                  color: Color(0xFFF0F2F7),
                  child:
                      Center(child: CircularProgressIndicator(strokeWidth: 2)),
                ),
                errorWidget: (_, __, ___) => const Center(
                    child: Icon(Icons.broken_image_outlined, size: 36)),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _runningJobTile(ImageGenerationJob job) {
    final color = job.isFailed
        ? const Color(0xFFDC2626)
        : job.isCompleted
            ? const Color(0xFF059669)
            : const Color(0xFF0D6EFD);
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: color.withValues(alpha: .18)),
        boxShadow: const [
          BoxShadow(
              color: Color(0x0F0B1739), blurRadius: 14, offset: Offset(0, 6)),
        ],
      ),
      child: Row(children: [
        CircleAvatar(
          backgroundColor: color.withValues(alpha: .1),
          child: Icon(
              job.isCompleted
                  ? Icons.check_circle_outline
                  : job.isFailed
                      ? Icons.error_outline
                      : Icons.hourglass_top_rounded,
              color: color),
        ),
        const SizedBox(width: 10),
        Expanded(
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(job.prompt.isEmpty ? 'Image generation' : job.prompt,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontWeight: FontWeight.w800)),
            const SizedBox(height: 4),
            Text('${job.modelName} • ${job.status.toUpperCase()}',
                style: const TextStyle(color: Color(0xFF64748B), fontSize: 11)),
            if (job.isRunning) ...[
              const SizedBox(height: 7),
              LinearProgressIndicator(
                value: job.progress / 100,
                minHeight: 5,
                borderRadius: BorderRadius.circular(99),
                color: color,
                backgroundColor: color.withValues(alpha: .12),
              ),
            ],
          ]),
        ),
        const SizedBox(width: 8),
        Text(job.isRunning ? '${job.progress}%' : job.status.toUpperCase(),
            style: TextStyle(
                color: color, fontWeight: FontWeight.w900, fontSize: 11)),
      ]),
    );
  }

  Widget _paginationFooter() {
    if (_loadingMore) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 18),
        child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
      );
    }
    if (_error != null && _images.isNotEmpty) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 14),
        child: Center(
          child: OutlinedButton.icon(
            onPressed: _loadNextPage,
            icon: const Icon(Icons.refresh),
            label: const Text('Load more'),
          ),
        ),
      );
    }
    if (!_hasMore && _images.isNotEmpty) {
      return Padding(
        padding: const EdgeInsets.only(top: 8, bottom: 18),
        child: Center(
          child: Text(
            _total > 0 ? 'Showing all $_total images' : 'Showing all images',
            style: const TextStyle(color: Color(0xFF64748B), fontSize: 12),
          ),
        ),
      );
    }
    return const SizedBox(height: 18);
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    final branch = tenant.activeBranch;
    final activeBusinessId = tenant.activeBusiness?.id;
    if (activeBusinessId != null) {
      Future.microtask(() => ref
          .read(imageGenerationJobsProvider.notifier)
          .loadActive(activeBusinessId));
    }
    final generationJobs = ref
        .watch(imageGenerationJobsProvider)
        .where((job) =>
            job.businessId == activeBusinessId &&
            (branch == null ||
                job.branchId == null ||
                job.branchId == branch.id) &&
            (job.isRunning || job.isFailed))
        .toList()
      ..sort((a, b) => b.createdAt.compareTo(a.createdAt));

    final left = <MapEntry<int, Map<String, dynamic>>>[];
    final right = <MapEntry<int, Map<String, dynamic>>>[];
    for (var index = 0; index < _images.length; index++) {
      (index.isEven ? left : right).add(MapEntry(index, _images[index]));
    }

    return Scaffold(
      backgroundColor: const Color(0xFFF7F7F9),
      appBar: DhanodeAuthenticatedHeader(
        title: 'Library',
        subtitle: _total > 0
            ? '$_total generated images • scroll to load more'
            : 'Your generated creative collection',
        showScopeFilters: true,
        onScopeChanged: _reload,
        actions: [
          IconButton(
              tooltip: 'Generate new image',
              onPressed: () => context.push('/ai-studio/image-generator'),
              icon: const Icon(Icons.add_circle_outline_rounded,
                  color: Colors.white)),
        ],
      ),
      body: _loadingInitial
          ? const Center(child: CircularProgressIndicator())
          : _error != null && _images.isEmpty
              ? Center(
                  child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(mainAxisSize: MainAxisSize.min, children: [
                        Text(_error.toString(), textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        FilledButton(
                            onPressed: _reload, child: const Text('Retry')),
                      ])))
              : _images.isEmpty && generationJobs.isEmpty
                  ? RefreshIndicator(
                      onRefresh: _refresh,
                      child: ListView(controller: _scrollController, children: [
                        SizedBox(
                            height: MediaQuery.sizeOf(context).height * .22),
                        const Icon(Icons.photo_library_outlined,
                            size: 72, color: Colors.grey),
                        const SizedBox(height: 12),
                        Text(
                            branch == null
                                ? 'No generated images yet'
                                : 'No generated images for ${branch.name}',
                            textAlign: TextAlign.center,
                            style: Theme.of(context).textTheme.titleMedium),
                        const SizedBox(height: 12),
                        Center(
                            child: FilledButton.icon(
                                onPressed: () =>
                                    context.push('/ai-studio/image-generator'),
                                icon: const Icon(Icons.auto_awesome),
                                label: const Text('Generate Image'))),
                      ]))
                  : RefreshIndicator(
                      onRefresh: _refresh,
                      child: ListView(
                        controller: _scrollController,
                        padding: const EdgeInsets.fromLTRB(10, 10, 10, 90),
                        children: [
                          if (generationJobs.isNotEmpty) ...[
                            Padding(
                              padding: const EdgeInsets.only(bottom: 8),
                              child: Text(
                                '${generationJobs.length} generation${generationJobs.length == 1 ? '' : 's'} in progress',
                                style: const TextStyle(
                                    fontWeight: FontWeight.w900),
                              ),
                            ),
                            ...generationJobs.map(_runningJobTile),
                            const SizedBox(height: 8),
                          ],
                          if (_images.isNotEmpty)
                            Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Expanded(
                                      child: Column(
                                          children: left
                                              .map((entry) => _imageTile(
                                                  entry.value, entry.key))
                                              .toList())),
                                  const SizedBox(width: 10),
                                  Expanded(
                                      child: Column(
                                          children: right
                                              .map((entry) => _imageTile(
                                                  entry.value, entry.key))
                                              .toList())),
                                ]),
                          _paginationFooter(),
                        ],
                      ),
                    ),
    );
  }
}

class GeneratedImagePreviewScreen extends StatefulWidget {
  final List<Map<String, dynamic>> assets;
  final int initialIndex;
  const GeneratedImagePreviewScreen({
    super.key,
    required this.assets,
    this.initialIndex = 0,
  });

  @override
  State<GeneratedImagePreviewScreen> createState() =>
      _GeneratedImagePreviewScreenState();
}

class _GeneratedImagePreviewScreenState
    extends State<GeneratedImagePreviewScreen> {
  static const _downloads = MethodChannel('com.dhanode.ai/downloads');
  late final PageController _controller;
  late int _index;
  bool _downloading = false;
  Timer? _feedbackTimer;
  String? _feedbackMessage;
  OverlayFeedbackType _feedbackType = OverlayFeedbackType.info;

  @override
  void initState() {
    super.initState();
    _index = widget.assets.isEmpty
        ? 0
        : widget.initialIndex.clamp(0, widget.assets.length - 1).toInt();
    _controller = PageController(initialPage: _index);
  }

  @override
  void dispose() {
    _feedbackTimer?.cancel();
    _controller.dispose();
    super.dispose();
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

  Future<void> _download() async {
    if (_downloading) return;
    final asset = widget.assets[_index];
    setState(() => _downloading = true);
    try {
      await _downloads.invokeMethod('downloadImage', {
        'url': asset['image_url']?.toString(),
        'fileName':
            'dhanode-${asset['public_id'] ?? DateTime.now().millisecondsSinceEpoch}.${asset['mime_type'] == 'image/jpeg' ? 'jpg' : 'png'}',
        'mimeType': asset['mime_type']?.toString() ?? 'image/png',
      });
      _showFeedback(
        'Image download started. Check your Downloads folder.',
        type: OverlayFeedbackType.success,
      );
    } on PlatformException catch (error) {
      _showFeedback(
        error.message ?? 'Image download failed. Please try again.',
        type: OverlayFeedbackType.error,
      );
    } catch (_) {
      _showFeedback(
        'Image download failed. Please try again.',
        type: OverlayFeedbackType.error,
      );
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (widget.assets.isEmpty) {
      return const Scaffold(body: Center(child: Text('Image unavailable.')));
    }
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        foregroundColor: Colors.white,
        backgroundColor: Colors.black,
        iconTheme: const IconThemeData(color: Colors.white),
        actionsIconTheme: const IconThemeData(color: Colors.white),
        title: Text('Image ${_index + 1} of ${widget.assets.length}'),
        actions: [
          IconButton(
            tooltip: 'Download image',
            onPressed: _downloading ? null : _download,
            icon: _downloading
                ? const SizedBox.square(
                    dimension: 20,
                    child: CircularProgressIndicator(
                        strokeWidth: 2, color: Colors.white),
                  )
                : const Icon(Icons.download_rounded),
          ),
        ],
      ),
      body: Stack(children: [
        PageView.builder(
          physics: const NeverScrollableScrollPhysics(),
          controller: _controller,
          itemCount: widget.assets.length,
          onPageChanged: (value) => setState(() => _index = value),
          itemBuilder: (context, index) {
            final asset = widget.assets[index];
            final url = asset['image_url'].toString();
            return Column(children: [
              Expanded(
                child: Stack(
                  alignment: Alignment.center,
                  fit: StackFit.expand,
                  children: [
                    InteractiveViewer(
                      key: ValueKey('image-zoom-$index'),
                      panAxis: PanAxis.free,
                      minScale: 1,
                      maxScale: 5,
                      child: Center(
                        child: CachedNetworkImage(
                          imageUrl: url,
                          fit: BoxFit.contain,
                          placeholder: (_, __) =>
                              const CircularProgressIndicator(
                                  color: Colors.white),
                          errorWidget: (_, __, ___) => const Text(
                            'Image preview could not be loaded.',
                            style: TextStyle(color: Colors.white),
                          ),
                        ),
                      ),
                    ),
                    if (index > 0)
                      Positioned(
                          left: 12,
                          child: IconButton.filled(
                            tooltip: 'Previous image',
                            style: IconButton.styleFrom(
                                backgroundColor: Colors.black54,
                                foregroundColor: Colors.white),
                            onPressed: () => _controller.jumpToPage(index - 1),
                            icon: const Icon(Icons.chevron_left, size: 32),
                          )),
                    if (index < widget.assets.length - 1)
                      Positioned(
                          right: 12,
                          child: IconButton.filled(
                            tooltip: 'Next image',
                            style: IconButton.styleFrom(
                                backgroundColor: Colors.black54,
                                foregroundColor: Colors.white),
                            onPressed: () => _controller.jumpToPage(index + 1),
                            icon: const Icon(Icons.chevron_right, size: 32),
                          )),
                  ],
                ),
              ),
              Container(
                width: double.infinity,
                constraints: BoxConstraints(
                  maxHeight: MediaQuery.sizeOf(context).height * .32,
                ),
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
                color: Colors.black87,
                child: SafeArea(
                  top: false,
                  child: SingleChildScrollView(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          (asset['title'] ?? 'Generated image').toString(),
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 17,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Wrap(spacing: 8, runSpacing: 6, children: [
                          _detailChip(Icons.memory_rounded,
                              asset['model_name'] ?? 'Model unavailable'),
                          _detailChip(Icons.toll_rounded,
                              '${asset['credits_charged'] ?? 0} credits'),
                          _detailChip(Icons.aspect_ratio_rounded,
                              asset['aspect_ratio'] ?? 'Ratio unavailable'),
                        ]),
                        if ((asset['prompt'] ?? '')
                            .toString()
                            .trim()
                            .isNotEmpty) ...[
                          const SizedBox(height: 10),
                          Row(children: [
                            const Expanded(
                                child: Text('Prompt',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontWeight: FontWeight.w600))),
                            IconButton(
                              tooltip: 'Copy prompt',
                              color: Colors.white,
                              onPressed: () async {
                                await Clipboard.setData(ClipboardData(
                                    text: asset['prompt'].toString()));
                                _showFeedback('Prompt copied.');
                              },
                              icon: const Icon(Icons.copy_rounded, size: 18),
                            ),
                          ]),
                          const SizedBox(height: 4),
                          SelectableText(asset['prompt'].toString(),
                              style: const TextStyle(
                                  color: Colors.white70, height: 1.35)),
                        ],
                      ],
                    ),
                  ),
                ),
              ),
            ]);
          },
        ),
        if (_feedbackMessage != null)
          Positioned(
            key: const ValueKey('image-preview-feedback'),
            top: 12,
            left: 16,
            right: 16,
            child: SafeArea(
              bottom: false,
              child: OverlayFeedbackBanner(
                message: _feedbackMessage!,
                type: _feedbackType,
              ),
            ),
          ),
      ]),
    );
  }

  Widget _detailChip(IconData icon, Object value) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 6),
        decoration: BoxDecoration(
          color: Colors.white12,
          borderRadius: BorderRadius.circular(20),
        ),
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          Icon(icon, color: Colors.white70, size: 15),
          const SizedBox(width: 5),
          Text(value.toString(),
              style: const TextStyle(color: Colors.white70, fontSize: 12)),
        ]),
      );
}
