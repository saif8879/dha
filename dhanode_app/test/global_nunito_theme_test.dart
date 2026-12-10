import 'package:dhanode_app/core/theme/app_theme.dart';
import 'package:dhanode_app/core/theme/app_typography.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('light and dark themes use Nunito across shared text styles', () {
    for (final theme in [DhanodeTheme.lightTheme, DhanodeTheme.darkTheme]) {
      final styles = <TextStyle?>[
        theme.textTheme.displayLarge,
        theme.textTheme.headlineMedium,
        theme.textTheme.titleMedium,
        theme.textTheme.bodyLarge,
        theme.textTheme.bodyMedium,
        theme.textTheme.labelLarge,
        theme.primaryTextTheme.bodyMedium,
        theme.elevatedButtonTheme.style?.textStyle?.resolve({}),
        theme.outlinedButtonTheme.style?.textStyle?.resolve({}),
        theme.textButtonTheme.style?.textStyle?.resolve({}),
        theme.inputDecorationTheme.hintStyle,
        theme.inputDecorationTheme.labelStyle,
      ];

      expect(styles, everyElement(isNotNull));
      expect(
        styles.map((style) => style?.fontFamily),
        everyElement('Nunito'),
      );
    }
  });

  testWidgets('custom Dhanode typography uses Nunito', (tester) async {
    TextStyle? displayStyle;
    TextStyle? bodyStyle;
    await tester.pumpWidget(
      MaterialApp(
        theme: DhanodeTheme.lightTheme,
        home: Builder(
          builder: (context) {
            displayStyle = DhanodeTypography.displayLarge(context);
            bodyStyle = DhanodeTypography.bodyMedium(context);
            return const SizedBox.shrink();
          },
        ),
      ),
    );

    expect(displayStyle?.fontFamily, 'Nunito');
    expect(bodyStyle?.fontFamily, 'Nunito');
  });

  testWidgets('Nunito normal and italic font assets are bundled',
      (tester) async {
    final regular =
        await rootBundle.load('assets/fonts/Nunito-VariableFont_wght.ttf');
    final italic = await rootBundle
        .load('assets/fonts/Nunito-Italic-VariableFont_wght.ttf');

    expect(regular.lengthInBytes, greaterThan(200000));
    expect(italic.lengthInBytes, greaterThan(200000));
  });
}
