import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/providers/live_header_metrics_provider.dart';

class OwnerDashboardScreen extends ConsumerStatefulWidget {
  const OwnerDashboardScreen({super.key});

  @override
  ConsumerState<OwnerDashboardScreen> createState() =>
      _OwnerDashboardScreenState();
}

class _OwnerDashboardScreenState extends ConsumerState<OwnerDashboardScreen> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() async {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
      final role = (ref.read(authProvider).user?.role ?? '').toLowerCase();
      final tenant = ref.read(tenantProvider);
      if (role.contains('manager') &&
          tenant.activeBranch == null &&
          tenant.availableBranches.isNotEmpty) {
        await ref
            .read(tenantProvider.notifier)
            .selectBranch(tenant.availableBranches.first);
      }
      final id = ref.read(tenantProvider).activeBusiness?.id;
      if (id != null) {
        ref.read(liveHeaderMetricsProvider.notifier).refresh(id);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final user = ref.watch(authProvider).user;
    final isBranchManager =
        (user?.role ?? '').toLowerCase().contains('manager');
    final tenantState = ref.watch(tenantProvider);
    final displayName = (user?.name?.trim().isNotEmpty ?? false)
        ? user!.name!.trim()
        : 'Manager';
    final firstName = displayName.split(RegExp(r'\s+')).first;
    final metrics = ref.watch(liveHeaderMetricsProvider);
    final activeId = tenantState.activeBusiness?.id;
    if (activeId != null &&
        metrics.businessId != activeId &&
        !metrics.loading) {
      Future.microtask(
          () => ref.read(liveHeaderMetricsProvider.notifier).refresh(activeId));
    }

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      floatingActionButton: FloatingActionButton(
        onPressed: () => context.push('/ai-studio'),
        backgroundColor: const Color(0xFF0D6EFD),
        elevation: 4,
        child: const Icon(Icons.auto_awesome, color: Colors.white, size: 24),
      ),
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
              child: Column(
                children: [
                  // Top Brand Row
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 32),
                      Row(
                        children: [
                          Stack(
                            clipBehavior: Clip.none,
                            children: [
                              IconButton(
                                icon: const Icon(
                                    Icons.notifications_none_rounded,
                                    color: Colors.white,
                                    size: 24),
                                onPressed: () => context.push('/notifications'),
                              ),
                              Positioned(
                                top: 8,
                                right: 8,
                                child: Container(
                                  padding: const EdgeInsets.all(3),
                                  decoration: const BoxDecoration(
                                    color: Color(0xFF0D6EFD),
                                    shape: BoxShape.circle,
                                  ),
                                  child: Text(
                                    '${metrics.unreadNotifications}',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontSize: 9,
                                        fontWeight: FontWeight.bold),
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(width: 4),
                          InkWell(
                            onTap: () => context.push('/more'),
                            child: const CircleAvatar(
                              radius: 17,
                              backgroundColor: Color(0xFFDBEAFE),
                              child: Icon(Icons.person,
                                  color: Color(0xFF0D6EFD), size: 20),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),

                  Row(children: [
                    Expanded(
                        child: DhanodeHeaderDropdown<String>(
                      value: tenantState.availableBusinesses.any(
                              (b) => b.id == tenantState.activeBusiness?.id)
                          ? tenantState.activeBusiness?.id
                          : null,
                      icon: Icons.business_rounded,
                      hint: 'Select business',
                      items: tenantState.availableBusinesses
                          .map((b) => DropdownMenuItem<String>(
                              value: b.id,
                              child: Text(b.name,
                                  overflow: TextOverflow.ellipsis)))
                          .toList(),
                      onChanged: (id) async {
                        if (id == null) return;
                        final b = tenantState.availableBusinesses
                            .where((item) => item.id == id)
                            .firstOrNull;
                        if (b != null) {
                          await ref
                              .read(tenantProvider.notifier)
                              .selectBusiness(b);
                        }
                      },
                    )),
                    const SizedBox(width: 8),
                    Expanded(
                        child: DhanodeHeaderDropdown<String>(
                      value: tenantState.availableBranches
                              .any((b) => b.id == tenantState.activeBranch?.id)
                          ? tenantState.activeBranch?.id
                          : null,
                      icon: Icons.account_tree_outlined,
                      hint: isBranchManager ? 'Select branch' : 'All branches',
                      items: [
                        if (!isBranchManager)
                          const DropdownMenuItem<String>(
                              value: null, child: Text('All branches')),
                        ...tenantState.availableBranches
                            .where((b) => b.isActive)
                            .map((b) => DropdownMenuItem<String>(
                                value: b.id,
                                child: Text(b.name,
                                    overflow: TextOverflow.ellipsis)))
                      ],
                      onChanged: (id) async {
                        if (id == null) {
                          if (!isBranchManager) {
                            await ref
                                .read(tenantProvider.notifier)
                                .clearBranchSelection();
                          }
                        } else {
                          final b = tenantState.availableBranches
                              .where((item) => item.id == id)
                              .firstOrNull;
                          if (b != null) {
                            await ref
                                .read(tenantProvider.notifier)
                                .selectBranch(b);
                          }
                        }
                      },
                    )),
                  ]),
                  const SizedBox(height: 14),
                  // Greeting Row + Credits Pill
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'Good morning, $firstName',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 19,
                          fontWeight: FontWeight.w800,
                          letterSpacing: -0.4,
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 6),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0D6EFD),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(Icons.monetization_on,
                                color: Colors.white, size: 15),
                            const SizedBox(width: 5),
                            Text(
                              '${metrics.credits} credits',
                              style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),

            // Main Body Content
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // 4 Stat Cards
                  Row(
                    children: [
                      _buildMetricCard(
                        title: 'Total Leads',
                        value: '1,247',
                        trend: '↑ 14.3%',
                        subtitle: 'vs last 7 days',
                        icon: Icons.people_outline_rounded,
                        iconColor: const Color(0xFF0D6EFD),
                        isDark: isDark,
                      ),
                      const SizedBox(width: 8),
                      _buildMetricCard(
                        title: 'Hot Leads',
                        value: '186',
                        trend: '↑ 18.7%',
                        subtitle: 'vs last 7 days',
                        icon: Icons.local_fire_department_rounded,
                        iconColor: const Color(0xFFEF4444),
                        isDark: isDark,
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      _buildMetricCard(
                        title: 'Conversion',
                        value: '23.6%',
                        trend: '↑ 2.4%',
                        subtitle: 'vs last 7 days',
                        icon: Icons.track_changes_rounded,
                        iconColor: const Color(0xFF10B981),
                        isDark: isDark,
                      ),
                      const SizedBox(width: 8),
                      _buildMetricCard(
                        title: 'AI Chats',
                        value: '3,245',
                        trend: '↑ 28.1%',
                        subtitle: 'vs last 7 days',
                        icon: Icons.chat_bubble_outline_rounded,
                        iconColor: const Color(0xFF8B5CF6),
                        isDark: isDark,
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Lead Trend (Last 7 Days) Chart Card
                  Container(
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
                            const Text(
                              'Lead Trend (Last 7 Days)',
                              style: TextStyle(
                                  fontSize: 15,
                                  fontWeight: FontWeight.w800,
                                  color: Color(0xFF0F172A)),
                            ),
                            InkWell(
                              onTap: () => context.push('/leads/dashboard'),
                              child: const Text(
                                'View Report',
                                style: TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w700,
                                    color: Color(0xFF0D6EFD)),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        // Custom Chart Drawing
                        SizedBox(
                          height: 120,
                          width: double.infinity,
                          child: CustomPaint(
                            painter: _TrendChartPainter(),
                          ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: const [
                            Text('May 10',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF94A3B8))),
                            Text('May 11',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF94A3B8))),
                            Text('May 12',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF94A3B8))),
                            Text('May 13',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF94A3B8))),
                            Text('May 14',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF94A3B8))),
                            Text('May 15',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF94A3B8))),
                            Text('May 16',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF94A3B8))),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Pipeline Summary & Today's Actions
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Pipeline Summary
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.all(14),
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
                              const Text('Pipeline Summary',
                                  style: TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w800)),
                              const SizedBox(height: 12),
                              Center(
                                child: Stack(
                                  alignment: Alignment.center,
                                  children: [
                                    SizedBox(
                                      width: 86,
                                      height: 86,
                                      child: CircularProgressIndicator(
                                        value: 0.85,
                                        strokeWidth: 9,
                                        backgroundColor:
                                            const Color(0xFF3B82F6),
                                        valueColor:
                                            const AlwaysStoppedAnimation<Color>(
                                                Color(0xFFF59E0B)),
                                      ),
                                    ),
                                    Column(
                                      mainAxisSize: MainAxisSize.min,
                                      children: const [
                                        Text('1,247',
                                            style: TextStyle(
                                                fontSize: 14,
                                                fontWeight: FontWeight.w800)),
                                        Text('Total',
                                            style: TextStyle(
                                                fontSize: 9.5,
                                                color: Color(0xFF64748B))),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 12),
                              _buildDonutLegend('Hot', '186 (14.9%)',
                                  const Color(0xFFEF4444)),
                              _buildDonutLegend('Warm', '542 (43.5%)',
                                  const Color(0xFFF59E0B)),
                              _buildDonutLegend('Cold', '519 (41.6%)',
                                  const Color(0xFF3B82F6)),
                              const SizedBox(height: 8),
                              Center(
                                child: InkWell(
                                  onTap: () => context.go('/leads'),
                                  child: const Text('View Pipeline',
                                      style: TextStyle(
                                          fontSize: 11.5,
                                          color: Color(0xFF0D6EFD),
                                          fontWeight: FontWeight.w700)),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),

                      // Today's Actions
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.all(14),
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
                              const Text("Today's Actions",
                                  style: TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w800)),
                              const SizedBox(height: 8),
                              _buildActionItem(
                                  'Call Ankit Sharma',
                                  'Acme Corp',
                                  '10:30 AM',
                                  Icons.phone,
                                  const Color(0xFF10B981)),
                              _buildActionItem(
                                  'Demo with Priya',
                                  'TechNova',
                                  '11:30 AM',
                                  Icons.calendar_today,
                                  const Color(0xFF0D6EFD)),
                              _buildActionItem(
                                  'Follow up with Meera',
                                  'Brightway Ltd',
                                  '02:00 PM',
                                  Icons.chat_bubble_outline,
                                  const Color(0xFF8B5CF6)),
                              _buildActionItem(
                                  'Send Proposal',
                                  'Global Retail',
                                  '04:30 PM',
                                  Icons.mail_outline,
                                  const Color(0xFFF59E0B)),
                              const SizedBox(height: 8),
                              Center(
                                child: InkWell(
                                  onTap: () => context.go('/whatsapp'),
                                  child: const Text('View All',
                                      style: TextStyle(
                                          fontSize: 11.5,
                                          color: Color(0xFF0D6EFD),
                                          fontWeight: FontWeight.w700)),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Top Employees Leaderboard
                  Container(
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
                            const Text('Top Employees',
                                style: TextStyle(
                                    fontSize: 15, fontWeight: FontWeight.w800)),
                            InkWell(
                              onTap: () => context.push('/employees'),
                              child: const Text('View Leaderboard',
                                  style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF0D6EFD))),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        _buildLeaderboardRow('1', 'Arjun Mehta', '28 deals',
                            '32.4%', '312', const Color(0xFFF59E0B)),
                        const Divider(height: 16, color: Color(0xFFF1F5F9)),
                        _buildLeaderboardRow('2', 'Sneha Iyer', '24 deals',
                            '27.6%', '278', const Color(0xFF94A3B8)),
                        const Divider(height: 16, color: Color(0xFFF1F5F9)),
                        _buildLeaderboardRow('3', 'Rohit Verma', '21 deals',
                            '24.1%', '241', const Color(0xFFD97706)),
                      ],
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

  Widget _buildMetricCard({
    required String title,
    required String value,
    required String trend,
    required String subtitle,
    required IconData icon,
    required Color iconColor,
    required bool isDark,
  }) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF131B2E) : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
              color:
                  isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: iconColor, size: 20),
            const SizedBox(height: 6),
            Text(title,
                style:
                    const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
            const SizedBox(height: 2),
            Text(value,
                style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF0F172A))),
            const SizedBox(height: 2),
            Row(
              children: [
                Text(trend,
                    style: const TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF10B981))),
                const SizedBox(width: 4),
                Text(subtitle,
                    style:
                        const TextStyle(fontSize: 9, color: Color(0xFF94A3B8))),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDonutLegend(String label, String value, Color color) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        children: [
          Icon(Icons.circle, color: color, size: 7),
          const SizedBox(width: 5),
          Text(label,
              style: const TextStyle(fontSize: 10.5, color: Color(0xFF475569))),
          const Spacer(),
          Text(value,
              style:
                  const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700)),
        ],
      ),
    );
  }

  Widget _buildActionItem(
      String title, String subtitle, String time, IconData icon, Color color) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          CircleAvatar(
            radius: 12,
            backgroundColor: color.withOpacity(0.12),
            child: Icon(icon, color: color, size: 12),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title,
                    style: const TextStyle(
                        fontSize: 11, fontWeight: FontWeight.w700),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis),
                Text(subtitle,
                    style: const TextStyle(
                        fontSize: 9.5, color: Color(0xFF64748B)),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis),
              ],
            ),
          ),
          Text(time,
              style: const TextStyle(
                  fontSize: 9.5,
                  color: Color(0xFF0D6EFD),
                  fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }

  Widget _buildLeaderboardRow(String rank, String name, String deals,
      String conv, String leads, Color rankColor) {
    return Row(
      children: [
        CircleAvatar(
          radius: 11,
          backgroundColor: rankColor,
          child: Text(rank,
              style: const TextStyle(
                  color: Colors.white,
                  fontSize: 10.5,
                  fontWeight: FontWeight.bold)),
        ),
        const SizedBox(width: 8),
        const CircleAvatar(
          radius: 14,
          backgroundColor: Color(0xFFDBEAFE),
          child: Icon(Icons.person, color: Color(0xFF0D6EFD), size: 16),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(name,
                  style: const TextStyle(
                      fontWeight: FontWeight.w700, fontSize: 12.5)),
              Text(deals,
                  style:
                      const TextStyle(fontSize: 10, color: Color(0xFF64748B))),
            ],
          ),
        ),
        Column(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            const Text('Conversion',
                style: TextStyle(fontSize: 9, color: Color(0xFF64748B))),
            Text(conv,
                style: const TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF10B981))),
          ],
        ),
        const SizedBox(width: 14),
        Column(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            const Text('Leads',
                style: TextStyle(fontSize: 9, color: Color(0xFF64748B))),
            Text(leads,
                style: const TextStyle(
                    fontSize: 11.5, fontWeight: FontWeight.w700)),
          ],
        ),
      ],
    );
  }
}

