import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_typography.dart';
import '../../../../core/widgets/dhanode_badge.dart';
import '../../../../core/widgets/dhanode_button.dart';
import '../../../../core/widgets/dhanode_card.dart';

// ==========================================
// Screen 086 & 088: AI Credits & Billing
// ==========================================
class BillingAndCreditsScreen extends StatelessWidget {
  const BillingAndCreditsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('AI Credits & Billing')),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Balance Card
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  gradient: DhanodeColors.primaryGradient,
                  borderRadius: BorderRadius.circular(20),
                  boxShadow: [
                    BoxShadow(
                        color: DhanodeColors.primary.withOpacity(0.3),
                        blurRadius: 16,
                        offset: const Offset(0, 6)),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Available AI Credits',
                        style: TextStyle(color: Colors.white70, fontSize: 13)),
                    const SizedBox(height: 6),
                    const Text('450 Credits',
                        style: TextStyle(
                            color: Colors.white,
                            fontSize: 32,
                            fontWeight: FontWeight.bold)),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                              color: Colors.white24,
                              borderRadius: BorderRadius.circular(20)),
                          child: const Text('Growth Plan • Active',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold)),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),
              Text('Purchase AI Credit Packs',
                  style: DhanodeTypography.headlineSmall(context)),
              const SizedBox(height: 12),
              _buildCreditPack(
                  context, 'Starter Pack', '500 Credits', '₹999', false),
              const SizedBox(height: 10),
              _buildCreditPack(context, 'Growth Booster (Popular)',
                  '2,000 Credits', '₹2,999', true),
              const SizedBox(height: 10),
              _buildCreditPack(context, 'Enterprise Scale', '10,000 Credits',
                  '₹9,999', false),
              const SizedBox(height: 24),
              Text('Recent Credit Usage',
                  style: DhanodeTypography.headlineSmall(context)),
              const SizedBox(height: 10),
              _buildUsageRow(context, 'WhatsApp AI Smart Replies (48 msgs)',
                  '-24 Credits', 'Today'),
              _buildUsageRow(context, 'AI Image Generation (Banner)',
                  '-2 Credits', 'Yesterday'),
              _buildUsageRow(context, 'Website Scrape AI Processing',
                  '-10 Credits', '23 Aug'),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildCreditPack(BuildContext context, String name, String credits,
      String price, bool isPopular) {
    return DhanodeCard(
      borderColor: isPopular ? DhanodeColors.primary : null,
      color: isPopular ? DhanodeColors.primaryLight.withOpacity(0.3) : null,
      padding: const EdgeInsets.all(16),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(name, style: DhanodeTypography.titleSmall(context)),
                  if (isPopular) ...[
                    const SizedBox(width: 8),
                    DhanodeBadge(
                        text: 'BEST VALUE',
                        type: BadgeType.primary,
                        isSmall: true),
                  ],
                ],
              ),
              const SizedBox(height: 4),
              Text(credits,
                  style: DhanodeTypography.headlineSmall(context)
                      .copyWith(color: DhanodeColors.primary)),
            ],
          ),
          DhanodeButton(
            text: price,
            width: 100,
            height: 40,
            onPressed: () {
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                    content: Text('Processing payment for $name ($price)...'),
                    backgroundColor: DhanodeColors.success),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildUsageRow(
      BuildContext context, String title, String amount, String date) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: DhanodeCard(
        padding: const EdgeInsets.all(12),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: DhanodeTypography.titleSmall(context)),
                Text(date, style: DhanodeTypography.labelSmall(context)),
              ],
            ),
            Text(amount,
                style: const TextStyle(
                    color: DhanodeColors.error, fontWeight: FontWeight.bold)),
          ],
        ),
      ),
    );
  }
}

// ==========================================
// Screen 095: Notifications Screen
// ==========================================
class NotificationsScreen extends StatelessWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final List<Map<String, String>> notifications = [
      {
        'title': '🔥 Hot Lead Captured',
        'body': 'New high-value lead from Meta Ads: Rajesh Khanna (₹45,000)',
        'time': '5m ago'
      },
      {
        'title': '💬 WhatsApp Inbound Inquiry',
        'body': 'Vikram Mehta asked about Enterprise pricing',
        'time': '20m ago'
      },
      {
        'title': '🤖 AI Knowledge Base Synced',
        'body': 'Website scrape job completed with 14 products',
        'time': '2h ago'
      },
      {
        'title': '💳 Monthly Plan Renewed',
        'body': 'Growth Plan active until next billing cycle',
        'time': '1d ago'
      },
    ];

    return Scaffold(
      appBar: AppBar(title: const Text('Notifications')),
      body: SafeArea(
        child: ListView.separated(
          padding: const EdgeInsets.all(16),
          itemCount: notifications.length,
          separatorBuilder: (_, __) => const SizedBox(height: 10),
          itemBuilder: (context, index) {
            final n = notifications[index];
            return DhanodeCard(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(n['title']!,
                          style: DhanodeTypography.titleSmall(context)),
                      Text(n['time']!,
                          style: DhanodeTypography.labelSmall(context)),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(n['body']!,
                      style: DhanodeTypography.bodyMedium(context)),
                ],
              ),
            );
          },
        ),
      ),
    );
  }
}

