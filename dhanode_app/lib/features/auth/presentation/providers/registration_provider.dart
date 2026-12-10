import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/models/user_model.dart';
import '../../../../core/models/business_model.dart';
import '../../../../core/network/api_exceptions.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../data/auth_repository.dart';

class RegistrationState {
  final String? registrationToken;
  final String? name;
  final String? email;
  final String? mobile;
  final bool emailVerified;
  final bool mobileVerified;
  final String? businessName;
  final String? industry;
  final String? teamSize;
  final List<String> customerSources;
  final List<String> aiTools;
  final String? discoverySource;
  final String? role;
  final bool isLoading;
  final String? errorMessage;
  final Map<String, List<String>>? fieldErrors;
  final int otpExpiresIn;
  final int resendAfter;

  RegistrationState({
    this.registrationToken,
    this.name,
    this.email,
    this.mobile,
    this.emailVerified = false,
    this.mobileVerified = false,
    this.businessName,
    this.industry,
    this.teamSize,
    this.customerSources = const [],
    this.aiTools = const [],
    this.discoverySource,
    this.role,
    this.isLoading = false,
    this.errorMessage,
    this.fieldErrors,
    this.otpExpiresIn = 300,
    this.resendAfter = 60,
  });

  RegistrationState copyWith({
    String? registrationToken,
    String? name,
    String? email,
    String? mobile,
    bool? emailVerified,
    bool? mobileVerified,
    String? businessName,
    String? industry,
    String? teamSize,
    List<String>? customerSources,
    List<String>? aiTools,
    String? discoverySource,
    String? role,
    bool? isLoading,
    String? errorMessage,
    Map<String, List<String>>? fieldErrors,
    int? otpExpiresIn,
    int? resendAfter,
  }) {
    return RegistrationState(
      registrationToken: registrationToken ?? this.registrationToken,
      name: name ?? this.name,
      email: email ?? this.email,
      mobile: mobile ?? this.mobile,
      emailVerified: emailVerified ?? this.emailVerified,
      mobileVerified: mobileVerified ?? this.mobileVerified,
      businessName: businessName ?? this.businessName,
      industry: industry ?? this.industry,
      teamSize: teamSize ?? this.teamSize,
      customerSources: customerSources ?? this.customerSources,
      aiTools: aiTools ?? this.aiTools,
      discoverySource: discoverySource ?? this.discoverySource,
      role: role ?? this.role,
      isLoading: isLoading ?? this.isLoading,
      errorMessage: errorMessage,
      fieldErrors: fieldErrors,
      otpExpiresIn: otpExpiresIn ?? this.otpExpiresIn,
      resendAfter: resendAfter ?? this.resendAfter,
    );
  }
}

class RegistrationNotifier extends StateNotifier<RegistrationState> {
  final AuthRepository _repository = AuthRepository();
  final Ref _ref;

  RegistrationNotifier(this._ref) : super(RegistrationState());

