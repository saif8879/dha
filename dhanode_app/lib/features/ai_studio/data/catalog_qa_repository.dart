import 'package:dio/dio.dart';

import '../../../core/network/api_client.dart';
import '../../../core/storage/secure_storage_service.dart';

class CatalogQaRepository {
  final _api = ApiClient();
  final _storage = StorageService();

  String get _business {
    final value = _storage.getActiveBusinessId();
    if (value == null || value.isEmpty) {
      throw Exception('Select a business first.');
    }
    return value;
  }

  String? get activeBranch => _storage.getActiveBranchId();
  String? get activeBranchName => _storage.getActiveBranchName();

  Future<List<Map<String, dynamic>>> products(
      {String? search, String? category, String? branchId}) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$_business/catalog/products',
      queryParameters: {
        if (search?.isNotEmpty == true) 'search': search,
        if (category?.isNotEmpty == true) 'category': category,
        if (branchId?.isNotEmpty == true) 'branch_id': branchId,
        'limit': 100
      },
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return response.data ?? [];
  }

  Future<void> saveProduct(Map<String, dynamic> data,
      {String? publicId,
      String? imagePath,
      String? imageName,
      bool removeImage = false}) async {
    final path =
        '/businesses/$_business/catalog/products${publicId == null ? '' : '/$publicId'}';
    if (imagePath != null || removeImage) {
      final form = FormData();
      if (publicId != null) form.fields.add(const MapEntry('_method', 'PUT'));
      for (final entry in data.entries) {
        if (entry.value == null) continue;
        if (entry.value is List) {
          for (final value in entry.value as List) {
            form.fields.add(MapEntry('${entry.key}[]', value.toString()));
          }
        } else {
          form.fields.add(MapEntry(entry.key, entry.value.toString()));
        }
      }
      if (removeImage) {
        form.fields.add(const MapEntry('remove_image', '1'));
      }
      if (imagePath != null) {
        form.files.add(MapEntry(
            'image',
            await MultipartFile.fromFile(imagePath,
                filename: imageName ?? 'product-image.jpg')));
      }
      await _api.postMultipart(path, data: form);
      return;
    }
    if (publicId == null) {
      await _api.post(path, data: data);
    } else {
      await _api.put(path, data: data);
    }
  }

  Future<List<Map<String, dynamic>>> qaEntries(
      {String? search, String? branchId}) async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/$_business/business-qa',
      queryParameters: {
        if (search?.isNotEmpty == true) 'search': search,
        if (branchId?.isNotEmpty == true) 'branch_id': branchId
      },
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return response.data ?? [];
  }

  Future<Map<String, dynamic>> suggestAnswer(String question,
      {String? branchId}) async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/$_business/business-qa/suggest',
      data: {'question': question, if (branchId != null) 'branch_id': branchId},
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? {};
  }

  Future<void> createQa(String question, String answer,
      {String? branchId}) async {
    await _api.post('/businesses/$_business/business-qa', data: {
      'question': question,
      'answer': answer,
      if (branchId != null) 'branch_id': branchId
    });
  }

  Future<void> updateQa(String publicId, String question, String answer) async {
    await _api.put('/businesses/$_business/business-qa/$publicId',
        data: {'question': question, 'answer': answer});
  }
}
