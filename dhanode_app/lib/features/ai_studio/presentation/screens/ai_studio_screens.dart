import 'dart:async';

import 'package:flutter/material.dart';
import '../widgets/generation_placeholder.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/network/api_exceptions.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/image_generation_repository.dart';
import '../../data/guided_training_repository.dart';
import '../widgets/generation_schedule_card.dart';
import '../providers/image_generation_jobs_provider.dart';
import 'image_schedule_history_screen.dart';

// ==========================================
// Screen 071: AI Content Studio Hub (Tab 3 Main)
// ==========================================
class AiStudioHubScreen extends ConsumerWidget {
  const AiStudioHubScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final user = ref.watch(authProvider).user;
    final normalizedRole =
        (user?.role ?? '').toLowerCase().replaceAll(' ', '_');
    final canUseMotionStudio = (user?.hasPermission('videos.view') ?? false) ||
        const ['business_owner', 'owner', 'branch_manager']
            .contains(normalizedRole);

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 30),
                      Row(
                        children: [
                          IconButton(
                            icon: const Icon(Icons.psychology_outlined,
                                color: Colors.white, size: 24),
                            onPressed: () =>
                                context.push('/ai-studio/training'),
                          ),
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
                                  child: const Text(
                                    '3',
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
                          const CircleAvatar(
                            radius: 16,
                            backgroundColor: Color(0xFFDBEAFE),
                            child: Icon(Icons.person,
                                color: Color(0xFF0D6EFD), size: 18),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  // Bot Training Hero Card
                  if (user?.hasPermission('ai_training.view') ?? false)
                    InkWell(
                      onTap: () => context.push('/ai-studio/training'),
                      borderRadius: BorderRadius.circular(16),
                      child: Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            colors: [Color(0xFF1E3A8A), Color(0xFF3B82F6)],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius: BorderRadius.circular(16),
                          boxShadow: [
                            BoxShadow(
                                color: const Color(0xFF0D6EFD).withOpacity(0.3),
                                blurRadius: 10,
                                offset: const Offset(0, 4)),
                          ],
                        ),
                        child: Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(10),
                              decoration: BoxDecoration(
                                color: Colors.white.withOpacity(0.2),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: const Icon(Icons.auto_awesome_rounded,
                                  color: Colors.white, size: 26),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: const [
                                  Text('AI Studio & Bot Training',
                                      style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 15,
                                          fontWeight: FontWeight.w800)),
                                  SizedBox(height: 2),
                                  Text(
                                      'Train your intelligent WhatsApp assistant with catalog & FAQs',
                                      style: TextStyle(
                                          color: Colors.white70,
                                          fontSize: 11.5)),
                                ],
                              ),
                            ),
                            const Icon(Icons.arrow_forward_ios_rounded,
                                color: Colors.white, size: 14),
                          ],
                        ),
                      ),
                    ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Creative AI Tools',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),

                  // Compact 2-column grid of Creative Tools
                  GridView.count(
                    crossAxisCount: 2,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    crossAxisSpacing: 10,
                    mainAxisSpacing: 10,
                    childAspectRatio: 1.72,
                    children: [
                      if (user?.hasPermission('images.view') ?? false)
                        _buildToolCard(
                          context,
                          title: 'AI Image Creator',
                          desc: 'Generate HD social banners & posters',
                          icon: Icons.image_rounded,
                          color: const Color(0xFF0D6EFD),
                          onTap: () => context.push('/ai-studio/image-gen'),
                          isDark: isDark,
                        ),
                      if (canUseMotionStudio)
                        _buildToolCard(
                          context,
                          title: 'AI Video Generator',
                          desc: 'Create promotional videos from your ideas',
                          icon: Icons.video_camera_back_rounded,
                          color: const Color(0xFF6366F1),
                          onTap: () =>
                              context.push('/ai-studio/video-generator'),
                          isDark: isDark,
                        ),
                      if (canUseMotionStudio)
                        _buildToolCard(
                          context,
                          title: 'AI Motion Studio',
                          desc: 'Reference-driven advanced video production',
                          icon: Icons.auto_awesome_motion,
                          color: const Color(0xFF0891B2),
                          onTap: () => context.push('/ai-studio/motion-studio'),
                          isDark: isDark,
                        ),
                      if (user?.hasPermission('images.view') ?? false)
                        _buildToolCard(
                          context,
                          title: 'Image Collection',
                          desc: 'Pinterest-style premium prompt templates',
                          icon: Icons.collections_outlined,
                          color: const Color(0xFF2563EB),
                          onTap: () => context.push(
                              '/ai-studio/creative-collection?type=image'),
                          isDark: isDark,
                        ),
                      if (canUseMotionStudio)
                        _buildToolCard(
                          context,
                          title: 'Video Collection',
                          desc: 'Reusable campaign video inspiration',
                          icon: Icons.video_collection_outlined,
                          color: const Color(0xFF7C3AED),
                          onTap: () => context.push(
                              '/ai-studio/creative-collection?type=video'),
                          isDark: isDark,
                        ),
                      if (user?.hasPermission('catalog.view') ?? false)
                        _buildToolCard(
                          context,
                          title: 'Product Catalog',
                          desc: 'Prices, variants & discounts',
                          icon: Icons.sell_rounded,
                          color: const Color(0xFF10B981),
                          onTap: () =>
                              context.push('/ai-studio/training/pricing'),
                          isDark: isDark,
                        ),
                      if (user?.hasPermission('business_qa.view') ?? false)
                        _buildToolCard(
                          context,
                          title: 'Business Q&A',
                          desc: 'Teach custom answers & policies',
                          icon: Icons.quiz_rounded,
                          color: const Color(0xFFF59E0B),
                          onTap: () => context.push('/ai-studio/training/qa'),
                          isDark: isDark,
                        ),
                      if (user?.hasPermission('ai_training.view') ?? false)
                        _buildToolCard(
                          context,
                          title: 'AI Model Setup',
                          desc: 'Select Flash, Pro or Vision',
                          icon: Icons.tune_rounded,
                          color: const Color(0xFF8B5CF6),
                          onTap: () =>
                              context.push('/ai-studio/training/model'),
                          isDark: isDark,
                        ),
                      if ((user?.hasPermission('ai_training.view') ?? false) &&
                          (user?.hasPermission('whatsapp.view') ?? false))
                        _buildToolCard(
                          context,
                          title: 'AI Auto Reply',
                          desc: 'Control trained WhatsApp responses',
                          icon: Icons.smart_toy_outlined,
                          color: const Color(0xFF0EA5E9),
                          onTap: () =>
                              context.push('/whatsapp/ai-reply-settings'),
                          isDark: isDark,
                        ),
                      if (user?.hasPermission('brand_ambassadors.view') ??
                          false)
                        _buildToolCard(
                          context,
                          title: 'Brand Ambassadors',
                          desc: 'Exclusive digital faces for your creatives',
                          icon: Icons.workspace_premium_rounded,
                          color: const Color(0xFFEC4899),
                          onTap: () =>
                              context.push('/ai-studio/brand-ambassadors'),
                          isDark: isDark,
                        ),
                    ],
                  ),
                  const SizedBox(height: 20),

                  // Live, business/branch-scoped Knowledge Base metrics.
                  const Text('Knowledge Base Status',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 10),
                  _KnowledgeBaseStatusCard(
                    businessId: ref.watch(tenantProvider).activeBusiness?.id,
                    branchId: ref.watch(tenantProvider).activeBranch?.id,
                    isDark: isDark,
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

  Widget _buildToolCard(
    BuildContext context, {
    required String title,
    required String desc,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
    required bool isDark,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
            color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                        color: color.withOpacity(0.12),
                        borderRadius: BorderRadius.circular(9)),
                    child: Icon(icon, color: color, size: 19),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(title,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                            fontSize: 12.5, fontWeight: FontWeight.w800)),
                  ),
                ],
              ),
              const SizedBox(height: 7),
              Text(desc,
                  style: const TextStyle(
                      fontSize: 10.5, color: Color(0xFF64748B), height: 1.2),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis),
            ],
          ),
        ),
      ),
    );
  }
}

// ==========================================
// Screen 055: AI Studio & Bot Training Screen (Set_7 Image 1)
// ==========================================
class AiTrainingScreen extends StatefulWidget {
  const AiTrainingScreen({super.key});

  @override
  State<AiTrainingScreen> createState() => _AiTrainingScreenState();
}

class _AiTrainingScreenState extends State<AiTrainingScreen> {
  String _selectedTone = 'Professional & Helpful';

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
                content:
                    Text('AI Bot retrained and synchronized successfully!'),
                backgroundColor: Color(0xFF10B981)),
          );
        },
        backgroundColor: const Color(0xFF0D6EFD),
        icon: const Icon(Icons.sync_rounded, color: Colors.white),
        label: const Text('Sync & Retrain AI Bot',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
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
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Row(
                        children: [
                          IconButton(
                            icon: const Icon(Icons.arrow_back_ios_new_rounded,
                                color: Colors.white, size: 20),
                            onPressed: () => context.pop(),
                          ),
                          const SizedBox(width: 4),
                          const Text(
                            'AI Studio & Bot Training',
                            style: TextStyle(
                                color: Colors.white,
                                fontSize: 18,
                                fontWeight: FontWeight.w800),
                          ),
                        ],
                      ),
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 26),
                    ],
                  ),
                  const SizedBox(height: 8),
                  const Text(
                    'Train your Dhanode intelligent WhatsApp assistant with real business facts.',
                    style: TextStyle(color: Colors.white70, fontSize: 12.5),
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Training Source Cards List
                  _buildSourceCard(
                    context,
                    title: '1. Training Scope & Branches',
                    desc:
                        'Select whether AI trains on all branches or specific location data.',
                    icon: Icons.domain_rounded,
                    color: const Color(0xFF0D6EFD),
                    onTap: () => context.push('/ai-studio/training/scope'),
                    isDark: isDark,
                  ),
                  const SizedBox(height: 12),
                  _buildSourceCard(
                    context,
                    title: '2. Select AI Model Engine',
                    desc:
                        'Choose speed vs reasoning depth (Gemini Flash, Pro, Vision).',
                    icon: Icons.memory_rounded,
                    color: const Color(0xFF8B5CF6),
                    onTap: () => context.push('/ai-studio/training/model'),
                    isDark: isDark,
                  ),
                  const SizedBox(height: 12),
                  _buildSourceCard(
                    context,
                    title: '3. Products & Pricing Catalog',
                    desc:
                        '14 items configured. AI negotiates discounts up to 10%.',
                    icon: Icons.sell_rounded,
                    color: const Color(0xFF10B981),
                    onTap: () => context.push('/ai-studio/training/pricing'),
                    isDark: isDark,
                  ),
                  const SizedBox(height: 12),
                  _buildSourceCard(
                    context,
                    title: '4. Business Questions & FAQs',
                    desc:
                        '28 custom questions on hours, trial, demo, refund policy.',
                    icon: Icons.chat_rounded,
                    color: const Color(0xFFF59E0B),
                    onTap: () => context.push('/ai-studio/training/qa'),
                    isDark: isDark,
                  ),
                  const SizedBox(height: 12),
                  _buildSourceCard(
                    context,
                    title: '5. Website Auto-Scan',
                    desc:
                        'Extract catalog, services & pricing automatically from website URL.',
                    icon: Icons.travel_explore_rounded,
                    color: const Color(0xFF06B6D4),
                    onTap: () => context.push('/business/website-scan'),
                    isDark: isDark,
                  ),
                  const SizedBox(height: 20),

                  // AI Personality Tone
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
                        const Text('AI Tone & Conversational Style',
                            style: TextStyle(
                                fontSize: 14.5, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 10),
                        ...[
                          'Professional & Helpful',
                          'Persuasive Sales Closer',
                          'Friendly & Casual'
                        ].map((tone) {
                          return RadioListTile<String>(
                            value: tone,
                            groupValue: _selectedTone,
                            activeColor: const Color(0xFF0D6EFD),
                            contentPadding: EdgeInsets.zero,
                            title: Text(tone,
                                style: const TextStyle(
                                    fontSize: 13, fontWeight: FontWeight.w600)),
                            onChanged: (v) =>
                                setState(() => _selectedTone = v!),
                          );
                        }),
                      ],
                    ),
                  ),
                  const SizedBox(height: 80),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSourceCard(
    BuildContext context, {
    required String title,
    required String desc,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
    required bool isDark,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
            color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                    color: color.withOpacity(0.12),
                    borderRadius: BorderRadius.circular(12)),
                child: Icon(icon, color: color, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(title,
                        style: const TextStyle(
                            fontSize: 14, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 3),
                    Text(desc,
                        style: const TextStyle(
                            fontSize: 11.5, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              const Icon(Icons.arrow_forward_ios_rounded,
                  size: 14, color: Color(0xFF94A3B8)),
            ],
          ),
        ),
      ),
    );
  }
}

