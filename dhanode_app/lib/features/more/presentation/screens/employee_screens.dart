import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/tenant/tenant_notifier.dart';

// ==========================================
// Screen 026: Employees List Screen (Set_5 Image 1)
// ==========================================
class EmployeesListScreen extends ConsumerStatefulWidget {
  const EmployeesListScreen({super.key});

  @override
  ConsumerState<EmployeesListScreen> createState() => _EmployeesListScreenState();
}

class _EmployeesListScreenState extends ConsumerState<EmployeesListScreen> {
  String _searchQuery = '';
  String _selectedFilter = 'All';

  final List<Map<String, dynamic>> _employees = [
    {
      'id': '1',
      'name': 'Rohan Mehta',
      'role': 'Sales Manager',
      'branch': 'Head Office',
      'status': 'Available',
      'rating': '4.8',
      'leads': 28,
      'conversion': '32%',
      'avatarColor': Color(0xFF0D6EFD),
      'initials': 'RM',
    },
    {
      'id': '2',
      'name': 'Priya Sharma',
      'role': 'Senior Sales Executive',
      'branch': 'Delhi Branch',
      'status': 'Available',
      'rating': '4.6',
      'leads': 34,
      'conversion': '28%',
      'avatarColor': Color(0xFF8B5CF6),
      'initials': 'PS',
    },
    {
      'id': '3',
      'name': 'Amit Verma',
      'role': 'Sales Executive',
      'branch': 'Mumbai Branch',
      'status': 'Busy',
      'rating': '4.3',
      'leads': 19,
      'conversion': '21%',
      'avatarColor': Color(0xFFF59E0B),
      'initials': 'AV',
    },
    {
      'id': '4',
      'name': 'Neha Iyer',
      'role': 'Relationship Manager',
      'branch': 'Bangalore Branch',
      'status': 'Available',
      'rating': '4.7',
      'leads': 41,
      'conversion': '39%',
      'avatarColor': Color(0xFF10B981),
      'initials': 'NI',
    },
    {
      'id': '5',
      'name': 'Vikram Singh',
      'role': 'Sales Executive',
      'branch': 'Pune Branch',
      'status': 'Offline',
      'rating': '3.9',
      'leads': 12,
      'conversion': '15%',
      'avatarColor': Color(0xFFEF4444),
      'initials': 'VS',
    },
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final tenantState = ref.watch(tenantProvider);
    final activeBizName = tenantState.activeBusiness?.name ?? 'Acme Solutions';

    final filteredList = _employees.where((emp) {
      final matchesSearch = emp['name'].toString().toLowerCase().contains(_searchQuery.toLowerCase()) ||
          emp['role'].toString().toLowerCase().contains(_searchQuery.toLowerCase()) ||
          emp['branch'].toString().toLowerCase().contains(_searchQuery.toLowerCase());
      if (_selectedFilter == 'All') return matchesSearch;
      return matchesSearch && emp['status'] == _selectedFilter;
    }).toList();

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/employees/invite'),
        backgroundColor: const Color(0xFF0D6EFD),
        icon: const Icon(Icons.person_add_rounded, color: Colors.white),
        label: const Text(
          '+ Add Employee',
          style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
        ),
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
                // Brand Header Row
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 30),
                    Row(
                      children: [
                        IconButton(
                          icon: const Icon(Icons.shield_outlined, color: Colors.white70, size: 22),
                          onPressed: () => context.push('/roles'),
                        ),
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

                // Business & Branch Selector Pill
                InkWell(
                  onTap: () => context.push('/business/switch'),
                  borderRadius: BorderRadius.circular(12),
                  child: Container(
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
                          child: const Icon(Icons.people_alt_outlined, color: Colors.white, size: 16),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            '$activeBizName • All Branches',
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
                ),
                const SizedBox(height: 14),

                // Status Summary Row
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      _buildStatusPill('42 Total', Icons.group_outlined, const Color(0xFF0D6EFD), 'All'),
                      const SizedBox(width: 8),
                      _buildStatusPill('35 Available', Icons.check_circle_outline, const Color(0xFF10B981), 'Available'),
                      const SizedBox(width: 8),
                      _buildStatusPill('5 Busy', Icons.access_time_rounded, const Color(0xFFF59E0B), 'Busy'),
                      const SizedBox(width: 8),
                      _buildStatusPill('2 Offline', Icons.radio_button_off_rounded, const Color(0xFFEF4444), 'Offline'),
                    ],
                  ),
                ),
              ],
            ),
          ),

          // Search Bar & Filter Section
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: TextField(
              onChanged: (val) => setState(() => _searchQuery = val),
              decoration: InputDecoration(
                hintText: 'Search employees by name, role, or branch...',
                hintStyle: TextStyle(fontSize: 13, color: isDark ? Colors.white38 : const Color(0xFF94A3B8)),
                prefixIcon: const Icon(Icons.search_rounded, color: Color(0xFF64748B), size: 20),
                suffixIcon: IconButton(
                  icon: const Icon(Icons.tune_rounded, color: Color(0xFF0D6EFD), size: 20),
                  onPressed: () {},
                ),
                filled: true,
                fillColor: isDark ? const Color(0xFF131B2E) : Colors.white,
                contentPadding: const EdgeInsets.symmetric(vertical: 12),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: const BorderSide(color: Color(0xFF0D6EFD), width: 1.5),
                ),
              ),
            ),
          ),

          // Employees Cards List
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 80),
              itemCount: filteredList.length,
              itemBuilder: (context, index) {
                final emp = filteredList[index];
                return _buildEmployeeCard(context, emp, isDark);
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatusPill(String title, IconData icon, Color color, String filterKey) {
    final isSelected = _selectedFilter == filterKey;
    return InkWell(
      onTap: () => setState(() => _selectedFilter = filterKey),
      borderRadius: BorderRadius.circular(20),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? color : color.withOpacity(0.15),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: color.withOpacity(0.4)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, color: isSelected ? Colors.white : color, size: 14),
            const SizedBox(width: 6),
            Text(
              title,
              style: TextStyle(
                color: isSelected ? Colors.white : Colors.white.withOpacity(0.9),
                fontSize: 12,
                fontWeight: FontWeight.bold,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmployeeCard(BuildContext context, Map<String, dynamic> emp, bool isDark) {
    Color statusColor;
    Color statusBgColor;
    if (emp['status'] == 'Available') {
      statusColor = const Color(0xFF10B981);
      statusBgColor = const Color(0xFFECFDF5);
    } else if (emp['status'] == 'Busy') {
      statusColor = const Color(0xFFF59E0B);
      statusBgColor = const Color(0xFFFEF3C7);
    } else {
      statusColor = const Color(0xFFEF4444);
      statusBgColor = const Color(0xFFFEE2E2);
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(isDark ? 0.2 : 0.03),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: InkWell(
        onTap: () => context.push('/employees/detail/${emp['id']}'),
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  CircleAvatar(
                    radius: 22,
                    backgroundColor: emp['avatarColor'] as Color,
                    child: Text(
                      emp['initials'] as String,
                      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 15),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Text(
                              emp['name'] as String,
                              style: TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w800,
                                color: isDark ? Colors.white : const Color(0xFF0F172A),
                              ),
                            ),
                            const SizedBox(width: 6),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                              decoration: BoxDecoration(
                                color: const Color(0xFFFEF3C7),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Row(
                                children: [
                                  const Icon(Icons.star_rounded, color: Color(0xFFF59E0B), size: 12),
                                  const SizedBox(width: 2),
                                  Text(
                                    emp['rating'] as String,
                                    style: const TextStyle(color: Color(0xFF92400E), fontSize: 10.5, fontWeight: FontWeight.bold),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 3),
                        Text(
                          emp['role'] as String,
                          style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF0D6EFD)),
                        ),
                        const SizedBox(height: 3),
                        Row(
                          children: [
                            const Icon(Icons.location_on_outlined, size: 13, color: Color(0xFF64748B)),
                            const SizedBox(width: 4),
                            Text(
                              emp['branch'] as String,
                              style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: isDark ? statusColor.withOpacity(0.2) : statusBgColor,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: statusColor.withOpacity(0.4)),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              width: 6,
                              height: 6,
                              decoration: BoxDecoration(color: statusColor, shape: BoxShape.circle),
                            ),
                            const SizedBox(width: 5),
                            Text(
                              emp['status'] as String,
                              style: TextStyle(color: statusColor, fontSize: 11, fontWeight: FontWeight.w700),
                            ),
                          ],
                        ),
                      ),
                      PopupMenuButton<String>(
                        icon: const Icon(Icons.more_vert, size: 18, color: Color(0xFF94A3B8)),
                        onSelected: (val) {
                          if (val == 'view') context.push('/employees/detail/${emp['id']}');
                          if (val == 'performance') context.push('/employees/performance/${emp['id']}');
                          if (val == 'availability') context.push('/employees/availability/${emp['id']}');
                        },
                        itemBuilder: (ctx) => [
                          const PopupMenuItem(value: 'view', child: Text('View Profile')),
                          const PopupMenuItem(value: 'performance', child: Text('View Performance')),
                          const PopupMenuItem(value: 'availability', child: Text('Manage Availability')),
                          const PopupMenuItem(value: 'reassign', child: Text('Reassign Leads')),
                        ],
                      ),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Divider(height: 1, color: isDark ? const Color(0xFF263352) : const Color(0xFFF1F5F9)),
              const SizedBox(height: 10),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.group_outlined, size: 15, color: Color(0xFF64748B)),
                      const SizedBox(width: 6),
                      Text(
                        'Assigned Leads: ',
                        style: TextStyle(fontSize: 12, color: isDark ? Colors.white60 : const Color(0xFF64748B)),
                      ),
                      Text(
                        '${emp['leads']}',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.bold,
                          color: isDark ? Colors.white : const Color(0xFF0F172A),
                        ),
                      ),
                    ],
                  ),
                  Row(
                    children: [
                      const Icon(Icons.track_changes_rounded, size: 15, color: Color(0xFF10B981)),
                      const SizedBox(width: 6),
                      Text(
                        'Conversion: ',
                        style: TextStyle(fontSize: 12, color: isDark ? Colors.white60 : const Color(0xFF64748B)),
                      ),
                      Text(
                        emp['conversion'] as String,
                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF10B981)),
                      ),
                    ],
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ==========================================
// Screen 027: Invite Employee Screen (Set_5 Image 2)
// ==========================================
class InviteEmployeeScreen extends StatefulWidget {
  const InviteEmployeeScreen({super.key});

  @override
  State<InviteEmployeeScreen> createState() => _InviteEmployeeScreenState();
}

class _InviteEmployeeScreenState extends State<InviteEmployeeScreen> {
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _empIdController = TextEditingController();

  String _selectedBusiness = 'Acme Solutions';
  String _selectedBranch = 'Pune – Kothrud';
  String _selectedRole = 'Sales Executive';

  bool _sendEmail = true;
  bool _sendWhatsApp = true;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                        icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const SizedBox(width: 4),
                      const Text(
                        'Invite Employee',
                        style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                      ),
                    ],
                  ),
                  const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                ],
              ),
            ),

            // Form Cards
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  // Card 1: Basic Information
                  _buildCard(
                    isDark: isDark,
                    title: 'Basic Information',
                    children: [
                      _buildTextField(
                        label: 'Full Name',
                        hint: 'e.g., Arjun Mehta',
                        icon: Icons.person_outline_rounded,
                        controller: _nameController,
                        isDark: isDark,
                      ),
                      const SizedBox(height: 12),
                      _buildTextField(
                        label: 'Work Email Address',
                        hint: 'e.g., arjun@acmesolutions.com',
                        icon: Icons.mail_outline_rounded,
                        controller: _emailController,
                        keyboardType: TextInputType.emailAddress,
                        isDark: isDark,
                      ),
                      const SizedBox(height: 12),
                      _buildTextField(
                        label: 'Mobile Number',
                        hint: '+91 98765 43210',
                        icon: Icons.phone_outlined,
                        controller: _phoneController,
                        keyboardType: TextInputType.phone,
                        isDark: isDark,
                      ),
                      const SizedBox(height: 12),
                      _buildTextField(
                        label: 'Employee ID (Optional)',
                        hint: 'e.g., EMP-1024',
                        icon: Icons.badge_outlined,
                        controller: _empIdController,
                        isDark: isDark,
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),

                  // Card 2: Assignment & Permissions
                  _buildCard(
                    isDark: isDark,
                    title: 'Assignment & Permissions',
                    children: [
                      _buildDropdown(
                        label: 'Select Business',
                        value: _selectedBusiness,
                        items: ['Acme Solutions', 'Dhanode Retail Pvt Ltd'],
                        icon: Icons.business_outlined,
                        onChanged: (val) => setState(() => _selectedBusiness = val!),
                        isDark: isDark,
                      ),
                      const SizedBox(height: 12),
                      _buildDropdown(
                        label: 'Select Branch',
                        value: _selectedBranch,
                        items: ['Pune – Kothrud', 'Delhi – Connaught Place', 'Mumbai – Bandra'],
                        icon: Icons.location_on_outlined,
                        onChanged: (val) => setState(() => _selectedBranch = val!),
                        isDark: isDark,
                      ),
                      const SizedBox(height: 12),
                      _buildDropdown(
                        label: 'Select Role',
                        value: _selectedRole,
                        items: ['Sales Executive', 'Senior Sales Executive', 'Branch Manager', 'Support Agent'],
                        icon: Icons.work_outline_rounded,
                        onChanged: (val) => setState(() => _selectedRole = val!),
                        isDark: isDark,
                      ),
                      const SizedBox(height: 14),

                      // Permission Preset Summary Box
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF0F7FF),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: const Color(0xFFBFDBFE)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: const [
                                Icon(Icons.verified_user_rounded, color: Color(0xFF0D6EFD), size: 17),
                                SizedBox(width: 6),
                                Text(
                                  'Sales Executive Permissions',
                                  style: TextStyle(
                                    color: Color(0xFF0D6EFD),
                                    fontWeight: FontWeight.bold,
                                    fontSize: 13,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            const Text(
                              '• Leads: View, Create, Edit\n'
                              '• Contacts: View, Create, Edit\n'
                              '• Tasks: View, Create, Edit\n'
                              '• Reports: View\n'
                              '• Inbox: View & Reply\n'
                              '• AI Tools: View',
                              style: TextStyle(color: Color(0xFF334155), fontSize: 11.5, height: 1.4),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),

                  // Card 3: Invitation Delivery
                  _buildCard(
                    isDark: isDark,
                    title: 'Send Invite Via',
                    children: [
                      CheckboxListTile(
                        value: _sendEmail,
                        onChanged: (v) => setState(() => _sendEmail = v ?? true),
                        title: const Text('Email Invitation', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600)),
                        secondary: const Icon(Icons.email_outlined, color: Color(0xFF0D6EFD)),
                        contentPadding: EdgeInsets.zero,
                        dense: true,
                        activeColor: const Color(0xFF0D6EFD),
                      ),
                      CheckboxListTile(
                        value: _sendWhatsApp,
                        onChanged: (v) => setState(() => _sendWhatsApp = v ?? true),
                        title: const Text('WhatsApp Invitation Link', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600)),
                        secondary: const Icon(Icons.chat_outlined, color: Color(0xFF25D366)),
                        contentPadding: EdgeInsets.zero,
                        dense: true,
                        activeColor: const Color(0xFF0D6EFD),
                      ),
                      const SizedBox(height: 8),
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: isDark ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Row(
                          children: const [
                            Icon(Icons.info_outline_rounded, size: 16, color: Color(0xFF64748B)),
                            SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                'Invitation link will expire in 7 days.',
                                style: TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 24),

                  // Send Invitation Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text('Invitation sent successfully!'),
                            backgroundColor: Color(0xFF10B981),
                          ),
                        );
                        context.pop();
                      },
                      icon: const Icon(Icons.send_rounded, color: Colors.white, size: 18),
                      label: const Text(
                        'Send Invitation',
                        style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 15),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleReconstructableBorder(borderRadius: BorderRadius.circular(14)),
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

  Widget _buildCard({required bool isDark, required String title, required List<Widget> children}) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: TextStyle(
              fontSize: 14.5,
              fontWeight: FontWeight.w800,
              color: isDark ? Colors.white : const Color(0xFF0F172A),
            ),
          ),
          const SizedBox(height: 14),
          ...children,
        ],
      ),
    );
  }

  Widget _buildTextField({
    required String label,
    required String hint,
    required IconData icon,
    required TextEditingController controller,
    required bool isDark,
    TextInputType keyboardType = TextInputType.text,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: FontWeight.w700,
            color: isDark ? Colors.white70 : const Color(0xFF475569),
          ),
        ),
        const SizedBox(height: 6),
        TextField(
          controller: controller,
          keyboardType: keyboardType,
          decoration: InputDecoration(
            hintText: hint,
            hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
            prefixIcon: Icon(icon, color: const Color(0xFF0D6EFD), size: 20),
            filled: true,
            fillColor: isDark ? const Color(0xFF1E293B) : const Color(0xFFF8FAFC),
            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: BorderSide(color: isDark ? const Color(0xFF334155) : const Color(0xFFCBD5E1)),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: BorderSide(color: isDark ? const Color(0xFF334155) : const Color(0xFFCBD5E1)),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: const BorderSide(color: Color(0xFF0D6EFD), width: 1.5),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildDropdown({
    required String label,
    required String value,
    required List<String> items,
    required IconData icon,
    required ValueChanged<String?> onChanged,
    required bool isDark,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: FontWeight.w700,
            color: isDark ? Colors.white70 : const Color(0xFF475569),
          ),
        ),
        const SizedBox(height: 6),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 12),
          decoration: BoxDecoration(
            color: isDark ? const Color(0xFF1E293B) : const Color(0xFFF8FAFC),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: isDark ? const Color(0xFF334155) : const Color(0xFFCBD5E1)),
          ),
          child: Row(
            children: [
              Icon(icon, color: const Color(0xFF0D6EFD), size: 20),
              const SizedBox(width: 10),
              Expanded(
                child: DropdownButtonHideUnderline(
                  child: DropdownButton<String>(
                    value: value,
                    isExpanded: true,
                    dropdownColor: isDark ? const Color(0xFF1E293B) : Colors.white,
                    items: items.map((e) => DropdownMenuItem(value: e, child: Text(e, style: const TextStyle(fontSize: 13.5)))).toList(),
                    onChanged: onChanged,
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

// Rounded border helper for older and newer Flutter versions
class RoundedRectangleReconstructableBorder extends RoundedRectangleBorder {
  const RoundedRectangleReconstructableBorder({super.borderRadius, super.side});
}

// ==========================================
// Screen 028: Employee Details Screen (Set_5 Image 3)
// ==========================================
class EmployeeDetailsScreen extends StatefulWidget {
  final String employeeId;
  const EmployeeDetailsScreen({super.key, required this.employeeId});

  @override
  State<EmployeeDetailsScreen> createState() => _EmployeeDetailsScreenState();
}

class _EmployeeDetailsScreenState extends State<EmployeeDetailsScreen> with SingleTickerProviderStateMixin {
  late TabController _tabController;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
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
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      body: NestedScrollView(
        headerSliverBuilder: (context, innerBoxIsScrolled) {
          return [
            SliverToBoxAdapter(
              child: Container(
                padding: EdgeInsets.only(
                  top: MediaQuery.of(context).padding.top + 8,
                  left: 16,
                  right: 16,
                  bottom: 20,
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
                    // Top App Bar
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        IconButton(
                          icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                          onPressed: () => context.pop(),
                        ),
                        const Text(
                          'Employee Profile',
                          style: TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w800),
                        ),
                        IconButton(
                          icon: const Icon(Icons.edit_outlined, color: Colors.white, size: 20),
                          onPressed: () {},
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),

                    // Hero Profile Avatar & Bio
                    Row(
                      children: [
                        const CircleAvatar(
                          radius: 30,
                          backgroundColor: Color(0xFF0D6EFD),
                          child: Text('AM', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 20)),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  const Text(
                                    'Arjun Mehta',
                                    style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                                  ),
                                  const SizedBox(width: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFF10B981).withOpacity(0.2),
                                      borderRadius: BorderRadius.circular(10),
                                      border: Border.all(color: const Color(0xFF10B981)),
                                    ),
                                    child: const Text('• Active', style: TextStyle(color: Color(0xFF10B981), fontSize: 10.5, fontWeight: FontWeight.bold)),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 2),
                              const Text('Sales Executive • Pune – Kothrud', style: TextStyle(color: Colors.white70, fontSize: 12.5)),
                              const SizedBox(height: 4),
                              Row(
                                children: const [
                                  Icon(Icons.star_rounded, color: Color(0xFFF59E0B), size: 14),
                                  SizedBox(width: 4),
                                  Text('4.8 Rating (52 reviews)', style: TextStyle(color: Colors.white70, fontSize: 11)),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),

                    // Quick Actions Row
                    Row(
                      children: [
                        _buildHeroActionButton('Call', Icons.phone, const Color(0xFF10B981)),
                        const SizedBox(width: 10),
                        _buildHeroActionButton('WhatsApp', Icons.chat_rounded, const Color(0xFF25D366)),
                        const SizedBox(width: 10),
                        _buildHeroActionButton('Email', Icons.mail_outline_rounded, const Color(0xFF0D6EFD)),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ];
        },
        body: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // 4 Stat Cards
              Row(
                children: [
                  _buildStatItem('Assigned Leads', '32', Icons.group_outlined, const Color(0xFF0D6EFD), isDark),
                  const SizedBox(width: 8),
                  _buildStatItem('Converted', '12', Icons.check_circle_outline, const Color(0xFF10B981), isDark),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  _buildStatItem('Conversion', '37.5%', Icons.trending_up_rounded, const Color(0xFF8B5CF6), isDark),
                  const SizedBox(width: 8),
                  _buildStatItem('Response Time', '4m', Icons.access_time_rounded, const Color(0xFFF59E0B), isDark),
                ],
              ),
              const SizedBox(height: 16),

              // Segmented Tab bar
              Container(
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF131B2E) : Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                ),
                child: TabBar(
                  controller: _tabController,
                  indicatorColor: const Color(0xFF0D6EFD),
                  labelColor: const Color(0xFF0D6EFD),
                  unselectedLabelColor: const Color(0xFF64748B),
                  labelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                  tabs: const [
                    Tab(text: 'Overview'),
                    Tab(text: 'Performance'),
                    Tab(text: 'Activity'),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Work Details Card
              _buildInfoCard(
                isDark: isDark,
                title: 'Work Details',
                rows: [
                  {'label': 'Employee ID', 'value': 'DHN-EMP-1023'},
                  {'label': 'Department', 'value': 'Sales & Customer Success'},
                  {'label': 'Reporting Manager', 'value': 'Rohan Deshmukh'},
                  {'label': 'Date of Joining', 'value': '15 Feb 2023'},
                  {'label': 'Experience', 'value': '2.3 Years'},
                ],
              ),
              const SizedBox(height: 14),

              // Weekly Availability Card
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
                        const Text('Weekly Availability', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                        InkWell(
                          onTap: () => context.push('/employees/availability/${widget.employeeId}'),
                          child: const Text('Manage', style: TextStyle(color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold, fontSize: 12.5)),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    _buildScheduleRow('Mon - Fri', '9:00 AM - 6:00 PM', const Color(0xFF10B981)),
                    _buildScheduleRow('Saturday', '10:00 AM - 2:00 PM', const Color(0xFFF59E0B)),
                    _buildScheduleRow('Sunday', 'Off', const Color(0xFF94A3B8)),
                  ],
                ),
              ),
              const SizedBox(height: 14),

              // Current Workload Card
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
                    const Text('Current Workload', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 12),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        _buildWorkloadItem('Open Tasks', '18 Medium', const Color(0xFF0D6EFD)),
                        _buildWorkloadItem('Follow-ups', '9 Due Today', const Color(0xFFF59E0B)),
                        _buildWorkloadItem('Overdue', '3 Overdue', const Color(0xFFEF4444)),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 32),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildHeroActionButton(String label, IconData icon, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white.withOpacity(0.12),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: Colors.white.withOpacity(0.2)),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, color: color, size: 16),
            const SizedBox(width: 6),
            Text(label, style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700)),
          ],
        ),
      ),
    );
  }

  Widget _buildStatItem(String label, String value, IconData icon, Color color, bool isDark) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF131B2E) : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: color.withOpacity(0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, color: color, size: 18),
            ),
            const SizedBox(width: 10),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label, style: const TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
                Text(value, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoCard({required bool isDark, required String title, required List<Map<String, String>> rows}) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
          const SizedBox(height: 12),
          ...rows.map((r) => Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(r['label']!, style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B))),
                    Text(r['value']!, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                  ],
                ),
              )),
        ],
      ),
    );
  }

  Widget _buildScheduleRow(String day, String hours, Color dotColor) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Icon(Icons.circle, color: dotColor, size: 8),
          const SizedBox(width: 8),
          Text(day, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
          const Spacer(),
          Text(hours, style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B))),
        ],
      ),
    );
  }

  Widget _buildWorkloadItem(String label, String value, Color color) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
        const SizedBox(height: 2),
        Text(value, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: color)),
      ],
    );
  }
}

