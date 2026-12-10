import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/widgets/dhanode_logo.dart';

// ==========================================================
// Set_24 Screen: Sales Rep Dedicated Dashboard
// ==========================================================
class SalesRepDashboardScreen extends StatelessWidget {
  const SalesRepDashboardScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 28),
                      Row(
                        children: const [
                          CircleAvatar(radius: 16, backgroundColor: Color(0xFF0D6EFD), child: Text('AM', style: TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.bold))),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: const [
                          Text('Welcome back, Arjun', style: TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w800)),
                          Text('Senior Advisor • Pune Kothrud', style: TextStyle(color: Colors.white70, fontSize: 12)),
                        ],
                      ),
                    ],
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  // 4 Sales KPIs
                  Row(
                    children: [
                      Expanded(child: _buildMetricCard('4', 'My Active Leads', '🔥 2 Hot', const Color(0xFF0D6EFD))),
                      const SizedBox(width: 8),
                      Expanded(child: _buildMetricCard('₹18.5L', 'Deals Won', 'This Month', const Color(0xFF10B981))),
                      const SizedBox(width: 8),
                      Expanded(child: _buildMetricCard('82%', 'Conversion', 'Top 5%', const Color(0xFF8B5CF6))),
                      const SizedBox(width: 8),
                      Expanded(child: _buildMetricCard('< 10m', 'Response SLA', 'Excellent', const Color(0xFFD97706))),
                    ],
                  ),
                  const SizedBox(height: 20),

                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Follow-ups Scheduled Today', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                      TextButton(onPressed: () => context.push('/leads/table'), child: const Text('View CRM', style: TextStyle(color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold))),
                    ],
                  ),

                  _buildFollowUpCard('Rohit Sharma', '2 BHK Luxury Site Visit', '4:00 PM Today', '🔥 Hot 85'),
                  const SizedBox(height: 10),
                  _buildFollowUpCard('Harshad Patil', 'Pricing & Agreement discussion', '6:00 PM Today', '🔥 Hot 91'),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMetricCard(String val, String title, String sub, Color col) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(val, style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: col)),
          Text(title, style: const TextStyle(fontSize: 10, color: Color(0xFF64748B), fontWeight: FontWeight.bold)),
          Text(sub, style: TextStyle(fontSize: 9, color: col)),
        ],
      ),
    );
  }

  Widget _buildFollowUpCard(String name, String task, String time, String score) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        children: [
          const Icon(Icons.alarm_on_rounded, color: Color(0xFF0D6EFD), size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(name, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                Text(task, style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(time, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Color(0xFF0D6EFD))),
              const SizedBox(height: 2),
              Text(score, style: const TextStyle(fontSize: 10, color: Color(0xFFDC2626), fontWeight: FontWeight.bold)),
            ],
          ),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_26 Screen: Multi-Branch Organization Overview
// ==========================================================
class MultiBranchGlobalDashboardScreen extends StatelessWidget {
  const MultiBranchGlobalDashboardScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Multi-Branch Global Overview', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _buildBranchCard('Pune – Kothrud Branch (HQ)', '14 Advisors • 428 Leads • ₹18.4L Revenue', '94% SLA'),
          const SizedBox(height: 12),
          _buildBranchCard('Mumbai – Andheri West Branch', '8 Advisors • 284 Leads • ₹12.8L Revenue', '89% SLA'),
          const SizedBox(height: 12),
          _buildBranchCard('Nashik City Branch', '4 Advisors • 112 Leads • ₹5.6L Revenue', '92% SLA'),
        ],
      ),
    );
  }

  Widget _buildBranchCard(String name, String stats, String sla) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(name, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text(stats, style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFFDCFCE7), borderRadius: BorderRadius.circular(8)),
            child: Text(sla, style: const TextStyle(color: Color(0xFF166534), fontSize: 11, fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 120 (Set 26 - Image 4): Switch Business & Branch Screen
// ==============================================================================
class SwitchBusinessAndBranchScreen extends StatelessWidget {
  const SwitchBusinessAndBranchScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(icon: const Icon(Icons.arrow_back, color: Colors.white), onPressed: () => context.pop()),
        title: const Text('Switch Business & Branch', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFF0D6EFD), borderRadius: BorderRadius.circular(8)),
            child: const Text('119', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(decoration: InputDecoration(prefixIcon: const Icon(Icons.search), hintText: 'Search workspaces...', filled: true, fillColor: Colors.white, border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)))),
              const SizedBox(height: 20),
              Container(
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    ListTile(leading: const Icon(Icons.business_rounded, color: Color(0xFF0D6EFD)), title: const Text('Acme Solutions Pvt. Ltd.', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)), subtitle: const Text('Current Workspace • Mumbai Main', style: TextStyle(fontSize: 11, color: Color(0xFF0D6EFD))), trailing: const Icon(Icons.check_circle_rounded, color: Color(0xFF0D6EFD))),
                    const Divider(height: 1),
                    ListTile(leading: const Icon(Icons.location_city_rounded, color: Color(0xFF64748B)), title: const Text('Pune Branch', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)), onTap: () => context.pop()),
                    const Divider(height: 1),
                    ListTile(leading: const Icon(Icons.location_city_rounded, color: Color(0xFF64748B)), title: const Text('Nashik Branch', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600)), onTap: () => context.pop()),
                  ],
                ),
              ),
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton.icon(
                  onPressed: () {},
                  icon: const Icon(Icons.add_rounded, color: Colors.white, size: 18),
                  label: const Text('Add New Business', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Colors.white)),
                  style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF0D6EFD), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 121 (Set 26 - Image 5): Branch Manager Dashboard Screen