// ==========================================
// Screen 056: Choose Training Scope Screen (Set_7 Image 2)
// ==========================================
class ChooseTrainingScopeScreen extends StatefulWidget {
  const ChooseTrainingScopeScreen({super.key});

  @override
  State<ChooseTrainingScopeScreen> createState() =>
      _ChooseTrainingScopeScreenState();
}

class _ChooseTrainingScopeScreenState extends State<ChooseTrainingScopeScreen> {
  String _scope = 'Entire Business';
  bool _langEnglish = true;
  bool _langHindi = true;
  bool _langMarathi = true;
  bool _langHinglish = true;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                        icon: const Icon(Icons.arrow_back_ios_new_rounded,
                            color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const SizedBox(width: 4),
                      const Text(
                        'Choose Training Scope',
                        style: TextStyle(
                            color: Colors.white,
                            fontSize: 18,
                            fontWeight: FontWeight.w800),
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
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Scope Radio Cards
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
                        const Text('Organizational Scope',
                            style: TextStyle(
                                fontSize: 14.5, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 10),
                        RadioListTile<String>(
                          value: 'Entire Business',
                          groupValue: _scope,
                          activeColor: const Color(0xFF0D6EFD),
                          contentPadding: EdgeInsets.zero,
                          title: const Text('Entire Business (All Branches)',
                              style: TextStyle(
                                  fontWeight: FontWeight.bold, fontSize: 13.5)),
                          subtitle: const Text(
                              'AI bot shares unified catalog, pricing, policies & FAQs across all locations.',
                              style: TextStyle(fontSize: 11.5)),
                          onChanged: (v) => setState(() => _scope = v!),
                        ),
                        const Divider(),
                        RadioListTile<String>(
                          value: 'Branch-Specific',
                          groupValue: _scope,
                          activeColor: const Color(0xFF0D6EFD),
                          contentPadding: EdgeInsets.zero,
                          title: const Text('Branch-Specific Custom Training',
                              style: TextStyle(
                                  fontWeight: FontWeight.bold, fontSize: 13.5)),
                          subtitle: const Text(
                              'Customize address, local contact numbers & localized offerings per branch.',
                              style: TextStyle(fontSize: 11.5)),
                          onChanged: (v) => setState(() => _scope = v!),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Languages Supported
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
                        const Text('Supported Customer Languages',
                            style: TextStyle(
                                fontSize: 14.5, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 10),
                        CheckboxListTile(
                          value: _langEnglish,
                          activeColor: const Color(0xFF0D6EFD),
                          title: const Text('English (India & Global)',
                              style: TextStyle(
                                  fontSize: 13, fontWeight: FontWeight.w600)),
                          contentPadding: EdgeInsets.zero,
                          onChanged: (v) =>
                              setState(() => _langEnglish = v ?? true),
                        ),
                        CheckboxListTile(
                          value: _langHindi,
                          activeColor: const Color(0xFF0D6EFD),
                          title: const Text('Hindi (हिन्दी)',
                              style: TextStyle(
                                  fontSize: 13, fontWeight: FontWeight.w600)),
                          contentPadding: EdgeInsets.zero,
                          onChanged: (v) =>
                              setState(() => _langHindi = v ?? true),
                        ),
                        CheckboxListTile(
                          value: _langMarathi,
                          activeColor: const Color(0xFF0D6EFD),
                          title: const Text('Marathi (मराठी)',
                              style: TextStyle(
                                  fontSize: 13, fontWeight: FontWeight.w600)),
                          contentPadding: EdgeInsets.zero,
                          onChanged: (v) =>
                              setState(() => _langMarathi = v ?? true),
                        ),
                        CheckboxListTile(
                          value: _langHinglish,
                          activeColor: const Color(0xFF0D6EFD),
                          title: const Text(
                              'Hinglish (Natural conversational mixing)',
                              style: TextStyle(
                                  fontSize: 13, fontWeight: FontWeight.w600)),
                          contentPadding: EdgeInsets.zero,
                          onChanged: (v) =>
                              setState(() => _langHinglish = v ?? true),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content:
                                  Text('Scope & language preferences saved!'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                        context.pop();
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                      child: const Text('Save Scope Settings',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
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
// Screen 057: Select AI Model Screen (Set_7 Image 3)
// ==========================================
class SelectAiModelScreen extends StatefulWidget {
  const SelectAiModelScreen({super.key});

  @override
  State<SelectAiModelScreen> createState() => _SelectAiModelScreenState();
}

class _SelectAiModelScreenState extends State<SelectAiModelScreen> {
  String _selectedModel = 'Dhanode Turbo';
  double _creativity = 0.3;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      appBar: const DhanodeAuthenticatedHeader(title: 'AI Model Setup'),
      body: SingleChildScrollView(
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Model Cards
                  _buildModelCard(
                    title: 'Dhanode Turbo (Gemini 1.5 Flash)',
                    badge: 'RECOMMENDED',
                    badgeColor: const Color(0xFF10B981),
                    speed: 'Lightning Fast (< 1.2s)',
                    cost: '1 Credit / message',
                    bestFor:
                        'Instant WhatsApp replies, high volume inquiries, lead capture.',
                    isDark: isDark,
                  ),
                  const SizedBox(height: 12),
                  _buildModelCard(
                    title: 'Dhanode Pro (Gemini 1.5 Pro)',
                    badge: 'ADVANCED',
                    badgeColor: const Color(0xFF0D6EFD),
                    speed: 'Reasoning Engine (~2.4s)',
                    cost: '3 Credits / message',
                    bestFor:
                        'Complex enterprise negotiation, legal contracts & technical quotes.',
                    isDark: isDark,
                  ),
                  const SizedBox(height: 12),
                  _buildModelCard(
                    title: 'Dhanode Vision Multi-Modal',
                    badge: 'IMAGE RECOGNITION',
                    badgeColor: const Color(0xFF8B5CF6),
                    speed: 'Image OCR & Analysis (~2.8s)',
                    cost: '4 Credits / message',
                    bestFor:
                        'Analyze photos sent by customers (invoices, prescriptions, damage).',
                    isDark: isDark,
                  ),
                  const SizedBox(height: 16),

                  // Temperature Slider Card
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
                            const Text('AI Factual Strictness',
                                style: TextStyle(
                                    fontSize: 14, fontWeight: FontWeight.w800)),
                            Text(
                                _creativity <= 0.3
                                    ? 'Strict & Factual'
                                    : 'Balanced',
                                style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF0D6EFD))),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Slider(
                          value: _creativity,
                          min: 0.1,
                          max: 1.0,
                          divisions: 9,
                          activeColor: const Color(0xFF0D6EFD),
                          onChanged: (v) => setState(() => _creativity = v),
                        ),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: const [
                            Text('0.1 (100% Strict Facts)',
                                style: TextStyle(
                                    fontSize: 10.5, color: Color(0xFF64748B))),
                            Text('1.0 (Creative)',
                                style: TextStyle(
                                    fontSize: 10.5, color: Color(0xFF64748B))),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content: Text('AI Model engine configured!'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                        context.pop();
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                      child: const Text('Apply AI Model',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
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

  Widget _buildModelCard({
    required String title,
    required String badge,
    required Color badgeColor,
    required String speed,
    required String cost,
    required String bestFor,
    required bool isDark,
  }) {
    final isSelected = _selectedModel.contains(title.split(' ')[1]);

    return Container(
      decoration: BoxDecoration(
        color: isSelected
            ? const Color(0xFFEFF6FF)
            : (isDark ? const Color(0xFF131B2E) : Colors.white),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isSelected
              ? const Color(0xFF0D6EFD)
              : (isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
          width: isSelected ? 1.8 : 1,
        ),
      ),
      child: InkWell(
        onTap: () => setState(() => _selectedModel = title),
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                      child: Text(title,
                          style: const TextStyle(
                              fontSize: 14.5, fontWeight: FontWeight.w800))),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: badgeColor.withOpacity(0.15),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(badge,
                        style: TextStyle(
                            color: badgeColor,
                            fontSize: 9.5,
                            fontWeight: FontWeight.bold)),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  Text('Speed: $speed',
                      style: const TextStyle(
                          fontSize: 11.5, color: Color(0xFF64748B))),
                  const SizedBox(width: 10),
                  Text('• Cost: $cost',
                      style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD))),
                ],
              ),
              const SizedBox(height: 6),
              Text(bestFor,
                  style: const TextStyle(
                      fontSize: 11.5, color: Color(0xFF475569))),
            ],
          ),
        ),
      ),
    );
  }
}

// ==========================================
// Screen 058: AI Products & Pricing Screen (Set_7 Image 4)
// ==========================================
class LegacyAiProductsPricingScreen extends StatefulWidget {
  const LegacyAiProductsPricingScreen({super.key});

  @override
  State<LegacyAiProductsPricingScreen> createState() =>
      _LegacyAiProductsPricingScreenState();
}

class _LegacyAiProductsPricingScreenState
    extends State<LegacyAiProductsPricingScreen> {
  final List<Map<String, dynamic>> _products = [
    {
      'name': 'WhatsApp Multi-Agent CRM License',
      'price': '₹45,000 / year',
      'discount': 'Max 10% for upfront annual signups',
      'features': '10 agents, 10,000 AI credits, unlimited contacts',
    },
    {
      'name': 'Growth Booster Pack',
      'price': '₹2,999 / month',
      'discount': 'No discount on monthly plans',
      'features': '2,000 AI smart reply credits, 3 team members',
    },
    {
      'name': 'Custom ERP / Shopify API Integration',
      'price': '₹15,000 one-time',
      'discount': '5% on bundle purchases',
      'features': 'Live 2-way sync with catalog and order tracking',
    },
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {},
        backgroundColor: const Color(0xFF0D6EFD),
        icon: const Icon(Icons.add_rounded, color: Colors.white),
        label: const Text('+ Add Product',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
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
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    IconButton(
                      icon: const Icon(Icons.arrow_back_ios_new_rounded,
                          color: Colors.white, size: 20),
                      onPressed: () => context.pop(),
                    ),
                    const SizedBox(width: 4),
                    const Text(
                      'Products & Pricing Training',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 18,
                          fontWeight: FontWeight.w800),
                    ),
                  ],
                ),
                const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
              ],
            ),
          ),

          // Products List
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 80),
              itemCount: _products.length + 1,
              itemBuilder: (context, index) {
                if (index == _products.length) {
                  // Negotiation rule card
                  return Container(
                    margin: const EdgeInsets.only(top: 8),
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Icon(Icons.shield_outlined,
                            color: Color(0xFF0D6EFD), size: 20),
                        SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'AI Negotiation Rule: Bot is allowed to offer max 10% discount only when customer hesitates on enterprise quotes.',
                            style: TextStyle(
                                color: Color(0xFF1E3A8A),
                                fontSize: 12,
                                height: 1.4),
                          ),
                        ),
                      ],
                    ),
                  );
                }

                final item = _products[index];
                return Container(
                  margin: const EdgeInsets.only(bottom: 12),
                  padding: const EdgeInsets.all(14),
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
                          Expanded(
                            child: Text(item['name'] as String,
                                style: const TextStyle(
                                    fontSize: 14.5,
                                    fontWeight: FontWeight.w800)),
                          ),
                          Text(item['price'] as String,
                              style: const TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w800,
                                  color: Color(0xFF10B981))),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text('Features: ${item['features']}',
                          style: const TextStyle(
                              fontSize: 12, color: Color(0xFF64748B))),
                      const SizedBox(height: 4),
                      Text('Discount Rule: ${item['discount']}',
                          style: const TextStyle(
                              fontSize: 11.5,
                              color: Color(0xFF0D6EFD),
                              fontWeight: FontWeight.w600)),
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
// Screen 059: AI Business Questions Screen (Set_7 Image 5)
// ==========================================
class LegacyAiBusinessQuestionsScreen extends StatefulWidget {
  const LegacyAiBusinessQuestionsScreen({super.key});

  @override
  State<LegacyAiBusinessQuestionsScreen> createState() =>
      _LegacyAiBusinessQuestionsScreenState();
}

