import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../../data/app_data_repository.dart';
import '../../data/privacy_repository.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/auth/biometric_auth_service.dart';
import '../../../../core/network/api_exceptions.dart';

// ==============================================================================
// SCREEN 107 (Set 24 - Image 1): Account & Security Screen
// ==============================================================================
class AccountAndSecurityScreen extends StatefulWidget {
  const AccountAndSecurityScreen({super.key});

  @override
  State<AccountAndSecurityScreen> createState() =>
      _AccountAndSecurityScreenState();
}

class _AccountAndSecurityScreenState extends State<AccountAndSecurityScreen> {
  final _biometricAuth = BiometricAuthService();
  bool _biometric = false;
  bool _biometricAvailable = false;
  bool _twoFactorEnabled = false;
  bool _securityLoading = true;

  @override
  void initState() {
    super.initState();
    _biometric = _biometricAuth.isEnabled;
    _loadSecurity();
  }

  Future<void> _loadSecurity() async {
    try {
      final status = await AppDataRepository().securityStatus();
      final available = await _biometricAuth.canUseBiometrics();
      if (mounted) {
        setState(() {
          _twoFactorEnabled = status['two_factor_enabled'] == true;
          _biometricAvailable = available;
          if (!available) _biometric = false;
        });
      }
    } finally {
      if (mounted) setState(() => _securityLoading = false);
    }
  }