// ==========================================
// Screen 029: Roles & Permissions Screen (Set_5 Image 4)
// ==========================================
class RolesAndPermissionsScreen extends StatelessWidget {
  const RolesAndPermissionsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    final List<Map<String, dynamic>> roles = [
      {
        'title': 'Business Owner',
        'badge': 'System Role',
        'badgeColor': const Color(0xFFF59E0B),
        'desc': 'Full access to all modules, billing, settings, and business-wide analytics.',
        'permissions': 27,
        'users': 1,
        'icon': Icons.workspace_premium_rounded,
        'iconColor': const Color(0xFFF59E0B),
      },
      {
        'title': 'Branch Manager',
        'badge': 'Default',
        'badgeColor': const Color(0xFF0D6EFD),
        'desc': 'Manage branch operations, staff availability, and customer lead distribution.',
        'permissions': 18,
        'users': 3,
        'icon': Icons.admin_panel_settings_rounded,
        'iconColor': const Color(0xFF0D6EFD),
      },
      {
        'title': 'Sales Executive',
        'badge': 'Default',
        'badgeColor': const Color(0xFF0D6EFD),
        'desc': 'Manage assigned leads, send WhatsApp pitches, create remarks, and close deals.',
        'permissions': 14,
        'users': 28,
        'icon': Icons.badge_rounded,
        'iconColor': const Color(0xFF10B981),
      },
      {
        'title': 'Support Agent',
        'badge': 'Default',
        'badgeColor': const Color(0xFF0D6EFD),
        'desc': 'Handle customer support tickets, live WhatsApp escalations, and inquiries.',
        'permissions': 12,
        'users': 8,
        'icon': Icons.support_agent_rounded,
        'iconColor': const Color(0xFF8B5CF6),
      },
      {
        'title': 'Marketing Manager',
        'badge': 'Custom Role',
        'badgeColor': const Color(0xFF10B981),
        'desc': 'Run Meta/Google ad campaigns, generate AI image creatives, and track ROI.',
        'permissions': 16,
        'users': 3,
        'icon': Icons.campaign_rounded,
        'iconColor': const Color(0xFFEF4444),
      },
    ];

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/roles/new'),
        backgroundColor: const Color(0xFF0D6EFD),
        icon: const Icon(Icons.add_moderator_rounded, color: Colors.white),
        label: const Text('+ Create Custom Role', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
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
                          icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                          onPressed: () => context.pop(),
                        ),
                        const SizedBox(width: 4),
                        const Text(
                          'Roles & Permissions',
                          style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                        ),
                      ],
                    ),
                    const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                  ],
                ),
                const SizedBox(height: 8),
                const Text(
                  'Manage system roles, staff permissions, and module access control.',
                  style: TextStyle(color: Colors.white70, fontSize: 12.5),
                ),
              ],
            ),
          ),

          // Roles List
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 80),
              itemCount: roles.length + 1,
              itemBuilder: (context, index) {
                if (index == roles.length) {
                  // Security Note
                  return Container(
                    margin: const EdgeInsets.only(top: 8, bottom: 20),
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Icon(Icons.security_rounded, color: Color(0xFF0D6EFD), size: 20),
                        SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'Role access is business and branch scoped. Users can only access and perform actions within their assigned scope.',
                            style: TextStyle(color: Color(0xFF1E3A8A), fontSize: 12, height: 1.4),
                          ),
                        ),
                      ],
                    ),
                  );
                }

                final role = roles[index];
                return Container(
                  margin: const EdgeInsets.only(bottom: 12),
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
                            children: [
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: (role['iconColor'] as Color).withOpacity(0.12),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Icon(role['icon'] as IconData, color: role['iconColor'] as Color, size: 20),
                              ),
                              const SizedBox(width: 10),
                              Text(
                                role['title'] as String,
                                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                              ),
                            ],
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: (role['badgeColor'] as Color).withOpacity(0.15),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(color: (role['badgeColor'] as Color).withOpacity(0.3)),
                            ),
                            child: Text(
                              role['badge'] as String,
                              style: TextStyle(color: role['badgeColor'] as Color, fontSize: 11, fontWeight: FontWeight.w700),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(
                        role['desc'] as String,
                        style: const TextStyle(fontSize: 12, color: Color(0xFF64748B), height: 1.3),
                      ),
                      const SizedBox(height: 12),
                      Divider(height: 1, color: isDark ? const Color(0xFF263352) : const Color(0xFFF1F5F9)),
                      const SizedBox(height: 10),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Row(
                            children: [
                              const Icon(Icons.lock_outline_rounded, size: 14, color: Color(0xFF64748B)),
                              const SizedBox(width: 5),
                              Text(
                                '${role['permissions']} Permissions',
                                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF0D6EFD)),
                              ),
                            ],
                          ),
                          Row(
                            children: [
                              const Icon(Icons.people_outline_rounded, size: 14, color: Color(0xFF64748B)),
                              const SizedBox(width: 5),
                              Text(
                                '${role['users']} users assigned',
                                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                              ),
                            ],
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
// Screen 030: Create Custom Role Screen (Set_5 Image 5)
// ==========================================
class CreateCustomRoleScreen extends StatefulWidget {
  const CreateCustomRoleScreen({super.key});

  @override
  State<CreateCustomRoleScreen> createState() => _CreateCustomRoleScreenState();
}

class _CreateCustomRoleScreenState extends State<CreateCustomRoleScreen> {
  final _roleNameController = TextEditingController(text: 'Senior Sales Executive');
  final _roleDescController = TextEditingController(
    text: 'Manage high-value enterprise leads, oversee team performance, and handle live closures.',
  );

  String _selectedScope = 'Business-wide';

  final Map<String, bool> _permissions = {
    'View Analytics': true,
    'View Leads': true,
    'Create Leads': true,
    'Edit Leads': true,
    'Delete Leads': false,
    'Assign Leads': true,
    'Export Leads': false,
    'WhatsApp Chats & Smart Replies': true,
    'AI Model Studio Access': false,
    'Manage Employees': false,
    'View Customer Directory': true,
    'Export Reports': true,
    'Billing & Subscriptions': false,
  };

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                        icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const SizedBox(width: 4),
                      const Text(
                        'Create Custom Role',
                        style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                      ),
                    ],
                  ),
                  const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  // Card 1: Role Details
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
                        const Text('Role Details', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 12),
                        TextField(
                          controller: _roleNameController,
                          decoration: InputDecoration(
                            labelText: 'Role Name',
                            filled: true,
                            fillColor: isDark ? const Color(0xFF1E293B) : const Color(0xFFF8FAFC),
                            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: _roleDescController,
                          maxLines: 3,
                          maxLength: 200,
                          decoration: InputDecoration(
                            labelText: 'Role Description',
                            filled: true,
                            fillColor: isDark ? const Color(0xFF1E293B) : const Color(0xFFF8FAFC),
                            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Card 2: Scope Assignment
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
                        const Text('Scope Assignment', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 10),
                        RadioListTile<String>(
                          value: 'Business-wide',
                          groupValue: _selectedScope,
                          onChanged: (v) => setState(() => _selectedScope = v!),
                          title: const Text('Business-wide', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.bold)),
                          subtitle: const Text('Role applies across all branches in the business', style: TextStyle(fontSize: 11.5)),
                          activeColor: const Color(0xFF0D6EFD),
                          contentPadding: EdgeInsets.zero,
                        ),
                        RadioListTile<String>(
                          value: 'Branch-specific',
                          groupValue: _selectedScope,
                          onChanged: (v) => setState(() => _selectedScope = v!),
                          title: const Text('Branch-specific', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.bold)),
                          subtitle: const Text('Role is restricted to assigned branches only', style: TextStyle(fontSize: 11.5)),
                          activeColor: const Color(0xFF0D6EFD),
                          contentPadding: EdgeInsets.zero,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Card 3: Permissions Matrix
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
                            const Text('Permissions Matrix', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                            TextButton(
                              onPressed: () {
                                setState(() {
                                  final allTrue = _permissions.values.every((v) => v);
                                  _permissions.updateAll((key, value) => !allTrue);
                                });
                              },
                              child: const Text('Toggle All', style: TextStyle(color: Color(0xFF0D6EFD), fontSize: 12, fontWeight: FontWeight.bold)),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        ..._permissions.entries.map((entry) => SwitchListTile(
                              value: entry.value,
                              onChanged: (v) => setState(() => _permissions[entry.key] = v),
                              title: Text(entry.key, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                              dense: true,
                              activeColor: const Color(0xFF0D6EFD),
                              contentPadding: EdgeInsets.zero,
                            )),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Save Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text('Custom role saved successfully!'),
                            backgroundColor: Color(0xFF10B981),
                          ),
                        );
                        context.pop();
                      },
                      icon: const Icon(Icons.save_rounded, color: Colors.white, size: 18),
                      label: const Text(
                        'Save Custom Role',
                        style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 15),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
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
// Screen 032: Employee Availability Screen (Set_6 Image 6)
// ==========================================
class EmployeeAvailabilityScreen extends StatefulWidget {
  final String employeeId;
  const EmployeeAvailabilityScreen({super.key, required this.employeeId});

  @override
  State<EmployeeAvailabilityScreen> createState() => _EmployeeAvailabilityScreenState();
}

class _EmployeeAvailabilityScreenState extends State<EmployeeAvailabilityScreen> {
  bool _autoPauseAssignments = true;

  final List<Map<String, dynamic>> _days = [
    {'day': 'Monday', 'active': true, 'start': '09:00 AM', 'end': '06:00 PM'},
    {'day': 'Tuesday', 'active': true, 'start': '09:00 AM', 'end': '06:00 PM'},
    {'day': 'Wednesday', 'active': true, 'start': '09:00 AM', 'end': '06:00 PM'},
    {'day': 'Thursday', 'active': true, 'start': '09:00 AM', 'end': '06:00 PM'},
    {'day': 'Friday', 'active': true, 'start': '09:00 AM', 'end': '06:00 PM'},
    {'day': 'Saturday', 'active': true, 'start': '10:00 AM', 'end': '02:00 PM'},
    {'day': 'Sunday', 'active': false, 'start': 'Off', 'end': 'Off'},
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                        icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const SizedBox(width: 4),
                      const Text(
                        'Employee Availability',
                        style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                      ),
                    ],
                  ),
                  const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  // Hero Employee bar
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: const [
                        CircleAvatar(
                          radius: 18,
                          backgroundColor: Color(0xFF0D6EFD),
                          child: Text('AM', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
                        ),
                        SizedBox(width: 10),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Arjun Mehta', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                            Text('Pune Branch • Sales Executive', style: TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Schedule List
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
                        const Text('Weekly Working Hours', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 12),
                        ..._days.map((d) => Padding(
                              padding: const EdgeInsets.only(bottom: 10),
                              child: Row(
                                children: [
                                  SizedBox(
                                    width: 80,
                                    child: Text(d['day'] as String, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                                  ),
                                  Switch(
                                    value: d['active'] as bool,
                                    activeColor: const Color(0xFF10B981),
                                    onChanged: (v) => setState(() => d['active'] = v),
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: (d['active'] as bool)
                                        ? Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                            decoration: BoxDecoration(
                                              color: isDark ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
                                              borderRadius: BorderRadius.circular(8),
                                            ),
                                            child: Text(
                                              '${d['start']} - ${d['end']}',
                                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                                              textAlign: TextAlign.center,
                                            ),
                                          )
                                        : const Text('Off Day', style: TextStyle(fontSize: 12, color: Color(0xFF94A3B8))),
                                  ),
                                ],
                              ),
                            )),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Auto Assignment Protection
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                    ),
                    child: SwitchListTile(
                      value: _autoPauseAssignments,
                      activeColor: const Color(0xFF0D6EFD),
                      onChanged: (v) => setState(() => _autoPauseAssignments = v),
                      title: const Text('Auto-Pause Lead Routing', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                      subtitle: const Text('Automatically halt lead assignments when marked Away, On Leave, or Offline.', style: TextStyle(fontSize: 11.5)),
                      contentPadding: EdgeInsets.zero,
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Save Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Availability schedule saved!'), backgroundColor: Color(0xFF10B981)),
                        );
                        context.pop();
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                      ),
                      child: const Text('Save Schedule', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 15)),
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
}

// ==========================================
// Screen 033: Employee Performance Screen (Set_6 Image 7)
// ==========================================
class EmployeePerformanceScreen extends StatelessWidget {
  final String employeeId;
  const EmployeePerformanceScreen({super.key, required this.employeeId});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Row(
                        children: [
                          IconButton(
                            icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                            onPressed: () => context.pop(),
                          ),
                          const SizedBox(width: 4),
                          const Text(
                            'Performance Analytics',
                            style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                          ),
                        ],
                      ),
                      const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: const [
                      CircleAvatar(
                        radius: 20,
                        backgroundColor: Color(0xFF0D6EFD),
                        child: Text('AM', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
                      ),
                      SizedBox(width: 12),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Arjun Mehta', style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800)),
                          Text('Sales Executive • Pune Branch • ⭐ 4.8 Rating', style: TextStyle(color: Colors.white70, fontSize: 12)),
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
                  // 4 Performance Stat Cards
                  Row(
                    children: [
                      _buildMetricCard('Deals Closed', '28', '↑ 14%', const Color(0xFF10B981), Icons.check_circle_rounded, isDark),
                      const SizedBox(width: 8),
                      _buildMetricCard('Total Revenue', '₹8.4L', '↑ 22%', const Color(0xFF0D6EFD), Icons.currency_rupee_rounded, isDark),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      _buildMetricCard('Conversion Rate', '32.4%', '↑ 3.8%', const Color(0xFF8B5CF6), Icons.trending_up_rounded, isDark),
                      const SizedBox(width: 8),
                      _buildMetricCard('Avg Response', '3.8m', '↓ 1.2m', const Color(0xFFF59E0B), Icons.speed_rounded, isDark),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Conversion Funnel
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
                        const Text('Conversion Funnel (Last 30 Days)', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 14),
                        _buildFunnelBar('Assigned Leads', 312, 1.0, const Color(0xFF0D6EFD)),
                        _buildFunnelBar('Contacted', 285, 0.91, const Color(0xFF3B82F6)),
                        _buildFunnelBar('Qualified', 142, 0.45, const Color(0xFF8B5CF6)),
                        _buildFunnelBar('Closed Won', 28, 0.09, const Color(0xFF10B981)),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Customer Reviews
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Text('Recent Customer Feedback', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                        SizedBox(height: 12),
                        Text('⭐⭐⭐⭐⭐ "Super fast response and clear product explanation on WhatsApp." – Rajesh K.', style: TextStyle(fontSize: 12, height: 1.4)),
                        Divider(height: 16),
                        Text('⭐⭐⭐⭐⭐ "Very helpful with discount quotation and smooth onboarding." – Sneha P.', style: TextStyle(fontSize: 12, height: 1.4)),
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

  Widget _buildMetricCard(String title, String val, String trend, Color color, IconData icon, bool isDark) {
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
            Text(trend, style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: color)),
          ],
        ),
      ),
    );
  }

  Widget _buildFunnelBar(String stage, int count, double progress, Color color) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(stage, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
              Text('$count', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
            ],
          ),
          const SizedBox(height: 4),
          ClipRRect(
            borderRadius: BorderRadius.circular(4),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 8,
              backgroundColor: color.withOpacity(0.15),
              valueColor: AlwaysStoppedAnimation<Color>(color),
            ),
          ),
        ],
      ),
    );
  }
}
