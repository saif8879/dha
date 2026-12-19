import '../../../core/network/api_client.dart';
import '../../../core/storage/secure_storage_service.dart';

class MetaAdRepository {
  final ApiClient _api = ApiClient();
  final StorageService _storage = StorageService();

  String _business() {
    final business = _storage.getActiveBusinessId();
    if (business == null || business.isEmpty)
      throw Exception('Please select a business first.');
    return business;
  }

  Future<List<Map<String, dynamic>>> socialAccounts() async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/${_business()}/social-accounts',
      queryParameters: {'provider': 'meta'},
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return response.data ?? [];
  }

  Future<List<Map<String, dynamic>>> adAccounts() async {
    final response = await _api.get<List<Map<String, dynamic>>>(
      '/businesses/${_business()}/ad-accounts',
      fromJson: (json) => (json as List)
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(),
    );
    return (response.data ?? [])
        .where((item) => item['status'] == 'active')
        .toList();
  }

  Future<Uri> createFacebookConnection() async {
    final response = await _api.post<Map<String, dynamic>>(
      '/businesses/${_business()}/social-accounts/meta/connect',
      data: const {},
      fromJson: (json) => Map<String, dynamic>.from(json as Map),
    );
    final url =
        Uri.tryParse(response.data?['authorization_url']?.toString() ?? '');
    // Only Facebook's own sign-in page is opened, never another address the server might return.
    if (url == null ||
        url.scheme != 'https' ||
        url.host != 'www.facebook.com' ||
        url.userInfo.isNotEmpty ||
        !RegExp(r'^/v\d+\.\d+/dialog/oauth$').hasMatch(url.path)) {
      throw Exception('Facebook authorization URL was not returned.');
    }
    return url;
  }

  Future<void> disconnectFacebook(String publicId) async {
    await _api.post(
        '/businesses/${_business()}/social-accounts/$publicId/disconnect',
        data: const {});
  }

  Future<Map<String, dynamic>> createCompleteDraft(
      {required Map<String, dynamic> campaign,
      required Map<String, dynamic> adSet,
      required Map<String, dynamic> creative}) async {
    final business = _business();
    final created = await _api.post<Map<String, dynamic>>(
        '/businesses/$business/ad-campaigns',
        data: campaign,
        fromJson: (json) => Map<String, dynamic>.from(json as Map));
    final campaignData = created.data ?? {};
    final campaignId = campaignData['public_id']?.toString();
    if (campaignId == null || campaignId.isEmpty)
      throw Exception('Campaign could not be created.');
    await _api.post('/businesses/$business/ad-campaigns/$campaignId/ad-sets',
        data: adSet);
    await _api.post('/businesses/$business/ad-campaigns/$campaignId/creatives',
        data: creative);
    return campaignData;
  }
}