  Future<void> _toggleBiometric(bool enabled) async {
    try {
      await _biometricAuth.setEnabled(enabled);
      if (!mounted) return;
      setState(() => _biometric = enabled);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(enabled
            ? 'Biometric login enabled. Dhanode will ask every time the app opens.'
            : 'Biometric login disabled.'),
      ));
    } catch (error) {
      if (!mounted) return;
      setState(() => _biometric = _biometricAuth.isEnabled);
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(error.toString())));
    }
  }

  Future<void> _disableTwoFactor() async {
    final controller = TextEditingController();
    final code = await showDialog<String>(
        context: context,
        builder: (context) => AlertDialog(
                title: const Text('Disable two-factor authentication'),
                content: TextField(
                    controller: controller,
                    keyboardType: TextInputType.number,
                    maxLength: 6,
                    obscureText: true,
                    decoration: const InputDecoration(
                        labelText: 'Current authenticator code')),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(context),
                      child: const Text('Cancel')),
                  FilledButton(
                      onPressed: () => Navigator.pop(context, controller.text),
                      child: const Text('Disable'))
                ]));
    controller.dispose();
    if (code == null || code.length != 6) return;
    try {
      await AppDataRepository().disableTwoFactor(code: code);
      if (mounted) {
        setState(() => _twoFactorEnabled = false);
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
            content: Text('Two-factor authentication disabled.')));
      }
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Account & Security',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('105',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Security Score Hero Card
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                      colors: [Color(0xFF0D6EFD), Color(0xFF0A1B39)],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: const Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Security Score',
                            style: TextStyle(
                                fontSize: 11,
                                color: Colors.white70,
                                fontWeight: FontWeight.bold)),
                        SizedBox(height: 4),
                        Text('Strong • 85%',
                            style: TextStyle(
                                fontSize: 22,
                                fontWeight: FontWeight.w900,
                                color: Colors.white)),
                        SizedBox(height: 2),
                        Text('Great job! Your account is secure.',
                            style:
                                TextStyle(fontSize: 10, color: Colors.white70)),
                      ],
                    ),
                    CircleAvatar(
                        radius: 28,
                        backgroundColor: Colors.white24,
                        child: Text('85%',
                            style: TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.bold))),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Personal Login Details Box
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    Row(children: [
                      Icon(Icons.email_outlined,
                          color: Color(0xFF0D6EFD), size: 18),
                      SizedBox(width: 10),
                      Text('rajesh@acme.in',
                          style: TextStyle(
                              fontSize: 13, fontWeight: FontWeight.bold)),
                      Spacer(),
                      Container(
                          padding:
                              EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                              color: Color(0xFFDCFCE7),
                              borderRadius:
                                  BorderRadius.all(Radius.circular(4))),
                          child: Text('Verified',
                              style: TextStyle(
                                  fontSize: 9,
                                  color: Color(0xFF16A34A),
                                  fontWeight: FontWeight.bold)))
                    ]),
                    Divider(height: 20),
                    Row(children: [
                      Icon(Icons.phone_outlined,
                          color: Color(0xFF0D6EFD), size: 18),
                      SizedBox(width: 10),
                      Text('+91 98765 43210',
                          style: TextStyle(
                              fontSize: 13, fontWeight: FontWeight.bold)),
                      Spacer(),
                      Container(
                          padding:
                              EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                              color: Color(0xFFDCFCE7),
                              borderRadius:
                                  BorderRadius.all(Radius.circular(4))),
                          child: Text('Verified',
                              style: TextStyle(
                                  fontSize: 9,
                                  color: Color(0xFF16A34A),
                                  fontWeight: FontWeight.bold)))
                    ]),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Security Settings List
              Container(
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    ListTile(
                        leading: const Icon(Icons.security_rounded,
                            color: Color(0xFF0D6EFD)),
                        title: const Text('Two-Factor Authentication',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        subtitle: Text(_securityLoading
                            ? 'Checking status…'
                            : (_twoFactorEnabled
                                ? 'Enabled • tap to disable'
                                : 'Disabled • tap to enable')),
                        trailing: _securityLoading
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child:
                                    CircularProgressIndicator(strokeWidth: 2))
                            : Switch(
                                value: _twoFactorEnabled,
                                onChanged: (enabled) {
                                  if (enabled) {
                                    context.push('/more/2fa-setup');
                                  } else {
                                    _disableTwoFactor();
                                  }
                                }),
                        onTap: _securityLoading
                            ? null
                            : () {
                                if (_twoFactorEnabled) {
                                  _disableTwoFactor();
                                } else {
                                  context.push('/more/2fa-setup');
                                }
                              }),
                    const Divider(height: 1),
                    ListTile(
                        leading: const Icon(Icons.fingerprint_rounded,
                            color: Color(0xFF0D6EFD)),
                        title: const Text('Biometric Login',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        subtitle: Text(_biometricAvailable
                            ? 'Ask biometric every time app opens'
                            : 'No biometric lock is available on this device'),
                        trailing: Switch(
                            value: _biometric,
                            onChanged:
                                _biometricAvailable ? _toggleBiometric : null)),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Active Sessions Button
              SizedBox(
                width: double.infinity,
                height: 48,
                child: OutlinedButton.icon(
                  onPressed: () => context.push('/more/active-sessions'),
                  icon: const Icon(Icons.devices_rounded,
                      size: 16, color: Color(0xFF0D6EFD)),
                  label: const Text('Review Active Sessions',
                      style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD))),
                  style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0D6EFD)),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 109 (Set 24 - Image 3): Set Up Two-Factor Authentication Screen
// ==============================================================================
class SetUpTwoFactorAuthScreen extends StatefulWidget {
  const SetUpTwoFactorAuthScreen({super.key});

  @override
  State<SetUpTwoFactorAuthScreen> createState() =>
      _SetUpTwoFactorAuthScreenState();
}

