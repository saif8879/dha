import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

void main() {
  test('all primary WhatsApp routes use database-backed screens', () {
    final router = File('lib/core/router/app_router.dart')
        .readAsStringSync()
        .replaceAll('\r\n', '\n');

    expect(
      router,
      contains("path: '/whatsapp',\n                builder: (context, state) => const ScopedUnifiedInboxScreen()"),
    );
    expect(
      RegExp(
        r"path: '/whatsapp/(?:connect|link-qr|connected|connections)'[\s\S]{0,120}DynamicWhatsAppLinkScreen",
      ).allMatches(router).length,
      4,
    );
    expect(
      router,
      contains("path: '/whatsapp/msgking'"),
    );
    expect(router, contains('const MsgKingWorkspaceScreen()'));
  });
}
