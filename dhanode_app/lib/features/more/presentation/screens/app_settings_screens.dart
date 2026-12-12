import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/network/api_exceptions.dart';
import '../../../../core/widgets/coming_soon_sheet.dart';
import '../../data/app_data_repository.dart';
import '../../data/privacy_repository.dart';

// ==============================================================================
// SCREEN 098 (Set 22 - Image 2): App Notifications Screen
// ==============================================================================
class AppNotificationsScreen extends StatefulWidget {
  const AppNotificationsScreen({super.key});

  @override
  State<AppNotificationsScreen> createState() => _AppNotificationsScreenState();
}

class _AppNotificationsScreenState extends State<AppNotificationsScreen> {
  int _selectedFilter = 0; // 0: All, 1: Unread

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Notifications',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          TextButton(
            onPressed: () {},
            child: const Text('Mark all as read',
                style: TextStyle(
                    color: Color(0xFF60A5FA),
                    fontSize: 11,
                    fontWeight: FontWeight.bold)),
          ),
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('95 / 120',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Filter Switch Row
              Row(
                children: [
                  Expanded(
                    child: InkWell(
                      onTap: () => setState(() => _selectedFilter = 0),
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        decoration: BoxDecoration(
                            color: _selectedFilter == 0
                                ? const Color(0xFF0D6EFD)
                                : Colors.white,
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFFE2E8F0))),
                        child: Center(
                            child: Text('All',
                                style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: _selectedFilter == 0
                                        ? Colors.white
                                        : const Color(0xFF64748B)))),
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: InkWell(
                      onTap: () => setState(() => _selectedFilter = 1),
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        decoration: BoxDecoration(
                            color: _selectedFilter == 1
                                ? const Color(0xFF0D6EFD)
                                : Colors.white,
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFFE2E8F0))),
                        child: Center(
                            child: Text('Unread (4)',
                                style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: _selectedFilter == 1
                                        ? Colors.white
                                        : const Color(0xFF64748B)))),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),

              // Today Notifications
              const Text('Today',
                  style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF64748B))),
              const SizedBox(height: 10),
              _buildNotifCard(
                  'New HOT lead: Rohan Mehta',
                  'Rohan Mehta from Pune is very interested in Premium Plan. Follow up now!',
                  '10:24 AM',
                  Icons.whatshot_rounded,
                  const Color(0xFFDC2626),
                  true),
              const SizedBox(height: 10),
              _buildNotifCard(
                  'Low credit warning',
                  'Your account balance is ₹1,250. Recharge soon to avoid interruptions.',
                  '09:15 AM',
                  Icons.warning_amber_rounded,
                  const Color(0xFFEA580C),
                  true),
              const SizedBox(height: 10),
              _buildNotifCard(
                  'Campaign approved & live',
                  'Your campaign "Monsoon Offer 2025" is now live and reaching audience.',
                  '08:40 AM',
                  Icons.campaign_rounded,
                  const Color(0xFF16A34A),
                  true),
              const SizedBox(height: 10),
              _buildNotifCard(
                  'WhatsApp disconnected',
                  'Your WhatsApp Business number is disconnected. Reconnect to continue.',
                  '08:10 AM',
                  Icons.chat_rounded,
                  const Color(0xFF0D6EFD),
                  true),
              const SizedBox(height: 20),

              // Earlier Notifications
              const Text('Earlier',
                  style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF64748B))),
              const SizedBox(height: 10),
              _buildNotifCard(
                  'AI training completed',
                  'Your custom AI model is trained and ready to generate better leads.',
                  'Yesterday, 06:30 PM',
                  Icons.memory_rounded,
                  const Color(0xFF9333EA),
                  false),
              const SizedBox(height: 10),
              _buildNotifCard(
                  'Employee assigned lead',
                  'Priya Sharma has been assigned lead Neha Kapoor.',
                  'Yesterday, 04:20 PM',
                  Icons.person_add_rounded,
                  const Color(0xFF0D6EFD),
                  false),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildNotifCard(String title, String body, String time, IconData icon,
      Color iconColor, bool isUnread) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
              color: isUnread
                  ? const Color(0xFFBFDBFE)
                  : const Color(0xFFE2E8F0))),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          CircleAvatar(
              radius: 18,
              backgroundColor: iconColor.withOpacity(0.1),
              child: Icon(icon, color: iconColor, size: 18)),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                        child: Text(title,
                            style: TextStyle(
                                fontSize: 13,
                                fontWeight: isUnread
                                    ? FontWeight.bold
                                    : FontWeight.w600,
                                color: const Color(0xFF0F172A)))),
                    Text(time,
                        style: const TextStyle(
                            fontSize: 9, color: Color(0xFF64748B))),
                  ],
                ),
                const SizedBox(height: 4),
                Text(body,
                    style: const TextStyle(
                        fontSize: 11, color: Color(0xFF64748B))),
              ],
            ),
          ),
          if (isUnread) ...[
            const SizedBox(width: 6),
            const CircleAvatar(radius: 4, backgroundColor: Color(0xFF0D6EFD)),
          ],
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 099 (Set 22 - Image 3): Notification Preferences Screen
// ==============================================================================
class NotificationPreferencesScreen extends StatefulWidget {
  const NotificationPreferencesScreen({super.key});

