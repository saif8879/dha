import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/core/widgets/dhanode_button.dart';
import 'package:dhanode_app/core/widgets/dhanode_badge.dart';
import 'package:dhanode_app/core/widgets/dhanode_card.dart';
import 'package:dhanode_app/core/widgets/dhanode_text_field.dart';

void main() {
  group('Dhanode Core UI Component Tests', () {
    testWidgets('DhanodeButton renders with label and handles tap', (WidgetTester tester) async {
      bool tapped = false;

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: DhanodeButton(
              text: 'Start Free Trial',
              onPressed: () => tapped = true,
            ),
          ),
        ),
      );

      expect(find.text('Start Free Trial'), findsOneWidget);
      await tester.tap(find.text('Start Free Trial'));
      expect(tapped, isTrue);
    });

    testWidgets('DhanodeBadge renders status badge', (WidgetTester tester) async {
      await tester.pumpWidget(
        const MaterialApp(
          home: Scaffold(
            body: DhanodeBadge(
              text: 'ACTIVE LEAD',
              type: BadgeType.success,
            ),
          ),
        ),
      );

      expect(find.text('ACTIVE LEAD'), findsOneWidget);
    });

    testWidgets('DhanodeCard renders content and handles tap', (WidgetTester tester) async {
      bool cardTapped = false;

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: DhanodeCard(
              onTap: () => cardTapped = true,
              child: const Text('Card Content'),
            ),
          ),
        ),
      );

      expect(find.text('Card Content'), findsOneWidget);
      await tester.tap(find.text('Card Content'));
      expect(cardTapped, isTrue);
    });

    testWidgets('DhanodeTextField accepts input text', (WidgetTester tester) async {
      final controller = TextEditingController();

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: DhanodeTextField(
              label: 'Full Name',
              hint: 'Enter your name',
              controller: controller,
            ),
          ),
        ),
      );

      expect(find.text('Full Name'), findsOneWidget);
      await tester.enterText(find.byType(TextFormField), 'Rahul Sharma');
      expect(controller.text, 'Rahul Sharma');
    });
  });
}
