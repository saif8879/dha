import 'package:flutter/services.dart';

class EmployeeInvitationFormRules {
  EmployeeInvitationFormRules._();

  static final RegExp _personName =
      RegExp(r"^[A-Za-z\u00C0-\u024F\u0900-\u097F .'-]+$");
  static final RegExp _designation =
      RegExp(r"^[A-Za-z\u00C0-\u024F\u0900-\u097F .&'/-]+$");
  static final RegExp _email = RegExp(r'^[^\s@]+@[^\s@]+\.[^\s@]{2,}$');

  static List<TextInputFormatter> get nameFormatters => [
        FilteringTextInputFormatter.allow(
            RegExp(r"[A-Za-z\u00C0-\u024F\u0900-\u097F .'-]")),
        LengthLimitingTextInputFormatter(30),
      ];

  static List<TextInputFormatter> get designationFormatters => [
        FilteringTextInputFormatter.allow(
            RegExp(r"[A-Za-z\u00C0-\u024F\u0900-\u097F .&'/-]")),
        LengthLimitingTextInputFormatter(20),
      ];

  static List<TextInputFormatter> get emailFormatters => [
        FilteringTextInputFormatter.deny(RegExp(r'\s')),
        LengthLimitingTextInputFormatter(40),
      ];

  static List<TextInputFormatter> get mobileFormatters => [
        FilteringTextInputFormatter.digitsOnly,
        LengthLimitingTextInputFormatter(10),
      ];

  static String? name(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return 'Name is required';
    if (!_personName.hasMatch(text)) return 'Use letters only';
    return null;
  }

  static String? designation(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return null;
    if (!_designation.hasMatch(text)) return 'Use letters only';
    return null;
  }

  static String? email(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty || !_email.hasMatch(text)) return 'Valid email required';
    return null;
  }

  static String? mobile(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return null;
    if (!RegExp(r'^\d{10}$').hasMatch(text)) {
      return 'Enter a 10 digit mobile number';
    }
    return null;
  }
}
