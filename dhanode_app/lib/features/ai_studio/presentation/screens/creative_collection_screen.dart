import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:video_player/video_player.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/image_generation_repository.dart';

class CreativeCollectionScreen extends ConsumerStatefulWidget {
  const CreativeCollectionScreen({super.key, this.initialType = 'image'});
  final String initialType;

  @override
  ConsumerState<CreativeCollectionScreen> createState() =>
      _CreativeCollectionScreenState();
}

class _CreativeCollectionScreenState
    extends ConsumerState<CreativeCollectionScreen> {
  final _repository = ImageGenerationRepository();
  late String _type;
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _type = widget.initialType == 'video' ? 'video' : 'image';
    _reload();
  }

  void _reload() {
    final tenant = ref.read(tenantProvider);
    _future = tenant.activeBusiness == null
        ? Future.value([])
        : _repository.creativeCollection(tenant.activeBusiness!.id,
            mediaType: _type, branchId: tenant.activeBranch?.id);
  }

  Future<void> _refresh() async {
    setState(_reload);
    await _future;
  }

  void _changeType(String type) {
    if (_type == type) return;
    setState(() {
      _type = type;
      _reload();
    });
  }

  double _ratio(Map<String, dynamic> item, int index) {
    return switch ('${item['aspect_ratio']}') {
      '9:16' => .62,
      '16:9' => 1.55,
      _ => index.isEven ? .82 : 1.08,
    };
  }

  void _use(Map<String, dynamic> item) {
    final route = _type == 'image'
        ? '/ai-studio/image-gen'
        : '/ai-studio/video-generator';
    context.push(route, extra: {
      'prompt': item['adaptive_prompt'],
      'aspect_ratio': item['aspect_ratio'],
    });
  }

  Future<void> _showDetails(Map<String, dynamic> item) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (sheetContext) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: .82,
        maxChildSize: .94,
        builder: (_, controller) => ListView(
          controller: controller,
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 32),
          children: [
            Center(
                child: Container(
                    width: 42,
                    height: 4,
                    decoration: BoxDecoration(
                        color: Colors.black12,
                        borderRadius: BorderRadius.circular(4)))),
            const SizedBox(height: 14),
            ClipRRect(
              borderRadius: BorderRadius.circular(18),
              child: _type == 'image'
                  ? CachedNetworkImage(
                      imageUrl: '${item['media_url']}', fit: BoxFit.cover)
                  : _CollectionVideo(url: '${item['media_url']}'),
            ),
            const SizedBox(height: 14),
            Text('${item['title']}',
                style:
                    const TextStyle(fontSize: 20, fontWeight: FontWeight.w900)),
            if ('${item['description'] ?? ''}'.trim().isNotEmpty) ...[
              const SizedBox(height: 5),
              Text('${item['description']}',
                  style: const TextStyle(color: Color(0xFF64748B))),
            ],
            const SizedBox(height: 16),
            _PromptBlock(
                label: 'Original generation prompt',
                value: '${item['original_prompt']}'),
            const SizedBox(height: 12),
            _PromptBlock(
                label: 'Prompt adapted for your business',
                value: '${item['adaptive_prompt']}',
                highlighted: true),
            const SizedBox(height: 16),
            FilledButton.icon(
              style: FilledButton.styleFrom(
                  minimumSize: const Size.fromHeight(52),
                  backgroundColor: const Color(0xFF0D6EFD)),
              onPressed: () {
                Navigator.pop(sheetContext);
                _use(item);
              },
              icon: const Icon(Icons.auto_awesome_rounded),
              label: Text(_type == 'image'
                  ? 'Use this image prompt'
                  : 'Use this video prompt'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _adminUpload() async {
    final title = TextEditingController();
    final description = TextEditingController();
    final original = TextEditingController();
    final adaptive = TextEditingController();
    String ratio = _type == 'image' ? '1:1' : '16:9';
    XFile? media;
    XFile? thumbnail;
    final picker = ImagePicker();
    final save = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(builder: (_, setDialog) {
        Future<void> pickMedia() async {
          final selected = _type == 'image'
              ? await picker.pickImage(source: ImageSource.gallery)
              : await picker.pickVideo(source: ImageSource.gallery);
          if (selected != null) setDialog(() => media = selected);
        }

        Future<void> pickThumbnail() async {
          final selected = await picker.pickImage(source: ImageSource.gallery);
          if (selected != null) setDialog(() => thumbnail = selected);
        }

        return AlertDialog(
          title:
              Text('Upload ${_type == 'image' ? 'image' : 'video'} template'),
          content: SizedBox(
            width: 520,
            child: SingleChildScrollView(
              child: Column(children: [
                OutlinedButton.icon(
                    onPressed: pickMedia,
                    icon: const Icon(Icons.upload_file),
                    label: Text(media?.name ?? 'Choose media *')),
                if (_type == 'video')
                  OutlinedButton.icon(
                      onPressed: pickThumbnail,
                      icon: const Icon(Icons.image_outlined),
                      label: Text(thumbnail?.name ?? 'Choose thumbnail')),
                TextField(
                    controller: title,
                    decoration: const InputDecoration(labelText: 'Title *')),
                TextField(
                    controller: description,
                    decoration:
                        const InputDecoration(labelText: 'Description')),
                TextField(
                    controller: original,
                    maxLines: 4,
                    decoration: const InputDecoration(
                        labelText: 'Original generation prompt *')),
                TextField(
                    controller: adaptive,
                    maxLines: 5,
                    decoration: const InputDecoration(
                        labelText: 'User-adaptive prompt *',
                        helperText:
                            'Use {{business_name}}, {{business_description}}, {{branch_name}}, {{currency}}')),
                DropdownButtonFormField<String>(
                    initialValue: ratio,
                    decoration:
                        const InputDecoration(labelText: 'Aspect ratio'),
                    items: (_type == 'image'
                            ? const ['1:1', '16:9', '9:16']
                            : const ['16:9', '9:16'])
                        .map((value) =>
                            DropdownMenuItem(value: value, child: Text(value)))
                        .toList(),
                    onChanged: (value) => ratio = value ?? ratio),
              ]),
            ),
          ),
          actions: [
            TextButton(
                onPressed: () => Navigator.pop(dialogContext, false),
                child: const Text('Cancel')),
            FilledButton(
                onPressed: () => Navigator.pop(dialogContext, true),
                child: const Text('Publish')),
          ],
        );
      }),
    );
    if (save != true) return;
    if (media == null ||
        title.text.trim().isEmpty ||
        original.text.trim().isEmpty ||
        adaptive.text.trim().isEmpty) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Complete all required fields.')));
      }
      return;
    }
    try {
      await _repository.uploadCreativeCollection(
          mediaType: _type,
          title: title.text.trim(),
          description: description.text.trim(),
          mediaPath: media!.path,
          thumbnailPath: thumbnail?.path,
          originalPrompt: original.text.trim(),
          adaptivePromptTemplate: adaptive.text.trim(),
          aspectRatio: ratio);
      if (mounted) await _refresh();
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final role = ref.watch(authProvider).user?.role?.toLowerCase();
    final isAdmin = role == 'super_admin' || role == 'platform_admin';
    return Scaffold(
      backgroundColor: const Color(0xFFF7F8FB),
      appBar: DhanodeAuthenticatedHeader(
          title: 'Creative Collections',
          subtitle: 'Premium reusable campaign inspiration',
          showScopeFilters: true,
          onScopeChanged: () => setState(_reload),
          actions: [
            if (isAdmin)
              IconButton(
                  tooltip: 'Upload collection item',
                  onPressed: _adminUpload,
                  icon: const Icon(Icons.cloud_upload_outlined,
                      color: Colors.white))
          ]),
      body: Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(12, 12, 12, 4),
          child: SegmentedButton<String>(
            segments: const [
              ButtonSegment(
                  value: 'image',
                  icon: Icon(Icons.collections_outlined),
                  label: Text('Image Collection')),
              ButtonSegment(
                  value: 'video',
                  icon: Icon(Icons.video_collection_outlined),
                  label: Text('Video Collection')),
            ],
            selected: {_type},
            onSelectionChanged: (value) => _changeType(value.first),
          ),
        ),
        Expanded(
          child: FutureBuilder<List<Map<String, dynamic>>>(
            future: _future,
            builder: (_, snapshot) {
              if (snapshot.connectionState != ConnectionState.done) {
                return const Center(child: CircularProgressIndicator());
              }
              if (snapshot.hasError) {
                return Center(child: Text(snapshot.error.toString()));
              }
              final items = snapshot.data ?? const [];
              if (items.isEmpty) {
                return RefreshIndicator(
                    onRefresh: _refresh,
                    child: ListView(children: [
                      const SizedBox(height: 170),
                      Icon(
                          _type == 'image'
                              ? Icons.collections_outlined
                              : Icons.video_collection_outlined,
                          size: 70,
                          color: Colors.grey),
                      const SizedBox(height: 12),
                      Text('No ${_type} collection items published yet.',
                          textAlign: TextAlign.center),
                    ]));
              }
              final left = <MapEntry<int, Map<String, dynamic>>>[];
              final right = <MapEntry<int, Map<String, dynamic>>>[];
              for (var index = 0; index < items.length; index++) {
                (index.isEven ? left : right)
                    .add(MapEntry(index, items[index]));
              }
              Widget column(List<MapEntry<int, Map<String, dynamic>>> data) =>
                  Column(
                      children: data.map((entry) {
                    final item = entry.value;
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: Material(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(18),
                        clipBehavior: Clip.antiAlias,
                        elevation: 1,
                        child: InkWell(
                          onTap: () => _showDetails(item),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              AspectRatio(
                                aspectRatio: _ratio(item, entry.key),
                                child: Stack(fit: StackFit.expand, children: [
                                  CachedNetworkImage(
                                      imageUrl: '${item['thumbnail_url']}',
                                      fit: BoxFit.cover,
                                      errorWidget: (_, __, ___) => ColoredBox(
                                          color: const Color(0xFF071D46),
                                          child: Icon(
                                              _type == 'image'
                                                  ? Icons.broken_image_outlined
                                                  : Icons
                                                      .play_circle_fill_rounded,
                                              color: Colors.white,
                                              size: 42))),
                                  if (_type == 'video')
                                    const Center(
                                        child: CircleAvatar(
                                            backgroundColor: Colors.white,
                                            child: Icon(
                                                Icons.play_arrow_rounded,
                                                color: Color(0xFF0D6EFD)))),
                                ]),
                              ),
                              Padding(
                                padding: const EdgeInsets.all(9),
                                child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text('${item['title']}',
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                              fontSize: 12.5,
                                              fontWeight: FontWeight.w800)),
                                      const SizedBox(height: 6),
                                      SizedBox(
                                        width: double.infinity,
                                        child: FilledButton(
                                          style: FilledButton.styleFrom(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                      horizontal: 8,
                                                      vertical: 7),
                                              textStyle: const TextStyle(
                                                  fontSize: 10.5)),
                                          onPressed: () => _use(item),
                                          child: const Text('Use this prompt'),
                                        ),
                                      ),
                                    ]),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  }).toList());
              return RefreshIndicator(
                onRefresh: _refresh,
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(10, 8, 10, 90),
                  children: [
                    Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(child: column(left)),
                          const SizedBox(width: 10),
                          Expanded(child: column(right)),
                        ]),
                  ],
                ),
              );
            },
          ),
        ),
      ]),
    );
  }
}