class _LegacyAiBusinessQuestionsScreenState
    extends State<LegacyAiBusinessQuestionsScreen> {
  final List<Map<String, String>> _faqs = [
    {
      'q': 'What are your business operating hours?',
      'a':
          'Our physical branches are open Mon–Sat 9:00 AM to 6:00 PM. Our WhatsApp AI assistant is available 24/7.',
    },
    {
      'q': 'Do you provide a free trial or product demo?',
      'a':
          'Yes! We offer a 7-day free trial with 500 AI credits and full WhatsApp multi-agent setup.',
    },
    {
      'q': 'Where is your head office located?',
      'a':
          'Our head office is located at Pune Tech Park. We also have branch offices in Delhi and Mumbai.',
    },
    {
      'q': 'What is your refund policy?',
      'a':
          'We offer a 100% money-back guarantee within 14 days of purchase if you are not satisfied.',
    },
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {},
        backgroundColor: const Color(0xFF0D6EFD),
        icon: const Icon(Icons.add_rounded, color: Colors.white),
        label: const Text('+ Add Q&A',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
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
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    IconButton(
                      icon: const Icon(Icons.arrow_back_ios_new_rounded,
                          color: Colors.white, size: 20),
                      onPressed: () => context.pop(),
                    ),
                    const SizedBox(width: 4),
                    const Text(
                      'Business Q&A Training',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 18,
                          fontWeight: FontWeight.w800),
                    ),
                  ],
                ),
                const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
              ],
            ),
          ),

          // FAQ List
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 80),
              itemCount: _faqs.length,
              itemBuilder: (context, index) {
                final faq = _faqs[index];
                return Container(
                  margin: const EdgeInsets.only(bottom: 12),
                  padding: const EdgeInsets.all(14),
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
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Q: ',
                              style: TextStyle(
                                  color: Color(0xFF0D6EFD),
                                  fontWeight: FontWeight.bold,
                                  fontSize: 14)),
                          Expanded(
                            child: Text(faq['q']!,
                                style: const TextStyle(
                                    fontSize: 14, fontWeight: FontWeight.w800)),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('A: ',
                              style: TextStyle(
                                  color: Color(0xFF10B981),
                                  fontWeight: FontWeight.bold,
                                  fontSize: 14)),
                          Expanded(
                            child: Text(faq['a']!,
                                style: const TextStyle(
                                    fontSize: 12.5,
                                    color: Color(0xFF475569),
                                    height: 1.3)),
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
// Screen 074 & 075: AI Image Generator Screen
// ==========================================
class AiImageGeneratorScreen extends ConsumerStatefulWidget {
  const AiImageGeneratorScreen(
      {super.key, this.initialPrompt, this.initialRatio});
  final String? initialPrompt;
  final String? initialRatio;

  @override
  ConsumerState<AiImageGeneratorScreen> createState() =>
      _AiImageGeneratorScreenState();
}

class _AiImageGeneratorScreenState
    extends ConsumerState<AiImageGeneratorScreen> {
  final _promptController = TextEditingController();
  final _repository = ImageGenerationRepository();
  String _selectedRatio = '1:1';
  String _selectedStyle = 'auto';
  Map<String, dynamic>? _configuration;
  int? _selectedModelId;
  bool _isLoading = true;
  bool _isPrompting = false;
  bool _isGenerating = false;
  bool _promptWasAiGenerated = false;
  bool _useBrandAmbassador = false;
  String? _selectedAmbassadorId;
  DateTime? _scheduledAt;
  bool _scheduleModeSelected = false;
  Map<String, dynamic> _scheduleOptions = {};
  String? _lastStartedImageSignature;

  List<Map<String, dynamic>> get _models =>
      ((_configuration?['image_models'] as List?) ?? const [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();

  List<Map<String, dynamic>> get _ambassadors =>
      ((_configuration?['brand_ambassadors'] as List?) ?? const [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
  @override
  void initState() {
    super.initState();
    _promptController.text = widget.initialPrompt ?? '';
    if (['1:1', '16:9', '9:16'].contains(widget.initialRatio)) {
      _selectedRatio = widget.initialRatio!;
    }
    _promptController.addListener(_onPromptChanged);
    Future.microtask(_load);
  }

  @override
  void dispose() {
    _promptController.removeListener(_onPromptChanged);
    _promptController.dispose();
    super.dispose();
  }

  void _onPromptChanged() {
    if (mounted) setState(() {});
  }

  String get _currentImageSignature {
    final tenant = ref.read(tenantProvider);
    final ambassadorPart =
        _useBrandAmbassador ? (_selectedAmbassadorId ?? 'none') : 'without';

    return [
      tenant.activeBusiness?.id ?? 'no-business',
      tenant.activeBranch?.id ?? 'all-branches',
      _promptController.text.trim(),
      _selectedRatio,
      _selectedStyle,
      _selectedModelId?.toString() ?? 'no-model',
      _useBrandAmbassador ? 'with-ambassador' : 'without-ambassador',
      ambassadorPart,
    ].join('|');
  }

  bool get _canStartCurrentImageRequest =>
      _lastStartedImageSignature == null ||
      _lastStartedImageSignature != _currentImageSignature;

  Future<void> _load() async {
    if (ref.read(tenantProvider).availableBusinesses.isEmpty) {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
    }
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      if (mounted) setState(() => _isLoading = false);
      return;
    }
    try {
      final data = await _repository.configuration(business.id);
      if (mounted)
        setState(() {
          _configuration = data;
          final defaultModelId =
              int.tryParse('${data['default_image_model_id']}');
          final availableModelIds = _models
              .where((model) => model['available'] == true)
              .map((model) => int.tryParse('${model['id']}'))
              .whereType<int>()
              .toSet();
          if (_selectedModelId == null ||
              !availableModelIds.contains(_selectedModelId)) {
            _selectedModelId = defaultModelId;
          }
          if (_selectedAmbassadorId == null && _ambassadors.isNotEmpty) {
            _selectedAmbassadorId = '${_ambassadors.first['public_id']}';
          }
          _isLoading = false;
        });
    } catch (e) {
      if (mounted) {
        setState(() => _isLoading = false);
        _error(e);
      }
    }
  }

  Future<void> _selectBusiness(String? businessId) async {
    if (businessId == null || _isPrompting) return;
    final tenant = ref.read(tenantProvider);
    final business =
        tenant.availableBusinesses.firstWhere((item) => item.id == businessId);
    setState(() {
      _isLoading = true;
      _configuration = null;
      _selectedModelId = null;
      _lastStartedImageSignature = null;
      _promptWasAiGenerated = false;
      _scheduleModeSelected = false;
      _scheduledAt = null;
      _scheduleOptions = {};
      _useBrandAmbassador = false;
      _selectedAmbassadorId = null;
    });
    await ref.read(tenantProvider.notifier).selectBusiness(business);
    await _load();
  }

  Future<void> _selectBranch(String? branchId) async {
    if (_isPrompting) return;
    final notifier = ref.read(tenantProvider.notifier);
    if (branchId == null) {
      await notifier.clearBranchSelection();
    } else {
      final branch = ref
          .read(tenantProvider)
          .availableBranches
          .firstWhere((item) => item.id == branchId);
      await notifier.selectBranch(branch);
    }
    if (mounted)
      setState(() {
        _lastStartedImageSignature = null;
        _promptWasAiGenerated = false;
      });
  }

  Future<void> _generateAiPrompt() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      _error('Please select a business before generating a prompt.');
      return;
    }
    if (_useBrandAmbassador && _selectedAmbassadorId == null) {
      _error('Purchase and select a Brand Ambassador first.');
      return;
    }
    setState(() => _isPrompting = true);
    try {
      final data = await _repository.generatePrompt(business.id,
          prompt: _promptController.text.trim(),
          aspectRatio: _selectedRatio,
          style: _selectedStyle,
          useBrandAmbassador: _useBrandAmbassador,
          brandAmbassadorId: _selectedAmbassadorId,
          branchId: ref.read(tenantProvider).activeBranch?.id);
      if (mounted) {
        _promptController.text = '${data['prompt'] ?? ''}';
        _promptController.selection =
            TextSelection.collapsed(offset: _promptController.text.length);
        setState(() {
          _isPrompting = false;
          _promptWasAiGenerated = true;
        });
        await _load();
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isPrompting = false);
        _error(e);
      }
    }
  }

  Future<void> _generate() async {
    if (_isGenerating || _isPrompting) return;
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      _error('Please select a business before generating an image.');
      return;
    }
    if (_useBrandAmbassador && _selectedAmbassadorId == null) {
      _error('Purchase and select a Brand Ambassador first.');
      return;
    }
    if (_scheduledAt == null && _promptController.text.trim().isEmpty) {
      _error('Generate or enter a prompt first.');
      return;
    }
    if (_scheduleModeSelected && _scheduledAt == null) {
      _error('Select schedule date & time first.');
      return;
    }
    if (_selectedModelId == null) {
      _error('No configured image model is available.');
      return;
    }
    final selectedBranchId = ref.read(tenantProvider).activeBranch?.id;
    if (!await _hasRequiredImageTraining(business.id, selectedBranchId)) {
      return;
    }
    final prompt = _promptController.text.trim();
    final modelName = _selectedImageModelName;
    final requestSignature = _currentImageSignature;
    setState(() {
      _isGenerating = true;
    });
    try {
      final data = await _repository.startImageGeneration(business.id,
          prompt: prompt,
          aspectRatio: _selectedRatio,
          style: _selectedStyle,
          modelId: _selectedModelId!,
          specializedPrompt: _promptWasAiGenerated,
          useBrandAmbassador: _useBrandAmbassador,
          brandAmbassadorId: _selectedAmbassadorId,
          branchId: selectedBranchId,
          scheduledAt: _scheduledAt,
          scheduleOptions: _scheduleOptions);
      if (!mounted) return;
      if (data['status'] == 'scheduled') {
        setState(() {
          _isGenerating = false;
          _lastStartedImageSignature = requestSignature;
        });
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text('Image scheduled for ${_scheduledAt!.toLocal()}'),
            backgroundColor: const Color(0xFF0D6EFD)));
        return;
      }
      if (data['job_id'] != null && data['status'] == 'queued') {
        ref.read(imageGenerationJobsProvider.notifier).addQueued(
              businessId: business.id,
              jobId: '${data['job_id']}',
              prompt: prompt,
              aspectRatio: _selectedRatio,
              style: _selectedStyle,
              modelName: modelName,
              branchId: selectedBranchId,
            );
        setState(() {
          _isGenerating = false;
          _lastStartedImageSignature = requestSignature;
        });
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
            content: Text(
                'Image generation started. Change prompt/settings to start another.'),
            backgroundColor: Color(0xFF0D6EFD)));
        return;
      }
      ref.read(imageGenerationJobsProvider.notifier).addCompleted(
            businessId: business.id,
            prompt: prompt,
            aspectRatio: _selectedRatio,
            style: _selectedStyle,
            modelName: modelName,
            result: data,
            branchId: selectedBranchId,
          );
      setState(() {
        _isGenerating = false;
        _lastStartedImageSignature = requestSignature;
      });
      await _load();
    } catch (e) {
      if (mounted) {
        setState(() {
          _isGenerating = false;
        });
        _error(e);
      }
    }
  }

  Future<bool> _hasRequiredImageTraining(
      String businessId, String? branchId) async {
    try {
      final data = await GuidedTrainingRepository()
          .progress(businessId, branchId: branchId);
      final percentage =
          double.tryParse('${data['completion_percentage'] ?? 0}') ?? 0;
      if (percentage >= 50) return true;
      _error(
          'Complete at least 50% AI Training for the selected ${branchId == null ? 'business' : 'branch'} before generating images. Current progress: ${percentage.toStringAsFixed(percentage.truncateToDouble() == percentage ? 0 : 1)}%.');
      return false;
    } catch (_) {
      // The generation API remains the authoritative enforcement point.
      return true;
    }
  }

  void _error(Object error) {
    if (error is LowCreditsException) {
      showDialog<void>(
          context: context,
          builder: (dialogContext) => AlertDialog(
                title: const Text('Low credits'),
                content:
                    const Text('You have low credits. Please add credits.'),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(dialogContext),
                      child: const Text('Cancel')),
                  FilledButton(
                      onPressed: () {
                        Navigator.pop(dialogContext);
                        context.push('/billing/credits');
                      },
                      child: const Text('Add Credits')),
                ],
              ));
      return;
    }
    final messenger = ScaffoldMessenger.of(context);
    messenger.clearSnackBars();
    messenger.showSnackBar(SnackBar(
        duration: const Duration(seconds: 3),
        content: Text(error.toString()),
        backgroundColor: Colors.red));
  }

  String _modelDisplayName(Map<String, dynamic> model) {
    final name = '${model['name'] ?? ''}'.toLowerCase();
    final provider = '${model['provider'] ?? ''}'.toLowerCase();
    if (provider == 'xai' || name.contains('grok')) return 'Grok';
    if (provider == 'openai' || name.contains('gpt image')) return 'ChatGPT';
    if (name.contains('gemini') && name.contains('pro')) return 'Gemini Pro';
    if (name.contains('gemini') && name.contains('flash'))
      return 'Gemini Flash';
    return '${model['name'] ?? 'Model'}';
  }

  String get _selectedImageModelName {
    for (final model in _models) {
      if (int.tryParse('${model['id']}') == _selectedModelId) {
        return _modelDisplayName(model);
      }
    }
    return 'Image model';
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final tenant = ref.watch(tenantProvider);
    final canGenerate =
        ref.watch(authProvider).user?.hasPermission('images.create') ?? false;
    final businesses = tenant.availableBusinesses;
    final branches =
        tenant.availableBranches.where((branch) => branch.isActive).toList();
    final activeBusinessId = tenant.activeBusiness?.id;
    if (activeBusinessId != null) {
      Future.microtask(() => ref
          .read(imageGenerationJobsProvider.notifier)
          .loadActive(activeBusinessId));
    }
    final generationJobs = ref
        .watch(imageGenerationJobsProvider)
        .where((job) =>
            job.businessId == activeBusinessId &&
            (tenant.activeBranch == null ||
                job.branchId == null ||
                job.branchId == tenant.activeBranch!.id))
        .toList()
      ..sort((a, b) => b.createdAt.compareTo(a.createdAt));

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      appBar: PreferredSize(
        preferredSize: Size.fromHeight(158 + MediaQuery.paddingOf(context).top),
        child: Container(
          padding: EdgeInsets.only(
            top: MediaQuery.paddingOf(context).top + 6,
            left: 8,
            right: 12,
            bottom: 8,
          ),
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
            ),
          ),
          child: Column(children: [
            Row(children: [
              IconButton(
                icon: const Icon(Icons.arrow_back_ios_new_rounded,
                    color: Colors.white, size: 20),
                onPressed: () => context.pop(),
              ),
              const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 27),
              const Spacer(),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 6),
                decoration: BoxDecoration(
                    color: const Color(0xFF0D6EFD),
                    borderRadius: BorderRadius.circular(18)),
                child: Row(children: [
                  const Icon(Icons.toll_rounded, color: Colors.white, size: 15),
                  const SizedBox(width: 4),
                  Text('${_configuration?['wallet_balance'] ?? '--'}',
                      style: const TextStyle(
                          color: Colors.white,
                          fontSize: 11,
                          fontWeight: FontWeight.w800)),
                ]),
              ),
              IconButton(
                tooltip: 'Notifications',
                onPressed: () => context.push('/notifications'),
                icon: const Icon(Icons.notifications_none_rounded,
                    color: Colors.white, size: 22),
              ),
            ]),
            const SizedBox(height: 5),
            Stack(alignment: Alignment.center, children: [
              const Center(
                child: Text('AI Image Generator',
                    style: TextStyle(
                        color: Colors.white,
                        fontSize: 18,
                        fontWeight: FontWeight.w800)),
              ),
              Align(
                alignment: Alignment.centerRight,
                child: IconButton(
                  tooltip: 'Generated images',
                  visualDensity: VisualDensity.compact,
                  onPressed: () => context.push('/ai-studio/generated-images'),
                  icon: const Icon(Icons.photo_library_outlined,
                      color: Colors.white70, size: 20),
                ),
              ),
            ]),
            const SizedBox(height: 8),
            Row(children: [
              Expanded(
                child: DhanodeHeaderDropdown<String>(
                  value: businesses
                          .any((item) => item.id == tenant.activeBusiness?.id)
                      ? tenant.activeBusiness?.id
                      : null,
                  icon: Icons.business_rounded,
                  hint: 'Select business',
                  items: businesses
                      .map((business) => DropdownMenuItem<String>(
                          value: business.id,
                          child: Text(business.name,
                              overflow: TextOverflow.ellipsis)))
                      .toList(),
                  onChanged: _isLoading || _isPrompting || _isGenerating
                      ? null
                      : _selectBusiness,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: DhanodeHeaderDropdown<String>(
                  value:
                      branches.any((item) => item.id == tenant.activeBranch?.id)
                          ? tenant.activeBranch?.id
                          : null,
                  icon: Icons.account_tree_outlined,
                  hint: 'All branches',
                  items: [
                    const DropdownMenuItem<String>(
                        value: null, child: Text('All branches')),
                    ...branches.map((branch) => DropdownMenuItem<String>(
                        value: branch.id,
                        child: Text(branch.name,
                            overflow: TextOverflow.ellipsis))),
                  ],
                  onChanged: tenant.activeBusiness == null ||
                          _isLoading ||
                          _isPrompting ||
                          _isGenerating
                      ? null
                      : _selectBranch,
                ),
              ),
            ]),
          ]),
        ),
      ),
      body: SingleChildScrollView(
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: double.infinity,
                    padding:
                        const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0D6EFD).withValues(alpha: .08),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      '${tenant.activeBusiness?.name ?? 'Select business'} credits: ${_configuration?['wallet_balance'] ?? '--'}${tenant.activeBranch != null ? ' \u2022 ${tenant.activeBranch!.name}' : ' \u2022 shared business wallet'}',
                      style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          color: Color(0xFF0D6EFD)),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Row(children: [
                    const Expanded(
                        child: Text('Generation mode',
                            style: TextStyle(
                                fontWeight: FontWeight.bold, fontSize: 13))),
                    TextButton.icon(
                        onPressed: () => context
                            .push('/ai-studio/creative-collection?type=image'),
                        icon: const Icon(Icons.collections_outlined, size: 17),
                        label: const Text('View Collection',
                            style: TextStyle(fontSize: 11)))
                  ]),
                  const SizedBox(height: 7),
                  SizedBox(
                    width: double.infinity,
                    child: SegmentedButton<bool>(
                      segments: const [
                        ButtonSegment(
                            value: true,
                            icon: Icon(Icons.person),
                            label: Text('With Brand Ambassador')),
                        ButtonSegment(
                            value: false,
                            icon: Icon(Icons.person_off_outlined),
                            label: Text('Without Brand Ambassador')),
                      ],
                      style: const ButtonStyle(
                          textStyle:
                              WidgetStatePropertyAll(TextStyle(fontSize: 11))),
                      selected: {_useBrandAmbassador},
                      onSelectionChanged: _isPrompting || _isGenerating
                          ? null
                          : (value) => setState(() {
                                _useBrandAmbassador = value.first;
                                _promptWasAiGenerated = false;
                              }),
                    ),
                  ),
                  if (_useBrandAmbassador) ...[
                    const SizedBox(height: 12),
                    if (_ambassadors.isEmpty)
                      _GeneratorActionCard(
                        title: 'Choose a Brand Ambassador',
                        subtitle: 'Preview and purchase an ambassador first',
                        icon: Icons.workspace_premium_outlined,
                        onTap: () =>
                            context.push('/ai-studio/brand-ambassadors'),
                      )
                    else
                      _GeneratorSelectCard<String>(
                        label: 'Brand Ambassador',
                        compact: true,
                        icon: Icons.workspace_premium_outlined,
                        tint: const Color(0xFFE09818),
                        value: _ambassadors.any((item) =>
                                '${item['public_id']}' == _selectedAmbassadorId)
                            ? _selectedAmbassadorId
                            : null,
                        items: _ambassadors
                            .map((item) => DropdownMenuItem<String>(
                                value: '${item['public_id']}',
                                child: Text('${item['name']}')))
                            .toList(),
                        onChanged: (value) => setState(() {
                          _selectedAmbassadorId = value;
                          _promptWasAiGenerated = false;
                        }),
                      ),
                  ],
                  const SizedBox(height: 10),
                  TextField(
                    controller: _promptController,
                    maxLines: 6,
                    decoration: InputDecoration(
                      labelText: 'Prompt *',
                      floatingLabelBehavior: FloatingLabelBehavior.always,
                      hintText: 'Describe your product or marketing creative',
                      filled: true,
                      fillColor:
                          isDark ? const Color(0xFF1E293B) : Colors.white,
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                  const SizedBox(height: 7),
                  Align(
                    alignment: Alignment.centerRight,
                    child: OutlinedButton.icon(
                      onPressed: !canGenerate ||
                              _isPrompting ||
                              _isGenerating ||
                              _isLoading
                          ? null
                          : _generateAiPrompt,
                      icon: _isPrompting
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(strokeWidth: 2))
                          : const Icon(Icons.auto_awesome_rounded, size: 16),
                      style: OutlinedButton.styleFrom(
                          textStyle: const TextStyle(fontSize: 11)),
                      label: Text(_isPrompting
                          ? 'Generating prompt...'
                          : 'Enhance Prompt \u2022 ${_configuration?['prompt_generation_credits'] ?? '--'} credits'),
                    ),
                  ),
                  const SizedBox(height: 12),
                  const Text('Aspect Ratio',
                      style:
                          TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                  const SizedBox(height: 7),
                  Wrap(
                    spacing: 8,
                    children: const ['1:1', '16:9', '9:16'].map((ratio) {
                      final isSelected = _selectedRatio == ratio;
                      return ChoiceChip(
                        label: Text(ratio),
                        selected: isSelected,
                        selectedColor: const Color(0xFF0D6EFD),
                        labelStyle: TextStyle(
                            color: isSelected ? Colors.white : null,
                            fontSize: 12),
                        onSelected: (selected) {
                          if (selected) setState(() => _selectedRatio = ratio);
                        },
                      );
                    }).toList(),
                  ),
                  if (_models.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String>(
                      initialValue: _selectedStyle,
                      decoration: InputDecoration(
                          labelText: 'Visual Style',
                          border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12))),
                      items: ((_configuration?['styles'] as List?) ??
                              const ['auto'])
                          .map((style) => DropdownMenuItem<String>(
                              value: '$style',
                              child: Text('$style',
                                  style: const TextStyle(fontSize: 11))))
                          .toList(),
                      onChanged: _isGenerating
                          ? null
                          : (value) =>
                              setState(() => _selectedStyle = value ?? 'auto'),
                    ),
                    const SizedBox(height: 10),
                    DropdownButtonFormField<int>(
                      value: _selectedModelId,
                      decoration: InputDecoration(
                          labelText: 'Image Model',
                          border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12))),
                      items: _models
                          .map((model) => DropdownMenuItem<int>(
                              enabled: model['available'] == true,
                              value: int.parse('${model['id']}'),
                              child: Text(
                                  '${_modelDisplayName(model)} \u2022 ${model['credits']} credits${model['available'] == true ? '' : ' \u2022 setup required'}',
                                  style: TextStyle(
                                      fontSize: 11,
                                      color: model['available'] == true
                                          ? null
                                          : Colors.grey))))
                          .toList(),
                      onChanged: (value) =>
                          setState(() => _selectedModelId = value),
                    ),
                  ],
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      key: const ValueKey('image-schedule-history'),
                      icon: const Icon(Icons.history_rounded),
                      label: const Text('View schedule history'),
                      style: OutlinedButton.styleFrom(
                        alignment: Alignment.centerLeft,
                        minimumSize: const Size.fromHeight(52),
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        side: const BorderSide(color: Color(0xFFD8E2F0)),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                      onPressed: tenant.activeBusiness == null
                          ? null
                          : () => Navigator.of(context).push(
                                MaterialPageRoute<void>(
                                  builder: (_) => ImageScheduleHistoryScreen(
                                    businessId: tenant.activeBusiness!.id,
                                  ),
                                ),
                              ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  GenerationScheduleCard(
                    promptCredits: int.tryParse(
                        '${_configuration?['prompt_generation_credits']}'),
                    value: _scheduledAt,
                    disabled: _isGenerating || _isPrompting,
                    onChanged: (value) => setState(() => _scheduledAt = value),
                    onModeChanged: (value) => setState(() {
                      _scheduleModeSelected = value;
                      if (!value) {
                        _scheduledAt = null;
                        _scheduleOptions = {};
                      }
                    }),
                    onOptionsChanged: (value) =>
                        setState(() => _scheduleOptions = value),
                  ),
                  const SizedBox(height: 12),
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: !canGenerate ||
                              _isGenerating ||
                              !_canStartCurrentImageRequest ||
                              _selectedModelId == null
                          ? null
                          : _generate,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                      child: _isGenerating
                          ? const Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                SizedBox(
                                    width: 20,
                                    height: 20,
                                    child: CircularProgressIndicator(
                                        color: Colors.white, strokeWidth: 2)),
                                SizedBox(width: 10),
                                Text('Generating image…',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontWeight: FontWeight.bold)),
                              ],
                            )
                          : Text(
                              '${_scheduleModeSelected ? (_canStartCurrentImageRequest ? 'Schedule' : 'Change settings to schedule') : (_canStartCurrentImageRequest ? 'Generate' : 'Change settings to generate')} Visual • ${_models.where((m) => int.tryParse('${m['id']}') == _selectedModelId).map((m) => m['credits']).firstOrNull ?? '--'} credits',
                              style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.bold)),
                    ),
                  ),
                  const SizedBox(height: 15),
                  if (_isGenerating && !_scheduleModeSelected) ...[
                    GenerationPlaceholder(kind: 'Image', prompt: _promptController.text,
                      status: 'submitting', modelName: _selectedImageModelName),
                    const SizedBox(height: 10),
                  ],
                  _ImageGenerationJobsPanel(
                    jobs: generationJobs,
                    onOpenGallery: () =>
                        context.push('/ai-studio/generated-images'),
                  ),
                  SizedBox(height: MediaQuery.paddingOf(context).bottom + 15),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

