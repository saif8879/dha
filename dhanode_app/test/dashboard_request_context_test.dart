import 'package:dhanode_app/features/dashboards/data/dashboard_repository.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('dashboard always sends business context explicitly', () {
    expect(
      DashboardRepository.contextHeaders(businessId: 'business-1'),
      {'X-Business-Id': 'business-1'},
    );
    expect(
      DashboardRepository.contextHeaders(
        businessId: 'business-1',
        branchId: 'branch-1',
      ),
      {
        'X-Business-Id': 'business-1',
        'X-Branch-Id': 'branch-1',
      },
    );
  });
}
