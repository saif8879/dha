import 'package:flutter/material.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:video_player/video_player.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/network/api_client.dart';
import '../../../../core/tenant/tenant_notifier.dart';

class BrandAmbassadorScreen extends ConsumerStatefulWidget {
  const BrandAmbassadorScreen({super.key});
  @override
  ConsumerState<BrandAmbassadorScreen> createState() =>
      _BrandAmbassadorScreenState();
}

class _BrandAmbassadorScreenState extends ConsumerState<BrandAmbassadorScreen> {
  final _api = ApiClient();
  final _search = TextEditingController();
  List<Map<String, dynamic>> _items = [];
  bool _loading = true;
  String _filter = 'available';
  String? _purchasingId;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      if (mounted) setState(() => _loading = false);
      return;
    }
    try {
      final response = await _api.get<List<Map<String, dynamic>>>(
          '/businesses/${business.id}/brand-ambassadors',
          fromJson: (json) => (json as List)
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList());
      if (mounted) {
        setState(() {
          _items = response.data ?? [];
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() => _loading = false);
        _message(error.toString());
      }
    }
  }

  List<Map<String, dynamic>> get _visibleItems {
    final query = _search.text.trim().toLowerCase();
    return _items.where((item) {
      final owned = item['owned'] == true;
      if (_filter == 'owned' && !owned) return false;
      if (_filter == 'available' && (owned || item['available'] != true)) {
        return false;
      }
      if (query.isEmpty) return true;
      return ['name', 'tagline', 'industry', 'description']
          .map((key) => '${item[key] ?? ''}'.toLowerCase())
          .any((value) => value.contains(query));
    }).toList();
  }

  Future<void> _purchase(Map<String, dynamic> item) async {
    final exclusive = item['is_exclusive'] == true;
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      _message('Select a business before purchasing an ambassador.');
      return;
    }
    final purchased = await showDialog<bool>(
        context: context,
        barrierDismissible: false,
        builder: (_) => _AmbassadorPurchaseDialog(
              ambassadorName: '${item['name']}',
              description:
                  'This ${exclusive ? 'exclusive ' : ''}ambassador costs ${item['monthly_credits']} credits per month. Credits will be deducted from ${business.name}.',
              onPurchase: () async {
                if (mounted) {
                  setState(() => _purchasingId = '${item['id']}');
                }
                try {
                  await _api.post<Map<String, dynamic>>(
                      '/businesses/${business.id}/brand-ambassadors/${item['id']}/purchase',
                      data: {},
                      idempotencyKey: 'ambassador-${item['id']}',
                      fromJson: (json) =>
                          Map<String, dynamic>.from(json as Map));
                } finally {
                  if (mounted) setState(() => _purchasingId = null);
                }
              },
            ));
    if (purchased == true && mounted) {
      Navigator.of(context).pop();
      await _load();
    }
  }

  Future<void> _setExclusive(Map<String, dynamic> item, bool value) async {
    try {
      await _api.put<Map<String, dynamic>>(
          '/admin/brand-ambassadors/${item['id']}',
          data: {'is_exclusive': value},
          fromJson: (json) => Map<String, dynamic>.from(json as Map));
      if (mounted) Navigator.of(context).pop();
      _message(value ? 'Star ambassador enabled.' : 'Star ambassador removed.');
      await _load();
    } catch (error) {
      _message(error.toString());
    }
  }

  void _showDetails(Map<String, dynamic> item) {
    final owned = item['owned'] == true;
    final exclusive = item['is_exclusive'] == true;
    final role = ref.read(authProvider).user?.role;
    final admin = role == 'super_admin' || role == 'platform_admin';
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(28))),
      builder: (sheetContext) => DraggableScrollableSheet(
          expand: false,
          initialChildSize: .88,
          minChildSize: .65,
          maxChildSize: .96,
          builder: (_, controller) => ListView(
                  controller: controller,
                  padding: const EdgeInsets.fromLTRB(20, 8, 20, 28),
                  children: [
                    Center(
                        child: Container(
                            width: 44,
                            height: 4,
                            decoration: BoxDecoration(
                                color: Colors.grey.shade300,
                                borderRadius: BorderRadius.circular(4)))),
                    const SizedBox(height: 16),
                    Stack(children: [
                      Hero(
                          tag: 'ambassador-${item['id']}',
                          child: ClipRRect(
                              borderRadius: BorderRadius.circular(22),
                              child: AspectRatio(
                                  aspectRatio: .82,
                                  child: CachedNetworkImage(
                                      imageUrl: '${item['image_url']}',
                                      fit: BoxFit.contain,
                                      errorWidget: (_, __, ___) =>
                                          const ColoredBox(
                                              color: Color(0xFFEFF3F8),
                                              child: Icon(Icons.person,
                                                  size: 100)))))),
                      Positioned(
                          right: 12,
                          bottom: 12,
                          child: FilledButton.tonalIcon(
                              onPressed: () => _zoom(item),
                              icon: const Icon(Icons.zoom_in),
                              label: const Text('Zoom'))),
                      if (owned)
                        Positioned(
                            left: 12,
                            top: 12,
                            child: _badge('OWNED', Colors.green))
                      else if (exclusive)
                        const Positioned(
                            left: 12,
                            top: 12,
                            child: CircleAvatar(
                                radius: 18,
                                backgroundColor: Color(0xFFFFB800),
                                child: Icon(Icons.star_rounded,
                                    color: Colors.white, size: 22))),
                    ]),
                    const SizedBox(height: 18),
                    Text('${item['name']}',
                        style: Theme.of(context)
                            .textTheme
                            .headlineSmall
                            ?.copyWith(fontWeight: FontWeight.w900)),
                    if ('${item['tagline'] ?? item['industry'] ?? ''}'
                        .trim()
                        .isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text('${item['tagline'] ?? item['industry']}',
                          style: TextStyle(color: Colors.grey.shade600)),
                    ],
                    if ('${item['description'] ?? ''}'.trim().isNotEmpty) ...[
                      const SizedBox(height: 14),
                      Text('${item['description']}',
                          style: const TextStyle(height: 1.45))
                    ],
                    const SizedBox(height: 18),
                    Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                            color: const Color(0xFFEEF5FF),
                            borderRadius: BorderRadius.circular(16)),
                        child: Row(children: [
                          const CircleAvatar(
                              backgroundColor: Color(0xFF0D6EFD),
                              child: Icon(Icons.workspace_premium,
                                  color: Colors.white)),
                          const SizedBox(width: 12),
                          Expanded(
                              child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                const Text('Monthly license',
                                    style: TextStyle(color: Color(0xFF64748B))),
                                Text(
                                    '${item['monthly_credits']} credits / month',
                                    style: const TextStyle(
                                        fontSize: 18,
                                        fontWeight: FontWeight.w900,
                                        color: Color(0xFF0D6EFD)))
                              ])),
                        ])),
                    const SizedBox(height: 12),
                    Row(children: [
                      Icon(
                          exclusive
                              ? Icons.star_rounded
                              : Icons.groups_outlined,
                          size: 18,
                          color: exclusive ? const Color(0xFFFFB800) : null),
                      const SizedBox(width: 8),
                      Expanded(
                          child: Text(exclusive
                              ? 'Star ambassador: available to one business only.'
                              : 'Available for multiple businesses.'))
                    ]),
                    if (admin) ...[
                      const SizedBox(height: 10),
                      OutlinedButton.icon(
                          onPressed: () => _setExclusive(item, !exclusive),
                          icon: Icon(exclusive
                              ? Icons.star_outline_rounded
                              : Icons.star_rounded),
                          label: Text(exclusive
                              ? 'Remove Star status'
                              : 'Mark as Star ambassador')),
                    ],
                    const SizedBox(height: 20),
                    OutlinedButton.icon(
                        onPressed: () => _zoom(item),
                        icon: const Icon(Icons.fullscreen),
                        label: const Text('Open full-screen preview')),
                    if ('${item['video_url'] ?? ''}'.isNotEmpty) ...[
                      const SizedBox(height: 10),
                      FilledButton.tonalIcon(
                          onPressed: () => _playVideo(item),
                          icon: const Icon(Icons.play_circle_outline_rounded),
                          label: const Text('Watch ambassador video')),
                    ],
                    const SizedBox(height: 10),
                    SizedBox(
                        height: 52,
                        child: FilledButton.icon(
                          onPressed: owned ||
                                  item['available'] != true ||
                                  _purchasingId != null
                              ? null
                              : () => _purchase(item),
                          icon: _purchasingId == '${item['id']}'
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child:
                                      CircularProgressIndicator(strokeWidth: 2))
                              : Icon(owned
                                  ? Icons.check_circle
                                  : Icons.shopping_bag_outlined),
                          label: Text(
                              owned ? 'Already owned' : 'Continue to purchase'),
                        )),
                  ])),
    );
  }

  void _playVideo(Map<String, dynamic> item) => showDialog<void>(
      context: context,
      barrierColor: Colors.black,
      builder: (_) => Dialog.fullscreen(
          backgroundColor: Colors.black,
          child: _AmbassadorVideoPlayer(
              url: '${item['video_url']}', title: '${item['name']}')));

  void _zoom(Map<String, dynamic> item) => showDialog<void>(
      context: context,
      barrierColor: Colors.black,
      builder: (context) => Dialog.fullscreen(
          backgroundColor: Colors.black,
          child: SafeArea(
              child: Stack(children: [
            Center(
                child: InteractiveViewer(
                    minScale: .8,
                    maxScale: 5,
                    child: CachedNetworkImage(
                        imageUrl: '${item['image_url']}',
                        fit: BoxFit.contain))),
            Positioned(
                top: 8,
                left: 8,
                child: IconButton.filledTonal(
                    onPressed: () => Navigator.pop(context),
                    icon: const Icon(Icons.close))),
            Positioned(
                bottom: 20,
                left: 20,
                right: 20,
                child: Text('${item['name']} • pinch to zoom',
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                        color: Colors.white, fontWeight: FontWeight.bold))),
          ]))));

  Widget _badge(String text, Color color) => Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration:
          BoxDecoration(color: color, borderRadius: BorderRadius.circular(20)),
      child: Text(text,
          style: const TextStyle(
              color: Colors.white, fontSize: 11, fontWeight: FontWeight.w900)));
  void _message(String text) =>
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));

  @override
  Widget build(BuildContext context) {
    final role = ref.watch(authProvider).user?.role;
    final admin = role == 'super_admin' || role == 'platform_admin';
    final visible = _visibleItems;
    return Scaffold(
      appBar: DhanodeAuthenticatedHeader(title: 'Brand Ambassadors', actions: [
        IconButton(
            onPressed: _load,
            icon: const Icon(Icons.refresh, color: Colors.white70))
      ]),
      floatingActionButton: admin
          ? FloatingActionButton.extended(
              onPressed: _add,
              icon: const Icon(Icons.add),
              label: const Text('Add'))
          : null,
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _load,
              child: CustomScrollView(slivers: [
                SliverToBoxAdapter(
                    child: Container(
                        margin: const EdgeInsets.all(16),
                        padding: const EdgeInsets.all(18),
                        decoration: BoxDecoration(
                            gradient: const LinearGradient(
                                colors: [Color(0xFF172554), Color(0xFF7C3AED)]),
                            borderRadius: BorderRadius.circular(22)),
                        child: const Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Exclusive digital talent',
                                  style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 21,
                                      fontWeight: FontWeight.w900)),
                              SizedBox(height: 6),
                              Text(
                                  'Explore digital talent, view complete profiles and choose the right identity for your business.',
                                  style: TextStyle(
                                      color: Colors.white70, height: 1.35))
                            ]))),
                SliverToBoxAdapter(
                    child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        child: Column(children: [
                          TextField(
                              controller: _search,
                              onChanged: (_) => setState(() {}),
                              decoration: InputDecoration(
                                  hintText: 'Search ambassadors',
                                  prefixIcon: const Icon(Icons.search),
                                  border: OutlineInputBorder(
                                      borderRadius:
                                          BorderRadius.circular(14)))),
                          const SizedBox(height: 10),
                          Row(
                              children: ['available', 'owned']
                                  .map((value) => Padding(
                                      padding: const EdgeInsets.only(right: 8),
                                      child: ChoiceChip(
                                          label: Text(value == 'available'
                                              ? 'Purchase'
                                              : 'Owned'),
                                          selected: _filter == value,
                                          onSelected: (_) =>
                                              setState(() => _filter = value))))
                                  .toList()),
                          const SizedBox(height: 14),
                        ]))),
                if (visible.isEmpty)
                  const SliverFillRemaining(
                      hasScrollBody: false,
                      child:
                          Center(child: Text('No matching ambassadors found.')))
                else
                  SliverPadding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 90),
                      sliver: SliverGrid.builder(
                        gridDelegate:
                            const SliverGridDelegateWithFixedCrossAxisCount(
                                crossAxisCount: 2,
                                crossAxisSpacing: 12,
                                mainAxisSpacing: 12,
                                childAspectRatio: .58),
                        itemCount: visible.length,
                        itemBuilder: (_, index) {
                          final item = visible[index];
                          final owned = item['owned'] == true;
                          return Card(
                              clipBehavior: Clip.antiAlias,
                              elevation: 4,
                              shadowColor: const Color(0x337C3AED),
                              surfaceTintColor: const Color(0xFFF5F3FF),
                              shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(20)),
                              child: InkWell(
                                  onTap: () => _showDetails(item),
                                  child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.stretch,
                                      children: [
                                        Expanded(
                                            child: Stack(
                                                fit: StackFit.expand,
                                                children: [
                                              ColoredBox(
                                                  color:
                                                      const Color(0xFFF4F1FF),
                                                  child: Hero(
                                                      tag:
                                                          'ambassador-${item['id']}',
                                                      child: CachedNetworkImage(
                                                          imageUrl:
                                                              '${item['image_url']}',
                                                          fit: BoxFit.contain,
                                                          alignment: Alignment
                                                              .bottomCenter,
                                                          errorWidget: (_, __,
                                                                  ___) =>
                                                              const Icon(
                                                                  Icons.person,
                                                                  size: 72)))),
                                              if (owned)
                                                Positioned(
                                                    top: 8,
                                                    left: 8,
                                                    child: _badge(
                                                        'OWNED', Colors.green))
                                              else if (item['is_exclusive'] ==
                                                  true)
                                                const Positioned(
                                                    top: 8,
                                                    left: 8,
                                                    child: CircleAvatar(
                                                        radius: 16,
                                                        backgroundColor:
                                                            Color(0xFFFFB800),
                                                        child: Icon(
                                                            Icons.star_rounded,
                                                            color: Colors.white,
                                                            size: 20)))
                                            ])),
                                        Padding(
                                            padding: const EdgeInsets.all(10),
                                            child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  Text('${item['name']}',
                                                      maxLines: 1,
                                                      overflow:
                                                          TextOverflow.ellipsis,
                                                      style: const TextStyle(
                                                          fontWeight:
                                                              FontWeight.w900)),
                                                  Text(
                                                      '${item['monthly_credits']} credits / month',
                                                      style: const TextStyle(
                                                          color:
                                                              Color(0xFF0D6EFD),
                                                          fontWeight:
                                                              FontWeight.w700)),
                                                  const SizedBox(height: 5),
                                                  Row(children: [
                                                    if ('${item['video_url'] ?? ''}'
                                                        .isNotEmpty)
                                                      InkWell(
                                                          onTap: () =>
                                                              _playVideo(item),
                                                          child: const Row(
                                                              children: [
                                                                Icon(
                                                                    Icons
                                                                        .play_circle_fill_rounded,
                                                                    size: 19,
                                                                    color: Color(
                                                                        0xFF0D6EFD)),
                                                                SizedBox(
                                                                    width: 4),
                                                                Text('Video',
                                                                    style: TextStyle(
                                                                        fontSize:
                                                                            11,
                                                                        fontWeight:
                                                                            FontWeight
                                                                                .w800,
                                                                        color: Color(
                                                                            0xFF0D6EFD))),
                                                              ])),
                                                    const Spacer(),
                                                    const Icon(
                                                        Icons.arrow_forward,
                                                        size: 18,
                                                        color:
                                                            Color(0xFF7C3AED)),
                                                  ])
                                                ])),
                                      ])));
                        },
                      )),
              ])),
    );
  }

  Future<void> _add() async {
    final name = TextEditingController(),
        tagline = TextEditingController(),
        image = TextEditingController(),
        appearance = TextEditingController(),
        credits = TextEditingController();
    final exclusive = ValueNotifier<bool>(false);
    final save = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
                title: const Text('Publish ambassador'),
                content: SingleChildScrollView(
                    child: Column(children: [
                  TextField(
                      controller: name,
                      decoration: const InputDecoration(labelText: 'Name')),
                  TextField(
                      controller: tagline,
                      decoration: const InputDecoration(labelText: 'Tagline')),
                  TextField(
                      controller: image,
                      decoration: const InputDecoration(
                          labelText: 'Preview image URL')),
                  TextField(
                      controller: appearance,
                      maxLines: 3,
                      decoration: const InputDecoration(
                          labelText: 'Appearance prompt')),
                  TextField(
                      controller: credits,
                      keyboardType: TextInputType.number,
                      decoration:
                          const InputDecoration(labelText: 'Monthly credits')),
                  ValueListenableBuilder<bool>(
                      valueListenable: exclusive,
                      builder: (_, value, __) => SwitchListTile(
                          contentPadding: EdgeInsets.zero,
                          title: const Text('Star / exclusive ambassador'),
                          subtitle: const Text(
                              'Only one business can purchase this ambassador.'),
                          value: value,
                          onChanged: (next) => exclusive.value = next))
                ])),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(context, false),
                      child: const Text('Cancel')),
                  FilledButton(
                      onPressed: () => Navigator.pop(context, true),
                      child: const Text('Publish'))
                ]));
    if (save != true) {
      exclusive.dispose();
      return;
    }
    final isExclusive = exclusive.value;
    exclusive.dispose();
    try {
      await _api.post<Map<String, dynamic>>('/admin/brand-ambassadors',
          data: {
            'name': name.text,
            'tagline': tagline.text,
            'image_url': image.text,
            'appearance_prompt': appearance.text,
            'monthly_credits': int.tryParse(credits.text),
            'is_exclusive': isExclusive
          },
          fromJson: (json) => Map<String, dynamic>.from(json as Map));
      await _load();
    } catch (error) {
      _message(error.toString());
    }
  }
}