class _SetUpTwoFactorAuthScreenState extends State<SetUpTwoFactorAuthScreen> {
  bool _loading = false;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Two-Factor Authentication',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('107',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Set up an authenticator app',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 12),

              // Method Options List
              const Card(
                  child: ListTile(
                      leading: Icon(Icons.security, color: Color(0xFF0D6EFD)),
                      title: Text(
                          'Google Authenticator / Authy / Microsoft Authenticator'),
                      subtitle: Text(
                          'Tap Continue Setup, scan the QR code, then enter the changing 6-digit OTP.'))),
              const SizedBox(height: 24),

              // Continue Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: _loading
                      ? null
                      : () async {
                          setState(() => _loading = true);
                          try {
                            final setup =
                                await AppDataRepository().setupTwoFactor();
                            if (context.mounted)
                              context.push('/more/verify-2fa', extra: setup);
                          } catch (error) {
                            if (context.mounted)
                              ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text(error.toString())));
                          } finally {
                            if (mounted) setState(() => _loading = false);
                          }
                        },
                  icon: _loading
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                              strokeWidth: 2, color: Colors.white))
                      : const Icon(Icons.qr_code_rounded,
                          color: Colors.white, size: 18),
                  label: const Text('Generate QR Code',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 110 (Set 24 - Image 4): Change Password Screen
// ==============================================================================
class ChangePasswordScreen extends StatelessWidget {
  const ChangePasswordScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Change Password',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('106',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(
                  obscureText: true,
                  decoration: InputDecoration(
                      labelText: 'Current Password',
                      filled: true,
                      fillColor: Colors.white,
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12)))),
              const SizedBox(height: 14),
              TextField(
                  obscureText: true,
                  decoration: InputDecoration(
                      labelText: 'New Password',
                      filled: true,
                      fillColor: Colors.white,
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12)))),
              const SizedBox(height: 14),
              TextField(
                  obscureText: true,
                  decoration: InputDecoration(
                      labelText: 'Confirm New Password',
                      filled: true,
                      fillColor: Colors.white,
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12)))),
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton(
                  onPressed: () => context.pop(),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                  child: const Text('Update Password',
                      style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: Colors.white)),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 111 (Set 24 - Image 5): Active Sessions Screen
// ==============================================================================
class ActiveSessionsScreen extends StatelessWidget {
  const ActiveSessionsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Active Sessions',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('109',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(12)),
                child: const Row(children: [
                  Icon(Icons.shield_outlined, color: Color(0xFF0D6EFD)),
                  SizedBox(width: 10),
                  Text('3 devices signed in',
                      style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD)))
                ]),
              ),
              const SizedBox(height: 20),
              const Text('Current Session',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              _buildSessionTile('Chrome on Windows',
                  'Pune, India • 103.21.58.14', 'Active now', true),
              const SizedBox(height: 20),
              const Text('Other Sessions',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              _buildSessionTile('Dhanode Android App',
                  'Samsung Galaxy M30 • 2 hours ago', 'Sign Out', false),
              const SizedBox(height: 8),
              _buildSessionTile('Chrome on macOS', 'Mumbai, India • 3 days ago',
                  'Sign Out', false),
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton.icon(
                  onPressed: () {},
                  icon: const Icon(Icons.logout_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Sign Out All Other Devices',
                      style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: Colors.white)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSessionTile(
      String device, String details, String badge, bool isCurrent) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Row(
        children: [
          const Icon(Icons.laptop_chromebook_rounded,
              color: Color(0xFF0D6EFD), size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(device,
                    style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0F172A))),
                Text(details,
                    style: const TextStyle(
                        fontSize: 10, color: Color(0xFF64748B))),
              ],
            ),
          ),
          if (isCurrent)
            Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                    color: const Color(0xFFDCFCE7),
                    borderRadius: BorderRadius.circular(6)),
                child: Text(badge,
                    style: const TextStyle(
                        fontSize: 9,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF16A34A))))
          else
            OutlinedButton(
                onPressed: () {},
                style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 10, vertical: 4)),
                child: Text(badge,
                    style: const TextStyle(
                        fontSize: 10, color: Color(0xFF0D6EFD)))),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 112 (Set 25 - Image 1): Verify Authenticator 2FA Screen
