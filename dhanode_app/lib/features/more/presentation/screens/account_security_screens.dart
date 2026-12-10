import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../../data/app_data_repository.dart';
import '../../../../core/auth/biometric_auth_service.dart';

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
  bool _marketing = false;
  bool _aiData = true;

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
              Container(
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    ListTile(
                        leading: const Icon(Icons.download_rounded,
                            color: Color(0xFF0D6EFD)),
                        title: const Text('Download My Data',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () => context.push('/more/export-data')),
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
              InkWell(
                onTap: () => context.push('/more/delete-account'),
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
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 116 (Set 25 - Image 5): Delete Account Confirmation Screen
// ==============================================================================
class DeleteAccountConfirmationScreen extends StatelessWidget {
  const DeleteAccountConfirmationScreen({super.key});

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
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: const Color(0xFFFEF2F2),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFFCA5A5))),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('This action is permanent and cannot be undone.',
                        style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFFDC2626))),
                    SizedBox(height: 4),
                    Text(
                        'Deleting your account will permanently remove all your data across Dhanode AI.',
                        style:
                            TextStyle(fontSize: 11, color: Color(0xFF7F1D1D))),
                  ],
                ),
              ),
              const SizedBox(height: 20),
              TextField(
                  decoration: InputDecoration(
                      labelText: 'Type DELETE MY ACCOUNT to confirm',
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12)))),
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.go('/auth/login'),
                  icon: const Icon(Icons.delete_forever_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Permanently Delete Account',
                      style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: Colors.white)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFFDC2626),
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
