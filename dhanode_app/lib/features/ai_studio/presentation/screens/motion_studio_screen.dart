import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/image_generation_repository.dart';
import '../../data/video_generation_repository.dart';
import '../widgets/generation_schedule_card.dart';
import '../widgets/video_load_failure.dart';

class MotionStudioScreen extends ConsumerStatefulWidget {
  const MotionStudioScreen({super.key});

  @override
  ConsumerState<MotionStudioScreen> createState() => _MotionStudioScreenState();
}

class _MotionStudioScreenState extends ConsumerState<MotionStudioScreen> {
  final _videos = VideoGenerationRepository();
  final _images = ImageGenerationRepository();
  final _prompt = TextEditingController();
  Map<String, dynamic> _config = {};
  List<Map<String, dynamic>> _library = [];
  final List<Map<String, dynamic>> _references = [];
  String _mode = 'start_end';
  String _ratio = '16:9';
  String _resolution = '720p';
  int _duration = 8;
  int? _modelId;
  bool _audio = false;
  bool _useAmbassador = false;
  String? _ambassadorId;
  bool _loading = true;
  String? _loadError;
  bool _submitting = false;
  int _progress = 0;
  DateTime? _scheduledAt;
  Map<String, dynamic> _scheduleOptions = {};
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  @override
  void dispose() {
    _timer?.cancel();
    _prompt.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final tenant = ref.read(tenantProvider);
    final business = tenant.activeBusiness;
    if (business == null) {
      if (mounted) {
        setState(() {
          _loading = false;
          _loadError = 'Select a business to open AI Motion Studio.';
        });
      }
      return;
    }
    if (mounted) {
      setState(() {
        _loading = true;
        _loadError = null;
      });
    }
    try {
      final config = await _videos.motionConfiguration(business.id);
      List<Map<String, dynamic>> library = const [];
      try {
        library = await _images.generatedImages(business.id,
            branchId: tenant.activeBranch?.id);
      } catch (_) {
        // The studio remains usable with prompt-only models when the image
        // library is unavailable or the employee cannot access it.
      }
      if (!mounted) return;
      setState(() {
        _config = config;
        _library = library;
        final models = _models;
        final requested = int.tryParse('${config['default_model_id']}');
        _modelId = models
                .any((item) => int.tryParse('${item['id']}') == requested)
            ? requested
            : (models.isEmpty ? null : int.tryParse('${models.first['id']}'));
        _syncCapabilities();
        _loadError = models.isEmpty
            ? 'No motion model is currently available. Please try again later.'
            : null;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _loadError = 'Motion Studio configuration could not be loaded.';
      });
    }
  }

  List<String> _strings(dynamic raw, List<String> fallback) {
    final values = raw is List
        ? raw
            .map((value) => value.toString().trim())
            .where((value) => value.isNotEmpty)
            .toSet()
            .toList()
        : <String>[];
    return values.isEmpty ? fallback : values;
  }

  List<int> _integers(dynamic raw, List<int> fallback) {
    final values = raw is List
        ? raw
            .map((value) => int.tryParse('$value'))
            .whereType<int>()
            .where((value) => value > 0)
            .toSet()
            .toList()
        : <int>[];
    return values.isEmpty ? fallback : values;
  }

  List<Map<String, dynamic>> get _models =>
      (_config['models'] as List? ?? const [])
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .where((item) => int.tryParse('${item['id']}') != null)
          .toList();

  Map<String, dynamic> get _model {
    final models = (_config['models'] as List? ?? const []);
    for (final raw in models) {
      if (raw is! Map) continue;
      final model = Map<String, dynamic>.from(raw);
      if (int.tryParse('${model['id']}') == _modelId) return model;
    }
    return {};
  }

  Map<String, dynamic> get _capabilities =>
      Map<String, dynamic>.from(_model['capabilities'] as Map? ?? const {});

  List<String> get _supportedRatios =>
      _strings(_capabilities['ratios'], const ['16:9', '9:16']);

  List<String> get _supportedResolutions =>
      _strings(_capabilities['resolutions'], const ['720p']);

  List<String> get _supportedModes =>
      _strings(_capabilities['modes'], const ['standard']);

  List<int> _durationsForResolution([String? resolution]) {
    final all = _integers(_capabilities['durations'], const [8]);
    final rawByResolution = _capabilities['duration_by_resolution'];
    final byResolution = Map<String, dynamic>.from(
        rawByResolution is Map ? rawByResolution : const {});
    final scoped = byResolution[resolution ?? _resolution];
    return _integers(scoped is List ? scoped : all, all);
  }