BoxDecoration _generatorCardDecoration(bool isDark) => BoxDecoration(
      color: isDark ? const Color(0xFF141B2D) : Colors.white,
      borderRadius: BorderRadius.circular(18),
      border: Border.all(
          color: isDark ? const Color(0xFF293248) : const Color(0xFFE5E9F2)),
      boxShadow: const [
        BoxShadow(
            color: Color(0x100B1739), blurRadius: 18, offset: Offset(0, 7)),
      ],
    );

class _GeneratorFieldIcon extends StatelessWidget {
  const _GeneratorFieldIcon({required this.icon, required this.tint});
  final IconData icon;
  final Color tint;

  @override
  Widget build(BuildContext context) => Container(
        width: 46,
        height: 46,
        decoration: BoxDecoration(
          color: tint.withValues(alpha: .12),
          borderRadius: BorderRadius.circular(13),
        ),
        child: Icon(icon, color: tint, size: 23),
      );
}

class _GeneratorSelectCard<T> extends StatelessWidget {
  const _GeneratorSelectCard({
    required this.label,
    required this.icon,
    required this.tint,
    required this.value,
    required this.items,
    required this.onChanged,
    this.compact = false,
  });

  final String label;
  final IconData icon;
  final Color tint;
  final T? value;
  final List<DropdownMenuItem<T>> items;
  final ValueChanged<T?>? onChanged;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      constraints: BoxConstraints(minHeight: compact ? 68 : 76),
      padding: EdgeInsets.symmetric(
          horizontal: compact ? 10 : 12, vertical: compact ? 7 : 9),
      decoration: _generatorCardDecoration(isDark),
      child: Row(children: [
        _GeneratorFieldIcon(icon: icon, tint: tint),
        SizedBox(width: compact ? 8 : 13),
        Expanded(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label,
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.w800)),
              const SizedBox(height: 2),
              DropdownButtonHideUnderline(
                child: DropdownButton<T>(
                  value: value,
                  items: items,
                  onChanged: onChanged,
                  isExpanded: true,
                  isDense: true,
                  hint: const Text('Select'),
                  icon: const Icon(Icons.keyboard_arrow_down_rounded),
                  style: TextStyle(
                    color: isDark ? Colors.white70 : const Color(0xFF657086),
                    fontSize: compact ? 12 : 14,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ),
            ],
          ),
        ),
      ]),
    );
  }
}

