import 'package:dhanode_app/features/more/presentation/screens/account_security_screens.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('2FA QR screen explains what to do after a refresh',
      (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: VerifyAuthenticator2FaScreen(
          setup: {
            'secret': 'TESTSECRET',
            'otpauth_url': 'otpauth://totp/Dhanode:test?secret=TESTSECRET',
          },
        ),
      ),
    );

    expect(
      find.text('Page refreshed, scan the new code.'),
      findsOneWidget,
    );
    expect(
      find.text('Use only the QR code currently shown on this page.'),
      findsOneWidget,
    );
  });
}
