import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/widgets/dhanode_logo.dart';

// ==========================================================
// Set_12 Screen: All Customers 360 List & Segments
// ==========================================================
class CustomersListScreen extends StatefulWidget {
  const CustomersListScreen({super.key});

  @override
  State<CustomersListScreen> createState() => _CustomersListScreenState();
}

class _CustomersListScreenState extends State<CustomersListScreen> {
  int _selectedSegment = 0; // 0: All, 1: VIP/High Value, 2: Active, 3: Churn Risk
  final _searchController = TextEditingController();

  final List<Map<String, dynamic>> _customers = [
    {
      'id': '1',
      'name': 'Rajesh Gupta',
      'company': 'Gupta Enterprises',
      'phone': '+91 98201 12345',
      'email': 'rajesh@guptagroup.in',
      'tag': 'VIP Customer',
      'orders': 14,
      'totalSpent': '₹4,85,000',
      'lastActive': 'Yesterday',
      'status': 'Active',
      'rating': 5.0,
    },
    {
      'id': '2',
      'name': 'Meera Kulkarni',
      'company': 'Kulkarni Designs',
      'phone': '+91 98450 67890',
      'email': 'meera@kulkarnidesigns.com',
      'tag': 'High Value',
      'orders': 8,
      'totalSpent': '₹2,40,000',
      'lastActive': '3 days ago',
      'status': 'Active',
      'rating': 4.8,
    },
    {
      'id': '3',
      'name': 'Sanjay Deshmukh',
      'company': 'Deshmukh Logistics',
      'phone': '+91 97654 32109',
      'email': 'sanjay@deshmukhlog.in',
      'tag': 'Churn Risk',
      'orders': 3,
      'totalSpent': '₹95,000',
      'lastActive': '45 days ago',
      'status': 'At Risk',
      'rating': 3.5,
    },
    {
      'id': '4',
      'name': 'Pooja Bhatt',
      'company': 'Bhatt & Co.',
      'phone': '+91 99880 11223',
      'email': 'pooja@bhattco.com',
      'tag': 'New Customer',
      'orders': 1,
      'totalSpent': '₹35,000',
      'lastActive': 'Today',
      'status': 'Active',
      'rating': 5.0,
    },
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    final filtered = _customers.where((c) {
      if (_selectedSegment == 1) return c['tag'] == 'VIP Customer' || c['tag'] == 'High Value';
      if (_selectedSegment == 2) return c['status'] == 'Active';
      if (_selectedSegment == 3) return c['status'] == 'At Risk';
      return true;
    }).toList();

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                    const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 28),
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                          decoration: BoxDecoration(
                            color: const Color(0xFF0F326A),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(color: const Color(0xFF1E4C9A)),
                          ),
                          child: Row(
                            children: const [
                              Icon(Icons.auto_awesome_rounded, color: Color(0xFFFFC107), size: 14),
                              SizedBox(width: 4),
                              Text('68,040 Credits', style: TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.bold)),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        const Icon(Icons.notifications_none_rounded, color: Colors.white, size: 24),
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
                        Text('Customer 360', style: TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w900)),
                        Text('Profiles, Retention & Segment Campaigns', style: TextStyle(color: Colors.white70, fontSize: 12)),
                      ],
                    ),
                    ElevatedButton.icon(
                      onPressed: () => context.push('/customers/campaigns'),
                      icon: const Icon(Icons.campaign_outlined, size: 16, color: Colors.white),
                      label: const Text('Broadcast', style: TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.bold)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                        minimumSize: Size.zero,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),

                // Search Bar
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0F326A),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFF1E4C9A)),
                  ),
                  child: TextField(
                    controller: _searchController,
                    style: const TextStyle(color: Colors.white, fontSize: 13),
                    decoration: const InputDecoration(
                      icon: Icon(Icons.search_rounded, color: Colors.white70, size: 18),
                      hintText: 'Search customers by name, company or phone...',
                      hintStyle: TextStyle(color: Colors.white54, fontSize: 12.5),
                      border: InputBorder.none,
                    ),
                  ),
                ),
              ],
            ),
          ),

          // 4 Metric cards
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            child: Row(
              children: [
                Expanded(child: _buildMetricCard('648', 'Total Clients', '↗ 18.2%', const Color(0xFF0D6EFD))),
                const SizedBox(width: 8),
                Expanded(child: _buildMetricCard('₹42.8L', 'Total Revenue', '↗ ₹6.4L', const Color(0xFF10B981))),
                const SizedBox(width: 8),
                Expanded(child: _buildMetricCard('84', 'VIP Tier', '13% share', const Color(0xFF8B5CF6))),
                const SizedBox(width: 8),
                Expanded(child: _buildMetricCard('12', 'At Risk', 'Re-engage', const Color(0xFFDC2626))),
              ],
            ),
          ),

          // Segments filter chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: [
                _buildSegmentChip('All Customers', 0),
                const SizedBox(width: 6),
                _buildSegmentChip('⭐ VIP / High Value', 1),
                const SizedBox(width: 6),
                _buildSegmentChip('🟢 Active Retained', 2),
                const SizedBox(width: 6),
                _buildSegmentChip('⚠️ Churn Risk', 3),
              ],
            ),
          ),
          const SizedBox(height: 8),

          // Customers List
          Expanded(
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: filtered.length,
              separatorBuilder: (_, __) => const SizedBox(height: 12),
              itemBuilder: (context, index) {
                final c = filtered[index];
                return InkWell(
                  onTap: () => context.push('/customers/detail/${c['id']}'),
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            CircleAvatar(
                              radius: 20,
                              backgroundColor: const Color(0xFFDBEAFE),
                              child: Text(c['name'].substring(0, 1), style: const TextStyle(color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold, fontSize: 16)),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(c['name'], style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                                  Text('${c['company']} • ${c['phone']}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                                ],
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: c['status'] == 'At Risk' ? const Color(0xFFFEE2E2) : const Color(0xFFDCFCE7),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                c['tag'],
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.bold,
                                  color: c['status'] == 'At Risk' ? const Color(0xFFDC2626) : const Color(0xFF166534),
                                ),
                              ),
                            ),
                          ],
                        ),
                        const Divider(height: 18),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text('${c['orders']} Orders Completed', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                            Text(c['totalSpent'], style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w900, color: Color(0xFF0D6EFD))),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Row(
                              children: [
                                const Icon(Icons.star_rounded, size: 16, color: Color(0xFFFFC107)),
                                const SizedBox(width: 4),
                                Text('${c['rating']} CSAT Score', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                              ],
                            ),
                            Row(
                              children: [
                                IconButton(
                                  icon: const Icon(Icons.chat_bubble_outline_rounded, size: 18, color: Color(0xFF25D366)),
                                  padding: EdgeInsets.zero,
                                  constraints: const BoxConstraints(),
                                  onPressed: () => context.push('/whatsapp/chat/1'),
                                ),
                                const SizedBox(width: 12),
                                IconButton(
                                  icon: const Icon(Icons.feedback_outlined, size: 18, color: Color(0xFF0D6EFD)),
                                  padding: EdgeInsets.zero,
                                  constraints: const BoxConstraints(),
                                  onPressed: () => context.push('/customers/feedback/${c['id']}'),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        ],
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

  Widget _buildSegmentChip(String label, int idx) {
    final isSelected = _selectedSegment == idx;
    return InkWell(
      onTap: () => setState(() => _selectedSegment = idx),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFF0D6EFD) : Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: isSelected ? const Color(0xFF0D6EFD) : const Color(0xFFE2E8F0)),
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
// Set_13 Screen: Customer 360 Detail Profile
// ==========================================================
class Customer360DetailScreen extends StatelessWidget {
  final String customerId;
  const Customer360DetailScreen({super.key, required this.customerId});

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
                      IconButton(
                        icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                      const Icon(Icons.edit_outlined, color: Colors.white, size: 22),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      const CircleAvatar(
                        radius: 26,
                        backgroundColor: Color(0xFF0D6EFD),
                        child: Text('RG', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 18)),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                const Text('Rajesh Gupta', style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)),
                                const SizedBox(width: 8),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(color: const Color(0xFF8B5CF6), borderRadius: BorderRadius.circular(6)),
                                  child: const Text('VIP Client', style: TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 2),
                            const Text('Gupta Enterprises • Pune', style: TextStyle(color: Colors.white70, fontSize: 12)),
                          ],
                        ),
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
                  // Financial Overview
                  Row(
                    children: [
                      Expanded(child: _buildKpiBox('₹4,85,000', 'Lifetime Value', const Color(0xFF10B981))),
                      const SizedBox(width: 8),
                      Expanded(child: _buildKpiBox('14', 'Deals Closed', const Color(0xFF0D6EFD))),
                      const SizedBox(width: 8),
                      Expanded(child: _buildKpiBox('184', 'AI Chats', const Color(0xFF8B5CF6))),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Customer Details Box
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      children: [
                        _buildRow('Official Phone', '+91 98201 12345'),
                        const Divider(height: 16),
                        _buildRow('Email Address', 'rajesh@guptagroup.in'),
                        const Divider(height: 16),
                        _buildRow('Assigned Branch', 'Pune–Kothrud Branch'),
                        const Divider(height: 16),
                        _buildRow('Primary Manager', 'Arjun Mehta'),
                        const Divider(height: 16),
                        _buildRow('Customer Since', 'Jan 15, 2025'),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Quick Action Buttons
                  Row(
                    children: [
                      Expanded(
                        child: ElevatedButton.icon(
                          onPressed: () => context.push('/whatsapp/chat/1'),
                          icon: const Icon(Icons.chat_bubble_rounded, color: Colors.white, size: 16),
                          label: const Text('WhatsApp Chat', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13)),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF25D366),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => context.push('/customers/feedback/1'),
                          icon: const Icon(Icons.star_outline_rounded, color: Color(0xFF0D6EFD), size: 16),
                          label: const Text('CSAT Feedback', style: TextStyle(color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold, fontSize: 13)),
                          style: OutlinedButton.styleFrom(
                            side: const BorderSide(color: Color(0xFF0D6EFD)),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildKpiBox(String val, String title, Color color) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(val, style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: color)),
          const SizedBox(height: 2),
          Text(title, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
        ],
      ),
    );
  }

  Widget _buildRow(String label, String val) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B))),
        Text(val, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.bold)),
      ],
    );
  }
}

