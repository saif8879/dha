import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/models/user_model.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/app_data_repository.dart';

class PersonalDetailsScreen extends ConsumerStatefulWidget {
  const PersonalDetailsScreen({super.key});

  @override
  ConsumerState<PersonalDetailsScreen> createState() =>
      _PersonalDetailsScreenState();
}

class _PersonalDetailsScreenState extends ConsumerState<PersonalDetailsScreen> {
  final _formKey = GlobalKey<FormState>();
  final _repository = AppDataRepository();
  late final TextEditingController _name;
  late final TextEditingController _email;
  late final TextEditingController _countryCode;
  late final TextEditingController _mobile;
  String _timezone = 'Asia/Kolkata';
  bool _saving = false;

  static const _timezones = [
    'Asia/Kolkata',
    'Asia/Dubai',
    'Asia/Singapore',
    'Europe/London',
    'America/New_York',
    'UTC',
  ];

  @override
  void initState() {
    super.initState();
    final user = ref.read(authProvider).user;
    _name = TextEditingController(text: user?.name ?? '');
    _email = TextEditingController(text: user?.email ?? '');
    _countryCode =
        TextEditingController(text: user?.mobileCountryCode ?? '+91');
    _mobile = TextEditingController(text: user?.mobile ?? '');
    _timezone = user?.timezone ?? 'Asia/Kolkata';
  }

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _countryCode.dispose();
    _mobile.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    FocusScope.of(context).unfocus();
    if (!_formKey.currentState!.validate() || _saving) return;
    setState(() => _saving = true);
    try {
      final data = await _repository.updateProfile(
        name: _name.text.trim(),
        email: _nullIfEmpty(_email.text),
        mobile: _nullIfEmpty(_mobile.text),
        mobileCountryCode: _countryCode.text.trim(),
        timezone: _timezone,
      );
      if (data.isEmpty) {
        throw StateError('Profile update returned no account data.');
      }
      ref.read(authProvider.notifier).updateUser(
            UserModel.fromJson(data),
          );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Personal details updated successfully.')),
      );
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(_message(error))),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  String? _nullIfEmpty(String value) {
    final trimmed = value.trim();
    return trimmed.isEmpty ? null : trimmed;
  }

  String _message(Object error) {
    final text = error.toString().replaceFirst('Exception: ', '');
    return text.length > 180 ? 'Could not update personal details.' : text;
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authProvider).user;
    final business = ref.watch(tenantProvider).activeBusiness;
    final timezoneItems = {
      ..._timezones,
      if (_timezone.isNotEmpty) _timezone,
    }.toList();

    return Scaffold(
      backgroundColor: const Color(0xFFF5F8FF),
      appBar: const DhanodeAuthenticatedHeader(title: 'Personal Details'),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 18, 16, 32),
          children: [
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF071D46), Color(0xFF1558B0)],
                ),
                borderRadius: BorderRadius.circular(24),
              ),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 34,
                    backgroundColor: Colors.white,
                    child: Text(
                      _initial(user?.name),
                      style: const TextStyle(
                        color: Color(0xFF1769F5),
                        fontSize: 27,
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          user?.name ?? 'Dhanode User',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 20,
                            fontWeight: FontWeight.w900,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          business?.name ?? 'Personal account',
                          style: const TextStyle(color: Colors.white70),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 10, vertical: 5),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: .14),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            (user?.role ?? 'Member').toUpperCase(),
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),
            _card(
              title: 'Account information',
              subtitle: 'Keep your contact details accurate and up to date.',
              children: [
                TextFormField(
                  controller: _name,
                  textCapitalization: TextCapitalization.words,
                  maxLength: 30,
                  inputFormatters: [
                    FilteringTextInputFormatter.allow(
                      RegExp(r"[a-zA-Z\s.'-]"),
                    ),
                    LengthLimitingTextInputFormatter(30),
                  ],
                  onTapOutside: (_) =>
                      FocusManager.instance.primaryFocus?.unfocus(),
                  decoration: _decoration(
                    'Full name',
                    Icons.person_outline_rounded,
                  ),
                  validator: (value) {
                    final name = value?.trim() ?? '';
                    if (name.length < 2) return 'Enter your full name';
                    if (RegExp(r'[0-9]').hasMatch(name)) {
                      return 'Name cannot contain numbers';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _email,
                  keyboardType: TextInputType.emailAddress,
                  autofillHints: const [AutofillHints.email],
                  maxLength: 40,
                  inputFormatters: [LengthLimitingTextInputFormatter(40)],
                  onTapOutside: (_) =>
                      FocusManager.instance.primaryFocus?.unfocus(),
                  decoration:
                      _decoration('Email address', Icons.email_outlined),
                  validator: (value) {
                    final email = value?.trim() ?? '';
                    if (email.isEmpty) return null;
                    if (!RegExp(r'^[^\s@]+@[^\s@]+\.[^\s@]+$')
                        .hasMatch(email)) {
                      return 'Enter a valid email address';
                    }
                    return null;
                  },
                ),
                if ((user?.email ?? '').isNotEmpty) ...[
                  const SizedBox(height: 7),
                  _verification(
                    user!.emailVerified,
                    'Email',
                  ),
                ],
                const SizedBox(height: 12),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(
                      width: 112,
                      child: TextFormField(
                        controller: _countryCode,
                        keyboardType: TextInputType.phone,
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 0,
                        ),
                        inputFormatters: [
                          FilteringTextInputFormatter.allow(RegExp(r'[+0-9]')),
                          LengthLimitingTextInputFormatter(5),
                        ],
                        onTapOutside: (_) =>
                            FocusManager.instance.primaryFocus?.unfocus(),
                        decoration: _countryCodeDecoration(),
                        validator: (value) => RegExp(r'^\+[1-9]\d{0,3}$')
                                .hasMatch(value?.trim() ?? '')
                            ? null
                            : 'Invalid',
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextFormField(
                        controller: _mobile,
                        keyboardType: TextInputType.phone,
                        autofillHints: const [AutofillHints.telephoneNumber],
                        inputFormatters: [
                          FilteringTextInputFormatter.digitsOnly,
                          LengthLimitingTextInputFormatter(15),
                        ],
                        onTapOutside: (_) =>
                            FocusManager.instance.primaryFocus?.unfocus(),
                        decoration: _decoration(
                          'Mobile number',
                          Icons.phone_outlined,
                        ),
                        validator: (value) {
                          final mobile = value?.trim() ?? '';
                          if (mobile.isEmpty) return null;
                          // An old number may stay, so other details can still be saved.
                          if (mobile == (user?.mobile ?? '')) return null;
                          final india = const ['', '+91']
                              .contains(_countryCode.text.trim());
                          if (india && mobile.length != 10) {
                            return 'Enter a 10-digit mobile number';
                          }
                          if (mobile.length < 7 || mobile.length > 15) {
                            return 'Enter a valid mobile number';
                          }
                          return null;
                        },
                      ),
                    ),
                  ],
                ),
                if ((user?.mobile ?? '').isNotEmpty) ...[
                  const SizedBox(height: 7),
                  _verification(
                    user!.mobileVerified,
                    'Mobile',
                  ),
                ],
              ],
            ),
            const SizedBox(height: 14),
            _card(
              title: 'Regional preference',
              subtitle: 'Dates and scheduled activity use this timezone.',
              children: [
                DropdownButtonFormField<String>(
                  initialValue: _timezone,
                  decoration: _decoration('Timezone', Icons.schedule_outlined),
                  items: timezoneItems
                      .map((timezone) => DropdownMenuItem(
                            value: timezone,
                            child: Text(timezone),
                          ))
                      .toList(),
                  onChanged: _saving
                      ? null
                      : (value) =>
                          setState(() => _timezone = value ?? _timezone),
                ),
              ],
            ),
            const SizedBox(height: 20),
            SizedBox(
              height: 54,
              child: FilledButton.icon(
                onPressed: _saving ? null : _save,
                icon: _saving
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.check_circle_outline_rounded),
                label: Text(_saving ? 'Saving...' : 'Save Personal Details'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _card({
    required String title,
    required String subtitle,
    required List<Widget> children,
  }) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: const Color(0xFFDCE5F2)),
        boxShadow: const [
          BoxShadow(
            color: Color(0x0D071D46),
            blurRadius: 20,
            offset: Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(
              color: Color(0xFF071D46),
              fontSize: 17,
              fontWeight: FontWeight.w900,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            subtitle,
            style: const TextStyle(color: Color(0xFF64748B), fontSize: 12),
          ),
          const SizedBox(height: 18),
          ...children,
        ],
      ),
    );
  }

  InputDecoration _decoration(String label, IconData icon) => InputDecoration(
        labelText: label,
        prefixIcon: Icon(icon, color: const Color(0xFF1769F5)),
        filled: true,
        fillColor: const Color(0xFFF8FAFD),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFDCE5F2)),
        ),
      );

  InputDecoration _countryCodeDecoration() => InputDecoration(
        labelText: 'Code',
        prefixIcon: const Icon(Icons.public_rounded, color: Color(0xFF1769F5)),
        prefixIconConstraints: const BoxConstraints(minWidth: 38),
        contentPadding: const EdgeInsets.symmetric(horizontal: 8, vertical: 16),
        filled: true,
        fillColor: const Color(0xFFF8FAFD),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFDCE5F2)),
        ),
      );

  Widget _verification(bool verified, String label) => Row(
        children: [
          Icon(
            verified ? Icons.verified_rounded : Icons.info_outline_rounded,
            size: 15,
            color: verified ? const Color(0xFF059669) : const Color(0xFFD97706),
          ),
          const SizedBox(width: 5),
          Text(
            '$label ${verified ? 'verified' : 'will require verification after change'}',
            style: TextStyle(
              color:
                  verified ? const Color(0xFF047857) : const Color(0xFFB45309),
              fontSize: 11,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      );

  String _initial(String? value) {
    final name = value?.trim() ?? '';
    return name.isEmpty ? 'U' : name.substring(0, 1).toUpperCase();
  }
}