class _PromptBlock extends StatelessWidget {
  const _PromptBlock(
      {required this.label, required this.value, this.highlighted = false});
  final String label;
  final String value;
  final bool highlighted;

  @override
  Widget build(BuildContext context) => Container(
        width: double.infinity,
        padding: const EdgeInsets.all(13),
        decoration: BoxDecoration(
            color: highlighted
                ? const Color(0xFF0D6EFD).withValues(alpha: .07)
                : const Color(0xFFF1F5F9),
            borderRadius: BorderRadius.circular(14),
            border: highlighted
                ? Border.all(
                    color: const Color(0xFF0D6EFD).withValues(alpha: .25))
                : null),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(label,
              style: TextStyle(
                  color: highlighted
                      ? const Color(0xFF0D6EFD)
                      : const Color(0xFF475569),
                  fontSize: 11,
                  fontWeight: FontWeight.w800)),
          const SizedBox(height: 7),
          SelectableText(value,
              style: const TextStyle(fontSize: 12.5, height: 1.4)),
        ]),
      );
}

class _CollectionVideo extends StatefulWidget {
  const _CollectionVideo({required this.url});
  final String url;
  @override
  State<_CollectionVideo> createState() => _CollectionVideoState();
}

class _CollectionVideoState extends State<_CollectionVideo> {
  late final VideoPlayerController _controller;
  @override
  void initState() {
    super.initState();
    _controller = VideoPlayerController.networkUrl(Uri.parse(widget.url));
    _controller.initialize().then((_) {
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Container(
      color: const Color(0xFF071D46),
      constraints: const BoxConstraints(minHeight: 220),
      child: !_controller.value.isInitialized
          ? const Center(child: CircularProgressIndicator(color: Colors.white))
          : GestureDetector(
              onTap: () => setState(() => _controller.value.isPlaying
                  ? _controller.pause()
                  : _controller.play()),
              child: AspectRatio(
                  aspectRatio: _controller.value.aspectRatio,
                  child: Stack(alignment: Alignment.center, children: [
                    VideoPlayer(_controller),
                    if (!_controller.value.isPlaying)
                      const CircleAvatar(
                          radius: 27,
                          backgroundColor: Colors.white,
                          child: Icon(Icons.play_arrow_rounded,
                              size: 38, color: Color(0xFF0D6EFD))),
                  ]))));
}
