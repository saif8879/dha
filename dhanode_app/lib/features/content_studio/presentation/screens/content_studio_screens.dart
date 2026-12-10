import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../ai_studio/data/image_generation_repository.dart';
import '../../../../core/widgets/dhanode_logo.dart';

// ==========================================================
// Set_14 Screen: AI Content Studio Hub & Generator
// ==========================================================
class AiContentStudioHubScreen extends StatelessWidget {
  const AiContentStudioHubScreen({super.key});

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
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 28),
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
                            Icon(Icons.auto_awesome_rounded,
                                color: Color(0xFFFFC107), size: 14),
                            SizedBox(width: 4),
                            Text('68,040 Credits',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold)),
                          ],
                        ),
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
                          Text('AI Content Studio',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 22,
                                  fontWeight: FontWeight.w900)),
                          Text(
                              'Generate Marketing Creatives, Copy & Video Scripts',
                              style: TextStyle(
                                  color: Colors.white70, fontSize: 12)),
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
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Create New Marketing Asset',
                      style:
                          TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),

                  // 4 Creator Cards Grid
                  Row(
                    children: [
                      Expanded(
                        child: _buildToolCard(
                          context,
                          icon: Icons.image_outlined,
                          title: 'Social Poster',
                          desc: 'AI Real Estate & Retail Banners',
                          color: const Color(0xFF0D6EFD),
                          onTap: () => context.push('/content/poster-creator'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: _buildToolCard(
                          context,
                          icon: Icons.edit_note_rounded,
                          title: 'Ad Copy Writer',
                          desc: 'Meta, Google & WhatsApp Copy',
                          color: const Color(0xFF10B981),
                          onTap: () => context.push('/content/prompt-gen'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: _buildToolCard(
                          context,
                          icon: Icons.video_camera_back_outlined,
                          title: 'Video Reel Scripts',
                          desc: 'Hook, Pitch & Call to Action',
                          color: const Color(0xFF8B5CF6),
                          onTap: () => context.push('/content/prompt-gen'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: _buildToolCard(
                          context,
                          icon: Icons.collections_bookmark_outlined,
                          title: 'Asset Library',
                          desc: 'Saved Designs & Media Files',
                          color: const Color(0xFFD97706),
                          onTap: () => context.push('/content/asset-library'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),

                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Recent Generated Creatives',
                          style: TextStyle(
                              fontSize: 15, fontWeight: FontWeight.w800)),
                      TextButton(
                          onPressed: () =>
                              context.push('/content/asset-library'),
                          child: const Text('View All',
                              style: TextStyle(
                                  color: Color(0xFF0D6EFD),
                                  fontWeight: FontWeight.bold))),
                    ],
                  ),

                  _buildRecentAssetCard(
                      '2 BHK Luxury Launch Poster',
                      'Instagram Post (1080x1080) • High Quality',
                      '2 credits used'),
                  const SizedBox(height: 10),
                  _buildRecentAssetCard(
                      'WhatsApp Weekend Site Visit Hook',
                      'Ad Copy (Hindi + English) • 4 Variations',
                      '1 credit used'),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildToolCard(BuildContext context,
      {required IconData icon,
      required String title,
      required String desc,
      required Color color,
      required VoidCallback onTap}) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                  color: color.withOpacity(0.12),
                  borderRadius: BorderRadius.circular(10)),
              child: Icon(icon, color: color, size: 24),
            ),
            const SizedBox(height: 10),
            Text(title,
                style:
                    const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
            const SizedBox(height: 2),
            Text(desc,
                style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
          ],
        ),
      ),
    );
  }

  Widget _buildRecentAssetCard(String title, String subtitle, String cost) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: const Color(0xFFEFF6FF),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(Icons.auto_awesome_rounded,
                color: Color(0xFF0D6EFD), size: 22),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title,
                    style: const TextStyle(
                        fontSize: 13.5, fontWeight: FontWeight.w800)),
                Text(subtitle,
                    style: const TextStyle(
                        fontSize: 11, color: Color(0xFF64748B))),
              ],
            ),
          ),
          Text(cost,
              style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF0D6EFD))),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_14 Screen: AI Poster Creator & Templates
