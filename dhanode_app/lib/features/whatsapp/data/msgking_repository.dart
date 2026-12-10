import 'dart:typed_data';

import 'package:dio/dio.dart';

import '../../../core/network/api_client.dart';

class MsgKingRepository {
  final ApiClient _api = ApiClient();

  Future<Map<String, dynamic>> overview(String businessId,
      {String? wabaId}) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$businessId/msgking',
      queryParameters: {
        if (wabaId != null && wabaId.isNotEmpty) 'waba_id': wabaId,
      },
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<List<Map<String, dynamic>>> chats(String businessId, String wabaId,
      {int offset = 0}) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$businessId/msgking/chats',
      queryParameters: {'waba_id': wabaId, 'offset': offset},
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return response.data ?? [];
  }

  Future<List<Map<String, dynamic>>> messages(
      String businessId, String wabaId, String phone) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$businessId/msgking/messages',
      queryParameters: {'waba_id': wabaId, 'phone_number': phone},
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return response.data ?? [];
  }

  Future<Map<String, dynamic>> send(
      String businessId, String wabaId, String to, String message) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/msgking/send',
      data: {
        'waba_id': wabaId,
        'to': to,
        'message': message,
        'session_confirmed': true,
      },
      idempotencyKey: DateTime.now().microsecondsSinceEpoch.toString(),
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> bulk(
    String businessId, {
    required String name,
    required String wabaId,
    required String recipients,
    required String message,
    String? scheduledAt,
    String? filePath,
    required bool consentConfirmed,
    required bool sessionConfirmed,
  }) async {
    final data = <String, dynamic>{
      'name': name,
      'waba_id': wabaId,
      'recipients': recipients,
      'message': message,
      'consent_confirmed': consentConfirmed ? '1' : '0',
      'session_confirmed': sessionConfirmed ? '1' : '0',
      if (scheduledAt != null && scheduledAt.isNotEmpty)
        'scheduled_at': scheduledAt,
      if (filePath != null)
        'recipients_file': await MultipartFile.fromFile(filePath),
    };
    final response = await _api.postMultipart<Map<String, dynamic>>(
      '/businesses/$businessId/msgking/bulk',
      data: FormData.fromMap(data),
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> campaign(
      String businessId, String campaignId) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$businessId/msgking/campaigns/$campaignId',
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Uint8List> exportCampaign(String businessId, String campaignId) async {
    final response = await _api.rawDio.get<List<int>>(
      '/businesses/$businessId/msgking/campaigns/$campaignId/export',
      options: Options(responseType: ResponseType.bytes),
    );
    return Uint8List.fromList(response.data ?? const []);
  }

  Future<Map<String, dynamic>> settings(
    String businessId, {
    String? readKey,
    String? replyKey,
    String? webhookSecret,
    List<String>? allowedWabas,
  }) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/msgking/settings',
      data: {
        if (readKey?.trim().isNotEmpty == true) 'read_api_key': readKey!.trim(),
        if (replyKey?.trim().isNotEmpty == true)
          'reply_api_key': replyKey!.trim(),
        if (webhookSecret?.trim().isNotEmpty == true)
          'webhook_secret': webhookSecret!.trim(),
        if (allowedWabas != null) 'allowed_waba_ids': allowedWabas,
      },
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }
}
