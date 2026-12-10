import 'package:dhanode_app/features/ai_studio/presentation/widgets/generation_schedule_card.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets(
      'schedule controls remain responsive and interactive on narrow screens',
      (tester) async {
    await tester.binding.setSurfaceSize(const Size(360, 760));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: GenerationScheduleCard(
            value: null,
            onChanged: (_) {},
          ),
        ),
      ),
    ));

    expect(
        find.byKey(const ValueKey('generation-schedule-card')), findsOneWidget);
    expect(find.text('Now'), findsOneWidget);
    expect(find.text('Once'), findsOneWidget);
    expect(find.text('Daily'), findsOneWidget);
    expect(find.text('Weekly'), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.tap(find.text('Once'));
    await tester.pumpAndSettle();

    // Selecting a schedule must not automatically pick a date or open a dialog.
    expect(find.byType(DatePickerDialog), findsNothing);
    expect(find.text('Choose start date & time'), findsOneWidget);
    expect(find.text('Total scheduled runs: 0'), findsOneWidget);
    await tester.tap(find.text('Choose start date & time'));
    await tester.pumpAndSettle();

    expect(find.byType(DatePickerDialog), findsOneWidget);
  });
}