  void _syncCapabilities() {
    final caps = _capabilities;
    final ratios = _supportedRatios;
    final resolutions = _supportedResolutions;
    final modes = _supportedModes;
    if (!ratios.contains(_ratio)) _ratio = ratios.first;
    if (!resolutions.contains(_resolution)) _resolution = resolutions.first;
    if (!modes.contains(_mode)) _mode = modes.first;
    final durations = _durationsForResolution();
    if (!durations.contains(_duration)) _duration = durations.first;
    if (caps['audio'] != true) _audio = false;
    final max = (caps['max_references'] as num?)?.toInt() ?? 3;
    if (_references.length > max) {
      _references.removeRange(max, _references.length);
    }
  }

  Map<String, dynamic> _payload() {
    final tenant = ref.read(tenantProvider);
    return {
      'prompt': _prompt.text.trim(),
      'model_id': _modelId,
      'input_mode': _mode,
      'aspect_ratio': _ratio,
      'resolution': _resolution,
      'duration_seconds': _duration,
      'generate_audio': _audio,
      'use_brand_ambassador': _useAmbassador,
      if (_ambassadorId != null) 'brand_ambassador_id': _ambassadorId,
      if (_mode == 'start_end' && _references.isNotEmpty)
        'start_asset_id': _references.first['public_id'],
      if (_mode == 'start_end' && _references.length > 1)
        'end_asset_id': _references[1]['public_id'],
      if (_mode == 'any_frame')
        'reference_asset_ids':
            _references.map((item) => '${item['public_id']}').toList(),
      if (tenant.activeBranch != null) 'branch_id': tenant.activeBranch!.id,
      if (_scheduledAt != null)
        'scheduled_at': _scheduledAt!.toUtc().toIso8601String(),
      ..._scheduleOptions,
    };
  }