// ==============================================================================
class VerifyAuthenticator2FaScreen extends StatefulWidget {
  final Map<String, dynamic> setup;
  const VerifyAuthenticator2FaScreen({super.key, this.setup = const {}});
  @override
  State<VerifyAuthenticator2FaScreen> createState() =>
      _VerifyAuthenticator2FaScreenState();
}

class _VerifyAuthenticator2FaScreenState
    extends State<VerifyAuthenticator2FaScreen> {
  final _controller = TextEditingController();
  bool _loading = false;
  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Verify Authenticator',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('108 / 120',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    if ((widget.setup['otpauth_url'] ?? '')
                        .toString()
                        .isNotEmpty)
                      QrImageView(
                          data: widget.setup['otpauth_url'].toString(),
                          version: QrVersions.auto,
                          size: 220,
                          backgroundColor: Colors.white)
                    else
                      const Text(
                          'QR setup data is unavailable. Please go back and generate it again.'),
                    const SizedBox(height: 10),
                    const Text('Scan this QR code in your authenticator app',
                        style: TextStyle(fontWeight: FontWeight.bold)),
                    const SizedBox(height: 8),
                    SelectableText(
                        (widget.setup['secret'] ?? 'Setup secret unavailable')
                            .toString(),
                        style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0D6EFD))),
                    const SizedBox(height: 16),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFF7E6),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFF7C873)),
                      ),
                      child: const Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(Icons.refresh_rounded,
                              size: 20, color: Color(0xFF9A6700)),
                          SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text('Page refreshed, scan the new code.',
                                    style: TextStyle(
                                        fontWeight: FontWeight.w800,
                                        color: Color(0xFF7A4D00))),
                                SizedBox(height: 2),
                                Text(
                                    'Use only the QR code currently shown on this page.',
                                    style: TextStyle(
                                        fontSize: 12,
                                        color: Color(0xFF7A4D00))),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),
              const Text('Enter the 6-digit code below',
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              const SizedBox(height: 10),
              TextField(
                  controller: _controller,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  textAlign: TextAlign.center,
                  decoration: const InputDecoration(
                      counterText: '',
                      border: OutlineInputBorder(),
                      labelText: 'Authenticator code')),
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton(
                  onPressed: _loading
                      ? null
                      : () async {
                          if (_controller.text.length != 6) return;
                          setState(() => _loading = true);
                          try {
                            await AppDataRepository()
                                .verifyTwoFactor(_controller.text);
                            if (context.mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(
                                      content: Text(
                                          'Two-factor authentication enabled.')));
                              context.go('/more/account-security');
                            }
                          } catch (error) {
                            if (context.mounted)
                              ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text(error.toString())));
                          } finally {
                            if (mounted) setState(() => _loading = false);
                          }
                        },
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                  child: const Text('Verify & Enable 2FA',
                      style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: Colors.white)),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 113 (Set 25 - Image 2): Data & Privacy Screen
// ==============================================================================
class DataAndPrivacyScreen extends StatefulWidget {
  const DataAndPrivacyScreen({super.key});

  @override
  State<DataAndPrivacyScreen> createState() => _DataAndPrivacyScreenState();
}