  @override
  State<NotificationPreferencesScreen> createState() =>
      _NotificationPreferencesScreenState();
}

class _NotificationPreferencesScreenState
    extends State<NotificationPreferencesScreen> {
  bool _newLead = true;
  bool _hotLead = true;
  bool _warmLead = true;
  bool _coldLead = true;
  bool _wonLead = true;
  bool _leadStatusChanged = true;
  bool _leadAssigned = true;
  bool _newMsg = true;
  bool _waDisconnected = true;
  bool _aiEscalation = true;
  bool _push = true;
  bool _email = true;
  bool _waNotif = false;
  bool _loading = true;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  bool _enabled(dynamic value, bool fallback) {
    if (value == null) return fallback;
    return value == true || value == 1 || value == '1';
  }

  Future<void> _load() async {
    try {
      final rows = await AppDataRepository().notificationPreferences();
      final byType = {
        for (final row in rows) '${row['notification_type']}': row
      };
      bool event(String type, bool fallback) =>
          _enabled(byType[type]?['in_app_enabled'], fallback);
      if (mounted)
        setState(() {
          _newLead = event('new_lead', true);
          _hotLead = event('hot_lead', true);
          _warmLead = event('warm_lead', true);
          _coldLead = event('cold_lead', true);
          _wonLead = event('lead_won', true);
          _leadStatusChanged = event('lead_status_changed', true);
          _leadAssigned = event('lead_assigned', true);
          _newMsg = event('new_message', true);
          _waDisconnected = event('whatsapp_disconnected', true);
          _aiEscalation = event('ai_escalation', true);
          final sample = rows.isEmpty ? null : rows.first;
          _push = _enabled(sample?['push_enabled'], true);
          _email = _enabled(sample?['email_enabled'], true);
          _waNotif = _enabled(sample?['whatsapp_enabled'], false);
        });
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Could not load preferences: $error')));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _save() async {
    setState(() => _saving = true);
    try {
      final events = <String, bool>{
        'new_lead': _newLead,
        'hot_lead': _hotLead,
        'warm_lead': _warmLead,
        'cold_lead': _coldLead,
        'lead_won': _wonLead,
        'lead_status_changed': _leadStatusChanged,
        'lead_assigned': _leadAssigned,
        'new_message': _newMsg,
        'whatsapp_disconnected': _waDisconnected,
        'ai_escalation': _aiEscalation,
      };
      await AppDataRepository().updateNotificationPreferences(events.entries
          .map((entry) => <String, dynamic>{
                'notification_type': entry.key,
                'in_app_enabled': entry.value,
                'push_enabled': _push,
                'email_enabled': _email,
                'whatsapp_enabled': _waNotif,
              })
          .toList());
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Notification preferences saved.')));
      context.pop();
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Notification Preferences',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Grid of Categories
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFE2E8F0))),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Leads',
                              style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A))),
                          _buildSwitchTile('New Lead', _newLead,
                              (v) => setState(() => _newLead = v)),
                          _buildSwitchTile('Hot Lead', _hotLead,
                              (v) => setState(() => _hotLead = v)),
                          _buildSwitchTile('Warm Lead', _warmLead,
                              (v) => setState(() => _warmLead = v)),
                          _buildSwitchTile('Cold Lead', _coldLead,
                              (v) => setState(() => _coldLead = v)),
                          _buildSwitchTile('Won Lead', _wonLead,
                              (v) => setState(() => _wonLead = v)),
                          _buildSwitchTile('Other Status Changes', _leadStatusChanged,
                              (v) => setState(() => _leadStatusChanged = v)),
                          _buildSwitchTile('Lead Assigned', _leadAssigned,
                              (v) => setState(() => _leadAssigned = v)),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFE2E8F0))),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('WhatsApp & AI',
                              style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A))),
                          _buildSwitchTile('New Message', _newMsg,
                              (v) => setState(() => _newMsg = v)),
                          _buildSwitchTile('Disconnected', _waDisconnected,
                              (v) => setState(() => _waDisconnected = v)),
                          _buildSwitchTile('AI Escalation', _aiEscalation,
                              (v) => setState(() => _aiEscalation = v)),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),

              // Delivery Channels Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Delivery Channels',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    const SizedBox(height: 10),
                    Wrap(
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Checkbox(
                            value: _push,
                            onChanged: (v) => setState(() => _push = v!)),
                        const Text('Push', style: TextStyle(fontSize: 12)),
                        const SizedBox(width: 16),
                        Checkbox(
                            value: _email,
                            onChanged: (v) => setState(() => _email = v!)),
                        const Text('Email', style: TextStyle(fontSize: 12)),
                        const SizedBox(width: 16),
                        Checkbox(
                            value: _waNotif,
                            onChanged: (v) => setState(() => _waNotif = v!)),
                        const Text('WhatsApp', style: TextStyle(fontSize: 12)),
                      ],
                    ),
                    const Text(
                      'Lead alerts are shown in the app. Device push, email and WhatsApp delivery require a configured delivery service.',
                      style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Save Button
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton(
                  onPressed: _loading || _saving ? null : _save,
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12))),
                  child: const Text('Save Preferences',
                      style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: Colors.white)),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSwitchTile(
      String label, bool value, ValueChanged<bool> onChanged) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(child: Text(label,
              style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)))),
          Switch(
              value: value,
              onChanged: _loading || _saving ? null : onChanged,
              activeColor: const Color(0xFF0D6EFD)),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 100 (Set 22 - Image 4): App Settings Main Screen
