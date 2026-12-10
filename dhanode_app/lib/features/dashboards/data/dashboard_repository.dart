import '../../../core/network/api_client.dart';

class DashboardRepository {
  final _api = ApiClient();
  Future<Map<String, dynamic>> load({
    required String businessId,
    String? branchId,
    bool branchManager = false,
    bool employee = false,
  }) async =>
      (await _api.get<Map<String, dynamic>>(
        branchManager
            ? '/branch-manager/dashboard'
            : employee
                ? '/employee/dashboard'
                : '/business-owner/dashboard',
        headers: contextHeaders(businessId: businessId, branchId: branchId),
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      ))
          .data ??
      {};

  static Map<String, dynamic> contextHeaders({
    required String businessId,
    String? branchId,
  }) =>
      {
        'X-Business-Id': businessId,
        if (branchId != null && branchId.isNotEmpty) 'X-Branch-Id': branchId,
      };
}