class _GeneratorActionCard extends StatelessWidget {
  const _GeneratorActionCard({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.onTap,
  });
  final String title;
  final String subtitle;
  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Material(
      color: Colors.transparent,
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: onTap,
        child: Ink(
          padding: const EdgeInsets.all(14),
          decoration: _generatorCardDecoration(isDark),
          child: Row(children: [
            _GeneratorFieldIcon(icon: icon, tint: const Color(0xFFE09818)),
            const SizedBox(width: 12),
            Expanded(
                child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title,
                    style: const TextStyle(fontWeight: FontWeight.w800)),
                const SizedBox(height: 3),
                Text(subtitle, style: Theme.of(context).textTheme.bodySmall),
              ],
            )),
            const Icon(Icons.chevron_right_rounded),
          ]),
        ),
      ),
    );
  }
}

class _ImageGenerationCanvas extends StatefulWidget {
  const _ImageGenerationCanvas({
    required this.aspectRatio,
    required this.progress,
  });
  final String aspectRatio;
  final int progress;

  @override
  State<_ImageGenerationCanvas> createState() => _ImageGenerationCanvasState();
}

class _ImageGenerationCanvasState extends State<_ImageGenerationCanvas>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  static const _stages = [
    'Understanding your campaign',
    'Refining the marketing concept',
    'Composing premium artwork',
    'Applying brand details',
  ];

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 8),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  double get _ratio => switch (widget.aspectRatio) {
        '16:9' => 16 / 9,
        '9:16' => 9 / 16,
        _ => 1,
      };

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: dark ? const Color(0xFF111827) : Colors.white,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(
            color: dark ? const Color(0xFF293248) : const Color(0xFFE5E9F2)),
        boxShadow: const [
          BoxShadow(
              color: Color(0x140B1739), blurRadius: 24, offset: Offset(0, 10)),
        ],
      ),
      child: AnimatedBuilder(
        animation: _controller,
        builder: (context, _) {
          final stage =
              (_controller.value * _stages.length).floor() % _stages.length;
          final travel = (_controller.value * 2) - 1;
          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: AspectRatio(
                  aspectRatio: _ratio,
                  child: DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment(-1 + travel, -1),
                        end: Alignment(1 + travel, 1),
                        colors: const [
                          Color(0xFF111936),
                          Color(0xFF405CE6),
                          Color(0xFF9B5CF6),
                          Color(0xFF18213F),
                        ],
                        stops: [0, .36, .62, 1],
                      ),
                    ),
                    child: Stack(
                      alignment: Alignment.center,
                      children: [
                        Positioned(
                          top: 18,
                          left: 18,
                          child: Container(
                            width: 110,
                            height: 12,
                            decoration: BoxDecoration(
                              color: Colors.white.withOpacity(.30),
                              borderRadius: BorderRadius.circular(99),
                            ),
                          ),
                        ),
                        Icon(Icons.auto_awesome_rounded,
                            color: Colors.white.withOpacity(.92), size: 44),
                        Positioned(
                          bottom: 18,
                          right: 18,
                          left: 18,
                          child: LinearProgressIndicator(
                            value: widget.progress / 100,
                            minHeight: 3,
                            borderRadius: BorderRadius.circular(99),
                            backgroundColor: Colors.white24,
                            color: Colors.white,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Row(children: [
                const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2.2),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: AnimatedSwitcher(
                    duration: const Duration(milliseconds: 350),
                    child: Text(
                      _stages[stage],
                      key: ValueKey(stage),
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                  ),
                ),
                Text(
                  '${widget.progress}%',
                  style: const TextStyle(
                      fontWeight: FontWeight.w900, color: Color(0xFF0D6EFD)),
                ),
              ]),
              const SizedBox(height: 7),
              Text(
                'Premium image generation can take a little time. Keep this screen open.',
                style: Theme.of(context)
                    .textTheme
                    .bodySmall
                    ?.copyWith(color: Colors.grey.shade600),
              ),
            ],
          );
        },
      ),
    );
  }
}

class _ImageGenerationJobsPanel extends StatelessWidget {
  const _ImageGenerationJobsPanel({
    required this.jobs,
    required this.onOpenGallery,
  });

  final List<ImageGenerationJob> jobs;
  final VoidCallback onOpenGallery;

  @override
  Widget build(BuildContext context) {
    final running = jobs.where((job) => job.isRunning).length;
    final recent = jobs.take(10).toList();
    if (recent.isEmpty) {
      return const SizedBox.shrink();
    }
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE5E9F2)),
        boxShadow: const [
          BoxShadow(
              color: Color(0x100B1739), blurRadius: 18, offset: Offset(0, 7)),
        ],
      ),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          const CircleAvatar(
            radius: 17,
            backgroundColor: Color(0xFFEFF6FF),
            child: Icon(Icons.auto_awesome_motion,
                color: Color(0xFF0D6EFD), size: 18),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              running > 0
                  ? '$running image generation${running == 1 ? '' : 's'} running'
                  : 'Recent image generations',
              style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 14),
            ),
          ),
          TextButton.icon(
            onPressed: onOpenGallery,
            icon: const Icon(Icons.photo_library_outlined, size: 16),
            label: const Text('Gallery'),
          ),
        ]),
        const SizedBox(height: 10),
        ...recent.map((job) => _ImageGenerationJobTile(
              job: job,
              onTap: job.isCompleted ? onOpenGallery : null,
            )),
      ]),
    );
  }
}

class _ImageGenerationJobTile extends StatelessWidget {
  const _ImageGenerationJobTile({required this.job, this.onTap});

  final ImageGenerationJob job;
  final VoidCallback? onTap;

  Color get _color {
    if (job.isCompleted) return const Color(0xFF059669);
    if (job.isFailed) return const Color(0xFFDC2626);
    return const Color(0xFF0D6EFD);
  }

  IconData get _icon {
    if (job.isCompleted) return Icons.check_circle_outline_rounded;
    if (job.isFailed) return Icons.error_outline_rounded;
    return Icons.hourglass_top_rounded;
  }

  @override
  Widget build(BuildContext context) {
    if (job.isRunning) {
      return Padding(padding: const EdgeInsets.only(bottom: 10),
        child: GenerationPlaceholder(kind: 'Image', prompt: job.prompt,
          status: job.status, modelName: job.modelName));
    }
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: _color.withOpacity(.06),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: _color.withOpacity(.16)),
          ),
          child: Row(children: [
            if (job.imageUrl != null)
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Image.network(job.imageUrl!,
                    width: 52,
                    height: 52,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => _fallbackIcon()),
              )
            else
              _fallbackIcon(),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(job.prompt.isEmpty ? 'Image generation' : job.prompt,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontWeight: FontWeight.w800)),
                    const SizedBox(height: 4),
                    Text(
                        '${job.modelName} • ${job.aspectRatio} • ${job.status.toUpperCase()}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                            color: Color(0xFF64748B), fontSize: 11)),
                    if (job.isRunning) ...[
                      const SizedBox(height: 7),
                      LinearProgressIndicator(
                        value: job.progress / 100,
                        minHeight: 5,
                        borderRadius: BorderRadius.circular(99),
                        color: _color,
                        backgroundColor: _color.withOpacity(.12),
                      ),
                    ],
                    if (job.error != null) ...[
                      const SizedBox(height: 4),
                      Text(job.error!,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                              color: Color(0xFFDC2626), fontSize: 11)),
                    ],
                  ]),
            ),
            const SizedBox(width: 8),
            job.isRunning
                ? Text('${job.progress}%',
                    style: TextStyle(
                        color: _color,
                        fontWeight: FontWeight.w900,
                        fontSize: 12))
                : Icon(_icon, color: _color, size: 22),
          ]),
        ),
      ),
    );
  }

  Widget _fallbackIcon() => Container(
        width: 52,
        height: 52,
        decoration: BoxDecoration(
          color: _color.withOpacity(.12),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Icon(_icon, color: _color),
      );
}

// ==========================================================
// Set_8 Screen 060 / 061: AI Knowledge Base (Set_8 Image 6)
// ==========================================================
class KnowledgeBaseScreen extends StatefulWidget {
  const KnowledgeBaseScreen({super.key});

  @override
  State<KnowledgeBaseScreen> createState() => _KnowledgeBaseScreenState();
}

class _KnowledgeBaseScreenState extends State<KnowledgeBaseScreen> {
  int _selectedTab = 0; // 0: All, 1: Q&A, 2: Documents, 3: Websites, 4: Manual
  final _searchController = TextEditingController();

