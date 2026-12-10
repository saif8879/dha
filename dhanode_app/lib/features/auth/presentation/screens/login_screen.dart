import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/widgets/dhanode_text_field.dart';
import '../widgets/login_method_picker.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _inputController = TextEditingController();
  bool _isMobileLogin = true;
  final String _countryCode = '+91';

  @override
  void dispose() {
    _inputController.dispose();
    super.dispose();
  }

  void _handleSendOtp() async {
    final value = _inputController.text.trim();
    if (value.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(_isMobileLogin
              ? 'Please enter your mobile number'
              : 'Please enter your work email'),
          backgroundColor: const Color(0xFF1E293B),
        ),
      );
      return;
    }

    final success = await ref.read(authProvider.notifier).requestLoginOtp(
          mobile: _isMobileLogin ? value : null,
          email: !_isMobileLogin ? value : null,
          countryCode: _countryCode,
        );

    if (success && mounted) {
      context.push('/login-otp', extra: {
        'type': _isMobileLogin ? 'mobile' : 'email',
        'contact': _isMobileLogin ? '$_countryCode $value' : value,
        'country_code': _countryCode,
        'mobile': _isMobileLogin ? value : null,
        'email': !_isMobileLogin ? value : null,
      });
    } else if (mounted) {
      final error = ref.read(authProvider).error ??
          'Unable to send OTP. Please try again.';
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error),
          backgroundColor: const Color(0xFF1E293B),
        ),
      );
    }
  }

  Future<void> _chooseLoginMethod() async {
    final current = _isMobileLogin
        ? LoginVerificationMethod.mobile
        : LoginVerificationMethod.email;
    final selected = await showLoginMethodPicker(
      context,
      current: current,
      methods: const [
        LoginVerificationMethod.mobile,
        LoginVerificationMethod.email,
      ],
    );
    if (!mounted || selected == null || selected == current) return;
    setState(() {
      _isMobileLogin = selected == LoginVerificationMethod.mobile;
      _inputController.clear();
    });
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFF5F8FF),
      body: Stack(
        children: [
          // Background wave bottom-left
          Positioned(
            bottom: -40,
            left: -30,
            child: _buildWaveBg(const Color(0xFF1E56F0), 280),
          ),
          // Background wave bottom-right
          Positioned(
            bottom: -60,
            right: -50,
            child: _buildWaveBg(const Color(0xFF3B82F6), 200),
          ),

          SafeArea(
            child: SingleChildScrollView(
              padding:
                  const EdgeInsets.symmetric(horizontal: 24.0, vertical: 12.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  DhanodeAuthHeader(
                    onBack: () => context.pop(),
                    showBackButton: true,
                    logoSize: 52,
                  ),

                  const SizedBox(height: 24),
                  // Title
                  const Text(
                    'Welcome Back',
                    style: TextStyle(
                      fontSize: 28,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF0A1435),
                      letterSpacing: -0.5,
                    ),
                  ),
                  const SizedBox(height: 6),
                  const Text(
                    'Login securely with a one-time password',
                    style: TextStyle(
                      fontSize: 15,
                      color: Color(0xFF64748B),
                    ),
                  ),

                  const SizedBox(height: 28),

                  // Keep alternate methods behind one clear action so they do
                  // not look like simultaneous login requirements.
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 10,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                        color: const Color(0xFFE2E8F0),
                        width: 1,
                      ),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(9),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Icon(
                            _isMobileLogin
                                ? Icons.smartphone_rounded
                                : Icons.mail_outline_rounded,
                            size: 20,
                            color: const Color(0xFF0066FF),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            _isMobileLogin ? 'Mobile OTP' : 'Email OTP',
                            style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w700,
                              color: Color(0xFF0A1B39),
                            ),
                          ),
                        ),
                        TextButton(
                          onPressed: _chooseLoginMethod,
                          child: const Text(
                            'Try another way',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 24),

                  // Input field
                  if (_isMobileLogin) ...[
                    Align(
                      alignment: Alignment.centerLeft,
                      child: const Text(
                        'Mobile Number',
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                          color: Color(0xFF334155),
                        ),
                      ),
                    ),
                    const SizedBox(height: 8),
                    Container(
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: const Color(0xFFE2E8F0),
                          width: 1,
                        ),
                      ),
                      child: Row(
                        children: [
                          const SizedBox(width: 14),
                          GestureDetector(
                            onTap: () {},
                            child: Row(
                              children: [
                                Text(
                                  _countryCode,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                    fontSize: 15,
                                    color: Color(0xFF0A1B39),
                                  ),
                                ),
                                const Icon(
                                  Icons.keyboard_arrow_down_rounded,
                                  color: Color(0xFF64748B),
                                  size: 18,
                                ),
                              ],
                            ),
                          ),
                          Container(
                            margin: const EdgeInsets.symmetric(horizontal: 10),
                            width: 1,
                            height: 24,
                            color: const Color(0xFFE2E8F0),
                          ),
                          Expanded(
                            child: TextFormField(
                              controller: _inputController,
                              keyboardType: TextInputType.phone,
                              style: const TextStyle(
                                fontSize: 15,
                                color: Color(0xFF0A1B39),
                              ),
                              decoration: const InputDecoration(
                                hintText: 'Enter mobile number',
                                hintStyle: TextStyle(color: Color(0xFF94A3B8)),
                                border: InputBorder.none,
                                contentPadding:
                                    EdgeInsets.symmetric(vertical: 16),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ] else
                    DhanodeTextField(
                      label: 'Work Email',
                      hint: 'Enter work email address',
                      controller: _inputController,
                      keyboardType: TextInputType.emailAddress,
                      prefixIcon: const Icon(
                        Icons.mail_outline_rounded,
                        color: Color(0xFF64748B),
                        size: 20,
                      ),
                    ),

                  const SizedBox(height: 20),

                  // Send OTP button
                  SizedBox(
                    width: double.infinity,
                    height: 54,
                    child: ElevatedButton(
                      onPressed: authState.isLoading ? null : _handleSendOtp,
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
                          : Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  _isMobileLogin
                                      ? 'Send mobile OTP'
                                      : 'Send email OTP',
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(width: 8),
                                const Icon(Icons.arrow_forward_rounded,
                                    size: 18),
                              ],
                            ),
                    ),
                  ),

                  const SizedBox(height: 28),

                  // OR divider
                  Row(
                    children: [
                      Expanded(
                        child: Divider(
                          color: const Color(0xFFE2E8F0),
                          thickness: 1,
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        child: Text(
                          'OR',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: const Color(0xFF94A3B8),
                            letterSpacing: 1.2,
                          ),
                        ),
                      ),
                      Expanded(
                        child: Divider(
                          color: const Color(0xFFE2E8F0),
                          thickness: 1,
                        ),
                      ),
                    ],
                  ),

                  const SizedBox(height: 20),

                  // New to Dhanode?
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Text(
                        'New to Dhanode? ',
                        style: TextStyle(
                          fontSize: 14,
                          color: Color(0xFF64748B),
                        ),
                      ),
                      GestureDetector(
                        onTap: () => context.push('/register'),
                        child: const Text(
                          'Create Account',
                          style: TextStyle(
                            fontSize: 14,
                            color: Color(0xFF0066FF),
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ],
                  ),

                  const SizedBox(height: 60),

                  // No password needed
                  Column(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.lock_outline_rounded,
                          color: Color(0xFF2563EB),
                          size: 20,
                        ),
                      ),
                      const SizedBox(height: 6),
                      const Text(
                        'No password needed',
                        style: TextStyle(
                          fontSize: 13,
                          color: Color(0xFF64748B),
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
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

  Widget _buildWaveBg(Color color, double size) {
    return Opacity(
      opacity: 0.18,
      child: Container(
        width: size,
        height: size,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: color,
        ),
      ),
    );
  }
}
