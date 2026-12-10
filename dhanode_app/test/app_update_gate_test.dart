import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/core/update/app_update_gate.dart';
import 'package:dhanode_app/core/update/app_update_service.dart';

void main() {
  testWidgets('Checks while logged in and blocks all pages after resume', (tester) async {
    final navigation = ChangeNotifier();
    var available = false;
    var calls = 0;
    await tester.pumpWidget(MaterialApp(home: AppUpdateGate(
      navigation: navigation,
      check: () async {
        calls++;
        return AppUpdateRequirement(required: available, message: 'Update available', playStoreUrl: 'https://play.google.com/store/apps/details?id=com.dhanode.app');
      },
      child: const Scaffold(body: Text('Inbox')),
    )));
    await tester.pump();
    expect(calls, 1);
    expect(find.text('Update Required'), findsNothing);
    navigation.notifyListeners();
    await tester.pump();
    expect(calls, 1); // Route events are throttled.
    available = true;
    tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.paused);
    tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
    await tester.pump();
    expect(calls, 2);
    expect(find.text('Update Required'), findsOneWidget);
    expect(appUpdateBlocked.value, isTrue);
    navigation.notifyListeners();
    await tester.pump();
    expect(find.text('Update Required'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
    expect(appUpdateBlocked.value, isFalse);
    navigation.dispose();
  });

  testWidgets('Foreground timer checks again without logout', (tester) async {
    final navigation = ChangeNotifier();
    var calls = 0;
    await tester.pumpWidget(MaterialApp(home: AppUpdateGate(
      navigation: navigation,
      check: () async {
        calls++;
        return const AppUpdateRequirement(required: false, message: '', playStoreUrl: '');
      },
      child: const SizedBox(),
    )));
    await tester.pump();
    await tester.pump(const Duration(minutes: 5));
    expect(calls, 2);
    await tester.pumpWidget(const SizedBox());
    navigation.dispose();
  });
}
