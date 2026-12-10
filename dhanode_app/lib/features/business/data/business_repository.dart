import 'package:dio/dio.dart';
import '../../../core/models/business_model.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';

class BusinessRepository {
  final ApiClient _apiClient = ApiClient();

  Future<ApiResponse<BusinessModel>> getBusiness(String businessId) async {
    return _apiClient.get<BusinessModel>(
      '/businesses/$businessId',
      fromJson: (json) => BusinessModel.fromJson(json as Map<String, dynamic>),
    );
  }

  // Screen 014: Profile completion
  Future<ApiResponse<Map<String, dynamic>>> getProfileCompletion(
      String businessId) async {
    return await _apiClient.get<Map<String, dynamic>>(
      '/businesses/$businessId/profile-completion',
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 015: Start website scan
  Future<ApiResponse<Map<String, dynamic>>> startWebsiteScan({
    required String businessId,
    required String url,
  }) async {
    return await _apiClient.post<Map<String, dynamic>>(
      '/businesses/$businessId/website-scan',
      data: {'url': url},
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 016: Get scan results & approve
  Future<ApiResponse<Map<String, dynamic>>> getWebsiteScanResults({
    required String businessId,
    required String jobId,
  }) async {
    return await _apiClient.get<Map<String, dynamic>>(
      '/businesses/$businessId/website-scan/$jobId/results',
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  Future<ApiResponse<dynamic>> approveWebsiteScanResults({
    required String businessId,
    required String jobId,
    required Map<String, dynamic> approvedData,
  }) async {
    return await _apiClient.post(
      '/businesses/$businessId/website-scan/$jobId/approve',
      data: approvedData,
    );
  }

  // Screen 017-018: Update business profile, address, working hours
  Future<ApiResponse<BusinessModel>> updateBusiness({
    required String businessId,
    required Map<String, dynamic> data,
  }) async {
    return await _apiClient.put<BusinessModel>(
      '/businesses/$businessId',
      data: data,
      fromJson: (json) => BusinessModel.fromJson(json as Map<String, dynamic>),
    );
  }

  Future<ApiResponse<dynamic>> updateAddress({
    required String businessId,
    required Map<String, dynamic> addressData,
  }) async {
    return await _apiClient.put('/businesses/$businessId/address',
        data: addressData);
  }

  Future<ApiResponse<dynamic>> updateWorkingHours({
    required String businessId,
    required Map<String, dynamic> workingHours,
  }) async {
    return await _apiClient.put('/businesses/$businessId/working-hours',
        data: workingHours);
  }

  // Screen 019-020: Business List & Create
  Future<ApiResponse<List<BusinessModel>>> getBusinesses() async {
    return await _apiClient.get<List<BusinessModel>>(
      '/businesses',
      fromJson: (json) {
        if (json is List) {
          return json
              .map((item) =>
                  BusinessModel.fromJson(item as Map<String, dynamic>))
              .toList();
        }
        return [];
      },
    );
  }

  Future<ApiResponse<Map<String, dynamic>>> getBootstrapOptions() async {
    return _apiClient.get<Map<String, dynamic>>(
      '/bootstrap',
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  Future<ApiResponse<BusinessModel>> createBusiness({
    required String name,
    required String categoryPublicId,
    String? address,
    String? legalName,
    String? description,
    String? website,
    String? email,
    String? phoneCountryCode,
    String? phone,
    String? gstNumber,
    String? registrationNumber,
  }) async {
    return _apiClient.post<BusinessModel>(
      '/businesses',
      data: {
        'name': name,
        'category_public_id': categoryPublicId,
        if (address != null) 'address': address,
        if (legalName != null) 'legal_name': legalName,
        if (description != null) 'description': description,
        if (website != null) 'website_url': website,
        if (email != null) 'email': email,
        if (phoneCountryCode != null) 'phone_country_code': phoneCountryCode,
        if (phone != null) 'phone': phone,
        if (gstNumber != null) 'gst_number': gstNumber,
        if (registrationNumber != null)
          'registration_number': registrationNumber,
      },
      fromJson: (json) => BusinessModel.fromJson(json as Map<String, dynamic>),
    );
  }

  Future<ApiResponse<Map<String, dynamic>>> uploadBusinessLogo({
    required String businessId,
    required List<int> bytes,
    required String fileName,
  }) {
    return _apiClient.postMultipart<Map<String, dynamic>>(
      '/businesses/$businessId/logo',
      data: FormData.fromMap({
        'logo': MultipartFile.fromBytes(bytes, filename: fileName),
      }),
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  Future<ApiResponse<dynamic>> deleteBusiness(String businessId) {
    return _apiClient.delete('/businesses/$businessId');
  }

  // Screen 021: Settings
  Future<ApiResponse<Map<String, dynamic>>> getSettings(
      String businessId) async {
    return await _apiClient.get<Map<String, dynamic>>(
      '/businesses/$businessId/settings',
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  Future<ApiResponse<dynamic>> updateSettings({
    required String businessId,
    required Map<String, dynamic> settings,
  }) async {
    return await _apiClient.put('/businesses/$businessId/settings',
        data: settings);
  }

  // Screen 022-024: Branches
  Future<ApiResponse<List<BranchModel>>> getBranches(String businessId) async {
    return await _apiClient.get<List<BranchModel>>(
      '/businesses/$businessId/branches',
      fromJson: (json) {
        if (json is List) {
          return json
              .map((item) => BranchModel.fromJson(item as Map<String, dynamic>))
              .toList();
        }
        return [];
      },
    );
  }

  Future<ApiResponse<BranchModel>> getBranch({
    required String businessId,
    required String branchId,
  }) {
    return _apiClient.get<BranchModel>(
      '/businesses/$businessId/branches/$branchId',
      fromJson: (json) => BranchModel.fromJson(json as Map<String, dynamic>),
    );
  }

  Future<ApiResponse<BranchModel>> createBranch({
    String? address,
    required String businessId,
    required String name,
    String? email,
    String? phoneCountryCode,
    String? phone,
    String? description,
    bool isHeadquarters = false,
  }) {
    return _apiClient.post<BranchModel>(
      '/businesses/$businessId/branches',
      data: {
        if (address != null) 'address': address,
        'name': name,
        if (email != null) 'email': email,
        if (phoneCountryCode != null) 'phone_country_code': phoneCountryCode,
        if (phone != null) 'phone': phone,
        if (description != null) 'description': description,
        'is_head_office': isHeadquarters,
      },
      fromJson: (json) => BranchModel.fromJson(json as Map<String, dynamic>),
    );
  }

  Future<ApiResponse<BranchModel>> updateBranchStatus({
    required String businessId,
    required String branchId,
    required bool active,
  }) {
    return _apiClient.put<BranchModel>(
      '/businesses/$businessId/branches/$branchId',
      data: {'status': active ? 'active' : 'inactive'},
      fromJson: (json) => BranchModel.fromJson(json as Map<String, dynamic>),
    );
  }

  Future<ApiResponse<dynamic>> deleteBranch({
    required String businessId,
    required String branchId,
  }) async {
    return await _apiClient
        .delete('/businesses/$businessId/branches/$branchId');
  }
}
