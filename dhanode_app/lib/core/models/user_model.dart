class UserModel {
  final String id;
  final String? name;
  final String? email;
  final String? mobile;
  final String? mobileCountryCode;
  final String? timezone;
  final bool emailVerified;
  final bool mobileVerified;
  final String? role;
  final List<String> permissions;
  final String? activeBusinessId;
  final String? activeBranchId;
  final String? avatarUrl;

  UserModel({
    required this.id,
    this.name,
    this.email,
    this.mobile,
    this.mobileCountryCode,
    this.timezone,
    this.emailVerified = false,
    this.mobileVerified = false,
    this.role,
    this.permissions = const [],
    this.activeBusinessId,
    this.activeBranchId,
    this.avatarUrl,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    List<String> perms = [];
    if (json['permissions'] is List) {
      perms = (json['permissions'] as List).map((e) => e.toString()).toList();
    } else if (json['role'] != null &&
        json['role'] is Map &&
        json['role']['permissions'] is List) {
      perms = (json['role']['permissions'] as List)
          .map((e) => e is Map
              ? (e['slug'] ?? e['name'] ?? '').toString()
              : e.toString())
          .where((s) => s.isNotEmpty)
          .toList();
    }

    return UserModel(
      id: json['public_id']?.toString() ??
          json['id']?.toString() ??
          json['uuid']?.toString() ??
          '',
      name: json['name'] as String?,
      email: json['email'] as String?,
      mobile: json['mobile'] as String? ?? json['phone'] as String?,
      mobileCountryCode: json['mobile_country_code']?.toString(),
      timezone: json['timezone']?.toString(),
      emailVerified:
          json['email_verified_at'] != null || json['email_verified'] == true,
      mobileVerified:
          json['mobile_verified_at'] != null || json['mobile_verified'] == true,
      role: json['role'] is Map
          ? (json['role']['name'] ?? json['role']['slug'])?.toString()
          : json['role']?.toString() ?? json['platform_role']?.toString(),
      permissions: perms,
      activeBusinessId: json['active_business_id']?.toString(),
      activeBranchId: json['active_branch_id']?.toString(),
      avatarUrl:
          json['avatar_url'] as String? ?? json['profile_photo_url'] as String?,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'mobile': mobile,
        'mobile_country_code': mobileCountryCode,
        'timezone': timezone,
        'email_verified': emailVerified,
        'mobile_verified': mobileVerified,
        'role': role,
        'permissions': permissions,
        'active_business_id': activeBusinessId,
        'active_branch_id': activeBranchId,
        'avatar_url': avatarUrl,
      };

  bool hasPermission(String permission) {
    final normalizedRole = (role ?? '').toLowerCase().replaceAll(' ', '_');
    if (normalizedRole == 'owner' ||
        normalizedRole == 'business_owner' ||
        normalizedRole == 'platform_admin' ||
        normalizedRole == 'super_admin' ||
        permissions.contains('*')) {
      return true;
    }
    if (permissions.contains(permission)) return true;
    final parts = permission.split('.');
    if (parts.length != 2) return false;
    final module = parts.first;
    final action = parts.last;
    if (permissions.contains('$module.manage')) return true;
    return action == 'view' &&
        (permissions.contains('$module.create') ||
            permissions.contains('$module.update') ||
            permissions.contains('$module.delete'));
  }

  bool hasAnyPermission(Iterable<String> required) =>
      required.any(hasPermission);
}