// ==============================================================================
class BranchManagerDashboardScreen extends StatelessWidget {
  const BranchManagerDashboardScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        title: const Text('Mumbai Main Dashboard', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFF0D6EFD), borderRadius: BorderRadius.circular(8)),
            child: const Text('117 / 200', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(child: _buildMetricTile('286', 'Total Leads', Colors.blue)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildMetricTile('42', 'Hot Leads', Colors.orange)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildMetricTile('7/9', 'Team Online', Colors.green)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildMetricTile('₹18.4L', 'Revenue', Colors.purple)),
                ],
              ),
              const SizedBox(height: 20),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Team Performance', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
                    SizedBox(height: 10),
                    ListTile(leading: CircleAvatar(backgroundColor: Color(0xFFDBEAFE), child: Text('P')), title: Text('Priya', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)), subtitle: Text('68 Leads Assigned • 92% Performance', style: TextStyle(fontSize: 11))),
                    ListTile(leading: CircleAvatar(backgroundColor: Color(0xFFDBEAFE), child: Text('A')), title: Text('Arjun', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)), subtitle: Text('54 Leads Assigned • 84% Performance', style: TextStyle(fontSize: 11))),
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

  Widget _buildMetricTile(String val, String label, Color col) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Column(
        children: [
          Text(val, style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: col)),
          const SizedBox(height: 2),
          Text(label, style: const TextStyle(fontSize: 9, color: Color(0xFF64748B), fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 122 (Set 27 - Image 1): Super Admin Platform Dashboard Screen
// ==============================================================================
class SuperAdminPlatformDashboardScreen extends StatelessWidget {
  const SuperAdminPlatformDashboardScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        title: const Text('Platform Dashboard', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFF0D6EFD), borderRadius: BorderRadius.circular(8)),
            child: const Text('120', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(child: _buildPlatformStat('1,248', 'Active Businesses', Colors.blue)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildPlatformStat('8,460', 'Total Users', Colors.purple)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildPlatformStat('₹84.6L', 'MRR', Colors.green)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildPlatformStat('3.2M', 'AI Credits', Colors.orange)),
                ],
              ),
              const SizedBox(height: 20),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('System Health', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
                    SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(child: Text('API: 99.99%', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.green))),
                        Expanded(child: Text('WhatsApp: 99.97%', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.green))),
                        Expanded(child: Text('AI: Operational', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.green))),
                      ],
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

  Widget _buildPlatformStat(String val, String label, Color col) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Column(
        children: [
          Text(val, style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: col)),
          const SizedBox(height: 2),
          Text(label, style: const TextStyle(fontSize: 9, color: Color(0xFF64748B), fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 123 (Set 27 - Image 2): Business Owner Global Overview Screen
// ==============================================================================
class BusinessOwnerGlobalOverviewScreen extends StatelessWidget {
  const BusinessOwnerGlobalOverviewScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        title: const Text('Business Overview', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFF0D6EFD), borderRadius: BorderRadius.circular(8)),
            child: const Text('118 / 240', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(child: _buildOverviewStat('₹42.8L', 'Revenue', Colors.blue)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildOverviewStat('846', 'Leads', Colors.purple)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildOverviewStat('28.4%', 'Conversion', Colors.green)),
                  const SizedBox(width: 8),
                  Expanded(child: _buildOverviewStat('17,460', 'AI Credits', Colors.orange)),
                ],
              ),
              const SizedBox(height: 20),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Branch Performance', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
                    SizedBox(height: 10),
                    ListTile(title: Text('Mumbai Main', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)), subtitle: Text('₹18.7L Revenue • 352 Leads • 30.8% Conv', style: TextStyle(fontSize: 11))),
                    ListTile(title: Text('Pune', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)), subtitle: Text('₹13.2L Revenue • 276 Leads • 27.1% Conv', style: TextStyle(fontSize: 11))),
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

  Widget _buildOverviewStat(String val, String label, Color col) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Column(
        children: [
          Text(val, style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: col)),
          const SizedBox(height: 2),
          Text(label, style: const TextStyle(fontSize: 9, color: Color(0xFF64748B), fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }
}
