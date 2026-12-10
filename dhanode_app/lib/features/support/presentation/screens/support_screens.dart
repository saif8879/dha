import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

export 'create_support_ticket_screen.dart';

// ==============================================================================
// SCREEN 103 (Set 23 - Image 2): Help & Support Screen
// ==============================================================================
class HelpAndSupportScreen extends StatelessWidget {
  const HelpAndSupportScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(icon: const Icon(Icons.arrow_back, color: Colors.white), onPressed: () => context.pop()),
        title: const Text('Help & Support', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFF0D6EFD), borderRadius: BorderRadius.circular(8)),
            child: const Text('99 / 120', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Hero Search Card
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(colors: [Color(0xFF0D6EFD), Color(0xFF0A1B39)], begin: Alignment.topLeft, end: Alignment.bottomRight),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('How can we help?', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: Colors.white)),
                    const SizedBox(height: 4),
                    const Text('Search for help articles, setup guides or get in touch with our support team.', style: TextStyle(fontSize: 11, color: Colors.white70)),
                    const SizedBox(height: 14),
                    TextField(
                      decoration: InputDecoration(
                        hintText: 'Search help articles, topics or keywords...',
                        prefixIcon: const Icon(Icons.search_rounded, color: Color(0xFF64748B)),
                        filled: true,
                        fillColor: Colors.white,
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Quick Help Grid
              const Text('Quick Help', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF0F172A))),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(child: _buildQuickTile(Icons.rocket_launch_rounded, 'Getting Started')),
                  const SizedBox(width: 8),
                  Expanded(child: _buildQuickTile(Icons.chat_rounded, 'WhatsApp Setup')),
                  const SizedBox(width: 8),
                  Expanded(child: _buildQuickTile(Icons.smart_toy_rounded, 'Train Your AI')),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(child: _buildQuickTile(Icons.people_alt_rounded, 'Leads & Assign')),
                  const SizedBox(width: 8),
                  Expanded(child: _buildQuickTile(Icons.credit_card_rounded, 'Billing & Credits')),
                  const SizedBox(width: 8),
                  Expanded(child: _buildQuickTile(Icons.campaign_rounded, 'Meta Ads')),
                ],
              ),
              const SizedBox(height: 20),

              // Contact Support Row
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Row(
                  children: [
                    Expanded(child: _buildContactCol(Icons.chat_bubble_outline, 'Live Chat', 'Online', const Color(0xFF16A34A))),
                    const VerticalDivider(width: 1),
                    Expanded(child: _buildContactCol(Icons.mail_outline_rounded, 'Email Support', 'We reply fast', const Color(0xFF0D6EFD))),
                    const VerticalDivider(width: 1),
                    Expanded(child: _buildContactCol(Icons.phone_outlined, 'Call Us', '+91 89201 23456', const Color(0xFF0F172A))),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Create Ticket Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/support/ticket-detail'),
                  icon: const Icon(Icons.confirmation_number_outlined, color: Colors.white, size: 18),
                  label: const Text('Create Support Ticket', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF0D6EFD), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildQuickTile(IconData icon, String label) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12), border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Column(
        children: [
          Icon(icon, color: const Color(0xFF0D6EFD), size: 20),
          const SizedBox(height: 6),
          Text(label, textAlign: TextAlign.center, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFF0F172A))),
        ],
      ),
    );
  }

  Widget _buildContactCol(IconData icon, String title, String sub, Color subColor) {
    return Column(
      children: [
        Icon(icon, color: const Color(0xFF0D6EFD), size: 20),
        const SizedBox(height: 4),
        Text(title, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFF0F172A))),
        Text(sub, style: TextStyle(fontSize: 9, color: subColor, fontWeight: FontWeight.w600)),
      ],
    );
  }
}

