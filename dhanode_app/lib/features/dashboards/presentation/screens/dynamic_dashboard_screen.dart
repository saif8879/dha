import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/providers/live_header_metrics_provider.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../data/dashboard_repository.dart';

class DynamicDashboardScreen extends ConsumerStatefulWidget {
  const DynamicDashboardScreen({super.key});
  @override
  ConsumerState<DynamicDashboardScreen> createState() =>
      _DynamicDashboardScreenState();
}

class _DynamicDashboardScreenState
    extends ConsumerState<DynamicDashboardScreen> {
  final _repo = DashboardRepository();
  Map<String, dynamic> _data = {};
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    Future.microtask(_initialize);
  }

  Future<void> _initialize() async {
    await ref.read(authProvider.notifier).refreshProfile();
    await ref.read(tenantProvider.notifier).fetchBusinesses();
    final tenant = ref.read(tenantProvider);
    if (tenant.activeBusiness == null) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = tenant.error ??
              'No active business is assigned to this account. Ask the owner to activate your membership.';
        });
      }
      return;
    }
    await _load();
  }

  Future<void> _load() async {
    final user = ref.read(authProvider).user,
        business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error =
              'No active business is assigned to this account. Ask the owner to activate your membership.';
        });
      }
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final role = (user?.role ?? '').toLowerCase();
      final branchManager = role.contains('manager');
      final employee = !branchManager &&
          !['owner', 'admin', 'business_owner', 'business_admin']
              .any(role.contains);
      final data = await _repo.load(
          businessId: business.id,
          branchId: ref.read(tenantProvider).activeBranch?.id,
          branchManager: branchManager,
          employee: employee);
      await ref.read(liveHeaderMetricsProvider.notifier).refresh(business.id);
      if (mounted) {
        setState(() {
          _data = data;
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = error.toString();
        });
      }
    }
  }

  Map<String, dynamic> get metrics =>
      Map<String, dynamic>.from(_data['metrics'] as Map? ?? {});
  Map<String, dynamic> get pipeline =>
      Map<String, dynamic>.from(_data['pipeline'] as Map? ?? {});
  Map<String, dynamic> get salesAnalytics =>
      Map<String, dynamic>.from(_data['sales_analytics'] as Map? ?? {});
  Map<String, dynamic> get whatsappAnalytics =>
      Map<String, dynamic>.from(_data['whatsapp_analytics'] as Map? ?? {});
  Map<String, dynamic> get revenue =>
      Map<String, dynamic>.from(_data['revenue'] as Map? ?? {});
  Map<String, dynamic> get teamAttendance =>
      Map<String, dynamic>.from(_data['team_attendance'] as Map? ?? {});
  Map<String, dynamic> get generationSummary =>
      Map<String, dynamic>.from(_data['generation_summary'] as Map? ?? {});
  Map<String, dynamic> get scope =>
      Map<String, dynamic>.from(_data['scope'] as Map? ?? {});
  bool get employeeScope => scope['employee_scope'] == true;
  List<Map<String, dynamic>> list(String key) => (_data[key] as List? ?? [])
      .map((e) => Map<String, dynamic>.from(e as Map))
      .toList();
  String when(dynamic value) {
    final d = DateTime.tryParse('$value');
    return d == null ? '' : DateFormat('hh:mm a').format(d.toLocal());
  }

  num number(dynamic value) {
    if (value is num) return value;
    return num.tryParse(value?.toString() ?? '') ?? 0;
  }

  String money(dynamic minor) => NumberFormat.compactCurrency(
          locale: 'en_IN', symbol: '₹', decimalDigits: 1)
      .format(number(minor) / 100);

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider),
        user = ref.watch(authProvider).user,
        header = ref.watch(liveHeaderMetricsProvider);
    return Scaffold(
        backgroundColor: const Color(0xFFF7F9FC),
        body: RefreshIndicator(
            onRefresh: _load,
            child: CustomScrollView(slivers: [
              SliverToBoxAdapter(
                  child: Container(
                      decoration: const BoxDecoration(
                          gradient: LinearGradient(
                              colors: [Color(0xFF041633), Color(0xFF0A2B5E)])),
                      padding: EdgeInsets.fromLTRB(
                          16, MediaQuery.paddingOf(context).top + 8, 16, 16),
                      child: Column(children: [
                        Row(children: [
                          const DhanodeHeaderLogo(
                              isLightOnDark: true, iconSize: 30),
                          const Spacer(),
                          Text('${header.credits} credits',
                              style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.bold)),
                          IconButton(
                              onPressed: () => context.push('/notifications'),
                              icon: Stack(clipBehavior: Clip.none, children: [
                                const Icon(Icons.notifications_none,
                                    color: Colors.white),
                                if (header.unreadNotifications > 0)
                                  Positioned(
                                      right: -5,
                                      top: -5,
                                      child: CircleAvatar(
                                          radius: 8,
                                          backgroundColor: Colors.red,
                                          child: Text(
                                              '${header.unreadNotifications}',
                                              style: const TextStyle(
                                                  fontSize: 8,
                                                  color: Colors.white))))
                              ]))
                        ]),
                        const SizedBox(height: 10),
                        Align(
                            alignment: Alignment.centerLeft,
                            child: Text(
                                'Hello, ${(user?.name ?? 'User').split(' ').first}',
                                style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 22,
                                    fontWeight: FontWeight.w900))),
                        Align(
                            alignment: Alignment.centerLeft,
                            child: Text(
                                employeeScope
                                    ? 'Your assigned work overview'
                                    : 'Live business performance overview',
                                style: const TextStyle(
                                    color: Colors.white70, fontSize: 12))),
                        const SizedBox(height: 12),
                        Row(children: [
                          Expanded(child: _scopeDropdown(tenant, true)),
                          const SizedBox(width: 8),
                          Expanded(child: _scopeDropdown(tenant, false))
                        ]),
                      ]))),
              if (_loading)
                const SliverFillRemaining(
                    child: Center(child: CircularProgressIndicator()))
              else if (_error != null)
                SliverFillRemaining(
                    child: Center(
                        child: Padding(
                            padding: const EdgeInsets.all(24),
                            child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(Icons.business_center_outlined,
                                      size: 48, color: Color(0xFF64748B)),
                                  const SizedBox(height: 12),
                                  Text(_error!,
                                      textAlign: TextAlign.center,
                                      style: const TextStyle(
                                          color: Color(0xFF475569))),
                                  const SizedBox(height: 12),
                                  FilledButton.icon(
                                      onPressed: _initialize,
                                      icon: const Icon(Icons.refresh),
                                      label: const Text('Retry dashboard'))
                                ]))))
              else
                SliverPadding(
                    padding: const EdgeInsets.all(14),
                    sliver: SliverList.list(children: [
                      GridView.count(
                          shrinkWrap: true,
                          physics: const NeverScrollableScrollPhysics(),
                          crossAxisCount: 2,
                          childAspectRatio: 1.65,
                          crossAxisSpacing: 8,
                          mainAxisSpacing: 8,
                          children: [
                            _metric(
                                employeeScope ? 'Employee Panel' : 'Business Panel',
                                employeeScope
                                    ? (scope['branch_limited'] == true
                                        ? '${(scope['assigned_branch_ids'] as List? ?? const []).length} Branch'
                                        : 'Role')
                                    : 'Admin',
                                Icons.verified_user_outlined,
                                const Color(0xFF4F46E5)),
                            if (user?.hasPermission('leads.view') ?? false)
                              _metric(
                                  employeeScope ? 'My Leads' : 'Total Leads',
                                  '${metrics['total_leads'] ?? 0}',
                                  Icons.groups_outlined,
                                  Colors.blue,
                                  route: '/leads'),
                            if (user?.hasPermission('leads.view') ?? false)
                              _metric(
                                  employeeScope ? 'Follow-ups Due' : 'Hot Leads',
                                  '${metrics[employeeScope ? 'followups_due' : 'hot_leads'] ?? 0}',
                                  employeeScope
                                      ? Icons.notifications_active_outlined
                                      : Icons.local_fire_department,
                                  employeeScope ? Colors.orange : Colors.red,
                                  route: '/leads/dashboard'),
                            if (user?.hasPermission('leads.view') ?? false)
                              _metric(
                                  employeeScope ? 'Converted' : 'Conversion',
                                  employeeScope
                                      ? '${metrics['converted_leads'] ?? 0}'
                                      : '${metrics['conversion_rate'] ?? 0}%',
                                  Icons.track_changes,
                                  Colors.green,
                                  route: '/leads/dashboard'),
                            if (user?.hasPermission('whatsapp.view') ?? false)
                              _metric(
                                  employeeScope
                                      ? 'My Conversations'
                                      : 'Conversations',
                                  '${metrics['ai_chats'] ?? 0}',
                                  Icons.forum_outlined,
                                  Colors.purple,
                                  route: '/whatsapp/inbox'),
                            if (user?.hasPermission('customers.view') ?? false)
                              _metric(
                                  'Customers',
                                  '${metrics['total_customers'] ?? 0}',
                                  Icons.people_alt_outlined,
                                  const Color(0xFF0E7490),
                                  route: '/customers'),
                            if (user?.hasPermission('whatsapp.view') ?? false)
                              _metric(
                                  'AI Replies Today',
                                  '${metrics['ai_replies_today'] ?? 0}',
                                  Icons.smart_toy_outlined,
                                  const Color(0xFF7C3AED),
                                  route: '/whatsapp/inbox'),
                            if (user?.hasPermission('billing.view') ?? false)
                              _metric(
                                  'Revenue',
                                  money(metrics['revenue_minor'] ?? 0),
                                  Icons.currency_rupee,
                                  const Color(0xFF059669),
                                  route: '/billing/wallet'),
                            if (user?.hasPermission('images.view') ?? false)
                              _metric(
                                  'Upcoming Creatives',
                                  '${generationSummary['upcoming'] ?? 0}',
                                  Icons.auto_awesome_motion_outlined,
                                  const Color(0xFFEA580C),
                                  route: '/ai-studio/image-generator'),
                          ]),
                      const SizedBox(height: 12),
                      _section('Today at a Glance', _todayOverview()),
                      if (!employeeScope &&
                          teamAttendance['visible'] == true) ...[
                        const SizedBox(height: 12),
                        _section('Employee Attendance Today', _attendance()),
                      ],
                      if (user?.hasPermission('whatsapp.view') ?? false) ...[
                        const SizedBox(height: 12),
                        _section('WhatsApp Reply Analytics - 7 Days',
                            _whatsappTrend()),
                      ],
                      if (user?.hasPermission('leads.view') ?? false) ...[
                        const SizedBox(height: 12),
                        _section(
                            employeeScope
                                ? 'My Lead Trend - Last 7 Days'
                                : 'Lead Trend - Last 7 Days',
                            _trend()),
                        const SizedBox(height: 12),
                        _section('Sales Analytics - Last 7 Days',
                            _salesAnalytics()),
                        const SizedBox(height: 12),
                        _section(
                            'Pipeline Summary',
                            Column(
                                children: ['hot', 'warm', 'cold', 'unscored']
                                    .map((key) {
                              final total =
                                      number(metrics['total_leads']).toDouble(),
                                  count = number(pipeline[key]).toDouble();
                              return Padding(
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 5),
                                  child: Row(children: [
                                    SizedBox(
                                        width: 70,
                                        child: Text(key[0].toUpperCase() +
                                            key.substring(1))),
                                    Expanded(
                                        child: LinearProgressIndicator(
                                            value:
                                                total == 0 ? 0 : count / total,
                                            minHeight: 8,
                                            borderRadius:
                                                BorderRadius.circular(8))),
                                    const SizedBox(width: 8),
                                    Text('${count.toInt()}')
                                  ]));
                            }).toList())),
                        const SizedBox(height: 12),
                        _section('Lead Sources', _distribution('lead_sources')),
                        const SizedBox(height: 12),
                        _section(
                            employeeScope
                                ? "Today's Follow-ups"
                                : "Today's Actions",
                            _actions()),
                      ],
                      if (user?.hasPermission('images.view') ?? false) ...[
                        const SizedBox(height: 12),
                        _section(
                            'Image Generation Schedule', _scheduledImages()),
                      ],
                      if (!employeeScope &&
                          (user?.hasPermission('employees.view') ?? false)) ...[
                        const SizedBox(height: 12),
                        _section('Top Employees', _leaders()),
                      ],
                      if (user?.hasPermission('leads.view') ?? false) ...[
                        const SizedBox(height: 12),
                        _section(
                            employeeScope ? 'My Recent Leads' : 'Recent Leads',
                            _recent()),
                      ],
                      const SizedBox(height: 12),
                      _section('Quick Links', _quickLinks()),
                      const SizedBox(height: 80),
                    ])),
            ])),
        floatingActionButton: user?.hasAnyPermission([
                  'ai_training.view',
                  'images.view',
                  'videos.view',
                  'content.view'
                ]) ??
                false
            ? FloatingActionButton(
                onPressed: () => context.push('/ai-studio'),
                child: const Icon(Icons.auto_awesome))
            : null);
  }

  Widget _scopeDropdown(TenantState tenant, bool business) =>
      DhanodeHeaderDropdown<String>(
          value: business ? tenant.activeBusiness?.id : tenant.activeBranch?.id,
          icon: business ? Icons.business : Icons.account_tree_outlined,
          hint: business ? 'Business' : 'All branches',
          items: business
              ? tenant.availableBusinesses
                  .map((b) => DropdownMenuItem(
                      value: b.id,
                      child: Text(b.name, overflow: TextOverflow.ellipsis)))
                  .toList()
              : [
                  const DropdownMenuItem<String>(
                      value: null, child: Text('All branches')),
                  ...tenant.availableBranches.where((b) => b.isActive).map(
                      (b) => DropdownMenuItem(
                          value: b.id,
                          child: Text(b.name, overflow: TextOverflow.ellipsis)))
                ],
          onChanged: (id) async {
            if (business) {
              final b = tenant.availableBusinesses
                  .where((x) => x.id == id)
                  .firstOrNull;
              if (b != null) {
                await ref.read(tenantProvider.notifier).selectBusiness(b);
              }
            } else if (id == null) {
              await ref.read(tenantProvider.notifier).clearBranchSelection();
            } else {
              final b =
                  tenant.availableBranches.where((x) => x.id == id).firstOrNull;
              if (b != null) {
                await ref.read(tenantProvider.notifier).selectBranch(b);
              }
            }
            await _load();
          });
  Widget _metric(String title, String value, IconData icon, Color color,
          {String? route}) =>
      Card(
          clipBehavior: Clip.antiAlias,
          child: InkWell(
              onTap: route == null ? null : () => context.push(route),
              child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Row(children: [
                    CircleAvatar(
                        backgroundColor: color.withValues(alpha: .12),
                        child: Icon(icon, color: color)),
                    const SizedBox(width: 10),
                    Expanded(
                        child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                          Text(value,
                              style: TextStyle(
                                  fontSize: 20,
                                  fontWeight: FontWeight.w900,
                                  color: color)),
                          Text(title,
                              style: const TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B)))
                        ]))
                  ]))));
  Widget _section(String title, Widget child) => Card(
      child: Padding(
          padding: const EdgeInsets.all(14),
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(title,
                style:
                    const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
            const Divider(),
            child
          ])));
  Widget _trend() {
    final values = list('lead_trend');
    final max = values.fold<num>(
        1, (m, e) => number(e['count']) > m ? number(e['count']) : m);
    return SizedBox(
        height: 125,
        child: Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: values
                .map((e) => Expanded(
                        child: Column(
                            mainAxisAlignment: MainAxisAlignment.end,
                            children: [
                          Text('${e['count']}',
                              style: const TextStyle(fontSize: 10)),
                          Container(
                              height: 75 * (number(e['count']) / max),
                              margin: const EdgeInsets.symmetric(horizontal: 4),
                              decoration: BoxDecoration(
                                  color: Colors.blue,
                                  borderRadius: BorderRadius.circular(5))),
                          const SizedBox(height: 4),
                          Text('${e['label']}',
                              style: const TextStyle(fontSize: 9))
                        ])))
                .toList()));
  }

  Widget _salesAnalytics() {
    final values = (salesAnalytics['trend'] as List? ?? const [])
        .whereType<Map>()
        .map((item) => Map<String, dynamic>.from(item))
        .toList();
    if (values.isEmpty) {
      return const Padding(
          padding: EdgeInsets.all(12),
          child: Text('No sales activity is available yet.'));
    }
    final maxValue = values.fold<num>(1, (current, item) {
      final largest = number(item['leads']) > number(item['won'])
          ? number(item['leads'])
          : number(item['won']);
      return largest > current ? largest : current;
    });
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Row(children: [
        Expanded(
            child: _salesSummary(
                'Won leads',
                number(salesAnalytics['total_won']).toInt().toString(),
                Icons.emoji_events_outlined,
                const Color(0xFF07855C))),
        const SizedBox(width: 8),
        Expanded(
            child: _salesSummary(
                'Conversion',
                '${number(salesAnalytics['conversion_rate'])}%',
                Icons.trending_up,
                const Color(0xFF0E7490))),
      ]),
      const SizedBox(height: 16),
      SizedBox(
          height: 116,
          child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: values
                  .map((item) => Expanded(
                          child: Column(
                              mainAxisAlignment: MainAxisAlignment.end,
                              children: [
                            SizedBox(
                                height: 82,
                                child: Row(
                                    mainAxisAlignment: MainAxisAlignment.center,
                                    crossAxisAlignment: CrossAxisAlignment.end,
                                    children: [
                                      Container(
                                          width: 11,
                                          height: 72 *
                                              (number(item['leads']) /
                                                  maxValue),
                                          decoration: BoxDecoration(
                                              color: const Color(0xFFBCEBD9),
                                              borderRadius:
                                                  BorderRadius.circular(4))),
                                      const SizedBox(width: 3),
                                      Container(
                                          width: 11,
                                          height: 72 *
                                              (number(item['won']) / maxValue),
                                          decoration: BoxDecoration(
                                              color: const Color(0xFF087A75),
                                              borderRadius:
                                                  BorderRadius.circular(4))),
                                    ])),
                            Text((item['label'] ?? '').toString(),
                                style: const TextStyle(
                                    fontSize: 9, color: Color(0xFF64748B)))
                          ])))
                  .toList())),
      const SizedBox(height: 10),
      const Row(mainAxisAlignment: MainAxisAlignment.center, children: [
        _ChartLegend(color: Color(0xFFBCEBD9), label: 'New leads'),
        SizedBox(width: 16),
        _ChartLegend(color: Color(0xFF087A75), label: 'Won'),
      ])
    ]);
  }

  Widget _salesSummary(
          String label, String value, IconData icon, Color color) =>
      Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
              color: color.withValues(alpha: .08),
              borderRadius: BorderRadius.circular(12)),
          child: Row(children: [
            Icon(icon, color: color, size: 22),
            const SizedBox(width: 8),
            Expanded(
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                  Text(value,
                      style: TextStyle(
                          color: color,
                          fontSize: 17,
                          fontWeight: FontWeight.w900)),
                  Text(label,
                      style: const TextStyle(
                          color: Color(0xFF64748B), fontSize: 10))
                ]))
          ]));

  Widget _todayOverview() {
    final user = ref.read(authProvider).user;
    final items = <(String, String, IconData, Color, String)>[
      if (user?.hasPermission('whatsapp.view') ?? false)
        (
          'Inbound',
          '${whatsappAnalytics['inbound_today'] ?? 0}',
          Icons.call_received,
          const Color(0xFF2563EB),
          '/whatsapp/inbox'
        ),
      if (user?.hasPermission('whatsapp.view') ?? false)
        (
          'AI replies',
          '${whatsappAnalytics['ai_replies_today'] ?? 0}',
          Icons.smart_toy_outlined,
          const Color(0xFF7C3AED),
          '/whatsapp/inbox'
        ),
      if (user?.hasPermission('whatsapp.view') ?? false)
        (
          'Human replies',
          '${whatsappAnalytics['human_replies_today'] ?? 0}',
          Icons.support_agent,
          const Color(0xFF0E7490),
          '/whatsapp/inbox'
        ),
      if (user?.hasPermission('billing.view') ?? false)
        (
          'Revenue',
          money(revenue['today_minor'] ?? 0),
          Icons.currency_rupee,
          const Color(0xFF059669),
          '/billing/wallet'
        ),
    ];
    if (items.isEmpty) {
      return const Padding(
          padding: EdgeInsets.all(12),
          child: Text('No role-specific activity is available yet.'));
    }
    return GridView.builder(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        itemCount: items.length,
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            childAspectRatio: 2.35,
            crossAxisSpacing: 8,
            mainAxisSpacing: 8),
        itemBuilder: (context, index) {
          final item = items[index];
          return InkWell(
              borderRadius: BorderRadius.circular(12),
              onTap: () => context.push(item.$5),
              child: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                      color: item.$4.withValues(alpha: .08),
                      borderRadius: BorderRadius.circular(12)),
                  child: Row(children: [
                    Icon(item.$3, color: item.$4, size: 21),
                    const SizedBox(width: 8),
                    Expanded(
                        child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                          Text(item.$2,
                              style: TextStyle(
                                  color: item.$4,
                                  fontWeight: FontWeight.w900,
                                  fontSize: 16)),
                          Text(item.$1,
                              style: const TextStyle(
                                  color: Color(0xFF64748B), fontSize: 10))
                        ]))
                  ])));
        });
  }

  Widget _attendance() {
    final total = number(teamAttendance['total']).toInt();
    final logged = number(teamAttendance['logged_in_today']).toInt();
    final absent = number(teamAttendance['not_logged_in_today']).toInt();
    final online = number(teamAttendance['online_now']).toInt();
    final members = (teamAttendance['members'] as List? ?? const [])
        .whereType<Map>()
        .map((item) => Map<String, dynamic>.from(item))
        .toList();
    return Column(children: [
      Row(children: [
        Expanded(child: _attendanceStat('Logged in', logged, Colors.green)),
        const SizedBox(width: 7),
        Expanded(child: _attendanceStat('Not logged', absent, Colors.orange)),
        const SizedBox(width: 7),
        Expanded(child: _attendanceStat('Online now', online, Colors.blue)),
      ]),
      const SizedBox(height: 12),
      ClipRRect(
          borderRadius: BorderRadius.circular(8),
          child: LinearProgressIndicator(
              value: total == 0 ? 0 : logged / total,
              minHeight: 9,
              backgroundColor: const Color(0xFFFFEDD5),
              color: const Color(0xFF16A34A))),
      const SizedBox(height: 8),
      Align(
          alignment: Alignment.centerLeft,
          child: Text('$logged of $total employees logged in today',
              style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)))),
      if (members.isNotEmpty) const Divider(height: 22),
      ...members.map((member) {
        final loggedIn = member['logged_in_today'] == true;
        final isOnline = member['online_now'] == true;
        return ListTile(
            dense: true,
            contentPadding: EdgeInsets.zero,
            leading: Stack(clipBehavior: Clip.none, children: [
              CircleAvatar(
                  radius: 18,
                  child: Text('${member['name'] ?? 'E'}'
                      .substring(0, 1)
                      .toUpperCase())),
              Positioned(
                  right: -1,
                  bottom: -1,
                  child: CircleAvatar(
                      radius: 5,
                      backgroundColor:
                          isOnline ? Colors.green : const Color(0xFFCBD5E1)))
            ]),
            title: Text('${member['name'] ?? 'Employee'}'),
            subtitle: Text('${member['role'] ?? 'Team member'}'),
            trailing: Text(loggedIn ? 'Logged in' : 'Not logged',
                style: TextStyle(
                    color: loggedIn ? Colors.green : Colors.orange,
                    fontSize: 11,
                    fontWeight: FontWeight.w700)),
            onTap: () => context.push('/employees'));
      })
    ]);
  }

  Widget _attendanceStat(String label, int value, Color color) => Container(
      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
      decoration: BoxDecoration(
          color: color.withValues(alpha: .08),
          borderRadius: BorderRadius.circular(12)),
      child: Column(children: [
        Text('$value',
            style: TextStyle(
                color: color, fontSize: 18, fontWeight: FontWeight.w900)),
        Text(label,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 9, color: Color(0xFF64748B)))
      ]));

  Widget _whatsappTrend() {
    final values = (whatsappAnalytics['trend'] as List? ?? const [])
        .whereType<Map>()
        .map((item) => Map<String, dynamic>.from(item))
        .toList();
    final maxValue = values.fold<num>(1, (current, item) {
      final value = [item['inbound'], item['ai_replies'], item['human_replies']]
          .map(number)
          .fold<num>(0, (a, b) => a > b ? a : b);
      return value > current ? value : current;
    });
    return Column(children: [
      Row(children: [
        Expanded(
            child: _salesSummary(
                'AI share',
                '${number(whatsappAnalytics['ai_reply_share'])}%',
                Icons.auto_awesome,
                const Color(0xFF7C3AED))),
        const SizedBox(width: 8),
        Expanded(
            child: _salesSummary(
                'Open chats',
                '${whatsappAnalytics['open_conversations'] ?? 0}',
                Icons.mark_chat_unread_outlined,
                const Color(0xFF0E7490))),
      ]),
      const SizedBox(height: 14),
      SizedBox(
          height: 120,
          child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: values.map((item) {
                Widget bar(dynamic value, Color color) => Container(
                    width: 7,
                    height: 78 * (number(value) / maxValue),
                    decoration: BoxDecoration(
                        color: color, borderRadius: BorderRadius.circular(4)));
                return Expanded(
                    child: Column(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                      SizedBox(
                          height: 82,
                          child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                bar(item['inbound'], const Color(0xFF60A5FA)),
                                const SizedBox(width: 2),
                                bar(item['ai_replies'],
                                    const Color(0xFF8B5CF6)),
                                const SizedBox(width: 2),
                                bar(item['human_replies'],
                                    const Color(0xFF14B8A6)),
                              ])),
                      Text('${item['label'] ?? ''}',
                          style: const TextStyle(
                              fontSize: 8, color: Color(0xFF64748B)))
                    ]));
              }).toList())),
      const SizedBox(height: 8),
      const Wrap(
          spacing: 12,
          runSpacing: 5,
          alignment: WrapAlignment.center,
          children: [
            _ChartLegend(color: Color(0xFF60A5FA), label: 'Inbound'),
            _ChartLegend(color: Color(0xFF8B5CF6), label: 'AI replies'),
            _ChartLegend(color: Color(0xFF14B8A6), label: 'Human replies'),
          ])
    ]);
  }

  Widget _distribution(String key) {
    final values = list(key);
    final total =
        values.fold<num>(0, (sum, item) => sum + number(item['total']));
    if (values.isEmpty) return const Text('No data available yet.');
    return Column(
        children: values.map((item) {
      final count = number(item['total']).toDouble();
      return Padding(
          padding: const EdgeInsets.symmetric(vertical: 5),
          child: Row(children: [
            Expanded(flex: 3, child: Text('${item['label'] ?? 'Unknown'}')),
            Expanded(
                flex: 4,
                child: LinearProgressIndicator(
                    value: total == 0 ? 0 : count / total,
                    minHeight: 8,
                    borderRadius: BorderRadius.circular(8))),
            const SizedBox(width: 8),
            SizedBox(
                width: 30,
                child: Text('${count.toInt()}', textAlign: TextAlign.end))
          ]));
    }).toList());
  }

  Widget _scheduledImages() {
    final items = list('scheduled_images');
    if (items.isEmpty) {
      return const Text('No scheduled image generations yet.');
    }
    Color statusColor(String status) => switch (status.toLowerCase()) {
          'completed' => Colors.green,
          'failed' => Colors.red,
          'processing' || 'queued' => Colors.blue,
          'cancelled' => Colors.grey,
          _ => Colors.orange,
        };
    return Column(children: [
      Row(children: [
        Expanded(
            child: _attendanceStat('Upcoming',
                number(generationSummary['upcoming']).toInt(), Colors.orange)),
        const SizedBox(width: 7),
        Expanded(
            child: _attendanceStat('Processing',
                number(generationSummary['processing']).toInt(), Colors.blue)),
        const SizedBox(width: 7),
        Expanded(
            child: _attendanceStat(
                'Done today',
                number(generationSummary['completed_today']).toInt(),
                Colors.green)),
      ]),
      const Divider(height: 24),
      ...items.map((item) {
        final status = '${item['status'] ?? 'pending'}';
        final date = DateTime.tryParse('${item['scheduled_at'] ?? ''}');
        return ListTile(
            dense: true,
            contentPadding: EdgeInsets.zero,
            leading: CircleAvatar(
                backgroundColor: statusColor(status).withValues(alpha: .12),
                child: Icon(Icons.image_outlined, color: statusColor(status))),
            title: Text(date == null
                ? 'Scheduled image'
                : DateFormat('dd MMM, hh:mm a').format(date.toLocal())),
            subtitle: Text('${item['prompt'] ?? 'Automatic business creative'}',
                maxLines: 1, overflow: TextOverflow.ellipsis),
            trailing: Text(status.toUpperCase(),
                style: TextStyle(
                    color: statusColor(status),
                    fontSize: 9,
                    fontWeight: FontWeight.w800)),
            onTap: () => context.push(item['result_asset_id'] != null
                ? '/ai-studio/generated-images'
                : '/ai-studio/image-generator'));
      })
    ]);
  }

  Widget _quickLinks() {
    final user = ref.read(authProvider).user;
    return Wrap(spacing: 8, runSpacing: 8, children: [
      if (user?.hasPermission('leads.view') ?? false)
        _quickLink('Leads', Icons.groups_outlined, '/leads'),
      if (user?.hasPermission('whatsapp.view') ?? false)
        _quickLink('Inbox', Icons.forum_outlined, '/whatsapp/inbox'),
      if (user?.hasPermission('customers.view') ?? false)
        _quickLink('Customers', Icons.people_alt_outlined, '/customers'),
      if (!employeeScope && (user?.hasPermission('employees.view') ?? false))
        _quickLink('Employees', Icons.badge_outlined, '/employees'),
      if (user?.hasAnyPermission([
            'ai_training.view',
            'images.view',
            'videos.view',
            'content.view'
          ]) ??
          false)
        _quickLink('AI Studio', Icons.auto_awesome, '/ai-studio'),
      if (user?.hasPermission('images.view') ?? false)
        _quickLink('Image Schedule', Icons.calendar_month_outlined,
            '/ai-studio/image-generator'),
    ]);
  }

  Widget _quickLink(String label, IconData icon, String route) => ActionChip(
      avatar: Icon(icon, size: 17, color: const Color(0xFF0A66E8)),
      label: Text(label),
      onPressed: () => context.push(route));

  Widget _actions() {
    final items = list('today_actions');
    return items.isEmpty
        ? const Padding(
            padding: EdgeInsets.all(12),
            child: Text('No actions scheduled for today.'))
        : Column(
            children: items
                .map((e) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading:
                        const CircleAvatar(child: Icon(Icons.alarm, size: 18)),
                    title: Text(
                        '${e['type'] ?? 'Follow-up'} · ${e['first_name'] ?? ''} ${e['last_name'] ?? ''}'),
                    subtitle: Text('${e['company_name'] ?? e['notes'] ?? ''}'),
                    trailing: Text(when(e['scheduled_at'])),
                    onTap: () => context.push('/leads/detail/${e['lead_id']}')))
                .toList());
  }

  Widget _leaders() {
    final items = list('top_employees');
    return items.isEmpty
        ? const Text('No assignment performance data yet.')
        : Column(
            children: items.asMap().entries.map((entry) {
            final e = entry.value;
            return ListTile(
                contentPadding: EdgeInsets.zero,
                leading: CircleAvatar(child: Text('${entry.key + 1}')),
                title: Text('${e['name']}'),
                subtitle: Text(
                    '${e['converted']} conversions from ${e['leads']} leads'),
                trailing: Text('${e['conversion_rate']}%'));
          }).toList());
  }

  Widget _recent() {
    final items = list('recent_leads');
    return items.isEmpty
        ? const Text('No leads yet.')
        : Column(
            children: items
                .map((e) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading:
                        const CircleAvatar(child: Icon(Icons.person_outline)),
                    title: Text(
                        '${e['first_name'] ?? ''} ${e['last_name'] ?? ''}'
                            .trim()),
                    subtitle: Text(
                        '${e['company_name'] ?? e['ai_temperature'] ?? 'New lead'}'),
                    trailing: Text('${number(e['ai_score']).round()}'),
                    onTap: () =>
                        context.push('/leads/detail/${e['public_id']}')))
                .toList());
  }
}

class _ChartLegend extends StatelessWidget {
  const _ChartLegend({required this.color, required this.label});

  final Color color;
  final String label;

  @override
  Widget build(BuildContext context) =>
      Row(mainAxisSize: MainAxisSize.min, children: [
        Container(
            width: 10,
            height: 10,
            decoration: BoxDecoration(
                color: color, borderRadius: BorderRadius.circular(3))),
        const SizedBox(width: 5),
        Text(label,
            style: const TextStyle(fontSize: 10, color: Color(0xFF64748B)))
      ]);
}
