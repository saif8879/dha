import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/widgets/dhanode_logo.dart';

// ==============================================================================
// SCREEN 028 (Set 6 - Image 1): Team Availability Screen
// ==============================================================================
class TeamAvailabilityScreen extends StatefulWidget {
  const TeamAvailabilityScreen({super.key});

  @override
  State<TeamAvailabilityScreen> createState() => _TeamAvailabilityScreenState();
}

class _TeamAvailabilityScreenState extends State<TeamAvailabilityScreen> {
  bool _acceptingLeads = true;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: Padding(
          padding: const EdgeInsets.only(left: 16),
          child: Image.asset(
            'assets/images/dhanode_logo.png',
            width: 28,
            height: 28,
            fit: BoxFit.contain,
            errorBuilder: (_, __, ___) => const Icon(Icons.flash_on, color: Color(0xFF0D6EFD)),
          ),
        ),
        title: const Text('Team Availability', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(color: Colors.white.withOpacity(0.1), borderRadius: BorderRadius.circular(12)),
            child: const Row(
              children: [
                Icon(Icons.tune_rounded, color: Colors.white, size: 16),
                SizedBox(width: 4),
                Text('Sales ▾', style: TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700)),
              ],
            ),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          child: Column(
            children: [
              // Dark Header Branch & Date Strip
              Container(
                width: double.infinity,
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
                color: const Color(0xFF0A1B39),
                child: Row(
                  children: [
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.08),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: Colors.white.withOpacity(0.15)),
                        ),
                        child: const Row(
                          children: [
                            Icon(Icons.domain_rounded, color: Color(0xFF60A5FA), size: 16),
                            SizedBox(width: 8),
                            Text('Acme Solutions • Pune-Kothrud', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 13)),
                            SizedBox(width: 4),
                            Icon(Icons.keyboard_arrow_down_rounded, color: Colors.white70),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(color: Colors.white.withOpacity(0.08), borderRadius: BorderRadius.circular(12)),
                      child: const Icon(Icons.calendar_today_rounded, color: Colors.white, size: 18),
                    ),
                  ],
                ),
              ),

              // Date Selector Row
              Container(
                padding: const EdgeInsets.all(16),
                color: Colors.white,
                child: Row(
                  children: [
                    _buildDatePill('Today\nMon', '24', isSelected: true),
                    const SizedBox(width: 12),
                    _buildDatePill('Tue', '25', isSelected: false),
                    const SizedBox(width: 12),
                    _buildDatePill('Wed', '26', isSelected: false),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // 4 Stat Badges Row
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Row(
                  children: [
                    Expanded(child: _buildAvailabilityStat('12', 'Available', Icons.people_outline_rounded, const Color(0xFF22C55E))),
                    const SizedBox(width: 8),
                    Expanded(child: _buildAvailabilityStat('3', 'Busy', Icons.access_time_rounded, const Color(0xFFEA580C))),
                    const SizedBox(width: 8),
                    Expanded(child: _buildAvailabilityStat('2', 'Offline', Icons.do_not_disturb_on_outlined, const Color(0xFF64748B))),
                    const SizedBox(width: 8),
                    Expanded(child: _buildAvailabilityStat('1', 'On Leave', Icons.flight_takeoff_rounded, const Color(0xFF0D6EFD))),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Accepting New Leads Toggle Box
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    children: [
                      const Text('Accepting new leads', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                      const SizedBox(width: 6),
                      const Icon(Icons.info_outline_rounded, color: Color(0xFF94A3B8), size: 16),
                      const Spacer(),
                      Switch(
                        value: _acceptingLeads,
                        activeColor: const Color(0xFF22C55E),
                        onChanged: (v) => setState(() => _acceptingLeads = v),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 16),

              // Team Members Availability List
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Column(
                  children: [
                    _buildMemberRow('Rohan Deshmukh', 'Sales Executive', '9:00 AM – 6:00 PM', '8', '12:30 PM', 'Available', const Color(0xFF22C55E)),
                    _buildMemberRow('Neha Patil', 'Sales Executive', '9:00 AM – 6:00 PM', '12', '04:00 PM', 'Busy', const Color(0xFFEA580C)),
                    _buildMemberRow('Aditya Kulkarni', 'Sales Executive', '9:00 AM – 6:00 PM', '0', '—', 'Offline', const Color(0xFF64748B)),
                    _buildMemberRow('Pooja Singh', 'Sales Executive', 'On Leave', '0', 'Tue, 9:00 AM', 'On Leave', const Color(0xFF0D6EFD)),
                    _buildMemberRow('Sagar Joshi', 'Sales Executive', '9:00 AM – 6:00 PM', '5', '11:00 AM', 'Available', const Color(0xFF22C55E)),
                    _buildMemberRow('Priya Mehta', 'Support Executive', '9:00 AM – 6:00 PM', '6', '01:30 PM', 'Available', const Color(0xFF22C55E)),
                    _buildMemberRow('Mayur Kale', 'Support Executive', '9:00 AM – 6:00 PM', '10', '03:00 PM', 'Busy', const Color(0xFFEA580C)),
                  ],
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildDatePill(String day, String date, {required bool isSelected}) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
      decoration: BoxDecoration(
        color: isSelected ? const Color(0xFF0D6EFD) : const Color(0xFFF1F5F9),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        children: [
          Text(day, textAlign: TextAlign.center, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: isSelected ? Colors.white70 : const Color(0xFF64748B))),
          const SizedBox(height: 2),
          Text(date, style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: isSelected ? Colors.white : const Color(0xFF0F172A))),
        ],
      ),
    );
  }

  Widget _buildAvailabilityStat(String count, String label, IconData icon, Color color) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(color: color.withOpacity(0.12), shape: BoxShape.circle),
            child: Icon(icon, color: color, size: 18),
          ),
          const SizedBox(height: 8),
          Text(count, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
          const SizedBox(height: 2),
          Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }

  Widget _buildMemberRow(String name, String role, String shift, String leads, String nextFree, String status, Color statusColor) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        children: [
          Stack(
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: const Color(0xFF0D6EFD),
                child: Text(name.substring(0, 1), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
              ),
              Positioned(
                right: 0,
                bottom: 0,
                child: Container(
                  width: 10,
                  height: 10,
                  decoration: BoxDecoration(color: statusColor, shape: BoxShape.circle, border: Border.all(color: Colors.white, width: 2)),
                ),
              ),
            ],
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(name, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                Text(role, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                Text(shift, style: const TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text('Active Leads: $leads', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
              Text('Next Free: $nextFree', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: statusColor)),
              const SizedBox(height: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withOpacity(0.12),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    CircleAvatar(radius: 3, backgroundColor: statusColor),
                    const SizedBox(width: 4),
                    Text(status, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: statusColor)),
                    const Icon(Icons.arrow_drop_down, size: 14, color: Color(0xFF64748B)),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 029 (Set 6 - Image 2): Employee Performance Screen
// ==============================================================================
class EmployeePerformanceScreen extends StatelessWidget {
  const EmployeePerformanceScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(icon: const Icon(Icons.arrow_back, color: Colors.white), onPressed: () => context.pop()),
        title: const Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text('Employee Performance', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
            Text('Page 27', style: TextStyle(color: Color(0xFF94A3B8), fontSize: 11)),
          ],
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 16),
            child: Image.asset(
              'assets/images/dhanode_logo.png',
              width: 28,
              height: 28,
              fit: BoxFit.contain,
              errorBuilder: (_, __, ___) => const Icon(Icons.flash_on, color: Colors.white),
            ),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          child: Column(
            children: [
              // Top Dropdowns Banner
              Container(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
                color: const Color(0xFF0A1B39),
                child: Row(
                  children: [
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.08),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: Colors.white.withOpacity(0.15)),
                        ),
                        child: const Row(
                          children: [
                            Icon(Icons.domain_rounded, color: Color(0xFF60A5FA), size: 16),
                            SizedBox(width: 8),
                            Text('Main Branch', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 13)),
                            Spacer(),
                            Icon(Icons.keyboard_arrow_down_rounded, color: Colors.white70),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.08),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: Colors.white.withOpacity(0.15)),
                        ),
                        child: const Row(
                          children: [
                            Icon(Icons.calendar_today_rounded, color: Color(0xFF60A5FA), size: 16),
                            SizedBox(width: 8),
                            Text('Last 30 Days', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 13)),
                            Spacer(),
                            Icon(Icons.keyboard_arrow_down_rounded, color: Colors.white70),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Overall Performance Score Summary Card
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    children: [
                      // Score Ring Dial
                      SizedBox(
                        width: 90,
                        height: 90,
                        child: Stack(
                          alignment: Alignment.center,
                          children: [
                            const CircularProgressIndicator(
                              value: 0.84,
                              strokeWidth: 9,
                              valueColor: AlwaysStoppedAnimation(Color(0xFF0D6EFD)),
                              backgroundColor: Color(0xFFE2E8F0),
                            ),
                            Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Text('84', style: TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
                                const Text('/100', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))),
                              ],
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Overall Performance Score', style: TextStyle(fontSize: 12, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
                            const SizedBox(height: 2),
                            const Text('84 /100', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
                            const SizedBox(height: 2),
                            const Text('Great Performance!', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF22C55E))),
                            const SizedBox(height: 2),
                            const Text("You're doing better than 78% of the team.", style: TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
                          ],
                        ),
                      ),
                      Column(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            decoration: BoxDecoration(color: const Color(0xFFDCFCE7), borderRadius: BorderRadius.circular(12)),
                            child: const Text('↑ 12%', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Color(0xFF16A34A))),
                          ),
                          const SizedBox(height: 6),
                          const Text('vs. Previous 30 Days', style: TextStyle(fontSize: 9, color: Color(0xFF94A3B8))),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 20),

              // Employee Leaderboard Title
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 20),
                child: Row(
                  children: [
                    Text('Employee Leaderboard', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                    SizedBox(width: 6),
                    Icon(Icons.info_outline_rounded, color: Color(0xFF94A3B8), size: 16),
                  ],
                ),
              ),
              const SizedBox(height: 12),

              // Leaderboard Items List
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Column(
                  children: [
                    _buildLeaderboardCard('🥇', 'Rahul Sharma', '92/100', '↑ 15%', '152', '128', '38', '29.7%', '18m', '4.7', isUp: true),
                    _buildLeaderboardCard('🥈', 'Priya Mehta', '87/100', '↑ 8%', '138', '112', '31', '27.7%', '21m', '4.5', isUp: true),
                    _buildLeaderboardCard('🥉', 'Amit Verma', '81/100', '↑ 5%', '126', '96', '25', '26.0%', '24m', '4.3', isUp: true),
                    _buildLeaderboardCard('4', 'Sneha Iyer', '76/100', '↓ 3%', '112', '78', '18', '23.1%', '28m', '4.1', isUp: false),
                    _buildLeaderboardCard('5', 'Vikram Singh', '68/100', '↓ 7%', '98', '62', '12', '19.4%', '34m', '3.8', isUp: false),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Action Buttons Row
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Row(
                  children: [
                    Expanded(
                      child: SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: () {},
                          icon: const Icon(Icons.description_outlined, color: Colors.white, size: 18),
                          label: const Text('View Full Report', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF0D6EFD),
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: SizedBox(
                        height: 50,
                        child: OutlinedButton.icon(
                          onPressed: () {},
                          icon: const Icon(Icons.file_download_outlined, color: Color(0xFF0D6EFD), size: 18),
                          label: const Text('Export', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFF0D6EFD),
                            side: const BorderSide(color: Color(0xFF0D6EFD)),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildLeaderboardCard(
    String rank,
    String name,
    String score,
    String trend,
    String leads,
    String contacted,
    String converted,
    String rate,
    String respTime,
    String rating, {
    required bool isUp,
  }) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Row(
            children: [
              Text(rank, style: const TextStyle(fontSize: 18)),
              const SizedBox(width: 10),
              CircleAvatar(
                radius: 20,
                backgroundColor: const Color(0xFF0D6EFD),
                child: Text(name.substring(0, 1), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(name, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(score, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
                  Text(trend, style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: isUp ? const Color(0xFF16A34A) : const Color(0xFFEF4444))),
                ],
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1, color: Color(0xFFF1F5F9)),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              _buildSubStat('Leads', leads),
              _buildSubStat('Contacted', contacted),
              _buildSubStat('Converted', converted),
              _buildSubStat('Conv. Rate', rate, color: const Color(0xFF16A34A)),
              _buildSubStat('Avg. Resp.', respTime),
              _buildSubStat('Rating', '⭐ $rating'),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildSubStat(String label, String value, {Color? color}) {
    return Column(
      children: [
        Text(label, style: const TextStyle(fontSize: 9, color: Color(0xFF94A3B8), fontWeight: FontWeight.w600)),
        const SizedBox(height: 2),
        Text(value, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: color ?? const Color(0xFF0F172A))),
      ],
    );
  }
}

// ==============================================================================
// SCREEN 030 (Set 6 - Image 3): Assignment Preview Screen
// ==============================================================================
class AssignmentPreviewScreen extends StatelessWidget {
  const AssignmentPreviewScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(icon: const Icon(Icons.arrow_back, color: Colors.white), onPressed: () => context.pop()),
        title: const Text('Assignment Preview', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 18)),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 16),
            child: Image.asset(
              'assets/images/dhanode_logo.png',
              width: 28,
              height: 28,
              fit: BoxFit.contain,
              errorBuilder: (_, __, ___) => const Icon(Icons.flash_on, color: Colors.white),
            ),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Lead Summary Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Row(
                      children: [
                        Icon(Icons.person_outline_rounded, color: Color(0xFF0D6EFD), size: 20),
                        SizedBox(width: 8),
                        Text('Lead Summary', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        const CircleAvatar(
                          radius: 24,
                          backgroundColor: Color(0xFFEFF6FF),
                          child: Text('HP', style: TextStyle(color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold, fontSize: 16)),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  const Text('Harshad Patil', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                  const SizedBox(width: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(color: const Color(0xFFFEF2F2), borderRadius: BorderRadius.circular(10), border: Border.all(color: const Color(0xFFFCA5A5))),
                                    child: const Text('🔥 Hot 85/100', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFFEF4444))),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 4),
                              const Row(
                                children: [
                                  Icon(Icons.chat_outlined, size: 13, color: Color(0xFF22C55E)),
                                  SizedBox(width: 4),
                                  Text('WhatsApp', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                ],
                              ),
                              const SizedBox(height: 2),
                              const Row(
                                children: [
                                  Icon(Icons.home_outlined, size: 13, color: Color(0xFF64748B)),
                                  SizedBox(width: 4),
                                  Text('Interested in property', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // AI Recommended Candidates Title
              const Row(
                children: [
                  Icon(Icons.auto_awesome, color: Color(0xFF0D6EFD), size: 18),
                  SizedBox(width: 8),
                  Text('AI Recommended Candidates', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                ],
              ),
              const SizedBox(height: 12),

              // Candidate 1 (Recommended ✔)
              _buildCandidateCard(
                name: 'Arjun Mehta',
                status: 'Available',
                statusColor: const Color(0xFF22C55E),
                rating: '4.8',
                conversion: '37.5%',
                workload: '18',
                score: '94/100',
                isRecommended: true,
              ),
              const SizedBox(height: 10),

              // Candidate 2
              _buildCandidateCard(
                name: 'Priya Sharma',
                status: 'Busy',
                statusColor: const Color(0xFFEA580C),
                rating: '4.5',
                conversion: '28.2%',
                workload: '28',
                score: '78/100',
                isRecommended: false,
              ),
              const SizedBox(height: 10),

              // Candidate 3
              _buildCandidateCard(
                name: 'Amit Verma',
                status: 'High Workload',
                statusColor: const Color(0xFFEF4444),
                rating: '4.2',
                conversion: '22.1%',
                workload: '42',
                score: '65/100',
                isRecommended: false,
              ),
              const SizedBox(height: 20),

              // Score Breakdown Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  children: [
                    const Row(
                      children: [
                        Icon(Icons.access_time_rounded, color: Color(0xFF0D6EFD), size: 18),
                        SizedBox(width: 8),
                        Text('Score Breakdown', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                      ],
                    ),
                    const SizedBox(height: 12),
                    _buildBreakdownRow(Icons.calendar_today_rounded, 'Availability', '30'),
                    _buildBreakdownRow(Icons.trending_up_rounded, 'Performance', '27'),
                    _buildBreakdownRow(Icons.star_rounded, 'Rating', '19'),
                    _buildBreakdownRow(Icons.person_outline_rounded, 'Workload', '18'),
                    const Divider(height: 16, color: Color(0xFFF1F5F9)),
                    const Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text('Total Score', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
                        Text('94/100', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: Color(0xFF22C55E))),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Action Buttons
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.pop(),
                  icon: const Icon(Icons.send_rounded, color: Colors.white, size: 18),
                  label: const Text('Assign to Arjun', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0D6EFD),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                height: 54,
                child: OutlinedButton.icon(
                  onPressed: () => context.pop(),
                  icon: const Icon(Icons.person_search_rounded, color: Color(0xFF0D6EFD), size: 18),
                  label: const Text('Choose Manually', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF0D6EFD),
                    side: const BorderSide(color: Color(0xFF0D6EFD)),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildCandidateCard({
    required String name,
    required String status,
    required Color statusColor,
    required String rating,
    required String conversion,
    required String workload,
    required String score,
    required bool isRecommended,
  }) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isRecommended ? const Color(0xFFF0FDF4) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: isRecommended ? const Color(0xFF22C55E) : const Color(0xFFE2E8F0), width: isRecommended ? 1.5 : 1),
      ),
      child: Column(
        children: [
          Row(
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: const Color(0xFF0D6EFD),
                child: Text(name.substring(0, 1), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(name, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                    const SizedBox(height: 2),
                    Row(
                      children: [
                        CircleAvatar(radius: 3, backgroundColor: statusColor),
                        const SizedBox(width: 4),
                        Text(status, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: statusColor)),
                      ],
                    ),
                  ],
                ),
              ),
              if (isRecommended) ...[
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(color: const Color(0xFFDCFCE7), borderRadius: BorderRadius.circular(10)),
                  child: const Row(
                    children: [
                      Text('Recommended', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFF16A34A))),
                      SizedBox(width: 4),
                      Icon(Icons.check_circle_rounded, color: Color(0xFF16A34A), size: 14),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
              ],
              Row(
                children: [
                  const Icon(Icons.star_rounded, color: Colors.amber, size: 15),
                  const SizedBox(width: 2),
                  Text(rating, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                ],
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1, color: Color(0xFFF1F5F9)),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _buildCandidateMetric('Conversion', conversion),
              _buildCandidateMetric('Workload', workload),
              _buildCandidateMetric('Score', score, isScore: true),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildCandidateMetric(String label, String value, {bool isScore = false}) {
    return Column(
      children: [
        Text(label, style: const TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
        const SizedBox(height: 2),
        Text(value, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w900, color: isScore ? const Color(0xFF16A34A) : const Color(0xFF0F172A))),
      ],
    );
  }

  Widget _buildBreakdownRow(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Icon(icon, size: 14, color: const Color(0xFF64748B)),
          const SizedBox(width: 8),
          Text(label, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          const Spacer(),
          Text(value, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 031 (Set 6 - Image 4): Auto Assignment Screen
// ==============================================================================
class AutoAssignmentScreen extends StatefulWidget {
  const AutoAssignmentScreen({super.key});

  @override
  State<AutoAssignmentScreen> createState() => _AutoAssignmentScreenState();
}

class _AutoAssignmentScreenState extends State<AutoAssignmentScreen> {
  bool _autoAssign = true;
  bool _considerWorkingHours = true;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(icon: const Icon(Icons.arrow_back, color: Colors.white), onPressed: () => context.pop()),
        title: const Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text('Auto Assignment', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
            Text('Page 28', style: TextStyle(color: Color(0xFF94A3B8), fontSize: 11)),
          ],
        ),
        actions: [
          const CircleAvatar(
            radius: 16,
            backgroundColor: Color(0xFF0D6EFD),
            child: Text('AR', style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold)),
          ),
          const SizedBox(width: 16),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Dark Blue Branch Selector Strip
              Container(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 16),
                color: const Color(0xFF0A1B39),
                child: const Row(
                  children: [
                    Icon(Icons.domain_rounded, color: Color(0xFF60A5FA), size: 16),
                    SizedBox(width: 6),
                    Text('Dhanode Technologies', style: TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w700)),
                    SizedBox(width: 10),
                    Text('|', style: TextStyle(color: Colors.white38)),
                    SizedBox(width: 10),
                    Icon(Icons.location_on_outlined, color: Color(0xFF60A5FA), size: 16),
                    SizedBox(width: 6),
                    Text('Mumbai Branch ▾', style: TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w700)),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Top Auto Assignment Switch Box
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Auto Assignment', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                            const SizedBox(height: 4),
                            const Text('Automatically assign new leads to the best available team members.', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                          ],
                        ),
                      ),
                      Switch(
                        value: _autoAssign,
                        activeColor: const Color(0xFF22C55E),
                        onChanged: (v) => setState(() => _autoAssign = v),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 20),

              // Assignment Rules Section
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Assignment Rules', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                    SizedBox(height: 2),
                    Text('Drag to reorder rules. Assignment is based on priority from top to bottom.', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              const SizedBox(height: 12),

              // Reorderable Rule Cards
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Column(
                  children: [
                    _buildRuleItem('1', 'Availability first', priorityText: 'Highest Priority'),
                    _buildRuleItem('2', 'Performance score weight', valueText: '35%'),
                    _buildRuleItem('3', 'Customer rating', valueText: '25%'),
                    _buildRuleItem('4', 'Current workload', valueText: '25%'),
                    _buildRuleItem('5', 'Round robin fairness', valueText: '15%'),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Eligibility Settings Section
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 20),
                child: Text('Eligibility Settings', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              ),
              const SizedBox(height: 12),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    children: [
                      Row(
                        children: [
                          const Icon(Icons.person_outline_rounded, color: Color(0xFF0D6EFD), size: 18),
                          const SizedBox(width: 10),
                          const Text('Agent must be', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                          const Spacer(),
                          const Text('Online only ▾', style: TextStyle(fontSize: 13, color: Color(0xFF64748B))),
                        ],
                      ),
                      const Divider(height: 24, color: Color(0xFFF1F5F9)),
                      Row(
                        children: [
                          const Icon(Icons.people_outline_rounded, color: Color(0xFF0D6EFD), size: 18),
                          const SizedBox(width: 10),
                          const Text('Max active leads per agent', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                          const Spacer(),
                          const Text('30 ▾', style: TextStyle(fontSize: 13, color: Color(0xFF64748B))),
                        ],
                      ),
                      const Divider(height: 24, color: Color(0xFFF1F5F9)),
                      Row(
                        children: [
                          const Icon(Icons.access_time_rounded, color: Color(0xFF0D6EFD), size: 18),
                          const SizedBox(width: 10),
                          const Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text('Consider working hours only', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                                Text('Leads assigned only during working hours', style: TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
                              ],
                            ),
                          ),
                          Switch(
                            value: _considerWorkingHours,
                            activeColor: const Color(0xFF22C55E),
                            onChanged: (v) => setState(() => _considerWorkingHours = v),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 20),

              // Fallback Section
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 20),
                child: Text('Fallback', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              ),
              const SizedBox(height: 8),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: const Row(
                    children: [
                      Icon(Icons.shield_outlined, color: Color(0xFF0D6EFD)),
                      SizedBox(width: 12),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Fallback Manager', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                          Text('Rohit Sharma', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                        ],
                      ),
                      Spacer(),
                      Icon(Icons.keyboard_arrow_down_rounded, color: Color(0xFF64748B)),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 24),

              // Action Buttons Row
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Row(
                  children: [
                    Expanded(
                      child: SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: () => context.pop(),
                          icon: const Icon(Icons.save_rounded, color: Colors.white, size: 18),
                          label: const Text('Save Rules', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF0D6EFD),
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: SizedBox(
                        height: 50,
                        child: OutlinedButton.icon(
                          onPressed: () => context.push('/leads/assignment-preview'),
                          icon: const Icon(Icons.science_outlined, color: Color(0xFF0D6EFD), size: 18),
                          label: const Text('Test Assignment', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFF0D6EFD),
                            side: const BorderSide(color: Color(0xFF0D6EFD)),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildRuleItem(String num, String title, {String? priorityText, String? valueText}) {
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        children: [
          const Icon(Icons.drag_indicator_rounded, color: Color(0xFF94A3B8), size: 18),
          const SizedBox(width: 8),
          CircleAvatar(
            radius: 11,
            backgroundColor: const Color(0xFF0D6EFD),
            child: Text(num, style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold)),
          ),
          const SizedBox(width: 12),
          Expanded(child: Text(title, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)))),
          if (priorityText != null)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
              decoration: BoxDecoration(color: const Color(0xFFDCFCE7), borderRadius: BorderRadius.circular(10)),
              child: Text(priorityText, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFF16A34A))),
            ),
          if (valueText != null) Text(valueText, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
          const SizedBox(width: 6),
          const Icon(Icons.keyboard_arrow_down_rounded, color: Color(0xFF64748B)),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 032 (Set 6 - Image 5): Branch Manager Dashboard Screen
// ==============================================================================
class BranchManagerDashboardScreen extends StatelessWidget {
  const BranchManagerDashboardScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      body: SafeArea(
        child: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Top Header Banner
              Container(
                width: double.infinity,
                padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
                decoration: const BoxDecoration(color: Color(0xFF0A1B39)),
                child: Column(
                  children: [
                    Row(
                      children: [
                        Image.asset(
                          'assets/images/dhanode_logo.png',
                          width: 32,
                          height: 32,
                          fit: BoxFit.contain,
                          errorBuilder: (_, __, ___) => const Icon(Icons.flash_on, color: Color(0xFF0D6EFD)),
                        ),
                        const SizedBox(width: 8),
                        const Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            DhanodeWordmark(height: 14, color: Colors.white),
                            SizedBox(height: 4),
                            Text('Click. Connect. Continue.', style: TextStyle(color: Color(0xFF94A3B8), fontSize: 10)),
                          ],
                        ),
                        const Spacer(),
                        Stack(
                          children: [
                            IconButton(icon: const Icon(Icons.notifications_none_rounded, color: Colors.white), onPressed: () {}),
                            Positioned(
                              right: 8,
                              top: 8,
                              child: Container(
                                padding: const EdgeInsets.all(4),
                                decoration: const BoxDecoration(color: Color(0xFF0D6EFD), shape: BoxShape.circle),
                                child: const Text('5', style: TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.bold)),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(width: 4),
                        const CircleAvatar(radius: 18, backgroundColor: Color(0xFF0D6EFD), child: Icon(Icons.person, color: Colors.white, size: 20)),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                      decoration: BoxDecoration(
                        color: Colors.white.withOpacity(0.08),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: Colors.white.withOpacity(0.15)),
                      ),
                      child: const Row(
                        children: [
                          Icon(Icons.domain_rounded, color: Color(0xFF60A5FA), size: 18),
                          SizedBox(width: 10),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Text('Acme Solutions • Pune-Kothrud', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 13)),
                                  SizedBox(width: 4),
                                  Icon(Icons.lock_outline_rounded, color: Colors.white70, size: 13),
                                ],
                              ),
                              Text('Branch-only access', style: TextStyle(color: Color(0xFF94A3B8), fontSize: 10)),
                            ],
                          ),
                          Spacer(),
                          Icon(Icons.keyboard_arrow_down_rounded, color: Colors.white70),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Greeting
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Good morning, Riya', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
                    Text("Here's your branch overview", style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // 4 Stat Cards Grid
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Row(
                  children: [
                    Expanded(child: _buildBranchStatCard('Branch Leads', '412', 'Total leads', Icons.people_outline_rounded, const Color(0xFF0D6EFD))),
                    const SizedBox(width: 10),
                    Expanded(child: _buildBranchStatCard('Unassigned', '28', 'Needs attention', Icons.person_off_outlined, const Color(0xFFEA580C))),
                    const SizedBox(width: 10),
                    Expanded(child: _buildBranchStatCard('Follow-ups', '96', 'Pending today', Icons.calendar_today_rounded, const Color(0xFF22C55E))),
                    const SizedBox(width: 10),
                    Expanded(child: _buildBranchStatCard('Conversion', '22.4%', 'This month', Icons.trending_up_rounded, const Color(0xFF0D6EFD))),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // 2 Column Cards Grid
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Column(
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Card 1: Team Availability
                        Expanded(
                          child: Container(
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    const Text('Team Availability', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                    TextButton(onPressed: () => context.push('/team/availability'), child: const Text('View all', style: TextStyle(fontSize: 10, color: Color(0xFF0D6EFD)))),
                                  ],
                                ),
                                const SizedBox(height: 6),
                                _buildMiniMember('Rahul Deshmukh', 'Senior Sales Exec.', 'Available', const Color(0xFF22C55E)),
                                _buildMiniMember('Sneha Patil', 'Sales Executive', 'Available', const Color(0xFF22C55E)),
                                _buildMiniMember('Aman Shaikh', 'Sales Executive', 'Busy', const Color(0xFFEA580C)),
                                _buildMiniMember('Priya Nair', 'Sales Executive', 'On Leave', const Color(0xFFEF4444)),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),

                        // Card 2: Leads by Temperature (Donut)
                        Expanded(
                          child: Container(
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('Leads by Temperature', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                const SizedBox(height: 12),
                                Center(
                                  child: SizedBox(
                                    width: 80,
                                    height: 80,
                                    child: Stack(
                                      alignment: Alignment.center,
                                      children: [
                                        const CircularProgressIndicator(value: 0.43, strokeWidth: 8, valueColor: AlwaysStoppedAnimation(Color(0xFF22C55E)), backgroundColor: Color(0xFFE2E8F0)),
                                        const CircularProgressIndicator(value: 0.34, strokeWidth: 8, valueColor: AlwaysStoppedAnimation(Colors.amber), backgroundColor: Colors.transparent),
                                        Column(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            const Text('412', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
                                            const Text('Total', style: TextStyle(fontSize: 9, color: Color(0xFF64748B))),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                                const SizedBox(height: 10),
                                const Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    _MiniDotLegend(color: Color(0xFF22C55E), label: 'Hot 43%'),
                                    _MiniDotLegend(color: Colors.amber, label: 'Warm 34%'),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),

                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Card 3: Employee Ranking
                        Expanded(
                          child: Container(
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text('Employee Ranking', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                    Text('This Month ▾', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                _buildRankItem('1', 'Rahul Deshmukh', '28.6%', '🏆'),
                                _buildRankItem('2', 'Sneha Patil', '24.1%', '🥈'),
                                _buildRankItem('3', 'Aman Shaikh', '21.3%', '🥉'),
                                _buildRankItem('4', 'Priya Nair', '18.7%', ''),
                                _buildRankItem('5', 'Karan More', '16.2%', ''),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),

                        // Card 4: Assignment Center
                        Expanded(
                          child: Container(
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text('Assignment Center', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                                    Text('28 unassigned', style: TextStyle(fontSize: 9, color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold)),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                _buildAssignCandidate('Vikram Joshi', 'Home Loan', 'Score 85'),
                                _buildAssignCandidate('Neha Kulkarni', 'Business Loan', 'Score 78'),
                                _buildAssignCandidate('Sagar Bhandari', 'Personal Loan', 'Score 72'),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Red Warning Overdue Banner
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFEF2F2),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFFCA5A5)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.edit_calendar_rounded, color: Color(0xFFEF4444), size: 28),
                      const SizedBox(width: 12),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Overdue Follow-ups', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w900, color: Color(0xFF991B1B))),
                            SizedBox(height: 2),
                            Text('15 follow-ups are overdue. Take action now.', style: TextStyle(fontSize: 11, color: Color(0xFF7F1D1D))),
                          ],
                        ),
                      ),
                      ElevatedButton(
                        onPressed: () {},
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFFFEE2E2),
                          foregroundColor: const Color(0xFF991B1B),
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                        ),
                        child: const Text('View Overdue', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildBranchStatCard(String title, String value, String subtext, IconData icon, Color iconColor) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: iconColor, size: 18),
          const SizedBox(height: 6),
          Text(title, style: const TextStyle(fontSize: 10, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
          const SizedBox(height: 2),
          Text(value, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
          const SizedBox(height: 2),
          Text(subtext, style: const TextStyle(fontSize: 8, color: Color(0xFF94A3B8))),
        ],
      ),
    );
  }

  Widget _buildMiniMember(String name, String role, String status, Color color) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          CircleAvatar(radius: 12, backgroundColor: const Color(0xFF0D6EFD), child: Text(name.substring(0, 1), style: const TextStyle(color: Colors.white, fontSize: 10))),
          const SizedBox(width: 6),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(name, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                Text(role, style: const TextStyle(fontSize: 9, color: Color(0xFF64748B))),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
            decoration: BoxDecoration(color: color.withOpacity(0.12), borderRadius: BorderRadius.circular(8)),
            child: Text(status, style: TextStyle(fontSize: 9, fontWeight: FontWeight.bold, color: color)),
          ),
        ],
      ),
    );
  }

  Widget _buildRankItem(String num, String name, String conv, String icon) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        children: [
          CircleAvatar(radius: 9, backgroundColor: const Color(0xFF0D6EFD), child: Text(num, style: const TextStyle(color: Colors.white, fontSize: 9))),
          const SizedBox(width: 6),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(name, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                Text('Conv. $conv', style: const TextStyle(fontSize: 9, color: Color(0xFF64748B))),
              ],
            ),
          ),
          if (icon.isNotEmpty) Text(icon, style: const TextStyle(fontSize: 12)),
        ],
      ),
    );
  }

  Widget _buildAssignCandidate(String name, String type, String score) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          CircleAvatar(radius: 12, backgroundColor: const Color(0xFFEFF6FF), child: Icon(Icons.person, size: 14, color: const Color(0xFF0D6EFD))),
          const SizedBox(width: 6),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(name, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                Text('$type • $score', style: const TextStyle(fontSize: 9, color: Color(0xFF64748B))),
              ],
            ),
          ),
          SizedBox(
            height: 24,
            child: ElevatedButton(
              onPressed: () {},
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF0D6EFD),
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(horizontal: 8),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(6)),
              ),
              child: const Text('Assign', style: TextStyle(fontSize: 9, fontWeight: FontWeight.bold)),
            ),
          ),
        ],
      ),
    );
  }
}

class _MiniDotLegend extends StatelessWidget {
  final Color color;
  final String label;

  const _MiniDotLegend({required this.color, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        CircleAvatar(radius: 3, backgroundColor: color),
        const SizedBox(width: 4),
        Text(label, style: const TextStyle(fontSize: 9, fontWeight: FontWeight.w600, color: Color(0xFF475569))),
      ],
    );
  }
}