class _TrendChartPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final points = [
      Offset(0, size.height * 0.7),
      Offset(size.width * 0.16, size.height * 0.55),
      Offset(size.width * 0.33, size.height * 0.15),
      Offset(size.width * 0.50, size.height * 0.45),
      Offset(size.width * 0.66, size.height * 0.50),
      Offset(size.width * 0.83, size.height * 0.35),
      Offset(size.width, size.height * 0.10),
    ];

    final path = Path()..moveTo(points[0].dx, points[0].dy);
    for (int i = 1; i < points.length; i++) {
      path.lineTo(points[i].dx, points[i].dy);
    }

    final fillPath = Path.from(path)
      ..lineTo(size.width, size.height)
      ..lineTo(0, size.height)
      ..close();

    final fillPaint = Paint()
      ..shader = LinearGradient(
        colors: [
          const Color(0xFF0D6EFD).withOpacity(0.2),
          const Color(0xFF0D6EFD).withOpacity(0.0)
        ],
        begin: Alignment.topCenter,
        end: Alignment.bottomCenter,
      ).createShader(Rect.fromLTWH(0, 0, size.width, size.height));

    canvas.drawPath(fillPath, fillPaint);

    final linePaint = Paint()
      ..color = const Color(0xFF0D6EFD)
      ..strokeWidth = 2.5
      ..style = PaintingStyle.stroke;

    canvas.drawPath(path, linePaint);

    final dotPaint = Paint()..color = const Color(0xFF0D6EFD);
    final innerDotPaint = Paint()..color = Colors.white;

    for (final p in points) {
      canvas.drawCircle(p, 4.5, dotPaint);
      canvas.drawCircle(p, 2, innerDotPaint);
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
