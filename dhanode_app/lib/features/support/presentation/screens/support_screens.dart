import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

export 'create_support_ticket_screen.dart';
export 'support_ticket_screens.dart';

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
