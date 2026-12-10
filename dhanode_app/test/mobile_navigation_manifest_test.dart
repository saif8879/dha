import 'package:dhanode_app/core/navigation/mobile_navigation.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('employee navigation manifest uses server titles and ordering', () {
    final manifest = MobileNavigationManifest.fromJson({
      'employee_scope': true,
      'role': 'sales_employee',
      'items': [
        {
          'code': 'more_updates',
          'surface': 'more',
          'section': 'Account & Support',
          'title': 'App Updates',
          'route': 'action:check_update',
          'icon': 'system_update',
          'sort_order': 30,
        },
        {
          'code': 'more_my_leads',
          'surface': 'more',
          'section': 'My Work',
          'title': 'My Leads',
          'route': '/leads',
          'icon': 'people',
          'sort_order': 10,
        },
        {
          'code': 'bottom_home',
          'surface': 'bottom',
          'title': 'Home',
          'route': '/dashboard',
          'icon': 'home',
          'sort_order': 1,
        },
      ],
    });

    expect(manifest.employeeScope, isTrue);
    expect(manifest.role, 'sales_employee');
    expect(
      manifest.forSurface('more').map((item) => item.code),
      ['more_my_leads', 'more_updates'],
    );
    expect(manifest.forSurface('bottom').single.route, '/dashboard');
  });

  test('invalid navigation rows are ignored safely', () {
    final manifest = MobileNavigationManifest.fromJson({
      'items': [
        {'surface': 'more', 'route': '/missing-code'},
      ],
    });

    expect(manifest.items, isEmpty);
  });
}
