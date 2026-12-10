import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../models/user_model.dart';
import '../network/api_client.dart';
import '../storage/secure_storage_service.dart';

enum AuthStatus { initial, authenticated, unauthenticated, loading }

class AuthState {
  final AuthStatus status;
  final UserModel? user;
  final String? token;
  final String? error;
  final bool twoFactorRequired;
  final int otpExpiresIn;
  final int resendAfter;
  final List<String> availableLoginMethods;
  final Map<String, String> maskedLoginDestinations;
  final String activeLoginMethod;
  final String? maskedLoginDestination;

  AuthState({
    this.status = AuthStatus.initial,
    this.user,
    this.token,
    this.error,
    this.twoFactorRequired = false,
    this.otpExpiresIn = 300,
    this.resendAfter = 60,
    this.availableLoginMethods = const ['mobile', 'email'],
    this.maskedLoginDestinations = const {},
    this.activeLoginMethod = 'mobile',
    this.maskedLoginDestination,
  });

  bool get isAuthenticated =>
      status == AuthStatus.authenticated && token != null;
  bool get isLoading => status == AuthStatus.loading;

  AuthState copyWith({
    AuthStatus? status,
    UserModel? user,
    String? token,
    String? error,
    bool? twoFactorRequired,
    int? otpExpiresIn,
    int? resendAfter,
    List<String>? availableLoginMethods,
    Map<String, String>? maskedLoginDestinations,
    String? activeLoginMethod,
    String? maskedLoginDestination,
  }) {
    return AuthState(
      status: status ?? this.status,
      user: user ?? this.user,
      token: token ?? this.token,
      error: error,
      twoFactorRequired: twoFactorRequired ?? this.twoFactorRequired,
      otpExpiresIn: otpExpiresIn ?? this.otpExpiresIn,
      resendAfter: resendAfter ?? this.resendAfter,
      availableLoginMethods:
          availableLoginMethods ?? this.availableLoginMethods,
      maskedLoginDestinations:
          maskedLoginDestinations ?? this.maskedLoginDestinations,
      activeLoginMethod: activeLoginMethod ?? this.activeLoginMethod,
      maskedLoginDestination:
          maskedLoginDestination ?? this.maskedLoginDestination,
    );
  }
}

class AuthNotifier extends StateNotifier<AuthState> {
  final ApiClient _apiClient = ApiClient();
  final StorageService _storage = StorageService();
  String? _loginToken;

  AuthNotifier({bool checkAuthOnInit = true, AuthState? initialState})
      : super(initialState ?? AuthState()) {
    if (checkAuthOnInit) checkAuthStatus();
  }

  Future<void> checkAuthStatus() async {
    state = state.copyWith(status: AuthStatus.loading);
    try {
      await _storage.init();
      final token = await _storage.getToken();

      if (token == null || token.isEmpty) {
        state = state.copyWith(status: AuthStatus.unauthenticated);
        return;
      }

      // Fetch user profile from /me
      final response = await _apiClient.get<UserModel>(
        '/me',
        fromJson: (json) {
          final payload = json as Map<String, dynamic>;
          final nestedUser = payload['user'];
          return UserModel.fromJson(
            nestedUser is Map<String, dynamic> ? nestedUser : payload,
          );
        },
      );

      final user = response.data;
      if (user != null) {
        await _storage.saveUser(user.toJson());
        state = state.copyWith(
          status: AuthStatus.authenticated,
          user: user,
          token: token,
        );
      } else {
        state = state.copyWith(status: AuthStatus.unauthenticated);
      }
    } catch (_) {
      // Try fallback from cached user if network fails on startup
      final cachedUser = await _storage.getUser();
      final token = await _storage.getToken();
      if (token != null && cachedUser != null) {
        state = state.copyWith(
          status: AuthStatus.authenticated,
          user: UserModel.fromJson(cachedUser),
          token: token,
        );
      } else {
        state = state.copyWith(status: AuthStatus.unauthenticated);
      }
    }
  }

  Future<void> setSession({
    required String token,
    String? refreshToken,
    required UserModel user,
  }) async {
    await _storage.saveToken(token);
    if (refreshToken != null) {
      await _storage.saveRefreshToken(refreshToken);
    }
    await _storage.saveUser(user.toJson());

    state = state.copyWith(
      status: AuthStatus.authenticated,
      user: user,
      token: token,
      error: null,
    );
  }

  Future<void> refreshProfile() async {
    if (!state.isAuthenticated) return;
    try {
      final response = await _apiClient.get<UserModel>(
        '/me',
        fromJson: (json) {
          final payload = json as Map<String, dynamic>;
          final nestedUser = payload['user'];
          return UserModel.fromJson(
            nestedUser is Map<String, dynamic> ? nestedUser : payload,
          );
        },
      );
      final user = response.data;
      if (user == null) return;
      await _storage.saveUser(user.toJson());
      state = state.copyWith(user: user, error: null);
    } catch (_) {
      // Keep the current session usable during a temporary profile refresh failure.
    }
  }

