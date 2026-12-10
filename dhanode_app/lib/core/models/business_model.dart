class BusinessModel {
  final String id;
  final String name;
  final String? legalName;
  final String? email;
  final String? description;
  final String? phoneCountryCode;
  final String? phone;
  final String? website;
  final String? logoUrl;
  final String? category;
  final String? categoryPublicId;
  final String? languageCode;
  final String? languageName;
  final String? timezone;
  final String? currencyCode;
  final String? address;
  final String? city;
  final String? state;
  final String? country;
  final String? pincode;
  final String? gstNumber;
  final String? registrationNumber;
  final double? profileCompletionPercentage;
  final bool isDefault;
  final String status;
  final int branchCount;
  final int employeeCount;

  BusinessModel({
    required this.id,
    required this.name,
    this.legalName,
    this.email,
    this.description,
    this.phoneCountryCode,
    this.phone,
    this.website,
    this.logoUrl,
    this.category,
    this.categoryPublicId,
    this.languageCode,
    this.languageName,
    this.timezone,
    this.currencyCode,
    this.address,
    this.city,
    this.state,
    this.country,
    this.pincode,
    this.gstNumber,
    this.registrationNumber,
    this.profileCompletionPercentage,
    this.isDefault = false,
    this.status = 'active',
    this.branchCount = 0,
    this.employeeCount = 0,
  });

  factory BusinessModel.fromJson(Map<String, dynamic> json) {
    return BusinessModel(
      id: json['public_id']?.toString() ?? json['id']?.toString() ?? '',
      name: json['name'] as String? ?? 'Unnamed Business',
      legalName: json['legal_name'] as String?,
      email: json['email'] as String?,
      description: json['description'] as String?,
      phoneCountryCode: json['phone_country_code'] as String?,
      phone: json['phone'] as String?,
      website: json['website_url'] as String? ?? json['website'] as String?,
      logoUrl: json['logo_url'] as String? ??
          json['logo_path'] as String? ??
          json['logo'] as String?,
      category: json['category'] as String? ?? json['industry'] as String?,
      categoryPublicId: json['category_public_id']?.toString(),
      languageCode: json['language_code'] as String?,
      languageName: json['language_name'] as String?,
      timezone: json['timezone'] as String?,
      currencyCode: json['currency_code'] as String?,
      address: json['address'] as String?,
      city: json['city'] as String?,
      state: json['state'] as String?,
      country: json['country'] as String?,
      pincode: json['pincode'] as String? ?? json['postal_code'] as String?,
      gstNumber: json['gst_number'] as String?,
      registrationNumber: json['registration_number'] as String?,
      profileCompletionPercentage: (json['profile_completion'] != null)
          ? double.tryParse(json['profile_completion'].toString())
          : (json['completion_percentage'] != null
              ? double.tryParse(json['completion_percentage'].toString())
              : null),
      isDefault: json['is_default'] == true ||
          json['is_default'] == 1 ||
          json['is_primary'] == true,
      status: json['status'] as String? ?? 'active',
      branchCount: int.tryParse(json['branch_count']?.toString() ?? '') ?? 0,
      employeeCount:
          int.tryParse(json['employee_count']?.toString() ?? '') ?? 0,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'legal_name': legalName,
        'email': email,
        'description': description,
        'phone_country_code': phoneCountryCode,
        'phone': phone,
        'website_url': website,
        'logo_url': logoUrl,
        'category': category,
        'category_public_id': categoryPublicId,
        'language_code': languageCode,
        'language_name': languageName,
        'timezone': timezone,
        'currency_code': currencyCode,
        'address': address,
        'city': city,
        'state': state,
        'country': country,
        'pincode': pincode,
        'gst_number': gstNumber,
        'registration_number': registrationNumber,
        'profile_completion': profileCompletionPercentage,
        'is_default': isDefault,
        'status': status,
        'branch_count': branchCount,
        'employee_count': employeeCount,
      };
}

class BranchModel {
  final String id;
  final String businessId;
  final String name;
  final String? code;
  final String? phone;
  final String? email;
  final String? phoneCountryCode;
  final String? description;
  final String? timezone;
  final String? address;
  final String? city;
  final String? state;
  final bool isHeadquarters;
  final bool isActive;
  final int employeeCount;
  final int leadCount;

  BranchModel({
    required this.id,
    required this.businessId,
    required this.name,
    this.code,
    this.phone,
    this.email,
    this.phoneCountryCode,
    this.description,
    this.timezone,
    this.address,
    this.city,
    this.state,
    this.isHeadquarters = false,
    this.isActive = true,
    this.employeeCount = 0,
    this.leadCount = 0,
  });

  factory BranchModel.fromJson(Map<String, dynamic> json) {
    return BranchModel(
      id: json['public_id']?.toString() ?? json['id']?.toString() ?? '',
      businessId: json['business_id']?.toString() ?? '',
      name: json['name'] as String? ?? 'Unnamed Branch',
      code: json['code'] as String?,
      phone: json['phone'] as String?,
      email: json['email'] as String?,
      phoneCountryCode: json['phone_country_code'] as String?,
      description: json['description'] as String?,
      timezone: json['timezone'] as String?,
      address: json['address'] as String?,
      city: json['city'] as String?,
      state: json['state'] as String?,
      isHeadquarters: json['is_head_office'] == true ||
          json['is_head_office'] == 1 ||
          json['is_headquarters'] == true ||
          json['is_main'] == true,
      isActive: json['status'] == null || json['status'] == 'active',
      employeeCount:
          int.tryParse(json['employee_count']?.toString() ?? '') ?? 0,
      leadCount: int.tryParse(json['lead_count']?.toString() ?? '') ?? 0,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'business_id': businessId,
        'name': name,
        'code': code,
        'phone': phone,
        'email': email,
        'phone_country_code': phoneCountryCode,
        'description': description,
        'timezone': timezone,
        'address': address,
        'city': city,
        'state': state,
        'is_headquarters': isHeadquarters,
        'is_active': isActive,
        'employee_count': employeeCount,
        'lead_count': leadCount,
      };
}
