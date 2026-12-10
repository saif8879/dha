import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('switching business can explicitly clear a branch from tenant state', () {
    final business = BusinessModel(id: 'business-1', name: 'Business One');
    final branch = BranchModel(id: 'branch-1', businessId: business.id, name: 'Pune');
    final state = TenantState(activeBusiness: business, activeBranch: branch);

    final switched = state.copyWith(clearActiveBranch: true);

    expect(switched.activeBusiness?.id, business.id);
    expect(switched.activeBranch, isNull);
  });
}
