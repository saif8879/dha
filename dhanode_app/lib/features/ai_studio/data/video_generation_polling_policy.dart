class VideoGenerationPollingPolicy {
  const VideoGenerationPollingPolicy._();

  static const int maxConsecutiveConnectionFailures = 5;

  static bool isPending(dynamic status) {
    final value = status?.toString().toLowerCase().trim();
    return value == 'processing' || value == 'queued' || value == 'pending';
  }

  static Duration maximumWait(int estimatedSeconds) {
    return Duration(seconds: (estimatedSeconds * 2).clamp(600, 1800));
  }

  static bool shouldContinueInBackground({
    required int consecutiveConnectionFailures,
    required DateTime now,
    required DateTime deadline,
  }) {
    return consecutiveConnectionFailures >= maxConsecutiveConnectionFailures ||
        now.isAfter(deadline);
  }
}