// ==============================================================================
class AppSettingsMainScreen extends StatelessWidget {
  const AppSettingsMainScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Settings',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('97 / 120',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              // User Profile Header Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Row(
                  children: [
                    const CircleAvatar(
                        radius: 26,
                        backgroundColor: Color(0xFFDBEAFE),
                        child: Text('RP',
                            style: TextStyle(
                                fontSize: 18,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0D6EFD)))),
                    const SizedBox(width: 14),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Rajesh Patel',
                              style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w900,
                                  color: Color(0xFF0F172A))),
                          Text('Business Owner • Mumbai Main',
                              style: TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    OutlinedButton(
                        onPressed: () => showComingSoonSheet(
                              context,
                              feature: 'Profile editing',
                            ),
                        style: OutlinedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 10, vertical: 4)),
                        child:
                            const Text('Edit', style: TextStyle(fontSize: 11))),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Options Group 1
              Container(
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    _buildSettingsTile(
                        context,
                        Icons.security_rounded,
                        'Account & Security',
                        '',
                        () => showComingSoonSheet(
                              context,
                              feature: 'Account & Security',
                            )),
                    const Divider(height: 1),
                    _buildSettingsTile(
                        context,
                        Icons.storefront_rounded,
                        'Business & Branches',
                        '',
                        () => showComingSoonSheet(
                              context,
                              feature: 'Business & Branches',
                            )),
                    const Divider(height: 1),
                    _buildSettingsTile(
                        context,
                        Icons.people_outline_rounded,
                        'Employees & Roles',
                        '',
                        () => showComingSoonSheet(
                              context,
                              feature: 'Employees & Roles',
                            )),
                    const Divider(height: 1),
                    _buildSettingsTile(
                        context,
                        Icons.chat_rounded,
                        'WhatsApp Integration',
                        'Connected',
                        () => context.push('/whatsapp/connect')),
                    const Divider(height: 1),
                    _buildSettingsTile(
                        context,
                        Icons.memory_rounded,
                        'AI Model & Training',
                        '92% Trained',
                        () => context.push('/ai-studio/training')),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Options Group 2
              Container(
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    _buildSettingsTile(
                        context,
                        Icons.credit_card_rounded,
                        'Subscription & Billing',
                        '',
                        () => context.push('/billing/subscription-details')),
                    const Divider(height: 1),
                    _buildSettingsTile(
                        context,
                        Icons.notifications_none_rounded,
                        'Notifications',
                        '',
                        () => context.push('/more/notifications')),
                    const Divider(height: 1),
                    _buildSettingsTile(
                        context,
                        Icons.language_rounded,
                        'Language & Appearance',
                        '',
                        () => showComingSoonSheet(
                              context,
                              feature: 'Language & Appearance',
                            )),
                    const Divider(height: 1),
                    _buildSettingsTile(
                        context,
                        Icons.lock_outline_rounded,
                        'Data & Privacy',
                        '',
                        () => context.push('/more/data-privacy')),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Sign Out Button Card
              InkWell(
                // Really sign out (server session and saved tokens), like the
                // Sign Out entry on the More screen.
                onTap: () async {
                  await ProviderScope.containerOf(context, listen: false)
                      .read(authProvider.notifier)
                      .logout();
                  if (context.mounted) context.go('/welcome');
                },
                child: Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                      color: const Color(0xFFFEF2F2),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFFCA5A5))),
                  child: const Row(
                    children: [
                      Icon(Icons.logout_rounded,
                          color: Color(0xFFDC2626), size: 20),
                      SizedBox(width: 12),
                      Text('Sign Out',
                          style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFFDC2626))),
                      Spacer(),
                      Icon(Icons.chevron_right_rounded,
                          color: Color(0xFFDC2626)),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 20),
              const Text('App Version 1.0.0',
                  style: TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSettingsTile(BuildContext context, IconData icon, String title,
      String badge, VoidCallback onTap) {
    return Material(
      type: MaterialType.transparency,
      child: ListTile(
        onTap: onTap,
        leading: Icon(icon, color: const Color(0xFF0D6EFD), size: 20),
        title: Text(title,
            style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.bold,
                color: Color(0xFF0F172A))),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (badge.isNotEmpty)
              Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(10)),
                  child: Text(badge,
                      style: const TextStyle(
                          fontSize: 9,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD)))),
            const Icon(Icons.chevron_right_rounded, color: Color(0xFF94A3B8)),
          ],
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 101 (Set 22 - Image 5): Book Product Training Screen
// ==============================================================================
class BookProductTrainingScreen extends StatefulWidget {
  const BookProductTrainingScreen({super.key});

