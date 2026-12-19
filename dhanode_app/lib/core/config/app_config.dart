class AppConfig {
  static const String appName = 'Dhanode AI';
  static const String appVersion = '1.1.65';

  /// Set DHANODE_API_BASE_URL at build time for staging and local environments.
  static const String apiBaseUrl = String.fromEnvironment(
    'DHANODE_API_BASE_URL',
    defaultValue: 'https://dhanode.com/api/v1',
  );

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
