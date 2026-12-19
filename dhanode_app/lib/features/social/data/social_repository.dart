import 'dart:io';
import 'dart:math';
import 'dart:typed_data';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart' show visibleForTesting;
import '../../../core/network/api_client.dart';
import '../../../core/network/api_exceptions.dart';

/// Sends the bytes [offset]..[end] of a video; reports that part's progress 0..1.
typedef VideoPartSender = Future<Map<String, dynamic>> Function(
    int offset, int end, void Function(double progress) progress);

/// A video part the server did not take; [retryAfter] comes from the server's Retry-After.
class UploadPartException extends ApiException {
  final Duration? retryAfter;
  UploadPartException(super.message, {super.statusCode, this.retryAfter});
}

/// Talks to the Dhanode Social API. Meta tokens and app secrets stay on the server.
class SocialRepository {
  final _api = ApiClient();

  /// Only these addresses may be opened for "Connect". Anything else the server
  /// might return is refused, so the app never opens an unexpected page.
  static const authorizePrefixes = {
    'instagram': ['https://www.instagram.com/oauth/authorize?'],
    'threads': [
      'https://threads.net/oauth/authorize?',
      'https://www.threads.net/oauth/authorize?',
      'https://www.threads.com/oauth/authorize?',
    ],
  };

  String base(String business) => '/businesses/$business/social';

  static Map<String, dynamic> map(dynamic json) =>
      json is Map ? Map<String, dynamic>.from(json) : <String, dynamic>{};

  static List<Map<String, dynamic>> list(dynamic json) => json is List
      ? json.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
      : <Map<String, dynamic>>[];

  Future<Map<String, dynamic>> get(String business, String path,
      {Map<String, dynamic>? query}) async {
    final r = await _api.get<Map<String, dynamic>>('${base(business)}$path',
        queryParameters: query, fromJson: map);
    return r.data ?? {};
  }

  /// For endpoints that answer with a list (calendar, messages).
  Future<List<Map<String, dynamic>>> getList(String business, String path,
      {Map<String, dynamic>? query}) async {
    final r = await _api.get<List<Map<String, dynamic>>>(
        '${base(business)}$path',
        queryParameters: query,
        fromJson: list);
    return r.data ?? [];
  }

  /// Returns the server's message and data, so the screen shows exactly what the server said.
  Future<({String? message, Map<String, dynamic> data})> post(
      String business, String path,
      [Map<String, dynamic>? data, String? idempotencyKey]) async {
    final r = await _api.post<Map<String, dynamic>>('${base(business)}$path',
        data: data ?? const {}, idempotencyKey: idempotencyKey, fromJson: map);
    return (message: r.message, data: r.data ?? <String, dynamic>{});
  }

  /// For actions that answer with a list (syncing several accounts).
  Future<({String? message, List<Map<String, dynamic>> data})> postList(
      String business, String path,
      [Map<String, dynamic>? data]) async {
    final r = await _api.post<List<Map<String, dynamic>>>('${base(business)}$path',
        data: data ?? const {}, fromJson: list);
    return (message: r.message, data: r.data ?? <Map<String, dynamic>>[]);
  }

  Future<({String? message, Map<String, dynamic> data})> put(
      String business, String path, Map<String, dynamic> data) async {
    final r = await _api.put<Map<String, dynamic>>('${base(business)}$path',
        data: data, fromJson: map);
    return (message: r.message, data: r.data ?? <String, dynamic>{});
  }

  Future<String?> delete(String business, String path) async {
    final r = await _api.delete<dynamic>('${base(business)}$path');
    return r.message;
  }

