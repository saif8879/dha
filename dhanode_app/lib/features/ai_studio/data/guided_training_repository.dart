import 'package:dio/dio.dart';

import '../../../core/network/api_client.dart';

class GuidedTrainingRepository {
  final _api = ApiClient();

  Future<Map<String, dynamic>> language(
      String businessId, String sessionId, String language) async {
    final response = await _api.put<Map<String, dynamic>>(
        '/businesses/$businessId/training-sessions/$sessionId/language',
        data: {'language': language},
        fromJson: (json) => Map<String, dynamic>.from(json as Map));
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> progress(String businessId,
      {String? branchId}) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$businessId/training-progress',
      queryParameters: {if (branchId != null) 'branch_id': branchId},
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> start(String businessId,
      {String? branchId}) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/training-sessions',
      data: {if (branchId != null) 'branch_id': branchId},
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<List<Map<String, dynamic>>> questions(
      String businessId, String sessionId) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$businessId/training-sessions/$sessionId/questions',
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return response.data ?? [];
  }

  Future<Map<String, dynamic>> answer(String businessId, String sessionId,
      int questionId, String answer) async {
    final response = await _api.put<Map<String, dynamic>>(
      '/businesses/$businessId/training-sessions/$sessionId/answers/$questionId',
      data: {
        'answers': [
          {'question_id': questionId, 'answer_text': answer}
        ]
      },
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<void> skip(String businessId, String sessionId, int questionId) async {
    await _api.put(
      '/businesses/$businessId/training-sessions/$sessionId/answers/$questionId',
      data: {
        'answers': [
          {
            'question_id': questionId,
            'answer_json': {'skipped': true}
          }
        ]
      },
    );
  }

  Future<Map<String, dynamic>> nextQuestion(String businessId, String sessionId,
      {String? languageCode}) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/training-sessions/$sessionId/next-question',
      data: {if (languageCode != null) 'language_code': languageCode},
      idempotencyKey:
          'training-next-$sessionId-${DateTime.now().millisecondsSinceEpoch ~/ 3000}',
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> uploadDocument(
    String businessId,
    String filePath, {
    String? branchId,
  }) async {
    final response = await _api.postMultipart<Map<String, dynamic>>(
      '/businesses/$businessId/knowledge-sources/upload',
      data: FormData.fromMap({
        'file': await MultipartFile.fromFile(filePath),
        if (branchId != null) 'branch_id': branchId,
      }),
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> publish(String businessId, String sessionId,
      {String? additionalInformation}) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/training-sessions/$sessionId/publish',
      data: {
        if (additionalInformation != null)
          'additional_information': additionalInformation
      },
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }
}
