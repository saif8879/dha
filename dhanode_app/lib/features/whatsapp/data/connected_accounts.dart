/// Shared guard for number pickers and linked-number lists, including older APIs.
/// Active QR-session state is handled separately by the connection screen.
List<Map<String, dynamic>> connectedWhatsAppAccounts(
  Iterable<Map<String, dynamic>> accounts,
) => accounts
    .where((account) => account['connection_status'] == 'connected')
    .toList();