class _AmbassadorPurchaseDialog extends StatefulWidget {
  const _AmbassadorPurchaseDialog({
    required this.ambassadorName,
    required this.description,
    required this.onPurchase,
  });

  final String ambassadorName;
  final String description;
  final Future<void> Function() onPurchase;

  @override
  State<_AmbassadorPurchaseDialog> createState() =>
      _AmbassadorPurchaseDialogState();
}

class _AmbassadorPurchaseDialogState extends State<_AmbassadorPurchaseDialog> {
  bool _submitting = false;
  bool? _succeeded;
  String? _resultMessage;

  Future<void> _submit() async {
    if (_submitting) return;
    setState(() {
      _submitting = true;
      _succeeded = null;
      _resultMessage = null;
    });
    try {
      await widget.onPurchase();
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _succeeded = true;
        _resultMessage = '${widget.ambassadorName} was purchased successfully.';
      });
    } catch (error) {
      if (!mounted) return;
      var message = error.toString().trim();
      message = message.replaceFirst(RegExp(r'^Exception:\s*'), '');
      if (message.isEmpty) {
        message = 'Purchase failed. Please try again.';
      }
      setState(() {
        _submitting = false;
        _succeeded = false;
        _resultMessage = message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final succeeded = _succeeded;
    final title = _submitting
        ? 'Completing purchase'
        : succeeded == true
            ? 'Purchase successful'
            : succeeded == false
                ? 'Purchase failed'
                : 'Purchase ${widget.ambassadorName}?';

    return AlertDialog(
      icon: _submitting
          ? const SizedBox.square(
              dimension: 34,
              child: CircularProgressIndicator(strokeWidth: 3),
            )
          : Icon(
              succeeded == true
                  ? Icons.check_circle_rounded
                  : succeeded == false
                      ? Icons.error_rounded
                      : Icons.shopping_bag_rounded,
              size: 42,
              color: succeeded == true
                  ? const Color(0xFF16A34A)
                  : succeeded == false
                      ? const Color(0xFFDC2626)
                      : const Color(0xFF0D6EFD),
            ),
      title: Text(title, textAlign: TextAlign.center),
      content: Text(
        _submitting
            ? 'Please wait while we confirm your ambassador license.'
            : _resultMessage ?? widget.description,
        textAlign: TextAlign.center,
      ),
      actionsAlignment: MainAxisAlignment.center,
      actions: _submitting
          ? null
          : succeeded == true
              ? [
                  FilledButton.icon(
                    onPressed: () => Navigator.pop(context, true),
                    icon: const Icon(Icons.done_rounded),
                    label: const Text('Done'),
                  ),
                ]
              : succeeded == false
                  ? [
                      TextButton(
                        onPressed: () => Navigator.pop(context, false),
                        child: const Text('Close'),
                      ),
                      FilledButton(
                        onPressed: _submit,
                        child: const Text('Try again'),
                      ),
                    ]
                  : [
                      TextButton(
                        onPressed: () => Navigator.pop(context, false),
                        child: const Text('Cancel'),
                      ),
                      FilledButton(
                        onPressed: _submit,
                        child: const Text('Confirm purchase'),
                      ),
                    ],
    );
  }
}

class _AmbassadorVideoPlayer extends StatefulWidget {
  const _AmbassadorVideoPlayer({required this.url, required this.title});
  final String url;
  final String title;
  @override
  State<_AmbassadorVideoPlayer> createState() => _AmbassadorVideoPlayerState();
}

class _AmbassadorVideoPlayerState extends State<_AmbassadorVideoPlayer> {
  late final VideoPlayerController _controller;
  Object? _error;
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
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => SafeArea(
          child: Stack(children: [
        Center(
            child: _error != null
                ? const Text('Video could not be loaded.',
                    style: TextStyle(color: Colors.white))
                : !_controller.value.isInitialized
                    ? const CircularProgressIndicator(color: Colors.white)
                    : GestureDetector(
                        onTap: () => setState(() => _controller.value.isPlaying
                            ? _controller.pause()
                            : _controller.play()),
                        child: AspectRatio(
                            aspectRatio: _controller.value.aspectRatio,
                            child:
                                Stack(alignment: Alignment.center, children: [
                              VideoPlayer(_controller),
                              if (!_controller.value.isPlaying)
                                const CircleAvatar(
                                    radius: 32,
                                    backgroundColor: Colors.white,
                                    child: Icon(Icons.play_arrow_rounded,
                                        size: 44, color: Color(0xFF0D6EFD))),
                            ])))),
        Positioned(
            top: 8,
            left: 8,
            child: IconButton.filledTonal(
                onPressed: () => Navigator.pop(context),
                icon: const Icon(Icons.close))),
        if (_controller.value.isInitialized)
          Positioned(
              left: 20,
              right: 20,
              bottom: 18,
              child: Column(children: [
                VideoProgressIndicator(_controller,
                    allowScrubbing: true,
                    colors: const VideoProgressColors(
                        playedColor: Color(0xFF0D6EFD))),
                const SizedBox(height: 8),
                Text(widget.title,
                    style: const TextStyle(
                        color: Colors.white, fontWeight: FontWeight.w800)),
              ])),
      ]));
}
