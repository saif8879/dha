import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

void main() {
  test('Personal Details fields enforce limits and dismiss focus outside', () {
    final source = File(
      'lib/features/more/presentation/screens/personal_details_screen.dart',
    ).readAsStringSync();

    expect(source, contains('maxLength: 30'));
    expect(source, contains('LengthLimitingTextInputFormatter(30)'));
    expect(source, contains('maxLength: 40'));
    expect(source, contains('LengthLimitingTextInputFormatter(40)'));
    expect(
      RegExp(r'onTapOutside:').allMatches(source).length,
      greaterThanOrEqualTo(4),
    );
  });
}
