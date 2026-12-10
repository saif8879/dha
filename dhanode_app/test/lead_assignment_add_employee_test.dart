import 'package:dhanode_app/features/leads/presentation/screens/dynamic_lead_assignment_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets(
      'add employee action fits a narrow assignment screen and responds',
      (tester) async {
    await tester.binding.setSurfaceSize(const Size(320, 640));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    var tapped = false;

    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: Padding(
          padding: const EdgeInsets.all(12),
          child: LeadAssignmentAddEmployeeCard(
            onPressed: () => tapped = true,
          ),
        ),
      ),
    ));

    expect(find.text('Add employee'), findsOneWidget);
    expect(find.textContaining('after they join'), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.tap(find.byKey(const ValueKey('assign-lead-add-employee')));
    expect(tapped, isTrue);
  });
}
