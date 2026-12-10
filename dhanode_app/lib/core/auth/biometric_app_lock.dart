import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'auth_notifier.dart';
import 'biometric_auth_service.dart';

class BiometricAppLock extends ConsumerStatefulWidget {
  const BiometricAppLock({super.key, required this.child});

  final Widget child;

  @override
  ConsumerState<BiometricAppLock> createState() => _BiometricAppLockState();
}

class _BiometricAppLockState extends ConsumerState<BiometricAppLock>
    with WidgetsBindingObserver {
  final _biometric = BiometricAuthService();
  bool _unlocked = false;
  bool _authenticating = false;
  String? _message;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    WidgetsBinding.instance.addPostFrameCallback((_) => _ensureUnlocked());
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused ||
        state == AppLifecycleState.inactive ||
        state == AppLifecycleState.detached ||
        state == AppLifecycleState.hidden) {
      if (_shouldLock) setState(() => _unlocked = false);
    }
    if (state == AppLifecycleState.resumed) {
      _ensureUnlocked();
    }
  }

  bool get _shouldLock =>
      ref.read(authProvider).isAuthenticated && _biometric.isEnabled;

  Future<void> _ensureUnlocked() async {
    if (!mounted || !_shouldLock || _unlocked || _authenticating) return;
    setState(() {
      _authenticating = true;
      _message = null;
    });
    final ok = await _biometric.authenticate(
      reason: 'Unlock Dhanode to continue',
    );
    if (!mounted) return;
    setState(() {
      _authenticating = false;
      _unlocked = ok;
      _message = ok ? null : 'Biometric required to open Dhanode.';
    });
  }

  @override
  Widget build(BuildContext context) {
    final isAuthenticated = ref.watch(authProvider).isAuthenticated;
    final locked = isAuthenticated && _biometric.isEnabled && !_unlocked;
    if (!locked) return widget.child;

    return Stack(children: [
      widget.child,
      Positioned.fill(
        child: Material(
          color: const Color(0xFF041633),
          child: SafeArea(
            child: Center(
              child: Padding(
                padding: const EdgeInsets.all(28),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.fingerprint_rounded,
                        size: 72, color: Colors.white),
                    const SizedBox(height: 18),
                    const Text(
                      'Unlock Dhanode',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 24,
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      _message ??
                          'Biometric login is enabled. Verify every time the app opens.',
                      textAlign: TextAlign.center,
                      style:
                          const TextStyle(color: Colors.white70, height: 1.4),
                    ),
                    const SizedBox(height: 22),
                    FilledButton.icon(
                      onPressed: _authenticating ? null : _ensureUnlocked,
                      icon: _authenticating
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : const Icon(Icons.fingerprint_rounded),
                      label: Text(_authenticating ? 'Verifying...' : 'Unlock'),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    ]);
  }
}
