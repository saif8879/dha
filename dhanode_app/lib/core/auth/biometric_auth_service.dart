import 'package:local_auth/local_auth.dart';

import '../storage/secure_storage_service.dart';

class BiometricAuthService {
  BiometricAuthService(
      {LocalAuthentication? localAuth, StorageService? storage})
      : _auth = localAuth ?? LocalAuthentication(),
        _storage = storage ?? StorageService();

  final LocalAuthentication _auth;
  final StorageService _storage;

  bool get isEnabled => _storage.isBiometricLoginEnabled();

  Future<bool> canUseBiometrics() async {
    try {
      final supported = await _auth.isDeviceSupported();
      final canCheck = await _auth.canCheckBiometrics;
      return supported && canCheck;
    } catch (_) {
      return false;
    }
  }

  Future<void> setEnabled(bool enabled) async {
    if (enabled && !await canUseBiometrics()) {
      throw Exception('Biometric is not available on this device.');
    }
    if (enabled) {
      final verified = await authenticate(
        reason: 'Confirm biometric to enable app lock',
      );
      if (!verified) throw Exception('Biometric verification failed.');
    }
    await _storage.setBiometricLoginEnabled(enabled);
  }

  Future<bool> authenticate({String? reason}) async {
    try {
      return await _auth.authenticate(
        localizedReason: reason ?? 'Unlock Dhanode with biometric',
        options: const AuthenticationOptions(
          biometricOnly: true,
          stickyAuth: true,
          useErrorDialogs: true,
        ),
      );
    } catch (_) {
      return false;
    }
  }
}
