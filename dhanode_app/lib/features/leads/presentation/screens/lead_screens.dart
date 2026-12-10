import 'package:flutter/material.dart';
import '../../../../core/widgets/compact_contact_card.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_typography.dart';
import '../../../../core/widgets/dhanode_app_bar.dart';
import '../../../../core/widgets/dhanode_badge.dart';
import '../../../../core/widgets/dhanode_button.dart';
import '../../../../core/widgets/dhanode_card.dart';
import '../../../../core/widgets/dhanode_stat_card.dart';
import '../../../../core/widgets/dhanode_text_field.dart';
import '../../../../core/widgets/dhanode_empty_state.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../data/lead_model.dart';
import '../../data/lead_repository.dart';

// ==========================================
// Screen 037: All Leads CRM Screen (Tab 1 Main)
// ==========================================
class AllLeadsScreen extends ConsumerStatefulWidget {
  const AllLeadsScreen({super.key});

  @override
  ConsumerState<AllLeadsScreen> createState() => _AllLeadsScreenState();
}

class _AllLeadsScreenState extends ConsumerState<AllLeadsScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  final _searchController = TextEditingController();
  final LeadRepository _repo = LeadRepository();

  final List<String> _stages = [
    'All',
    'New',
    'Contacted',
    'Qualified',
    'Proposal',
    'Won',
    'Lost'
  ];
  List<LeadModel> _leads = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: _stages.length, vsync: this);
    _tabController.addListener(() {
      if (!_tabController.indexIsChanging) {
        _fetchLeads();
      }
    });
    _fetchLeads();
  }

  @override
  void dispose() {
    _tabController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _fetchLeads() async {
    setState(() => _isLoading = true);
    final currentStage = _stages[_tabController.index].toLowerCase();

    // Default mock seeded leads if backend is initial
    await Future.delayed(const Duration(milliseconds: 300));
    final mockLeads = [
      LeadModel(
        id: '1',
        businessId: '1',
        name: 'Rajesh Khanna',
        phone: '9820123456',
        email: 'rajesh@enterprise.in',
        status: 'new',
        source: 'whatsapp',
        dealValue: 45000,
        assignedToName: 'Amit Verma',
        priority: 'high',
        createdAt: DateTime.now().subtract(const Duration(minutes: 25)),
        notes: 'Inquired about WhatsApp multi-agent package.',
      ),
      LeadModel(
        id: '2',
        businessId: '1',
        name: 'Pooja Hegde',
        phone: '9845098765',
        email: 'pooja@designstudio.com',
        status: 'contacted',
        source: 'meta_ads',
        dealValue: 85000,
        assignedToName: 'Priya Sharma',
        priority: 'medium',
        createdAt: DateTime.now().subtract(const Duration(hours: 3)),
        notes: 'Requested a product demo tomorrow at 4 PM.',
      ),
      LeadModel(
        id: '3',
        businessId: '1',
        name: 'Sunil Gavaskar',
        phone: '9821034567',
        email: 'sunil@cricketventures.com',
        status: 'qualified',
        source: 'website',
        dealValue: 150000,
        assignedToName: 'Amit Verma',
        priority: 'high',
        createdAt: DateTime.now().subtract(const Duration(days: 1)),
        notes: 'Looking to automate 4 branch locations.',
      ),
      LeadModel(
        id: '4',
        businessId: '1',
        name: 'Anil Kapoor',
        phone: '9988776655',
        email: 'anil@kapoorholdings.com',
        status: 'proposal',
        source: 'referral',
        dealValue: 220000,
        assignedToName: 'Vikram Joshi',
        priority: 'high',
        createdAt: DateTime.now().subtract(const Duration(days: 2)),
        notes: 'Proposal v2 sent with annual discount.',
      ),
    ];

    if (mounted) {
      setState(() {
        if (currentStage == 'all') {
          _leads = mockLeads;
        } else {
          _leads = mockLeads.where((l) => l.status == currentStage).toList();
        }
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Lead Pipeline & CRM'),
        actions: [
          IconButton(
            icon: const Icon(Icons.tune_rounded),
            onPressed: () => context.push('/leads/filters'),
          ),
          IconButton(
            icon: const Icon(Icons.analytics_outlined),
            onPressed: () => context.push('/leads/dashboard'),
          ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(100),
          child: Column(
            children: [
              // Search input
              Padding(
                padding:
                    const EdgeInsets.symmetric(horizontal: 16.0, vertical: 4.0),
                child: DhanodeTextField(
                  hint: 'Search by name, phone or email...',
                  controller: _searchController,
                  prefixIcon: const Icon(Icons.search_rounded, size: 20),
                  onChanged: (val) => _fetchLeads(),
                ),
              ),
              // Stages Tab Bar
              TabBar(
                controller: _tabController,
                isScrollable: true,
                indicatorColor: DhanodeColors.primary,
                labelColor: DhanodeColors.primary,
                unselectedLabelColor: isDark
                    ? DhanodeColors.textMutedDark
                    : DhanodeColors.textMutedLight,
                labelStyle:
                    const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                tabs: _stages.map((stg) => Tab(text: stg)).toList(),
              ),
            ],
          ),
        ),
      ),
      body: SafeArea(
        child: _isLoading
            ? const Center(child: CircularProgressIndicator())
            : _leads.isEmpty
                ? Center(
                    child: DhanodeEmptyState(
                      icon: Icons.groups_outlined,
                      title: 'No Leads in this Stage',
                      description:
                          'Incoming leads from WhatsApp and Meta ads will appear here automatically.',
                      actionText: 'Create Manual Lead',
                      onAction: () => context.push('/leads/new'),
                    ),
                  )
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: _leads.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 12),
                    itemBuilder: (context, index) {
                      final lead = _leads[index];
                      return _buildLeadCard(context, lead);
                    },
                  ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: DhanodeColors.primary,
        icon: const Icon(Icons.add, color: Colors.white),
        label: const Text('Add Lead',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
        onPressed: () => context.push('/leads/new'),
      ),
    );
  }

  Widget _buildLeadCard(BuildContext context, LeadModel lead) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    BadgeType badgeType;
    switch (lead.status) {
      case 'new':
        badgeType = BadgeType.info;
        break;
      case 'contacted':
      case 'qualified':
        badgeType = BadgeType.warning;
        break;
      case 'won':
      case 'converted':
        badgeType = BadgeType.success;
        break;
      case 'lost':
        badgeType = BadgeType.error;
        break;
      default:
        badgeType = BadgeType.primary;
    }

    return DhanodeCard(
      onTap: () => context.push('/leads/detail/${lead.id}', extra: lead),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(lead.name, style: DhanodeTypography.titleMedium(context)),
              DhanodeBadge(
                  text: lead.status.toUpperCase(),
                  type: badgeType,
                  isSmall: true),
            ],
          ),
          const SizedBox(height: 6),
          Row(
            children: [
              Icon(Icons.phone_outlined,
                  size: 14,
                  color: isDark
                      ? DhanodeColors.textMutedDark
                      : DhanodeColors.textMutedLight),
              const SizedBox(width: 4),
              Text(lead.phone ?? 'No phone',
                  style: DhanodeTypography.bodySmall(context)),
              const SizedBox(width: 16),
              Icon(Icons.source_outlined,
                  size: 14,
                  color: isDark
                      ? DhanodeColors.textMutedDark
                      : DhanodeColors.textMutedLight),
              const SizedBox(width: 4),
              Text(lead.source.toUpperCase(),
                  style: DhanodeTypography.bodySmall(context)),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Deal Value',
                      style: DhanodeTypography.labelSmall(context)),
                  Text(
                    lead.dealValue != null
                        ? '₹${lead.dealValue!.toInt()}'
                        : '₹0',
                    style: DhanodeTypography.titleSmall(context).copyWith(
                      color: DhanodeColors.primary,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
              Row(
                children: [
                  IconButton(
                    icon: const Icon(Icons.chat_bubble_outline_rounded,
                        color: Color(0xFF25D366), size: 20),
                    onPressed: () => context.push('/whatsapp/chat/${lead.id}'),
                  ),
                  IconButton(
                    icon: const Icon(Icons.call_outlined,
                        color: DhanodeColors.primary, size: 20),
                    onPressed: () {},
                  ),
                  IconButton(
                    icon: const Icon(Icons.more_vert_rounded, size: 20),
                    onPressed: () =>
                        context.push('/leads/detail/${lead.id}', extra: lead),
                  ),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }
}

// ==========================================
// Screen 036: Lead Dashboard
// ==========================================
class LeadDashboardScreen extends StatelessWidget {
  const LeadDashboardScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Lead Analytics & Funnel'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 18),
          onPressed: () => context.pop(),
        ),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisSpacing: 12,
                mainAxisSpacing: 12,
                childAspectRatio: 1.25,
                children: const [
                  DhanodeStatCard(
                      title: 'Active Pipeline',
                      value: '₹5,40,000',
                      icon: Icons.account_balance_wallet_outlined),
                  DhanodeStatCard(
                      title: 'Closed Won',
                      value: '₹14,80,000',
                      icon: Icons.celebration_outlined,
                      iconColor: DhanodeColors.success),
                  DhanodeStatCard(
                      title: 'Avg. Response Time',
                      value: '1.8 min',
                      icon: Icons.timer_outlined,
                      iconColor: DhanodeColors.accentPurple),
                  DhanodeStatCard(
                      title: 'Follow-ups Today',
                      value: '8 Pending',
                      icon: Icons.calendar_today_outlined,
                      iconColor: DhanodeColors.warning),
                ],
              ),
              const SizedBox(height: 24),
              Text('Pipeline Funnel Distribution',
                  style: DhanodeTypography.headlineSmall(context)),
              const SizedBox(height: 14),
              _buildFunnelStage(context, 'New Inquiries', '42 Leads', 0.9,
                  DhanodeColors.primary),
              _buildFunnelStage(context, 'Contacted & Demo', '28 Leads', 0.65,
                  DhanodeColors.accentIndigo),
              _buildFunnelStage(context, 'Proposal Submitted', '16 Leads', 0.4,
                  DhanodeColors.accentPurple),
              _buildFunnelStage(context, 'Won & Converted', '12 Leads', 0.28,
                  DhanodeColors.success),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildFunnelStage(BuildContext context, String stage, String count,
      double factor, Color color) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: DhanodeCard(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(stage, style: DhanodeTypography.titleSmall(context)),
                Text(count,
                    style: DhanodeTypography.labelSmall(context)
                        .copyWith(fontWeight: FontWeight.bold)),
              ],
            ),
            const SizedBox(height: 8),
            ClipRRect(
              borderRadius: BorderRadius.circular(4),
              child: LinearProgressIndicator(
                value: factor,
                minHeight: 8,
                backgroundColor: Colors.black12,
                valueColor: AlwaysStoppedAnimation<Color>(color),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================
// Screen 039: Lead Details Screen
// ==========================================
class LeadDetailsScreen extends StatelessWidget {
  final String leadId;
  final LeadModel? lead;

  const LeadDetailsScreen({super.key, required this.leadId, this.lead});

  @override
  Widget build(BuildContext context) {
    final leadData = lead ??
        LeadModel(
          id: leadId,
          businessId: '1',
          name: 'Rajesh Khanna',
          phone: '9820123456',
          email: 'rajesh@enterprise.in',
          status: 'new',
          dealValue: 45000,
        );

    return Scaffold(
      appBar: AppBar(
        title: Text(leadData.name),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 18),
          onPressed: () => context.pop(),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.edit_outlined),
            onPressed: () => context.push('/leads/update-status/$leadId'),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              DhanodeCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  children: [
                    Row(
                      children: [
                        CircleAvatar(
                          radius: 26,
                          backgroundColor:
                              DhanodeColors.primary.withOpacity(0.15),
                          backgroundImage:
                              leadData.profilePictureUrl?.isNotEmpty == true
                                  ? NetworkImage(leadData.profilePictureUrl!)
                                  : null,
                          child: leadData.profilePictureUrl?.isNotEmpty == true
                              ? null
                              : Text(
                                  leadData.name.substring(0, 1),
                                  style: const TextStyle(
                                      fontSize: 20,
                                      fontWeight: FontWeight.bold,
                                      color: DhanodeColors.primary),
                                ),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(leadData.name,
                                  style:
                                      DhanodeTypography.headlineSmall(context)),
                              const SizedBox(height: 2),
                              Text(leadData.phone ?? '',
                                  style: DhanodeTypography.bodyMedium(context)),
                            ],
                          ),
                        ),
                        DhanodeBadge(
                            text: leadData.status.toUpperCase(),
                            type: BadgeType.primary),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceAround,
                      children: [
                        _buildContactAction(context,
                            icon: Icons.call,
                            label: 'Call',
                            color: DhanodeColors.primary,
                            onTap: () {}),
                        _buildContactAction(context,
                            icon: Icons.chat,
                            label: 'WhatsApp',
                            color: const Color(0xFF25D366), onTap: () {
                          if (leadData.conversationId != null) {
                            context.push(
                                '/whatsapp/chat/${leadData.conversationId}');
                          }
                        }),
                        _buildContactAction(context,
                            icon: Icons.email,
                            label: 'Email',
                            color: DhanodeColors.accentIndigo,
                            onTap: () {}),
                        _buildContactAction(context,
                            icon: Icons.person_add_alt,
                            label: 'Assign',
                            color: DhanodeColors.accentPurple,
                            onTap: () => context.push('/leads/assign/$leadId')),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),
              Text('Lead Pipeline Details',
                  style: DhanodeTypography.headlineSmall(context)),
              const SizedBox(height: 12),
              DhanodeCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  children: [
                    _buildDetailRow(context, 'Estimated Deal Value',
                        '₹${leadData.dealValue?.toInt() ?? 0}'),
                    const Divider(height: 20),
                    _buildDetailRow(context, 'Assigned Sales Rep',
                        leadData.assignedToName ?? 'Unassigned'),
                    const Divider(height: 20),
                    _buildDetailRow(
                        context, 'Lead Source', leadData.source.toUpperCase()),
                    const Divider(height: 20),
                    _buildDetailRow(context, 'Priority',
                        leadData.priority?.toUpperCase() ?? 'MEDIUM'),
                    if (leadData.temperature != null) ...[
                      const Divider(height: 20),
                      _buildDetailRow(context, 'AI Temperature',
                          leadData.temperature!.toUpperCase()),
                    ],
                    if (leadData.aiScore != null) ...[
                      const Divider(height: 20),
                      _buildDetailRow(context, 'AI Lead Score',
                          '${leadData.aiScore!.toStringAsFixed(0)}/100'),
                    ],
                    if (leadData.companyName != null) ...[
                      const Divider(height: 20),
                      _buildDetailRow(
                          context, 'Company', leadData.companyName!),
                    ],
                    if (leadData.location != null) ...[
                      const Divider(height: 20),
                      _buildDetailRow(context, 'Location', leadData.location!),
                    ],
                    if (leadData.expectedPurchaseAt != null) ...[
                      const Divider(height: 20),
                      _buildDetailRow(context, 'Expected Purchase',
                          leadData.expectedPurchaseAt!),
                    ],
                  ],
                ),
              ),
              const SizedBox(height: 24),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text('Activity Timeline & Notes',
                      style: DhanodeTypography.headlineSmall(context)),
                  TextButton.icon(
                    icon: const Icon(Icons.add_comment_outlined, size: 18),
                    label: const Text('Add Note'),
                    onPressed: () => context.push('/leads/remarks/$leadId'),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              DhanodeCard(
                padding: const EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Auto-Captured from WhatsApp Chat',
                        style: DhanodeTypography.titleSmall(context)),
                    const SizedBox(height: 4),
                    Text(
                      leadData.notes ??
                          'Customer inquired about pricing and asked for a demo.',
                      style: DhanodeTypography.bodyMedium(context),
                    ),
                    const SizedBox(height: 6),
                    Text('Today at 10:30 AM • System Bot',
                        style: DhanodeTypography.labelSmall(context)),
                  ],
                ),
              ),
              const SizedBox(height: 32),
              Row(
                children: [
                  Expanded(
                    child: DhanodeButton(
                      text: 'Schedule Follow-up',
                      variant: ButtonVariant.outline,
                      onPressed: () => context.push('/leads/followup/$leadId'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: DhanodeButton(
                      text: 'Mark as Won',
                      onPressed: () => context.push('/leads/convert/$leadId'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildContactAction(BuildContext context,
      {required IconData icon,
      required String label,
      required Color color,
      required VoidCallback onTap}) {
    return InkWell(
      onTap: onTap,
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
                color: color.withOpacity(0.12), shape: BoxShape.circle),
            child: Icon(icon, color: color, size: 20),
          ),
          const SizedBox(height: 4),
          Text(label,
              style:
                  const TextStyle(fontSize: 11, fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }

  Widget _buildDetailRow(BuildContext context, String label, String value) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: DhanodeTypography.bodySmall(context)),
        Text(value, style: DhanodeTypography.titleSmall(context)),
      ],
    );
  }
}

// ==========================================
// Screen 040: Lead Remarks Screen
// ==========================================
class LeadRemarksScreen extends StatefulWidget {
  final String leadId;
  const LeadRemarksScreen({super.key, required this.leadId});

  @override
  State<LeadRemarksScreen> createState() => _LeadRemarksScreenState();
}

class _LeadRemarksScreenState extends State<LeadRemarksScreen> {
  final _remarkController = TextEditingController();
  bool _isLoading = false;

  @override
  void dispose() {
    _remarkController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_remarkController.text.trim().isEmpty) return;
    setState(() => _isLoading = true);
    await Future.delayed(const Duration(milliseconds: 400));
    if (mounted) {
      setState(() => _isLoading = false);
      context.pop();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Add Activity Note')),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              DhanodeTextField(
                label: 'Note / Remark Details',
                hint:
                    'e.g. Call summary, customer requirements, budget discussion...',
                controller: _remarkController,
                maxLines: 5,
              ),
              const SizedBox(height: 24),
              DhanodeButton(
                  text: 'Save Note', isLoading: _isLoading, onPressed: _submit),
            ],
          ),
        ),
      ),
    );
  }
}

// ==========================================
// Screen 034: Assign Lead Screen (Set_6 Image 8)
// ==========================================
class AssignLeadScreen extends StatefulWidget {
  final String leadId;
  const AssignLeadScreen({super.key, required this.leadId});

  @override
  State<AssignLeadScreen> createState() => _AssignLeadScreenState();
}

class _AssignLeadScreenState extends State<AssignLeadScreen> {
  String _selectedEmployeeId = '1';
  String _searchQuery = '';
  bool _notifyWhatsApp = true;
  bool _notifyPush = true;
  final _notesController = TextEditingController();

  final List<Map<String, dynamic>> _employees = [
    {
      'id': '1',
      'name': 'Arjun Mehta',
      'role': 'Sales Executive',
      'branch': 'Pune – Kothrud',
      'status': 'Available',
      'leads': 18,
      'capacity': '62%',
      'conversion': '32%',
      'rating': '4.8',
      'initials': 'AM',
      'color': Color(0xFF0D6EFD),
    },
    {
      'id': '2',
      'name': 'Priya Sharma',
      'role': 'Senior Sales Executive',
      'branch': 'Delhi Branch',
      'status': 'Available',
      'leads': 24,
      'capacity': '78%',
      'conversion': '28%',
      'rating': '4.6',
      'initials': 'PS',
      'color': Color(0xFF8B5CF6),
    },
    {
      'id': '3',
      'name': 'Amit Verma',
      'role': 'Sales Executive',
      'branch': 'Mumbai Branch',
      'status': 'Busy',
      'leads': 29,
      'capacity': '95%',
      'conversion': '21%',
      'rating': '4.3',
      'initials': 'AV',
      'color': Color(0xFFF59E0B),
    },
    {
      'id': '4',
      'name': 'Neha Iyer',
      'role': 'Relationship Manager',
      'branch': 'Bangalore Branch',
      'status': 'Available',
      'leads': 14,
      'capacity': '48%',
      'conversion': '39%',
      'rating': '4.7',
      'initials': 'NI',
      'color': Color(0xFF10B981),
    },
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    final filteredReps = _employees.where((e) {
      return e['name']
              .toString()
              .toLowerCase()
              .contains(_searchQuery.toLowerCase()) ||
          e['role']
              .toString()
              .toLowerCase()
              .contains(_searchQuery.toLowerCase()) ||
          e['branch']
              .toString()
              .toLowerCase()
              .contains(_searchQuery.toLowerCase());
    }).toList();

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      body: SingleChildScrollView(
        child: Column(
          children: [
            // Dark Navy Gradient Header
            Container(
              padding: EdgeInsets.only(
                top: MediaQuery.of(context).padding.top + 8,
                left: 16,
                right: 16,
                bottom: 16,
              ),
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                ),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      IconButton(
                        icon: const Icon(Icons.arrow_back_ios_new_rounded,
                            color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const SizedBox(width: 4),
                      const Text(
                        'Assign Lead',
                        style: TextStyle(
                            color: Colors.white,
                            fontSize: 18,
                            fontWeight: FontWeight.w800),
                      ),
                    ],
                  ),
                  IconButton(
                    icon: const Icon(Icons.tune_rounded,
                        color: Colors.white70, size: 22),
                    onPressed: () => context.push('/leads/auto-assign-rules'),
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Lead Summary Card
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: [
                        CircleAvatar(
                          radius: 22,
                          backgroundColor:
                              const Color(0xFF0D6EFD).withOpacity(0.15),
                          child: const Icon(Icons.person_pin_rounded,
                              color: Color(0xFF0D6EFD), size: 24),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  const Text('Rajesh Khanna',
                                      style: TextStyle(
                                          fontSize: 15,
                                          fontWeight: FontWeight.w800)),
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFFEF2F2),
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(
                                          color: const Color(0xFFEF4444)),
                                    ),
                                    child: const Text('🔥 Hot Lead',
                                        style: TextStyle(
                                            color: Color(0xFFDC2626),
                                            fontSize: 10.5,
                                            fontWeight: FontWeight.bold)),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 3),
                              const Text(
                                  '+91 98201 23456 • rajesh@enterprise.in',
                                  style: TextStyle(
                                      fontSize: 12, color: Color(0xFF64748B))),
                              const SizedBox(height: 3),
                              const Text(
                                  'Deal Value: ₹45,000 • Meta Ads (WhatsApp)',
                                  style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w600,
                                      color: Color(0xFF0D6EFD))),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Section Header: Select Sales Agent
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Select Sales Agent',
                          style: TextStyle(
                              fontSize: 14.5, fontWeight: FontWeight.w800)),
                      InkWell(
                        onTap: () => context.push('/leads/auto-assign-rules'),
                        child: const Text('Auto Rules',
                            style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0D6EFD))),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),

                  // Search Agent
                  TextField(
                    onChanged: (v) => setState(() => _searchQuery = v),
                    decoration: InputDecoration(
                      hintText: 'Search sales rep by name or branch...',
                      hintStyle: const TextStyle(
                          fontSize: 12.5, color: Color(0xFF94A3B8)),
                      prefixIcon: const Icon(Icons.search_rounded,
                          size: 18, color: Color(0xFF64748B)),
                      filled: true,
                      fillColor:
                          isDark ? const Color(0xFF131B2E) : Colors.white,
                      contentPadding: const EdgeInsets.symmetric(vertical: 10),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: BorderSide(
                            color: isDark
                                ? const Color(0xFF263352)
                                : const Color(0xFFE2E8F0)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Sales Reps List
                  ...filteredReps.map((rep) {
                    final isSelected = _selectedEmployeeId == rep['id'];
                    return Container(
                      margin: const EdgeInsets.only(bottom: 10),
                      decoration: BoxDecoration(
                        color: isSelected
                            ? const Color(0xFFEFF6FF)
                            : (isDark ? const Color(0xFF131B2E) : Colors.white),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(
                          color: isSelected
                              ? const Color(0xFF0D6EFD)
                              : (isDark
                                  ? const Color(0xFF263352)
                                  : const Color(0xFFE2E8F0)),
                          width: isSelected ? 1.8 : 1,
                        ),
                      ),
                      child: InkWell(
                        onTap: () => setState(
                            () => _selectedEmployeeId = rep['id'] as String),
                        borderRadius: BorderRadius.circular(16),
                        child: Padding(
                          padding: const EdgeInsets.all(12),
                          child: Row(
                            children: [
                              CircleAvatar(
                                radius: 20,
                                backgroundColor: rep['color'] as Color,
                                child: Text(
                                  rep['initials'] as String,
                                  style: const TextStyle(
                                      color: Colors.white,
                                      fontWeight: FontWeight.bold,
                                      fontSize: 13),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Text(rep['name'] as String,
                                            style: const TextStyle(
                                                fontSize: 14,
                                                fontWeight: FontWeight.w800)),
                                        const SizedBox(width: 6),
                                        Text('⭐ ${rep['rating']}',
                                            style: const TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.bold,
                                                color: Color(0xFFF59E0B))),
                                      ],
                                    ),
                                    const SizedBox(height: 2),
                                    Text('${rep['role']} • ${rep['branch']}',
                                        style: const TextStyle(
                                            fontSize: 11.5,
                                            color: Color(0xFF64748B))),
                                    const SizedBox(height: 4),
                                    Row(
                                      children: [
                                        Text(
                                            '${rep['leads']} Leads (${rep['capacity']})',
                                            style: const TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600)),
                                        const SizedBox(width: 8),
                                        Text('• Conv: ${rep['conversion']}',
                                            style: const TextStyle(
                                                fontSize: 11,
                                                color: Color(0xFF10B981),
                                                fontWeight: FontWeight.bold)),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              Radio<String>(
                                value: rep['id'] as String,
                                groupValue: _selectedEmployeeId,
                                activeColor: const Color(0xFF0D6EFD),
                                onChanged: (v) =>
                                    setState(() => _selectedEmployeeId = v!),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  }),
                  const SizedBox(height: 12),

                  // Assignment Instructions
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Handover Instructions (Optional)',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.w700)),
                        const SizedBox(height: 8),
                        TextField(
                          controller: _notesController,
                          maxLines: 2,
                          decoration: InputDecoration(
                            hintText:
                                'e.g., Client requested 2 PM call tomorrow for enterprise discount.',
                            hintStyle: const TextStyle(
                                fontSize: 12, color: Color(0xFF94A3B8)),
                            filled: true,
                            fillColor: isDark
                                ? const Color(0xFF1E293B)
                                : const Color(0xFFF8FAFC),
                            border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10)),
                          ),
                        ),
                        const SizedBox(height: 8),
                        CheckboxListTile(
                          value: _notifyWhatsApp,
                          activeColor: const Color(0xFF0D6EFD),
                          dense: true,
                          contentPadding: EdgeInsets.zero,
                          title: const Text('Send WhatsApp alert to sales rep',
                              style: TextStyle(fontSize: 12.5)),
                          onChanged: (v) =>
                              setState(() => _notifyWhatsApp = v ?? true),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Confirm Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content:
                                  Text('Lead successfully assigned to agent!'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                        context.pop();
                      },
                      icon: const Icon(Icons.check_circle_outline_rounded,
                          color: Colors.white, size: 18),
                      label: const Text('Confirm Lead Assignment',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                        elevation: 2,
                      ),
                    ),
                  ),
                  const SizedBox(height: 32),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================
// Screen 035: Auto Assignment Rules Screen (Set_6 Image 9)
// ==========================================
class AutoAssignmentRulesScreen extends StatefulWidget {
  const AutoAssignmentRulesScreen({super.key});

  @override
  State<AutoAssignmentRulesScreen> createState() =>
      _AutoAssignmentRulesScreenState();
}

class _AutoAssignmentRulesScreenState extends State<AutoAssignmentRulesScreen> {
  bool _masterEngineActive = true;

  final List<Map<String, dynamic>> _rules = [
    {
      'title': 'Round Robin Load Balancer',
      'desc':
          'Evenly distribute new inbound leads among available sales executives in active shifts.',
      'scope': 'All Branches • 8 Sales Reps',
      'priority': 'Normal',
      'active': true,
      'icon': Icons.sync_rounded,
      'color': Color(0xFF0D6EFD),
    },
    {
      'title': 'High-Value Deal Routing',
      'desc':
          'Leads with estimated budget > ₹1,00,000 are automatically assigned to Senior Executives.',
      'scope': '3 Senior Reps • Immediate SLA',
      'priority': 'Critical',
      'active': true,
      'icon': Icons.workspace_premium_rounded,
      'color': Color(0xFFF59E0B),
    },
    {
      'title': 'Geo Location & City Match',
      'desc':
          'Route leads based on customer state/pincode to the closest physical branch location.',
      'scope': 'Pune, Delhi & Mumbai Branches',
      'priority': 'High',
      'active': true,
      'icon': Icons.location_on_rounded,
      'color': Color(0xFF10B981),
    },
    {
      'title': 'After-Hours AI Auto-Responder',
      'desc':
          'When all reps are offline (8 PM - 9 AM), Dhanode AI handles live pitch and books next-day calls.',
      'scope': 'AI Assistant 24/7',
      'priority': 'Fallback',
      'active': true,
      'icon': Icons.smart_toy_rounded,
      'color': Color(0xFF8B5CF6),
    },
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
                content: Text('Custom Rule Builder opened'),
                backgroundColor: Color(0xFF0D6EFD)),
          );
        },
        backgroundColor: const Color(0xFF0D6EFD),
        icon: const Icon(Icons.add_rounded, color: Colors.white),
        label: const Text('+ Add Assignment Rule',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
      ),
      body: Column(
        children: [
          // Dark Navy Gradient Header
          Container(
            padding: EdgeInsets.only(
              top: MediaQuery.of(context).padding.top + 8,
              left: 16,
              right: 16,
              bottom: 16,
            ),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
              ),
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Row(
                      children: [
                        IconButton(
                          icon: const Icon(Icons.arrow_back_ios_new_rounded,
                              color: Colors.white, size: 20),
                          onPressed: () => context.pop(),
                        ),
                        const SizedBox(width: 4),
                        const Text(
                          'Auto-Assignment Rules',
                          style: TextStyle(
                              color: Colors.white,
                              fontSize: 18,
                              fontWeight: FontWeight.w800),
                        ),
                      ],
                    ),
                    const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                  ],
                ),
                const SizedBox(height: 12),

                // Master Engine Toggle Bar
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0F326A),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFF1E4C9A)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.bolt_rounded,
                          color: Color(0xFFF59E0B), size: 22),
                      const SizedBox(width: 10),
                      const Expanded(
                        child: Text(
                          'Master Auto-Routing Engine',
                          style: TextStyle(
                              color: Colors.white,
                              fontSize: 13,
                              fontWeight: FontWeight.bold),
                        ),
                      ),
                      Switch(
                        value: _masterEngineActive,
                        activeColor: const Color(0xFF10B981),
                        onChanged: (v) =>
                            setState(() => _masterEngineActive = v),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          // Rules List
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 80),
              itemCount: _rules.length,
              itemBuilder: (context, index) {
                final rule = _rules[index];
                return Container(
                  margin: const EdgeInsets.only(bottom: 12),
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: isDark ? const Color(0xFF131B2E) : Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                        color: isDark
                            ? const Color(0xFF263352)
                            : const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: (rule['color'] as Color)
                                      .withOpacity(0.12),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Icon(rule['icon'] as IconData,
                                    color: rule['color'] as Color, size: 20),
                              ),
                              const SizedBox(width: 10),
                              Text(rule['title'] as String,
                                  style: const TextStyle(
                                      fontSize: 14.5,
                                      fontWeight: FontWeight.w800)),
                            ],
                          ),
                          Switch(
                            value: rule['active'] as bool,
                            activeColor: const Color(0xFF0D6EFD),
                            onChanged: (v) =>
                                setState(() => rule['active'] = v),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(rule['desc'] as String,
                          style: const TextStyle(
                              fontSize: 12,
                              color: Color(0xFF64748B),
                              height: 1.3)),
                      const SizedBox(height: 10),
                      Divider(
                          height: 1,
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFF1F5F9)),
                      const SizedBox(height: 8),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(rule['scope'] as String,
                              style: const TextStyle(
                                  fontSize: 11.5,
                                  color: Color(0xFF0D6EFD),
                                  fontWeight: FontWeight.w600)),
                          Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF1F5F9),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(rule['priority'] as String,
                                style: const TextStyle(
                                    fontSize: 10,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF475569))),
                          ),
                        ],
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

