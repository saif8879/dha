import 'package:dhanode_app/core/theme/app_theme.dart';
import 'package:dhanode_app/features/more/presentation/screens/app_settings_screens.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('unfinished settings entries show branded coming soon feedback',
      (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: DhanodeTheme.lightTheme,
        home: const AppSettingsMainScreen(),
      ),
    );

    for (final feature in [
      'Account & Security',
      'Business & Branches',
      'Employees & Roles',
      'Language & Appearance',
    ]) {
      await tester.ensureVisible(find.text(feature));
      await tester.tap(find.text(feature));
      await tester.pumpAndSettle();

      expect(find.text('Coming soon'), findsOneWidget);
      expect(
        find.textContaining('$feature is being prepared for you.'),
        findsOneWidget,
      );

      await tester.tap(find.text('Got it'));
      await tester.pumpAndSettle();
    }
  });

  testWidgets('profile edit action no longer has a silent no-op',
      (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: DhanodeTheme.lightTheme,
        home: const AppSettingsMainScreen(),
      ),
    );

    await tester.tap(find.text('Edit'));
    await tester.pumpAndSettle();

    expect(find.text('Coming soon'), findsOneWidget);
    expect(find.textContaining('Profile editing is being prepared for you.'),
        findsOneWidget);
  });
}