  @override
  State<BookProductTrainingScreen> createState() =>
      _BookProductTrainingScreenState();
}

class _BookProductTrainingScreenState extends State<BookProductTrainingScreen> {
  int _selectedType = 0; // 0: Walkthrough
  int _selectedTime = 0; // 0: 11:00 AM

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Book Product Training',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('100 / 120',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Hero Banner Box
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFBFDBFE))),
                child: const Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Get the most from Dhanode AI',
                        style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w900,
                            color: Color(0xFF0F172A))),
                    SizedBox(height: 4),
                    Text(
                        'Choose a training type, pick a time that works for you, and our experts will guide you.',
                        style:
                            TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // 1. Select Training Type
              const Text('1. Select training type',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 10),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _buildTypeTile(0, 'Product Walkthrough', '45 min'),
                    const SizedBox(width: 8),
                    _buildTypeTile(1, 'WhatsApp Automation', '60 min'),
                    const SizedBox(width: 8),
                    _buildTypeTile(2, 'AI Training Setup', '60 min'),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // 2 & 3: Date & Time Selector
              Row(
                children: [
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFE2E8F0))),
                      child: const Column(children: [
                        Text('May 2025',
                            style: TextStyle(
                                fontSize: 12, fontWeight: FontWeight.bold)),
                        SizedBox(height: 6),
                        Text('27 Tue',
                            style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.w900,
                                color: Color(0xFF0D6EFD)))
                      ]),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      children: [
                        _buildTimeChip(0, '11:00 AM'),
                        const SizedBox(height: 6),
                        _buildTimeChip(1, '2:30 PM'),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),

              // 4. Attendee Details Form
              const Text('4. Add attendee details',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 10),
              TextField(
                  decoration: InputDecoration(
                      labelText: 'Full name*',
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12)))),
              const SizedBox(height: 10),
              TextField(
                  decoration: InputDecoration(
                      labelText: 'Email address*',
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12)))),
              const SizedBox(height: 24),

              // Confirm Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.pop(),
                  icon: const Icon(Icons.calendar_month_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Confirm Training Call',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildTypeTile(int id, String title, String dur) {
    final bool isSelected = _selectedType == id;

    return InkWell(
      onTap: () => setState(() => _selectedType = id),
      child: Container(
        width: 130,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0),
              width: isSelected ? 2 : 1),
        ),
        child: Column(
          children: [
            Text(title,
                textAlign: TextAlign.center,
                style: const TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0F172A))),
            const SizedBox(height: 4),
            Text(dur,
                style: const TextStyle(fontSize: 10, color: Color(0xFF64748B))),
          ],
        ),
      ),
    );
  }

  Widget _buildTimeChip(int id, String time) {
    final bool isSelected = _selectedTime == id;

    return InkWell(
      onTap: () => setState(() => _selectedTime = id),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFF0D6EFD) : Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Center(
            child: Text(time,
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color:
                        isSelected ? Colors.white : const Color(0xFF64748B)))),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 102 (Set 23 - Image 1): Language & Appearance Screen