  /// The server binds the one-time sign-in state to this business and member.
  /// [anotherAccount] makes Instagram ask for its sign-in again, so a different account can be chosen
  /// (the same as "Add another Instagram account" on the website).
  Future<Uri> connectUrl(String business, String provider,
      {bool anotherAccount = false}) async {
    final r = await post(business, '/connect/$provider', {
      'client': 'mobile',
      if (anotherAccount) 'another_account': true,
    });
    final url = (r.data['url'] ?? '').toString();
    final uri = Uri.tryParse(url);
    if (provider == 'facebook') {
      if (uri != null &&
          uri.scheme == 'https' &&
          uri.host == 'www.facebook.com' &&
          uri.userInfo.isEmpty &&
          uri.port == 443 &&
          RegExp(r'^/v\d+\.\d+/dialog/oauth$').hasMatch(uri.path) &&
          uri.hasQuery) {
        return uri;
      }
      throw ApiException('Facebook sign-in could not be started.');
    }
    final allowed = authorizePrefixes[provider] ?? const <String>[];
    if (!allowed.any(url.startsWith)) {
      throw ApiException(
          '${provider == 'threads' ? 'Threads' : 'Instagram'} sign-in could not be started.');
    }
    return Uri.parse(url);
  }

  /// Photos already shown, so a list does not download them again (newest 60 kept).
  static final _photos = <String, Future<Uint8List>>{};

  /// A photo uploaded to a draft, read through Dhanode with the member's sign-in.
  /// Asked once per photo, even when the list and the preview show it at the same time.
  Future<Uint8List> mediaBytes(String business, String postId, String mediaId) {
    final key = '$business/$postId/$mediaId';
    final known = _photos[key];
    if (known != null) return known;
    if (_photos.length >= 60) _photos.remove(_photos.keys.first);
    final load = _photo('${base(business)}/posts/$postId/media/$mediaId/file');
    _photos[key] = load;
    // A photo that could not be loaded is asked again next time.
    load.then((_) {}, onError: (Object _) {
      _photos.remove(key);
    });
    return load;
  }

  Future<Uint8List> _photo(String path) async {
    try {
      final r = await _api.rawDio.get<List<int>>(path, options: Options(responseType: ResponseType.bytes));
      final bytes = Uint8List.fromList(r.data ?? const <int>[]);
      if (bytes.isEmpty) throw ApiException('The photo could not be loaded.');
      return bytes;
    } on DioException catch (e) {
      throw ApiException('The photo could not be loaded.', statusCode: e.response?.statusCode);
    }
  }

  /// Videos bigger than this go up in parts, the same as the website (a phone connection drops less
  /// of a 16 MB part than of a whole video, and servers refuse very large single requests).
  static const videoPartBytes = 16 * 1024 * 1024;
  static const minVideoPartBytes = 512 * 1024;
  static const maxVideoBytes = 1024 * 1024 * 1024;

  static bool isVideoName(String name) =>
      RegExp(r'\.(mp4|mov)$', caseSensitive: false).hasMatch(name);

  /// Uploads a photo or video to a saved draft. [onProgress] gets 0..1.
  /// A video over [videoPartBytes], or one the server refuses as too large, is sent in parts.
  Future<Map<String, dynamic>> upload(
      String business, String postId, String path, String name,
      {String role = 'item', void Function(double)? onProgress}) async {
    final video = role == 'item' && isVideoName(name);
    final size = await File(path).length();
    if (video && size > maxVideoBytes) {
      throw ApiException('Videos can be at most 1 GB.');
    }
    var partBytes = videoPartBytes;
    if (!video || size <= videoPartBytes) {
      try {
        return await _uploadWhole(business, postId, path, name, role, onProgress);
      } on ApiException catch (e) {
        if (e.statusCode != 413) rethrow;
        if (!video) {
          throw ApiException('$name exceeds the server upload limit. Choose a smaller file.',
              statusCode: 413);
        }
        partBytes = max(minVideoPartBytes, size ~/ 2);
      }
    }
    final upload = newUploadId();
    final file = await File(path).open();
    try {
      return await sendInParts(
        size: size,
        partBytes: partBytes,
        onProgress: onProgress,
        send: (offset, end, progress) async {
          await file.setPosition(offset);
          final bytes = await file.read(end - offset);
          return _uploadPart(business, postId, upload, bytes, offset, size, name, progress);
        },
      );
    } finally {
      await file.close();
    }
  }

  /// The 26 hex characters the server expects as the id of one video upload.
  static String newUploadId() {
    final random = Random.secure();
    return List.generate(13, (_) => random.nextInt(256).toRadixString(16).padLeft(2, '0')).join();
  }

