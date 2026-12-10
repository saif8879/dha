import 'package:dio/dio.dart';
import '../../../core/network/api_client.dart';
import 'connected_accounts.dart';

class WhatsAppRepository {
  final ApiClient _api = ApiClient();

  Future<List<Map<String, dynamic>>> conversations(String businessId,
      {String filter = 'all',
      String? branchId,
      bool businessLevel = false,
      String? accountId}) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$businessId/conversations',
      queryParameters: {
        'filter': filter,
        'limit': 100,
        if (branchId != null) 'branch_id': branchId,
        if (businessLevel) 'business_level': 1,
        if (accountId != null) 'account_id': accountId,
      },
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return response.data ?? [];
  }

  Future<List<Map<String, dynamic>>> messages(
      String businessId, String conversationId) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$businessId/conversations/$conversationId/messages',
      queryParameters: {'limit': 100},
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return (response.data ?? []).reversed.toList();
  }

  Future<Map<String, dynamic>> conversation(
      String businessId, String conversationId) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$businessId/conversations/$conversationId',
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> media(
      String businessId, String conversationId, String messageId) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$businessId/conversations/$conversationId/messages/$messageId/media',
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<void> markRead(String businessId, String conversationId) =>
      _api.post('/businesses/$businessId/conversations/$conversationId/read');

  Future<Map<String, dynamic>> sendText(
      String businessId, String conversationId, String text) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/conversations/$conversationId/messages',
      data: {'text': text},
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> sendAttachment(
      String businessId, String conversationId, String path, String fileName,
      {String? caption, String? replyToMessageId}) async {
    final response = await _api.postMultipart<Map<String, dynamic>>(
      '/businesses/$businessId/conversations/$conversationId/messages',
      data: FormData.fromMap({
        'file': await MultipartFile.fromFile(path, filename: fileName),
        if (caption?.trim().isNotEmpty == true) 'caption': caption!.trim(),
        if (replyToMessageId != null) 'reply_to_message_id': replyToMessageId,
      }),
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<void> setHandlingMode(
          String businessId, String conversationId, bool human) =>
      _api.post(
        '/businesses/$businessId/conversations/$conversationId/${human ? 'takeover' : 'release-to-ai'}',
      );

  Future<List<Map<String, dynamic>>> accounts(String businessId,
      {String? branchId, bool businessLevel = false}) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$businessId/whatsapp/accounts',
      queryParameters: {
        if (branchId != null) 'branch_id': branchId,
        if (businessLevel) 'business_level': 1,
      },
      fromJson: (json) => (json as List)
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList(),
    );
    return connectedWhatsAppAccounts(response.data ?? []);
  }

  Future<Map<String, dynamic>> syncAccount(
      String businessId, String accountId) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/whatsapp/accounts/$accountId/sync',
      idempotencyKey:
          'wa-sync-$accountId-${DateTime.now().millisecondsSinceEpoch ~/ 5000}',
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> disconnectAccount(
      String businessId, String accountId) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/whatsapp/accounts/$accountId/disconnect',
      data: {'confirmation': true},
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> aiAutoReply(String businessId,
      {String? branchId}) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$businessId/ai/auto-reply',
      queryParameters: {if (branchId != null) 'branch_id': branchId},
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> setAiAutoReply(String businessId, bool enabled,
      {String? branchId}) async {
    final response = await _api.put<Map<String, dynamic>>(
      '/businesses/$businessId/ai/auto-reply',
      data: {
        'enabled': enabled,
        if (branchId != null) 'branch_id': branchId,
      },
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> createQrSession(String businessId,
      {String? branchId}) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/whatsapp/embedded-signup/session',
      data: {if (branchId != null) 'branch_id': branchId},
      idempotencyKey: DateTime.now().microsecondsSinceEpoch.toString(),
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<Map<String, dynamic>> connectionStatus(
      String businessId, String sessionToken) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$businessId/whatsapp/embedded-signup/complete',
      data: {'session_token': sessionToken},
      idempotencyKey:
          'wa-status-$sessionToken-${DateTime.now().millisecondsSinceEpoch ~/ 3000}',
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }
}
