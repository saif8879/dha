import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/widgets/dhanode_otp_field.dart';
import '../widgets/login_method_picker.dart';

class LoginOtpScreen extends ConsumerStatefulWidget {
  final Map<String, dynamic>? extraData;

  const LoginOtpScreen({super.key, this.extraData});

  @override
  ConsumerState<LoginOtpScreen> createState() => _LoginOtpScreenState();
}

class _LoginOtpScreenState extends ConsumerState<LoginOtpScreen> {
  String _otp = '';
  String _twoFactorCode = '';
  int _secondsRemaining = 60;
  Timer? _timer;
  bool _trustDevice = true;
  late LoginVerificationMethod _method;

  @override
  void initState() {
    super.initState();
    final requestedMethod = widget.extraData?['type']?.toString() ??
        ref.read(authProvider).activeLoginMethod;
    _method = LoginVerificationMethodUi.fromApi(requestedMethod);
    if (_method != LoginVerificationMethod.authenticator) {
      _startTimer(ref.read(authProvider).resendAfter);
    }
  }

  void _startTimer([int? seconds]) {
    _timer?.cancel();
    setState(() => _secondsRemaining = seconds ?? 60);
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (_secondsRemaining > 0) {
        setState(() => _secondsRemaining--);
      } else {
        _timer?.cancel();
      }
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  void _handleVerifyLogin() async {
    final isAuthenticator = _method == LoginVerificationMethod.authenticator;
    if (!isAuthenticator && _otp.length < 6) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Please enter full 6-digit verification code'),
          backgroundColor: Color(0xFF1E293B),
        ),
      );
      return;
    }
    if (isAuthenticator && _twoFactorCode.length != 6) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content:
              Text('Enter the 6-digit code from your authenticator app.')));
      return;
    }

    final success = await ref.read(authProvider.notifier).verifyLoginOtp(
          verificationMethod: isAuthenticator ? 'authenticator' : 'otp',
          otp: isAuthenticator ? null : _otp,
          twoFactorCode: isAuthenticator ? _twoFactorCode : null,
          trustDevice: _trustDevice,
        );

    if (success && mounted) {
      await ref.read(tenantProvider.notifier).clearBusinessSelection();
      await ref.read(tenantProvider.notifier).fetchBusinesses();
      if (mounted) context.go('/dashboard');
    } else if (mounted) {
      final error =
          ref.read(authProvider).error ?? 'Invalid OTP. Please try again.';
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error),
          backgroundColor: const Color(0xFF1E293B),
        ),
      );
    }
  }

  Future<void> _handleResendCode() async {
    if (_method == LoginVerificationMethod.authenticator) return;
    final success = await ref
        .read(authProvider.notifier)
        .switchLoginMethod(_method.apiValue);

    if (!mounted) return;

    if (success) {
      _startTimer(ref.read(authProvider).resendAfter);
    } else {
      final error = ref.read(authProvider).error ?? 'Unable to resend OTP.';
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error),
          backgroundColor: const Color(0xFF1E293B),
        ),
      );
    }
  }

  Future<void> _chooseVerificationMethod() async {
    final authState = ref.read(authProvider);
    final methods = authState.availableLoginMethods
        .map(LoginVerificationMethodUi.fromApi)
        .toSet()
        .toList();
    if (!methods.contains(_method)) methods.insert(0, _method);

    final selected = await showLoginMethodPicker(
      context,
      current: _method,
      methods: methods,
    );
    if (!mounted || selected == null || selected == _method) return;

    await _activateVerificationMethod(selected);
  }

  Future<void> _activateVerificationMethod(
    LoginVerificationMethod selected,
  ) async {
    if (selected == _method) return;

    final success = await ref
        .read(authProvider.notifier)
        .switchLoginMethod(selected.apiValue);
    if (!mounted) return;
    if (!success) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            ref.read(authProvider).error ??
                'Unable to change the verification method.',
          ),
          backgroundColor: const Color(0xFF1E293B),
        ),
      );
      return;
    }

    setState(() {
      _method = selected;
      _otp = '';
      _twoFactorCode = '';
    });
    if (selected == LoginVerificationMethod.authenticator) {
      _timer?.cancel();
    } else {
      _startTimer(ref.read(authProvider).resendAfter);
    }
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final isAuthenticator = _method == LoginVerificationMethod.authenticator;
    final String contactDisplay =
        authState.maskedLoginDestinations[_method.apiValue] ??
            authState.maskedLoginDestination ??
            widget.extraData?['contact']?.toString() ??
            '';
    final String timerFormatted =
        '${_secondsRemaining ~/ 60}:${(_secondsRemaining % 60).toString().padLeft(2, '0')}';

    return Scaffold(
      backgroundColor: const Color(0xFFF5F8FF),
      body: Stack(
        key: const ValueKey('login-verification-full-height-stack'),
        fit: StackFit.expand,
        children: [
          // Background wave blobs
          Positioned(
            bottom: -40,
            left: -30,
            child: Opacity(
              opacity: 0.15,
              child: Container(
                width: 260,
                height: 260,
                decoration: const BoxDecoration(
                  shape: BoxShape.circle,
                  color: Color(0xFF1E56F0),
                ),
              ),
            ),
          ),
          Positioned(
            bottom: -60,
            right: -50,
            child: Opacity(
              opacity: 0.12,
              child: Container(
                width: 200,
                height: 200,
                decoration: const BoxDecoration(
                  shape: BoxShape.circle,
                  color: Color(0xFF3B82F6),
                ),
              ),
            ),
          ),

          SafeArea(
            child: SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 24.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  DhanodeAuthHeader(
                    onBack: () => context.pop(),
                    showBackButton: true,
                    logoSize: 56,
                  ),

                  const SizedBox(height: 32),

                  // Headline
                  Text(
                    isAuthenticator
                        ? 'Authenticator Verification'
                        : 'Enter Verification Code',
                    style: TextStyle(
                      fontSize: 26,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF0A1B39),
                      letterSpacing: -0.5,
                    ),
                  ),
                  const SizedBox(height: 10),

                  // Subtitle
                  if (isAuthenticator)
                    const Text(
                      'Enter the current 6-digit code from your authenticator app.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 14, color: Color(0xFF64748B)),
                    )
                  else ...[
                    Text.rich(
                      TextSpan(
                        text: 'We sent a 6-digit OTP to ',
                        style: const TextStyle(
                          fontSize: 14,
                          color: Color(0xFF64748B),
                        ),
                        children: [
                          TextSpan(
                            text: contactDisplay,
                            style: const TextStyle(
                              fontWeight: FontWeight.w700,
                              color: Color(0xFF0A1B39),
                            ),
                          ),
                        ],
                      ),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 6),
                    const Text(
                      'This OTP is valid for 5 minutes.',
                      style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                    ),
                    const SizedBox(height: 8),
                    GestureDetector(
                      onTap: () => context.pop(),
                      child: const Text(
                        'Change account',
                        style: TextStyle(
                          color: Color(0xFF2563EB),
                          fontWeight: FontWeight.w700,
                          fontSize: 14,
                        ),
                      ),
                    ),
                  ],

                  const SizedBox(height: 18),

                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 12,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(9),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Icon(
                            _method.icon,
                            color: const Color(0xFF0066FF),
                            size: 21,
                          ),
                        ),
                        const SizedBox(width: 11),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'SELECTED METHOD',
                                style: TextStyle(
                                  color: Color(0xFF64748B),
                                  fontSize: 10,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: 0.8,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                _method.title,
                                style: const TextStyle(
                                  color: Color(0xFF0A1B39),
                                  fontSize: 15,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ],
                          ),
                        ),
                        TextButton(
                          onPressed: authState.isLoading
                              ? null
                              : _chooseVerificationMethod,
                          child: const Text(
                            'Change',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                        ),
                      ],
                    ),
                  ),

                  TextButton.icon(
                    onPressed:
                        authState.isLoading ? null : _chooseVerificationMethod,
                    icon: const Icon(Icons.swap_horiz_rounded, size: 19),
                    label: Text(
                      authState.twoFactorRequired
                          ? 'Try another way (Email, Mobile or 2FA)'
                          : 'Try another way (Email or Mobile)',
                      style: const TextStyle(
                        color: Color(0xFF0066FF),
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        decoration: TextDecoration.underline,
                        decorationColor: Color(0xFF0066FF),
                      ),
                    ),
                  ),

                  if (authState.twoFactorRequired && !isAuthenticator) ...[
                    const SizedBox(height: 2),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: OutlinedButton.icon(
                        onPressed: authState.isLoading
                            ? null
                            : () => _activateVerificationMethod(
                                  LoginVerificationMethod.authenticator,
                                ),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFF0F4CBA),
                          backgroundColor: const Color(0xFFEFF6FF),
                          side: const BorderSide(color: Color(0xFF93C5FD)),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                          ),
                        ),
                        icon: const Icon(Icons.security_rounded, size: 20),
                        label: const Text(
                          'Switch to Authenticator (2FA)',
                          style: TextStyle(fontWeight: FontWeight.w700),
                        ),
                      ),
                    ),
                  ],

                  const SizedBox(height: 22),

                  // OTP Input
                  if (isAuthenticator)
                    TextField(
                      keyboardType: TextInputType.number,
                      maxLength: 6,
                      obscureText: true,
                      onChanged: (value) => _twoFactorCode = value,
                      decoration: const InputDecoration(
                        labelText: '6-digit authenticator code',
                        prefixIcon: Icon(Icons.security_rounded),
                        border: OutlineInputBorder(),
                        counterText: '',
                      ),
                    )
                  else
                    DhanodeOtpField(
                      key: ValueKey(_method),
                      length: 6,
                      onChanged: (val) => _otp = val,
                      onCompleted: (val) {
                        _otp = val;
                        _handleVerifyLogin();
                      },
                    ),

                  const SizedBox(height: 16),

                  // Timer
                  if (!isAuthenticator)
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(
                          Icons.access_time_rounded,
                          color: Color(0xFF64748B),
                          size: 15,
                        ),
                        const SizedBox(width: 5),
                        if (_secondsRemaining > 0)
                          Text(
                            'Resend in $timerFormatted',
                            style: TextStyle(
                              fontSize: 13,
                              color: Color(0xFF64748B),
                              fontWeight: FontWeight.w500,
                            ),
                          )
                        else
                          GestureDetector(
                            onTap: _handleResendCode,
                            child: const Text(
                              'Resend Code',
                              style: TextStyle(
                                color: Color(0xFF2563EB),
                                fontWeight: FontWeight.w700,
                                fontSize: 13,
                              ),
                            ),
                          ),
                      ],
                    ),

                  const SizedBox(height: 28),

                  // Verify & Login button
                  SizedBox(
                    width: double.infinity,
                    height: 54,
                    child: ElevatedButton(
                      onPressed:
                          authState.isLoading ? null : _handleVerifyLogin,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0066FF),
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                        elevation: 0,
                      ),
                      child: authState.isLoading
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                color: Colors.white,
                                strokeWidth: 2,
                              ),
                            )
                          : const Text(
                              'Verify & Login',
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                    ),
                  ),

                  const SizedBox(height: 24),

                  // Trust this device
                  Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 16, vertical: 14),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: const Color(0xFFE2E8F0),
                        width: 1,
                      ),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: const Color(0xFFDBEAFE),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: const Icon(
                            Icons.verified_user_outlined,
                            color: Color(0xFF2563EB),
                            size: 20,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: const [
                              Text(
                                'Trust this device for 30 days',
                                style: TextStyle(
                                  fontWeight: FontWeight.w700,
                                  fontSize: 14,
                                  color: Color(0xFF0A1B39),
                                ),
                              ),
                              SizedBox(height: 2),
                              Text(
                                'Stay signed in without OTP on this device',
                                style: TextStyle(
                                  fontSize: 12,
                                  color: Color(0xFF64748B),
                                ),
                              ),
                            ],
                          ),
                        ),
                        Switch(
                          value: _trustDevice,
                          activeThumbColor: const Color(0xFF2563EB),
                          onChanged: (val) =>
                              setState(() => _trustDevice = val),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 32),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
