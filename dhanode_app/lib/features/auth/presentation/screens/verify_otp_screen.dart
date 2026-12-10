import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/theme/app_typography.dart';
import '../../../../core/widgets/dhanode_button.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/widgets/dhanode_otp_field.dart';
import '../../../../core/widgets/dhanode_stepper.dart';
import '../providers/registration_provider.dart';

class VerifyOtpScreen extends ConsumerStatefulWidget {
  const VerifyOtpScreen({super.key});

  @override
  ConsumerState<VerifyOtpScreen> createState() => _VerifyOtpScreenState();
}

class _VerifyOtpScreenState extends ConsumerState<VerifyOtpScreen> {
  String _mobileOtp = '';
  int _secondsRemaining = 60;
  Timer? _timer;
  bool _resending = false;

  @override
  void initState() {
    super.initState();
    _startTimer(ref.read(registrationProvider).resendAfter);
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

  void _handleVerify() async {
    if (_mobileOtp.length < 6) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Enter the 6-digit OTP sent to your mobile'),
        ),
      );
      return;
    }

    final notifier = ref.read(registrationProvider.notifier);
    final success = await notifier.verifyMobileOtp(_mobileOtp);

    if (success && mounted) {
      context.push('/onboarding/organization');
    } else if (mounted) {
      final error =
          ref.read(registrationProvider).errorMessage ??
          'OTP verification failed. Please request a new code.';
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error),
          backgroundColor: const Color(0xFFB91C1C),
        ),
      );
    }
  }

  Future<void> _handleResend(String channel) async {
    if (_secondsRemaining > 0 || _resending) return;
    setState(() => _resending = true);
    final success = await ref
        .read(registrationProvider.notifier)
        .resendOtp(channel);
    if (!mounted) return;
    setState(() => _resending = false);
    if (success) {
      _startTimer(ref.read(registrationProvider).resendAfter);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text('A new $channel OTP was sent.')));
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            ref.read(registrationProvider).errorMessage ??
                'Unable to resend OTP.',
          ),
          backgroundColor: const Color(0xFFB91C1C),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final regState = ref.watch(registrationProvider);
    final String timerFormatted =
        '${_secondsRemaining ~/ 60}:${(_secondsRemaining % 60).toString().padLeft(2, '0')}';

    return Scaffold(
      backgroundColor: isDark
          ? const Color(0xFF0A0F1D)
          : const Color(0xFFF8FAFC),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 16.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              // Top Header: Back button + Centered Logo
              DhanodeAuthHeader(
                onBack: () => context.pop(),
                showBackButton: true,
                logoSize: 52,
              ),

              const SizedBox(height: 16),
              const Text(
                'Step 1 of 4',
                style: TextStyle(
                  color: Color(0xFF0066FF),
                  fontWeight: FontWeight.w700,
                  fontSize: 14,
                ),
              ),
              const SizedBox(height: 12),
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 16),
                child: DhanodeStepper(currentStep: 1, totalSteps: 4),
              ),

              const SizedBox(height: 18),
              // Heading
              Text(
                'Verify Your Account',
                style: DhanodeTypography.headlineLarge(context).copyWith(
                  fontWeight: FontWeight.w800,
                  fontSize: 26,
                  color: isDark ? Colors.white : const Color(0xFF0A1B39),
                  letterSpacing: -0.5,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                'Verify your mobile number to continue',
                textAlign: TextAlign.center,
                style: DhanodeTypography.bodyMedium(
                  context,
                ).copyWith(color: const Color(0xFF64748B), fontSize: 14),
              ),
              const SizedBox(height: 6),
              const Text(
                'Each OTP is valid for 5 minutes.',
                style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
              ),

              const SizedBox(height: 24),
              // Mobile verification uses the SMS delivered during registration.
              _buildOtpCard(
                context,
                isDark: isDark,
                icon: Icons.smartphone_rounded,
                iconColor: const Color(0xFF0066FF),
                title: 'Mobile Verification',
                contactValue: regState.mobile?.isNotEmpty == true
                    ? '+91 ${regState.mobile}'
                    : 'Your registered mobile number',
                subtext: 'Enter the 6-digit code sent to your mobile',
                timerText: timerFormatted,
                canResend: _secondsRemaining == 0,
                onChanged: (val) => _mobileOtp = val,
                onResend: () => _handleResend('mobile'),
                onChangeContact: () => context.pop(),
              ),

              const SizedBox(height: 28),
              // CTA Button: Verify & Continue ->
              DhanodeButton(
                text: 'Verify & Continue',
                icon: const Icon(
                  Icons.arrow_forward_rounded,
                  color: Colors.white,
                  size: 18,
                ),
                height: 54,
                borderRadius: 14,
                isLoading: regState.isLoading,
                onPressed: _handleVerify,
              ),

              const SizedBox(height: 24),
              // Security Priority Badge
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: isDark
                      ? const Color(0xFF1B243B)
                      : const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: isDark
                        ? const Color(0xFF2A3756)
                        : const Color(0xFFDBEAFE),
                    width: 1,
                  ),
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: const BoxDecoration(
                        color: Color(0xFF0066FF),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        Icons.verified_user_rounded,
                        color: Colors.white,
                        size: 20,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Your security is our priority',
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 13,
                              color: isDark
                                  ? Colors.white
                                  : const Color(0xFF0F172A),
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Only one verified OTP is required. Your information remains encrypted.',
                            style: TextStyle(
                              fontSize: 11,
                              color: isDark
                                  ? const Color(0xFF94A3B8)
                                  : const Color(0xFF64748B),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildOtpCard(
    BuildContext context, {
    required bool isDark,
    required IconData icon,
    required Color iconColor,
    required String title,
    required String contactValue,
    required String subtext,
    required String timerText,
    required bool canResend,
    required ValueChanged<String> onChanged,
    required VoidCallback onResend,
    required VoidCallback onChangeContact,
  }) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF1B243B) : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: isDark ? const Color(0xFF2A3756) : const Color(0xFFE2E8F0),
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: const Color(0xFFDBEAFE),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: iconColor, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 15,
                        color: isDark ? Colors.white : const Color(0xFF0F172A),
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      contactValue,
                      style: TextStyle(
                        fontSize: 13,
                        color: isDark
                            ? const Color(0xFF94A3B8)
                            : const Color(0xFF64748B),
                      ),
                    ),
                  ],
                ),
              ),
              GestureDetector(
                onTap: onChangeContact,
                child: const Text(
                  'Change',
                  style: TextStyle(
                    color: Color(0xFF0066FF),
                    fontWeight: FontWeight.bold,
                    fontSize: 13,
                  ),
                ),
              ),
            ],
          ),
          const Divider(height: 24, thickness: 1, color: Color(0xFFF1F5F9)),
          Text(
            subtext,
            style: TextStyle(
              fontSize: 13,
              color: isDark ? const Color(0xFF94A3B8) : const Color(0xFF64748B),
            ),
          ),
          const SizedBox(height: 14),
          DhanodeOtpField(
            length: 6,
            onChanged: onChanged,
            onCompleted: onChanged,
          ),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text.rich(
                TextSpan(
                  text: 'Resend code in ',
                  style: TextStyle(
                    fontSize: 13,
                    color: isDark
                        ? const Color(0xFF94A3B8)
                        : const Color(0xFF64748B),
                  ),
                  children: [
                    TextSpan(
                      text: timerText,
                      style: const TextStyle(
                        color: Color(0xFF0066FF),
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ],
                ),
              ),
              if (canResend)
                GestureDetector(
                  onTap: onResend,
                  child: const Text(
                    'Resend Now',
                    style: TextStyle(
                      color: Color(0xFF0066FF),
                      fontWeight: FontWeight.bold,
                      fontSize: 13,
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _stepCircle(int step, bool isReached, bool isActive) {
    return Container(
      width: 28,
      height: 28,
      decoration: BoxDecoration(
        color: isActive
            ? const Color(0xFF0066FF)
            : (isReached ? const Color(0xFFDBEAFE) : Colors.transparent),
        shape: BoxShape.circle,
        border: Border.all(
          color: isReached ? const Color(0xFF0066FF) : const Color(0xFFCBD5E1),
          width: 1.5,
        ),
      ),
      child: Center(
        child: isReached && !isActive
            ? const Icon(Icons.check, size: 14, color: Color(0xFF0066FF))
            : Text(
                '$step',
                style: TextStyle(
                  color: isActive ? Colors.white : const Color(0xFF64748B),
                  fontWeight: FontWeight.bold,
                  fontSize: 12,
                ),
              ),
      ),
    );
  }

  Widget _stepLine(bool isCompleted) {
    return Container(
      width: 40,
      height: 2,
      color: isCompleted ? const Color(0xFF0066FF) : const Color(0xFFE2E8F0),
    );
  }
}