  final List<Map<String, dynamic>> _entries = [
    {
      'title': 'What is Acme Solutions\' return policy?',
      'desc':
          'Returns are accepted within 30 days of purchase in original condition with invoice.',
      'scope': 'Business',
      'source': 'Returns Policy.pdf',
      'time': '2h ago',
      'isActive': true,
      'type': 'doc',
    },
    {
      'title': 'How can I track my order?',
      'desc':
          'You can track your order using the tracking ID sent to your email or SMS after dispatch.',
      'scope': 'Business',
      'source': 'acmesolutions.com',
      'time': '4h ago',
      'isActive': true,
      'type': 'web',
    },
    {
      'title': 'What payment methods do you accept?',
      'desc': 'We accept UPI, Credit/Debit Cards, Net Banking, and Wallets.',
      'scope': 'Business',
      'source': 'Payment Methods.pdf',
      'time': '6h ago',
      'isActive': true,
      'type': 'doc',
    },
    {
      'title': 'What are your business hours?',
      'desc': 'Our business hours are Monday to Saturday, 10:00 AM to 7:00 PM.',
      'scope': 'Branch – Kothrud',
      'source': 'acmesolutions.com',
      'time': '1d ago',
      'isActive': true,
      'type': 'web',
    },
    {
      'title': 'Do you offer bulk discounts?',
      'desc':
          'Yes, we offer special discounts for bulk orders. Contact our sales team for more details.',
      'scope': 'Business',
      'source': 'Bulk Pricing Guide.pdf',
      'time': '2d ago',
      'isActive': false,
      'type': 'doc',
    },
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    final filtered = _entries.where((item) {
      if (_selectedTab == 1 && item['type'] != 'qa') return false;
      if (_selectedTab == 2 && item['type'] != 'doc') return false;
      if (_selectedTab == 3 && item['type'] != 'web') return false;
      if (_selectedTab == 4 && item['type'] != 'manual') return false;
      if (_searchController.text.isNotEmpty) {
        return item['title']
                .toString()
                .toLowerCase()
                .contains(_searchController.text.toLowerCase()) ||
            item['desc']
                .toString()
                .toLowerCase()
                .contains(_searchController.text.toLowerCase());
      }
      return true;
    }).toList();

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 28),
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: const Color(0xFF0F326A),
                              borderRadius: BorderRadius.circular(20),
                              border:
                                  Border.all(color: const Color(0xFF1E4C9A)),
                            ),
                            child: Row(
                              children: const [
                                Icon(Icons.monetization_on_rounded,
                                    color: Color(0xFFFFC107), size: 16),
                                SizedBox(width: 5),
                                Text('1,250 Credits',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontSize: 12,
                                        fontWeight: FontWeight.bold)),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          const CircleAvatar(
                            radius: 16,
                            backgroundColor: Color(0xFF0D6EFD),
                            child: Icon(Icons.person,
                                color: Colors.white, size: 18),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0D6EFD),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: const Icon(Icons.psychology_rounded,
                            color: Colors.white, size: 22),
                      ),
                      const SizedBox(width: 10),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: const [
                          Text('Page 36 — AI Knowledge Base',
                              style: TextStyle(
                                  color: Color(0xFF93C5FD),
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w600)),
                          Text('Knowledge Base',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 20,
                                  fontWeight: FontWeight.w800)),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Row(
                    children: const [
                      Icon(Icons.location_on_outlined,
                          color: Colors.white70, size: 14),
                      SizedBox(width: 4),
                      Text('Acme Solutions • Pune–Kothrud',
                          style:
                              TextStyle(color: Colors.white70, fontSize: 12)),
                    ],
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  // Search bar + Filter button
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          decoration: BoxDecoration(
                            color:
                                isDark ? const Color(0xFF131B2E) : Colors.white,
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(
                                color: isDark
                                    ? const Color(0xFF263352)
                                    : const Color(0xFFE2E8F0)),
                          ),
                          child: TextField(
                            controller: _searchController,
                            onChanged: (val) => setState(() {}),
                            decoration: const InputDecoration(
                              hintText: 'Search knowledge...',
                              hintStyle: TextStyle(
                                  fontSize: 13, color: Color(0xFF94A3B8)),
                              prefixIcon: Icon(Icons.search_rounded,
                                  size: 20, color: Color(0xFF94A3B8)),
                              border: InputBorder.none,
                              contentPadding:
                                  EdgeInsets.symmetric(vertical: 12),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 14, vertical: 12),
                        decoration: BoxDecoration(
                          color:
                              isDark ? const Color(0xFF131B2E) : Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                              color: isDark
                                  ? const Color(0xFF263352)
                                  : const Color(0xFFE2E8F0)),
                        ),
                        child: Row(
                          children: const [
                            Icon(Icons.filter_list_rounded,
                                color: Color(0xFF0D6EFD), size: 18),
                            SizedBox(width: 4),
                            Text('Filter',
                                style: TextStyle(
                                    color: Color(0xFF0D6EFD),
                                    fontSize: 13,
                                    fontWeight: FontWeight.bold)),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),

                  // 4 Stat Metric Cards
                  Row(
                    children: [
                      Expanded(
                          child: _buildMetricCard(context,
                              count: '186',
                              label: 'Entries',
                              icon: Icons.description_outlined,
                              color: const Color(0xFF0D6EFD))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildMetricCard(context,
                              count: '12',
                              label: 'Documents',
                              icon: Icons.feed_outlined,
                              color: const Color(0xFF10B981))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildMetricCard(context,
                              count: '5',
                              label: 'Websites',
                              icon: Icons.language_rounded,
                              color: const Color(0xFF8B5CF6))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildMetricCard(context,
                              count: 'Updated',
                              label: 'Today',
                              icon: Icons.access_time_rounded,
                              color: const Color(0xFF3B82F6))),
                    ],
                  ),
                  const SizedBox(height: 14),

                  // Tabs
                  Container(
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    padding: const EdgeInsets.all(4),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceAround,
                      children: [
                        _buildTabChip('All', 0),
                        _buildTabChip('Q&A', 1),
                        _buildTabChip('Documents', 2),
                        _buildTabChip('Websites', 3),
                        _buildTabChip('Manual', 4),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Knowledge List
                  ListView.separated(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: filtered.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 12),
                    itemBuilder: (context, index) {
                      final item = filtered[index];
                      return Container(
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
                            Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Expanded(
                                  child: Text(
                                    item['title'],
                                    style: const TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w800),
                                  ),
                                ),
                                Switch(
                                  value: item['isActive'] as bool,
                                  activeColor: const Color(0xFF10B981),
                                  onChanged: (val) =>
                                      setState(() => item['isActive'] = val),
                                ),
                                IconButton(
                                  icon: const Icon(Icons.more_vert_rounded,
                                      size: 20, color: Color(0xFF64748B)),
                                  onPressed: () {},
                                ),
                              ],
                            ),
                            Text(
                              item['desc'],
                              style: TextStyle(
                                  fontSize: 12.5,
                                  color: isDark
                                      ? const Color(0xFF94A3B8)
                                      : const Color(0xFF475569)),
                            ),
                            const SizedBox(height: 10),
                            Row(
                              children: [
                                const Icon(Icons.business_center_outlined,
                                    size: 13, color: Color(0xFF0D6EFD)),
                                const SizedBox(width: 4),
                                Text(item['scope'],
                                    style: const TextStyle(
                                        fontSize: 11.5,
                                        color: Color(0xFF64748B))),
                                const SizedBox(width: 12),
                                Icon(
                                    item['type'] == 'web'
                                        ? Icons.language_rounded
                                        : Icons.description_outlined,
                                    size: 13,
                                    color: const Color(0xFF8B5CF6)),
                                const SizedBox(width: 4),
                                Text(item['source'],
                                    style: const TextStyle(
                                        fontSize: 11.5,
                                        color: Color(0xFF64748B))),
                                const SizedBox(width: 12),
                                const Icon(Icons.access_time_rounded,
                                    size: 13, color: Color(0xFF94A3B8)),
                                const SizedBox(width: 4),
                                Text(item['time'],
                                    style: const TextStyle(
                                        fontSize: 11.5,
                                        color: Color(0xFF94A3B8))),
                              ],
                            ),
                          ],
                        ),
                      );
                    },
                  ),
                  const SizedBox(height: 80),
                ],
              ),
            ),
          ],
        ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/ai-studio/knowledge/add'),
        backgroundColor: const Color(0xFF0D6EFD),
        icon: const Icon(Icons.add_rounded, color: Colors.white),
        label: const Text('Add Knowledge',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800)),
      ),
    );
  }

  Widget _buildMetricCard(BuildContext context,
      {required String count,
      required String label,
      required IconData icon,
      required Color color}) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
            color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(height: 4),
          Text(count,
              style:
                  const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
          Text(label,
              style: const TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
        ],
      ),
    );
  }

  Widget _buildTabChip(String label, int index) {
    final isSelected = _selectedTab == index;
    return InkWell(
      onTap: () => setState(() => _selectedTab = index),
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected
              ? const Color(0xFF0D6EFD).withOpacity(0.12)
              : Colors.transparent,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Text(
          label,
          style: TextStyle(
            color:
                isSelected ? const Color(0xFF0D6EFD) : const Color(0xFF64748B),
            fontWeight: isSelected ? FontWeight.w800 : FontWeight.w600,
            fontSize: 12,
          ),
        ),
      ),
    );
  }
}

// ==========================================================
// Set_8 Screen 062: Review Training (Set_8 Image 7)
// ==========================================================
class ReviewTrainingScreen extends StatefulWidget {
  const ReviewTrainingScreen({super.key});

  @override
  State<ReviewTrainingScreen> createState() => _ReviewTrainingScreenState();
}

class _ReviewTrainingScreenState extends State<ReviewTrainingScreen> {
  bool _understandCheckbox = true;
  bool _isTraining = false;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 28),
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 10, vertical: 5),
                            decoration: BoxDecoration(
                              color: const Color(0xFF0F326A),
                              borderRadius: BorderRadius.circular(20),
                              border:
                                  Border.all(color: const Color(0xFF1E4C9A)),
                            ),
                            child: Row(
                              children: const [
                                Icon(Icons.monetization_on_rounded,
                                    color: Color(0xFFFFC107), size: 16),
                                SizedBox(width: 5),
                                Text('68,540 Credits',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontSize: 12,
                                        fontWeight: FontWeight.bold)),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          const Icon(Icons.notifications_none_rounded,
                              color: Colors.white, size: 24),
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
                          Text('Page 38 of 38',
                              style: TextStyle(
                                  color: Color(0xFF93C5FD),
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600)),
                          Text('Review Training',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 20,
                                  fontWeight: FontWeight.w800)),
                        ],
                      ),
                      const Text('24 of 24',
                          style: TextStyle(
                              color: Colors.white70,
                              fontSize: 13,
                              fontWeight: FontWeight.bold)),
                    ],
                  ),
                  const SizedBox(height: 8),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(4),
                    child: const LinearProgressIndicator(
                      value: 1.0,
                      minHeight: 6,
                      backgroundColor: Color(0xFF1E3A8A),
                      valueColor:
                          AlwaysStoppedAnimation<Color>(Color(0xFF0D6EFD)),
                    ),
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Scope & Model Card
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: const [
                              Text('Training Scope ℹ',
                                  style: TextStyle(
                                      fontSize: 12, color: Color(0xFF64748B))),
                              SizedBox(height: 4),
                              Text(
                                  'Full Knowledge Base\n(All Selected Sources)',
                                  style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w800)),
                            ],
                          ),
                        ),
                        Container(
                            width: 1,
                            height: 40,
                            color: const Color(0xFFE2E8F0)),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('Selected AI Model ℹ',
                                  style: TextStyle(
                                      fontSize: 12, color: Color(0xFF64748B))),
                              const SizedBox(height: 4),
                              Row(
                                children: const [
                                  Icon(Icons.near_me_rounded,
                                      color: Color(0xFF0D6EFD), size: 18),
                                  SizedBox(width: 4),
                                  Text('Dhanode Smart AI',
                                      style: TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w800)),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  const Text('Training Summary',
                      style:
                          TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 10),

                  // 4 Summary Metrics
                  Row(
                    children: [
                      Expanded(
                          child: _buildSummaryBox(
                              context,
                              '24',
                              'Questions',
                              Icons.help_outline_rounded,
                              const Color(0xFF0D6EFD))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildSummaryBox(
                              context,
                              '186',
                              'Knowledge\nEntries',
                              Icons.menu_book_rounded,
                              const Color(0xFF0D6EFD))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildSummaryBox(
                              context,
                              '12',
                              'Documents',
                              Icons.description_outlined,
                              const Color(0xFF0D6EFD))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildSummaryBox(
                              context,
                              '5',
                              'Website\nSources',
                              Icons.language_rounded,
                              const Color(0xFF0D6EFD))),
                    ],
                  ),
                  const SizedBox(height: 18),

                  const Text('Credit Estimate',
                      style:
                          TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 10),

                  // Credit Estimate Box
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
                      children: [
                        _buildCreditRow(context, Icons.help_outline_rounded,
                            'Questionnaire Processing', '120 Credits'),
                        const Divider(height: 20),
                        _buildCreditRow(context, Icons.description_outlined,
                            'Documents Processing', '240 Credits'),
                        const Divider(height: 20),
                        _buildCreditRow(context, Icons.language_rounded,
                            'Website Sources Processing', '90 Credits'),
                        const Divider(height: 20),
                        _buildCreditRow(context, Icons.bolt_rounded,
                            'AI Model Optimization', '50 Credits'),
                        const Divider(height: 24, thickness: 1.5),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: const [
                            Text('Total Estimated Credits',
                                style: TextStyle(
                                    fontSize: 14, fontWeight: FontWeight.w800)),
                            Text('500 Credits',
                                style: TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800,
                                    color: Color(0xFF0D6EFD))),
                          ],
                        ),
                        const SizedBox(height: 14),
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFBFDBFE)),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: const [
                                  Text('Current Balance',
                                      style: TextStyle(
                                          fontSize: 11,
                                          color: Color(0xFF64748B))),
                                  Text('68,540 Credits',
                                      style: TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w800)),
                                ],
                              ),
                              const Icon(Icons.arrow_forward_rounded,
                                  color: Color(0xFF0D6EFD), size: 18),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: const [
                                  Text('Balance After Training',
                                      style: TextStyle(
                                          fontSize: 11,
                                          color: Color(0xFF64748B))),
                                  Text('68,040 Credits',
                                      style: TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w800,
                                          color: Color(0xFF10B981))),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Reusable Knowledge Checkbox
                  Row(
                    children: [
                      Checkbox(
                        value: _understandCheckbox,
                        activeColor: const Color(0xFF0D6EFD),
                        onChanged: (val) =>
                            setState(() => _understandCheckbox = val ?? true),
                      ),
                      const Expanded(
                        child: Text(
                          'I understand that saved knowledge remains reusable across model changes.',
                          style: TextStyle(
                              fontSize: 12.5, fontWeight: FontWeight.w500),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),

                  // Start AI Training Button
                  SizedBox(
                    width: double.infinity,
                    height: 52,
                    child: ElevatedButton.icon(
                      onPressed: _isTraining
                          ? null
                          : () async {
                              setState(() => _isTraining = true);
                              await Future.delayed(
                                  const Duration(milliseconds: 800));
                              if (mounted) {
                                setState(() => _isTraining = false);
                                context.push('/ai-studio/training-success');
                              }
                            },
                      icon: const Icon(Icons.rocket_launch_rounded,
                          color: Colors.white, size: 20),
                      label: _isTraining
                          ? const CircularProgressIndicator(color: Colors.white)
                          : const Text('Start AI Training',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 15)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Info Box
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Icon(Icons.info_outline_rounded,
                            color: Color(0xFF0D6EFD), size: 18),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Once training begins, your AI model will be built using the selected data sources and optimized for best performance.',
                            style: TextStyle(
                                fontSize: 12, color: Color(0xFF1E40AF)),
                          ),
                        ),
                      ],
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

  Widget _buildSummaryBox(BuildContext context, String count, String label,
      IconData icon, Color color) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 6),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
            color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Icon(icon, color: color, size: 22),
          const SizedBox(height: 4),
          Text(count,
              style:
                  const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          Text(label,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 10, color: Color(0xFF64748B))),
        ],
      ),
    );
  }

  Widget _buildCreditRow(
      BuildContext context, IconData icon, String title, String cost) {
    return Row(
      children: [
        Icon(icon, size: 18, color: const Color(0xFF0D6EFD)),
        const SizedBox(width: 8),
        Expanded(
            child: Text(title,
                style: const TextStyle(
                    fontSize: 13, fontWeight: FontWeight.w500))),
        Text(cost,
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
      ],
    );
  }
}

