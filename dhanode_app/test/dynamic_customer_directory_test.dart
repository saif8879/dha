import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

void main() {
  test('customer routes use database-backed directory and profile screens', () {
    final router = File('lib/core/router/app_router.dart').readAsStringSync();
    final repository = File(
      'lib/features/customers/data/customer_repository.dart',
    ).readAsStringSync();
    final screen = File(
      'lib/features/customers/presentation/screens/dynamic_customer_screens.dart',
    ).readAsStringSync();

    expect(router, contains('const DynamicCustomersListScreen()'));
    expect(router, contains('DynamicCustomerDetailScreen('));
    expect(repository, contains("'directory': 1"));
    expect(repository, contains('_legacyDirectoryItem'));
    expect(repository, contains("'/businesses/\$businessId/customers'"));
    expect(screen, contains('Search name, mobile or email'));
    expect(screen, contains("item['conversation_public_id']"));
    expect(screen, isNot(contains('Rajesh Gupta')));
    expect(screen, isNot(contains("'/whatsapp/chat/1'")));
  });
}