  /// Sends a video part by part and returns the media the server made of it.
  /// The server answers each part with how much it has (`received`) and the last one with the media.
  /// A part the server finds too large is halved; a dropped connection, a server error or "too many
  /// requests" is tried again twice. Parts already received are never sent again.
  @visibleForTesting
  static Future<Map<String, dynamic>> sendInParts({
    required int size,
    required VideoPartSender send,
    int partBytes = videoPartBytes,
    void Function(double)? onProgress,
    Future<void> Function(Duration)? wait,
  }) async {
    final pause = wait ?? (Duration d) => Future<void>.delayed(d);
    var offset = 0, retries = 0, chunk = partBytes;
    while (offset < size) {
      final start = offset;
      final end = min(size, start + chunk);
      try {
        final result = await send(start, end, (p) => onProgress?.call((start + (end - start) * p) / size));
        if (result['id'] != null) return result;
        final received = (result['received'] as num?)?.toInt();
        if (received != end || received! >= size) {
          throw ApiException('The server did not finish the video upload. Choose the video again.');
        }
        offset = received;
        retries = 0;
      } on UploadPartException catch (e) {
        if (e.statusCode == 413) {
          if (end - start <= minVideoPartBytes) {
            throw ApiException('The server refused even the smallest video part. Ask the platform administrator to check the upload limit.',
                statusCode: 413);
          }
          chunk = max(minVideoPartBytes, (end - start) ~/ 2);
          continue;
        }
        final status = e.statusCode ?? 0;
        if ((status == 429 || status == 0 || status >= 500) && retries < 2) {
          retries++;
          await pause(status == 429 ? (e.retryAfter ?? const Duration(seconds: 60)) : Duration(seconds: retries));
          continue;
        }
        rethrow;
      }
    }
    throw ApiException('The server did not finish the video upload. Choose the video again.');
  }

  Future<Map<String, dynamic>> _uploadPart(String business, String postId, String upload, Uint8List bytes,
      int offset, int size, String name, void Function(double) progress) async {
    try {
      final response = await _api.rawDio.post<dynamic>('${base(business)}/posts/$postId/media/uploads/$upload',
          data: FormData.fromMap({
            'chunk': MultipartFile.fromBytes(bytes, filename: 'video-part'),
            'offset': offset,
            'size': size,
            'name': name,
          }),
          options: Options(
              contentType: 'multipart/form-data',
              sendTimeout: const Duration(minutes: 5),
              receiveTimeout: const Duration(minutes: 5)),
          onSendProgress: (sent, total) {
            if (total > 0) progress(sent / total);
          });
      return map(map(response.data)['data']);
    } on DioException catch (e) {
      final body = map(e.response?.data);
      final retryAfter = int.tryParse(e.response?.headers.value('retry-after') ?? '');
      throw UploadPartException(
          e.response == null
              ? 'No connection. $name was not uploaded.'
              : (body['message'] ?? '$name could not be uploaded (${e.response?.statusCode}).').toString(),
          statusCode: e.response?.statusCode,
          retryAfter: retryAfter == null ? null : Duration(seconds: retryAfter));
    }
  }

  Future<Map<String, dynamic>> _uploadWhole(String business, String postId, String path, String name,
      String role, void Function(double)? onProgress) async {
    try {
      final response = await _api.rawDio.post<dynamic>(
          '${base(business)}/posts/$postId/media',
          data: FormData.fromMap({
            'file': await MultipartFile.fromFile(path, filename: name),
            'role': role,
          }),
          options: Options(
              contentType: 'multipart/form-data',
              sendTimeout: const Duration(minutes: 15),
              receiveTimeout: const Duration(minutes: 15)),
          onSendProgress: (sent, total) {
            if (total > 0) onProgress?.call(sent / total);
          });
      return map(map(response.data)['data']);
    } on DioException catch (e) {
      final body = map(e.response?.data);
      throw ApiException(
          (body['message'] ?? 'The file could not be uploaded.').toString(),
          statusCode: e.response?.statusCode);
    }
  }
}
