import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';
import 'lead_model.dart';

class LeadRepository {
  final ApiClient _apiClient = ApiClient();
  Future<ApiResponse<Map<String, dynamic>>> createLead({
    required String businessId,
    required String firstName,
    String? lastName,
    String? email,
    String? mobile,
    String mobileCountryCode = '+91',
    String? companyName,
    required String requirement,
    String? branchId,
    String? pipelineId,
    int? stageId,
    int? statusId,
    int? sourceId,
    String? assignedToId,
    double? budgetMin,
    double? budgetMax,
    String currency = 'INR',
    String? location,
    String? expectedPurchaseAt,
    String priority = 'NORMAL',
    String? nextFollowUp,
  }) =>
      _apiClient.post<Map<String, dynamic>>(
        '/businesses/$businessId/leads',
        data: {
          'first_name': firstName.trim(),
          if (lastName?.trim().isNotEmpty == true)
            'last_name': lastName!.trim(),
          if (email?.trim().isNotEmpty == true) 'email': email!.trim(),
          if (mobile?.trim().isNotEmpty == true) 'mobile': mobile!.trim(),
          'mobile_country_code': mobileCountryCode,
          if (companyName?.trim().isNotEmpty == true)
            'company_name': companyName!.trim(),
          'requirement': requirement.trim(),
          if (branchId != null) 'branch_id': branchId,
          if (pipelineId != null) 'pipeline_id': pipelineId,
          if (stageId != null) 'stage_id': stageId,
          if (statusId != null) 'status_id': statusId,
          if (sourceId != null) 'source_id': sourceId,
          if (assignedToId != null) 'assigned_to_id': assignedToId,
          if (budgetMin != null) 'budget_min': budgetMin,
          if (budgetMax != null) 'budget_max': budgetMax,
          'currency': currency,
          if (location?.trim().isNotEmpty == true) 'location': location!.trim(),
          if (expectedPurchaseAt != null)
            'expected_purchase_at': expectedPurchaseAt,
          'priority': priority,
          if (nextFollowUp != null) 'next_follow_up': nextFollowUp,
        },
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );

  Future<ApiResponse<Map<String, dynamic>>> mergeLead({
    required String businessId,
    required String sourceLeadId,
    required String targetLeadId,
  }) =>
      _apiClient.post<Map<String, dynamic>>(
        '/businesses/$businessId/leads/$sourceLeadId/merge',
        data: {'target_lead_id': targetLeadId},
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );

  // Screen 036: Lead Dashboard
  Future<ApiResponse<Map<String, dynamic>>> getLeadDashboard(
      String businessId) async {
    return await _apiClient.get<Map<String, dynamic>>(
      '/businesses/$businessId/lead-dashboard',
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 037: All Leads
  Future<ApiResponse<List<LeadModel>>> getLeads({
    required String businessId,
    String? status,
    String? source,
    String? search,
    String? branchId,
    String? temperature,
    bool unassigned = false,
    int page = 1,
  }) async {
    final Map<String, dynamic> qp = {};
    if (status != null && status != 'all') qp['status'] = status;
    if (source != null) qp['source'] = source;
    if (search != null && search.isNotEmpty) qp['search'] = search;
    if (branchId != null) qp['branch_id'] = branchId;
    if (temperature != null) qp['temperature'] = temperature;
    if (unassigned) qp['unassigned'] = true;
    qp['page'] = page;
    qp['limit'] = 30;

    return await _apiClient.get<List<LeadModel>>(
      '/businesses/$businessId/leads',
      queryParameters: qp,
      fromJson: (json) {
        if (json is List) {
          return json
              .map((item) => LeadModel.fromJson(item as Map<String, dynamic>))
              .toList();
        }
        return [];
      },
    );
  }

  Future<ApiResponse<Map<String, dynamic>>> getFilterOptions(
          String businessId) async =>
      _apiClient.get<Map<String, dynamic>>(
        '/businesses/$businessId/leads/filter-options',
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );

  Future<ApiResponse<Map<String, dynamic>>> getLeadFullDetails({
    required String businessId,
    required String leadId,
  }) =>
      _apiClient.get<Map<String, dynamic>>(
        '/businesses/$businessId/leads/$leadId',
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );

  // Screen 039: Lead Details
  Future<ApiResponse<LeadModel>> getLeadDetails({
    required String businessId,
    required String leadId,
  }) async {
    return await _apiClient.get<LeadModel>(
      '/businesses/$businessId/leads/$leadId',
      fromJson: (json) => LeadModel.fromJson(json as Map<String, dynamic>),
    );
  }

  // Screen 040: Add Remark / Activity
  Future<ApiResponse<dynamic>> addRemark({
    required String businessId,
    required String leadId,
    required String remark,
  }) async {
    return await _apiClient.post(
      '/businesses/$businessId/leads/$leadId/remarks',
      data: {'remark': remark, 'notes': remark},
    );
  }

  // Screen 041: Assign Lead
  Future<ApiResponse<dynamic>> assignLead({
    required String businessId,
    required String leadId,
    required String userId,
  }) async {
    return await _apiClient.post(
      '/businesses/$businessId/leads/$leadId/assign',
      data: {'user_id': userId, 'assigned_to_id': userId},
    );
  }

  Future<ApiResponse<List<Map<String, dynamic>>>> getEligibleEmployees({
    required String businessId,
    required String leadId,
  }) =>
      _apiClient.get<List<Map<String, dynamic>>>(
        '/businesses/$businessId/leads/$leadId/eligible-employees',
        fromJson: (json) => (json as List)
            .map((item) => Map<String, dynamic>.from(item as Map))
            .toList(),
      );

  Future<ApiResponse<List<Map<String, dynamic>>>> getLeadActivities({
    required String businessId,
    required String leadId,
  }) =>
      _apiClient.get<List<Map<String, dynamic>>>(
        '/businesses/$businessId/leads/$leadId/activities',
        fromJson: (json) => (json as List)
            .map((item) => Map<String, dynamic>.from(item as Map))
            .toList(),
      );

  // Screen 042: Update Status
  Future<ApiResponse<dynamic>> updateStatus({
    required String businessId,
    required String leadId,
    required String status,
    String? reason,
  }) async {
    return await _apiClient.post(
      '/businesses/$businessId/leads/$leadId/status',
      data: {'status': status, if (reason != null) 'reason': reason},
    );
  }

  // Screen 043: Follow-up
  Future<ApiResponse<dynamic>> scheduleFollowUp({
    required String businessId,
    required String leadId,
    required String followUpAt,
    String? note,
  }) async {
    return await _apiClient.post(
      '/businesses/$businessId/leads/$leadId/followups',
      data: {'followup_type': 'call', 'scheduled_at': followUpAt, if (note != null) 'notes': note},
    );
  }

  // Screen 044: Convert Lead
  Future<ApiResponse<dynamic>> convertLead({
    required String businessId,
    required String leadId,
    required double dealValue,
    String? notes,
  }) async {
    return await _apiClient.post(
      '/businesses/$businessId/leads/$leadId/convert',
      data: {'deal_value': dealValue, if (notes != null) 'notes': notes},
    );
  }

  // Screen 045: Service Completion
  Future<ApiResponse<dynamic>> completeService({
    required String businessId,
    required String leadId,
    required String completionNotes,
    double? finalAmount,
  }) async {
    return await _apiClient.post(
      '/businesses/$businessId/leads/$leadId/complete',
      data: {
        'completion_notes': completionNotes,
        if (finalAmount != null) 'final_amount': finalAmount,
      },
    );
  }
}