// ==============================================================================
class LanguageAndAppearanceScreen extends StatefulWidget {
  const LanguageAndAppearanceScreen({super.key});

  @override
  State<LanguageAndAppearanceScreen> createState() =>
      _LanguageAndAppearanceScreenState();
}

class _LanguageAndAppearanceScreenState
    extends State<LanguageAndAppearanceScreen> {
  int _selectedLang = 0; // 0: English
  int _selectedTheme = 1; // 1: Light
  int _selectedAccent = 0; // 0: Dhanode Blue
  bool _saving = false;

  Future<void> _saveAppearance() async {
    setState(() => _saving = true);
    try {
      const themes = ['system', 'light', 'dark'];
      const locales = ['en', 'hi', 'mr'];
      await AppDataRepository().updateAppearance(
        theme: themes[_selectedTheme],
        locale: locales[_selectedLang],
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Language and appearance saved.')));
      context.pop();
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Language & Appearance',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('98 / 120',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Language Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Language',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        _buildRadioLang(0, 'English'),
                        const SizedBox(width: 8),
                        _buildRadioLang(1, 'हिन्दी'),
                        const SizedBox(width: 8),
                        _buildRadioLang(2, 'मराठी'),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Appearance Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Appearance',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                            child: _buildThemeTile(
                                0, Icons.brightness_auto, 'System')),
                        const SizedBox(width: 8),
                        Expanded(
                            child: _buildThemeTile(
                                1, Icons.light_mode_outlined, 'Light')),
                        const SizedBox(width: 8),
                        Expanded(
                            child: _buildThemeTile(
                                2, Icons.dark_mode_outlined, 'Dark')),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Save Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: _saving ? null : _saveAppearance,
                  icon: const Icon(Icons.save_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Save Changes',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildRadioLang(int id, String label) {
    final bool isSelected = _selectedLang == id;

    return InkWell(
      onTap: () => setState(() => _selectedLang = id),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Text(label,
            style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: isSelected
                    ? const Color(0xFF0D6EFD)
                    : const Color(0xFF64748B))),
      ),
    );
  }

  Widget _buildThemeTile(int id, IconData icon, String label) {
    final bool isSelected = _selectedTheme == id;

    return InkWell(
      onTap: () => setState(() => _selectedTheme = id),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Column(
          children: [
            Icon(icon,
                color: isSelected
                    ? const Color(0xFF0D6EFD)
                    : const Color(0xFF64748B),
                size: 20),
            const SizedBox(height: 4),
            Text(label,
                style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: isSelected
                        ? const Color(0xFF0D6EFD)
                        : const Color(0xFF64748B))),
          ],
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 114 (Set 25 - Image 3): Connected Apps Integrations Screen
// ==============================================================================
class ConnectedAppsIntegrationsScreen extends StatelessWidget {
  const ConnectedAppsIntegrationsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Connected Apps',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('111',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Connected (3)',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 10),
              _buildAppCard(context, Icons.chat_rounded, 'WhatsApp Business',
                  '+91 98765 43210', true),
              const SizedBox(height: 8),
              _buildAppCard(context, Icons.facebook_rounded, 'Facebook',
                  'Connected to Dhanode Business', true),
              const SizedBox(height: 8),
              _buildAppCard(context, Icons.camera_alt_rounded, 'Instagram',
                  '@dhanode.ai', true),
              const SizedBox(height: 20),
              const Text('Available Apps (4)',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 10),
              _buildAppCard(context, Icons.calendar_today_rounded,
                  'Google Calendar', 'Sync your events and schedule', false),
              const SizedBox(height: 8),
              _buildAppCard(context, Icons.mail_outline_rounded, 'Gmail',
                  'Connect your email inbox', false),
              const SizedBox(height: 8),
              _buildAppCard(context, Icons.bolt_rounded, 'Zapier',
                  'Automate your workflows', false),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildAppCard(BuildContext context, IconData icon, String name,
      String sub, bool isConnected) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Row(
        children: [
          Icon(icon, color: const Color(0xFF0D6EFD), size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(name,
                    style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0F172A))),
                Text(sub,
                    style: const TextStyle(
                        fontSize: 10, color: Color(0xFF64748B))),
              ],
            ),
          ),
          OutlinedButton(
              onPressed: () {},
              style: OutlinedButton.styleFrom(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 10, vertical: 4)),
              child: Text(isConnected ? 'Manage' : 'Connect',
                  style: const TextStyle(fontSize: 10))),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 115 (Set 25 - Image 4): Export Your Data Screen
