import 'package:dhanode_app/features/more/presentation/utils/employee_invitation_form_rules.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('employee invitation validation', () {
    test('name and designation reject numbers', () {
      expect(EmployeeInvitationFormRules.name('Asha Sharma'), isNull);
      expect(EmployeeInvitationFormRules.name('Asha 2'), isNotNull);
      expect(EmployeeInvitationFormRules.designation('Sales Manager'), isNull);
      expect(EmployeeInvitationFormRules.designation('Manager 2'), isNotNull);
    });

    test('email and mobile require valid compact values', () {
      expect(EmployeeInvitationFormRules.email('asha@example.com'), isNull);
      expect(EmployeeInvitationFormRules.email('asha@example'), isNotNull);
      expect(EmployeeInvitationFormRules.mobile('9876543210'), isNull);
      expect(EmployeeInvitationFormRules.mobile('98A7654321'), isNotNull);
      expect(EmployeeInvitationFormRules.mobile('98765'), isNotNull);
    });

    test('mobile formatter removes non-digits', () {
      final result = EmployeeInvitationFormRules.mobileFormatters.fold(
        const TextEditingValue(text: '98A76-54321'),
        (value, formatter) => formatter.formatEditUpdate(
          TextEditingValue.empty,
          value,
        ),
      );

      expect(result.text, '987654321');
    });
  });
}