// ==========================================
// Screen 044: Lead Conversion Screen
// ==========================================
class LeadConversionScreen extends ConsumerStatefulWidget {
  final String leadId;
  const LeadConversionScreen({super.key, required this.leadId});

  @override
  ConsumerState<LeadConversionScreen> createState() =>
      _LeadConversionScreenState();
}

class _LeadConversionScreenState extends ConsumerState<LeadConversionScreen> {
  final _amountController = TextEditingController();
  final _notesController = TextEditingController();
  bool _isLoading = false;

  @override
  void dispose() {
    _amountController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _convert() async {
    final business = ref.read(tenantProvider).activeBusiness;
    final amount = double.tryParse(_amountController.text.trim());
    if (business == null || amount == null || amount < 0) {
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Enter a valid final deal value.')));
      return;
    }
    setState(() => _isLoading = true);
    try {
      await LeadRepository().convertLead(
        businessId: business.id,
        leadId: widget.leadId,
        dealValue: amount,
        notes: _notesController.text.trim().isEmpty
            ? null
            : _notesController.text.trim(),
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('🎉 Lead converted to Won customer!'),
        backgroundColor: DhanodeColors.success,
      ));
      context.go('/leads');
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Convert Lead (Won)')),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: DhanodeColors.successLight,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Row(
                  children: [
                    Icon(Icons.celebration_rounded,
                        color: DhanodeColors.success, size: 28),
                    SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        'Converting this lead will record revenue into your analytics and create a permanent Customer 360 profile.',
                        style: TextStyle(
                            color: Color(0xFF065F46),
                            fontWeight: FontWeight.w600,
                            fontSize: 13),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),
              DhanodeTextField(
                  label: 'Final Deal Value (INR) *',
                  controller: _amountController,
                  keyboardType: TextInputType.number),
              const SizedBox(height: 16),
              DhanodeTextField(
                  label: 'Closing Remarks',
                  controller: _notesController,
                  maxLines: 3),
              const SizedBox(height: 32),
              DhanodeButton(
                  text: 'Confirm Closed Won',
                  isLoading: _isLoading,
                  onPressed: _convert),
            ],
          ),
        ),
      ),
    );
  }
}