  Future<void> _selectReferences() async {
    final max = _mode == 'start_end'
        ? 2
        : ((_capabilities['max_references'] as num?)?.toInt() ?? 3);
    final selected = _references.map((e) => '${e['public_id']}').toSet();
    final result = await showModalBottomSheet<List<String>>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      builder: (context) => StatefulBuilder(builder: (context, setSheet) {
        return SafeArea(
          child: SizedBox(
            height: MediaQuery.of(context).size.height * .72,
            child: Column(children: [
              Padding(
                padding: const EdgeInsets.all(16),
                child: Row(children: [
                  Expanded(
                      child: Text(
                          _mode == 'start_end'
                              ? 'Select opening and closing frames'
                              : 'Select ordered reference frames',
                          style: const TextStyle(
                              fontSize: 17, fontWeight: FontWeight.w800))),
                  Text('${selected.length}/$max'),
                ]),
              ),
              Expanded(
                child: GridView.builder(
                  padding: const EdgeInsets.all(12),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                      crossAxisCount: 3,
                      crossAxisSpacing: 8,
                      mainAxisSpacing: 8),
                  itemCount: _library.length,
                  itemBuilder: (context, index) {
                    final image = _library[index];
                    final id = '${image['public_id']}';
                    final active = selected.contains(id);
                    return InkWell(
                      onTap: () => setSheet(() {
                        if (active) {
                          selected.remove(id);
                        } else if (selected.length < max) {
                          selected.add(id);
                        }
                      }),
                      child: Stack(fit: StackFit.expand, children: [
                        ClipRRect(
                            borderRadius: BorderRadius.circular(12),
                            child: CachedNetworkImage(
                                imageUrl:
                                    '${image['thumbnail_url'] ?? image['image_url']}',
                                fit: BoxFit.cover)),
                        if (active)
                          Container(
                              decoration: BoxDecoration(
                                  border: Border.all(
                                      color: const Color(0xFF0D6EFD), width: 3),
                                  borderRadius: BorderRadius.circular(12))),
                        if (active)
                          Positioned(
                              top: 5,
                              right: 5,
                              child: CircleAvatar(
                                  radius: 11,
                                  backgroundColor: const Color(0xFF0D6EFD),
                                  child: Text(
                                      '${selected.toList().indexOf(id) + 1}',
                                      style: const TextStyle(
                                          color: Colors.white, fontSize: 10)))),
                      ]),
                    );
                  },
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                      onPressed: () =>
                          Navigator.pop(context, selected.toList()),
                      child: const Text('Use selected frames')),
                ),
              )
            ]),
          ),
        );
      }),
    );
    if (result != null) {
      setState(() {
        _references
          ..clear()
          ..addAll(result.map((id) =>
              _library.firstWhere((item) => '${item['public_id']}' == id)));
      });
    }
  }

  Future<void> _reviewAndGenerate() async {
    if ((_scheduledAt == null && _prompt.text.trim().isEmpty) ||
        _modelId == null) {
      return _show('Add a motion brief and select a model.');
    }
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return;
    setState(() => _submitting = true);
    try {
      final payload = _payload();
      final quote = await _videos.motionQuote(business.id, payload);
      if (!mounted) return;
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Review production quote'),
          content: Column(mainAxisSize: MainAxisSize.min, children: [
            _summary('Model', '${quote['model']}'),
            _summary('Output', '$_ratio · $_resolution · ${_duration}s'),
            _summary('References', '${quote['input_count']}'),
            _summary('Audio', _audio ? 'On' : 'Off'),
            _summary('Credits', '${quote['credits_required']}'),
          ]),
          actions: [
            TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text('Edit')),
            ElevatedButton(
                onPressed: () => Navigator.pop(context, true),
                child: Text(_scheduledAt == null ? 'Generate' : 'Schedule')),
          ],
        ),
      );
      if (confirmed != true) return;
      final data = await _videos.generateMotion(
          business.id, {...payload, 'quote_id': quote['quote_id']});
      if (!mounted) return;
      if (data['status'] == 'scheduled') {
        _show('Motion scheduled for ${_scheduledAt!.toLocal()}');
        setState(() => _scheduledAt = null);
        return;
      }
      setState(() => _progress = 4);
      _timer = Timer.periodic(const Duration(seconds: 2), (_) {
        if (mounted) setState(() => _progress = (_progress + 2).clamp(4, 94));
      });
      var status = data;
      for (var i = 0; i < 100 && mounted; i++) {
        if (status['status'] == 'ready' || status['status'] == 'failed') break;
        await Future<void>.delayed(const Duration(seconds: 5));
        status = await _videos.status(business.id, '${data['asset_id']}');
      }
      _timer?.cancel();
      if (!mounted) return;
      if (status['status'] == 'ready') {
        setState(() => _progress = 100);
        context.push('/ai-studio/video-library');
      } else {
        throw Exception(
            status['error'] ?? 'Motion generation did not complete.');
      }
    } catch (error) {
      _show(error.toString());
    } finally {
      _timer?.cancel();
      if (mounted) setState(() => _submitting = false);
    }
  }

  Widget _summary(String label, String value) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(children: [
        Expanded(child: Text(label)),
        Text(value, style: const TextStyle(fontWeight: FontWeight.w800))
      ]));

  void _show(String message) => ScaffoldMessenger.of(context)
      .showSnackBar(SnackBar(content: Text(message)));

  @override
  Widget build(BuildContext context) {
    final canCreate =
        ref.watch(authProvider).user?.hasPermission('videos.create') ?? false;
    final models = _models;
    final ratios = _supportedRatios;
    final resolutions = _supportedResolutions;
    final modes = _supportedModes;
    final durations = _durationsForResolution();
    return Scaffold(
      backgroundColor: const Color(0xFFF4F7FC),
      appBar: DhanodeAuthenticatedHeader(
        title: 'AI Motion Studio',
        showScopeFilters: true,
        onScopeChanged: _load,
        actions: [
          IconButton(
              onPressed: () => context.push('/ai-studio/video-library'),
              icon:
                  const Icon(Icons.movie_filter_outlined, color: Colors.white))
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _loadError != null
              ? VideoLoadFailure(message: _loadError!, onRetry: _load)
              : SingleChildScrollView(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(18),
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(
                                colors: [Color(0xFF061A3A), Color(0xFF0D6EFD)]),
                            borderRadius: BorderRadius.circular(22),
                          ),
                          child: const Row(children: [
                            CircleAvatar(
                                radius: 24,
                                backgroundColor: Colors.white24,
                                child: Icon(Icons.auto_awesome_motion,
                                    color: Colors.white)),
                            SizedBox(width: 14),
                            Expanded(
                                child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                  Text('Direct every frame',
                                      style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 19,
                                          fontWeight: FontWeight.w900)),
                                  SizedBox(height: 4),
                                  Text(
                                      'Reference-driven production with a reviewed backend quote.',
                                      style: TextStyle(
                                          color: Colors.white70, fontSize: 12)),
                                ]))
                          ]),
                        ),
                        const SizedBox(height: 16),
                        const Text('Input mode',
                            style: TextStyle(fontWeight: FontWeight.w800)),
                        const SizedBox(height: 8),
                        SegmentedButton<String>(
                          segments: modes
                              .map((mode) => ButtonSegment(
                                  value: mode,
                                  label: Text(switch (mode) {
                                    'start_end' => 'Start & End',
                                    'any_frame' => 'Any Frame',
                                    _ => 'Prompt / Image',
                                  }),
                                  icon: Icon(switch (mode) {
                                    'start_end' => Icons.first_page,
                                    'any_frame' => Icons.view_carousel_outlined,
                                    _ => Icons.text_fields_rounded,
                                  })))
                              .toList(),
                          selected: {_mode},
                          onSelectionChanged: _submitting
                              ? null
                              : (value) => setState(() {
                                    _mode = value.first;
                                    _references.clear();
                                  }),
                        ),
                        const SizedBox(height: 12),
                        SwitchListTile(
                            contentPadding: EdgeInsets.zero,
                            title: const Text('With Brand Ambassador'),
                            subtitle: const Text(
                                'Use an ambassador owned by this business'),
                            value: _useAmbassador,
                            onChanged: _submitting
                                ? null
                                : (v) => setState(() {
                                      _useAmbassador = v;
                                      if (!v) _ambassadorId = null;
                                    })),
                        if (_useAmbassador)
                          DropdownButtonFormField<String>(
                              initialValue: _ambassadorId,
                              decoration: const InputDecoration(
                                  labelText: 'Owned Brand Ambassador',
                                  filled: true,
                                  fillColor: Colors.white,
                                  border: OutlineInputBorder()),
                              items: (_config['owned_brand_ambassadors']
                                          as List? ??
                                      const [])
                                  .map((a) => DropdownMenuItem<String>(
                                      value: a['public_id'].toString(),
                                      child: Text(a['name'].toString())))
                                  .toList(),
                              onChanged: (v) =>
                                  setState(() => _ambassadorId = v)),
                        if (_useAmbassador) const SizedBox(height: 12),
                        InkWell(
                          onTap: _submitting ? null : _selectReferences,
                          child: Container(
                            height: 116,
                            width: double.infinity,
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(16),
                                border:
                                    Border.all(color: const Color(0xFFBDD3F3))),
                            child: _references.isEmpty
                                ? const Column(
                                    mainAxisAlignment: MainAxisAlignment.center,
                                    children: [
                                        Icon(Icons.add_photo_alternate_outlined,
                                            color: Color(0xFF0D6EFD)),
                                        SizedBox(height: 6),
                                        Text(
                                            'Choose from Dhanode Image Library')
                                      ])
                                : ListView.separated(
                                    scrollDirection: Axis.horizontal,
                                    itemCount: _references.length,
                                    separatorBuilder: (_, __) =>
                                        const SizedBox(width: 8),
                                    itemBuilder: (_, index) => Stack(children: [
                                          ClipRRect(
                                              borderRadius:
                                                  BorderRadius.circular(11),
                                              child: CachedNetworkImage(
                                                  imageUrl:
                                                      '${_references[index]['thumbnail_url'] ?? _references[index]['image_url']}',
                                                  width: 95,
                                                  height: 95,
                                                  fit: BoxFit.cover)),
                                          Positioned(
                                              left: 5,
                                              bottom: 5,
                                              child: Container(
                                                  padding: const EdgeInsets
                                                      .symmetric(
                                                      horizontal: 6,
                                                      vertical: 3),
                                                  decoration: BoxDecoration(
                                                      color: Colors.black54,
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                              8)),
                                                  child: Text(
                                                      _mode == 'start_end'
                                                          ? (index == 0
                                                              ? 'START'
                                                              : 'END')
                                                          : '${index + 1}',
                                                      style: const TextStyle(
                                                          color: Colors.white,
                                                          fontSize: 9,
                                                          fontWeight: FontWeight
                                                              .bold))))
                                        ])),
                          ),
                        ),
                        const SizedBox(height: 14),
                        TextField(
                            controller: _prompt,
                            maxLines: 6,
                            maxLength: 20000,
                            decoration: InputDecoration(
                                labelText: 'Motion direction',
                                hintText:
                                    'Describe scene, subject motion, camera movement, pacing, atmosphere and final frame...',
                                alignLabelWithHint: true,
                                filled: true,
                                fillColor: Colors.white,
                                border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(16)))),
                        const SizedBox(height: 8),
                        DropdownButtonFormField<int>(
                            initialValue: _modelId,
                            decoration: const InputDecoration(
                                labelText: 'Provider model',
                                filled: true,
                                fillColor: Colors.white,
                                border: OutlineInputBorder()),
                            items: models
                                .map((m) => DropdownMenuItem(
                                    value: int.parse('${m['id']}'),
                                    child: Text(
                                        '${m['name']} · ${m['credits']} credits')))
                                .toList(),
                            onChanged: _submitting
                                ? null
                                : (value) => setState(() {
                                      _modelId = value;
                                      _syncCapabilities();
                                    })),
                        const SizedBox(height: 12),
                        Row(children: [
                          Expanded(
                              child: DropdownButtonFormField<String>(
                                  initialValue: _ratio,
                                  decoration: const InputDecoration(
                                      labelText: 'Ratio',
                                      filled: true,
                                      fillColor: Colors.white,
                                      border: OutlineInputBorder()),
                                  items: ratios
                                      .map((e) => DropdownMenuItem(
                                          value: e, child: Text(e)))
                                      .toList(),
                                  onChanged: _submitting
                                      ? null
                                      : (v) => setState(() => _ratio = v!))),
                          const SizedBox(width: 10),
                          Expanded(
                              child: DropdownButtonFormField<String>(
                                  initialValue: _resolution,
                                  decoration: const InputDecoration(
                                      labelText: 'Resolution',
                                      filled: true,
                                      fillColor: Colors.white,
                                      border: OutlineInputBorder()),
                                  items: resolutions
                                      .map((e) => DropdownMenuItem(
                                          value: e, child: Text(e)))
                                      .toList(),
                                  onChanged: _submitting
                                      ? null
                                      : (v) => setState(() {
                                            _resolution = v!;
                                            final allowed =
                                                _durationsForResolution();
                                            if (!allowed.contains(_duration)) {
                                              _duration = allowed.first;
                                            }
                                          }))),
                        ]),
                        const SizedBox(height: 14),
                        DropdownButtonFormField<int>(
                            initialValue: _duration,
                            decoration: const InputDecoration(
                                labelText: 'Duration',
                                filled: true,
                                fillColor: Colors.white,
                                border: OutlineInputBorder()),
                            items: durations
                                .map((seconds) => DropdownMenuItem(
                                    value: seconds,
                                    child: Text('$seconds seconds')))
                                .toList(),
                            onChanged: _submitting
                                ? null
                                : (value) =>
                                    setState(() => _duration = value!)),
                        SwitchListTile(
                            contentPadding: EdgeInsets.zero,
                            title: const Text('Generate synchronized audio'),
                            subtitle: Text(_capabilities['audio'] == true
                                ? 'Available for selected model'
                                : 'Not supported by selected model'),
                            value: _audio,
                            onChanged:
                                _capabilities['audio'] == true && !_submitting
                                    ? (value) => setState(() => _audio = value)
                                    : null),
                        GenerationScheduleCard(
                            promptCredits: int.tryParse(
                                '${_config['prompt_generation_credits']}'),
                            value: _scheduledAt,
                            disabled: _submitting,
                            onChanged: (value) =>
                                setState(() => _scheduledAt = value),
                            onOptionsChanged: (value) =>
                                setState(() => _scheduleOptions = value)),
                        const SizedBox(height: 14),
                        if (_submitting) ...[
                          LinearProgressIndicator(
                              value: _progress == 0 ? null : _progress / 100,
                              minHeight: 7,
                              borderRadius: BorderRadius.circular(20)),
                          const SizedBox(height: 8),
                          Center(
                              child: Text(_progress == 0
                                  ? 'Preparing backend quote…'
                                  : 'Producing motion… $_progress%')),
                          const SizedBox(height: 12),
                        ],
                        SizedBox(
                            width: double.infinity,
                            height: 54,
                            child: ElevatedButton.icon(
                                onPressed: !canCreate || _submitting
                                    ? null
                                    : _reviewAndGenerate,
                                icon: const Icon(Icons.play_circle_outline),
                                label: Text(_scheduledAt == null
                                    ? 'Review Quote & Generate'
                                    : 'Review Quote & Schedule'))),
                        const SizedBox(height: 28),
                      ]),
                ),
    );
  }
}