class _DataAndPrivacyScreenState extends State<DataAndPrivacyScreen> {
  final _repository = PrivacyRepository();
  AccountDeletionRequest? _scheduled;
  bool _loading = true;
  bool _cancelling = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final overview = await _repository.overview();
      if (!mounted) return;
      setState(() {
        _scheduled = overview.scheduledDeletion;
        _error = null;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() => _error =
          'Could not check your account status. ${privacyErrorMessage(error)}');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _open(String route) async {
    await context.push(route);
    if (mounted) await _load();
  }

  Future<void> _cancelDeletion() async {
    final request = _scheduled;
    if (request == null || _cancelling) return;
    setState(() => _cancelling = true);
    String message;
    try {
      await _repository.cancelDeletion(request.id);
      message = 'Account deletion cancelled. Your account stays active.';
    } catch (error) {
      message = privacyErrorMessage(error);
    }
    // Ask the server again either way, so the screen never shows a guess.
    await _load();
    if (!mounted) return;
    setState(() => _cancelling = false);
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final scheduled = _scheduled;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Data & Privacy',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('110',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Material (not a coloured Container) so the tiles' ink shows.
              Material(
                color: Colors.white,
                clipBehavior: Clip.antiAlias,
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(16),
                    side: const BorderSide(color: Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    ListTile(
                        leading: const Icon(Icons.download_rounded,
                            color: Color(0xFF0D6EFD)),
                        title: const Text('Download My Data',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () => _open('/more/export-data')),
                    const Divider(height: 1),
                    ListTile(
                        leading: const Icon(Icons.apps_rounded,
                            color: Color(0xFF0D6EFD)),
                        title: const Text('Connected Apps',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () => context.push('/more/connected-apps')),
                  ],
                ),
              ),
              const SizedBox(height: 24),
              if (_loading)
                const Center(
                    child: Padding(
                        padding: EdgeInsets.all(12),
                        child: CircularProgressIndicator()))
              else if (scheduled != null)
                _ScheduledDeletionCard(
                  request: scheduled,
                  cancelling: _cancelling,
                  onCancel: _cancelDeletion,
                )
              else ...[
                if (_error != null) ...[
                  _PrivacyNotice(
                    text: _error!,
                    actionLabel: 'Try again',
                    onAction: () {
                      setState(() => _loading = true);
                      _load();
                    },
                  ),
                  const SizedBox(height: 12),
                ],
                InkWell(
                  onTap: () => _open('/more/delete-account'),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                        color: const Color(0xFFFEF2F2),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: const Color(0xFFFCA5A5))),
                    child: const Row(
                      children: [
                        Icon(Icons.warning_amber_rounded,
                            color: Color(0xFFDC2626)),
                        SizedBox(width: 10),
                        Text('Delete Account',
                            style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFFDC2626))),
                        Spacer(),
                        Icon(Icons.chevron_right_rounded,
                            color: Color(0xFFDC2626)),
                      ],
                    ),
                  ),
                ),
              ],
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

/// Amber notice with an optional action, used for load problems.
class _PrivacyNotice extends StatelessWidget {
  const _PrivacyNotice({required this.text, this.actionLabel, this.onAction});

  final String text;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: const Color(0xFFFFFBEB),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFFCD34D))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(text,
              style: const TextStyle(fontSize: 12, color: Color(0xFF92400E))),
          if (actionLabel != null)
            TextButton(onPressed: onAction, child: Text(actionLabel!)),
        ],
      ),
    );
  }
}

/// The "your account will be deleted on (date)" card with the cancel button. Shown on
/// the Data & Privacy screen and at the end of the delete flow.
class _ScheduledDeletionCard extends StatelessWidget {
  const _ScheduledDeletionCard({
    required this.request,
    required this.cancelling,
    required this.onCancel,
  });

  final AccountDeletionRequest request;
  final bool cancelling;
  final VoidCallback onCancel;

  @override
  Widget build(BuildContext context) {
    final date = formatPrivacyDate(
        request.scheduledDeletionAt ?? request.cancellationDeadline);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
          color: const Color(0xFFFEF2F2),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFFCA5A5))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.event_busy_rounded, color: Color(0xFFDC2626)),
              SizedBox(width: 10),
              Expanded(
                child: Text('Account deletion scheduled',
                    style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFFDC2626))),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
              date.isEmpty
                  ? 'Your account is scheduled for deletion. You can cancel until then.'
                  : 'Your account will be deleted on $date. You can cancel until then.',
              style: const TextStyle(fontSize: 13, color: Color(0xFF7F1D1D))),
          if (request.includesBusinesses) ...[
            const SizedBox(height: 6),
            const Text(
                'Your business and all of its data will be deleted with your account.',
                style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF7F1D1D))),
          ],
          const SizedBox(height: 6),
          const Text('You can keep using the app as normal until that date.',
              style: TextStyle(fontSize: 12, color: Color(0xFF7F1D1D))),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            height: 48,
            child: OutlinedButton(
              onPressed: cancelling ? null : onCancel,
              style: OutlinedButton.styleFrom(
                  foregroundColor: const Color(0xFFDC2626),
                  side: const BorderSide(color: Color(0xFFDC2626)),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14))),
              child: Text(
                  cancelling ? 'Cancelling...' : 'Cancel Account Deletion',
                  style: const TextStyle(
                      fontSize: 14, fontWeight: FontWeight.w700)),
            ),
          ),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 116 (Set 25 - Image 5): Delete Account Confirmation Screen
