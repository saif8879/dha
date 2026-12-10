import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

void main() {
  test('mobile inbox uses a distinct Dhanode workspace identity', () {
    final source = File(
      'lib/features/whatsapp/presentation/screens/scoped_inbox_screen.dart',
    ).readAsStringSync();

    expect(source, contains('Conversation Hub'));
    expect(source, contains('Dhanode AI-assisted customer workspace'));
    expect(source, contains("Text('Connect'"));
    expect(source, contains('0xFF5B55E7'));
    expect(source, isNot(contains('0xFF25D366')));
    expect(source, isNot(contains('old-inbox-')));
  });
}
