import 'dart:typed_data';
import 'package:dio/dio.dart';
import '../../../core/network/api_client.dart';

class VoiceRepository {
  final _api = ApiClient();
  String base(String business) => '/businesses/$business/voice-calling';

  Future<Map<String, dynamic>> get(String business, String path,
      {Map<String, dynamic>? query}) async {
    final r = await _api.get<Map<String, dynamic>>('${base(business)}$path',
        queryParameters: query,
        fromJson: (j) => Map<String, dynamic>.from(j as Map));
    return r.data ?? {};
  }

  Future<Map<String, dynamic>> post(
      String business, String path, Map<String, dynamic> data) async {
    final r = await _api.post<Map<String, dynamic>>('${base(business)}$path',
        data: data, fromJson: (j) => Map<String, dynamic>.from(j as Map));
    return r.data ?? {};
  }

  Future<void> upload(
      String business, String name, String script, String path) async {
    await _api.postMultipart<Map<String, dynamic>>(
        '${base(business)}/templates',
        data: FormData.fromMap({
          'name': name,
          'script': script,
          'audio': await MultipartFile.fromFile(path)
        }),
        fromJson: (j) => Map<String, dynamic>.from(j as Map));
  }

  Future<Uint8List> export(
      String business, Map<String, dynamic> filters) async {
    final r = await _api.rawDio.get<List<int>>(
        '${base(business)}/reports/export',
        queryParameters: filters,
        options: Options(responseType: ResponseType.bytes));
    return Uint8List.fromList(r.data ?? []);
  }
}
