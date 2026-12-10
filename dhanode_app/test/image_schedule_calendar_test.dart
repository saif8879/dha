import 'package:dhanode_app/features/ai_studio/data/image_generation_repository.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/image_schedule_history_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

class _FakeImageGenerationRepository extends ImageGenerationRepository {
  @override
  Future<List<Map<String, dynamic>>> schedules(String businessId) async => [
        {
          'id': 1,
          'type': 'ai_image_generation',
          'status': 'pending',
          'scheduled_at': '2099-05-10T09:00:00',
          'prompt': '',
        },
        {
          'id': 2,
          'type': 'ai_image_generation',
          'status': 'completed',
          'scheduled_at': '2099-05-10T11:00:00',
          'prompt': 'Completed campaign creative',
        },
        {
          'id': 3,
          'type': 'ai_image_generation',
          'status': 'failed',
          'scheduled_at': '2099-05-10T15:00:00',
          'prompt': 'Failed campaign creative',
        },
        {
          'id': 4,
          'type': 'ai_image_generation',
          'status': 'pending',
          'scheduled_at': '2099-05-11T13:30:00',
          'prompt': 'Next day creative',
        },
      ];
}

void main() {
  testWidgets('calendar highlights scheduled days and opens selected day',
      (tester) async {
    await tester.binding.setSurfaceSize(const Size(800, 1400));
    addTearDown(() => tester.binding.setSurfaceSize(null));
    await tester.pumpWidget(MaterialApp(
      home: ImageScheduleHistoryScreen(
        businessId: 'business-1',
        repository: _FakeImageGenerationRepository(),
      ),
    ));
    await tester.pumpAndSettle();

    expect(find.text('May 2099'), findsOneWidget);
    final may10 = find.byKey(const ValueKey('schedule-day-2099-05-10'));
    final may11 = find.byKey(const ValueKey('schedule-day-2099-05-11'));
    expect(may10, findsOneWidget);
    expect(may11, findsOneWidget);
    expect(
        find.descendant(of: may10, matching: find.text('3')), findsOneWidget);
    expect(
        find.descendant(of: may11, matching: find.text('1')), findsOneWidget);

    await tester.tap(may11);
    await tester.pumpAndSettle();

    expect(find.text('1 schedule'), findsOneWidget);
    expect(find.textContaining('01:30 PM'), findsOneWidget);
    expect(find.text('Next day creative'), findsOneWidget);
  });
}
