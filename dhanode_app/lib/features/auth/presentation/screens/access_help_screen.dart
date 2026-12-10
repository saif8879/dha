import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_typography.dart';
import '../../../../core/widgets/dhanode_button.dart';
import '../../../../core/widgets/dhanode_text_field.dart';
import '../../data/auth_repository.dart';

class AccessHelpScreen extends StatefulWidget {
  const AccessHelpScreen({super.key});

  @override
  State<AccessHelpScreen> createState() => _AccessHelpScreenState();
}

class _AccessHelpScreenState extends State<AccessHelpScreen> {
  final _emailController = TextEditingController();
  final _mobileController = TextEditingController();
  final _issueController = TextEditingController();
  final AuthRepository _authRepo = AuthRepository();
  bool _isLoading = false;
  bool _isSubmitted = false;
  String? _errorMessage;

  @override
  void dispose() {
    _emailController.dispose();
    _mobileController.dispose();
    _issueController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final email = _emailController.text.trim();
    final mobile = _mobileController.text.trim();
    final desc = _issueController.text.trim();

    if (email.isEmpty || mobile.isEmpty || desc.isEmpty) {
      setState(() {
        _errorMessage = 'Please provide your email, phone, and describe the issue.';
      });
      return;
    }

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      await _authRepo.submitAccessHelp(
        email: email,
        mobile: mobile,
        description: desc,
      );
      setState(() {
        _isSubmitted = true;
      });
    } catch (e) {
      setState(() {
        _errorMessage = e.toString();
      });
    } finally {
      setState(() {
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Account Access Help'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 18),
          onPressed: () => context.pop(),
        ),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 16.0),
          child: _isSubmitted
              ? Column(
                  children: [
                    const SizedBox(height: 40),
                    Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        color: DhanodeColors.successLight,
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(Icons.check_circle_outline, color: DhanodeColors.success, size: 50),
                    ),
                    const SizedBox(height: 24),
                    Text(
                      'Help Request Submitted',
                      style: DhanodeTypography.headlineLarge(context),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      'Our support team has received your access recovery request. We will reach out to your registered phone & email within 2-4 hours.',
                      style: DhanodeTypography.bodyMedium(
                        context,
                        color: isDark ? DhanodeColors.textSecondaryDark : DhanodeColors.textSecondaryLight,
                      ),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 36),
                    DhanodeButton(
                      text: 'Back to Sign In',
                      onPressed: () => context.go('/login'),
                    ),
                  ],
                )
              : Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Lost Access to Your Account?',
                      style: DhanodeTypography.displaySmall(context),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'If you lost your 2FA authenticator, changed your SIM card, or cannot receive OTPs, submit your details below.',
                      style: DhanodeTypography.bodyMedium(
                        context,
                        color: isDark ? DhanodeColors.textSecondaryDark : DhanodeColors.textSecondaryLight,
                      ),
                    ),
                    const SizedBox(height: 28),
                    if (_errorMessage != null)
                      Container(
                        padding: const EdgeInsets.all(12),
                        margin: const EdgeInsets.only(bottom: 20),
                        decoration: BoxDecoration(
                          color: isDark ? const Color(0xFF3F1D1D) : DhanodeColors.errorLight,
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: DhanodeColors.error.withOpacity(0.3)),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.error_outline, color: DhanodeColors.error, size: 20),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                _errorMessage!,
                                style: const TextStyle(
                                  color: DhanodeColors.error,
                                  fontSize: 13,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    DhanodeTextField(
                      label: 'Account Email *',
                      hint: 'your@email.com',
                      controller: _emailController,
                      keyboardType: TextInputType.emailAddress,
                      prefixIcon: const Icon(Icons.email_outlined, size: 20),
                    ),
                    const SizedBox(height: 16),
                    DhanodeTextField(
                      label: 'Registered Phone Number *',
                      hint: '9876543210',
                      controller: _mobileController,
                      keyboardType: TextInputType.phone,
                      prefixIcon: const Icon(Icons.phone_outlined, size: 20),
                    ),
                    const SizedBox(height: 16),
                    DhanodeTextField(
                      label: 'Describe What Happened *',
                      hint: 'e.g. Changed phone number / lost access to authenticator app...',
                      controller: _issueController,
                      maxLines: 4,
                    ),
                    const SizedBox(height: 32),
                    DhanodeButton(
                      text: 'Submit Recovery Request',
                      isLoading: _isLoading,
                      onPressed: _submit,
                    ),
                  ],
                ),
        ),
      ),
    );
  }
}
