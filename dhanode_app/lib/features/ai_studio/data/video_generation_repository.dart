import '../../../core/network/api_client.dart';

class VideoGenerationRepository {
  final _api = ApiClient();

  Future<Map<String, dynamic>> configuration(String businessId) async =>
      (await _api.get<Map<String, dynamic>>(
              '/businesses/$businessId/video-generation/configuration',
              fromJson: (json) => Map<String, dynamic>.from(json as Map)))
          .data ??
      {};

  Future<Map<String, dynamic>> motionConfiguration(String businessId) async =>
      (await _api.get<Map<String, dynamic>>(
              '/businesses/$businessId/motion-studio/configuration',
              fromJson: (json) => Map<String, dynamic>.from(json as Map)))
          .data ??
      {};

  Future<Map<String, dynamic>> motionQuote(
          String businessId, Map<String, dynamic> data) async =>
      (await _api.post<Map<String, dynamic>>(
              '/businesses/$businessId/motion-studio/quote',
              data: data,
              idempotencyKey:
                  'motion-quote-${DateTime.now().millisecondsSinceEpoch}',
              fromJson: (json) => Map<String, dynamic>.from(json as Map)))
          .data ??
      {};

  Future<Map<String, dynamic>> generateMotion(
          String businessId, Map<String, dynamic> data) async =>
      (await _api.post<Map<String, dynamic>>(
              '/businesses/$businessId/motion-studio/generate',
              data: data,
              idempotencyKey:
                  'motion-generate-${DateTime.now().millisecondsSinceEpoch}',
              fromJson: (json) => Map<String, dynamic>.from(json as Map)))
          .data ??
      {};

  Future<Map<String, dynamic>> generate(String businessId,
          {required String prompt,
          required String aspectRatio,
          required int modelId,
          String? branchId,
          String? sourceAssetId,
          int durationSeconds = 5,
          String resolution = '720p',
          String inputMode = 'standard',
          bool generateAudio = true,
          String? cameraMotion,
          List<String> referenceAssetIds = const [],
          DateTime? scheduledAt,
          Map<String, dynamic>? scheduleOptions,
          bool useBrandAmbassador = false,
          String? brandAmbassadorId}) async =>
      (await _api.post<Map<String, dynamic>>(
              '/businesses/$businessId/videos/generate',
              data: {
                'prompt': prompt,
                'aspect_ratio': aspectRatio,
                'model_id': modelId,
                if (branchId != null) 'branch_id': branchId,
                if (sourceAssetId != null) 'source_asset_id': sourceAssetId,
                'duration_seconds': durationSeconds,
                'resolution': resolution,
                'input_mode': inputMode,
                'generate_audio': generateAudio,
                if (cameraMotion != null) 'camera_motion': cameraMotion,
                if (referenceAssetIds.isNotEmpty)
                  'reference_asset_ids': referenceAssetIds,
                if (scheduledAt != null)
                  'scheduled_at': scheduledAt.toUtc().toIso8601String(),
                ...?scheduleOptions,
                if (scheduledAt != null) 'auto_prompt': false,
                'use_brand_ambassador': useBrandAmbassador,
                if (brandAmbassadorId != null)
                  'brand_ambassador_id': brandAmbassadorId,
              },
              idempotencyKey:
                  'marketing-video-${DateTime.now().millisecondsSinceEpoch}',
              // APIMart may need extra time to accept image/reference uploads.
              // Once accepted, rendering continues asynchronously on the server.
              sendTimeout: const Duration(minutes: 3),
              receiveTimeout: const Duration(minutes: 3),
              fromJson: (json) => Map<String, dynamic>.from(json as Map)))
          .data ??
      {};

  Future<Map<String, dynamic>> status(
          String businessId, String assetId) async =>
      (await _api.get<Map<String, dynamic>>(
              '/businesses/$businessId/videos/$assetId/status',
              fromJson: (json) => Map<String, dynamic>.from(json as Map)))
          .data ??
      {};

  Future<List<Map<String, dynamic>>> generatedVideos(String businessId,
          {String? branchId}) async =>
      (await _api.get<List<Map<String, dynamic>>>(
              '/businesses/$businessId/generated-videos',
              queryParameters: {'include_pending': true, if (branchId != null) 'branch_id': branchId},
              fromJson: (json) => (json as List)
                  .map((item) => Map<String, dynamic>.from(item as Map))
                  .toList()))
          .data ??
      [];

  Future<List<Map<String, dynamic>>> scheduled(String businessId) async =>
      (await _api.get<List<Map<String, dynamic>>>(
              '/businesses/$businessId/scheduled-generations',
              fromJson: (json) => (json as List)
                  .map((item) => Map<String, dynamic>.from(item as Map))
                  .toList()))
          .data ??
      [];

  Future<void> cancelScheduled(String businessId, String jobId) async =>
      _api.delete('/businesses/$businessId/scheduled-generations/$jobId');
}
