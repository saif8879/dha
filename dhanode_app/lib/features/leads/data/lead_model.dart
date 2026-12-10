class LeadModel {
  final String id;
  final String businessId;
  final String? branchId;
  final String? branchName;
  final String name;
  final String? phone;
  final String? email;
  final String
      status; // 'new', 'contacted', 'qualified', 'proposal', 'converted', 'lost'
  final String
      source; // 'whatsapp', 'meta_ads', 'website', 'referral', 'manual'
  final double? dealValue;
  final String? assignedToName;
  final String? assignedToId;
  final String? priority; // 'high', 'medium', 'low'
  final DateTime? nextFollowUp;
  final String? nextFollowupAction;
  final DateTime? createdAt;
  final String? notes;
  final String? companyName;
  final String? requirement;
  final double? budgetMin;
  final double? budgetMax;
  final String? currency;
  final String? location;
  final String? expectedPurchaseAt;
  final String? temperature;
  final double? aiScore;
  final String? conversationId;
  final String? profilePictureUrl;
  final String? statusName;
  final String? sourceName;
  final String? stage;
  final String? stageName;
  final String? pipelineName;
  final Map<String, dynamic>? analysis;

  LeadModel({
    required this.id,
    required this.businessId,
    this.branchId,
    this.branchName,
    required this.name,
    this.phone,
    this.email,
    this.status = 'new',
    this.source = 'whatsapp',
    this.dealValue,
    this.assignedToName,
    this.assignedToId,
    this.priority = 'medium',
    this.nextFollowUp,
    this.nextFollowupAction,
    this.createdAt,
    this.notes,
    this.companyName,
    this.requirement,
    this.budgetMin,
    this.budgetMax,
    this.currency,
    this.location,
    this.expectedPurchaseAt,
    this.temperature,
    this.aiScore,
    this.conversationId,
    this.profilePictureUrl,
    this.statusName,
    this.sourceName,
    this.stage,
    this.stageName,
    this.pipelineName,
    this.analysis,
  });

  factory LeadModel.fromJson(Map<String, dynamic> json) {
    return LeadModel(
      id: json['id']?.toString() ?? '',
      businessId: json['business_id']?.toString() ?? '',
      branchId: json['branch_id']?.toString(),
      branchName: json['branch_name']?.toString(),
      name: json['name'] as String? ?? 'Unnamed Prospect',
      phone: json['phone'] as String? ?? json['mobile'] as String?,
      email: json['email'] as String?,
      status: (json['status'] as String? ?? 'new').toLowerCase(),
      source: (json['source'] as String? ?? 'whatsapp').toLowerCase(),
      dealValue: json['deal_value'] != null
          ? double.tryParse(json['deal_value'].toString())
          : null,
      assignedToName: json['assigned_to'] is Map
          ? json['assigned_to']['name']?.toString()
          : json['assigned_to_name']?.toString(),
      assignedToId: json['assigned_to_id']?.toString(),
      priority: (json['priority'] as String? ?? 'medium').toLowerCase(),
      nextFollowupAction: json['next_followup']?['action']?.toString(),
      nextFollowUp: (json['next_followup']?['scheduled_at'] ??
                  json['next_follow_up']) !=
              null
          ? DateTime.tryParse(
              (json['next_followup']?['scheduled_at'] ?? json['next_follow_up'])
                  .toString())
          : null,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'].toString())
          : null,
      notes: json['notes'] as String? ?? json['remarks'] as String?,
      companyName: json['company_name']?.toString(),
      requirement: json['requirement']?.toString(),
      budgetMin: double.tryParse('${json['budget_min'] ?? ''}'),
      budgetMax: double.tryParse('${json['budget_max'] ?? ''}'),
      currency: json['currency']?.toString(),
      location: json['location']?.toString(),
      expectedPurchaseAt: json['expected_purchase_at']?.toString(),
      temperature: json['temperature']?.toString(),
      aiScore: double.tryParse('${json['ai_score'] ?? ''}'),
      conversationId: json['conversation_id']?.toString(),
      profilePictureUrl: json['profile_picture_url']?.toString(),
      statusName: json['status_name']?.toString(),
      sourceName: json['source_name']?.toString(),
      stage: json['stage']?.toString(),
      stageName: json['stage_name']?.toString(),
      pipelineName: json['pipeline_name']?.toString(),
      analysis: json['analysis'] is Map
          ? Map<String, dynamic>.from(json['analysis'] as Map)
          : null,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'business_id': businessId,
        'branch_id': branchId,
        'branch_name': branchName,
        'name': name,
        'phone': phone,
        'email': email,
        'status': status,
        'source': source,
        'deal_value': dealValue,
        'assigned_to_name': assignedToName,
        'assigned_to_id': assignedToId,
        'priority': priority,
        'next_follow_up': nextFollowUp?.toIso8601String(),
        'created_at': createdAt?.toIso8601String(),
        'notes': notes,
        'company_name': companyName,
        'requirement': requirement,
        'budget_min': budgetMin,
        'budget_max': budgetMax,
        'currency': currency,
        'location': location,
        'expected_purchase_at': expectedPurchaseAt,
        'temperature': temperature,
        'ai_score': aiScore,
        'conversation_id': conversationId,
        'profile_picture_url': profilePictureUrl,
        'status_name': statusName,
        'source_name': sourceName,
        'stage': stage,
        'stage_name': stageName,
        'pipeline_name': pipelineName,
        'analysis': analysis,
      };
}
