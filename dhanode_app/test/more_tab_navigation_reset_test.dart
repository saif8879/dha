import 'package:dhanode_app/features/dashboards/presentation/screens/main_shell_screen.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('More bottom tab always resets to its root page', () {
    expect(shouldResetNavigationBranch(4), isTrue);
    expect(shouldResetNavigationBranch(0), isFalse);
    expect(shouldResetNavigationBranch(1), isFalse);
    expect(shouldResetNavigationBranch(2), isFalse);
    expect(shouldResetNavigationBranch(3), isFalse);
  });
}
