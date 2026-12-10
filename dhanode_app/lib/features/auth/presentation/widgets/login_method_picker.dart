import 'package:flutter/material.dart';

enum LoginVerificationMethod { email, mobile, authenticator }

extension LoginVerificationMethodUi on LoginVerificationMethod {
  String get apiValue => switch (this) {
        LoginVerificationMethod.email => 'email',
        LoginVerificationMethod.mobile => 'mobile',
        LoginVerificationMethod.authenticator => 'authenticator',
      };

  String get title => switch (this) {
        LoginVerificationMethod.email => 'Email OTP',
        LoginVerificationMethod.mobile => 'Mobile OTP',
        LoginVerificationMethod.authenticator => 'Authenticator (2FA)',
      };

  String get subtitle => switch (this) {
        LoginVerificationMethod.email =>
          'Receive a code on your registered email',
        LoginVerificationMethod.mobile =>
          'Receive a code on your registered mobile',
        LoginVerificationMethod.authenticator =>
          'Use the 6-digit code from your authenticator app',
      };

  IconData get icon => switch (this) {
        LoginVerificationMethod.email => Icons.mail_outline_rounded,
        LoginVerificationMethod.mobile => Icons.smartphone_rounded,
        LoginVerificationMethod.authenticator => Icons.security_rounded,
      };

  static LoginVerificationMethod fromApi(String? value) => switch (value) {
        'mobile' => LoginVerificationMethod.mobile,
        'authenticator' => LoginVerificationMethod.authenticator,
        _ => LoginVerificationMethod.email,
      };
}

Future<LoginVerificationMethod?> showLoginMethodPicker(
  BuildContext context, {
  required LoginVerificationMethod current,
  required List<LoginVerificationMethod> methods,
}) {
  var selected = current;

  return showModalBottomSheet<LoginVerificationMethod>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (sheetContext) => StatefulBuilder(
      builder: (context, setSheetState) => SafeArea(
        top: false,
        child: Container(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 42,
                  height: 4,
                  decoration: BoxDecoration(
                    color: const Color(0xFFCBD5E1),
                    borderRadius: BorderRadius.circular(999),
                  ),
                ),
              ),
              const SizedBox(height: 20),
              const Text(
                'Try another way',
                style: TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF0A1B39),
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'Choose one verification method to continue.',
                style: TextStyle(fontSize: 14, color: Color(0xFF64748B)),
              ),
              const SizedBox(height: 14),
              RadioGroup<LoginVerificationMethod>(
                groupValue: selected,
                onChanged: (value) {
                  if (value != null) {
                    setSheetState(() => selected = value);
                  }
                },
                child: Column(
                  children: [
                    for (final method in methods)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: Material(
                          color: selected == method
                              ? const Color(0xFFEFF6FF)
                              : const Color(0xFFF8FAFC),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                            side: BorderSide(
                              color: selected == method
                                  ? const Color(0xFF0066FF)
                                  : const Color(0xFFE2E8F0),
                            ),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: RadioListTile<LoginVerificationMethod>(
                            value: method,
                            activeColor: const Color(0xFF0066FF),
                            secondary: Icon(
                              method.icon,
                              color: const Color(0xFF0066FF),
                            ),
                            title: Text(
                              method.title,
                              style:
                                  const TextStyle(fontWeight: FontWeight.w700),
                            ),
                            subtitle: Text(method.subtitle),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 4),
              SizedBox(
                width: double.infinity,
                height: 52,
                child: ElevatedButton(
                  onPressed: () => Navigator.of(sheetContext).pop(selected),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0066FF),
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                  child: const Text(
                    'Continue',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    ),
  );
}
