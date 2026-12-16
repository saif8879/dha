import 'dart:async';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/network/api_exceptions.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/image_generation_repository.dart';
import '../../data/guided_training_repository.dart';
import '../../data/video_generation_polling_policy.dart';
import '../../data/video_generation_repository.dart';
import '../../data/video_ratio_rules.dart';
import '../widgets/video_load_failure.dart';
import '../widgets/video_model_logo.dart';
import '../widgets/generation_placeholder.dart';

class AiVideoGeneratorScreen extends ConsumerStatefulWidget {
  const AiVideoGeneratorScreen(
      {super.key, this.initialPrompt, this.initialRatio});
  final String? initialPrompt;
  final String? initialRatio;
  @override
  ConsumerState<AiVideoGeneratorScreen> createState() =>
      _AiVideoGeneratorScreenState();
}

class _AiVideoGeneratorScreenState
    extends ConsumerState<AiVideoGeneratorScreen> {
  final _videos = VideoGenerationRepository();
  final _images = ImageGenerationRepository();
  final _training = GuidedTrainingRepository();
  final _prompt = TextEditingController();
  Map<String, dynamic> _config = {};
  Map<String, dynamic>? _source;
  final List<Map<String, dynamic>> _references = [];
  bool _useAmbassador = false;
  String? _ambassadorId;
  String _ratio = '16:9';
  int? _modelId;
  int _durationSeconds = 8;
  bool _autoDuration = false;
  String _resolution = '720p';
  String _inputMode = 'standard';
  String _cameraMotion = 'from_prompt';
  bool _generateAudio = true;
  bool _loadingConfig = true;
  bool _uploadingAsset = false;
  String? _loadError;
  bool _generating = false;
  bool _requestAccepted = false;
  String _progress = 'Preparing your premium video';

  int get _estimatedGenerationSeconds {
    for (final raw in (_config['models'] as List? ?? const [])) {
      if (raw is! Map) continue;
      final model = Map<String, dynamic>.from(raw);
      if (int.tryParse('${model['id']}') == _modelId) {
        return int.tryParse('${model['estimated_seconds'] ?? 180}') ?? 180;
      }
    }
    return 180;
  }

  @override
  void initState() {
    super.initState();
    _prompt.text = widget.initialPrompt ?? '';
    if (['16:9', '9:16'].contains(widget.initialRatio)) {
      _ratio = widget.initialRatio!;
    }
    Future.microtask(_loadConfig);
  }

  @override
  void dispose() {
    _prompt.dispose();
    super.dispose();
  }

  Map<String, dynamic> get _selectedModel {
    final models = (_config['models'] as List? ?? const []);
    for (final item in models) {
      if (item is! Map) continue;
      final model = Map<String, dynamic>.from(item);
      if (int.tryParse('${model['id']}') == _modelId) return model;
    }
    return const {};
  }

  Map<String, dynamic> get _modelCapabilities => Map<String, dynamic>.from(
      _selectedModel['capabilities'] as Map? ?? const {});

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

  List<Map<String, dynamic>> get _models =>
      (_config['models'] as List? ?? const [])
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .where((item) => int.tryParse('${item['id']}') != null)
          .toList();

  Widget _videoModelOption(
    Map<String, dynamic> model, {
    bool compact = false,
  }) {
    final credits = int.tryParse('${model['credits']}') ?? 0;
    return Row(
      children: [
        VideoModelLogo(model: model, size: compact ? 24 : 30),
        SizedBox(width: compact ? 7 : 10),
        Expanded(
          child: Text(
            '${model['name']} · $credits credits',
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: DhanodeColors.textPrimaryLight,
            ),
          ),
        ),
      ],
    );
  }

  List<String> get _supportedModes =>
      _strings(_modelCapabilities['modes'], const ['standard']);

  static const List<String> _videoRatios = [
    '16:9',
    '4:3',
    '1:1',
    '3:4',
    '9:16',
    '21:9',
    'adaptive',
  ];

  static const Map<String, String> _cameraMotions = {
    'from_prompt': 'From prompt',
    '360_orbit': '360 orbit',
    'fpv_first_person': 'FPV first-person view',
    'micro_zoom': 'Micro zoom',
    'pan': 'Slow horizontal pan',
    'tilt': 'Slow vertical tilt',
    'dolly': 'Smooth dolly-in toward the subject',
    'overhead': 'Overhead top-down shot',
    'static': 'Static locked camera',
    'cyber_rain': 'Cyber rain',
    'volumetric_layers': 'Volumetric layers',
  };

  List<String> get _supportedRatios => VideoRatioRules.supported(
      _modelCapabilities, '${_selectedModel['code']}', _videoRatios);

  bool get _framesNeedAdaptive => VideoRatioRules.framesNeedAdaptive(
      _modelCapabilities, '${_selectedModel['code']}');

  /// True while a Seedance start/end frame fixes the ratio to Adaptive. The person's own choice
  /// stays in [_ratio] and comes back when the frame is removed or reference mode is chosen.
  bool get _framesForceAdaptive => VideoRatioRules.forceAdaptive(
      capabilities: _modelCapabilities,
      modelCode: '${_selectedModel['code']}',
      hasFrame: _source != null,
      inputMode: _inputMode,
      usesAmbassador: _useAmbassador);

  String get _effectiveRatio => _framesForceAdaptive ? 'adaptive' : _ratio;

  List<String> get _supportedResolutions =>
      _strings(_modelCapabilities['resolutions'], const ['720p']);

  List<int> get _supportedDurations {
    final perResolution = _modelCapabilities['duration_by_resolution'];
    final raw = perResolution is Map
        ? perResolution[_resolution] ?? _modelCapabilities['durations']
        : _modelCapabilities['durations'];
    final values = raw is List
        ? raw
            .map((value) => int.tryParse('$value'))
            .whereType<int>()
            .where((value) => value >= 4 && value <= 30)
            .toSet()
            .toList()
        : <int>[];
    values.sort();
    return values.isEmpty ? [8] : values;
  }

  void _selectResolution(String? resolution) {
    if (resolution == null) return;
    setState(() {
      _resolution = resolution;
      if (!_supportedDurations.contains(_durationSeconds)) {
        _durationSeconds = _supportedDurations.first;
      }
    });
  }

  void _selectModel(int? modelId) {
    if (modelId == null) return;
    setState(() {
      _modelId = modelId;
      if (_modelCapabilities['auto_duration'] != true) _autoDuration = false;
      if (!_supportedRatios.contains(_ratio)) {
        _ratio = _supportedRatios.first;
      }
      if (!_supportedModes.contains(_inputMode)) {
        _inputMode = _supportedModes.first;
      }
      if (!_supportedResolutions.contains(_resolution)) {
        _resolution = _supportedResolutions.first;
      }
      if (!_supportedDurations.contains(_durationSeconds)) {
        _durationSeconds = _supportedDurations.first;
      }
      _generateAudio = _modelCapabilities['audio'] == true;
    });
  }

  Future<void> _loadConfig() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      if (mounted) {
        setState(() {
          _loadingConfig = false;
          _loadError = 'Select a business to open Video Generation.';
        });
      }
      return;
    }
    if (mounted) {
      setState(() {
        _loadingConfig = true;
        _loadError = null;
      });
    }
    try {
      final data = await _videos.configuration(business.id);
      if (mounted) {
        setState(() {
          _config = data;
          final models = _models;
          final requested = int.tryParse('${data['default_model_id']}');
          _modelId = models
                  .any((item) => int.tryParse('${item['id']}') == requested)
              ? requested
              : (models.isEmpty ? null : int.tryParse('${models.first['id']}'));
          if (_modelId != null) {
            if (!_supportedRatios.contains(_ratio)) {
              _ratio = _supportedRatios.first;
            }
            if (!_supportedModes.contains(_inputMode)) {
              _inputMode = _supportedModes.first;
            }
            if (!_supportedResolutions.contains(_resolution)) {
              _resolution = _supportedResolutions.first;
            }
            if (!_supportedDurations.contains(_durationSeconds)) {
              _durationSeconds = _supportedDurations.first;
            }
            _generateAudio = _modelCapabilities['audio'] == true;
          }
          _loadError = models.isEmpty
              ? 'No video model is currently available. Please try again later.'
              : null;
          _loadingConfig = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _loadingConfig = false;
          _loadError = 'Video configuration could not be loaded.';
        });
      }
    }
  }

  Future<Map<String, dynamic>?> _selectImageFromLibrary(String title) async {
    final tenant = ref.read(tenantProvider);
    final business = tenant.activeBusiness;
    if (business == null) return null;
    final items = await _images.generatedImages(business.id,
        branchId: tenant.activeBranch?.id);
    if (!mounted) return null;
    return showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) => SafeArea(
          child: Container(
              height: MediaQuery.sizeOf(context).height * .72,
              decoration: const BoxDecoration(
                  color: DhanodeColors.lightSurface,
                  borderRadius:
                      BorderRadius.vertical(top: Radius.circular(26))),
              child: Column(children: [
                Padding(
                    padding: const EdgeInsets.fromLTRB(18, 18, 10, 12),
                    child: Row(children: [
                      Expanded(
                          child: Text(title,
                              style: const TextStyle(
                                  color: DhanodeColors.textPrimaryLight,
                                  fontSize: 18,
                                  fontWeight: FontWeight.w900))),
                      IconButton(
                          onPressed: () => Navigator.pop(context),
                          icon: const Icon(Icons.close_rounded,
                              color: DhanodeColors.textSecondaryLight))
                    ])),
                Expanded(
                    child: items.isEmpty
                        ? const Center(
                            child: Text('No generated images available',
                                style: TextStyle(
                                    color: DhanodeColors.textSecondaryLight)))
                        : GridView.builder(
                            padding: const EdgeInsets.all(14),
                            gridDelegate:
                                const SliverGridDelegateWithFixedCrossAxisCount(
                                    crossAxisCount: 3,
                                    crossAxisSpacing: 10,
                                    mainAxisSpacing: 10),
                            itemCount: items.length,
                            itemBuilder: (_, index) {
                              final item = items[index];
                              final url =
                                  '${item['thumbnail_url'] ?? item['image_url']}';
                              return InkWell(
                                  borderRadius: BorderRadius.circular(14),
                                  onTap: () => Navigator.pop(context, item),
                                  child: ClipRRect(
                                      borderRadius: BorderRadius.circular(14),
                                      child: CachedNetworkImage(
                                          imageUrl: url, fit: BoxFit.cover)));
                            })),
              ]))),
    );
  }

  Future<Map<String, dynamic>?> _selectImageAsset(String title) async {
    final source = await showModalBottomSheet<String>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(18, 16, 18, 22),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Container(
              width: 44,
              height: 5,
              decoration: BoxDecoration(
                  color: const Color(0xFFE2E8F0),
                  borderRadius: BorderRadius.circular(99)),
            ),
            const SizedBox(height: 16),
            Text(title,
                style:
                    const TextStyle(fontSize: 18, fontWeight: FontWeight.w900)),
            const SizedBox(height: 12),
            ListTile(
              leading: const CircleAvatar(
                  backgroundColor: Color(0xFFEFF6FF),
                  child: Icon(Icons.photo_library_outlined,
                      color: Color(0xFF0D6EFD))),
              title: const Text('Choose from Dhanode gallery'),
              subtitle:
                  const Text('Use an already generated or uploaded image'),
              onTap: () => Navigator.pop(context, 'library'),
            ),
            ListTile(
              leading: const CircleAvatar(
                  backgroundColor: Color(0xFFFFF7ED),
                  child: Icon(Icons.perm_media_outlined,
                      color: Color(0xFFEA580C))),
              title: const Text('Choose from phone gallery'),
              subtitle: const Text(
                  'Allow gallery permission and upload as reference'),
              onTap: () => Navigator.pop(context, 'phone'),
            ),
          ]),
        ),
      ),
    );
    if (source == 'library') return _selectImageFromLibrary(title);
    if (source != 'phone') return null;

    final tenant = ref.read(tenantProvider);
    final business = tenant.activeBusiness;
    if (business == null) return null;
    final picked = await ImagePicker().pickImage(
      source: ImageSource.gallery,
      imageQuality: 95,
      maxWidth: 2048,
      maxHeight: 2048,
    );
    if (picked == null) return null;
    if (mounted) setState(() => _uploadingAsset = true);
    try {
      return await _images.uploadVideoReferenceImage(
        business.id,
        imagePath: picked.path,
        branchId: tenant.activeBranch?.id,
        title: title,
      );
    } finally {
      if (mounted) setState(() => _uploadingAsset = false);
    }
  }

  Future<void> _pickImage() async {
    try {
      final selected = await _selectImageAsset('Select product / start frame');
      if (selected != null && mounted) setState(() => _source = selected);
    } catch (error) {
      if (mounted) _error(error);
    }
  }

  Future<void> _addReferenceImage() async {
    try {
      final selected = await _selectImageAsset('Select reference image');
      if (selected == null || !mounted) return;
      final id = selected['public_id']?.toString();
      if (id == null || id.isEmpty) return;
      if (_references.any((item) => item['public_id']?.toString() == id)) {
        _error('This reference is already selected.');
        return;
      }
      final maxReferences =
          int.tryParse('${_modelCapabilities['max_references'] ?? 3}') ?? 3;
      if (_references.length >= maxReferences) {
        _error('Maximum $maxReferences image references allowed.');
        return;
      }
      setState(() => _references.add(selected));
    } catch (error) {
      if (mounted) _error(error);
    }
  }

  void _removeReferenceAt(int index) {
    if (index < 0 || index >= _references.length) return;
    setState(() => _references.removeAt(index));
  }

  List<String> _referenceAssetIdsForRequest() {
    final ids = <String>[];
    final startId = _source?['public_id']?.toString();
    if (_inputMode == 'start_end' && startId != null && startId.isNotEmpty) {
      ids.add(startId);
    }
    for (final item in _references) {
      final id = item['public_id']?.toString();
      if (id != null && id.isNotEmpty && !ids.contains(id)) ids.add(id);
    }
    return ids;
  }

  int get _walletBalance =>
      int.tryParse('${_config['wallet_balance'] ?? 0}') ?? 0;

  int get _selectedModelCredits =>
      int.tryParse('${_selectedModel['credits'] ?? 0}') ?? 0;

  String _modeLabel(String mode) => switch (mode) {
        'start_end' => 'Start + End Frames',
        'any_frame' => 'Any Frame References',
        'references' => 'Reference Assets',
        'standard' => 'Prompt / first frame',
        _ => mode,
      };

  String _modeHelp(String mode) => switch (mode) {
        'start_end' => 'Direct the opening and closing composition.',
        'any_frame' => 'Use ordered campaign references throughout the motion.',
        'references' =>
          'Add images, audio, or 5-30 second videos. Video references are charged per input second.',
        'standard' =>
          'Create from your prompt, optionally guided by the selected first frame.',
        _ => 'Use this input mode for your video generation.',
      };

  String _generationLabel(bool canGenerate) {
    final cost = _selectedModelCredits;
    if (!canGenerate) return 'You do not have permission to generate videos';
    if (_modelId == null || _selectedModel['available'] == false) {
      return 'This model is unavailable';
    }
    if (_prompt.text.trim().isEmpty) {
      return 'Enter a video prompt first. No credits were charged.';
    }
    if (_uploadingAsset) {
      return 'Uploading selected image...';
    }
    if (cost > 0 && _walletBalance < cost) {
      return 'Insufficient credits: $cost required, $_walletBalance available';
    }
    return cost > 0 ? 'Generate for $cost credits' : 'Generate Video';
  }

  bool _canSubmitVideo(bool canGenerate) {
    final cost = _selectedModelCredits;
    return !_generating &&
        !_uploadingAsset &&
        canGenerate &&
        _modelId != null &&
        _selectedModel['available'] != false &&
        _prompt.text.trim().isNotEmpty &&
        (cost <= 0 || _walletBalance >= cost);
  }

  void _insertCameraDirection() {
    if (_cameraMotion == 'from_prompt') return;
    final text =
        '${_prompt.text}\n\nCamera direction: ${_cameraMotions[_cameraMotion]}.';
    if (text.characters.length > 20000) {
      _error(
          'Camera direction would exceed the 20,000-character prompt limit.');
      return;
    }
    setState(() {
      _prompt.text = text;
      _prompt.selection = TextSelection.collapsed(offset: text.length);
      _cameraMotion = 'from_prompt';
    });
  }

  Future<void> _generate() async {
    if (_generating) return;
    final tenant = ref.read(tenantProvider);
    final business = tenant.activeBusiness;
    if (business == null || _modelId == null || _prompt.text.trim().isEmpty) {
      _error('Select business/model and enter a video prompt.');
      return;
    }
    if (_cameraMotion != 'from_prompt') {
      _error(
          'Tap Add camera direction to prompt, or choose From prompt. Nothing is added automatically.');
      return;
    }
    final imageIds = {
      ..._referenceAssetIdsForRequest(),
      if (_source?['public_id'] != null) _source!['public_id'].toString()
    };
    final totalImages = imageIds.length + (_useAmbassador ? 1 : 0);
    final counts = _modelCapabilities['reference_counts'];
    if (counts is List &&
        !counts.map((v) => int.tryParse('$v')).contains(totalImages)) {
      _error(
          'This model accepts 1 or 3 reference images. Product and Brand Ambassador count toward the total.');
      return;
    }
    final maxImages =
        int.tryParse('${_modelCapabilities['max_references']}') ?? 3;
    if (totalImages > maxImages) {
      _error(
          'Select at most $maxImages images, including product and Brand Ambassador.');
      return;
    }
    if (_framesForceAdaptive && _effectiveRatio != 'adaptive') {
      _error(
          "Seedance uses the image's own shape for start and end frames. Choose Adaptive, or Any-frame references for a fixed ratio.");
      return;
    }
    if (!await _hasRequiredTraining(business.id, tenant.activeBranch?.id)) {
      return;
    }
    setState(() {
      _generating = true;
      _requestAccepted = false;
      _progress = 'Submitting your prompt as entered';
    });
    var submissionAccepted = false;
    try {
      var result = await _videos.generate(business.id,
          prompt: _prompt.text,
          aspectRatio: _effectiveRatio,
          modelId: _modelId!,
          branchId: tenant.activeBranch?.id,
          sourceAssetId: _source?['public_id']?.toString(),
          durationSeconds: _autoDuration ? -1 : _durationSeconds,
          resolution: _resolution,
          inputMode: _inputMode,
          generateAudio: _generateAudio,
          cameraMotion: _cameraMotion,
          useBrandAmbassador: _useAmbassador,
          referenceAssetIds: _referenceAssetIdsForRequest(),
          brandAmbassadorId: _ambassadorId);
      submissionAccepted = true;
      if (mounted) setState(() => _requestAccepted = true);
      final id = result['asset_id']?.toString().trim() ?? '';
      if (id.isEmpty) {
        throw Exception('The server did not return a video reference.');
      }

      var consecutiveConnectionFailures = 0;
      final pollingDeadline = DateTime.now().add(
          VideoGenerationPollingPolicy.maximumWait(
              _estimatedGenerationSeconds));
      while (
          mounted && VideoGenerationPollingPolicy.isPending(result['status'])) {
        setState(() => _progress =
            '${_selectedModel['name'] ?? 'APIMart'} is rendering your video');
        await Future<void>.delayed(const Duration(seconds: 8));
        if (!mounted) return;

        try {
          result = await _videos.status(business.id, id);
          consecutiveConnectionFailures = 0;
        } on NetworkException {
          consecutiveConnectionFailures++;
          if (!mounted) return;
          setState(() => _progress =
              'Connection interrupted. Rendering continues safely on the server.');
        } on ServerException {
          consecutiveConnectionFailures++;
          if (!mounted) return;
          setState(() => _progress =
              'Server is reconnecting. Rendering continues in the background.');
        }

        if (VideoGenerationPollingPolicy.shouldContinueInBackground(
          consecutiveConnectionFailures: consecutiveConnectionFailures,
          now: DateTime.now(),
          deadline: pollingDeadline,
        )) {
          _continueGenerationInBackground();
          return;
        }
      }
      if (!mounted) return;
      if (result['status'] != 'ready') {
        throw Exception(result['error'] ?? 'Video generation failed.');
      }
      setState(() {
        _generating = false;
      });
      context.push('/ai-studio/video-library');
    } on NetworkException catch (error) {
      if (!mounted) return;
      if (submissionAccepted) {
        _continueGenerationInBackground();
        return;
      }
      setState(() {
        _generating = false;
      });
      _error(
          '${error.message} If the request was already submitted, it will appear in Video Library.');
    } catch (error) {
      if (mounted) {
        setState(() {
          _generating = false;
        });
        _error(error);
      }
    }
  }

  void _continueGenerationInBackground() {
    if (!mounted) return;
    setState(() {
      _generating = false;
    });
    final messenger = ScaffoldMessenger.of(context);
    messenger.clearSnackBars();
    messenger.showSnackBar(const SnackBar(
      duration: Duration(seconds: 7),
      backgroundColor: Color(0xFF0D6EFD),
      content: Text(
          'Your video is still generating on the server. It will appear in Video Library when ready.'),
    ));
    context.push('/ai-studio/video-library');
  }

  Future<bool> _hasRequiredTraining(String businessId, String? branchId) async {
    try {
      final data = await _training.progress(businessId, branchId: branchId);
      final percentage =
          double.tryParse('${data['completion_percentage'] ?? 0}') ?? 0;
      if (percentage >= 50) return true;
      _error(
          'Complete at least 50% AI Training for the selected ${branchId == null ? 'business' : 'branch'} before generating videos. Current progress: ${percentage.toStringAsFixed(percentage.truncateToDouble() == percentage ? 0 : 1)}%.');
      return false;
    } catch (_) {
      // The generation API remains the authoritative enforcement point.
      return true;
    }
  }

  void _error(Object error) {
    final messenger = ScaffoldMessenger.of(context);
    messenger.clearSnackBars();
    messenger.showSnackBar(SnackBar(
        duration: const Duration(seconds: 3), content: Text(error.toString())));
  }

  @override
  Widget build(BuildContext context) {
    final canGenerate =
        ref.watch(authProvider).user?.hasPermission('videos.create') ?? false;
    final models = _models;
    final generationLabel = _generationLabel(canGenerate);
    final canSubmit = _canSubmitVideo(canGenerate);
    final creditCost = _selectedModelCredits;
    return Scaffold(
      backgroundColor: DhanodeColors.lightBackground,
      appBar: DhanodeAuthenticatedHeader(
          title: 'AI Video Generator',
          showScopeFilters: true,
          onScopeChanged: _loadConfig,
          actions: [
            IconButton(
                tooltip: 'Video Library',
                onPressed: () => context.push('/ai-studio/video-library'),
                icon: const Icon(Icons.video_library_outlined,
                    color: Colors.white))
          ]),
      body: SafeArea(
          top: false,
          child: _loadingConfig
              ? const Center(child: CircularProgressIndicator())
              : _loadError != null
                  ? VideoLoadFailure(message: _loadError!, onRetry: _loadConfig)
                  : SingleChildScrollView(
                      keyboardDismissBehavior:
                          ScrollViewKeyboardDismissBehavior.onDrag,
                      padding: const EdgeInsets.fromLTRB(16, 20, 16, 28),
                      child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const _VideoSection(
                              icon: Icons.movie_creation_outlined,
                              title: 'Bring your ideas to life',
                              subtitle:
                                  'Create a video with your images, prompt and preferred AI model.',
                              children: [],
                            ),
                            const SizedBox(height: 16),
                            _VideoSection(
                              icon: Icons.add_photo_alternate_outlined,
                              title: 'Images & brand',
                              subtitle:
                                  'Add a product image or start frame for your video.',
                              children: [
                                InkWell(
                                  onTap: _generating || _uploadingAsset
                                      ? null
                                      : _pickImage,
                                  borderRadius: BorderRadius.circular(20),
                                  child: Container(
                                    constraints:
                                        const BoxConstraints(minHeight: 168),
                                    width: double.infinity,
                                    decoration: BoxDecoration(
                                      color: DhanodeColors.lightBackground,
                                      borderRadius: BorderRadius.circular(20),
                                      border: Border.all(
                                          color: DhanodeColors.lightBorder),
                                    ),
                                    child: _uploadingAsset
                                        ? const Column(
                                            mainAxisAlignment:
                                                MainAxisAlignment.center,
                                            children: [
                                              CircularProgressIndicator(),
                                              SizedBox(height: 12),
                                              Text(
                                                'Uploading image...',
                                                style: TextStyle(
                                                    fontWeight:
                                                        FontWeight.w800),
                                              ),
                                            ],
                                          )
                                        : _source == null
                                            ? const Padding(
                                                padding: EdgeInsets.all(16),
                                                child: Column(
                                                  mainAxisAlignment:
                                                      MainAxisAlignment.center,
                                                  children: [
                                                    Icon(
                                                      Icons
                                                          .add_photo_alternate_outlined,
                                                      color: Color(0xFF0D6EFD),
                                                      size: 38,
                                                    ),
                                                    SizedBox(height: 8),
                                                    Text(
                                                      'Product Image / Start Frame',
                                                      style: TextStyle(
                                                          fontWeight:
                                                              FontWeight.w900),
                                                    ),
                                                    SizedBox(height: 4),
                                                    Text(
                                                      'Choose from Dhanode gallery or phone gallery',
                                                      textAlign:
                                                          TextAlign.center,
                                                      style: TextStyle(
                                                        color:
                                                            Color(0xFF64748B),
                                                        fontSize: 12,
                                                      ),
                                                    ),
                                                  ],
                                                ))
                                            : SizedBox(
                                                height: 180,
                                                child: Stack(
                                                  children: [
                                                    ClipRRect(
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                              19),
                                                      child: CachedNetworkImage(
                                                        imageUrl:
                                                            '${_source!['image_url']}',
                                                        width: double.infinity,
                                                        height: double.infinity,
                                                        fit: BoxFit.cover,
                                                      ),
                                                    ),
                                                    Positioned(
                                                      right: 10,
                                                      top: 10,
                                                      child: DecoratedBox(
                                                        decoration:
                                                            BoxDecoration(
                                                          color: Colors.black
                                                              .withValues(
                                                                  alpha: .62),
                                                          borderRadius:
                                                              BorderRadius
                                                                  .circular(99),
                                                        ),
                                                        child: const Padding(
                                                          padding: EdgeInsets
                                                              .symmetric(
                                                            horizontal: 10,
                                                            vertical: 6,
                                                          ),
                                                          child: Text(
                                                            'Change',
                                                            style: TextStyle(
                                                              color:
                                                                  Colors.white,
                                                              fontWeight:
                                                                  FontWeight
                                                                      .w800,
                                                              fontSize: 11,
                                                            ),
                                                          ),
                                                        ),
                                                      ),
                                                    ),
                                                  ],
                                                )),
                                  ),
                                ),
                                if (_inputMode == 'start_end' ||
                                    _inputMode == 'any_frame' ||
                                    _inputMode == 'references') ...[
                                  const SizedBox(height: 12),
                                  Container(
                                    width: double.infinity,
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                        color: Colors.white,
                                        borderRadius: BorderRadius.circular(16),
                                        border: Border.all(
                                            color: const Color(0xFFD8E5FA))),
                                    child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Wrap(
                                              spacing: 8,
                                              runSpacing: 8,
                                              children: [
                                                ..._references
                                                    .asMap()
                                                    .entries
                                                    .map((entry) => InputChip(
                                                          label: Text(_inputMode ==
                                                                  'start_end'
                                                              ? (entry.key == 0
                                                                  ? 'End Frame'
                                                                  : 'Reference #${entry.key + 1}')
                                                              : 'Reference #${entry.key + 1}'),
                                                          avatar: const Icon(
                                                              Icons
                                                                  .image_outlined,
                                                              size: 18),
                                                          onDeleted: _generating
                                                              ? null
                                                              : () =>
                                                                  _removeReferenceAt(
                                                                      entry
                                                                          .key),
                                                        )),
                                                ActionChip(
                                                    avatar: const Icon(
                                                        Icons
                                                            .add_photo_alternate_outlined,
                                                        size: 18),
                                                    label: const Text(
                                                        'Add Reference'),
                                                    onPressed: _generating
                                                        ? null
                                                        : _addReferenceImage),
                                              ]),
                                          const SizedBox(height: 8),
                                          Text(_modeHelp(_inputMode),
                                              style: const TextStyle(
                                                  color: Color(0xFF64748B),
                                                  fontSize: 11)),
                                        ]),
                                  ),
                                ],
                                const SizedBox(height: 14),
                                SwitchListTile(
                                    contentPadding: EdgeInsets.zero,
                                    title: const Text('With Brand Ambassador',
                                        style: TextStyle(
                                            color:
                                                DhanodeColors.textPrimaryLight,
                                            fontWeight: FontWeight.w800)),
                                    subtitle: const Text(
                                        'Only ambassadors owned by this business',
                                        style: TextStyle(
                                            color: DhanodeColors
                                                .textSecondaryLight)),
                                    value: _useAmbassador,
                                    onChanged: _generating
                                        ? null
                                        : (v) => setState(() {
                                              _useAmbassador = v;
                                              if (!v) _ambassadorId = null;
                                            })),
                                if (_useAmbassador)
                                  DropdownButtonFormField<String>(
                                      initialValue: _ambassadorId,
                                      isExpanded: true,
                                      decoration: const InputDecoration(
                                          labelText: 'Owned Brand Ambassador',
                                          border: OutlineInputBorder()),
                                      items: (_config['owned_brand_ambassadors']
                                                  as List? ??
                                              const [])
                                          .map((a) => DropdownMenuItem<String>(
                                              value: a['public_id'].toString(),
                                              child: Text(a['name'].toString(),
                                                  overflow:
                                                      TextOverflow.ellipsis)))
                                          .toList(),
                                      onChanged: _generating
                                          ? null
                                          : (v) => setState(
                                              () => _ambassadorId = v)),
                              ],
                            ),
                            const SizedBox(height: 16),
                            _VideoSection(
                              icon: Icons.edit_note_rounded,
                              title: 'Video Prompt',
                              children: [
                                TextField(
                                    controller: _prompt,
                                    onTapOutside: (_) => FocusManager
                                        .instance.primaryFocus
                                        ?.unfocus(),
                                    maxLines: 5,
                                    maxLength: 20000,
                                    decoration: InputDecoration(
                                        hintText:
                                            'Describe the marketing video you want to create...',
                                        filled: true,
                                        fillColor: Colors.white,
                                        border: OutlineInputBorder(
                                            borderRadius:
                                                BorderRadius.circular(14)))),
                              ],
                            ),
                            const SizedBox(height: 16),
                            _VideoSection(
                                icon: Icons.tune_rounded,
                                title: 'Video settings',
                                children: [
                                  DropdownButtonFormField<String>(
                                      key: ValueKey(
                                          'ratio-$_modelId-$_effectiveRatio'),
                                      initialValue: _effectiveRatio,
                                      isExpanded: true,
                                      dropdownColor: Colors.white,
                                      iconEnabledColor: DhanodeColors.primary,
                                      decoration: InputDecoration(
                                          labelText: 'Aspect ratio',
                                          helperMaxLines: 3,
                                          helperText: _framesForceAdaptive
                                              ? "Seedance uses your image's own shape for start and end frames, so Adaptive is selected. Choose Any-frame references for a fixed ratio."
                                              : null),
                                      items: _supportedRatios
                                          .map((ratio) => DropdownMenuItem(
                                              value: ratio,
                                              enabled: !_framesForceAdaptive ||
                                                  ratio == 'adaptive',
                                              child: Text(switch (ratio) {
                                                '16:9' => '16:9 Landscape',
                                                '4:3' => '4:3 Classic',
                                                '1:1' => '1:1 Square',
                                                '3:4' => '3:4 Vertical',
                                                '9:16' => '9:16 Portrait',
                                                '21:9' => '21:9 Cinematic',
                                                'adaptive' => 'Adaptive (image shape)',
                                                _ => ratio,
                                              })))
                                          .toList(),
                                      onChanged: _generating
                                          ? null
                                          : (v) => setState(() {
                                                if (!_framesForceAdaptive) _ratio = v!;
                                              })),
                                  const SizedBox(height: 16),
                                  DropdownButtonFormField<int>(
                                      key: ValueKey('model-$_modelId'),
                                      initialValue: _modelId,
                                      isExpanded: true,
                                      dropdownColor: Colors.white,
                                      iconEnabledColor: DhanodeColors.primary,
                                      decoration: const InputDecoration(
                                          labelText: 'Video model'),
                                      selectedItemBuilder: (context) => models
                                          .map((m) => _videoModelOption(
                                                m,
                                                compact: true,
                                              ))
                                          .toList(),
                                      items: models
                                          .map((m) => DropdownMenuItem<int>(
                                              value: int.parse('${m['id']}'),
                                              child: _videoModelOption(m)))
                                          .toList(),
                                      onChanged:
                                          _generating ? null : _selectModel)
                                ]),
                            const SizedBox(height: 16),
                            _VideoSection(
                              icon: Icons.movie_filter_outlined,
                              title: 'Render settings',
                              children: [
                                Text(
                                  _modelCapabilities['reference_counts'] is List
                                      ? 'Omni Ext: 1 or 3 image references. Product and Brand Ambassador count toward this limit. No first + last frame mode.'
                                      : _framesNeedAdaptive
                                          ? 'Seedance: up to ${_modelCapabilities['max_references'] ?? 3} image references. Start/end frames use Adaptive; choose Any-frame references for a fixed aspect ratio.'
                                          : 'Up to ${_modelCapabilities['max_references'] ?? 3} image references, including product and Brand Ambassador.',
                                  style: const TextStyle(
                                      fontSize: 12, color: Colors.blueGrey),
                                ),
                                const SizedBox(height: 12),
                                LayoutBuilder(builder: (context, constraints) {
                                  Widget modeField() =>
                                      DropdownButtonFormField<String>(
                                        key: ValueKey(
                                            'mode-$_modelId-$_inputMode'),
                                        initialValue: _inputMode,
                                        isExpanded: true,
                                        decoration: const InputDecoration(
                                            labelText: 'Reference mode',
                                            border: OutlineInputBorder()),
                                        items: _supportedModes
                                            .map((mode) => DropdownMenuItem(
                                                value: mode,
                                                child: Text(
                                                  switch (mode) {
                                                    'start_end' =>
                                                      _modeLabel(mode),
                                                    'any_frame' =>
                                                      _modeLabel(mode),
                                                    _ => _modeLabel(mode),
                                                  },
                                                  maxLines: 1,
                                                  overflow:
                                                      TextOverflow.ellipsis,
                                                )))
                                            .toList(),
                                        onChanged: _generating
                                            ? null
                                            : (value) => setState(() =>
                                                _inputMode =
                                                    value ?? 'standard'),
                                      );

                                  Widget resolutionField() =>
                                      DropdownButtonFormField<String>(
                                        key: ValueKey(
                                            'resolution-$_modelId-$_resolution'),
                                        initialValue: _resolution,
                                        isExpanded: true,
                                        decoration: const InputDecoration(
                                            labelText: 'Resolution',
                                            border: OutlineInputBorder()),
                                        items: _supportedResolutions
                                            .map((resolution) =>
                                                DropdownMenuItem(
                                                    value: resolution,
                                                    child: Text(resolution,
                                                        maxLines: 1,
                                                        overflow: TextOverflow
                                                            .ellipsis)))
                                            .toList(),
                                        onChanged: _generating
                                            ? null
                                            : _selectResolution,
                                      );

                                  if (constraints.maxWidth < 520) {
                                    return Column(children: [
                                      modeField(),
                                      const SizedBox(height: 10),
                                      resolutionField(),
                                    ]);
                                  }

                                  return Row(children: [
                                    Expanded(child: modeField()),
                                    const SizedBox(width: 10),
                                    Expanded(child: resolutionField()),
                                  ]);
                                }),
                                const SizedBox(height: 10),
                                if (_modelCapabilities['auto_duration'] == true)
                                  SwitchListTile(
                                    key: const ValueKey('video-auto-duration'),
                                    contentPadding: EdgeInsets.zero,
                                    title: const Text('Auto duration'),
                                    subtitle: const Text(
                                        'Model chooses 4–30 seconds. Provider may reserve the 30-second maximum until completion.'),
                                    value: _autoDuration,
                                    onChanged: _generating
                                        ? null
                                        : (value) => setState(
                                            () => _autoDuration = value),
                                  ),
                                Text(
                                    _autoDuration
                                        ? 'Duration: Auto (4–30 seconds)'
                                        : 'Duration: $_durationSeconds seconds',
                                    style: const TextStyle(
                                        fontWeight: FontWeight.w700)),
                                if (_supportedDurations.length > 1) ...[
                                  Slider(
                                    key:
                                        const ValueKey('video-duration-slider'),
                                    value: _supportedDurations
                                        .indexOf(_durationSeconds)
                                        .clamp(
                                            0, _supportedDurations.length - 1)
                                        .toDouble(),
                                    min: 0,
                                    max: (_supportedDurations.length > 1
                                            ? _supportedDurations.length - 1
                                            : 1)
                                        .toDouble(),
                                    divisions: _supportedDurations.length > 1
                                        ? _supportedDurations.length - 1
                                        : null,
                                    label: '$_durationSeconds seconds',
                                    onChanged: _generating ||
                                            _autoDuration ||
                                            _supportedDurations.length < 2
                                        ? null
                                        : (value) => setState(() =>
                                            _durationSeconds =
                                                _supportedDurations[
                                                    value.round()]),
                                  ),
                                  Text(
                                    _supportedDurations.length > 10
                                        ? '4–30 seconds · 1-second steps'
                                        : 'Available durations: ${_supportedDurations.join(', ')} seconds',
                                    key: const ValueKey(
                                        'video-duration-options'),
                                    style: const TextStyle(
                                        color: Colors.blueGrey, fontSize: 12),
                                  ),
                                ] else
                                  Container(
                                    key: const ValueKey('video-duration-fixed'),
                                    width: double.infinity,
                                    margin: const EdgeInsets.only(top: 8),
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                      color: DhanodeColors.primary
                                          .withValues(alpha: 0.06),
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                    child: const Text(
                                      'Fixed duration for this model and resolution. Choose another model for adjustable timing.',
                                      style: TextStyle(
                                          color: Colors.blueGrey, fontSize: 12),
                                    ),
                                  ),
                                const SizedBox(height: 10),
                                DropdownButtonFormField<String>(
                                  key: ValueKey('camera-$_cameraMotion'),
                                  initialValue: _cameraMotion,
                                  isExpanded: true,
                                  decoration: const InputDecoration(
                                      labelText:
                                          'Camera direction (prompt helper)',
                                      border: OutlineInputBorder()),
                                  items: _cameraMotions.entries
                                      .map((entry) => DropdownMenuItem<String>(
                                          value: entry.key,
                                          child: Text(entry.value,
                                              overflow: TextOverflow.ellipsis)))
                                      .toList(),
                                  onChanged: _generating
                                      ? null
                                      : (value) => setState(() =>
                                          _cameraMotion =
                                              value ?? 'from_prompt'),
                                ),
                                const Text(
                                    'Camera movement comes from your prompt. A selection is only added when you tap the button below.',
                                    style: TextStyle(
                                        fontSize: 12, color: Colors.blueGrey)),
                                if (_cameraMotion != 'from_prompt')
                                  TextButton.icon(
                                    key: const ValueKey('insert-camera-prompt'),
                                    onPressed: _generating
                                        ? null
                                        : _insertCameraDirection,
                                    icon: const Icon(Icons.add),
                                    label: const Text(
                                        'Add camera direction to prompt'),
                                  ),
                                SwitchListTile(
                                  contentPadding: EdgeInsets.zero,
                                  title: const Text('Audio / music',
                                      style: TextStyle(
                                          fontWeight: FontWeight.w700)),
                                  subtitle: Text(_modelCapabilities['audio'] !=
                                          true
                                      ? 'Audio is not available for this model.'
                                      : _generateAudio
                                          ? (_modelCapabilities[
                                                      'audio_control'] ==
                                                  'output_mute'
                                              ? 'Keep original model audio. Describe sound or music in the prompt.'
                                              : 'Audio is ON: request synchronized sound/music.')
                                          : 'Audio is OFF: request silent video.'),
                                  value: _generateAudio,
                                  onChanged: _generating ||
                                          _modelCapabilities['audio'] != true
                                      ? null
                                      : (value) => setState(
                                          () => _generateAudio = value),
                                ),
                              ],
                            ),
                            const SizedBox(height: 16),
                            _VideoSection(
                              icon: Icons.auto_awesome_outlined,
                              title: 'Ready to generate',
                              children: [
                                Wrap(spacing: 16, runSpacing: 8, children: [
                                  Text('$_walletBalance Credits',
                                      style: const TextStyle(
                                          color:
                                              DhanodeColors.textSecondaryLight,
                                          fontWeight: FontWeight.w800)),
                                  Text(
                                      creditCost > 0
                                          ? 'Cost: $creditCost credits'
                                          : 'Unavailable',
                                      style: TextStyle(
                                          color: _walletBalance >= creditCost
                                              ? DhanodeColors.primary
                                              : DhanodeColors.error,
                                          fontWeight: FontWeight.w800)),
                                ]),
                                const SizedBox(height: 10),
                                SizedBox(
                                    width: double.infinity,
                                    child: ConstrainedBox(
                                        constraints:
                                            const BoxConstraints(minHeight: 52),
                                        child: ElevatedButton.icon(
                                            onPressed:
                                                canSubmit ? _generate : null,
                                            icon: const Icon(
                                                Icons.auto_awesome_rounded),
                                            label: Text(_generating
                                                ? 'Generating Video...'
                                                : (creditCost > 0
                                                    ? 'Generate Video · $creditCost cr'
                                                    : 'Generate Video'))))),
                                if (!canSubmit && !_generating)
                                  Padding(
                                      padding: const EdgeInsets.only(top: 8),
                                      child: Center(
                                          child: Text(generationLabel,
                                              textAlign: TextAlign.center,
                                              style: const TextStyle(
                                                  color: DhanodeColors.error,
                                                  fontWeight: FontWeight.w700,
                                                  fontSize: 12)))),
                                if (_generating)
                                  Padding(
                                      padding: const EdgeInsets.only(top: 12),
                                      child: GenerationPlaceholder(
                                          kind: 'Video',
                                          prompt: _prompt.text,
                                          status: _requestAccepted
                                              ? 'processing'
                                              : 'submitting',
                                          modelName: _selectedModel['name']
                                              ?.toString(),
                                          detail: _progress,
                                          onOpenLibrary: _requestAccepted
                                              ? () => context.push(
                                                  '/ai-studio/video-library')
                                              : null)),
                              ],
                            ),
                            const SizedBox(height: 24),
                          ]))),
    );
  }
}

class _VideoSection extends StatelessWidget {
  const _VideoSection(
      {required this.icon,
      required this.title,
      this.subtitle,
      required this.children});

  final IconData icon;
  final String title;
  final String? subtitle;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: EdgeInsets.zero,
      elevation: 0,
      color: DhanodeColors.lightCard,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: DhanodeColors.lightBorder),
      ),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: DhanodeColors.primaryLight,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: DhanodeColors.primary, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                  child: Text(title,
                      style: const TextStyle(
                          color: DhanodeColors.textPrimaryLight,
                          fontSize: 16,
                          fontWeight: FontWeight.w800))),
            ]),
            if (subtitle != null) ...[
              const SizedBox(height: 10),
              Text(subtitle!,
                  style: const TextStyle(
                      color: DhanodeColors.textSecondaryLight,
                      fontSize: 13,
                      height: 1.5)),
            ],
            if (children.isNotEmpty) const SizedBox(height: 18),
            ...children,
          ],
        ),
      ),
    );
  }
}
