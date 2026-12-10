import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/tenant/tenant_notifier.dart';

// ==========================================
// Screen 115: Branch Manager Dashboard Screen (Set_6 Image 10)
// ==========================================
class BranchManagerDashboardScreen extends ConsumerStatefulWidget {
  const BranchManagerDashboardScreen({super.key});

  @override
  ConsumerState<BranchManagerDashboardScreen> createState() => _BranchManagerDashboardScreenState();
}

class _BranchManagerDashboardScreenState extends ConsumerState<BranchManagerDashboardScreen> {
  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final tenantState = ref.watch(tenantProvider);
    final activeBizName = tenantState.activeBusiness?.name ?? 'Acme Solutions';

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      floatingActionButton: FloatingActionButton(
        onPressed: () => context.push('/leads/new'),
        backgroundColor: const Color(0xFF0D6EFD),
        elevation: 4,
        child: const Icon(Icons.person_add_rounded, color: Colors.white, size: 24),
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
                      const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 30),
                      Row(
                        children: [
                          Stack(
                            clipBehavior: Clip.none,
                            children: [
                              IconButton(
                                icon: const Icon(Icons.notifications_none_rounded, color: Colors.white, size: 24),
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
                                  child: const Text(
                                    '3',
                                    style: TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.bold),
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(width: 4),
                          const CircleAvatar(
                            radius: 16,
                            backgroundColor: Color(0xFFDBEAFE),
                            child: Icon(Icons.person, color: Color(0xFF0D6EFD), size: 18),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),

                  // Branch Selector Pill
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0F326A),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFF1E4C9A)),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(6),
                          decoration: BoxDecoration(
                            color: const Color(0xFF0D6EFD),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: const Icon(Icons.location_city_rounded, color: Colors.white, size: 16),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            '$activeBizName • Pune – Kothrud Branch',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        const Icon(Icons.keyboard_arrow_down, color: Colors.white70, size: 20),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Greeting Row + Branch Operations badge
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'Hello, Manager Rajesh',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 18,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: const Color(0xFF10B981).withOpacity(0.2),
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(color: const Color(0xFF10B981)),
                        ),
                        child: const Text(
                          'Branch Live',
                          style: TextStyle(color: Color(0xFF10B981), fontSize: 11, fontWeight: FontWeight.bold),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),

            // Dashboard Content
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // 4 Stat Cards
                  Row(
                    children: [
                      _buildStatCard('Branch Leads', '428', '↑ 12.5%', Icons.people_alt_outlined, const Color(0xFF0D6EFD), isDark),
                      const SizedBox(width: 8),
                      _buildStatCard('Active Reps', '14 / 16', 'Available', Icons.support_agent_rounded, const Color(0xFF10B981), isDark),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      _buildStatCard('Conversion', '26.8%', '↑ 3.1%', Icons.track_changes_rounded, const Color(0xFF8B5CF6), isDark),
                      const SizedBox(width: 8),
                      _buildStatCard('Revenue', '₹18.4L', '↑ 16.4%', Icons.currency_rupee_rounded, const Color(0xFFF59E0B), isDark),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Monthly Target Progress
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: const [
                            Text('Monthly Target Progress', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                            Text('73.6%', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF10B981))),
                          ],
                        ),
                        const SizedBox(height: 8),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(6),
                          child: const LinearProgressIndicator(
                            value: 0.736,
                            minHeight: 9,
                            backgroundColor: Color(0xFFE2E8F0),
                            valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF10B981)),
                          ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: const [
                            Text('Achieved: ₹18,40,000', style: TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                            Text('Target: ₹25,00,000', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold)),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Unassigned Leads Queue
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Row(
                              children: const [
                                Text('Unassigned Queue', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                                SizedBox(width: 8),
                                CircleAvatar(
                                  radius: 9,
                                  backgroundColor: Color(0xFFEF4444),
                                  child: Text('3', style: TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold)),
                                ),
                              ],
                            ),
                            InkWell(
                              onTap: () => context.push('/leads/auto-assign-rules'),
                              child: const Text('Auto-Route All', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF0D6EFD))),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        _buildQueueItem(context, 'Rajesh Khanna', '₹45,000', 'Meta Ads', '5m ago'),
                        const Divider(height: 16),
                        _buildQueueItem(context, 'Dr. Ananya Roy', '₹1,20,000', 'Website Form', '18m ago'),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Team Live Status
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('Team Live Status', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                            InkWell(
                              onTap: () => context.push('/employees'),
                              child: const Text('View All', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF0D6EFD))),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        _buildTeamRow('Arjun Mehta', 'Available', const Color(0xFF10B981), '18 leads', '3 deals today', 'AM', const Color(0xFF0D6EFD)),
                        const Divider(height: 16),
                        _buildTeamRow('Priya Sharma', 'Available', const Color(0xFF10B981), '24 leads', '2 deals today', 'PS', const Color(0xFF8B5CF6)),
                        const Divider(height: 16),
                        _buildTeamRow('Amit Verma', 'Busy', const Color(0xFFF59E0B), '29 leads', '1 deal today', 'AV', const Color(0xFFF59E0B)),
                        const Divider(height: 16),
                        _buildTeamRow('Vikram Singh', 'Offline', const Color(0xFFEF4444), '12 leads', '0 deals today', 'VS', const Color(0xFFEF4444)),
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

  Widget _buildStatCard(String title, String val, String sub, IconData icon, Color color, bool isDark) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF131B2E) : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: color, size: 20),
            const SizedBox(height: 6),
            Text(title, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            const SizedBox(height: 2),
            Text(val, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
            const SizedBox(height: 2),
            Text(sub, style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.bold, color: color)),
          ],
        ),
      ),
    );
  }

  Widget _buildQueueItem(BuildContext context, String name, String value, String source, String time) {
    return Row(
      children: [
        CircleAvatar(
          radius: 16,
          backgroundColor: const Color(0xFF0D6EFD).withOpacity(0.12),
          child: Text(name.substring(0, 1), style: const TextStyle(color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold)),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(name, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
              Text('$value • $source • $time', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            ],
          ),
        ),
        ElevatedButton(
          onPressed: () => context.push('/leads/assign/1'),
          style: ElevatedButton.styleFrom(
            backgroundColor: const Color(0xFF0D6EFD),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            minimumSize: Size.zero,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          ),
          child: const Text('Assign', style: TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.bold)),
        ),
      ],
    );
  }

  Widget _buildTeamRow(String name, String status, Color statusColor, String leads, String deals, String initials, Color avatarColor) {
    return Row(
      children: [
        CircleAvatar(
          radius: 16,
          backgroundColor: avatarColor,
          child: Text(initials, style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold)),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(name, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                  const SizedBox(width: 6),
                  Container(
                    width: 6,
                    height: 6,
                    decoration: BoxDecoration(color: statusColor, shape: BoxShape.circle),
                  ),
                  const SizedBox(width: 4),
                  Text(status, style: TextStyle(color: statusColor, fontSize: 10.5, fontWeight: FontWeight.w600)),
                ],
              ),
              Text('$leads • $deals', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            ],
          ),
        ),
      ],
    );
  }
}