// ==============================================================================
/// Requests the user's data as one ZIP file, shows how far it is and opens the
/// download link when it is ready.
class ExportYourDataScreen extends ConsumerStatefulWidget {
  const ExportYourDataScreen({
    super.key,
    this.openUrl,
    this.pollInterval = const Duration(seconds: 5),
    this.maxPolls = 24,
  });

  /// Opens the download link. Defaults to the system browser.
  final Future<bool> Function(Uri uri)? openUrl;

  /// How often the status is checked while the export is being prepared, and
  /// how many times at most. After that the user refreshes by hand.
  final Duration pollInterval;
  final int maxPolls;

  @override
  ConsumerState<ExportYourDataScreen> createState() =>
      _ExportYourDataScreenState();
}

class _ExportYourDataScreenState extends ConsumerState<ExportYourDataScreen> {
  final _repository = PrivacyRepository();
  DataExport? _export;
  bool _loading = true;
  bool _busy = false;
  bool _includeSecurityLog = false;
  bool _pollingStopped = false;
  String? _error;
  String? _limitMessage;
  Timer? _pollTimer;
  int _polls = 0;
  bool _pollInFlight = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  void _show(DataExport? export) {
    setState(() => _export = export);
    if (export != null && export.isInProgress) {
      if (_pollTimer == null) _startPolling();
    } else {
      _stopPolling();
    }
  }

  void _startPolling() {
    _pollTimer?.cancel();
    _polls = 0;
    setState(() => _pollingStopped = false);
    _pollTimer = Timer.periodic(widget.pollInterval, (_) => _poll());
  }

  void _stopPolling({bool gaveUp = false}) {
    _pollTimer?.cancel();
    _pollTimer = null;
    if (mounted) setState(() => _pollingStopped = gaveUp);
  }