  Future<bool> startRegistration({
    required String name,
    required String email,
    required String mobile,
    String? password,
    String? referralCode,
  }) async {
    state =
        state.copyWith(isLoading: true, errorMessage: null, fieldErrors: null);
    try {
      final response = await _repository.startRegistration(
        name: name,
        email: email,
        mobile: mobile,
        password: password,
        referralCode: referralCode,
      );

      final token = response.data?['registration_token']?.toString() ??
          response.data?['token']?.toString();

      state = state.copyWith(
        isLoading: false,
        registrationToken: token,
        name: name,
        email: email,
        mobile: mobile,
        otpExpiresIn:
            int.tryParse(response.data?['otp_expires_in']?.toString() ?? '') ??
                300,
        resendAfter:
            int.tryParse(response.data?['resend_after']?.toString() ?? '') ??
                60,
      );
      return true;
    } on ValidationException catch (e) {
      state = state.copyWith(
        isLoading: false,
        errorMessage: e.message,
        fieldErrors: e.errors,
      );
      return false;
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        errorMessage: e.toString(),
      );
      return false;
    }
  }

  Future<bool> verifyEmailOtp(String otp) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      await _repository.verifyEmailOtp(
        registrationToken: state.registrationToken!,
        otp: otp,
      );
      state = state.copyWith(isLoading: false, emailVerified: true);
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> verifyMobileOtp(String otp) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      await _repository.verifyMobileOtp(
        registrationToken: state.registrationToken!,
        otp: otp,
      );
      state = state.copyWith(isLoading: false, mobileVerified: true);
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> verifyDualOtp({
    required String emailOtp,
    required String mobileOtp,
  }) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      await _repository.verifyEmailOtp(
        registrationToken: state.registrationToken!,
        otp: emailOtp,
      );
      await _repository.verifyMobileOtp(
        registrationToken: state.registrationToken!,
        otp: mobileOtp,
      );
      state = state.copyWith(
        isLoading: false,
        emailVerified: true,
        mobileVerified: true,
      );
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> resendOtp(String type) async {
    if (state.registrationToken == null) return false;
    try {
      final response = await _repository.resendOtp(
        registrationToken: state.registrationToken!,
        type: type,
      );
      state = state.copyWith(
        otpExpiresIn:
            int.tryParse(response.data?['otp_expires_in']?.toString() ?? '') ??
                300,
        resendAfter:
            int.tryParse(response.data?['resend_after']?.toString() ?? '') ??
                60,
        errorMessage: null,
      );
      return true;
    } catch (e) {
      state = state.copyWith(errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> updateAccount({
    required String name,
    required String email,
    required String mobile,
  }) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      final response = await _repository.updateRegistrationAccount(
        registrationToken: state.registrationToken!,
        name: name,
        email: email,
        mobile: mobile,
      );
      final data = response.data ?? const <String, dynamic>{};
      state = state.copyWith(
        isLoading: false,
        name: name,
        email: email,
        mobile: mobile,
        emailVerified: data['email_verified'] == true,
        mobileVerified: data['mobile_verified'] == true,
      );
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> saveOrganization({
    required String businessName,
    required String industry,
    String? teamSize,
  }) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      await _repository.updateOrganization(
        registrationToken: state.registrationToken!,
        businessName: businessName,
        industry: industry,
        teamSize: teamSize,
      );
      state = state.copyWith(
        isLoading: false,
        businessName: businessName,
        industry: industry,
        teamSize: teamSize,
      );
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> saveCustomerSources(List<String> sources) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      await _repository.updateCustomerSources(
        registrationToken: state.registrationToken!,
        sources: sources,
      );
      state = state.copyWith(isLoading: false, customerSources: sources);
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> saveTools(List<String> tools) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      await _repository.updateTools(
        registrationToken: state.registrationToken!,
        tools: tools,
      );
      state = state.copyWith(isLoading: false, aiTools: tools);
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> saveDiscovery(String source, {String? referralCode}) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      await _repository.updateDiscovery(
        registrationToken: state.registrationToken!,
        source: source,
        referralCode: referralCode,
      );
      state = state.copyWith(isLoading: false, discoverySource: source);
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> saveRole(String role) async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      await _repository.updateRole(
        registrationToken: state.registrationToken!,
        role: role,
      );
      state = state.copyWith(isLoading: false, role: role);
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }

  Future<bool> completeRegistration() async {
    if (state.registrationToken == null) return false;
    state = state.copyWith(isLoading: true, errorMessage: null);
    try {
      final response = await _repository.completeRegistration(
        registrationToken: state.registrationToken!,
      );

      final data = response.data;
      if (data != null) {
        final token =
            data['token']?.toString() ?? data['access_token']?.toString() ?? '';
        final refreshToken = data['refresh_token']?.toString();
        final userJson = data['user'] as Map<String, dynamic>? ?? {};
        final user = UserModel.fromJson(userJson);

        await _ref.read(authProvider.notifier).setSession(
              token: token,
              refreshToken: refreshToken,
              user: user,
            );

        if (data['business'] != null &&
            data['business'] is Map<String, dynamic>) {
          final biz =
              BusinessModel.fromJson(data['business'] as Map<String, dynamic>);
          await _ref.read(tenantProvider.notifier).selectBusiness(biz);
        }
      }

      state = state.copyWith(isLoading: false);
      return true;
    } catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.toString());
      return false;
    }
  }
}

final registrationProvider =
    StateNotifierProvider<RegistrationNotifier, RegistrationState>((ref) {
  return RegistrationNotifier(ref);
});