// ==============================================================================
// SCREEN 104 (Set 23 - Image 3): Training Booked Success Screen
// ==============================================================================
class TrainingBookedSuccessScreen extends StatelessWidget {
  const TrainingBookedSuccessScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        automaticallyImplyLeading: false,
        title: const Text('Training Booked!', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFF0D6EFD), borderRadius: BorderRadius.circular(8)),
            child: const Text('101', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Column(
            children: [
              const CircleAvatar(radius: 46, backgroundColor: Color(0xFFDBEAFE), child: Icon(Icons.video_camera_front_rounded, color: Color(0xFF0D6EFD), size: 48)),
              const SizedBox(height: 20),
              const Text('Training Booked!', style: TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: Color(0xFF0F172A))),
              const SizedBox(height: 4),
              const Text('Your training session has been confirmed.', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              const SizedBox(height: 24),

              // Details List Box
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  children: [
                    Row(children: [Icon(Icons.star_rounded, color: Color(0xFF0D6EFD), size: 18), SizedBox(width: 10), Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('Training', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))), Text('Product Walkthrough', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF0F172A)))])]),
                    Divider(height: 20),
                    Row(children: [Icon(Icons.calendar_month_rounded, color: Color(0xFF0D6EFD), size: 18), SizedBox(width: 10), Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('Date & Time', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))), Text('Tuesday, 27 May 2025 (11:00 AM)', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF0F172A)))])]),
                    Divider(height: 20),
                    Row(children: [Icon(Icons.person_rounded, color: Color(0xFF0D6EFD), size: 18), SizedBox(width: 10), Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('Trainer', style: TextStyle(fontSize: 10, color: Color(0xFF64748B))), Text('Ananya Sharma', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Color(0xFF0F172A)))])]),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Action Buttons
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/more/my-trainings'),
                  icon: const Icon(Icons.school_rounded, color: Colors.white, size: 18),
                  label: const Text('View My Trainings', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
                  style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF0D6EFD), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12))),
                ),
              ),
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: OutlinedButton(
                  onPressed: () => context.go('/dashboard'),
                  style: OutlinedButton.styleFrom(side: const BorderSide(color: Color(0xFF0D6EFD)), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12))),
                  child: const Text('Back to Dashboard', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Color(0xFF0D6EFD))),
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
// SCREEN 105 (Set 23 - Image 4): My Training Sessions Screen
// ==============================================================================
class MyTrainingSessionsScreen extends StatelessWidget {
  const MyTrainingSessionsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(icon: const Icon(Icons.arrow_back, color: Colors.white), onPressed: () => context.pop()),
        title: const Text('My Training Sessions', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFF0D6EFD), borderRadius: BorderRadius.circular(8)),
            child: const Text('102', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Session Item 1
              _buildSessionCard('Product Walkthrough', '27 May 2025 • 11:00 AM', 'Ananya Sharma', 'Starts in 2 days', true),
              const SizedBox(height: 12),

              // Session Item 2
              _buildSessionCard('AI Training Setup', '03 Jun 2025 • 03:00 PM', 'Ananya Sharma', 'Upcoming', false),
              const SizedBox(height: 24),

              // Book Another Button
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/more/book-training'),
                  icon: const Icon(Icons.add_rounded, color: Colors.white, size: 18),
                  label: const Text('Book Another Training', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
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

  Widget _buildSessionCard(String title, String time, String trainer, String badge, bool isSoon) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Color(0xFF0F172A)))),
              Container(padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3), decoration: BoxDecoration(color: isSoon ? const Color(0xFFEFF6FF) : const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(8)), child: Text(badge, style: TextStyle(fontSize: 9, fontWeight: FontWeight.bold, color: isSoon ? const Color(0xFF0D6EFD) : const Color(0xFF64748B)))),
            ],
          ),
          const SizedBox(height: 4),
          Text(time, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
          Text('Trainer: $trainer', style: const TextStyle(fontSize: 10, color: Color(0xFF0D6EFD))),
          const Divider(height: 20),
          Row(
            children: [
              Expanded(child: OutlinedButton.icon(onPressed: () {}, icon: const Icon(Icons.video_call_rounded, size: 16), label: const Text('Join Call', style: TextStyle(fontSize: 11)))),
              const SizedBox(width: 8),
              Expanded(child: OutlinedButton(onPressed: () {}, child: const Text('Reschedule', style: TextStyle(fontSize: 11)))),
            ],
          ),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 106 (Set 23 - Image 5): Support Ticket Details Screen
// ==============================================================================
class SupportTicketDetailsScreen extends StatelessWidget {
  const SupportTicketDetailsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(icon: const Icon(Icons.arrow_back, color: Colors.white), onPressed: () => context.pop()),
        title: const Text('Ticket #DHN-24817', style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(color: const Color(0xFF0D6EFD), borderRadius: BorderRadius.circular(8)),
            child: const Text('104 / 150', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: Column(
          children: [
            // Status Header Box
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
              color: Colors.white,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Row(children: [Text('Status: ', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))), Text('In Progress', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Color(0xFF0D6EFD)))]),
                  Row(children: [const Text('Priority: ', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))), Container(padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2), decoration: BoxDecoration(color: const Color(0xFFFFEDD5), borderRadius: BorderRadius.circular(4)), child: const Text('Medium', style: TextStyle(fontSize: 9, fontWeight: FontWeight.bold, color: Color(0xFFEA580C))))]),
                ],
              ),
            ),

            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Subject: WhatsApp messages not syncing', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Color(0xFF0F172A))),
                    const SizedBox(height: 16),

                    // Chat Timeline
                    _buildMsgBubble('Rajesh Patel', 'Hi team, WhatsApp messages are not syncing from yesterday evening. Please check and help resolve this.', '24 May, 10:31 AM', false),
                    const SizedBox(height: 12),
                    _buildMsgBubble('Meera (Support)', 'Hi Rajesh, thanks for reaching out. We are looking into this issue.', '24 May, 10:47 AM', true),
                    const SizedBox(height: 12),
                    _buildMsgBubble('Meera (Support)', 'This issue has been identified and a fix has been deployed. Please try again.', '24 May, 11:12 AM', true),
                    const SizedBox(height: 12),
                    _buildMsgBubble('Rajesh Patel', 'Working now. Thanks for the quick support!', '24 May, 11:28 AM', false),
                  ],
                ),
              ),
            ),

            // Reply Box Bottom
            Container(
              padding: const EdgeInsets.all(12),
              decoration: const BoxDecoration(color: Colors.white, border: Border(top: BorderSide(color: Color(0xFFE2E8F0)))),
              child: Row(
                children: [
                  IconButton(icon: const Icon(Icons.attach_file_rounded, color: Color(0xFF64748B)), onPressed: () {}),
                  Expanded(child: TextField(decoration: InputDecoration(hintText: 'Type your message...', border: OutlineInputBorder(borderRadius: BorderRadius.circular(20))))),
                  const SizedBox(width: 8),
                  IconButton(icon: const Icon(Icons.send_rounded, color: Color(0xFF0D6EFD)), onPressed: () {}),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMsgBubble(String name, String text, String time, bool isSupport) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: isSupport ? const Color(0xFFEFF6FF) : Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: isSupport ? const Color(0xFFBFDBFE) : const Color(0xFFE2E8F0))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [Text(name, style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: isSupport ? const Color(0xFF0D6EFD) : const Color(0xFF0F172A))), Text(time, style: const TextStyle(fontSize: 9, color: Color(0xFF64748B)))]),
          const SizedBox(height: 4),
          Text(text, style: const TextStyle(fontSize: 11, color: Color(0xFF0F172A))),
        ],
      ),
    );
  }
}
