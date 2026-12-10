import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/features/whatsapp/data/connected_accounts.dart';

void main() {
  test('number lists show only connected accounts and preserve scope data', () {
    final connected = <String, dynamic>{'id': 'live', 'connection_status': 'connected', 'branch': {'id': 'branch-1'}};
    final rows = [
      for (final status in ['pending', 'qr_pending', 'disconnected', 'error', null])
        <String, dynamic>{'id': '$status', 'connection_status': status},
      connected,
    ];
    expect(connectedWhatsAppAccounts(rows), [connected]);
    expect(rows.length, 6); // No stored records are deleted or mutated.
    expect(connectedWhatsAppAccounts([]), isEmpty);
  });
}