// ==========================================
// Screen 097: Settings & Appearance Screen
// ==========================================
class SettingsScreen extends ConsumerWidget {
  const SettingsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      appBar: AppBar(title: const Text('Settings & Preferences')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            ListTile(
              leading: const Icon(Icons.dark_mode_outlined,
                  color: DhanodeColors.primary),
              title: const Text('Appearance & Theme'),
              subtitle: Text(isDark ? 'Dark Mode' : 'Light Mode'),
              trailing: const Icon(Icons.arrow_forward_ios_rounded, size: 16),
              onTap: () {},
            ),
            const Divider(),
            ListTile(
              leading: const Icon(Icons.language_outlined,
                  color: DhanodeColors.primary),
              title: const Text('Language'),
              subtitle: const Text('English (India)'),
              trailing: const Icon(Icons.arrow_forward_ios_rounded, size: 16),
              onTap: () {},
            ),
            const Divider(),
            ListTile(
              leading: const Icon(Icons.notifications_active_outlined,
                  color: DhanodeColors.primary),
              title: const Text('Push Notifications'),
              subtitle: const Text('Instant lead alerts enabled'),
              trailing: Switch(
                  value: true,
                  activeColor: DhanodeColors.primary,
                  onChanged: (_) {}),
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================
// Screen 105: Security & 2FA Screen
// ==========================================
class SecurityScreen extends StatelessWidget {
  const SecurityScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Security & 2FA')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            ListTile(
              leading:
                  const Icon(Icons.lock_reset, color: DhanodeColors.primary),
              title: const Text('Change Password'),
              trailing: const Icon(Icons.arrow_forward_ios_rounded, size: 16),
              onTap: () {},
            ),
            const Divider(),
            ListTile(
              leading: const Icon(Icons.security, color: DhanodeColors.success),
              title: const Text('Two-Factor Authentication (2FA)'),
              subtitle: const Text('Protect account with Authenticator app'),
              trailing: Switch(
                  value: false,
                  activeColor: DhanodeColors.primary,
                  onChanged: (_) {}),
            ),
            const Divider(),
            ListTile(
              leading:
                  const Icon(Icons.devices, color: DhanodeColors.accentIndigo),
              title: const Text('Active Sessions'),
              subtitle: const Text('1 Android device, 1 Web session'),
              trailing: const Icon(Icons.arrow_forward_ios_rounded, size: 16),
              onTap: () {},
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================
// Screen 099 & 100: Help & Support Screen
// ==========================================
class SupportAndTrainingScreen extends StatelessWidget {
  const SupportAndTrainingScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Help & Support')),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            children: [
              DhanodeCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Book Group Product Onboarding',
                        style: DhanodeTypography.headlineSmall(context)),
                    const SizedBox(height: 6),
                    Text(
                        'Join a live product training session with our Dhanode AI specialists. Three group slots are available daily.',
                        style: DhanodeTypography.bodyMedium(context)),
                    const SizedBox(height: 12),
                    const Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        Chip(label: Text('12:00 PM')),
                        Chip(label: Text('3:00 PM')),
                        Chip(label: Text('6:00 PM')),
                      ],
                    ),
                    const SizedBox(height: 16),
                    DhanodeButton(
                      text: 'Choose Training Slot',
                      onPressed: () => context.push('/more/book-training'),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              DhanodeCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Raise Support Ticket',
                        style: DhanodeTypography.headlineSmall(context)),
                    const SizedBox(height: 6),
                    Text(
                        'Need help? Send us a ticket and read our answer in My Support Tickets.',
                        style: DhanodeTypography.bodyMedium(context)),
                    const SizedBox(height: 16),
                    DhanodeButton(
                      text: 'Create Support Ticket',
                      variant: ButtonVariant.outline,
                      onPressed: () => context.push('/support/create-ticket'),
                    ),
                    const SizedBox(height: 12),
                    DhanodeButton(
                      text: 'My Support Tickets',
                      onPressed: () => context.push('/support/tickets'),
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
}
