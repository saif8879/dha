import '../../../core/network/api_client.dart';

class CustomerRepository {
  CustomerRepository({ApiClient? api}) : _api = api ?? ApiClient();

  final ApiClient _api;

  Future<Map<String, dynamic>> directory(
    String businessId, {
    String search = '',
    String segment = 'all',
  }) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$businessId/customers',
      queryParameters: {
        'directory': 1,
        'limit': 100,
        if (search.trim().isNotEmpty) 'search': search.trim(),
        if (segment != 'all') 'segment': segment,
      },
      fromJson: (json) {
        if (json is Map) return Map<String, dynamic>.from(json);

        final allItems = (json as List? ?? const [])
            .map((item) => Map<String, dynamic>.from(item as Map))
            .map(_legacyDirectoryItem)
            .toList(growable: false);
        final query = search.trim().toLowerCase();
        final items = allItems.where((item) {
          final searchable = [
            item['name'],
            item['email'],
            item['mobile'],
            item['company'],
          ].join(' ').toLowerCase();
          final searchMatches = query.isEmpty || searchable.contains(query);
          final segmentMatches = segment == 'all' || item['segment'] == segment;
          return searchMatches && segmentMatches;
        }).toList(growable: false);
        return {
          'items': items,
          'summary': {
            'total_customers': allItems.length,
            'total_revenue_minor': 0,
            'vip_customers':
                allItems.where((item) => item['segment'] == 'vip').length,
            'active_customers':
                allItems.where((item) => item['segment'] == 'active').length,
            'at_risk_customers':
                allItems.where((item) => item['segment'] == 'at_risk').length,
          },
        };
      },
    );
    return response.data ?? const {};
  }

  Future<Map<String, dynamic>> profile(
      String businessId, String customerId) async {
    final response = await _api.get<Map<String, dynamic>>(
      '/businesses/$businessId/customers/$customerId',
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    return response.data ?? const {};
  }

  static Map<String, dynamic> _legacyDirectoryItem(Map<String, dynamic> item) {
    final firstName = item['first_name']?.toString().trim() ?? '';
    final lastName = item['last_name']?.toString().trim() ?? '';
    final lifecycle = item['lifecycle_status']?.toString().toLowerCase() ?? '';
    final engagement =
        num.tryParse(item['engagement_score']?.toString() ?? '') ?? 0;
    final metadata = item['metadata'] is Map
        ? Map<String, dynamic>.from(item['metadata'] as Map)
        : const <String, dynamic>{};
    final segment = ['at_risk', 'at risk', 'churn_risk'].contains(lifecycle)
        ? 'at_risk'
        : engagement >= 80
            ? 'vip'
            : lifecycle == 'active'
                ? 'active'
                : 'standard';
    return {
      ...item,
      'name': '$firstName $lastName'.trim(),
      'company': metadata['company'] ?? metadata['company_name'],
      'segment': segment,
      'completed_services': 0,
      'total_spent_minor': 0,
      'average_rating': null,
      'feedback_count': 0,
      'conversation_public_id': null,
    };
  }
}
