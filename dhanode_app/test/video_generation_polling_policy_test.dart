import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/features/ai_studio/data/video_generation_polling_policy.dart';

void main() {
  group('VideoGenerationPollingPolicy', () {
    test('recognizes all asynchronous provider states', () {
      expect(VideoGenerationPollingPolicy.isPending('processing'), isTrue);
      expect(VideoGenerationPollingPolicy.isPending('QUEUED'), isTrue);
      expect(VideoGenerationPollingPolicy.isPending(' pending '), isTrue);
      expect(VideoGenerationPollingPolicy.isPending('ready'), isFalse);
      expect(VideoGenerationPollingPolicy.isPending('failed'), isFalse);
    });

    test('allows long APIMart renders but caps runaway polling', () {
      expect(VideoGenerationPollingPolicy.maximumWait(90),
          const Duration(minutes: 10));
      expect(VideoGenerationPollingPolicy.maximumWait(600),
          const Duration(minutes: 20));
      expect(VideoGenerationPollingPolicy.maximumWait(1200),
          const Duration(minutes: 30));
    });

    test('falls back to background after repeated connection failures', () {
      final now = DateTime(2026, 9, 9, 10);
      final deadline = now.add(const Duration(minutes: 10));

      expect(
          VideoGenerationPollingPolicy.shouldContinueInBackground(
            consecutiveConnectionFailures: 4,
            now: now,
            deadline: deadline,
          ),
          isFalse);
      expect(
          VideoGenerationPollingPolicy.shouldContinueInBackground(
            consecutiveConnectionFailures: 5,
            now: now,
            deadline: deadline,
          ),
          isTrue);
    });
  });
}