// ==========================================================
// Set_8 Screen 063: Dhanode AI Lab (Set_8 Image 8)
// ==========================================================
class AiLabScreen extends StatefulWidget {
  const AiLabScreen({super.key});

  @override
  State<AiLabScreen> createState() => _AiLabScreenState();
}

class _AiLabScreenState extends State<AiLabScreen> {
  final _messageController = TextEditingController();
  String _selectedModel = 'GPT-4o';

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 28),
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0F326A),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(color: const Color(0xFF1E4C9A)),
                      ),
                      child: Row(
                        children: const [
                          Icon(Icons.star_rounded,
                              color: Color(0xFFFFC107), size: 16),
                          SizedBox(width: 4),
                          Text('Credits 120',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold)),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Text('Dhanode AI Lab',
                            style: TextStyle(
                                color: Colors.white,
                                fontSize: 20,
                                fontWeight: FontWeight.w800)),
                        SizedBox(height: 2),
                        Text('Scope: Acme Solutions • Pune–Kothrud',
                            style:
                                TextStyle(color: Colors.white70, fontSize: 12)),
                      ],
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 12, vertical: 6),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0D6EFD),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Row(
                        children: [
                          Text(_selectedModel,
                              style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold)),
                          const SizedBox(width: 4),
                          const Icon(Icons.keyboard_arrow_down_rounded,
                              color: Colors.white, size: 16),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          // Chat Stream area
          Expanded(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // User bubble
                  Align(
                    alignment: Alignment.centerRight,
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0D6EFD),
                        borderRadius: BorderRadius.circular(16),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: const [
                          Text('What 2 BHK options do you have in Kothrud?',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 13.5,
                                  fontWeight: FontWeight.w500)),
                          SizedBox(height: 4),
                          Text('11:24 AM ✓',
                              style: TextStyle(
                                  color: Colors.white70, fontSize: 10)),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),

                  // AI Response bubble with Rich card
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0D6EFD).withOpacity(0.12),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(Icons.near_me_rounded,
                            color: Color(0xFF0D6EFD), size: 18),
                      ),
                      const SizedBox(width: 10),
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
                              const Text(
                                  'We have several 2 BHK options in Kothrud that fit your requirement and budget.',
                                  style: TextStyle(fontSize: 13, height: 1.4)),
                              const SizedBox(height: 12),

                              // Real estate preview card
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF1F5F9),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Row(
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.all(8),
                                      decoration: BoxDecoration(
                                          color: const Color(0xFFDBEAFE),
                                          borderRadius:
                                              BorderRadius.circular(8)),
                                      child: const Icon(Icons.apartment_rounded,
                                          color: Color(0xFF0D6EFD), size: 22),
                                    ),
                                    const SizedBox(width: 10),
                                    Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: const [
                                        Text('2 BHK Homes in Kothrud',
                                            style: TextStyle(
                                                fontSize: 13,
                                                fontWeight: FontWeight.bold)),
                                        Text('Starting from ₹75L onwards',
                                            style: TextStyle(
                                                fontSize: 12,
                                                fontWeight: FontWeight.bold,
                                                color: Color(0xFF0D6EFD))),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 10),

                              _buildCheckBullet(
                                  'Prime locations with great connectivity'),
                              _buildCheckBullet(
                                  'Well-ventilated homes with smart layouts'),
                              _buildCheckBullet(
                                  'Amenities: Gym, Clubhouse, Security, Parking'),
                              _buildCheckBullet(
                                  'Ready-to-move & under-construction options'),

                              const SizedBox(height: 12),
                              // Action Card
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFEFF6FF),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                      color: const Color(0xFFBFDBFE)),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: const [
                                        Icon(Icons.calendar_today_outlined,
                                            color: Color(0xFF0D6EFD), size: 18),
                                        SizedBox(width: 8),
                                        Text('Ready to see your options?',
                                            style: TextStyle(
                                                fontSize: 13,
                                                fontWeight: FontWeight.bold)),
                                      ],
                                    ),
                                    const SizedBox(height: 2),
                                    const Text(
                                        'Schedule a site visit and get expert guidance.',
                                        style: TextStyle(
                                            fontSize: 11.5,
                                            color: Color(0xFF64748B))),
                                    const SizedBox(height: 10),
                                    SizedBox(
                                      width: double.infinity,
                                      height: 38,
                                      child: ElevatedButton(
                                        onPressed: () {},
                                        style: ElevatedButton.styleFrom(
                                          backgroundColor:
                                              const Color(0xFF0D6EFD),
                                          shape: RoundedRectangleBorder(
                                              borderRadius:
                                                  BorderRadius.circular(10)),
                                        ),
                                        child: const Text('Schedule Visit',
                                            style: TextStyle(
                                                color: Colors.white,
                                                fontWeight: FontWeight.bold,
                                                fontSize: 13)),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 6),
                              const Align(
                                alignment: Alignment.centerRight,
                                child: Text('11:24 AM',
                                    style: TextStyle(
                                        fontSize: 10,
                                        color: Color(0xFF94A3B8))),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),

                  // Response Meta Card
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceAround,
                          children: [
                            _buildMetaPill(
                                Icons.description_outlined, 'Sources', '3'),
                            _buildMetaPill(Icons.verified_user_outlined,
                                'Confidence', '94%'),
                            _buildMetaPill(Icons.monetization_on_outlined,
                                'Cost', '1 credit'),
                          ],
                        ),
                        const Divider(height: 16),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Row(
                              children: const [
                                Text('Was this response helpful?  ',
                                    style: TextStyle(
                                        fontSize: 11.5,
                                        color: Color(0xFF64748B))),
                                Icon(Icons.thumb_up_alt_outlined,
                                    size: 16, color: Color(0xFF64748B)),
                                SizedBox(width: 8),
                                Icon(Icons.thumb_down_alt_outlined,
                                    size: 16, color: Color(0xFF64748B)),
                              ],
                            ),
                            InkWell(
                              onTap: () => context.push('/ai-studio/knowledge'),
                              child: Row(
                                children: const [
                                  Icon(Icons.edit_outlined,
                                      size: 14, color: Color(0xFF0D6EFD)),
                                  SizedBox(width: 4),
                                  Text('Edit Knowledge',
                                      style: TextStyle(
                                          color: Color(0xFF0D6EFD),
                                          fontSize: 12,
                                          fontWeight: FontWeight.bold)),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),

                  const Text('Suggested test prompts',
                      style:
                          TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),

                  _buildSuggestedPrompt(context,
                      'Show me 2 BHK properties under ₹80L in Kothrud'),
                  _buildSuggestedPrompt(
                      context, 'Compare 2 BHK vs 3 BHK in Kothrud'),
                  _buildSuggestedPrompt(
                      context, 'List projects near Kothrud Depot'),
                ],
              ),
            ),
          ),

          // Bottom Input bar
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF131B2E) : Colors.white,
              border: Border(
                  top: BorderSide(
                      color: isDark
                          ? const Color(0xFF263352)
                          : const Color(0xFFE2E8F0))),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 14),
                    decoration: BoxDecoration(
                      color: isDark
                          ? const Color(0xFF1E293B)
                          : const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(24),
                    ),
                    child: TextField(
                      controller: _messageController,
                      decoration: const InputDecoration(
                        hintText: 'Ask your AI anything',
                        hintStyle:
                            TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                        border: InputBorder.none,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                CircleAvatar(
                  radius: 22,
                  backgroundColor: const Color(0xFF0D6EFD),
                  child: const Icon(Icons.send_rounded,
                      color: Colors.white, size: 18),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCheckBullet(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.check_circle_outline_rounded,
              color: Color(0xFF0D6EFD), size: 16),
          const SizedBox(width: 6),
          Expanded(child: Text(text, style: const TextStyle(fontSize: 12.5))),
        ],
      ),
    );
  }

  Widget _buildMetaPill(IconData icon, String label, String value) {
    return Row(
      children: [
        Icon(icon, size: 16, color: const Color(0xFF0D6EFD)),
        const SizedBox(width: 4),
        Text('$label: ',
            style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
        Text(value,
            style:
                const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold)),
      ],
    );
  }

  Widget _buildSuggestedPrompt(BuildContext context, String prompt) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        onTap: () {
          setState(() => _messageController.text = prompt);
        },
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(
            color: isDark ? const Color(0xFF131B2E) : Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
                color:
                    isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(prompt,
                  style: const TextStyle(
                      fontSize: 12.5, fontWeight: FontWeight.w600)),
              const Icon(Icons.arrow_forward_ios_rounded,
                  size: 12, color: Color(0xFF0D6EFD)),
            ],
          ),
        ),
      ),
    );
  }
}

