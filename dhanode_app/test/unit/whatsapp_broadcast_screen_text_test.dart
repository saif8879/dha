import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

void main() {
  final screen = File(
          'lib/features/whatsapp/presentation/screens/msgking_workspace_screen.dart')
      .readAsStringSync();

  test('WhatsApp Broadcast never shows the service name to the user', () {
    // Class and file names may say MsgKing; text in quotes is what the user reads.
    final code = screen
        .split('\n')
        .where((line) => !line.trimLeft().startsWith('import '))
        .join('\n');
    final quoted = RegExp(r"""(['"])(?:(?!\1).)*\1""")
        .allMatches(code)
        .map((match) => match.group(0)!)
        .where((text) => RegExp(r'msg\s*king', caseSensitive: false).hasMatch(text));
    expect(quoted, isEmpty);
  });

  test('broadcast reports show delivered and read', () {
    expect(screen, contains("_reportMetric('Delivered', campaign['delivered_count']"));
    expect(screen, contains("_reportMetric('Read', campaign['read_count']"));
    expect(screen, contains("'Delivered: \${_date(row['delivered_at'])}'"));
    expect(screen, contains("'Read: \${_date(row['read_at'])}'"));
    expect(screen, contains("_reportMetric('Skipped', campaign['skipped_count']"));
  });

  test('the app no longer calls the removed settings endpoint', () {
    final repository =
        File('lib/features/whatsapp/data/msgking_repository.dart').readAsStringSync();
    expect(repository, isNot(contains('/msgking/settings')));
  });
}
