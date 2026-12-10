import '../../../core/network/api_client.dart';

class AppDataRepository {
  final ApiClient _api = ApiClient();

  Future<List<Map<String, dynamic>>> notifications(
      {bool unreadOnly = false}) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
        '/notifications',
        queryParameters: {
          'unread_only': unreadOnly ? 1 : 0,
          'limit': 100,
        },
        fromJson: (json) => (json as List)
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList());
    return response.data ?? [];
  }

  Future<List<Map<String, dynamic>>> notificationPreferences() async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/notification-preferences',
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return response.data ?? [];
  }

  Future<void> updateNotificationPreferences(
          List<Map<String, dynamic>> preferences) =>
      _api.put('/notification-preferences', data: {'preferences': preferences});

  Future<void> updateAppearance({required String theme, String? locale}) =>
      _api.put('/me/appearance', data: {
        'theme': theme,
        if (locale != null) 'locale': locale,
      });

  Future<Map<String, dynamic>> updateProfile({
    required String name,
    String? email,
    String? mobile,
    String mobileCountryCode = '+91',
    String? timezone,
  }) async =>
      (await _api.put<Map<String, dynamic>>(
        '/me/profile',
        data: {
          'name': name,
          'email': email,
          'mobile': mobile,
          'mobile_country_code': mobileCountryCode,
          if (timezone != null) 'timezone': timezone,
        },
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      ))
          .data ??
      {};
  Future<void> readNotification(String id) =>
      _api.post('/notifications/$id/read');
  Future<void> readAllNotifications() => _api.post('/notifications/read-all');
  Future<Map<String, dynamic>> setupTwoFactor() async =>
      (await _api.post<Map<String, dynamic>>('/me/2fa/setup',
              fromJson: (json) => Map<String, dynamic>.from(json as Map)))
          .data ??
      {};
  Future<Map<String, dynamic>> securityStatus() async =>
      (await _api.get<Map<String, dynamic>>('/me/security',
              fromJson: (json) => Map<String, dynamic>.from(json as Map)))
          .data ??
      {};
  Future<void> verifyTwoFactor(String code) =>
      _api.post('/me/2fa/verify', data: {'code': code});
  Future<void> disableTwoFactor({String? password, String? code}) =>
      _api.delete('/me/2fa', data: {
        if (password != null) 'password': password,
        if (code != null) 'code': code
      });
  Future<List<Map<String, dynamic>>> activeSessions() async =>
      (await _api.get<List<Map<String, dynamic>>>('/me/sessions',
              fromJson: (json) => (json as List)
                  .map((e) => Map<String, dynamic>.from(e as Map))
                  .toList()))
          .data ??
      [];
  Future<void> revokeSession(String id) => _api.delete('/me/sessions/$id');
  Future<void> revokeOtherSessions() => _api.delete('/me/sessions/others');
  Future<void> registerPushToken(
          String token, String platform, String deviceUuid) =>
      _api.put('/me/push-token', data: {
        'push_token': token,
        'platform': platform,
        'device_uuid': deviceUuid
      });
}