// ==========================================================
class AiPosterCreatorScreen extends StatelessWidget {
  const AiPosterCreatorScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('AI Poster Creator',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Describe what poster you need',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFE2E8F0))),
              child: const TextField(
                maxLines: 4,
                decoration: InputDecoration(
                  hintText:
                      'e.g. Modern luxury 2 BHK apartment with swimming pool view, Diwali discount offer, call to action button...',
                  border: InputBorder.none,
                ),
              ),
            ),
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton.icon(
                onPressed: () {
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
                      content:
                          Text('Generating poster with Dhanode Vision AI...'),
                      backgroundColor: Color(0xFF0D6EFD)));
                },
                icon: const Icon(Icons.auto_awesome_rounded,
                    color: Colors.white, size: 18),
                label: const Text('Generate Poster (2 Credits)',
                    style: TextStyle(
                        color: Colors.white, fontWeight: FontWeight.bold)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0D6EFD),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================================
// Set_15 Screen: Creative Asset Library & Gallery
// ==========================================================
class CreativeAssetLibraryScreen extends StatelessWidget {
  const CreativeAssetLibraryScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Creative Asset Library',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: GridView.builder(
        padding: const EdgeInsets.all(16),
        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            crossAxisSpacing: 12,
            mainAxisSpacing: 12,
            childAspectRatio: 0.85),
        itemCount: 4,
        itemBuilder: (context, index) {
          return Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Container(
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius:
                          const BorderRadius.vertical(top: Radius.circular(14)),
                    ),
                    child: const Center(
                        child: Icon(Icons.image_outlined,
                            color: Color(0xFF0D6EFD), size: 40)),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.all(10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: const [
                      Text('Campaign Creative #4',
                          style: TextStyle(
                              fontSize: 12, fontWeight: FontWeight.w800)),
                      Text('1080 x 1080 • PNG',
                          style: TextStyle(
                              fontSize: 10.5, color: Color(0xFF64748B))),
                    ],
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

// ==============================================================================
// SCREEN 077 (Set 18 - Image 1): Image Generation Result Screen
// ==============================================================================
class ImageGenerationResultScreen extends StatefulWidget {
  const ImageGenerationResultScreen({super.key});

  @override
  State<ImageGenerationResultScreen> createState() =>
      _ImageGenerationResultScreenState();
}

class _ImageGenerationResultScreenState
    extends State<ImageGenerationResultScreen> {
  int _selectedVariant = 1; // 1: Dark blue theme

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
        title: const Text('Image Generation Result',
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
            child: const Text('75 / 120',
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
              // Hero Preview Box
              Container(
                height: 320,
                width: double.infinity,
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                      colors: [Color(0xFF0D6EFD), Color(0xFF0A1B39)],
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: const Stack(
                  children: [
                    Padding(
                      padding: EdgeInsets.all(24),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('AI WhatsApp\nCRM',
                              style: TextStyle(
                                  fontSize: 28,
                                  fontWeight: FontWeight.w900,
                                  color: Colors.white,
                                  height: 1.1)),
                          SizedBox(height: 8),
                          Text(
                              'Automate chats. Capture leads. Close more deals.',
                              style: TextStyle(
                                  fontSize: 12, color: Colors.white70)),
                          Spacer(),
                          Row(children: [
                            Icon(Icons.flash_on, color: Colors.white, size: 20),
                            SizedBox(width: 6),
                            Text('Dhanode Solutions',
                                style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: Colors.white))
                          ]),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Variants Row
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Variants',
                      style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0F172A))),
                  Text('${_selectedVariant + 1} / 4 selected',
                      style: const TextStyle(
                          fontSize: 11, color: Color(0xFF64748B))),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                      child:
                          _buildVariantTile(0, '1', const Color(0xFFEFF6FF))),
                  const SizedBox(width: 8),
                  Expanded(
                      child:
                          _buildVariantTile(1, '2', const Color(0xFF0D6EFD))),
                  const SizedBox(width: 8),
                  Expanded(child: _buildVariantTile(2, '3', Colors.white)),
                  const SizedBox(width: 8),
                  Expanded(
                      child:
                          _buildVariantTile(3, '4', const Color(0xFF0A1B39))),
                ],
              ),
              const SizedBox(height: 24),

              // 4 Action Buttons Row
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () {},
                      icon: const Icon(Icons.download_rounded,
                          size: 14, color: Color(0xFF0D6EFD)),
                      label: const Text('Download',
                          style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF0D6EFD))),
                      style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFF0D6EFD)),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                          padding: const EdgeInsets.symmetric(vertical: 12)),
                    ),
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => context.pop(),
                      icon: const Icon(Icons.edit_outlined,
                          size: 14, color: Color(0xFF0D6EFD)),
                      label: const Text('Edit',
                          style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF0D6EFD))),
                      style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFF0D6EFD)),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                          padding: const EdgeInsets.symmetric(vertical: 12)),
                    ),
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () =>
                          context.push('/ai-studio/social-connect'),
                      icon: const Icon(Icons.campaign_outlined,
                          color: Colors.white, size: 14),
                      label: const Text('Create Ad',
                          style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Colors.white)),
                      style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0D6EFD),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                          padding: const EdgeInsets.symmetric(vertical: 12)),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),

              // Credits Banner
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(12)),
                child: const Row(
                  children: [
                    Icon(Icons.monetization_on_outlined,
                        color: Color(0xFF0D6EFD), size: 16),
                    SizedBox(width: 8),
                    Text('20 credits used',
                        style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0D6EFD))),
                    Spacer(),
                    Text('View History >',
                        style: TextStyle(
                            fontSize: 11,
                            color: Color(0xFF0D6EFD),
                            fontWeight: FontWeight.bold)),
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

  Widget _buildVariantTile(int id, String num, Color color) {
    final bool isSelected = _selectedVariant == id;

    return InkWell(
      onTap: () => setState(() => _selectedVariant = id),
      child: Container(
        height: 70,
        decoration: BoxDecoration(
          color: color,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0),
              width: isSelected ? 2.5 : 1),
        ),
        child: Center(
            child: Text(num,
                style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: color == const Color(0xFF0A1B39) ||
                            color == const Color(0xFF0D6EFD)
                        ? Colors.white
                        : const Color(0xFF0F172A)))),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 078 (Set 18 - Image 2): AI Image Generator Screen