// ==========================================================
// Set_13 Screen: Customer Feedback & CSAT Review
// ==========================================================
class CustomerFeedbackScreen extends StatelessWidget {
  final String customerId;
  const CustomerFeedbackScreen({super.key, required this.customerId});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: const Text('Customer Feedback & CSAT', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF131B2E) : Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
              ),
              child: Column(
                children: [
                  const Text('Overall Satisfaction (CSAT)', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: List.generate(5, (index) => const Icon(Icons.star_rounded, color: Color(0xFFFFC107), size: 36)),
                  ),
                  const SizedBox(height: 4),
                  const Text('5.0 / 5.0 (Excellent)', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF10B981))),
                ],
              ),
            ),
            const SizedBox(height: 16),
            const Text('Recent Feedback Comments', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
            const SizedBox(height: 8),
            _buildCommentCard('“Instant WhatsApp reply helped me clear doubts at midnight. Very impressive bot!”', 'Rajesh Gupta • 2 days ago'),
            const SizedBox(height: 10),
            _buildCommentCard('“Site visit coordinator was on time and explained all flat specs clearly.”', 'Meera Kulkarni • May 20, 2026'),
          ],
        ),
      ),
    );
  }

  Widget _buildCommentCard(String comment, String author) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(comment, style: const TextStyle(fontSize: 12.5, fontStyle: FontStyle.italic)),
          const SizedBox(height: 6),
          Text(author, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_13 Screen: Customer Broadcast Campaigns
// ==========================================================
class CustomerCampaignsScreen extends StatelessWidget {
  const CustomerCampaignsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: const Text('Broadcast & Campaigns', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _buildCampaignCard('Ganesh Chaturthi Festive Greetings', 'Sent to 648 Customers • 98.4% Delivered', 'Completed', const Color(0xFF10B981)),
          const SizedBox(height: 12),
          _buildCampaignCard('New Tower Launch Exclusive Pre-booking', 'Sent to 84 VIP Clients • 42 Leads Captured', 'Active', const Color(0xFF0D6EFD)),
          const SizedBox(height: 12),
          _buildCampaignCard('Mid-Year Maintenance & Support Check', 'Scheduled for June 1, 2026', 'Scheduled', const Color(0xFFD97706)),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {
          ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Campaign builder opened!')));
        },
        backgroundColor: const Color(0xFF0D6EFD),
        icon: const Icon(Icons.add, color: Colors.white),
        label: const Text('Create Campaign', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
      ),
    );
  }

  Widget _buildCampaignCard(String title, String stats, String status, Color col) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(title, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(color: col.withOpacity(0.12), borderRadius: BorderRadius.circular(6)),
                child: Text(status, style: TextStyle(color: col, fontSize: 10, fontWeight: FontWeight.bold)),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(stats, style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
        ],
      ),
    );
  }
}
