import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

void main() {
  test('Lead Details footer uses equal blue action buttons', () {
    final source = File(
      'lib/features/leads/presentation/screens/dynamic_lead_detail_screen.dart',
    ).readAsStringSync();

    expect(source, contains("label: 'Status'"));
    expect(source, contains("label: 'Assign'"));
    expect(source, contains("label: 'Won'"));
    expect(source, contains('backgroundColor: const Color(0xFF0D6EFD)'));
    expect(source, contains('minimumSize: const Size.fromHeight(52)'));
    expect(source, contains('softWrap: false'));
  });
}