  Future<bool> requestLoginOtp({
    String? mobile,
    String? email,
    String countryCode = '+91',
  }) async {
    _loginToken = null;
    state = state.copyWith(status: AuthStatus.loading, error: null);
    try {
      final channel = email != null &&
              email.trim().isNotEmpty &&
              (mobile == null || mobile.trim().isEmpty)
          ? 'email'
          : 'mobile';
      final response = await _apiClient.post<Map<String, dynamic>>(
        '/auth/login/request-otp',
        data: {
          'channel': channel,
          if (channel == 'email') 'email': email,
          if (channel == 'mobile') 'country_code': countryCode,
          if (channel == 'mobile') 'mobile': mobile,
        },
        fromJson: (json) => json as Map<String, dynamic>,
      );

      _applyLoginChallenge(response.data ?? const {}, channel);
      return _loginToken != null;
    } catch (e) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        error: e.toString(),
      );
      return false;
    }
  }

  Future<bool> switchLoginMethod(String method) async {
    if (!const ['email', 'mobile', 'authenticator'].contains(method)) {
      state = state.copyWith(error: 'Unsupported verification method.');
      return false;
    }

    if (method == 'authenticator') {
      if (!state.twoFactorRequired) {
        state = state.copyWith(
          error: 'Authenticator verification is not enabled for this account.',
        );
        return false;
      }
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        error: null,
        activeLoginMethod: method,
      );
      return true;
    }

    if (_loginToken == null) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        error: 'Login session expired. Please request a new OTP.',
      );
      return false;
    }

    state = state.copyWith(status: AuthStatus.loading, error: null);
    try {
      final response = await _apiClient.post<Map<String, dynamic>>(
        '/auth/login/request-otp',
        data: {
          'channel': method,
          'login_token': _loginToken,
        },
        fromJson: (json) => json as Map<String, dynamic>,
      );
      _applyLoginChallenge(response.data ?? const {}, method);
      return _loginToken != null;
    } catch (e) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        error: e.toString(),
      );
      return false;
    }
  }

  void _applyLoginChallenge(Map<String, dynamic> data, String fallbackMethod) {
    _loginToken = data['login_token']?.toString();
    final available = (data['available_methods'] as List?)
            ?.map((value) => value.toString())
            .where((value) => value.isNotEmpty)
            .toList() ??
        <String>[];
    final masked = <String, String>{};
    final rawMasked = data['masked_destinations'];
    if (rawMasked is Map) {
      for (final entry in rawMasked.entries) {
        if (entry.value != null && entry.value.toString().isNotEmpty) {
          masked[entry.key.toString()] = entry.value.toString();
        }
      }
    }
    final twoFactorRequired = data['two_factor_required'] == true;
    if (available.isEmpty) {
      available.add(fallbackMethod);
      if (twoFactorRequired) available.add('authenticator');
    }
    state = state.copyWith(
      status: AuthStatus.unauthenticated,
      error: null,
      twoFactorRequired: twoFactorRequired,
      otpExpiresIn:
          int.tryParse(data['otp_expires_in']?.toString() ?? '') ?? 300,
      resendAfter: int.tryParse(data['resend_after']?.toString() ?? '') ?? 60,
      availableLoginMethods: available,
      maskedLoginDestinations: masked,
      activeLoginMethod: data['current_method']?.toString() ?? fallbackMethod,
      maskedLoginDestination: data['masked_destination']?.toString(),
    );
  }

  Future<bool> verifyLoginOtp({
    String? otp,
    String? twoFactorCode,
    String? mobile,
    String? email,
    String verificationMethod = 'legacy',
    bool trustDevice = true,
  }) async {
    if (_loginToken == null) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        error: 'Login token missing. Please request OTP again.',
      );
      return false;
    }

    state = state.copyWith(status: AuthStatus.loading, error: null);
    try {
      final response = await _apiClient.post<Map<String, dynamic>>(
        '/auth/login/verify-otp',
        data: {
          'login_token': _loginToken,
          if (otp != null && otp.isNotEmpty) 'otp': otp,
          'device_uuid': await _storage.getOrCreateDeviceUuid(),
          'device_name': 'Dhanode Android App',
          'platform': 'android',
          'trust_device': trustDevice,
          if (verificationMethod != 'legacy')
            'verification_method': verificationMethod,
          if (twoFactorCode != null && twoFactorCode.isNotEmpty)
            'two_factor_code': twoFactorCode,
        },
        fromJson: (json) => json as Map<String, dynamic>,
      );

      final data = response.data ?? {};
      final token =
          data['access_token']?.toString() ?? data['token']?.toString();
      final userJson = data['user'] as Map<String, dynamic>? ?? {};
      if (token == null || userJson.isEmpty) {
        throw Exception('Login response is missing session data.');
      }

      await setSession(
        token: token,
        refreshToken: data['refresh_token']?.toString(),
        user: UserModel.fromJson(userJson),
      );
      final memberships =
          (data['memberships'] as List? ?? const []).whereType<Map>().toList();
      if (memberships.isNotEmpty) {
        final primary = memberships.firstWhere(
          (membership) =>
              membership['is_primary'] == true || membership['is_primary'] == 1,
          orElse: () => memberships.first,
        );
        final businessId = primary['public_id']?.toString();
        if (businessId != null && businessId.isNotEmpty) {
          await _storage.saveActiveBusiness(
            businessId,
            businessName: primary['name']?.toString(),
          );
          await _storage.clearActiveBranch();
        }
      }
      _loginToken = null;
      return true;
    } catch (e) {
      state = state.copyWith(
        status: AuthStatus.unauthenticated,
        error: e.toString(),
      );
      return false;
    }
  }

  Future<void> logout() async {
    try {
      await _apiClient.post('/auth/logout');
    } catch (_) {}

    await _storage.clearSession();
    state = AuthState(status: AuthStatus.unauthenticated);
  }

  void updateUser(UserModel user) {
    _storage.saveUser(user.toJson());
    state = state.copyWith(user: user);
  }
}

final authProvider = StateNotifierProvider<AuthNotifier, AuthState>((ref) {
  return AuthNotifier();
});