// ==========================================================
// Set_11 Screen 087: Leads CRM List & Table (Set_11 Image 1)
// ==========================================================
class LeadsListTableScreen extends ConsumerStatefulWidget {
  const LeadsListTableScreen({super.key});

  @override
  ConsumerState<LeadsListTableScreen> createState() =>
      _LeadsListTableScreenState();
}

class _LeadsListTableScreenState extends ConsumerState<LeadsListTableScreen> {
  int _loadVersion = 0;
  int _selectedFilter = 0; // 0: All, 1: Hot, 2: Warm, 3: Cold, 4: Unassigned
  final _searchController = TextEditingController();

  final LeadRepository _repo = LeadRepository();
  List<LeadModel> _leads = [];
  Map<String, dynamic> _summary = {};
  bool _loading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    Future.microtask(_loadLeads);
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadLeads() async {
    final version = ++_loadVersion;
    final tenant = ref.read(tenantProvider);
    final business = tenant.activeBusiness;
    if (business == null) return setState(() => _loading = false);
    setState(() {
      _loading = true;
      _errorMessage = null;
    });
    try {
      final response = await _repo.getLeads(
        businessId: business.id,
        branchId: tenant.activeBranch?.id,
        search: _searchController.text.trim(),
        temperature: switch (_selectedFilter) {
          1 => 'hot',
          2 => 'warm',
          3 => 'cold',
          _ => null
        },
        unassigned: _selectedFilter == 4,
      );
      if (!mounted || version != _loadVersion) return;
      setState(() {
        _leads = response.data ?? [];
        _summary =
            Map<String, dynamic>.from(response.meta?['summary'] as Map? ?? {});
        _loading = false;
      });
    } catch (error) {
      if (mounted && version == _loadVersion) {
        setState(() {
          _loading = false;
          _errorMessage = error.toString();
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final canCreate = ref.watch(authProvider).user?.hasAnyPermission(
          ['leads.create', 'leads.manage'],
        ) ??
        false;
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    final filteredLeads = _leads;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      appBar: DhanodeAuthenticatedHeader(
        title: 'Leads', showBack: false, showScopeFilters: true,
        onScopeChanged: _loadLeads,
        actions: [IconButton(tooltip: 'Follow-ups', icon: const Icon(Icons.event_available),
          onPressed: () async { await context.push('/leads/followups'); if (mounted) await _loadLeads(); }),
          if (canCreate) IconButton(tooltip: 'Add lead', icon: const Icon(Icons.add),
          onPressed: () async {
            final created = await context.push<bool>('/leads/create');
            if (created == true) await _loadLeads();
          })],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
            child: TextField(
              controller: _searchController,
              onChanged: (_) => _loadLeads(),
              decoration: const InputDecoration(
                hintText: 'Search name, mobile or email',
                prefixIcon: Icon(Icons.search_rounded),
                isDense: true,
              ),
            ),
          ),

          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            child: CompactDirectoryMetrics(items: [
              ('${_summary['total'] ?? 0}', 'Total leads', Icons.people_outline, const Color(0xFF0D6EFD)),
              ('${_summary['hot'] ?? 0}', 'Hot leads', Icons.local_fire_department_outlined, const Color(0xFFDC2626)),
              if (_summary['can_view_unassigned'] == true)
                ('${_summary['unassigned'] ?? 0}', 'Unassigned', Icons.person_search_outlined, const Color(0xFFD97706)),
              ('${_summary['today'] ?? 0}', 'Today', Icons.today_outlined, const Color(0xFF10B981)),
            ]),
          ),

          // Filter chips row
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: [
                _buildFilterChip('All Leads', 0),
                const SizedBox(width: 6),
                _buildFilterChip('🔥 Hot Leads', 1),
                const SizedBox(width: 6),
                _buildFilterChip('🔆 Warm Leads', 2),
                const SizedBox(width: 6),
                _buildFilterChip('❄ Cold Leads', 3),
                const SizedBox(width: 6),
                if (_summary['can_view_unassigned'] == true)
                  _buildFilterChip('👤 Unassigned', 4),
              ],
            ),
          ),
          const SizedBox(height: 8),

          // Leads List
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _errorMessage != null
                    ? Center(
                        child:
                            Column(mainAxisSize: MainAxisSize.min, children: [
                        Text(_errorMessage!, textAlign: TextAlign.center),
                        const SizedBox(height: 8),
                        FilledButton(
                            onPressed: _loadLeads, child: const Text('Retry'))
                      ]))
                    : RefreshIndicator(
                        onRefresh: _loadLeads,
                        child: filteredLeads.isEmpty
                            ? ListView(children: const [
                                SizedBox(height: 160),
                                Center(
                                    child:
                                        Text('No leads found for this scope.'))
                              ])
                            : ListView.separated(
                                padding: const EdgeInsets.all(16),
                                itemCount: filteredLeads.length,
                                separatorBuilder: (_, __) =>
                                    const SizedBox(height: 12),
                                itemBuilder: (context, index) {
                                  final lead = filteredLeads[index];
                                  return CompactContactCard(
                                    name: lead.name,
                                    subtitle: [lead.phone, lead.companyName].whereType<String>().where((v) => v.isNotEmpty).join(' • '),
                                    status: lead.stageName ?? lead.statusName ?? lead.status,
                                    facts: [
                                      if (lead.temperature != null) lead.temperature!.toUpperCase(),
                                      if (lead.dealValue != null) '${lead.currency ?? 'INR'} ${NumberFormat('#,##0.##').format(lead.dealValue)}',
                                      lead.assignedToName ?? 'Unassigned',
                                      if (lead.nextFollowUp != null) '${lead.nextFollowupAction ?? 'Follow-up'}: ${DateFormat('dd MMM, hh:mm a').format(lead.nextFollowUp!.toUtc().add(const Duration(hours: 5, minutes: 30)))} IST',
                                    ],
                                    onTap: () => context.push('/leads/detail/${lead.id}'),
                                    actions: [
                                      if (lead.conversationId != null) IconButton(
                                        tooltip: 'Open conversation',
                                        onPressed: () => context.push('/whatsapp/chat/${lead.conversationId}'),
                                        icon: const Icon(Icons.chat_bubble_outline_rounded, size: 19, color: Color(0xFF0D6EFD))),
                                      if (ref.watch(authProvider).user?.hasAnyPermission(['leads.assign', 'leads.manage']) ?? false) IconButton(
                                        tooltip: 'Assign lead',
                                        onPressed: () => context.push('/leads/assign/${lead.id}'),
                                        icon: const Icon(Icons.person_add_alt_1_outlined, size: 19, color: Color(0xFF0D6EFD))),
                                    ],
                                  );
                                },
                              )),
          ),
        ],
      ),
    );
  }



  Widget _buildFilterChip(String label, int idx) {
    final isSelected = _selectedFilter == idx;
    return InkWell(
      onTap: () {
        setState(() => _selectedFilter = idx);
        _loadLeads();
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFF0D6EFD) : Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Text(
          label,
          style: TextStyle(
            color: isSelected ? Colors.white : const Color(0xFF334155),
            fontSize: 11.5,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
    );
  }
}

// ==========================================================
// Set_11 Screen 088: Lead Pipeline Kanban Board (Set_11 Image 2)
// ==========================================================
class LeadPipelineKanbanScreen extends StatelessWidget {
  const LeadPipelineKanbanScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    final columns = [
      {
        'title': 'New Leads',
        'count': '12',
        'amount': '₹8.4L',
        'color': const Color(0xFF0D6EFD)
      },
      {
        'title': '🔥 Hot',
        'count': '8',
        'amount': '₹14.2L',
        'color': const Color(0xFFDC2626)
      },
      {
        'title': '🔆 Warm',
        'count': '15',
        'amount': '₹9.6L',
        'color': const Color(0xFFD97706)
      },
      {
        'title': '❄ Cold',
        'count': '7',
        'amount': '₹4.6L',
        'color': const Color(0xFF0284C7)
      },
      {
        'title': 'Not Interested',
        'count': '4',
        'amount': '—',
        'color': const Color(0xFF64748B)
      },
      {
        'title': '🎉 Converted',
        'count': '2',
        'amount': '₹18.0L',
        'color': const Color(0xFF10B981)
      },
    ];

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      body: Column(
        children: [
          // Dark Header
          Container(
            padding: EdgeInsets.only(
              top: MediaQuery.of(context).padding.top + 8,
              left: 16,
              right: 16,
              bottom: 16,
            ),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
              ),
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    IconButton(
                      icon: const Icon(Icons.arrow_back_ios_new_rounded,
                          color: Colors.white, size: 20),
                      onPressed: () => context.pop(),
                    ),
                    const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                    IconButton(
                      icon: const Icon(Icons.filter_list_rounded,
                          color: Colors.white),
                      onPressed: () {},
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Text('Pipeline Kanban',
                            style: TextStyle(
                                color: Colors.white,
                                fontSize: 20,
                                fontWeight: FontWeight.w800)),
                        Text('Drag & drop leads across sales stages',
                            style:
                                TextStyle(color: Colors.white70, fontSize: 12)),
                      ],
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0F326A),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFF1E4C9A)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: const [
                          Text('Pipeline Value',
                              style: TextStyle(
                                  color: Colors.white70, fontSize: 10)),
                          Text('₹36.8 Lakh',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 13,
                                  fontWeight: FontWeight.w900)),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          // Kanban Columns List (Horizontal)
          Expanded(
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              scrollDirection: Axis.horizontal,
              itemCount: columns.length,
              separatorBuilder: (_, __) => const SizedBox(width: 14),
              itemBuilder: (context, index) {
                final col = columns[index];
                return Container(
                  width: 280,
                  decoration: BoxDecoration(
                    color: isDark
                        ? const Color(0xFF131B2E)
                        : const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                        color: isDark
                            ? const Color(0xFF263352)
                            : const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    children: [
                      // Column Header
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: (col['color'] as Color).withOpacity(0.1),
                          borderRadius: const BorderRadius.vertical(
                              top: Radius.circular(16)),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Row(
                              children: [
                                Text(col['title'] as String,
                                    style: TextStyle(
                                        fontSize: 13.5,
                                        fontWeight: FontWeight.w800,
                                        color: col['color'] as Color)),
                                const SizedBox(width: 6),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                      horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(
                                      color: col['color'] as Color,
                                      borderRadius: BorderRadius.circular(10)),
                                  child: Text(col['count'] as String,
                                      style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 10,
                                          fontWeight: FontWeight.bold)),
                                ),
                              ],
                            ),
                            Text(col['amount'] as String,
                                style: const TextStyle(
                                    fontSize: 12, fontWeight: FontWeight.bold)),
                          ],
                        ),
                      ),

                      // Column Leads Cards
                      Expanded(
                        child: ListView(
                          padding: const EdgeInsets.all(10),
                          children: [
                            _buildKanbanCard(
                                context,
                                'Rohit Sharma',
                                '₹75,00,000',
                                '2 BHK Luxury',
                                85,
                                'Arjun M.',
                                isDark),
                            const SizedBox(height: 10),
                            _buildKanbanCard(
                                context,
                                'Harshad Patil',
                                '₹85,00,000',
                                '3 BHK Penthouse',
                                91,
                                'Priya S.',
                                isDark),
                            const SizedBox(height: 10),
                            _buildKanbanCard(
                                context,
                                'Anand Rathi',
                                '₹45,00,000',
                                'Commercial Shop',
                                64,
                                'Unassigned',
                                isDark),
                          ],
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildKanbanCard(BuildContext context, String name, String amount,
      String product, int score, String assigned, bool isDark) {
    return InkWell(
      onTap: () => context.push('/leads/detail/1'),
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF1E293B) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
              color:
                  isDark ? const Color(0xFF334155) : const Color(0xFFE2E8F0)),
          boxShadow: [
            BoxShadow(
                color: Colors.black.withOpacity(0.03),
                blurRadius: 4,
                offset: const Offset(0, 2)),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(name,
                    style: const TextStyle(
                        fontSize: 13, fontWeight: FontWeight.w800)),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                      color: const Color(0xFFFEE2E2),
                      borderRadius: BorderRadius.circular(6)),
                  child: Text('🔥 $score',
                      style: const TextStyle(
                          color: Color(0xFFDC2626),
                          fontSize: 10,
                          fontWeight: FontWeight.bold)),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(product,
                style:
                    const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
            const SizedBox(height: 6),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(amount,
                    style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w900,
                        color: Color(0xFF0D6EFD))),
                Text(assigned,
                    style: const TextStyle(
                        fontSize: 10.5, color: Color(0xFF94A3B8))),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================================
// Set_11 Screen 089: AI Smart Lead Assignment (Set_11 Image 3)
// ==========================================================
class AiLeadAssignmentScreen extends StatefulWidget {
  final String leadId;
  const AiLeadAssignmentScreen({super.key, required this.leadId});

  @override
  State<AiLeadAssignmentScreen> createState() => _AiLeadAssignmentScreenState();
}

class _AiLeadAssignmentScreenState extends State<AiLeadAssignmentScreen> {
  int _selectedRep = 0;
  bool _notifyWhatsapp = true;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      body: SingleChildScrollView(
        child: Column(
          children: [
            // Dark Header
            Container(
              padding: EdgeInsets.only(
                top: MediaQuery.of(context).padding.top + 8,
                left: 16,
                right: 16,
                bottom: 16,
              ),
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      IconButton(
                        icon: const Icon(Icons.arrow_back_ios_new_rounded,
                            color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 26),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                            color: const Color(0xFF0F326A),
                            borderRadius: BorderRadius.circular(12)),
                        child: Row(
                          children: const [
                            Icon(Icons.auto_awesome_rounded,
                                color: Color(0xFFFFC107), size: 14),
                            SizedBox(width: 4),
                            Text('68,040',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 11,
                                    fontWeight: FontWeight.bold)),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  const Text('AI Lead Assignment',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 20,
                          fontWeight: FontWeight.w800)),
                  const SizedBox(height: 2),
                  const Text('Smart matching lead with the best sales advisor',
                      style: TextStyle(color: Colors.white70, fontSize: 12)),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Lead Summary Card
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: [
                        const CircleAvatar(
                          radius: 22,
                          backgroundColor: Color(0xFFDBEAFE),
                          child: Text('RS',
                              style: TextStyle(
                                  color: Color(0xFF0D6EFD),
                                  fontWeight: FontWeight.bold)),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: const [
                              Text('Rohit Sharma',
                                  style: TextStyle(
                                      fontSize: 15,
                                      fontWeight: FontWeight.w800)),
                              Text('2 BHK Luxury • ₹75 Lakh Budget',
                                  style: TextStyle(
                                      fontSize: 12, color: Color(0xFF64748B))),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(
                              color: const Color(0xFFFEE2E2),
                              borderRadius: BorderRadius.circular(8)),
                          child: const Text('🔥 Hot 85',
                              style: TextStyle(
                                  color: Color(0xFFDC2626),
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold)),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),

                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: const [
                      Text('AI Recommended Sales Rep',
                          style: TextStyle(
                              fontSize: 15, fontWeight: FontWeight.w800)),
                      Text('94% Match',
                          style: TextStyle(
                              fontSize: 12,
                              color: Color(0xFF10B981),
                              fontWeight: FontWeight.bold)),
                    ],
                  ),
                  const SizedBox(height: 10),

                  // Arjun Mehta Top Card
                  InkWell(
                    onTap: () => setState(() => _selectedRep = 0),
                    borderRadius: BorderRadius.circular(16),
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: _selectedRep == 0
                            ? const Color(0xFFEFF6FF)
                            : (isDark ? const Color(0xFF131B2E) : Colors.white),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(
                            color: _selectedRep == 0
                                ? const Color(0xFF0D6EFD)
                                : const Color(0xFFE2E8F0),
                            width: _selectedRep == 0 ? 2 : 1),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              const CircleAvatar(
                                radius: 20,
                                backgroundColor: Color(0xFF0D6EFD),
                                child: Text('AM',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontWeight: FontWeight.bold)),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: const [
                                    Text('Arjun Mehta',
                                        style: TextStyle(
                                            fontSize: 15,
                                            fontWeight: FontWeight.w800)),
                                    Text(
                                        'Senior Real Estate Advisor • Kothrud Branch',
                                        style: TextStyle(
                                            fontSize: 11.5,
                                            color: Color(0xFF64748B))),
                                  ],
                                ),
                              ),
                              if (_selectedRep == 0)
                                const Icon(Icons.check_circle_rounded,
                                    color: Color(0xFF0D6EFD), size: 22),
                            ],
                          ),
                          const Divider(height: 20),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceAround,
                            children: [
                              _buildRepStat('82%', 'Win Rate'),
                              _buildRepStat('4', 'Active Leads'),
                              _buildRepStat('< 10m', 'Avg Response'),
                              _buildRepStat('4.8★', 'Rating'),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(10)),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: const [
                                    Icon(Icons.auto_awesome_rounded,
                                        size: 12, color: Color(0xFF0D6EFD)),
                                    SizedBox(width: 4),
                                    Text('Why AI Chose Arjun:',
                                        style: TextStyle(
                                            fontSize: 11,
                                            fontWeight: FontWeight.bold,
                                            color: Color(0xFF0D6EFD))),
                                  ],
                                ),
                                const SizedBox(height: 4),
                                const Text(
                                    '• Highest conversion rate for 2 BHK Luxury in Pune\n• Currently has capacity to attend immediately\n• Speaks Hindi, Marathi, and English fluently',
                                    style: TextStyle(
                                        fontSize: 11,
                                        height: 1.3,
                                        color: Color(0xFF334155))),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),

                  const Text('Other Team Members',
                      style:
                          TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),

                  _buildOtherRepRow(1, 'Priya Sharma', 'Mid-level Advisor',
                      '76% Match', '7 Active Leads'),
                  const SizedBox(height: 8),
                  _buildOtherRepRow(2, 'Karan Deshmukh', 'Junior Advisor',
                      '68% Match', '2 Active Leads'),
                  const SizedBox(height: 16),

                  // Notification switch
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.chat_bubble_outline_rounded,
                            color: Color(0xFF25D366), size: 20),
                        const SizedBox(width: 10),
                        const Expanded(
                          child: Text('Notify sales rep instantly on WhatsApp',
                              style: TextStyle(
                                  fontSize: 12.5, fontWeight: FontWeight.w600)),
                        ),
                        Switch(
                            value: _notifyWhatsapp,
                            activeColor: const Color(0xFF0D6EFD),
                            onChanged: (v) =>
                                setState(() => _notifyWhatsapp = v)),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // Assign Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content: Text(
                                  'Lead assigned to Arjun Mehta! WhatsApp notification sent.'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                        context.pop();
                      },
                      icon: const Icon(Icons.send_rounded,
                          color: Colors.white, size: 18),
                      label: const Text('Assign to Arjun Mehta ✈',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRepStat(String val, String label) {
    return Column(
      children: [
        Text(val,
            style: const TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w900,
                color: Color(0xFF0D6EFD))),
        Text(label,
            style: const TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
      ],
    );
  }

  Widget _buildOtherRepRow(
      int idx, String name, String role, String match, String leads) {
    final isSelected = _selectedRep == idx;
    return InkWell(
      onTap: () => setState(() => _selectedRep = idx),
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Row(
          children: [
            CircleAvatar(
              radius: 16,
              backgroundColor: const Color(0xFFDBEAFE),
              child: Text(name.substring(0, 1),
                  style: const TextStyle(
                      color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold)),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(name,
                      style: const TextStyle(
                          fontSize: 13, fontWeight: FontWeight.w800)),
                  Text('$role • $leads',
                      style: const TextStyle(
                          fontSize: 11, color: Color(0xFF64748B))),
                ],
              ),
            ),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
              decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(6)),
              child: Text(match,
                  style: const TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF475569))),
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================================
// Set_11 Screen 090: AI Lead Score & Intent Breakdown (Set_11 Image 4)
// ==========================================================
class AiLeadScoreScreen extends ConsumerStatefulWidget {
  final String leadId;
  const AiLeadScoreScreen({super.key, required this.leadId});

  @override
  ConsumerState<AiLeadScoreScreen> createState() => _AiLeadScoreScreenState();
}

class _AiLeadScoreScreenState extends ConsumerState<AiLeadScoreScreen> {
  final LeadRepository _repo = LeadRepository();
  Map<String, dynamic>? _lead;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    Future.microtask(_loadLead);
  }

  Future<void> _loadLead() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = 'Select a business first.';
      });
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final response = await _repo.getLeadFullDetails(
        businessId: business.id,
        leadId: widget.leadId,
      );
      if (!mounted) return;
      setState(() {
        _lead = response.data;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = error.toString();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final lead = _lead;
    final score = _score;
    final probability = _conversionProbability;
    final scoreColor = _scoreColor(score);
    final factors = _factors;
    final signals = _signals;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      body: RefreshIndicator(
        onRefresh: _loadLead,
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: Column(
            children: [
              _buildHeader(context),
              if (_loading)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 80),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (_error != null)
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: DhanodeEmptyState(
                    icon: Icons.error_outline_rounded,
                    title: 'Lead score unavailable',
                    description: _error!,
                    actionText: 'Retry',
                    onAction: _loadLead,
                  ),
                )
              else if (lead == null)
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: DhanodeEmptyState(
                    icon: Icons.analytics_outlined,
                    title: 'No lead data found',
                    description: 'This lead could not be loaded right now.',
                    actionText: 'Retry',
                    onAction: _loadLead,
                  ),
                )
              else
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(20),
                        decoration: BoxDecoration(
                          color:
                              isDark ? const Color(0xFF131B2E) : Colors.white,
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(
                              color: isDark
                                  ? const Color(0xFF263352)
                                  : const Color(0xFFE2E8F0)),
                          boxShadow: [
                            BoxShadow(
                                color: Colors.black.withOpacity(0.04),
                                blurRadius: 12,
                                offset: const Offset(0, 4)),
                          ],
                        ),
                        child: Column(
                          children: [
                            Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(_leadName,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                              fontSize: 16,
                                              fontWeight: FontWeight.w900)),
                                      const SizedBox(height: 4),
                                      Text(_leadSubtitle,
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                              fontSize: 12,
                                              color: Color(0xFF64748B))),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 10),
                                _buildTemperatureBadge(),
                              ],
                            ),
                            const SizedBox(height: 18),
                            Stack(
                              alignment: Alignment.center,
                              children: [
                                SizedBox(
                                  height: 120,
                                  width: 120,
                                  child: CircularProgressIndicator(
                                    value: score / 100,
                                    strokeWidth: 12,
                                    backgroundColor: const Color(0xFFE2E8F0),
                                    valueColor: AlwaysStoppedAnimation<Color>(
                                        scoreColor),
                                  ),
                                ),
                                Column(
                                  children: [
                                    Text('$score',
                                        style: const TextStyle(
                                            fontSize: 32,
                                            fontWeight: FontWeight.w900)),
                                    const Text('/ 100',
                                        style: TextStyle(
                                            fontSize: 11,
                                            color: Color(0xFF94A3B8))),
                                  ],
                                ),
                              ],
                            ),
                            const SizedBox(height: 14),
                            Text('$probability% Conversion Probability',
                                style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w800,
                                    color: Color(0xFF10B981))),
                            const SizedBox(height: 4),
                            Text(_scoreSummary,
                                textAlign: TextAlign.center,
                                style: const TextStyle(
                                    fontSize: 11.5, color: Color(0xFF64748B))),
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color:
                              isDark ? const Color(0xFF131B2E) : Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(
                              color: isDark
                                  ? const Color(0xFF263352)
                                  : const Color(0xFFE2E8F0)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Scoring Factors Breakdown',
                                style: TextStyle(
                                    fontSize: 14, fontWeight: FontWeight.w800)),
                            const SizedBox(height: 12),
                            ...factors.map((factor) => _buildFactorBar(
                                  factor.title,
                                  '${factor.percent}%',
                                  factor.percent / 100,
                                )),
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color:
                              isDark ? const Color(0xFF131B2E) : Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(
                              color: isDark
                                  ? const Color(0xFF263352)
                                  : const Color(0xFFE2E8F0)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Key Buying Signals & Evidence',
                                style: TextStyle(
                                    fontSize: 14, fontWeight: FontWeight.w800)),
                            const SizedBox(height: 12),
                            GridView.builder(
                              shrinkWrap: true,
                              physics: const NeverScrollableScrollPhysics(),
                              itemCount: signals.length,
                              gridDelegate:
                                  const SliverGridDelegateWithFixedCrossAxisCount(
                                crossAxisCount: 2,
                                crossAxisSpacing: 8,
                                mainAxisSpacing: 8,
                                childAspectRatio: 1.32,
                              ),
                              itemBuilder: (_, index) {
                                final signal = signals[index];
                                return _buildSignalCard(
                                  signal.icon,
                                  signal.title,
                                  signal.description,
                                );
                              },
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFBFDBFE)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Row(
                              children: [
                                Icon(Icons.lightbulb_outline_rounded,
                                    color: Color(0xFF0D6EFD), size: 18),
                                SizedBox(width: 6),
                                Text('AI Recommended Action:',
                                    style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.bold,
                                        color: Color(0xFF1E40AF))),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text(_recommendedAction,
                                style: const TextStyle(
                                    fontSize: 12,
                                    color: Color(0xFF1E3A8A),
                                    height: 1.3)),
                          ],
                        ),
                      ),
                      const SizedBox(height: 20),
                      SizedBox(
                        width: double.infinity,
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: _conversationId == null
                              ? null
                              : () => context
                                  .push('/whatsapp/chat/$_conversationId'),
                          icon: const Icon(Icons.chat_bubble_rounded,
                              color: Colors.white, size: 18),
                          label: const Text('Engage on WhatsApp Now',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 15)),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF0D6EFD),
                            disabledBackgroundColor: const Color(0xFF94A3B8),
                            shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(14)),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context) {
    return Container(
      padding: EdgeInsets.only(
        top: MediaQuery.of(context).padding.top + 8,
        left: 16,
        right: 16,
        bottom: 16,
      ),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              IconButton(
                icon: const Icon(Icons.arrow_back_ios_new_rounded,
                    color: Colors.white, size: 20),
                onPressed: () => context.pop(),
              ),
              const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
              IconButton(
                icon: const Icon(Icons.share_outlined, color: Colors.white),
                onPressed: _lead == null ? null : _shareLeadScore,
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Text('AI Lead Score',
              style: TextStyle(
                  color: Colors.white,
                  fontSize: 20,
                  fontWeight: FontWeight.w800)),
          const SizedBox(height: 2),
          const Text('Deep behavioral & intent analysis powered by Dhanode AI',
              style: TextStyle(color: Colors.white70, fontSize: 12)),
        ],
      ),
    );
  }

  void _shareLeadScore() {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text('$_leadName lead score: $_score/100'),
      backgroundColor: const Color(0xFF0D6EFD),
    ));
  }

  Widget _buildTemperatureBadge() {
    final label = _temperatureLabel;
    final color = _temperatureColor;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withOpacity(0.12),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(label,
          style: TextStyle(
              color: color, fontSize: 12, fontWeight: FontWeight.bold)),
    );
  }

  String _text(String key, [String fallback = '']) {
    final value = _lead?[key];
    if (value == null) return fallback;
    final text = value.toString().trim();
    return text.isEmpty || text == 'null' ? fallback : text;
  }

  double? _number(String key) {
    final value = _lead?[key];
    if (value == null) return null;
    return double.tryParse(value.toString());
  }

  int _percent(num value) => value.clamp(0, 100).round();

  int get _score {
    final score = _number('ai_score') ?? _number('final_score') ?? 0;
    return _percent(score);
  }

  int get _conversionProbability {
    final finalScore = _number('final_score');
    if (finalScore != null && finalScore > 0) return _percent(finalScore);
    return _percent(_score + (_hasConversation ? 6 : 0) + (_hasBudget ? 4 : 0));
  }

  bool get _hasBudget =>
      _number('budget_min') != null || _number('budget_max') != null;

  bool get _hasConversation => _conversationId != null;

  String? get _conversationId {
    final direct = _text('conversation_id');
    if (direct.isNotEmpty) return direct;
    final conversation = _lead?['conversation'];
    if (conversation is Map) {
      final nested =
          '${conversation['public_id'] ?? conversation['id'] ?? ''}'.trim();
      return nested.isEmpty ? null : nested;
    }
    return null;
  }

  String get _leadName => _text('name', 'Unnamed Prospect');

  String get _leadSubtitle {
    final phone = _text('phone').isNotEmpty ? _text('phone') : _text('mobile');
    final parts = [phone, _text('location'), _text('company_name')]
        .where((item) => item.trim().isNotEmpty)
        .toList();
    return parts.isEmpty ? 'Lead details available in CRM' : parts.join(' • ');
  }

  String get _temperature {
    final temp = _text('temperature').toLowerCase();
    if (temp.isNotEmpty) return temp;
    if (_score >= 80) return 'hot';
    if (_score >= 55) return 'warm';
    if (_score > 0) return 'cold';
    return 'unscored';
  }

  String get _temperatureLabel {
    switch (_temperature) {
      case 'hot':
        return 'Hot Lead';
      case 'warm':
        return 'Warm Lead';
      case 'cold':
        return 'Cold Lead';
      default:
        return 'Unscored';
    }
  }

  Color get _temperatureColor {
    switch (_temperature) {
      case 'hot':
        return const Color(0xFFDC2626);
      case 'warm':
        return const Color(0xFFF59E0B);
      case 'cold':
        return const Color(0xFF2563EB);
      default:
        return const Color(0xFF64748B);
    }
  }

  Color _scoreColor(int score) {
    if (score >= 80) return const Color(0xFFDC2626);
    if (score >= 55) return const Color(0xFFF59E0B);
    if (score > 0) return const Color(0xFF0D6EFD);
    return const Color(0xFF94A3B8);
  }

  String get _scoreSummary {
    if (_score >= 80) {
      return 'Lead is actively evaluating and should be handled with priority.';
    }
    if (_score >= 55) {
      return 'Lead has visible interest. A timely follow-up can improve conversion.';
    }
    if (_score > 0) {
      return 'Lead needs more qualification before moving to closing.';
    }
    return 'AI score is not available yet. Add more lead activity to improve scoring.';
  }

  String get _budgetLabel {
    final min = _number('budget_min');
    final max = _number('budget_max');
    final currency = _text('currency', 'INR');
    String format(double value) {
      if (currency.toUpperCase() == 'INR') {
        if (value >= 10000000) {
          return 'INR ${(value / 10000000).toStringAsFixed(value % 10000000 == 0 ? 0 : 1)}Cr';
        }
        if (value >= 100000) {
          return 'INR ${(value / 100000).toStringAsFixed(value % 100000 == 0 ? 0 : 1)}L';
        }
        return 'INR ${value.round()}';
      }
      return '${value.round()} $currency';
    }

    if (min != null && max != null) return '${format(min)} - ${format(max)}';
    if (min != null) return 'From ${format(min)}';
    if (max != null) return 'Up to ${format(max)}';
    return 'Not captured';
  }

  List<_ScoreFactor> get _factors {
    final profileFields = [
      'name',
      'phone',
      'email',
      'company_name',
      'requirement',
      'location',
      'budget_min',
      'expected_purchase_at',
    ];
    final completed =
        profileFields.where((key) => _text(key).isNotEmpty).length;
    final profileScore = _percent((completed / profileFields.length) * 100);
    final hasTimeline = _text('expected_purchase_at').isNotEmpty ||
        _text('next_follow_up').isNotEmpty;
    return [
      _ScoreFactor('Budget Alignment ($_budgetLabel)',
          _hasBudget ? _percent(_score + 8) : 35),
      _ScoreFactor(
          'Purchase Intent (${_temperatureLabel.replaceAll(' Lead', '')})',
          _score == 0 ? 30 : _score),
      _ScoreFactor(
          'Timeline (${hasTimeline ? 'date captured' : 'not captured'})',
          hasTimeline ? _percent(_score + 4) : 40),
      _ScoreFactor(
          'WhatsApp Engagement (${_hasConversation ? 'chat linked' : 'not linked'})',
          _hasConversation ? _percent(_score + 2) : 35),
      _ScoreFactor('Profile Completeness', profileScore),
    ];
  }

  List<_SignalEvidence> get _signals {
    final requirement =
        _text('requirement', _text('notes', 'Requirement not added yet.'));
    final timeline = _text('expected_purchase_at').isNotEmpty
        ? 'Expected purchase: ${_text('expected_purchase_at')}'
        : (_text('next_follow_up').isNotEmpty
            ? 'Follow-up scheduled: ${_text('next_follow_up')}'
            : 'No purchase timeline captured yet');
    return [
      _SignalEvidence(
        Icons.monetization_on_outlined,
        _hasBudget ? 'Budget Captured' : 'Budget Pending',
        _hasBudget ? _budgetLabel : 'Add budget to improve score quality',
      ),
      _SignalEvidence(
        Icons.calendar_today_outlined,
        'Timeline',
        timeline,
      ),
      _SignalEvidence(
        Icons.fact_check_outlined,
        'Requirement',
        requirement,
      ),
      _SignalEvidence(
        _hasConversation ? Icons.chat_bubble_outline : Icons.person_outline,
        _hasConversation ? 'Conversation Linked' : 'CRM Lead',
        _hasConversation
            ? 'WhatsApp conversation is connected for this lead'
            : 'No WhatsApp chat linked to this lead yet',
      ),
    ];
  }

  String get _recommendedAction {
    if (_score >= 80) {
      return 'Contact this lead quickly, confirm requirements, and move the next step forward while intent is high.';
    }
    if (_score >= 55) {
      return 'Send a focused follow-up with product details, pricing context, and a clear next-step option.';
    }
    if (_score > 0) {
      return 'Qualify budget, timeline, requirement, and decision maker before pushing for closure.';
    }
    return 'Capture requirement, budget, timeline, and conversation details to generate a reliable AI recommendation.';
  }

  Widget _buildFactorBar(String title, String val, double factor) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Text(title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                        fontSize: 12, fontWeight: FontWeight.w600)),
              ),
              const SizedBox(width: 8),
              Text(val,
                  style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0D6EFD))),
            ],
          ),
          const SizedBox(height: 4),
          ClipRRect(
            borderRadius: BorderRadius.circular(4),
            child: LinearProgressIndicator(
              value: factor.clamp(0, 1),
              minHeight: 6,
              backgroundColor: const Color(0xFFE2E8F0),
              valueColor:
                  const AlwaysStoppedAnimation<Color>(Color(0xFF0D6EFD)),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSignalCard(IconData icon, String title, String desc) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: const Color(0xFF0D6EFD)),
          const SizedBox(height: 4),
          Text(title,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style:
                  const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold)),
          const SizedBox(height: 2),
          Expanded(
            child: Text(desc,
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
                style:
                    const TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
          ),
        ],
      ),
    );
  }
}

