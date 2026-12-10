import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';

class TeamRepository {
  final ApiClient _api = ApiClient();

  Future<ApiResponse<List<Map<String, dynamic>>>> employees(
    String businessId, {
    String? branchId,
    int? roleId,
    String? search,
  }) =>
      _api.get<List<Map<String, dynamic>>>(
        '/businesses/$businessId/employees',
        queryParameters: {
          if (branchId != null) 'branch_id': branchId,
          if (roleId != null) 'role_id': roleId,
          if (search != null && search.trim().isNotEmpty)
            'search': search.trim(),
        },
        fromJson: (json) => (json as List)
            .map((item) => Map<String, dynamic>.from(item as Map))
            .toList(),
      );

  Future<ApiResponse<List<Map<String, dynamic>>>> roles(String businessId) =>
      _api.get<List<Map<String, dynamic>>>(
        '/businesses/$businessId/roles',
        fromJson: (json) => (json as List)
            .map((item) => Map<String, dynamic>.from(item as Map))
            .toList(),
      );

  Future<ApiResponse<List<Map<String, dynamic>>>> permissions() =>
      _api.get<List<Map<String, dynamic>>>(
        '/permissions',
        fromJson: (json) => (json as List)
            .map((item) => Map<String, dynamic>.from(item as Map))
            .toList(),
      );

  Future<ApiResponse<Map<String, dynamic>>> invite({
    required String businessId,
    required String email,
    required int roleId,
    required List<String> branchIds,
    required bool wholeBusinessAccess,
    String? name,
    String? mobile,
    String? designation,
  }) =>
      _api.post<Map<String, dynamic>>(
        '/businesses/$businessId/employees/invite',
        data: {
          'email': email.trim().toLowerCase(),
          'role_id': roleId,
          'branch_public_ids': branchIds,
          'branch_access_scope': wholeBusinessAccess ? 'business' : 'selected',
          if (name != null && name.trim().isNotEmpty) 'name': name.trim(),
          if (mobile != null && mobile.trim().isNotEmpty)
            'mobile': mobile.trim(),
          if (designation != null && designation.trim().isNotEmpty)
            'designation': designation.trim(),
        },
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );

  Future<ApiResponse<Map<String, dynamic>>> createRole({
    required String businessId,
    required String name,
    required String scopeType,
    required List<int> permissionIds,
    String? branchId,
    String? description,
  }) =>
      _api.post<Map<String, dynamic>>(
        '/businesses/$businessId/roles',
        data: {
          'name': name.trim(),
          'scope_type': scopeType,
          'permission_ids': permissionIds,
          if (scopeType == 'branch' && branchId != null) 'branch_id': branchId,
          if (description != null && description.trim().isNotEmpty)
            'description': description.trim(),
        },
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );

  Future<ApiResponse<Map<String, dynamic>>> updateRole({
    required String businessId,
    required int roleId,
    required String name,
    required String scopeType,
    required List<int> permissionIds,
    String? branchId,
    String? description,
  }) =>
      _api.put<Map<String, dynamic>>(
        '/businesses/$businessId/roles/$roleId',
        data: {
          'name': name.trim(),
          'scope_type': scopeType,
          'permission_ids': permissionIds,
          if (scopeType == 'branch' && branchId != null) 'branch_id': branchId,
          'description': description?.trim(),
        },
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );
}
