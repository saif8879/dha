import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../data/image_generation_repository.dart';

class ImageGenerationJob {
  const ImageGenerationJob({
    required this.id,
    required this.businessId,
    required this.prompt,
    required this.aspectRatio,
    required this.style,
    required this.modelName,
    required this.status,
    required this.createdAt,
    this.branchId,
    this.progress = 3,
    this.imageUrl,
    this.assetId,
    this.error,
    this.completedAt,
  });

  final String id;
  final String businessId;
  final String? branchId;
  final String prompt;
  final String aspectRatio;
  final String style;
  final String modelName;
  final String status;
  final DateTime createdAt;
  final int progress;
  final String? imageUrl;
  final String? assetId;
  final String? error;
  final DateTime? completedAt;

  bool get isRunning =>
      const {'pending', 'queued', 'processing'}.contains(status.toLowerCase());
  bool get isCompleted => status.toLowerCase() == 'completed';
  bool get isFailed =>
      const {'failed', 'cancelled'}.contains(status.toLowerCase());

  ImageGenerationJob copyWith({
    String? status,
    int? progress,
    String? imageUrl,
    String? assetId,
    String? error,
    DateTime? completedAt,
  }) =>
      ImageGenerationJob(
        id: id,
        businessId: businessId,
        branchId: branchId,
        prompt: prompt,
        aspectRatio: aspectRatio,
        style: style,
        modelName: modelName,
        status: status ?? this.status,
        createdAt: createdAt,
        progress: progress ?? this.progress,
        imageUrl: imageUrl ?? this.imageUrl,
        assetId: assetId ?? this.assetId,
        error: error ?? this.error,
        completedAt: completedAt ?? this.completedAt,
      );
}

class ImageGenerationJobsNotifier
    extends StateNotifier<List<ImageGenerationJob>> {
  ImageGenerationJobsNotifier() : super(const []);

  final _repository = ImageGenerationRepository();
  final Map<String, Timer> _timers = {};
  final Set<String> _loadedBusinesses = {};

  @override
  void dispose() {
    for (final timer in _timers.values) {
      timer.cancel();
    }
    _timers.clear();
    super.dispose();
  }

  List<ImageGenerationJob> forBusiness(String? businessId, {String? branchId}) {
    if (businessId == null) return const [];
    return state
        .where((job) =>
            job.businessId == businessId &&
            (branchId == null ||
                job.branchId == null ||
                job.branchId == branchId))
        .toList()
      ..sort((a, b) => b.createdAt.compareTo(a.createdAt));
  }

  Future<void> loadActive(String businessId) async {
    if (_loadedBusinesses.contains(businessId)) return;
    _loadedBusinesses.add(businessId);
    try {
      final rows = await _repository.schedules(businessId);
      for (final row in rows) {
        final status = '${row['status'] ?? ''}'.toLowerCase();
        if (!const {'pending', 'queued', 'processing'}.contains(status)) {
          continue;
        }
        final id = '${row['id']}';
        if (state.any((job) => job.id == id && job.businessId == businessId)) {
          continue;
        }
        final createdAt =
            DateTime.tryParse('${row['created_at'] ?? ''}') ?? DateTime.now();
        final job = ImageGenerationJob(
          id: id,
          businessId: businessId,
          prompt: '${row['prompt'] ?? 'Image generation'}',
          aspectRatio: '1:1',
          style: 'auto',
          modelName: 'Image model',
          status: status,
          createdAt: createdAt,
          progress: _progressFor(createdAt, status),
        );
        state = [job, ...state];
        _poll(job);
      }
    } catch (_) {
      _loadedBusinesses.remove(businessId);
    }
  }

  void addQueued({
    required String businessId,
    required String jobId,
    required String prompt,
    required String aspectRatio,
    required String style,
    required String modelName,
    String? branchId,
  }) {
    final job = ImageGenerationJob(
      id: jobId,
      businessId: businessId,
      branchId: branchId,
      prompt: prompt,
      aspectRatio: aspectRatio,
      style: style,
      modelName: modelName,
      status: 'queued',
      createdAt: DateTime.now(),
      progress: 3,
    );
    state = [
      job,
      ...state.where((existing) =>
          !(existing.id == job.id && existing.businessId == job.businessId))
    ];
    _poll(job);
  }

  void addCompleted({
    required String businessId,
    required String prompt,
    required String aspectRatio,
    required String style,
    required String modelName,
    required Map<String, dynamic> result,
    String? branchId,
  }) {
    final id =
        '${result['job_id'] ?? result['public_id'] ?? DateTime.now().millisecondsSinceEpoch}';
    final job = ImageGenerationJob(
      id: id,
      businessId: businessId,
      branchId: branchId,
      prompt: prompt,
      aspectRatio: aspectRatio,
      style: style,
      modelName: modelName,
      status: 'completed',
      createdAt: DateTime.now(),
      completedAt: DateTime.now(),
      progress: 100,
      imageUrl: result['image_url']?.toString(),
      assetId: result['public_id']?.toString(),
    );
    state = [job, ...state];
  }

  void _poll(ImageGenerationJob job) {
    final key = '${job.businessId}:${job.id}';
    _timers[key]?.cancel();
    Future<void> tick() async {
      final current = state
          .where(
              (item) => item.businessId == job.businessId && item.id == job.id)
          .firstOrNull;
      if (current == null || !current.isRunning) {
        _timers.remove(key)?.cancel();
        return;
      }
      _update(current.copyWith(
          progress: _progressFor(current.createdAt, current.status)));
      try {
        final status = await _repository.imageJobStatus(job.businessId, job.id);
        final nextStatus =
            '${status['status'] ?? current.status}'.toLowerCase();
        if (nextStatus == 'completed') {
          final result =
              Map<String, dynamic>.from(status['result'] as Map? ?? {});
          _update(current.copyWith(
            status: 'completed',
            progress: 100,
            imageUrl: result['image_url']?.toString(),
            assetId: result['public_id']?.toString(),
            completedAt: DateTime.now(),
          ));
          _timers.remove(key)?.cancel();
        } else if (nextStatus == 'failed' || nextStatus == 'cancelled') {
          _update(current.copyWith(
            status: nextStatus,
            progress: 100,
            error: status['message']?.toString() ?? 'Image generation failed.',
            completedAt: DateTime.now(),
          ));
          _timers.remove(key)?.cancel();
        } else {
          _update(current.copyWith(status: nextStatus));
        }
      } catch (_) {
        // Keep polling through brief connectivity gaps.
      }
    }

    tick();
    _timers[key] = Timer.periodic(const Duration(seconds: 3), (_) => tick());
  }

  int _progressFor(DateTime createdAt, String status) {
    if (status.toLowerCase() == 'completed') return 100;
    final elapsed = DateTime.now().difference(createdAt).inSeconds;
    return (3 + (elapsed / 90 * 91).round()).clamp(3, 94);
  }

  void _update(ImageGenerationJob updated) {
    state = state
        .map((job) =>
            job.id == updated.id && job.businessId == updated.businessId
                ? updated
                : job)
        .toList();
  }
}

final imageGenerationJobsProvider = StateNotifierProvider<
    ImageGenerationJobsNotifier, List<ImageGenerationJob>>(
  (ref) => ImageGenerationJobsNotifier(),
);