  Future<void> _poll() async {
    final current = _export;
    if (current == null || _pollInFlight || _busy) return;
    _pollInFlight = true;
    _polls++;
    try {
      final fresh = await _repository.export(current.id);
      if (mounted) _show(fresh);
    } catch (_) {
      // A missed check is fine: the next one, or the Refresh button, retries.
    } finally {
      _pollInFlight = false;
    }
    if (mounted && _pollTimer != null && _polls >= widget.maxPolls) {
      _stopPolling(gaveUp: true);
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final overview = await _repository.overview();
      if (!mounted) return;
      _show(overview.latestExport);
    } catch (error) {
      if (!mounted) return;
      setState(() => _error =
          'Could not load your exports. ${privacyErrorMessage(error)}');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _request(bool isOwner) async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
      _limitMessage = null;
    });
    try {
      final export = await _repository.requestExport(
          includeSecurityLog: isOwner && _includeSecurityLog);
      if (!mounted) return;
      _show(export);
    } on RateLimitException catch (error) {
      if (!mounted) return;
      setState(() => _limitMessage = error.message);
    } catch (error) {
      if (!mounted) return;
      setState(() => _error = privacyErrorMessage(error));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _refresh() async {
    final current = _export;
    if (current == null || _busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final fresh = await _repository.export(current.id);
      if (!mounted) return;
      _show(fresh);
      // A manual refresh gives automatic checking another round.
      if (fresh.isInProgress && _pollingStopped) _startPolling();
    } catch (error) {
      if (!mounted) return;
      setState(() => _error = privacyErrorMessage(error));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _download() async {
    final current = _export;
    if (current == null || _busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      // The link only works for a few minutes, so always fetch a new one.
      final fresh = await _repository.export(current.id);
      if (!mounted) return;
      _show(fresh);
      if (!fresh.isReady) return;
      final uri = PrivacyRepository.safeDownloadUri(fresh.downloadUrl);
      if (uri == null) {
        setState(() => _error =
            'The download link could not be opened. Please try again.');
        return;
      }
      final open = widget.openUrl ??
          (Uri uri) => launchUrl(uri, mode: LaunchMode.externalApplication);
      if (!await open(uri) && mounted) {
        setState(() => _error = 'Unable to open the download link.');
      }
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = privacyErrorMessage(error));
    } catch (_) {
      if (!mounted) return;
      setState(() => _error = 'Unable to open the download link.');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final export = _export;
    // Owner of the current business, or the server already said the last
    // export covered a business. The server ignores the switch for anyone else.
    final isOwner = isBusinessOwner(ref.watch(authProvider).user) ||
        (export?.includesBusiness ?? false);
    final inProgress = export?.isInProgress ?? false;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, color: Colors.white),
            onPressed: () => context.pop()),
        title: const Text('Export Your Data',
            style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w900,
                fontSize: 18)),
        actions: [
          Container(
            margin: const EdgeInsets.only(right: 16),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
                color: const Color(0xFF0D6EFD),
                borderRadius: BorderRadius.circular(8)),
            child: const Text('112',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text("What's inside",
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 10),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _ExportInfoLine(Icons.folder_zip_outlined,
                        'One ZIP file with spreadsheet (CSV) files and a README that explains each file.'),
                    _ExportInfoLine(Icons.person_outline_rounded,
                        'Your account: profile, sign-in sessions, devices, notification settings, support tickets and orders.'),
                    _ExportInfoLine(Icons.business_rounded,
                        'If you own a business: its profile and branches, team, leads, customers, WhatsApp, marketing, AI and billing records.'),
                    _ExportInfoLine(Icons.lock_outline_rounded,
                        'Not included: passwords, one-time codes, access keys of connected services and media files.'),
                    _ExportInfoLine(Icons.schedule_rounded,
                        'Preparing it can take a few minutes. The download stays available for 7 days.',
                        last: true),
                  ],
                ),
              ),
              if (isOwner) ...[
                const SizedBox(height: 16),
                // Material (not a coloured Container) so the tile's ink shows.
                Material(
                  color: Colors.white,
                  clipBehavior: Clip.antiAlias,
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                      side: const BorderSide(color: Color(0xFFE2E8F0))),
                  child: SwitchListTile(
                    key: const ValueKey('export-security-log-switch'),
                    value: _includeSecurityLog,
                    onChanged: _busy || inProgress
                        ? null
                        : (value) =>
                            setState(() => _includeSecurityLog = value),
                    title: const Text(
                        'Include business security log (staff IP addresses)',
                        style: TextStyle(
                            fontSize: 13, fontWeight: FontWeight.bold)),
                  ),
                ),
              ],
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: _loading || _busy || inProgress
                      ? null
                      : () => _request(isOwner),
                  icon: const Icon(Icons.download_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Request Export',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              if (_limitMessage != null) ...[
                const SizedBox(height: 16),
                _ExportNotice(
                  key: const ValueKey('export-limit-notice'),
                  title: 'Daily limit reached',
                  text: _limitMessage!,
                ),
              ],
              if (_error != null) ...[
                const SizedBox(height: 16),
                Text(_error!,
                    key: const ValueKey('export-error'),
                    style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFFDC2626))),
              ],
              const SizedBox(height: 24),
              if (_loading)
                const Center(child: CircularProgressIndicator())
              else if (export != null)
                _statusCard(export),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _statusCard(DataExport export) {
    final String title;
    final String text;
    final Color color;
    final IconData icon;
    if (export.isInProgress) {
      title = export.status == 'queued'
          ? 'Export requested'
          : 'Preparing your export';
      text = _pollingStopped
          ? 'This is taking longer than usual. Tap Refresh to check again.'
          : 'This can take a few minutes. You can leave this screen and come back later.';
      color = const Color(0xFF0D6EFD);
      icon = Icons.hourglass_top_rounded;
    } else if (export.isReady) {
      final until = formatPrivacyDate(export.expiresAt);
      title = 'Your export is ready';
      text = until.isEmpty
          ? 'Download it within 7 days.'
          : 'Available until $until.';
      color = const Color(0xFF16A34A);
      icon = Icons.check_circle_outline_rounded;
    } else if (export.isFailed) {
      final reason = (export.failureReason ?? '').trim();
      title = 'Export failed';
      text =
          '${reason.isEmpty ? 'The export could not be prepared.' : reason} Please request a new export.';
      color = const Color(0xFFDC2626);
      icon = Icons.error_outline_rounded;
    } else if (export.isExpired) {
      title = 'Export expired';
      text =
          'The download is no longer available. Request a new export to get a fresh copy.';
      color = const Color(0xFF64748B);
      icon = Icons.history_rounded;
    } else {
      title = 'Export status unknown';
      text = 'Tap Refresh to check again.';
      color = const Color(0xFF64748B);
      icon = Icons.help_outline_rounded;
    }
    final requested = formatPrivacyDate(export.createdAt);

    return Container(
      key: const ValueKey('export-status-card'),
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: color),
              const SizedBox(width: 10),
              Expanded(
                child: Text(title,
                    style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.bold,
                        color: color)),
              ),
              IconButton(
                  tooltip: 'Refresh',
                  onPressed: _busy ? null : _refresh,
                  icon: const Icon(Icons.refresh_rounded)),
            ],
          ),
          const SizedBox(height: 4),
          Text(text,
              style: const TextStyle(fontSize: 12, color: Color(0xFF475569))),
          if (requested.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
                'Requested on $requested'
                '${export.includeSecurityLog ? ' with the business security log' : ''}.',
                style:
                    const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
          ],
          if (export.isReady) ...[
            const SizedBox(height: 14),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton.icon(
                onPressed: _busy ? null : _download,
                icon: const Icon(Icons.file_download_outlined,
                    color: Colors.white, size: 18),
                label: const Text('Download (link valid 7 days)',
                    style:
                        TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF16A34A),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14))),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _ExportInfoLine extends StatelessWidget {
  const _ExportInfoLine(this.icon, this.text, {this.last = false});

  final IconData icon;
  final String text;
  final bool last;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: last ? 0 : 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: const Color(0xFF0D6EFD)),
          const SizedBox(width: 10),
          Expanded(
            child: Text(text,
                style:
                    const TextStyle(fontSize: 12, color: Color(0xFF475569))),
          ),
        ],
      ),
    );
  }
}

class _ExportNotice extends StatelessWidget {
  const _ExportNotice({super.key, required this.title, required this.text});

  final String title;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: const Color(0xFFFFFBEB),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFFCD34D))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title,
              style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF92400E))),
          const SizedBox(height: 4),
          Text(text,
              style: const TextStyle(fontSize: 12, color: Color(0xFF92400E))),
        ],
      ),
    );
  }
}