class _ScoreFactor {
  final String title;
  final int percent;

  const _ScoreFactor(this.title, this.percent);
}

class _SignalEvidence {
  final IconData icon;
  final String title;
  final String description;

  const _SignalEvidence(this.icon, this.title, this.description);
}

// ==========================================================
// Set_11 Screen 091: 360 Comprehensive Lead Details (Set_11 Image 5)
// ==========================================================
class LeadDetailComprehensiveScreen extends StatefulWidget {
  final String leadId;
  const LeadDetailComprehensiveScreen({super.key, required this.leadId});

  @override
  State<LeadDetailComprehensiveScreen> createState() =>
      _LeadDetailComprehensiveScreenState();
}

class _LeadDetailComprehensiveScreenState
    extends State<LeadDetailComprehensiveScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 4, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      body: Column(
        children: [
          // Dark Header
          Container(
            padding: EdgeInsets.only(
              top: MediaQuery.of(context).padding.top + 8,
              left: 16,
              right: 16,
              bottom: 12,
            ),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
              ),
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    IconButton(
                      icon: const Icon(Icons.arrow_back_ios_new_rounded,
                          color: Colors.white, size: 20),
                      onPressed: () => context.pop(),
                    ),
                    const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                    IconButton(
                      icon: const Icon(Icons.more_vert_rounded,
                          color: Colors.white),
                      onPressed: () {},
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    const CircleAvatar(
                      radius: 24,
                      backgroundColor: Color(0xFF0D6EFD),
                      child: Text('HP',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 18)),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              const Text('Harshad Patil',
                                  style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 17,
                                      fontWeight: FontWeight.w800)),
                              const SizedBox(width: 8),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 6, vertical: 2),
                                decoration: BoxDecoration(
                                    color: const Color(0xFF991B1B),
                                    borderRadius: BorderRadius.circular(6)),
                                child: const Text('🔥 Hot 85',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontSize: 10,
                                        fontWeight: FontWeight.bold)),
                              ),
                            ],
                          ),
                          const SizedBox(height: 2),
                          const Text(
                              '+91 98765 43210 • harshad.patil@email.com',
                              style: TextStyle(
                                  color: Colors.white70, fontSize: 11.5)),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),

                // Quick action row (Call, WhatsApp, Email, Assign)
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceAround,
                  children: [
                    _buildQuickActionBtn(Icons.phone_outlined, 'Call'),
                    _buildQuickActionBtn(Icons.chat_bubble_outline, 'WhatsApp',
                        onTap: () => context.push('/whatsapp/chat/1')),
                    _buildQuickActionBtn(Icons.email_outlined, 'Email'),
                    _buildQuickActionBtn(
                        Icons.person_add_alt_1_outlined, 'Assign',
                        onTap: () => context.push('/leads/assign/1')),
                  ],
                ),
              ],
            ),
          ),

          // 4 Tabs
          Container(
            color: isDark ? const Color(0xFF131B2E) : Colors.white,
            child: TabBar(
              controller: _tabController,
              labelColor: const Color(0xFF0D6EFD),
              unselectedLabelColor: const Color(0xFF64748B),
              indicatorColor: const Color(0xFF0D6EFD),
              indicatorWeight: 3,
              tabs: const [
                Tab(text: 'Overview'),
                Tab(text: 'AI Summary'),
                Tab(text: 'Activity'),
                Tab(text: 'Remarks'),
              ],
            ),
          ),

          // Tab Views
          Expanded(
            child: TabBarView(
              controller: _tabController,
              children: [
                // Tab 1: Overview
                ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    _buildSectionHeader('Requirement & Budget'),
                    _buildDetailBox([
                      _buildRow('Interested In', '2 BHK Luxury Apartment'),
                      _buildRow('Location Preference', 'Kothrud, Pune'),
                      _buildRow('Budget', '₹75,00,000 – ₹85,00,000'),
                      _buildRow('Possession', 'Ready to Move / < 6 months'),
                    ]),
                    const SizedBox(height: 14),
                    _buildSectionHeader('Lead Metadata'),
                    _buildDetailBox([
                      _buildRow('Source', 'WhatsApp Campaign #4'),
                      _buildRow('Created On', 'May 24, 2026 • 10:24 AM'),
                      _buildRow('Assigned To', 'Arjun Mehta (Senior Advisor)'),
                      _buildRow(
                          'Current Stage', 'Qualified (Ready for Site Visit)'),
                    ]),
                  ],
                ),

                // Tab 2: AI Summary
                ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: const Color(0xFFBFDBFE)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: const [
                          Row(
                            children: [
                              Icon(Icons.auto_awesome_rounded,
                                  color: Color(0xFF0D6EFD), size: 16),
                              SizedBox(width: 6),
                              Text('AI Smart Conversation Summary',
                                  style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF1E40AF))),
                            ],
                          ),
                          SizedBox(height: 8),
                          Text(
                            'Customer is actively looking for a 2 BHK apartment in Kothrud for immediate family relocation. Inquired about floor plans and pricing. Was satisfied with ₹75L pricing quote and requested a site visit for this coming weekend.',
                            style: TextStyle(
                                fontSize: 12.5,
                                height: 1.4,
                                color: Color(0xFF1E3A8A)),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    InkWell(
                      onTap: () => context.push('/leads/ai-score/1'),
                      child: Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color:
                              isDark ? const Color(0xFF131B2E) : Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                              color: isDark
                                  ? const Color(0xFF263352)
                                  : const Color(0xFFE2E8F0)),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.analytics_outlined,
                                color: Color(0xFF0D6EFD), size: 24),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: const [
                                  Text('AI Intent Score: 85/100',
                                      style: TextStyle(
                                          fontSize: 13.5,
                                          fontWeight: FontWeight.w800)),
                                  Text(
                                      'Tap to inspect scoring breakdown and signals',
                                      style: TextStyle(
                                          fontSize: 11.5,
                                          color: Color(0xFF64748B))),
                                ],
                              ),
                            ),
                            const Icon(Icons.arrow_forward_ios_rounded,
                                size: 14, color: Color(0xFF64748B)),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),

                // Tab 3: Activity & Timeline
                ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    _buildTimelineItem(
                        '10:24 AM',
                        'WhatsApp message received',
                        '“Hi, I\'m interested in 2 BHK”',
                        Icons.chat_bubble_outline),
                    _buildTimelineItem(
                        '10:25 AM',
                        'AI auto-replied with pricing',
                        'Shared ₹75L onwards quote',
                        Icons.smart_toy_outlined),
                    _buildTimelineItem(
                        '10:30 AM',
                        'Lead qualified by AI',
                        'Intent Score calculated: 85 (Hot)',
                        Icons.verified_outlined),
                    _buildTimelineItem('11:00 AM', 'Assigned to Arjun Mehta',
                        'Auto-assigned by Dhanode AI', Icons.person_outline),
                  ],
                ),

                // Tab 4: Remarks
                ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: isDark ? const Color(0xFF131B2E) : Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                            color: isDark
                                ? const Color(0xFF263352)
                                : const Color(0xFFE2E8F0)),
                      ),
                      child: Column(
                        children: [
                          const TextField(
                            maxLines: 3,
                            decoration: InputDecoration(
                              hintText: 'Add an internal note or remark...',
                              hintStyle: TextStyle(fontSize: 12),
                              border: InputBorder.none,
                            ),
                          ),
                          Align(
                            alignment: Alignment.bottomRight,
                            child: ElevatedButton(
                              onPressed: () {},
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF0D6EFD),
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 12, vertical: 6),
                                minimumSize: Size.zero,
                              ),
                              child: const Text('Add Note',
                                  style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 11,
                                      fontWeight: FontWeight.bold)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          // Bottom Action Bar
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF131B2E) : Colors.white,
              border: Border(
                  top: BorderSide(
                      color: isDark
                          ? const Color(0xFF263352)
                          : const Color(0xFFE2E8F0))),
            ),
            child: Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => context.push('/leads/assign/1'),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0D6EFD)),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12)),
                    ),
                    child: const Text('Reassign',
                        style: TextStyle(
                            color: Color(0xFF0D6EFD),
                            fontWeight: FontWeight.bold,
                            fontSize: 13)),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton(
                    onPressed: () => context.push('/leads/convert/1'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF10B981),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12)),
                    ),
                    child: const Text('Convert (Won)',
                        style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 13)),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQuickActionBtn(IconData icon, String label,
      {VoidCallback? onTap}) {
    return InkWell(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        decoration: BoxDecoration(
          color: const Color(0xFF0F326A),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: const Color(0xFF1E4C9A)),
        ),
        child: Row(
          children: [
            Icon(icon, color: Colors.white, size: 14),
            const SizedBox(width: 4),
            Text(label,
                style: const TextStyle(
                    color: Colors.white,
                    fontSize: 11,
                    fontWeight: FontWeight.bold)),
          ],
        ),
      ),
    );
  }

  Widget _buildSectionHeader(String title) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Text(title,
          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
    );
  }

  Widget _buildDetailBox(List<Widget> rows) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(children: rows),
    );
  }

  Widget _buildRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label,
              style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          Text(value,
              style:
                  const TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }

  Widget _buildTimelineItem(
      String time, String title, String desc, IconData icon) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: const BoxDecoration(
                color: Color(0xFFDBEAFE), shape: BoxShape.circle),
            child: Icon(icon, size: 16, color: const Color(0xFF0D6EFD)),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(title,
                        style: const TextStyle(
                            fontSize: 12.5, fontWeight: FontWeight.bold)),
                    Text(time,
                        style: const TextStyle(
                            fontSize: 10.5, color: Color(0xFF94A3B8))),
                  ],
                ),
                Text(desc,
                    style: const TextStyle(
                        fontSize: 11.5, color: Color(0xFF64748B))),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
