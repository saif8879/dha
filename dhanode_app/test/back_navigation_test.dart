import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:dhanode_app/app.dart';
import 'package:dhanode_app/core/router/app_router.dart';

void main() {
  testWidgets('Back restores pushed screen, tabs, Home and asks before exit', (tester) async {
    final router = GoRouter(navigatorKey: rootNavigatorKey, initialLocation: '/dashboard', routes: [
      for (final path in ['/dashboard', '/leads', '/whatsapp', '/details'])
        GoRoute(path: path, builder: (_, __) => Scaffold(body: Text(path))),
    ]);
    final dispatcher = AppBackDispatcher(router, () => true);
    await tester.pumpWidget(MaterialApp.router(
      routerDelegate: router.routerDelegate,
      routeInformationParser: router.routeInformationParser,
      routeInformationProvider: router.routeInformationProvider,
      backButtonDispatcher: dispatcher,
    ));
    await tester.pumpAndSettle();
    router.go('/leads');
    await tester.pumpAndSettle();
    router.go('/whatsapp');
    await tester.pumpAndSettle();
    router.push('/details');
    await tester.pumpAndSettle();
    await dispatcher.didPopRoute();
    await tester.pumpAndSettle();
    expect(find.text('/whatsapp'), findsOneWidget);
    await dispatcher.didPopRoute();
    await tester.pumpAndSettle();
    expect(find.text('/leads'), findsOneWidget);
    await dispatcher.didPopRoute();
    await tester.pumpAndSettle();
    expect(find.text('/dashboard'), findsOneWidget);
    final back = dispatcher.didPopRoute();
    await tester.pumpAndSettle();
    expect(find.text('Exit app?'), findsOneWidget);
    expect(find.text('Yes'), findsOneWidget);
    await tester.tap(find.text('No'));
    await tester.pumpAndSettle();
    await back;
    expect(find.text('/dashboard'), findsOneWidget);
    router.go('/details');
    await tester.pumpAndSettle();
    await dispatcher.didPopRoute();
    await tester.pumpAndSettle();
    expect(find.text('/dashboard'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
    dispatcher.dispose();
    router.dispose();
  });
}