// ==========================================================
// Set_8 Screen 064: Training Complete (Set_8 Image 9)
// ==========================================================
class TrainingSuccessScreen extends StatelessWidget {
  const TrainingSuccessScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 28),
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0F326A),
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(color: const Color(0xFF1E4C9A)),
                        ),
                        child: Row(
                          children: const [
                            Icon(Icons.monetization_on_rounded,
                                color: Color(0xFFFFC107), size: 16),
                            SizedBox(width: 5),
                            Text('12,540 Credits',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold)),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      const Icon(Icons.notifications_none_rounded,
                          color: Colors.white, size: 24),
                    ],
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                children: [
                  // Page Badge
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0D6EFD),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: const Text('Page 40 — Training Complete',
                        style: TextStyle(
                            color: Colors.white,
                            fontSize: 12,
                            fontWeight: FontWeight.bold)),
                  ),
                  const SizedBox(height: 16),

                  const Text('Your AI Is Ready!',
                      style:
                          TextStyle(fontSize: 24, fontWeight: FontWeight.w900)),
                  const SizedBox(height: 4),
                  const Text('Your AI is trained, tested, and ready to engage.',
                      style: TextStyle(fontSize: 13, color: Color(0xFF64748B))),
                  const SizedBox(height: 24),

                  // Mascot 3D Illustration Graphic
                  Container(
                    height: 180,
                    width: 180,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: RadialGradient(
                        colors: [
                          const Color(0xFF38BDF8).withOpacity(0.4),
                          Colors.transparent
                        ],
                      ),
                    ),
                    child: Center(
                      child: Container(
                        padding: const EdgeInsets.all(24),
                        decoration: const BoxDecoration(
                          color: Color(0xFF0D6EFD),
                          shape: BoxShape.circle,
                          boxShadow: [
                            BoxShadow(
                                color: Color(0x660D6EFD),
                                blurRadius: 20,
                                offset: Offset(0, 8)),
                          ],
                        ),
                        child: const Icon(Icons.smart_toy_rounded,
                            size: 70, color: Colors.white),
                      ),
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Training Health card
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
                        const Text('Training Health',
                            style: TextStyle(
                                fontSize: 12, color: Color(0xFF64748B))),
                        const SizedBox(height: 4),
                        Row(
                          children: const [
                            Text('100% ',
                                style: TextStyle(
                                    fontSize: 22,
                                    fontWeight: FontWeight.w900,
                                    color: Color(0xFF10B981))),
                            Text('Excellent ✓',
                                style: TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF10B981))),
                          ],
                        ),
                        const SizedBox(height: 8),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(4),
                          child: const LinearProgressIndicator(
                            value: 1.0,
                            minHeight: 6,
                            valueColor: AlwaysStoppedAnimation<Color>(
                                Color(0xFF10B981)),
                            backgroundColor: Color(0xFFE2E8F0),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Training Summary (4 metrics)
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
                        const Text('Training Summary',
                            style: TextStyle(
                                fontSize: 14, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                                child: _buildSummaryMetric(
                                    Icons.psychology_outlined,
                                    'Model',
                                    'Dhanode Smart AI')),
                            Expanded(
                                child: _buildSummaryMetric(
                                    Icons.location_on_outlined,
                                    'Scope',
                                    'Pune–Kothrud')),
                            Expanded(
                                child: _buildSummaryMetric(
                                    Icons.description_outlined,
                                    'Knowledge Items',
                                    '227')),
                            Expanded(
                                child: _buildSummaryMetric(
                                    Icons.monetization_on_outlined,
                                    'Credits Used',
                                    '500')),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // AI Capabilities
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
                        const Text('AI Capabilities',
                            style: TextStyle(
                                fontSize: 14, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 10),
                        _buildCapabilityRow('Answer customer questions'),
                        _buildCapabilityRow('Qualify leads'),
                        _buildCapabilityRow('Recommend products'),
                        _buildCapabilityRow('Handle follow-ups'),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Connect WhatsApp button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () => context.push('/whatsapp/connect'),
                      icon: const Icon(Icons.chat_bubble_rounded,
                          color: Colors.white, size: 18),
                      label: const Text('Connect WhatsApp',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.w800,
                              fontSize: 15)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Go to Dashboard
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: OutlinedButton.icon(
                      onPressed: () => context.go('/dashboard'),
                      icon: const Icon(Icons.grid_view_rounded,
                          color: Color(0xFF0D6EFD), size: 18),
                      label: const Text('Go to Dashboard',
                          style: TextStyle(
                              color: Color(0xFF0D6EFD),
                              fontWeight: FontWeight.w800,
                              fontSize: 15)),
                      style: OutlinedButton.styleFrom(
                        side: const BorderSide(color: Color(0xFF0D6EFD)),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),

                  TextButton(
                    onPressed: () => context.push('/ai-studio/lab'),
                    child: const Text('Test AI Again',
                        style: TextStyle(
                            color: Color(0xFF0D6EFD),
                            fontWeight: FontWeight.bold,
                            fontSize: 14)),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSummaryMetric(IconData icon, String title, String val) {
    return Column(
      children: [
        Icon(icon, color: const Color(0xFF0D6EFD), size: 20),
        const SizedBox(height: 4),
        Text(title,
            style: const TextStyle(fontSize: 10, color: Color(0xFF64748B))),
        Text(val,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
      ],
    );
  }

  Widget _buildCapabilityRow(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          const Icon(Icons.check_circle_outline_rounded,
              color: Color(0xFF10B981), size: 18),
          const SizedBox(width: 8),
          Text(text,
              style:
                  const TextStyle(fontSize: 13, fontWeight: FontWeight.w500)),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_8 Screen 065: Add Knowledge (Set_8 Image 10)
// ==========================================================
class AddKnowledgeScreen extends StatefulWidget {
  const AddKnowledgeScreen({super.key});

  @override
  State<AddKnowledgeScreen> createState() => _AddKnowledgeScreenState();
}

class _AddKnowledgeScreenState extends State<AddKnowledgeScreen> {
  int _selectedSourceType =
      0; // 0: Manual Q&A, 1: Upload Document, 2: Website URL, 3: FAQ Import
  final _questionController =
      TextEditingController(text: 'What is your booking process?');
  final _answerController = TextEditingController(
    text: 'Our booking process is simple and transparent:\n'
        '1. Choose a service – Select the service you need from our list.\n'
        '2. Pick a date & time – Choose a convenient date and time slot.\n'
        '3. Confirm details – Provide your details and any special requests.\n'
        '4. Make payment – Pay securely online or choose cash on arrival.\n'
        '5. Get confirmation – You\'ll receive a confirmation message with booking details.\n'
        'You can modify or cancel your booking up to 24 hours before the scheduled time.',
  );
  String _selectedCategory = 'Sales Process';
  String _selectedScope = 'Branch only';
  bool _allowAiImprove = true;

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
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
              child: Row(
                children: [
                  IconButton(
                    icon: const Icon(Icons.arrow_back_ios_new_rounded,
                        color: Colors.white, size: 20),
                    onPressed: () => context.pop(),
                  ),
                  const SizedBox(width: 6),
                  const Text('Add Knowledge',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 18,
                          fontWeight: FontWeight.w800)),
                  const Spacer(),
                  const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 26),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Source Type',
                      style:
                          TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 10),

                  // 4 Source Types
                  Row(
                    children: [
                      Expanded(
                          child: _buildSourceTypeCard(
                              0, 'Manual Q&A', Icons.help_outline_rounded)),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildSourceTypeCard(1, 'Upload Document',
                              Icons.description_outlined)),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildSourceTypeCard(
                              2, 'Website URL', Icons.language_rounded)),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildSourceTypeCard(
                              3, 'FAQ Import', Icons.forum_outlined)),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Form Container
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
                        const Text('Question *',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 6),
                        TextField(
                          controller: _questionController,
                          decoration: InputDecoration(
                            filled: true,
                            fillColor: isDark
                                ? const Color(0xFF1E293B)
                                : const Color(0xFFF8FAFC),
                            border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12)),
                            contentPadding: const EdgeInsets.all(12),
                          ),
                        ),
                        const SizedBox(height: 14),

                        const Text('Answer *',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 6),
                        TextField(
                          controller: _answerController,
                          maxLines: 7,
                          decoration: InputDecoration(
                            filled: true,
                            fillColor: isDark
                                ? const Color(0xFF1E293B)
                                : const Color(0xFFF8FAFC),
                            border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12)),
                            contentPadding: const EdgeInsets.all(12),
                          ),
                        ),
                        const SizedBox(height: 14),

                        const Text('Category *',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 6),
                        DropdownButtonFormField<String>(
                          value: _selectedCategory,
                          items: [
                            'Sales Process',
                            'Pricing & Plans',
                            'Support & Operations',
                            'General'
                          ]
                              .map((c) => DropdownMenuItem(
                                  value: c,
                                  child: Text(c,
                                      style: const TextStyle(fontSize: 13))))
                              .toList(),
                          onChanged: (val) =>
                              setState(() => _selectedCategory = val!),
                          decoration: InputDecoration(
                            filled: true,
                            fillColor: isDark
                                ? const Color(0xFF1E293B)
                                : const Color(0xFFF8FAFC),
                            border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                        const SizedBox(height: 14),

                        const Text('Tags *',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 6),
                        Wrap(
                          spacing: 8,
                          children: [
                            _buildTagChip('booking'),
                            _buildTagChip('payment'),
                          ],
                        ),
                        const SizedBox(height: 14),

                        const Text('Scope *',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 6),
                        DropdownButtonFormField<String>(
                          value: _selectedScope,
                          items: ['Entire Business', 'Branch only']
                              .map((s) => DropdownMenuItem(
                                  value: s,
                                  child: Text(s,
                                      style: const TextStyle(fontSize: 13))))
                              .toList(),
                          onChanged: (val) =>
                              setState(() => _selectedScope = val!),
                          decoration: InputDecoration(
                            filled: true,
                            fillColor: isDark
                                ? const Color(0xFF1E293B)
                                : const Color(0xFFF8FAFC),
                            border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                            'This knowledge will be available only within the selected branch.',
                            style: TextStyle(
                                fontSize: 11, color: Color(0xFF64748B))),
                        const SizedBox(height: 14),

                        // Allow AI Improve Toggle
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: const [
                                    Text('Allow AI to improve wording',
                                        style: TextStyle(
                                            fontSize: 13,
                                            fontWeight: FontWeight.bold)),
                                    Text(
                                        'AI may refine phrasing for clarity and consistency.',
                                        style: TextStyle(
                                            fontSize: 11,
                                            color: Color(0xFF64748B))),
                                  ],
                                ),
                              ),
                              Switch(
                                value: _allowAiImprove,
                                activeColor: const Color(0xFF0D6EFD),
                                onChanged: (val) =>
                                    setState(() => _allowAiImprove = val),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Credit Estimate bar
                  Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 14, vertical: 10),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: const [
                        Row(
                          children: [
                            Icon(Icons.monetization_on_rounded,
                                color: Color(0xFFFFC107), size: 18),
                            SizedBox(width: 6),
                            Text('Credit Estimate',
                                style: TextStyle(
                                    fontSize: 13, fontWeight: FontWeight.w600)),
                          ],
                        ),
                        Text('4 credits',
                            style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0D6EFD))),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Save Buttons
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content: Text('Knowledge saved successfully!'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                        context.pop();
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                      child: const Text('Save Knowledge',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
                    ),
                  ),
                  const SizedBox(height: 10),

                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: OutlinedButton(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content:
                                  Text('Knowledge item saved! Ready for next.'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                        setState(() {
                          _questionController.clear();
                          _answerController.clear();
                        });
                      },
                      style: OutlinedButton.styleFrom(
                        side: const BorderSide(color: Color(0xFF0D6EFD)),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                      child: const Text('Save & Add Another',
                          style: TextStyle(
                              color: Color(0xFF0D6EFD),
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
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

  Widget _buildSourceTypeCard(int index, String label, IconData icon) {
    final isSelected = _selectedSourceType == index;
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    return InkWell(
      onTap: () => setState(() => _selectedSourceType = index),
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 4),
        decoration: BoxDecoration(
          color: isSelected
              ? const Color(0xFFEFF6FF)
              : (isDark ? const Color(0xFF131B2E) : Colors.white),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: isSelected
                ? const Color(0xFF0D6EFD)
                : (isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
            width: isSelected ? 1.5 : 1,
          ),
        ),
        child: Column(
          children: [
            if (isSelected)
              const Align(
                alignment: Alignment.topRight,
                child: Icon(Icons.check_circle_rounded,
                    color: Color(0xFF0D6EFD), size: 14),
              ),
            Icon(icon,
                color: isSelected
                    ? const Color(0xFF0D6EFD)
                    : const Color(0xFF64748B),
                size: 22),
            const SizedBox(height: 6),
            Text(
              label,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 10.5,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                color: isSelected
                    ? const Color(0xFF0D6EFD)
                    : (isDark ? Colors.white70 : const Color(0xFF334155)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTagChip(String tag) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: const Color(0xFF0D6EFD),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(tag,
              style: const TextStyle(
                  color: Colors.white,
                  fontSize: 12,
                  fontWeight: FontWeight.bold)),
          const SizedBox(width: 4),
          const Icon(Icons.close_rounded, color: Colors.white, size: 14),
        ],
      ),
    );
  }
}

class _KnowledgeBaseStatusCard extends StatefulWidget {
  const _KnowledgeBaseStatusCard(
      {required this.businessId, required this.branchId, required this.isDark});
  final String? businessId;
  final String? branchId;
  final bool isDark;

  @override
  State<_KnowledgeBaseStatusCard> createState() =>
      _KnowledgeBaseStatusCardState();
}

class _KnowledgeBaseStatusCardState extends State<_KnowledgeBaseStatusCard> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(covariant _KnowledgeBaseStatusCard oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.businessId != widget.businessId ||
        oldWidget.branchId != widget.branchId) _load();
  }

  void _load() {
    _future = widget.businessId == null
        ? Future.value(<String, dynamic>{})
        : GuidedTrainingRepository()
            .progress(widget.businessId!, branchId: widget.branchId);
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const SizedBox(
                height: 92, child: Center(child: CircularProgressIndicator()));
          }
          final data = snapshot.data ?? const <String, dynamic>{};
          final ready = data['is_ready'] == true;
          final accuracy = data['accuracy_percentage'] ?? 0;
          final updated =
              DateTime.tryParse('${data['last_synced_at'] ?? ''}')?.toLocal();
          final updatedLabel = updated == null
              ? 'Not synced yet'
              : '${updated.day}/${updated.month} ${TimeOfDay.fromDateTime(updated).format(context)}';
          return Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: widget.isDark ? const Color(0xFF131B2E) : Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                  color: widget.isDark
                      ? const Color(0xFF263352)
                      : const Color(0xFFE2E8F0)),
            ),
            child: Column(children: [
              Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
                Row(children: [
                  Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(
                          color: ready
                              ? const Color(0xFF10B981)
                              : const Color(0xFFF59E0B),
                          shape: BoxShape.circle)),
                  const SizedBox(width: 8),
                  Text(ready ? 'Live & Syncing' : 'Training Required',
                      style: TextStyle(
                          color: ready
                              ? const Color(0xFF10B981)
                              : const Color(0xFFF59E0B),
                          fontWeight: FontWeight.bold,
                          fontSize: 13)),
                ]),
                Text('Accuracy: $accuracy%',
                    style: const TextStyle(
                        fontWeight: FontWeight.w800, fontSize: 13)),
              ]),
              const SizedBox(height: 10),
              const Divider(height: 1),
              const SizedBox(height: 10),
              Row(children: [
                Expanded(
                    child: Text(
                        '${data['products_count'] ?? 0} Products • ${data['faqs_count'] ?? 0} FAQs • ${data['documents_count'] ?? 0} Documents',
                        style: const TextStyle(
                            fontSize: 12, color: Color(0xFF64748B)))),
                Text(updatedLabel,
                    style: const TextStyle(
                        fontSize: 11, color: Color(0xFF94A3B8))),
              ]),
            ]),
          );
        },
      );
}
