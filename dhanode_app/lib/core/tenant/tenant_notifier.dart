import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../models/business_model.dart';
import '../network/api_client.dart';
import '../storage/secure_storage_service.dart';

class TenantState {
  final BusinessModel? activeBusiness;
  final BranchModel? activeBranch;
  final List<BusinessModel> availableBusinesses;
  final List<BranchModel> availableBranches;
  final bool isLoading;
  final String? error;

  TenantState({
    this.activeBusiness,
    this.activeBranch,
    this.availableBusinesses = const [],
    this.availableBranches = const [],
    this.isLoading = false,
    this.error,
  });

  TenantState copyWith({
    BusinessModel? activeBusiness,
    BranchModel? activeBranch,
    List<BusinessModel>? availableBusinesses,
    List<BranchModel>? availableBranches,
    bool? isLoading,
    String? error,
    bool clearActiveBranch = false,
  }) {
    return TenantState(
      activeBusiness: activeBusiness ?? this.activeBusiness,
      activeBranch:
          clearActiveBranch ? null : activeBranch ?? this.activeBranch,
      availableBusinesses: availableBusinesses ?? this.availableBusinesses,
      availableBranches: availableBranches ?? this.availableBranches,
      isLoading: isLoading ?? this.isLoading,
      error: error,
    );
  }
}

class TenantNotifier extends StateNotifier<TenantState> {
  final ApiClient _apiClient = ApiClient();
  final StorageService _storage = StorageService();

  TenantNotifier() : super(TenantState()) {
    _initFromStorage();
  }

  void _initFromStorage() {
    final businessId = _storage.getActiveBusinessId();
    final businessName = _storage.getActiveBusinessName();
    final branchId = _storage.getActiveBranchId();
    final branchName = _storage.getActiveBranchName();

    BusinessModel? savedBusiness;
    if (businessId != null) {
      savedBusiness =
          BusinessModel(id: businessId, name: businessName ?? 'Business');
    }

    BranchModel? savedBranch;
    if (branchId != null && businessId != null) {
      savedBranch = BranchModel(
          id: branchId, businessId: businessId, name: branchName ?? 'Branch');
    }

    state = state.copyWith(
      activeBusiness: savedBusiness,
      activeBranch: savedBranch,
    );
  }

  Future<void> fetchBusinesses() async {
    state = state.copyWith(isLoading: true, error: null);
    try {
      final response = await _apiClient.get<List<BusinessModel>>(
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

      final businesses = response.data ?? [];
      BusinessModel? active = state.activeBusiness;

      if (businesses.isNotEmpty) {
        if (active == null || !businesses.any((b) => b.id == active!.id)) {
          active = businesses.first;
          await selectBusiness(active);
        } else {
          // Update details with latest
          active = businesses.firstWhere((b) => b.id == active!.id);
        }
      }

      state = state.copyWith(
        availableBusinesses: businesses,
        activeBusiness: active,
        isLoading: false,
      );

      if (active != null) {
        await fetchBranches(active.id);
      }
    } catch (e) {
      state = state.copyWith(isLoading: false, error: e.toString());
    }
  }

  Future<void> fetchBranches(String businessId) async {
    try {
      final response = await _apiClient.get<List<BranchModel>>(
        '/businesses/$businessId/branches',
        fromJson: (json) {
          if (json is List) {
            return json
                .map((item) =>
                    BranchModel.fromJson(item as Map<String, dynamic>))
                .toList();
          }
          return [];
        },
      );

      final branches = response.data ?? [];
      BranchModel? active = state.activeBranch;

      if (active != null && !branches.any((b) => b.id == active!.id)) {
        active = null;
        await _storage.clearActiveBranch();
      }

      state = state.copyWith(
        availableBranches: branches,
        activeBranch: active,
        clearActiveBranch: active == null,
      );
    } catch (_) {}
  }

  Future<void> clearBusinessSelection() async {
    await _storage.clearActiveBusiness();
    state = TenantState(availableBusinesses: state.availableBusinesses);
  }

  Future<void> selectBusiness(BusinessModel business) async {
    await _storage.saveActiveBusiness(business.id, businessName: business.name);
    state = state.copyWith(
      activeBusiness: business,
      availableBranches: const [],
      clearActiveBranch: true,
    );

    // Call server context switch endpoint
    try {
      await _apiClient.post(
        '/context/switch',
        data: {'business_id': business.id},
      );
    } catch (_) {}

    await fetchBranches(business.id);
  }

  Future<void> selectBranch(BranchModel branch) async {
    await _storage.saveActiveBranch(branch.id, branchName: branch.name);
    state = state.copyWith(activeBranch: branch);

    try {
      await _apiClient.post(
        '/context/switch',
        data: {
          'business_id': branch.businessId,
          'branch_id': branch.id,
        },
      );
    } catch (_) {}
  }

  Future<void> clearBranchSelection() async {
    await _storage.clearActiveBranch();
    final business = state.activeBusiness;
    state = TenantState(
      activeBusiness: business,
      activeBranch: null,
      availableBusinesses: state.availableBusinesses,
      availableBranches: state.availableBranches,
      isLoading: state.isLoading,
    );
    if (business != null) {
      try {
        await _apiClient
            .post('/context/switch', data: {'business_id': business.id});
      } catch (_) {}
    }
  }
}

final tenantProvider =
    StateNotifierProvider<TenantNotifier, TenantState>((ref) {
  return TenantNotifier();
});