// ==============================================================================
class ContentImageGeneratorScreen extends StatefulWidget {
  const ContentImageGeneratorScreen({super.key});

  @override
  State<ContentImageGeneratorScreen> createState() =>
      _ContentImageGeneratorScreenState();
}

class _ContentImageGeneratorScreenState
    extends State<ContentImageGeneratorScreen> {
  int _selectedStyle = 0; // 0: Realistic, 1: 3D, 2: Minimal, 3: Illustration
  int _selectedRatio = 0; // 0: 1:1, 1: 4:5, 2: 9:16
  bool _applyBrandKit = true;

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
        title: const Text('AI Image Generator',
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
            child: const Text('74 / 120',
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
              const Text(
                  'Create stunning visuals for your CRM, campaigns, and more.',
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              const SizedBox(height: 16),

              // Prompt Box
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Prompt',
                      style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0F172A))),
                  TextButton.icon(
                      onPressed: () {},
                      icon: const Icon(Icons.auto_awesome,
                          size: 14, color: Color(0xFF0D6EFD)),
                      label: const Text('Enhance',
                          style: TextStyle(
                              fontSize: 12, color: Color(0xFF0D6EFD)))),
                ],
              ),
              const SizedBox(height: 6),
              TextField(
                maxLines: 4,
                controller: TextEditingController(
                    text:
                        'Premium CRM software dashboard on a laptop screen in a modern office, showing leads, analytics, and insights. Clean UI, blue theme, professional and trustworthy mood.'),
                decoration: InputDecoration(
                  suffixText: '116 / 500',
                  filled: true,
                  fillColor: Colors.white,
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
                ),
              ),
              const SizedBox(height: 20),

              // Choose Style Grid
              const Text('Choose a style',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                      child: _buildStyleCard(
                          0, Icons.camera_alt_outlined, 'Realistic')),
                  const SizedBox(width: 8),
                  Expanded(
                      child:
                          _buildStyleCard(1, Icons.view_in_ar_rounded, '3D')),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildStyleCard(
                          2, Icons.crop_square_rounded, 'Minimal')),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildStyleCard(
                          3, Icons.brush_outlined, 'Illustration')),
                ],
              ),
              const SizedBox(height: 20),

              // Aspect Ratio Row
              const Text('Aspect ratio',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(child: _buildRatioCard(0, '1:1')),
                  const SizedBox(width: 8),
                  Expanded(child: _buildRatioCard(1, '4:5')),
                  const SizedBox(width: 8),
                  Expanded(child: _buildRatioCard(2, '9:16')),
                ],
              ),
              const SizedBox(height: 20),

              // Brand Kit Switch Card
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Row(
                  children: [
                    const CircleAvatar(
                        radius: 16,
                        backgroundColor: Color(0xFFEFF6FF),
                        child: Icon(Icons.local_offer_outlined,
                            color: Color(0xFF0D6EFD), size: 18)),
                    const SizedBox(width: 10),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Apply Brand Kit',
                              style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A))),
                          Text('Use brand colors, logo, and typography',
                              style: TextStyle(
                                  fontSize: 10, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    Switch(
                        value: _applyBrandKit,
                        activeColor: const Color(0xFF0D6EFD),
                        onChanged: (v) => setState(() => _applyBrandKit = v)),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Generate Image Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/ai-studio/image-result'),
                  icon: const Icon(Icons.auto_awesome,
                      color: Colors.white, size: 18),
                  label: const Text('Generate Image · 20 credits',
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

  Widget _buildStyleCard(int id, IconData icon, String label) {
    final bool isSelected = _selectedStyle == id;

    return InkWell(
      onTap: () => setState(() => _selectedStyle = id),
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

  Widget _buildRatioCard(int id, String label) {
    final bool isSelected = _selectedRatio == id;

    return InkWell(
      onTap: () => setState(() => _selectedRatio = id),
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
        child: Center(
            child: Text(label,
                style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: isSelected
                        ? const Color(0xFF0D6EFD)
                        : const Color(0xFF64748B)))),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 079 (Set 18 - Image 3): AI Video Generator Screen
// ==============================================================================
class LegacyAiVideoGeneratorScreen extends ConsumerStatefulWidget {
  const LegacyAiVideoGeneratorScreen({super.key});

  @override
  ConsumerState<LegacyAiVideoGeneratorScreen> createState() =>
      _LegacyAiVideoGeneratorScreenState();
}

class _LegacyAiVideoGeneratorScreenState
    extends ConsumerState<LegacyAiVideoGeneratorScreen> {
  int _selectedDuration = 1; // 1: 10 sec
  final _imageRepository = ImageGenerationRepository();
  String _walletBalance = '--';
  final _videoPromptController = TextEditingController();

  @override
  void dispose() {
    _videoPromptController.dispose();
    super.dispose();
  }

  @override
  void initState() {
    super.initState();
    Future.microtask(_loadWallet);
  }

  Future<void> _loadWallet() async {
    try {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
      final tenant = ref.read(tenantProvider);
      final business = tenant.activeBusiness ??
          (tenant.availableBusinesses.isEmpty
              ? null
              : tenant.availableBusinesses.first);
      if (business == null) return;
      if (tenant.activeBusiness?.id != business.id) {
        await ref.read(tenantProvider.notifier).selectBusiness(business);
      }
      final configuration = await _imageRepository.configuration(business.id);
      if (mounted) {
        setState(() =>
            _walletBalance = '${configuration['wallet_balance'] ?? '--'}');
      }
    } catch (_) {
      // Keep the header usable when wallet loading is temporarily unavailable.
    }
  }

  Future<void> _selectVideoBusiness(String? businessId) async {
    if (businessId == null) return;
    final tenant = ref.read(tenantProvider);
    final business = tenant.availableBusinesses
        .where((item) => item.id == businessId)
        .firstOrNull;
    if (business == null) return;
    await ref.read(tenantProvider.notifier).selectBusiness(business);
    await _loadWallet();
    if (mounted) setState(() {});
  }

  Future<void> _selectVideoBranch(String? branchId) async {
    final tenant = ref.read(tenantProvider);
    final branch = branchId == null
        ? null
        : tenant.availableBranches
            .where((item) => item.id == branchId)
            .firstOrNull;
    if (branch == null) {
      await ref.read(tenantProvider.notifier).clearBranchSelection();
    } else {
      await ref.read(tenantProvider.notifier).selectBranch(branch);
    }
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final tenant = ref.watch(tenantProvider);
    final businesses = tenant.availableBusinesses;
    final branches =
        tenant.availableBranches.where((branch) => branch.isActive).toList();

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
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
                  Text(_walletBalance,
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
            const Center(
              child: Text('AI Video Generator',
                  style: TextStyle(
                      color: Colors.white,
                      fontSize: 18,
                      fontWeight: FontWeight.w800)),
            ),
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
                                overflow: TextOverflow.ellipsis),
                          ))
                      .toList(),
                  onChanged: _selectVideoBusiness,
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
                              overflow: TextOverflow.ellipsis),
                        )),
                  ],
                  onChanged:
                      tenant.activeBusiness == null ? null : _selectVideoBranch,
                ),
              ),
            ]),
          ]),
        ),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Image Picker Header Card
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFBFDBFE))),
                child: Row(
                  children: [
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Upload or select image',
                              style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A))),
                          Text('Use a high-quality image for better results.',
                              style: TextStyle(
                                  fontSize: 10, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    ElevatedButton.icon(
                      onPressed: () {},
                      icon: const Icon(Icons.upload_file_rounded,
                          size: 14, color: Colors.white),
                      label: const Text('Change',
                          style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Colors.white)),
                      style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0D6EFD)),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Video Prompt
              const Text('Video Prompt',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 6),
              TextField(
                maxLines: 3,
                controller: _videoPromptController,
                decoration: InputDecoration(
                  suffixText: '123 / 500',
                  filled: true,
                  fillColor: Colors.white,
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
                ),
              ),
              const SizedBox(height: 20),

              // Duration Select Row
              const Text('Duration',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(child: _buildDurationCard(0, '5 sec')),
                  const SizedBox(width: 8),
                  Expanded(child: _buildDurationCard(1, '10 sec')),
                  const SizedBox(width: 8),
                  Expanded(child: _buildDurationCard(2, '15 sec')),
                ],
              ),
              const SizedBox(height: 24),

              // Generate Video Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/ai-studio/video-result'),
                  icon: const Icon(Icons.auto_awesome,
                      color: Colors.white, size: 18),
                  label: const Text('Generate Video · 80 credits',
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

  Widget _buildDurationCard(int id, String label) {
    final bool isSelected = _selectedDuration == id;

    return InkWell(
      onTap: () => setState(() => _selectedDuration = id),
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
        child: Center(
            child: Text(label,
                style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: isSelected
                        ? const Color(0xFF0D6EFD)
                        : const Color(0xFF64748B)))),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 080 (Set 18 - Image 4): Video Generation Result Screen
// ==============================================================================
class VideoGenerationResultScreen extends StatelessWidget {
  const VideoGenerationResultScreen({super.key});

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
        title: const Text('Video Generation Result',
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
            child: const Text('77 / 120',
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
              // Player Box
              Container(
                height: 260,
                width: double.infinity,
                decoration: BoxDecoration(
                  color: const Color(0xFF0A1B39),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: const Stack(
                  alignment: Alignment.center,
                  children: [
                    CircleAvatar(
                        radius: 28,
                        backgroundColor: Colors.white,
                        child: Icon(Icons.play_arrow_rounded,
                            color: Color(0xFF0D6EFD), size: 36)),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Status Row
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Row(
                  children: [
                    Icon(Icons.check_circle_rounded,
                        color: Color(0xFF22C55E), size: 20),
                    SizedBox(width: 10),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Status: Completed',
                            style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF22C55E))),
                        Text('Generated on 21 May 2025, 11:30 AM',
                            style: TextStyle(
                                fontSize: 10, color: Color(0xFF64748B))),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Action Buttons Row
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () {},
                      icon: const Icon(Icons.download_rounded,
                          size: 14, color: Color(0xFF0D6EFD)),
                      label: const Text('Download',
                          style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF0D6EFD))),
                      style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFF0D6EFD)),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                          padding: const EdgeInsets.symmetric(vertical: 12)),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () =>
                          context.push('/ai-studio/social-connect'),
                      icon: const Icon(Icons.share_rounded,
                          color: Colors.white, size: 14),
                      label: const Text('Share Video',
                          style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Colors.white)),
                      style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0D6EFD),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                          padding: const EdgeInsets.symmetric(vertical: 12)),
                    ),
                  ),
                ],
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
// SCREEN 081 (Set 18 - Image 5): Connect Social Accounts Screen
// ==============================================================================
class ConnectSocialAccountsScreen extends StatelessWidget {
  const ConnectSocialAccountsScreen({super.key});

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
        title: const Text('Connect Social Accounts',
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
            child: const Text('78',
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
              const Text('Publish ads and capture leads directly',
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              const SizedBox(height: 16),

              // Connected Accounts List
              const Text('Connected Accounts',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              _buildAccountTile(Icons.facebook_rounded, 'Facebook Page',
                  'Dhanode Business', 'Connected', const Color(0xFF1877F2)),
              const SizedBox(height: 8),
              _buildAccountTile(Icons.camera_alt_outlined, 'Instagram Business',
                  '@dhanode.ai', 'Connected', const Color(0xFFE4405F)),
              const SizedBox(height: 8),

              // Add Account Tile
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Row(
                  children: [
                    CircleAvatar(
                        radius: 16,
                        backgroundColor: Color(0xFFEFF6FF),
                        child: Icon(Icons.add,
                            color: Color(0xFF0D6EFD), size: 18)),
                    SizedBox(width: 12),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Add another account',
                            style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0F172A))),
                        Text('Connect more platforms',
                            style: TextStyle(
                                fontSize: 10, color: Color(0xFF64748B))),
                      ],
                    ),
                    Spacer(),
                    Icon(Icons.chevron_right_rounded, color: Color(0xFF94A3B8)),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Permissions List
              const Text('Permissions',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  children: [
                    Row(children: [
                      Icon(Icons.check_circle,
                          color: Color(0xFF0D6EFD), size: 18),
                      SizedBox(width: 10),
                      Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Publish Ads',
                                style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF0F172A))),
                            Text('Allow Dhanode AI to create and publish ads',
                                style: TextStyle(
                                    fontSize: 9, color: Color(0xFF64748B)))
                          ])
                    ]),
                    SizedBox(height: 12),
                    Row(children: [
                      Icon(Icons.check_circle,
                          color: Color(0xFF0D6EFD), size: 18),
                      SizedBox(width: 10),
                      Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('Read Lead Forms',
                                style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF0F172A))),
                            Text('Allow access to lead forms and submissions',
                                style: TextStyle(
                                    fontSize: 9, color: Color(0xFF64748B)))
                          ])
                    ]),
                    SizedBox(height: 12),
                    Row(children: [
                      Icon(Icons.check_circle,
                          color: Color(0xFF0D6EFD), size: 18),
                      SizedBox(width: 10),
                      Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text('View Insights',
                                style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF0F172A))),
                            Text('Allow access to performance insights',
                                style: TextStyle(
                                    fontSize: 9, color: Color(0xFF64748B)))
                          ])
                    ]),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.pop(),
                  icon: const Icon(Icons.arrow_forward_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Continue to Ad Setup',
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

  Widget _buildAccountTile(
      IconData icon, String name, String sub, String status, Color brandColor) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Row(
        children: [
          CircleAvatar(
              radius: 18,
              backgroundColor: brandColor.withOpacity(0.1),
              child: Icon(icon, color: brandColor, size: 20)),
          const SizedBox(width: 12),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(name,
                  style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A))),
              Row(children: [
                Text(sub,
                    style: const TextStyle(
                        fontSize: 10, color: Color(0xFF64748B))),
                const SizedBox(width: 6),
                Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                    decoration: BoxDecoration(
                        color: const Color(0xFFDCFCE7),
                        borderRadius: BorderRadius.circular(4)),
                    child: Text(status,
                        style: const TextStyle(
                            fontSize: 8,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF16A34A))))
              ]),
            ],
          ),
          const Spacer(),
          IconButton(
              icon: const Icon(Icons.more_vert_rounded,
                  color: Color(0xFF94A3B8), size: 18),
              onPressed: () {}),
        ],
      ),
    );
  }
}
