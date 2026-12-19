import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'core/router/app_router.dart';
import 'core/theme/app_theme.dart';
import 'core/update/app_update_gate.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'core/auth/auth_notifier.dart';
import 'core/auth/biometric_app_lock.dart';
import 'core/links/app_link_service.dart';

final _backDispatcherProvider = Provider<AppBackDispatcher>((ref) {
  final dispatcher = AppBackDispatcher(
      ref.watch(routerProvider), () => ref.read(authProvider).isAuthenticated);
  ref.onDispose(dispatcher.dispose);
  return dispatcher;
});

class AppBackDispatcher extends RootBackButtonDispatcher {
  AppBackDispatcher(this.router, this.isAuthenticated) {
    router.routerDelegate.addListener(_rememberTab);
  }
  final GoRouter router;
  final bool Function() isAuthenticated;
  final List<String> _tabs = [];
  bool _confirming = false;
  static const _roots = {
    '/dashboard',
    '/leads',
    '/whatsapp',
    '/ai-studio',
    '/more'
  };
  void _rememberTab() {
    final path = router.routerDelegate.currentConfiguration.uri.path;
    if (path == '/dashboard' || path.startsWith('/auth') || path == '/login') {
      _tabs.clear();
    } else if (_roots.contains(path) && (_tabs.isEmpty || _tabs.last != path)) {
      _tabs.add(path);
    }
  }

  void dispose() => router.routerDelegate.removeListener(_rememberTab);

  @override
  Future<bool> didPopRoute() async {
    if (appUpdateBlocked.value) return true;
    if (await super.didPopRoute()) return true;
    if (!isAuthenticated()) {
      _tabs.clear();
      return false;
    }
    final path = router.routerDelegate.currentConfiguration.uri.path;
    if (path != '/dashboard') {
      if (_roots.contains(path) && _tabs.isNotEmpty && _tabs.last == path) {
        _tabs.removeLast();
      }
      router.go(_roots.contains(path) && _tabs.isNotEmpty
          ? _tabs.last
          : '/dashboard');
      return true;
    }
    if (_confirming) return true;
    final context = rootNavigatorKey.currentContext;
    if (context == null || !context.mounted) return true;
    _confirming = true;
    try {
      final exit = await showDialog<bool>(
          context: context,
          builder: (context) => AlertDialog(
                title: const Text('Exit app?'),
                content: const Text('Are you sure you want to exit Dhanode?'),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(context, false),
                      child: const Text('No')),
                  FilledButton(
                      onPressed: () => Navigator.pop(context, true),
                      child: const Text('Yes')),
                ],
              ));
      if (exit == true) await SystemNavigator.pop();
    } finally {
      _confirming = false;
    }
    return true;
  }
}

class DhanodeApp extends ConsumerWidget {
  const DhanodeApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(routerProvider);
    // Starts listening for Android App Links (https://dhanode.com/open/...).
    ref.watch(appLinkServiceProvider);

    return MaterialApp.router(
      title: 'Dhanode AI',
      debugShowCheckedModeBanner: false,
      theme: DhanodeTheme.lightTheme,
      darkTheme: DhanodeTheme.darkTheme,
      themeMode: ThemeMode.light,
      builder: (context, child) => AppUpdateGate(
          navigation: router.routerDelegate,
          child: BiometricAppLock(child: child ?? const SizedBox.shrink())),
      routerDelegate: router.routerDelegate,
      routeInformationParser: router.routeInformationParser,
      routeInformationProvider: router.routeInformationProvider,
      backButtonDispatcher: ref.watch(_backDispatcherProvider),
    );
  }
}
