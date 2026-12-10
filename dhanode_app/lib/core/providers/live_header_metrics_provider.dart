import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../network/api_client.dart';

class LiveHeaderMetrics {
  final String? businessId;
  final int credits;
  final int unreadNotifications;
  final bool loading;
  const LiveHeaderMetrics(
      {this.businessId,
      this.credits = 0,
      this.unreadNotifications = 0,
      this.loading = false});
}

class LiveHeaderMetricsNotifier extends StateNotifier<LiveHeaderMetrics> {
  LiveHeaderMetricsNotifier() : super(const LiveHeaderMetrics());
  final _api = ApiClient();

  Future<void> refresh(String businessId) async {
    if (state.loading && state.businessId == businessId) return;
    final previous =
        state.businessId == businessId ? state : const LiveHeaderMetrics();
    state = LiveHeaderMetrics(
        businessId: businessId,
        credits: previous.credits,
        unreadNotifications: previous.unreadNotifications,
        loading: true);

    var credits = previous.credits;
    var unread = previous.unreadNotifications;
    try {
      final response = await _api.get<Map<String, dynamic>>(
          '/businesses/$businessId/credits',
          fromJson: (json) => Map<String, dynamic>.from(json as Map));
      credits = (response.data?['balance'] as num?)?.toInt() ?? credits;
    } catch (_) {}
    try {
      final response = await _api.get<List<Map<String, dynamic>>>(
          '/notifications',
          queryParameters: {'unread_only': 1, 'limit': 1},
          fromJson: (json) => (json as List)
              .map((item) => Map<String, dynamic>.from(item as Map))
              .toList());
      unread = (response.meta?['unread_count'] as num?)?.toInt() ?? unread;
    } catch (_) {}

    state = LiveHeaderMetrics(
        businessId: businessId, credits: credits, unreadNotifications: unread);
  }
}

final liveHeaderMetricsProvider =
    StateNotifierProvider<LiveHeaderMetricsNotifier, LiveHeaderMetrics>(
        (ref) => LiveHeaderMetricsNotifier());
