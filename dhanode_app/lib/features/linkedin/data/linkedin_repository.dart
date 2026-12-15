import 'package:dio/dio.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_exceptions.dart';

/// Talks to the Dhanode LinkedIn API. The app never sees LinkedIn tokens or the
/// app secret: LinkedIn is only ever called by the Dhanode server.
class LinkedInRepository {
  final _api = ApiClient();

  /// Only this address may be opened for "Connect LinkedIn".
  static const authorizePrefix =
      'https://www.linkedin.com/oauth/v2/authorization?';

  String base(String business) => '/businesses/$business/linkedin';

  Map<String, dynamic> _map(dynamic json) =>
      json is Map ? Map<String, dynamic>.from(json) : <String, dynamic>{};

  Future<Map<String, dynamic>> get(String business, String path,
      {Map<String, dynamic>? query}) async {
    final r = await _api.get<Map<String, dynamic>>('${base(business)}$path',
        queryParameters: query, fromJson: _map);
    return r.data ?? {};
  }

  /// Returns the server's message and data, so the screen can show exactly what the server said.
  Future<({String? message, Map<String, dynamic> data})> post(
      String business, String path,
      [Map<String, dynamic>? data, String? idempotencyKey]) async {
    final r = await _api.post<Map<String, dynamic>>('${base(business)}$path',
        data: data ?? const {}, idempotencyKey: idempotencyKey, fromJson: _map);
    return (message: r.message, data: r.data ?? <String, dynamic>{});
  }

  Future<({String? message, Map<String, dynamic> data})> put(
      String business, String path, Map<String, dynamic> data) async {
    final r = await _api.put<Map<String, dynamic>>('${base(business)}$path',
        data: data, fromJson: _map);
    return (message: r.message, data: r.data ?? <String, dynamic>{});
  }

  Future<String?> delete(String business, String path) async {
    final r = await _api.delete<dynamic>('${base(business)}$path');
    return r.message;
  }

  /// Starts LinkedIn sign-in for the app. The server binds the one-time state to
  /// this business and member; LinkedIn returns to the server, never to the app.
  Future<Uri> connectUrl(String business) async {
    final r = await post(business, '/connect', {'client': 'mobile'});
    final url = (r.data['url'] ?? '').toString();
    if (!url.startsWith(authorizePrefix)) {
      throw ApiException('LinkedIn sign-in could not be started.');
    }
    return Uri.parse(url);
  }

  /// Uploads a photo, video or document to a saved draft. [onProgress] gets 0..1.
  Future<Map<String, dynamic>> upload(
      String business, String postId, String path, String name,
      {String? altText, void Function(double)? onProgress}) async {
    try {
      final response = await _api.rawDio.post<dynamic>(
          '${base(business)}/posts/$postId/media',
          data: FormData.fromMap({
            'file': await MultipartFile.fromFile(path, filename: name),
            if (altText != null && altText.trim().isNotEmpty)
              'alt_text': altText.trim(),
          }),
          options: Options(
              contentType: 'multipart/form-data',
              sendTimeout: const Duration(minutes: 15),
              receiveTimeout: const Duration(minutes: 15)),
          onSendProgress: (sent, total) {
            if (total > 0) onProgress?.call(sent / total);
          });
      final body = _map(response.data);
      return _map(body['data']);
    } on DioException catch (e) {
      final body = _map(e.response?.data);
      throw ApiException(
          (body['message'] ?? 'The file could not be uploaded.').toString(),
          statusCode: e.response?.statusCode);
    }
  }
}