// ==============================================================================
enum _DeleteStep { loading, loadFailed, chooseChannel, confirm, scheduled }

/// Schedules the account for deletion after the server's grace period:
/// choose email or mobile, receive an OTP, type the OTP and the phrase.
/// It never signs the user out: the account stays usable until the date and
/// the request can be cancelled.
class DeleteAccountConfirmationScreen extends ConsumerStatefulWidget {
  const DeleteAccountConfirmationScreen({super.key});

  @override
  ConsumerState<DeleteAccountConfirmationScreen> createState() =>
      _DeleteAccountConfirmationScreenState();
}

class _DeleteAccountConfirmationScreenState
    extends ConsumerState<DeleteAccountConfirmationScreen> {
  final _repository = PrivacyRepository();
  final _otp = TextEditingController();
  final _phrase = TextEditingController();
  final _reason = TextEditingController();

  _DeleteStep _step = _DeleteStep.loading;
  String _channel = 'email';
  AccountDeletionRequest? _request;
  bool _busy = false;
  String? _error;
  String? _notice;

  @override
  void initState() {
    super.initState();
    final user = ref.read(authProvider).user;
    final hasEmail = (user?.email ?? '').isNotEmpty;
    final hasMobile = (user?.mobile ?? '').isNotEmpty;
    if (!hasEmail && hasMobile) _channel = 'mobile';
    _load();
  }

  @override
  void dispose() {
    _otp.dispose();
    _phrase.dispose();
    _reason.dispose();
    super.dispose();
  }

  bool get _canSubmit =>
      !_busy &&
      RegExp(r'^\d{6}$').hasMatch(_otp.text) &&
      isDeletionPhrase(_phrase.text);

  void _showScheduled(AccountDeletionRequest request, {String? notice}) {
    _otp.clear();
    _phrase.clear();
    _reason.clear();
    setState(() {
      _request = request;
      _step = _DeleteStep.scheduled;
      _error = null;
      _notice = notice;
    });
  }

  Future<void> _load() async {
    setState(() {
      _step = _DeleteStep.loading;
      _error = null;
    });
    try {
      final overview = await _repository.overview();
      if (!mounted) return;
      final scheduled = overview.scheduledDeletion;
      if (scheduled != null) {
        _showScheduled(scheduled);
      } else {
        setState(() => _step = _DeleteStep.chooseChannel);
      }
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _step = _DeleteStep.loadFailed;
        _error = privacyErrorMessage(error);
      });
    }
  }

  Future<void> _sendOtp() async {
    if (_busy) return;
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
      _notice = null;
    });
    try {
      final result = await _repository.sendDeletionOtp(_channel);
      if (!mounted) return;
      if (!result.otpSent) {
        final existing = result.existing;
        if (existing != null && existing.isScheduled) {
          _showScheduled(existing,
              notice: 'Account deletion was already scheduled.');
        } else {
          setState(
              () => _error = 'The code could not be sent. Please try again.');
        }
        return;
      }
      _otp.clear();
      final minutes = ((result.expiresInSeconds ?? 0) / 60).round();
      setState(() {
        _step = _DeleteStep.confirm;
        _notice = 'We sent a 6-digit code to your '
            '${_channel == 'email' ? 'email' : 'mobile number'}.'
            '${minutes > 0 ? ' It is valid for $minutes minutes.' : ''}';
      });
    } catch (error) {
      if (!mounted) return;
      setState(() => _error = privacyErrorMessage(error));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _schedule() async {
    if (!_canSubmit) return;
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
      _notice = null;
    });
    try {
      final request = await _repository.scheduleDeletion(
        channel: _channel,
        otp: _otp.text,
        confirmation: _phrase.text,
        reason: _reason.text,
      );
      if (!mounted) return;
      _showScheduled(request);
    } catch (error) {
      if (!mounted) return;
      setState(() => _error = privacyErrorMessage(error));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _cancel() async {
    final request = _request;
    if (request == null || _busy) return;
    setState(() {
      _busy = true;
      _error = null;
      _notice = null;
    });
    try {
      await _repository.cancelDeletion(request.id);
      if (!mounted) return;
      setState(() {
        _request = null;
        _step = _DeleteStep.chooseChannel;
        _notice = 'Account deletion cancelled. Your account stays active.';
      });
    } on ConflictException catch (error) {
      // No longer cancellable: show the server's reason and the real state.
      if (!mounted) return;
      final message = error.message;
      await _load();
      if (mounted) setState(() => _error = message);
    } catch (error) {
      if (!mounted) return;
      setState(() => _error = privacyErrorMessage(error));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Delete Account',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFFDC2626),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('113 / 200',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (_notice != null) ...[
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFBFDBFE))),
                  child: Text(_notice!,
                      style: const TextStyle(
                          fontSize: 12, color: Color(0xFF1E3A8A))),
                ),
                const SizedBox(height: 16),
              ],
              ..._stepBody(),
              if (_error != null && _step != _DeleteStep.loadFailed) ...[
                const SizedBox(height: 16),
                Text(_error!,
                    key: const ValueKey('delete-account-error'),
                    style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFFDC2626))),
              ],
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  List<Widget> _stepBody() {
    switch (_step) {
      case _DeleteStep.loading:
        return const [
          Center(
              child: Padding(
                  padding: EdgeInsets.all(32),
                  child: CircularProgressIndicator())),
        ];
      case _DeleteStep.loadFailed:
        return [
          _PrivacyNotice(
            text:
                'Could not check your account status. ${_error ?? ''}'.trim(),
            actionLabel: 'Try again',
            onAction: _load,
          ),
        ];
      case _DeleteStep.chooseChannel:
        return [
          _warningCard(),
          const SizedBox(height: 20),
          const Text('Where should we send the confirmation code?',
              style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF0F172A))),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(child: _channelTile('email', 'Email')),
              const SizedBox(width: 8),
              Expanded(child: _channelTile('mobile', 'Mobile')),
            ],
          ),
          const SizedBox(height: 24),
          _dangerButton(
            label: _busy ? 'Sending...' : 'Send OTP',
            icon: Icons.sms_outlined,
            onPressed: _busy ? null : _sendOtp,
          ),
        ];
      case _DeleteStep.confirm:
        return [
          _warningCard(),
          const SizedBox(height: 20),
          TextField(
              key: const ValueKey('delete-account-otp'),
              controller: _otp,
              keyboardType: TextInputType.number,
              maxLength: 6,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              onChanged: (_) => setState(() {}),
              decoration: InputDecoration(
                  labelText: '6-digit code',
                  counterText: '',
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12)))),
          Align(
            alignment: Alignment.centerRight,
            child: TextButton(
                onPressed: _busy ? null : _sendOtp,
                child: const Text('Resend code')),
          ),
          TextField(
              key: const ValueKey('delete-account-phrase'),
              controller: _phrase,
              textCapitalization: TextCapitalization.characters,
              autocorrect: false,
              onChanged: (_) => setState(() {}),
              decoration: InputDecoration(
                  labelText: 'Type $accountDeletionPhrase to confirm',
                  errorText: _phrase.text.trim().isEmpty ||
                          isDeletionPhrase(_phrase.text)
                      ? null
                      : 'Type $accountDeletionPhrase exactly.',
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12)))),
          const SizedBox(height: 16),
          TextField(
              key: const ValueKey('delete-account-reason'),
              controller: _reason,
              maxLength: 500,
              maxLines: 3,
              decoration: InputDecoration(
                  labelText: 'Reason (optional)',
                  alignLabelWithHint: true,
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12)))),
          const SizedBox(height: 16),
          _dangerButton(
            label: _busy ? 'Please wait...' : 'Schedule Account Deletion',
            icon: Icons.delete_forever_rounded,
            onPressed: _canSubmit ? _schedule : null,
          ),
          Center(
            child: TextButton(
                onPressed: _busy
                    ? null
                    : () => setState(() {
                          _step = _DeleteStep.chooseChannel;
                          _error = null;
                          _notice = null;
                        }),
                child: const Text('Use a different method')),
          ),
        ];
      case _DeleteStep.scheduled:
        return [
          _ScheduledDeletionCard(
            request: _request!,
            cancelling: _busy,
            onCancel: _cancel,
          ),
        ];
    }
  }

  Widget _warningCard() {
    final isOwner = isBusinessOwner(ref.watch(authProvider).user);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
              color: const Color(0xFFFEF2F2),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFFCA5A5))),
          child: const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Your account will be deleted after 30 days.',
                  style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFFDC2626))),
              SizedBox(height: 4),
              Text(
                  'You can keep using the app and cancel any time before that date. '
                  'After that date your data across Dhanode AI is permanently removed and cannot be restored.',
                  style: TextStyle(fontSize: 11, color: Color(0xFF7F1D1D))),
            ],
          ),
        ),
        const SizedBox(height: 12),
        Container(
          key: ValueKey(
              isOwner ? 'delete-owner-warning' : 'delete-business-note'),
          width: double.infinity,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
              color:
                  isOwner ? const Color(0xFFDC2626) : const Color(0xFFFFFBEB),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                  color: isOwner
                      ? const Color(0xFFDC2626)
                      : const Color(0xFFFCD34D))),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.business_rounded,
                  size: 20,
                  color: isOwner ? Colors.white : const Color(0xFF92400E)),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                    isOwner
                        ? 'You own a business. Your whole business will be deleted too: '
                            'branches, team members, leads, customers, chats and billing records. '
                            'Your team will lose access.'
                        : 'If you own a business on Dhanode, that business and all of its data will be deleted too.',
                    style: TextStyle(
                        fontSize: 12,
                        fontWeight:
                            isOwner ? FontWeight.bold : FontWeight.normal,
                        color:
                            isOwner ? Colors.white : const Color(0xFF92400E))),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _channelTile(String value, String label) {
    final bool isSelected = _channel == value;
    return InkWell(
      key: ValueKey('delete-channel-$value'),
      onTap: _busy ? null : () => setState(() => _channel = value),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Center(
            child: Text(label,
                style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: isSelected
                        ? const Color(0xFF0D6EFD)
                        : const Color(0xFF64748B)))),
      ),
    );
  }

  Widget _dangerButton({
    required String label,
    required IconData icon,
    required VoidCallback? onPressed,
  }) {
    return SizedBox(
      width: double.infinity,
      height: 54,
      child: ElevatedButton.icon(
        onPressed: onPressed,
        icon: Icon(icon, color: Colors.white, size: 18),
        label: Text(label,
            style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w700,
                color: Colors.white)),
        style: ElevatedButton.styleFrom(
            backgroundColor: const Color(0xFFDC2626),
            disabledBackgroundColor: const Color(0xFFFCA5A5),
            shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(14))),
      ),
    );
  }
}
