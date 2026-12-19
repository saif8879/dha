import '../../../core/network/api_client.dart';

/// The Marketing overview: the website's /admin/marketing numbers for the active business.
class MarketingOverviewRepository {
  final ApiClient _api = ApiClient();

  /// [range] is "today", "7d", "30d", "90d" or "custom" (with [from] and [to] as yyyy-MM-dd). The server falls
  /// back to the last 30 days for anything it does not accept, and says which dates it used.
  Future<Map<String, dynamic>> overview(String business,
      {String range = '30d', String? from, String? to}) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$business/marketing/overview',
      queryParameters: {
        'range': range,
        if (range == 'custom' && from != null) 'from': from,
        if (range == 'custom' && to != null) 'to': to,
      },
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? <String, dynamic>{};
  }
}
