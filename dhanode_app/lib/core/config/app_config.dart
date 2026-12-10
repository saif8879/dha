import 'package:flutter/foundation.dart';

class AppConfig {
  static const String appName = 'Dhanode AI';
  static const String appVersion = '1.1.64';

  /// Default API base URL for Laravel backend
  /// For Android emulator: https://replica.dhanode.com/api/v1
  /// For iOS / Desktop / Web: https://replica.dhanode.com/api/v1
  static String get apiBaseUrl {
    if (kIsWeb) {
      return 'https://replica.dhanode.com/api/v1';
    }
    switch (defaultTargetPlatform) {
      case TargetPlatform.android:
        return 'https://replica.dhanode.com/api/v1';
      case TargetPlatform.iOS:
      case TargetPlatform.macOS:
      case TargetPlatform.windows:
      case TargetPlatform.linux:
      default:
        return 'https://replica.dhanode.com/api/v1';
    }
  }

  static const Duration connectTimeout = Duration(seconds: 20);
  static const Duration receiveTimeout = Duration(seconds: 25);
  static const Duration sendTimeout = Duration(seconds: 25);

  /// Key storage constants
  static const String storageTokenKey = 'dhanode_access_token';
  static const String storageRefreshTokenKey = 'dhanode_refresh_token';
  static const String storageUserKey = 'dhanode_user_profile';
  static const String storageBusinessKey = 'dhanode_active_business';
  static const String storageBranchKey = 'dhanode_active_branch';
  static const String storageThemeKey = 'dhanode_theme_mode';
  static const String storageLocaleKey = 'dhanode_app_locale';
}
