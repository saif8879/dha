import '../../../core/network/api_client.dart';
import 'package:dio/dio.dart';

class GeneratedImagesPage {
  GeneratedImagesPage({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.total,
    required this.perPage,
  });

  final List<Map<String, dynamic>> items;
  final int currentPage;
  final int lastPage;
  final int total;
  final int perPage;

  bool get hasMore => currentPage < lastPage;
}

class ImageGenerationRepository {
  final _api = ApiClient();
  Future<List<Map<String, dynamic>>> schedules(String businessId) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$businessId/scheduled-generations',
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return (response.data ?? [])
        .where((item) => item['type'] == 'ai_image_generation')
        .toList();
  }

  Future<void> cancelSchedule(String businessId, String jobId) async {
    await _api.delete('/businesses/$businessId/scheduled-generations/$jobId');
  }

  Future<Map<String, dynamic>> configuration(String businessId) async {
    final r = await _api.get<Map<String, dynamic>>(
        '/businesses/$businessId/image-generation/configuration',
        fromJson: (j) => Map<String, dynamic>.from(j as Map));
    return r.data ?? {};
  }

  Future<Map<String, dynamic>> generatePrompt(String businessId,
      {required String prompt,
      required String aspectRatio,
      required String style,
      required bool useBrandAmbassador,
      String? brandAmbassadorId,
      String? branchId}) async {
    final r = await _api.post<Map<String, dynamic>>(
        '/businesses/$businessId/content/prompts/generate',
        data: {
          'prompt': prompt,
          'aspect_ratio': aspectRatio,
          'style': style,
          'use_brand_ambassador': useBrandAmbassador,
          if (brandAmbassadorId != null)
            'brand_ambassador_id': brandAmbassadorId,
          if (branchId != null) 'branch_id': branchId,
        },
        idempotencyKey:
            'marketing-prompt-${DateTime.now().millisecondsSinceEpoch}',
        fromJson: (j) => Map<String, dynamic>.from(j as Map));
    return r.data ?? {};
  }

  Future<Map<String, dynamic>> startImageGeneration(String businessId,
      {required String prompt,
      required String aspectRatio,
      required String style,
      required int modelId,
      bool specializedPrompt = false,
      required bool useBrandAmbassador,
      String? brandAmbassadorId,
      String? branchId,
      DateTime? scheduledAt,
      Map<String, dynamic>? scheduleOptions}) async {
    final r = await _api.post<Map<String, dynamic>>(
        '/businesses/$businessId/images/generate',
        data: {
          'prompt': prompt,
          'aspect_ratio': aspectRatio,
          'style': style,
          'model_id': modelId,
          'async': scheduledAt == null,
          'specialized_prompt': specializedPrompt,
          'use_brand_ambassador': useBrandAmbassador,
          if (brandAmbassadorId != null)
            'brand_ambassador_id': brandAmbassadorId,
          if (branchId != null) 'branch_id': branchId,
          if (scheduledAt != null)
            'scheduled_at': scheduledAt.toUtc().toIso8601String(),
          ...?scheduleOptions,
        },
        idempotencyKey:
            'marketing-image-${DateTime.now().millisecondsSinceEpoch}',
        receiveTimeout: const Duration(seconds: 35),
        sendTimeout: const Duration(minutes: 1),
        fromJson: (j) => Map<String, dynamic>.from(j as Map));
    return r.data ?? {};
  }

  Future<Map<String, dynamic>> imageJobStatus(
      String businessId, String jobId) async {
    final poll = await _api.get<Map<String, dynamic>>(
        '/businesses/$businessId/image-jobs/$jobId',
        fromJson: (json) => Map<String, dynamic>.from(json as Map));
    return poll.data ?? {};
  }

  Future<Map<String, dynamic>> generateImage(String businessId,
      {required String prompt,
      required String aspectRatio,
      required String style,
      required int modelId,
      bool specializedPrompt = false,
      required bool useBrandAmbassador,
      String? brandAmbassadorId,
      String? branchId,
      DateTime? scheduledAt,
      Map<String, dynamic>? scheduleOptions}) async {
    final r = await _api.post<Map<String, dynamic>>(
        '/businesses/$businessId/images/generate',
        data: {
          'prompt': prompt,
          'aspect_ratio': aspectRatio,
          'style': style,
          'model_id': modelId,
          'async': scheduledAt == null,
          'specialized_prompt': specializedPrompt,
          'use_brand_ambassador': useBrandAmbassador,
          if (brandAmbassadorId != null)
            'brand_ambassador_id': brandAmbassadorId,
          if (branchId != null) 'branch_id': branchId,
          if (scheduledAt != null)
            'scheduled_at': scheduledAt.toUtc().toIso8601String(),
          ...?scheduleOptions,
        },
        idempotencyKey:
            'marketing-image-${DateTime.now().millisecondsSinceEpoch}',
        // Image providers commonly take 45-180 seconds. The global 25-second
        // timeout made a healthy, still-running generation appear offline.
        receiveTimeout: const Duration(minutes: 4),
        sendTimeout: const Duration(minutes: 1),
        fromJson: (j) => Map<String, dynamic>.from(j as Map));
    final data = r.data ?? {};
    final jobId = data['job_id'];
    if (jobId != null && data['status'] == 'queued') {
      for (var attempt = 0; attempt < 120; attempt++) {
        await Future<void>.delayed(const Duration(seconds: 3));
        Map<String, dynamic> status;
        try {
          final poll = await _api.get<Map<String, dynamic>>(
              '/businesses/$businessId/image-jobs/$jobId',
              fromJson: (json) => Map<String, dynamic>.from(json as Map));
          status = poll.data ?? {};
        } catch (_) {
          // A polling connection failure does not mean the background job failed.
          continue;
        }
        if (status['status'] == 'completed') {
          return Map<String, dynamic>.from(status['result'] as Map);
        }
        if (status['status'] == 'failed' || status['status'] == 'cancelled') {
          throw ImageGenerationFailure(status['message']?.toString() ??
              'We could not create your image. Please try again in a moment.');
        }
      }
      return {'status': 'processing', 'job_id': jobId};
    }
    return data;
  }

  Future<GeneratedImagesPage> generatedImagesPage(
    String businessId, {
    String? branchId,
    int page = 1,
    int limit = 20,
  }) async {
    final r = await _api.get<List<Map<String, dynamic>>>(
        '/businesses/$businessId/generated-images',
        queryParameters: {
          'page': page,
          'limit': limit,
          if (branchId != null) 'branch_id': branchId,
        },
        fromJson: (j) => (j as List)
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList());
    final pagination = Map<String, dynamic>.from(
        (r.meta?['pagination'] as Map?) ?? const <String, dynamic>{});
    final items = r.data ?? [];
    return GeneratedImagesPage(
      items: items,
      currentPage: int.tryParse('${pagination['current_page']}') ?? page,
      lastPage: int.tryParse('${pagination['last_page']}') ??
          (items.length < limit ? page : page + 1),
      total: int.tryParse('${pagination['total']}') ?? items.length,
      perPage: int.tryParse('${pagination['per_page']}') ?? limit,
    );
  }

  Future<List<Map<String, dynamic>>> generatedImages(String businessId,
      {String? branchId, int page = 1, int limit = 50}) async {
    final result = await generatedImagesPage(
      businessId,
      branchId: branchId,
      page: page,
      limit: limit,
    );
    return result.items;
  }

  Future<List<Map<String, dynamic>>> creativeCollection(String businessId,
      {required String mediaType, String? branchId}) async {
    final r = await _api.get<List<Map<String, dynamic>>>(
        '/businesses/$businessId/creative-collections',
        queryParameters: {
          'media_type': mediaType,
          if (branchId != null) 'branch_id': branchId,
        },
        fromJson: (j) => (j as List)
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList());
    return r.data ?? [];
  }

  Future<Map<String, dynamic>> uploadVideoReferenceImage(
    String businessId, {
    required String imagePath,
    String? branchId,
    String title = 'Video reference image',
  }) async {
    final response = await _api.postMultipart<Map<String, dynamic>>(
      '/businesses/$businessId/generated-assets/image',
      data: FormData.fromMap({
        'media': await MultipartFile.fromFile(imagePath),
        'title': title,
        if (branchId != null) 'branch_id': branchId,
      }),
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<void> uploadCreativeCollection({
    required String mediaType,
    required String title,
    required String mediaPath,
    required String originalPrompt,
    required String adaptivePromptTemplate,
    String? description,
    String? thumbnailPath,
    String? aspectRatio,
  }) async {
    await _api.postMultipart<Map<String, dynamic>>(
      '/admin/creative-collections',
      data: FormData.fromMap({
        'media_type': mediaType,
        'title': title,
        'description': description ?? '',
        'media': await MultipartFile.fromFile(mediaPath),
        if (thumbnailPath != null)
          'thumbnail': await MultipartFile.fromFile(thumbnailPath),
        'original_prompt': originalPrompt,
        'adaptive_prompt_template': adaptivePromptTemplate,
        if (aspectRatio != null) 'aspect_ratio': aspectRatio,
      }),
      fromJson: (j) => Map<String, dynamic>.from(j as Map),
    );
  }
}

class ImageGenerationFailure implements Exception {
  final String message;
  const ImageGenerationFailure(this.message);
  @override
  String toString() => message;
}
