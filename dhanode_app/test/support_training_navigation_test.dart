import 'package:dhanode_app/features/more/presentation/screens/settings_and_billing_screens.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';

void main() {
  testWidgets('Help and Support opens the three-slot group booking flow',
      (tester) async {
    final router = GoRouter(
      initialLocation: '/support',
      routes: [
        GoRoute(
          path: '/support',
          builder: (_, __) => const SupportAndTrainingScreen(),
        ),
        GoRoute(
          path: '/more/book-training',
          builder: (_, __) => const Scaffold(
            body: Text('Training booking destination'),
          ),
        ),
        GoRoute(
          path: '/support/create-ticket',
          builder: (_, __) => const Scaffold(body: Text('Create ticket')),
        ),
      ],
    );

    await tester.pumpWidget(MaterialApp.router(routerConfig: router));

    expect(find.text('Book Group Product Onboarding'), findsOneWidget);
    expect(find.text('12:00 PM'), findsOneWidget);
    expect(find.text('3:00 PM'), findsOneWidget);
    expect(find.text('6:00 PM'), findsOneWidget);

    await tester.tap(find.text('Choose Training Slot'));
    await tester.pumpAndSettle();

    expect(find.text('Training booking destination'), findsOneWidget);
  });
}
