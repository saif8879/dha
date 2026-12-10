import '../../../core/network/api_client.dart';
import '../../../core/network/api_response.dart';

class AuthRepository {
  final ApiClient _apiClient = ApiClient();

  // Screen 001: Bootstrap
  Future<ApiResponse<Map<String, dynamic>>> getBootstrap() async {
    return await _apiClient.get<Map<String, dynamic>>(
      '/bootstrap',
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 002: Register start
  Future<ApiResponse<Map<String, dynamic>>> startRegistration({
    required String name,
    required String email,
    required String mobile,
    String? password,
    String? countryCode = '+91',
    String? referralCode,
  }) async {
    return await _apiClient.post<Map<String, dynamic>>(
      '/auth/register/start',
      data: {
        'name': name,
        'email': email,
        'mobile': mobile,
        if (password != null) 'password': password,
        'mobile_country_code': countryCode,
        if (referralCode != null) 'referral_code': referralCode,
        'terms_accepted': true,
      },
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 003: Resend OTP
  Future<ApiResponse<Map<String, dynamic>>> resendOtp({
    required String registrationToken,
    required String type, // 'email' or 'mobile'
  }) async {
    return await _apiClient.post<Map<String, dynamic>>(
      '/auth/register/resend-otp',
      data: {
        'registration_token': registrationToken,
        'channel': type,
      },
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 003: Verify Email OTP
  Future<ApiResponse<Map<String, dynamic>>> verifyEmailOtp({
    required String registrationToken,
    required String otp,
  }) async {
    return await _apiClient.post<Map<String, dynamic>>(
      '/auth/register/verify-email',
      data: {
        'registration_token': registrationToken,
        'otp': otp,
      },
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 003: Verify Mobile OTP
  Future<ApiResponse<Map<String, dynamic>>> verifyMobileOtp({
    required String registrationToken,
    required String otp,
  }) async {
    return await _apiClient.post<Map<String, dynamic>>(
      '/auth/register/verify-mobile',
      data: {
        'registration_token': registrationToken,
        'otp': otp,
      },
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  Future<ApiResponse<Map<String, dynamic>>> updateRegistrationAccount({
    required String registrationToken,
    required String name,
    required String email,
    required String mobile,
    String countryCode = '+91',
  }) async {
    return await _apiClient.put<Map<String, dynamic>>(
      '/auth/register/account',
      data: {
        'registration_token': registrationToken,
        'name': name,
        'email': email,
        'mobile': mobile,
        'mobile_country_code': countryCode,
      },
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 004: Organization details
  Future<ApiResponse<dynamic>> updateOrganization({
    required String registrationToken,
    required String businessName,
    required String industry,
    String? teamSize,
    String? website,
  }) async {
    return await _apiClient.put(
      '/auth/register/organization',
      data: {
        'registration_token': registrationToken,
        'business_name': businessName,
        'industry': industry,
        if (teamSize != null) 'team_size': teamSize,
        if (website != null) 'website': website,
      },
    );
  }

  // Screen 005: Customer Sources
  Future<ApiResponse<dynamic>> updateCustomerSources({
    required String registrationToken,
    required List<String> sources,
  }) async {
    return await _apiClient.put(
      '/auth/register/customer-sources',
      data: {
        'registration_token': registrationToken,
        'sources': sources,
      },
    );
  }

  // Screen 006: Tools used
  Future<ApiResponse<dynamic>> updateTools({
    required String registrationToken,
    required List<String> tools,
  }) async {
    return await _apiClient.put(
      '/auth/register/tools',
      data: {
        'registration_token': registrationToken,
        'tools': tools,
      },
    );
  }

  // Screen 007: Discovery (How heard)
  Future<ApiResponse<dynamic>> updateDiscovery({
    required String registrationToken,
    required String source,
    String? referralCode,
  }) async {
    return await _apiClient.put(
      '/auth/register/discovery',
      data: {
        'registration_token': registrationToken,
        'source': source,
        if (referralCode != null) 'referral_code': referralCode,
      },
    );
  }

  // Screen 008: Role selection
  Future<ApiResponse<dynamic>> updateRole({
    required String registrationToken,
    required String role,
  }) async {
    return await _apiClient.put(
      '/auth/register/role',
      data: {
        'registration_token': registrationToken,
        'role': role,
      },
    );
  }

  // Screen 009: Complete Registration
  Future<ApiResponse<Map<String, dynamic>>> completeRegistration({
    required String registrationToken,
  }) async {
    return await _apiClient.post<Map<String, dynamic>>(
      '/auth/register/complete',
      data: {'registration_token': registrationToken},
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 010: Request Login OTP
  Future<ApiResponse<Map<String, dynamic>>> requestLoginOtp({
    required String identifier, // mobile or email
  }) async {
    return await _apiClient.post<Map<String, dynamic>>(
      '/auth/login/request-otp',
      data: {'identifier': identifier, 'login': identifier},
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 011: Verify Login OTP
  Future<ApiResponse<Map<String, dynamic>>> verifyLoginOtp({
    required String identifier,
    required String otp,
  }) async {
    return await _apiClient.post<Map<String, dynamic>>(
      '/auth/login/verify-otp',
      data: {'identifier': identifier, 'login': identifier, 'otp': otp},
      fromJson: (json) => json as Map<String, dynamic>,
    );
  }

  // Screen 012: Access help
  Future<ApiResponse<dynamic>> submitAccessHelp({
    required String email,
    required String mobile,
    required String description,
  }) async {
    return await _apiClient.post(
      '/auth/access-help',
      data: {
        'email': email,
        'mobile': mobile,
        'message': description,
      },
    );
  }
}
