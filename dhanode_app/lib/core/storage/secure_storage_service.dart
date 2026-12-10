import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../config/app_config.dart';
import 'package:uuid/uuid.dart';

class StorageService {
  static final StorageService _instance = StorageService._internal();
  factory StorageService() => _instance;
  StorageService._internal();

  final FlutterSecureStorage _secureStorage = const FlutterSecureStorage(
    aOptions: AndroidOptions(),
  );

  SharedPreferences? _prefs;

  Future<void> init() async {
    _prefs ??= await SharedPreferences.getInstance();
  }

  // Token management
  Future<void> saveToken(String token) async {
    await _secureStorage.write(key: AppConfig.storageTokenKey, value: token);
  }

  Future<String?> getToken() async {
    return await _secureStorage.read(key: AppConfig.storageTokenKey);
  }

  Future<void> saveRefreshToken(String refreshToken) async {
    await _secureStorage.write(
        key: AppConfig.storageRefreshTokenKey, value: refreshToken);
  }

  Future<String?> getRefreshToken() async {
    return await _secureStorage.read(key: AppConfig.storageRefreshTokenKey);
  }

  Future<String> getOrCreateDeviceUuid() async {
    const key = 'dhanode_device_uuid';
    final existing = await _secureStorage.read(key: key);
    if (existing != null && existing.isNotEmpty) return existing;
    final value = const Uuid().v4();
    await _secureStorage.write(key: key, value: value);
    return value;
  }

  // User Profile
  Future<void> saveUser(Map<String, dynamic> userMap) async {
    await _secureStorage.write(
        key: AppConfig.storageUserKey, value: jsonEncode(userMap));
  }

  Future<Map<String, dynamic>?> getUser() async {
    final str = await _secureStorage.read(key: AppConfig.storageUserKey);
    if (str == null) return null;
    try {
      return jsonDecode(str) as Map<String, dynamic>;
    } catch (_) {
      return null;
    }
  }

  // Tenant / Active Business & Branch Context
  Future<void> saveActiveBusiness(String businessId,
      {String? businessName}) async {
    await _prefs?.setString(AppConfig.storageBusinessKey, businessId);
    if (businessName != null) {
      await _prefs?.setString(
          '${AppConfig.storageBusinessKey}_name', businessName);
    }
  }

  Future<void> clearActiveBusiness() async {
    await _prefs?.remove(AppConfig.storageBusinessKey);
    await _prefs?.remove('${AppConfig.storageBusinessKey}_name');
    await _prefs?.remove(AppConfig.storageBranchKey);
    await _prefs?.remove('${AppConfig.storageBranchKey}_name');
  }

  String? getActiveBusinessId() {
    return _prefs?.getString(AppConfig.storageBusinessKey);
  }

  String? getActiveBusinessName() {
    return _prefs?.getString('${AppConfig.storageBusinessKey}_name');
  }

  Future<void> saveActiveBranch(String branchId, {String? branchName}) async {
    await _prefs?.setString(AppConfig.storageBranchKey, branchId);
    if (branchName != null) {
      await _prefs?.setString('${AppConfig.storageBranchKey}_name', branchName);
    }
  }

  String? getActiveBranchId() {
    return _prefs?.getString(AppConfig.storageBranchKey);
  }

  String? getActiveBranchName() {
    return _prefs?.getString('${AppConfig.storageBranchKey}_name');
  }

  Future<void> clearActiveBranch() async {
    await _prefs?.remove(AppConfig.storageBranchKey);
    await _prefs?.remove('${AppConfig.storageBranchKey}_name');
  }

  // Theme & Locale
  Future<void> saveThemeMode(String mode) async {
    await _prefs?.setString(AppConfig.storageThemeKey, mode);
  }

  String getThemeMode() {
    return _prefs?.getString(AppConfig.storageThemeKey) ?? 'system';
  }

  Future<void> setBiometricLoginEnabled(bool enabled) async {
    await _prefs?.setBool('dhanode_biometric_login_enabled', enabled);
  }

  bool isBiometricLoginEnabled() {
    return _prefs?.getBool('dhanode_biometric_login_enabled') ?? false;
  }

  // Clear Session
  Future<void> clearSession() async {
    final deviceUuid = await _secureStorage.read(key: 'dhanode_device_uuid');
    await _secureStorage.deleteAll();
    if (deviceUuid != null)
      await _secureStorage.write(key: 'dhanode_device_uuid', value: deviceUuid);
    await _prefs?.remove(AppConfig.storageBusinessKey);
    await _prefs?.remove('${AppConfig.storageBusinessKey}_name');
    await _prefs?.remove(AppConfig.storageBranchKey);
    await _prefs?.remove('${AppConfig.storageBranchKey}_name');
  }
}
