import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/widgets/dhanode_logo.dart';

// ==========================================================
// Set_9 Screen 076: Connect WhatsApp Hub (Set_9 Image 2)
// ==========================================================
class ConnectWhatsAppScreen extends StatelessWidget {
  const ConnectWhatsAppScreen({super.key});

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
                            Icon(Icons.school_rounded,
                                color: Color(0xFF60A5FA), size: 16),
                            SizedBox(width: 5),
                            Text('Training Ready',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.bold)),
                            SizedBox(width: 4),
                            Icon(Icons.circle,
                                color: Color(0xFF10B981), size: 8),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  // Organization selector
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0F326A),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFF1E4C9A)),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: const [
                        Row(
                          children: [
                            Icon(Icons.apartment_rounded,
                                color: Colors.white70, size: 18),
                            SizedBox(width: 8),
                            Text('Acme Solutions • Pune–Kothrud',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w600)),
                          ],
                        ),
                        Icon(Icons.keyboard_arrow_down_rounded,
                            color: Colors.white70, size: 18),
                      ],
                    ),
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  RichText(
                    text: const TextSpan(
                      text: 'Connect ',
                      style: TextStyle(
                          fontSize: 24,
                          fontWeight: FontWeight.w900,
                          color: Color(0xFF0F172A)),
                      children: [
                        TextSpan(
                            text: 'WhatsApp',
                            style: TextStyle(color: Color(0xFF0D6EFD))),
                      ],
                    ),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Link your WhatsApp to Dhanode AI and manage conversations, leads, and replies from one place.',
                    style: TextStyle(fontSize: 13, color: Color(0xFF64748B)),
                  ),
                  const SizedBox(height: 18),

                  // Hero Graphic: WhatsApp chat to Dhanode AI pipeline
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: [
                          const Color(0xFFEFF6FF),
                          const Color(0xFFDBEAFE).withOpacity(0.5)
                        ],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Row(
                      children: [
                        // WhatsApp mock bubble
                        Expanded(
                          child: Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(12),
                              boxShadow: [
                                BoxShadow(
                                    color: Colors.black.withOpacity(0.04),
                                    blurRadius: 6),
                              ],
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: const [
                                    Icon(Icons.chat_bubble,
                                        color: Color(0xFF25D366), size: 16),
                                    Spacer(),
                                    Text('10:30 AM',
                                        style: TextStyle(
                                            fontSize: 9,
                                            color: Color(0xFF94A3B8))),
                                  ],
                                ),
                                const SizedBox(height: 4),
                                const Text(
                                    'Hi, I want to know about your services.',
                                    style: TextStyle(
                                        fontSize: 10.5,
                                        fontWeight: FontWeight.w600)),
                                const SizedBox(height: 6),
                                Container(
                                  padding: const EdgeInsets.all(6),
                                  decoration: BoxDecoration(
                                      color: const Color(0xFFDCF8C6),
                                      borderRadius: BorderRadius.circular(8)),
                                  child: const Text(
                                      'Hello! 👋 How can we help you today?',
                                      style: TextStyle(fontSize: 9.5)),
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        // Connection link icon
                        Container(
                          padding: const EdgeInsets.all(6),
                          decoration: const BoxDecoration(
                              color: Color(0xFF0D6EFD), shape: BoxShape.circle),
                          child: const Icon(Icons.link_rounded,
                              color: Colors.white, size: 16),
                        ),
                        const SizedBox(width: 8),
                        // Dhanode AI steps box
                        Expanded(
                          child: Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(12),
                              boxShadow: [
                                BoxShadow(
                                    color: Colors.black.withOpacity(0.04),
                                    blurRadius: 6),
                              ],
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                      horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(
                                      color: const Color(0xFF0D6EFD),
                                      borderRadius: BorderRadius.circular(6)),
                                  child: const Text('Dhanode AI',
                                      style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 9,
                                          fontWeight: FontWeight.bold)),
                                ),
                                const SizedBox(height: 6),
                                _buildAiStepRow(
                                    Icons.psychology_rounded, 'Understand'),
                                _buildAiStepRow(Icons.chat_outlined, 'Respond'),
                                _buildAiStepRow(
                                    Icons.person_pin_circle_outlined,
                                    'Capture Lead'),
                                _buildAiStepRow(
                                    Icons.sync_rounded, 'Sync & Track'),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // What you'll unlock Card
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
                        const Text('What you\'ll unlock',
                            style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w800,
                                color: Color(0xFF0D6EFD))),
                        const SizedBox(height: 12),
                        _buildUnlockItem('AI replies 24/7',
                            'Instant, accurate replies even after business hours'),
                        _buildUnlockItem('Capture leads automatically',
                            'Save every inquiry as a lead in your CRM'),
                        _buildUnlockItem('Branch-specific knowledge',
                            'AI replies using your branch and service info'),
                        _buildUnlockItem('Human takeover anytime',
                            'Seamless handover to your team when needed'),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  const Text('Choose setup method',
                      style:
                          TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 10),

                  // Option 1: Scan QR Code (Recommended)
                  InkWell(
                    onTap: () => context.push('/whatsapp/link-qr'),
                    borderRadius: BorderRadius.circular(16),
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(
                            color: const Color(0xFF0D6EFD), width: 1.5),
                      ),
                      child: Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                                color: const Color(0xFF0D6EFD),
                                borderRadius: BorderRadius.circular(12)),
                            child: const Icon(Icons.qr_code_scanner_rounded,
                                color: Colors.white, size: 24),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    const Text('Scan QR Code',
                                        style: TextStyle(
                                            fontSize: 14,
                                            fontWeight: FontWeight.w800)),
                                    const SizedBox(width: 8),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                          horizontal: 6, vertical: 2),
                                      decoration: BoxDecoration(
                                          color: const Color(0xFFDBEAFE),
                                          borderRadius:
                                              BorderRadius.circular(6)),
                                      child: const Text('Recommended',
                                          style: TextStyle(
                                              color: Color(0xFF0D6EFD),
                                              fontSize: 10,
                                              fontWeight: FontWeight.bold)),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 2),
                                const Text('Quick setup using WhatsApp QR',
                                    style: TextStyle(
                                        fontSize: 12,
                                        color: Color(0xFF64748B))),
                              ],
                            ),
                          ),
                          const Icon(Icons.arrow_forward_ios_rounded,
                              size: 14, color: Color(0xFF0D6EFD)),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),

                  // Option 2: WhatsApp Cloud API
                  InkWell(
                    onTap: () => context.push('/whatsapp/link-qr'),
                    borderRadius: BorderRadius.circular(16),
                    child: Container(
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
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                                color:
                                    const Color(0xFF0D6EFD).withOpacity(0.12),
                                borderRadius: BorderRadius.circular(12)),
                            child: const Icon(Icons.cloud_outlined,
                                color: Color(0xFF0D6EFD), size: 24),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: const [
                                Text('WhatsApp Cloud API',
                                    style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w800)),
                                SizedBox(height: 2),
                                Text('For advanced teams with custom needs',
                                    style: TextStyle(
                                        fontSize: 12,
                                        color: Color(0xFF64748B))),
                              ],
                            ),
                          ),
                          const Icon(Icons.arrow_forward_ios_rounded,
                              size: 14, color: Color(0xFF64748B)),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Security Box
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: const [
                        Icon(Icons.shield_outlined,
                            color: Color(0xFF0D6EFD), size: 20),
                        SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Secure & Compliant',
                                  style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.bold)),
                              Text(
                                  'Your data is end-to-end encrypted and never shared with WhatsApp.',
                                  style: TextStyle(
                                      fontSize: 11, color: Color(0xFF64748B))),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // Continue Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: () => context.push('/whatsapp/link-qr'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                      child: const Text('Continue',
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

  Widget _buildAiStepRow(IconData icon, String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 3),
      child: Row(
        children: [
          Icon(icon, size: 11, color: const Color(0xFF0D6EFD)),
          const SizedBox(width: 4),
          Text(text,
              style: const TextStyle(
                  fontSize: 9.5,
                  fontWeight: FontWeight.w600,
                  color: Color(0xFF334155))),
        ],
      ),
    );
  }

  Widget _buildUnlockItem(String title, String desc) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.check_circle_rounded,
              color: Color(0xFF0D6EFD), size: 18),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title,
                    style: const TextStyle(
                        fontSize: 13, fontWeight: FontWeight.bold)),
                Text(desc,
                    style: const TextStyle(
                        fontSize: 11.5, color: Color(0xFF64748B))),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_9 Screen 077: Link WhatsApp via QR (Set_9 Image 1)
// ==========================================================
class LinkWhatsAppScreen extends StatelessWidget {
  const LinkWhatsAppScreen({super.key});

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
                  const Text('Link WhatsApp',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 18,
                          fontWeight: FontWeight.w800)),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Branch Selector Pill
                  Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 14, vertical: 10),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.storefront_outlined,
                            color: Color(0xFF0D6EFD), size: 20),
                        const SizedBox(width: 10),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: const [
                            Text('Selected Branch',
                                style: TextStyle(
                                    fontSize: 11, color: Color(0xFF64748B))),
                            Text('Pune–Kothrud',
                                style: TextStyle(
                                    fontSize: 13, fontWeight: FontWeight.bold)),
                          ],
                        ),
                        const Spacer(),
                        const Icon(Icons.keyboard_arrow_down_rounded,
                            color: Color(0xFF64748B)),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // QR Code Card
                  InkWell(
                    onTap: () => context.push('/whatsapp/connected'),
                    borderRadius: BorderRadius.circular(20),
                    child: Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        color: isDark ? const Color(0xFF131B2E) : Colors.white,
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                            color: isDark
                                ? const Color(0xFF263352)
                                : const Color(0xFFE2E8F0)),
                        boxShadow: [
                          BoxShadow(
                              color: Colors.black.withOpacity(0.04),
                              blurRadius: 10,
                              offset: const Offset(0, 4)),
                        ],
                      ),
                      child: Column(
                        children: [
                          Center(
                            child: Stack(
                              alignment: Alignment.center,
                              children: [
                                Container(
                                  width: 200,
                                  height: 200,
                                  decoration: BoxDecoration(
                                    border: Border.all(
                                        color: const Color(0xFF0F172A),
                                        width: 3),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: GridView.builder(
                                    physics:
                                        const NeverScrollableScrollPhysics(),
                                    gridDelegate:
                                        const SliverGridDelegateWithFixedCrossAxisCount(
                                            crossAxisCount: 7,
                                            crossAxisSpacing: 4,
                                            mainAxisSpacing: 4),
                                    itemCount: 49,
                                    padding: const EdgeInsets.all(8),
                                    itemBuilder: (ctx, idx) {
                                      final isPixel =
                                          (idx % 2 == 0) || (idx % 5 == 0);
                                      return Container(
                                        color: isPixel
                                            ? const Color(0xFF0F172A)
                                            : Colors.transparent,
                                      );
                                    },
                                  ),
                                ),
                                Container(
                                  padding: const EdgeInsets.all(8),
                                  decoration: const BoxDecoration(
                                      color: Colors.white,
                                      shape: BoxShape.circle),
                                  child: const Icon(Icons.chat_bubble,
                                      color: Color(0xFF25D366), size: 30),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 16),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: const [
                              Row(
                                children: [
                                  Icon(Icons.access_time_rounded,
                                      size: 16, color: Color(0xFF0D6EFD)),
                                  SizedBox(width: 4),
                                  Text('QR refreshes in 01:42',
                                      style: TextStyle(
                                          fontSize: 12,
                                          color: Color(0xFF0D6EFD),
                                          fontWeight: FontWeight.bold)),
                                ],
                              ),
                              Row(
                                children: [
                                  Icon(Icons.refresh_rounded,
                                      size: 16, color: Color(0xFF0D6EFD)),
                                  SizedBox(width: 4),
                                  Text('Refresh QR',
                                      style: TextStyle(
                                          fontSize: 12,
                                          color: Color(0xFF0D6EFD),
                                          fontWeight: FontWeight.bold)),
                                ],
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),

                  const Text('How to link WhatsApp',
                      style:
                          TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),

                  _buildStepRow('1', 'Open WhatsApp'),
                  _buildStepRow('2', 'Settings > Linked Devices'),
                  _buildStepRow('3', 'Tap Link a Device'),
                  _buildStepRow('4', 'Scan this QR'),

                  const SizedBox(height: 16),

                  // Waiting Status Box
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF0FDF4),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFBBF7D0)),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: const BoxDecoration(
                              color: Color(0xFF25D366), shape: BoxShape.circle),
                          child: const Icon(Icons.chat,
                              color: Colors.white, size: 20),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: const [
                              Text('Waiting for scan...',
                                  style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF166534))),
                              Text(
                                  'Once scanned, your WhatsApp will be connected with Dhanode.',
                                  style: TextStyle(
                                      fontSize: 11.5,
                                      color: Color(0xFF15803D))),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Encryption Note
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Row(
                      children: const [
                        Icon(Icons.shield_outlined,
                            color: Color(0xFF0D6EFD), size: 18),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                              'Secure session. Your data is end-to-end encrypted and never shared.',
                              style: TextStyle(
                                  fontSize: 11.5, color: Color(0xFF1E40AF))),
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

  Widget _buildStepRow(String number, String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        children: [
          Container(
            width: 26,
            height: 26,
            decoration: BoxDecoration(
              color: const Color(0xFFEFF6FF),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: const Color(0xFFBFDBFE)),
            ),
            child: Center(
              child: Text(number,
                  style: const TextStyle(
                      color: Color(0xFF0D6EFD),
                      fontWeight: FontWeight.bold,
                      fontSize: 13)),
            ),
          ),
          const SizedBox(width: 12),
          Text(text,
              style:
                  const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_9 Screen 078: WhatsApp Connected (Set_9 Image 3)
// ==========================================================
class WhatsAppConnectedScreen extends StatelessWidget {
  const WhatsAppConnectedScreen({super.key});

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
              child: const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 28),
            ),

            Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                children: [
                  const SizedBox(height: 10),
                  // Mascot Phone Graphic with Checkmark
                  Container(
                    height: 160,
                    width: 160,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: RadialGradient(
                        colors: [
                          const Color(0xFF25D366).withOpacity(0.2),
                          Colors.transparent
                        ],
                      ),
                    ),
                    child: Center(
                      child: Stack(
                        alignment: Alignment.bottomRight,
                        children: [
                          Container(
                            padding: const EdgeInsets.all(24),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(24),
                              boxShadow: [
                                BoxShadow(
                                    color: Colors.black.withOpacity(0.06),
                                    blurRadius: 16),
                              ],
                            ),
                            child: const Icon(Icons.chat_bubble_rounded,
                                size: 60, color: Color(0xFF25D366)),
                          ),
                          Container(
                            padding: const EdgeInsets.all(6),
                            decoration: const BoxDecoration(
                                color: Color(0xFF10B981),
                                shape: BoxShape.circle),
                            child: const Icon(Icons.check,
                                color: Colors.white, size: 18),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),

                  RichText(
                    text: const TextSpan(
                      text: 'WhatsApp ',
                      style: TextStyle(
                          fontSize: 22,
                          fontWeight: FontWeight.w900,
                          color: Color(0xFF10B981)),
                      children: [
                        TextSpan(
                            text: 'Connected!',
                            style: TextStyle(color: Color(0xFF0F172A))),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // Connection Info Card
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
                        _buildDetailRow(Icons.phone_outlined, 'WhatsApp Number',
                            '+91 98765 43210'),
                        const Divider(height: 20),
                        _buildDetailRow(
                            Icons.storefront_outlined, 'Account', 'Acme Sales'),
                        const Divider(height: 20),
                        _buildDetailRow(Icons.check_circle_outline_rounded,
                            'Connection Status', 'Active',
                            isGreen: true),
                        const Divider(height: 20),
                        _buildDetailRow(Icons.calendar_today_outlined,
                            'Connected On', 'Connected today'),
                        const Divider(height: 20),
                        _buildDetailRow(Icons.location_on_outlined,
                            'Assigned Branch', 'Pune–Kothrud'),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Send Test Message Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () => context.push('/whatsapp/chat/1'),
                      icon: const Icon(Icons.send_rounded,
                          color: Colors.white, size: 18),
                      label: const Text('Send Test Message',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Configure AI Replies Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: OutlinedButton.icon(
                      onPressed: () =>
                          context.push('/whatsapp/ai-reply-settings'),
                      icon: const Icon(Icons.smart_toy_outlined,
                          color: Color(0xFF0D6EFD), size: 18),
                      label: const Text('Configure AI Replies',
                          style: TextStyle(
                              color: Color(0xFF0D6EFD),
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
                      style: OutlinedButton.styleFrom(
                        side: const BorderSide(color: Color(0xFF0D6EFD)),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),

                  TextButton.icon(
                    onPressed: () => context.push('/whatsapp/connections'),
                    icon: const Icon(Icons.settings_outlined,
                        size: 16, color: Color(0xFF0D6EFD)),
                    label: const Text('Manage Connection',
                        style: TextStyle(
                            color: Color(0xFF0D6EFD),
                            fontWeight: FontWeight.bold,
                            fontSize: 13)),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDetailRow(IconData icon, String label, String value,
      {bool isGreen = false}) {
    return Row(
      children: [
        Icon(icon, size: 18, color: const Color(0xFF0D6EFD)),
        const SizedBox(width: 10),
        Text(label,
            style: const TextStyle(fontSize: 13, color: Color(0xFF64748B))),
        const Spacer(),
        if (isGreen)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
            decoration: BoxDecoration(
                color: const Color(0xFFDCFCE7),
                borderRadius: BorderRadius.circular(6)),
            child: Row(
              children: [
                const Icon(Icons.circle, color: Color(0xFF10B981), size: 8),
                const SizedBox(width: 4),
                Text(value,
                    style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF166534))),
              ],
            ),
          )
        else
          Text(value,
              style:
                  const TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
      ],
    );
  }
}

// ==========================================================
// Set_9 Screen 080: WhatsApp Connections (Set_9 Image 4)
// ==========================================================
class WhatsAppConnectionsScreen extends StatelessWidget {
  const WhatsAppConnectionsScreen({super.key});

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
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0F326A),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: const Color(0xFF1E4C9A)),
                        ),
                        child: Row(
                          children: const [
                            Icon(Icons.business_rounded,
                                color: Colors.white70, size: 16),
                            SizedBox(width: 6),
                            Text('Dhanode Solutions',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold)),
                            Icon(Icons.keyboard_arrow_down_rounded,
                                color: Colors.white70, size: 16),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  const Text('WhatsApp Connections',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 20,
                          fontWeight: FontWeight.w800)),
                  const SizedBox(height: 2),
                  const Text('Manage your WhatsApp numbers and branch mapping',
                      style: TextStyle(color: Colors.white70, fontSize: 12)),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  // 2 Top Summary Cards
                  Row(
                    children: [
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
                          child: Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                    color: const Color(0xFFDCFCE7),
                                    borderRadius: BorderRadius.circular(12)),
                                child: const Icon(Icons.chat,
                                    color: Color(0xFF16A34A), size: 22),
                              ),
                              const SizedBox(width: 12),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: const [
                                  Text('3',
                                      style: TextStyle(
                                          fontSize: 18,
                                          fontWeight: FontWeight.w900)),
                                  Text('Connected',
                                      style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.bold)),
                                  Text('Active numbers',
                                      style: TextStyle(
                                          fontSize: 10,
                                          color: Color(0xFF16A34A))),
                                ],
                              ),
                            ],
                          ),
                        ),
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
                          child: Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                    color: const Color(0xFFFEF3C7),
                                    borderRadius: BorderRadius.circular(12)),
                                child: const Icon(Icons.warning_amber_rounded,
                                    color: Color(0xFFD97706), size: 22),
                              ),
                              const SizedBox(width: 12),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: const [
                                  Text('1',
                                      style: TextStyle(
                                          fontSize: 18,
                                          fontWeight: FontWeight.w900)),
                                  Text('Attention',
                                      style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.bold)),
                                  Text('Needs action',
                                      style: TextStyle(
                                          fontSize: 10,
                                          color: Color(0xFFD97706))),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Connection Card 1
                  _buildConnectionCard(
                    context,
                    number: '+91 98765 43210',
                    branch: 'Pune – Kothrud',
                    isOnline: true,
                    hasAi: true,
                    chatsToday: '24',
                    model: 'Dhanode AI Pro',
                  ),
                  const SizedBox(height: 12),

                  // Connection Card 2
                  _buildConnectionCard(
                    context,
                    number: '+91 98220 11223',
                    branch: 'Mumbai – Andheri',
                    isOnline: true,
                    hasAi: false,
                    chatsToday: '18',
                    model: 'Dhanode AI Pro',
                  ),
                  const SizedBox(height: 12),

                  // Connection Card 3
                  _buildConnectionCard(
                    context,
                    number: '+91 97650 88991',
                    branch: 'Nashik',
                    isOnline: false,
                    hasAi: false,
                    chatsToday: '0',
                    model: 'Dhanode AI Pro',
                    needsReconnect: true,
                  ),
                  const SizedBox(height: 24),

                  // Connect Number Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () => context.push('/whatsapp/connect'),
                      icon: const Icon(Icons.add_rounded, color: Colors.white),
                      label: const Text('Connect Number',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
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

  Widget _buildConnectionCard(
    BuildContext context, {
    required String number,
    required String branch,
    required bool isOnline,
    required bool hasAi,
    required String chatsToday,
    required String model,
    bool needsReconnect = false,
  }) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
            color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.chat_bubble_rounded,
                  color: needsReconnect
                      ? const Color(0xFFF59E0B)
                      : const Color(0xFF10B981),
                  size: 24),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(number,
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w800)),
                    Text(branch,
                        style: const TextStyle(
                            fontSize: 12, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              IconButton(
                  icon: const Icon(Icons.more_vert_rounded,
                      size: 20, color: Color(0xFF64748B)),
                  onPressed: () {}),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              if (needsReconnect)
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                      color: const Color(0xFFFEF3C7),
                      borderRadius: BorderRadius.circular(6)),
                  child: const Text('Reconnect required',
                      style: TextStyle(
                          color: Color(0xFFD97706),
                          fontSize: 10.5,
                          fontWeight: FontWeight.bold)),
                )
              else ...[
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                      color: const Color(0xFFDCFCE7),
                      borderRadius: BorderRadius.circular(6)),
                  child: const Text('Active',
                      style: TextStyle(
                          color: Color(0xFF166534),
                          fontSize: 10.5,
                          fontWeight: FontWeight.bold)),
                ),
                if (hasAi) ...[
                  const SizedBox(width: 6),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                        color: const Color(0xFFDBEAFE),
                        borderRadius: BorderRadius.circular(6)),
                    child: Row(
                      children: const [
                        Icon(Icons.psychology_rounded,
                            color: Color(0xFF0D6EFD), size: 12),
                        SizedBox(width: 4),
                        Text('AI On',
                            style: TextStyle(
                                color: Color(0xFF0D6EFD),
                                fontSize: 10.5,
                                fontWeight: FontWeight.bold)),
                      ],
                    ),
                  ),
                ],
              ],
            ],
          ),
          const Divider(height: 20),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('AI Model',
                      style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                  const SizedBox(height: 2),
                  Row(
                    children: [
                      const Icon(Icons.smart_toy_outlined,
                          size: 14, color: Color(0xFF0D6EFD)),
                      const SizedBox(width: 4),
                      Text(model,
                          style: const TextStyle(
                              fontSize: 12, fontWeight: FontWeight.bold)),
                    ],
                  ),
                ],
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  const Text('Chats Today',
                      style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                  const SizedBox(height: 2),
                  Text(chatsToday,
                      style: const TextStyle(
                          fontSize: 14, fontWeight: FontWeight.w900)),
                ],
              ),
            ],
          ),
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Row(
              children: [
                const Icon(Icons.apartment_rounded,
                    size: 16, color: Color(0xFF64748B)),
                const SizedBox(width: 6),
                Text(branch,
                    style: const TextStyle(
                        fontSize: 12, fontWeight: FontWeight.w600)),
                const Spacer(),
                const Icon(Icons.keyboard_arrow_down_rounded,
                    size: 16, color: Color(0xFF64748B)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_9 Screen 081: AI Reply Settings (Set_9 Image 5)
// ==========================================================
class AiReplySettingsScreen extends StatefulWidget {
  const AiReplySettingsScreen({super.key});

  @override
  State<AiReplySettingsScreen> createState() => _AiReplySettingsScreenState();
}

class _AiReplySettingsScreenState extends State<AiReplySettingsScreen> {
  bool _autoReply = true;
  int _selectedMode = 1; // 0: Draft, 1: Autopilot, 2: Human Only
  String _personality = 'Professional & Friendly';
  String _language = 'Auto-detect (English / Hindi / Marathi)';
  double _delay = 5.0;
  int _maxMessages = 10;
  bool _noDiscounts = true;
  bool _confirmPrice = true;
  bool _avoidSensitive = true;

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
                  const SizedBox(width: 4),
                  const Text('AI Reply Settings',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 18,
                          fontWeight: FontWeight.w800)),
                  const Spacer(),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0F326A),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Row(
                      children: const [
                        Text('9423456789\nMain Branch',
                            textAlign: TextAlign.right,
                            style:
                                TextStyle(color: Colors.white70, fontSize: 10)),
                        SizedBox(width: 4),
                        Icon(Icons.keyboard_arrow_down_rounded,
                            color: Colors.white, size: 16),
                      ],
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
                  // Master Toggle Card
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
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                              color: const Color(0xFFDBEAFE),
                              borderRadius: BorderRadius.circular(12)),
                          child: const Icon(Icons.smart_toy_rounded,
                              color: Color(0xFF0D6EFD), size: 24),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: const [
                              Text('AI Auto Reply',
                                  style: TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w800)),
                              Text(
                                  'Let AI handle and respond to incoming WhatsApp messages.',
                                  style: TextStyle(
                                      fontSize: 11.5,
                                      color: Color(0xFF64748B))),
                            ],
                          ),
                        ),
                        Switch(
                          value: _autoReply,
                          activeColor: const Color(0xFF0D6EFD),
                          onChanged: (val) => setState(() => _autoReply = val),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  const Text('Mode',
                      style:
                          TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),

                  // 3 Mode Segmented Buttons
                  Row(
                    children: [
                      Expanded(
                          child: _buildModeButton(0, 'Draft for Approval',
                              Icons.description_outlined)),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildModeButton(
                              1, 'Autopilot', Icons.smart_toy_outlined)),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildModeButton(
                              2, 'Human Only', Icons.person_outline_rounded)),
                    ],
                  ),
                  const SizedBox(height: 16),

                  const Text('Response Personality',
                      style:
                          TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 6),
                  DropdownButtonFormField<String>(
                    value: _personality,
                    items: [
                      'Professional & Friendly',
                      'Formal & Direct',
                      'Enthusiastic & Sales-Driven'
                    ]
                        .map((p) => DropdownMenuItem(
                            value: p,
                            child:
                                Text(p, style: const TextStyle(fontSize: 13))))
                        .toList(),
                    onChanged: (val) => setState(() => _personality = val!),
                    decoration: InputDecoration(
                      prefixIcon: const Icon(
                          Icons.sentiment_satisfied_alt_rounded,
                          color: Color(0xFF0D6EFD)),
                      filled: true,
                      fillColor:
                          isDark ? const Color(0xFF131B2E) : Colors.white,
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14)),
                    ),
                  ),
                  const SizedBox(height: 14),

                  const Text('Language',
                      style:
                          TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 6),
                  DropdownButtonFormField<String>(
                    value: _language,
                    items: [
                      'Auto-detect (English / Hindi / Marathi)',
                      'English Only',
                      'Hindi Only'
                    ]
                        .map((l) => DropdownMenuItem(
                            value: l,
                            child:
                                Text(l, style: const TextStyle(fontSize: 13))))
                        .toList(),
                    onChanged: (val) => setState(() => _language = val!),
                    decoration: InputDecoration(
                      prefixIcon: const Icon(Icons.language_rounded,
                          color: Color(0xFF0D6EFD)),
                      filled: true,
                      fillColor:
                          isDark ? const Color(0xFF131B2E) : Colors.white,
                      border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14)),
                    ),
                  ),
                  const SizedBox(height: 14),

                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Reply Delay',
                          style: TextStyle(
                              fontSize: 13, fontWeight: FontWeight.bold)),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(6)),
                        child: Text('${_delay.toInt()} – 8 seconds',
                            style: const TextStyle(
                                color: Color(0xFF0D6EFD),
                                fontSize: 11.5,
                                fontWeight: FontWeight.bold)),
                      ),
                    ],
                  ),
                  Slider(
                    value: _delay,
                    min: 1,
                    max: 15,
                    activeColor: const Color(0xFF0D6EFD),
                    onChanged: (val) => setState(() => _delay = val),
                  ),

                  const Text('Maximum Messages Per Conversation',
                      style:
                          TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                          color: isDark
                              ? const Color(0xFF263352)
                              : const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.chat_bubble_outline_rounded,
                            size: 18, color: Color(0xFF0D6EFD)),
                        const SizedBox(width: 10),
                        const Text('10 messages',
                            style: TextStyle(
                                fontSize: 13, fontWeight: FontWeight.w600)),
                        const Spacer(),
                        IconButton(
                          icon: const Icon(Icons.remove_circle_outline_rounded,
                              size: 20),
                          onPressed: () {
                            if (_maxMessages > 1)
                              setState(() => _maxMessages--);
                          },
                        ),
                        Text('$_maxMessages',
                            style: const TextStyle(
                                fontWeight: FontWeight.bold, fontSize: 14)),
                        IconButton(
                          icon: const Icon(Icons.add_circle_outline_rounded,
                              size: 20),
                          onPressed: () => setState(() => _maxMessages++),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  const Text('Guardrails',
                      style:
                          TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),

                  // Guardrails Card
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
                        _buildGuardrailRow(
                            Icons.shield_outlined,
                            'Never promise discounts',
                            'AI will not offer discounts or promotions.',
                            _noDiscounts,
                            (v) => setState(() => _noDiscounts = v)),
                        const Divider(height: 16),
                        _buildGuardrailRow(
                            Icons.local_offer_outlined,
                            'Confirm price before sending',
                            'AI will ask or confirm price before sharing.',
                            _confirmPrice,
                            (v) => setState(() => _confirmPrice = v)),
                        const Divider(height: 16),
                        _buildGuardrailRow(
                            Icons.lock_outline_rounded,
                            'Avoid sensitive data',
                            'AI will not request or share sensitive data.',
                            _avoidSensitive,
                            (v) => setState(() => _avoidSensitive = v)),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // Save Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content: Text(
                                  'AI Reply settings updated successfully!'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                        context.pop();
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                      child: const Text('Save Settings',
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

  Widget _buildModeButton(int index, String label, IconData icon) {
    final isSelected = _selectedMode == index;
    return InkWell(
      onTap: () => setState(() => _selectedMode = index),
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 6),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFF0D6EFD) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Column(
          children: [
            Icon(icon,
                color: isSelected ? Colors.white : const Color(0xFF64748B),
                size: 20),
            const SizedBox(height: 4),
            Text(
              label,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.bold,
                color: isSelected ? Colors.white : const Color(0xFF334155),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildGuardrailRow(IconData icon, String title, String desc,
      bool value, ValueChanged<bool> onChanged) {
    return Row(
      children: [
        Icon(icon, size: 20, color: const Color(0xFF0D6EFD)),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title,
                  style: const TextStyle(
                      fontSize: 13, fontWeight: FontWeight.bold)),
              Text(desc,
                  style:
                      const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
            ],
          ),
        ),
        Switch(
            value: value,
            activeColor: const Color(0xFF0D6EFD),
            onChanged: onChanged),
      ],
    );
  }
}

// ==========================================================
// Set_10 Screen 082: Unified AI Inbox (Set_10 Image 6)
// ==========================================================
class UnifiedInboxScreen extends StatefulWidget {
  const UnifiedInboxScreen({super.key});

  @override
  State<UnifiedInboxScreen> createState() => _UnifiedInboxScreenState();
}

class _UnifiedInboxScreenState extends State<UnifiedInboxScreen> {
  int _selectedFilter =
      0; // 0: All (23), 1: Unread (8), 2: AI Handling (12), 3: Needs Human (3)

  final List<Map<String, dynamic>> _chats = [
    {
      'id': '1',
      'name': 'Rohit Sharma',
      'lastMsg':
          'Hi, I\'m interested in your CRM software. Please share pricing.',
      'time': '10:30 AM',
      'unread': 2,
      'status': 'Hot',
      'ai': true,
      'assigned': 'Priya',
    },
    {
      'id': '2',
      'name': 'Neha Verma',
      'lastMsg': 'Can you schedule a demo for tomorrow afternoon?',
      'time': '10:15 AM',
      'unread': 1,
      'status': 'Warm',
      'ai': true,
      'assigned': 'Arjun',
    },
    {
      'id': '3',
      'name': 'Amit Patel',
      'lastMsg': 'What modules are included in the premium plan?',
      'time': '09:45 AM',
      'unread': 1,
      'status': 'Cold',
      'ai': true,
      'assigned': 'Karan',
    },
    {
      'id': '4',
      'name': 'Sneha Iyer',
      'lastMsg': 'We are a 15 member team. Is there any special pricing?',
      'time': '09:20 AM',
      'unread': 3,
      'status': 'Warm',
      'ai': false,
      'assigned': 'Priya',
    },
    {
      'id': '5',
      'name': 'Vikram Singh',
      'lastMsg': 'Facing issue while integrating with WhatsApp.',
      'time': '09:10 AM',
      'unread': 2,
      'status': 'Hot',
      'ai': false,
      'assigned': 'Arjun',
    },
    {
      'id': '6',
      'name': 'Pooja Mehta',
      'lastMsg': 'Please share the onboarding process details.',
      'time': 'Yesterday',
      'unread': 1,
      'status': 'Cold',
      'ai': true,
      'assigned': 'Karan',
    },
    {
      'id': '7',
      'name': 'Rahul Nair',
      'lastMsg': 'Do you offer API access for custom integrations?',
      'time': 'Yesterday',
      'unread': 0,
      'status': 'Cold',
      'ai': true,
      'assigned': 'Priya',
    },
  ];

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    final filteredChats = _chats.where((c) {
      if (_selectedFilter == 1) return (c['unread'] as int) > 0;
      if (_selectedFilter == 2) return c['ai'] == true;
      if (_selectedFilter == 3) return c['ai'] == false;
      return true;
    }).toList();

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
              children: [
                Row(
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
                        Text('Inbox',
                            style: TextStyle(
                                color: Colors.white,
                                fontSize: 22,
                                fontWeight: FontWeight.w900)),
                        Text('Unified AI Inbox',
                            style:
                                TextStyle(color: Colors.white70, fontSize: 12)),
                      ],
                    ),
                    Row(
                      children: [
                        _buildHeaderBtn(Icons.search_rounded, 'Search'),
                        const SizedBox(width: 6),
                        _buildHeaderBtn(Icons.filter_list_rounded, 'Filter'),
                      ],
                    ),
                  ],
                ),
                const SizedBox(height: 12),

                // Selectors row
                Row(
                  children: [
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 6),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0F326A),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: const Color(0xFF1E4C9A)),
                        ),
                        child: Row(
                          children: const [
                            Icon(Icons.apartment_rounded,
                                color: Colors.white70, size: 14),
                            SizedBox(width: 6),
                            Expanded(
                                child: Text('Dhanode Pvt. Ltd.\nHead Office',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontSize: 11,
                                        fontWeight: FontWeight.bold))),
                            Icon(Icons.keyboard_arrow_down_rounded,
                                color: Colors.white70, size: 16),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 6),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0F326A),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: const Color(0xFF1E4C9A)),
                        ),
                        child: Row(
                          children: const [
                            Icon(Icons.chat_bubble_rounded,
                                color: Color(0xFF25D366), size: 14),
                            SizedBox(width: 6),
                            Expanded(
                                child: Text('+91 98765 43210\nWhatsApp',
                                    style: TextStyle(
                                        color: Colors.white,
                                        fontSize: 11,
                                        fontWeight: FontWeight.bold))),
                            Icon(Icons.keyboard_arrow_down_rounded,
                                color: Colors.white70, size: 16),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          // 4 Filter Tabs
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _buildFilterTab('All 23', 0),
                _buildFilterTab('Unread 8', 1),
                _buildFilterTab('AI Handling 12', 2),
                _buildFilterTab('Needs Human 3', 3),
              ],
            ),
          ),

          // Conversations List
          Expanded(
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              itemCount: filteredChats.length,
              separatorBuilder: (_, __) => const Divider(height: 16),
              itemBuilder: (context, index) {
                final chat = filteredChats[index];
                return InkWell(
                  onTap: () => context.push('/whatsapp/chat/${chat['id']}'),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Stack(
                        children: [
                          CircleAvatar(
                            radius: 22,
                            backgroundColor: const Color(0xFFDBEAFE),
                            child: Text(chat['name'].substring(0, 1),
                                style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF0D6EFD))),
                          ),
                          Positioned(
                            bottom: 0,
                            right: 0,
                            child: Container(
                              padding: const EdgeInsets.all(2),
                              decoration: const BoxDecoration(
                                  color: Colors.white, shape: BoxShape.circle),
                              child: const Icon(Icons.chat_bubble,
                                  color: Color(0xFF25D366), size: 12),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(chat['name'],
                                    style: const TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w800)),
                                Text(chat['time'],
                                    style: const TextStyle(
                                        fontSize: 11,
                                        color: Color(0xFF94A3B8))),
                              ],
                            ),
                            const SizedBox(height: 3),
                            Text(
                              chat['lastMsg'],
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                  fontSize: 12.5, color: Color(0xFF64748B)),
                            ),
                            const SizedBox(height: 6),
                            Row(
                              children: [
                                _buildStatusTag(chat['status']),
                                const SizedBox(width: 6),
                                if (chat['ai'] == true)
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                        color: const Color(0xFFDBEAFE),
                                        borderRadius: BorderRadius.circular(6)),
                                    child: Row(
                                      children: const [
                                        Icon(Icons.auto_awesome_rounded,
                                            size: 10, color: Color(0xFF0D6EFD)),
                                        SizedBox(width: 3),
                                        Text('AI Reply',
                                            style: TextStyle(
                                                color: Color(0xFF0D6EFD),
                                                fontSize: 10,
                                                fontWeight: FontWeight.bold)),
                                      ],
                                    ),
                                  )
                                else
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                        color: const Color(0xFFFEF3C7),
                                        borderRadius: BorderRadius.circular(6)),
                                    child: Row(
                                      children: const [
                                        Icon(Icons.person_outline_rounded,
                                            size: 10, color: Color(0xFFD97706)),
                                        SizedBox(width: 3),
                                        Text('Human Needed',
                                            style: TextStyle(
                                                color: Color(0xFFD97706),
                                                fontSize: 10,
                                                fontWeight: FontWeight.bold)),
                                      ],
                                    ),
                                  ),
                                const SizedBox(width: 6),
                                Text('Assigned to ${chat['assigned']}',
                                    style: const TextStyle(
                                        fontSize: 10.5,
                                        color: Color(0xFF94A3B8))),
                              ],
                            ),
                          ],
                        ),
                      ),
                      if ((chat['unread'] as int) > 0) ...[
                        const SizedBox(width: 6),
                        CircleAvatar(
                          radius: 10,
                          backgroundColor: const Color(0xFF0D6EFD),
                          child: Text('${chat['unread']}',
                              style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 10,
                                  fontWeight: FontWeight.bold)),
                        ),
                      ],
                    ],
                  ),
                );
              },
            ),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: () => context.push('/whatsapp/connect'),
        backgroundColor: const Color(0xFF0D6EFD),
        child: const Icon(Icons.edit_rounded, color: Colors.white),
      ),
    );
  }

  Widget _buildHeaderBtn(IconData icon, String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: const Color(0xFF0F326A),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        children: [
          Icon(icon, color: Colors.white70, size: 14),
          const SizedBox(width: 4),
          Text(text,
              style: const TextStyle(
                  color: Colors.white,
                  fontSize: 11,
                  fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }

  Widget _buildFilterTab(String title, int idx) {
    final isSelected = _selectedFilter == idx;
    return InkWell(
      onTap: () => setState(() => _selectedFilter = idx),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFF0D6EFD) : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Text(
          title,
          style: TextStyle(
            color: isSelected ? Colors.white : const Color(0xFF64748B),
            fontSize: 12,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
    );
  }

  Widget _buildStatusTag(String status) {
    Color bg;
    Color text;
    String icon;
    switch (status) {
      case 'Hot':
        bg = const Color(0xFFFEE2E2);
        text = const Color(0xFFDC2626);
        icon = '🔥 ';
        break;
      case 'Warm':
        bg = const Color(0xFFFEF3C7);
        text = const Color(0xFFD97706);
        icon = '🔆 ';
        break;
      default:
        bg = const Color(0xFFE0F2FE);
        text = const Color(0xFF0284C7);
        icon = '❄ ';
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration:
          BoxDecoration(color: bg, borderRadius: BorderRadius.circular(6)),
      child: Text('$icon$status',
          style: TextStyle(
              color: text, fontSize: 10, fontWeight: FontWeight.bold)),
    );
  }
}

// ==========================================================
// Set_10 Screen 083: WhatsApp Chat Screen (Set_10 Image 7)
// ==========================================================
class WhatsAppChatScreen extends StatefulWidget {
  final String chatId;
  const WhatsAppChatScreen({super.key, required this.chatId});

  @override
  State<WhatsAppChatScreen> createState() => _WhatsAppChatScreenState();
}

class _WhatsAppChatScreenState extends State<WhatsAppChatScreen> {
  bool _aiAutopilot = true;
  final _messageController = TextEditingController();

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
              bottom: 12,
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
                Stack(
                  children: const [
                    CircleAvatar(
                      radius: 18,
                      backgroundColor: Color(0xFF0D6EFD),
                      child: Text('H',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold)),
                    ),
                    Positioned(
                      bottom: 0,
                      right: 0,
                      child: Icon(Icons.circle,
                          color: Color(0xFF10B981), size: 10),
                    ),
                  ],
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          const Text('Harshad Patil',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 15,
                                  fontWeight: FontWeight.w800)),
                          const SizedBox(width: 8),
                          Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                                color: const Color(0xFF991B1B),
                                borderRadius: BorderRadius.circular(6)),
                            child: const Text('🔥 Hot 85',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 10,
                                    fontWeight: FontWeight.bold)),
                          ),
                        ],
                      ),
                      const Text('Online',
                          style: TextStyle(
                              color: Color(0xFF86EFAC), fontSize: 11)),
                    ],
                  ),
                ),
                IconButton(
                    icon: const Icon(Icons.phone_outlined,
                        color: Colors.white, size: 20),
                    onPressed: () {}),
                IconButton(
                    icon: const Icon(Icons.person_outline_rounded,
                        color: Colors.white, size: 20),
                    onPressed: () => context.push('/leads/detail/1')),
              ],
            ),
          ),

          // Sub banner
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF131B2E) : Colors.white,
              border: Border(
                  bottom: BorderSide(
                      color: isDark
                          ? const Color(0xFF263352)
                          : const Color(0xFFE2E8F0))),
            ),
            child: Row(
              children: const [
                Icon(Icons.chat, color: Color(0xFF25D366), size: 16),
                SizedBox(width: 6),
                Text('WhatsApp Conversation',
                    style:
                        TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                Spacer(),
                Icon(Icons.more_vert_rounded,
                    size: 18, color: Color(0xFF64748B)),
              ],
            ),
          ),

          // AI handling banner
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(vertical: 8),
            color: const Color(0xFFEFF6FF),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: const [
                Icon(Icons.auto_awesome_rounded,
                    size: 14, color: Color(0xFF0D6EFD)),
                SizedBox(width: 6),
                Text('AI is handling this conversation',
                    style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0D6EFD))),
              ],
            ),
          ),

          // Messages
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                // Customer Message
                Align(
                  alignment: Alignment.centerLeft,
                  child: Container(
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
                      children: const [
                        Text(
                            'Hi, I\'m interested in your project.\nWhat\'s the price for 2 BHK?\nCan I schedule a site visit?',
                            style: TextStyle(fontSize: 13.5)),
                        SizedBox(height: 4),
                        Text('10:24 AM',
                            style: TextStyle(
                                fontSize: 10, color: Color(0xFF94A3B8))),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),

                // AI Reply Bubble
                Align(
                  alignment: Alignment.centerRight,
                  child: Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Text(
                            'Hi Harshad Patil! 👋\n\nThank you for your interest in our project.\n\nOur 2 BHK apartments are ₹75 Lakh onwards*.\n\nI\'d be happy to help you schedule a site visit at your convenience.\n\nWhich date and time works best for you?',
                            style: TextStyle(fontSize: 13, height: 1.4)),
                        SizedBox(height: 4),
                        Align(
                            alignment: Alignment.bottomRight,
                            child: Text('10:25 AM ✓',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF0D6EFD)))),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),

                // AI Response Details Card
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
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Row(
                            children: const [
                              Icon(Icons.auto_awesome_rounded,
                                  color: Color(0xFF0D6EFD), size: 16),
                              SizedBox(width: 6),
                              Text('AI Response Details',
                                  style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF0D6EFD))),
                            ],
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                                color: const Color(0xFFDCFCE7),
                                borderRadius: BorderRadius.circular(6)),
                            child: const Text('Confidence 92%',
                                style: TextStyle(
                                    color: Color(0xFF166534),
                                    fontSize: 10,
                                    fontWeight: FontWeight.bold)),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      const Text(
                          'Source: Project Pricing - 2 BHK, Site Visit Policy',
                          style: TextStyle(
                              fontSize: 11, color: Color(0xFF64748B))),
                      const Text('Answered by: Dhanode AI',
                          style: TextStyle(
                              fontSize: 11, color: Color(0xFF64748B))),
                      const Divider(height: 14),
                      Row(
                        children: const [
                          Icon(Icons.monetization_on_rounded,
                              size: 14, color: Color(0xFFFFC107)),
                          SizedBox(width: 4),
                          Text('1 credit used',
                              style: TextStyle(
                                  fontSize: 11,
                                  color: Color(0xFF0D6EFD),
                                  fontWeight: FontWeight.bold)),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          // Chat Input Bar
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF131B2E) : Colors.white,
              border: Border(
                  top: BorderSide(
                      color: isDark
                          ? const Color(0xFF263352)
                          : const Color(0xFFE2E8F0))),
            ),
            child: Column(
              children: [
                Row(
                  children: [
                    IconButton(
                        icon: const Icon(Icons.attach_file_rounded,
                            color: Color(0xFF64748B)),
                        onPressed: () {}),
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        decoration: BoxDecoration(
                          color: isDark
                              ? const Color(0xFF1E293B)
                              : const Color(0xFFF1F5F9),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: TextField(
                          controller: _messageController,
                          decoration: const InputDecoration(
                            hintText: 'Type a message...',
                            hintStyle: TextStyle(
                                fontSize: 13, color: Color(0xFF94A3B8)),
                            border: InputBorder.none,
                          ),
                        ),
                      ),
                    ),
                    IconButton(
                        icon: const Icon(Icons.mic_none_rounded,
                            color: Color(0xFF64748B)),
                        onPressed: () {}),
                    CircleAvatar(
                      radius: 20,
                      backgroundColor: const Color(0xFF0D6EFD),
                      child: const Icon(Icons.send_rounded,
                          color: Colors.white, size: 16),
                    ),
                  ],
                ),
                const SizedBox(height: 6),

                // Controls: AI Autopilot toggle & Take Over button
                Row(
                  children: [
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Row(
                              children: const [
                                Icon(Icons.auto_awesome_rounded,
                                    size: 14, color: Color(0xFF0D6EFD)),
                                SizedBox(width: 4),
                                Text('AI Autopilot',
                                    style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.bold,
                                        color: Color(0xFF0D6EFD))),
                              ],
                            ),
                            Switch(
                              value: _aiAutopilot,
                              activeColor: const Color(0xFF10B981),
                              onChanged: (val) =>
                                  setState(() => _aiAutopilot = val),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: SizedBox(
                        height: 44,
                        child: OutlinedButton.icon(
                          onPressed: () {
                            setState(() => _aiAutopilot = false);
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(
                                  content: Text(
                                      'Took over conversation as human agent!'),
                                  backgroundColor: Color(0xFF0D6EFD)),
                            );
                          },
                          icon: const Icon(Icons.person_outline_rounded,
                              color: Color(0xFF0D6EFD), size: 16),
                          label: const Text('Take Over',
                              style: TextStyle(
                                  color: Color(0xFF0D6EFD),
                                  fontWeight: FontWeight.bold,
                                  fontSize: 12)),
                          style: OutlinedButton.styleFrom(
                            side: const BorderSide(color: Color(0xFF0D6EFD)),
                            shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10)),
                          ),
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
    );
  }
}

// ==========================================================
// Set_10 Screen 084: Needs Human / Escalation Center (Set_10 Image 8)
// ==========================================================
class HumanEscalationCenterScreen extends StatelessWidget {
  const HumanEscalationCenterScreen({super.key});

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
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0F326A),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: const Color(0xFF1E4C9A)),
                        ),
                        child: Row(
                          children: const [
                            Text('Main Branch',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold)),
                            SizedBox(width: 4),
                            Icon(Icons.keyboard_arrow_down_rounded,
                                color: Colors.white70, size: 16),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  const Text('Needs Human',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 20,
                          fontWeight: FontWeight.w800)),
                  const SizedBox(height: 2),
                  const Text('Human Escalation Center',
                      style: TextStyle(color: Colors.white70, fontSize: 12)),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Alert Summary Banner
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
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: const BoxDecoration(
                              color: Color(0xFFEF4444), shape: BoxShape.circle),
                          child: const Icon(Icons.priority_high_rounded,
                              color: Colors.white, size: 22),
                        ),
                        const SizedBox(width: 12),
                        const Expanded(
                          child: Text('Alert Summary',
                              style: TextStyle(
                                  fontSize: 15, fontWeight: FontWeight.w800)),
                        ),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.center,
                          children: const [
                            Text('3',
                                style: TextStyle(
                                    fontSize: 20,
                                    fontWeight: FontWeight.w900,
                                    color: Color(0xFFEF4444))),
                            Text('Urgent',
                                style: TextStyle(
                                    fontSize: 11, color: Color(0xFF64748B))),
                          ],
                        ),
                        const SizedBox(width: 16),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.center,
                          children: const [
                            Text('8',
                                style: TextStyle(
                                    fontSize: 20,
                                    fontWeight: FontWeight.w900,
                                    color: Color(0xFFF59E0B))),
                            Text('Waiting',
                                style: TextStyle(
                                    fontSize: 11, color: Color(0xFF64748B))),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),

                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: const [
                      Text('Escalated Conversations',
                          style: TextStyle(
                              fontSize: 15, fontWeight: FontWeight.w800)),
                      Text('Sort: Waiting Time ▾',
                          style: TextStyle(
                              fontSize: 12,
                              color: Color(0xFF64748B),
                              fontWeight: FontWeight.w600)),
                    ],
                  ),
                  const SizedBox(height: 10),

                  // Escalated Card 1
                  _buildEscalatedCard(
                    context,
                    name: 'Ravi Kumar',
                    phone: '+91 98765 43210',
                    waitTime: '15m waiting',
                    status: 'Hot',
                    msg:
                        'This price is too high. Your competitor is giving it for less. Can you do better?',
                    tags: ['Price Exception', 'Low Confidence'],
                    aiSummary:
                        'Customer is comparing price with competitor. Asked for discount.',
                    recommendedRep: 'Neha Sharma\nSenior Sales Rep',
                  ),
                  const SizedBox(height: 12),

                  // Escalated Card 2
                  _buildEscalatedCard(
                    context,
                    name: 'Priya Mehta',
                    phone: '+91 91234 56789',
                    waitTime: '22m waiting',
                    status: 'Warm',
                    msg:
                        'I am really frustrated! No one is responding properly and my issue is not resolved.',
                    tags: ['Angry Customer', 'Low Confidence'],
                    aiSummary:
                        'Customer is angry due to delayed response and unresolved issue.',
                    recommendedRep: 'Arjun Singh\nCustomer Success',
                  ),
                  const SizedBox(height: 12),

                  // Escalated Card 3
                  _buildEscalatedCard(
                    context,
                    name: 'Aman Verma',
                    phone: '+91 99887 76655',
                    waitTime: '30m waiting',
                    status: 'Warm',
                    msg:
                        'My payment failed but amount is deducted. Please check and refund.',
                    tags: ['Payment Issue', 'Low Confidence'],
                    aiSummary:
                        'Payment failed but amount deducted. Customer requested refund.',
                    recommendedRep: 'Pooja Iyer\nSupport Specialist',
                  ),
                  const SizedBox(height: 16),

                  // SLA Warning Box
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.shield_outlined,
                            color: Color(0xFF0D6EFD), size: 24),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: const [
                              Text('SLA Warning',
                                  style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF1E40AF))),
                              Text(
                                  '3 conversations are at risk of breaching response time SLA (30 mins).',
                                  style: TextStyle(
                                      fontSize: 11.5,
                                      color: Color(0xFF1E3A8A))),
                            ],
                          ),
                        ),
                        ElevatedButton(
                          onPressed: () {},
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF0D6EFD),
                            padding: const EdgeInsets.symmetric(
                                horizontal: 10, vertical: 6),
                            minimumSize: Size.zero,
                          ),
                          child: const Text('View All (3)',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold)),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // Auto-assignment footer card
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(14),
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
                              Text('Auto-assignment',
                                  style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.bold)),
                              Text(
                                  'Automatically assign conversations to best available team members.',
                                  style: TextStyle(
                                      fontSize: 11, color: Color(0xFF64748B))),
                            ],
                          ),
                        ),
                        Switch(
                            value: true,
                            activeColor: const Color(0xFF0D6EFD),
                            onChanged: (v) {}),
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

  Widget _buildEscalatedCard(
    BuildContext context, {
    required String name,
    required String phone,
    required String waitTime,
    required String status,
    required String msg,
    required List<String> tags,
    required String aiSummary,
    required String recommendedRep,
  }) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
            color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.chat_bubble, color: Color(0xFF25D366), size: 18),
              const SizedBox(width: 8),
              CircleAvatar(
                radius: 16,
                backgroundColor: const Color(0xFFDBEAFE),
                child: Text(name.substring(0, 1),
                    style: const TextStyle(
                        color: Color(0xFF0D6EFD), fontWeight: FontWeight.bold)),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(name,
                        style: const TextStyle(
                            fontSize: 14, fontWeight: FontWeight.w800)),
                    Text(phone,
                        style: const TextStyle(
                            fontSize: 11, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text('🔥 $status',
                      style: const TextStyle(
                          fontSize: 11,
                          color: Color(0xFFDC2626),
                          fontWeight: FontWeight.bold)),
                  Text(waitTime,
                      style: const TextStyle(
                          fontSize: 11,
                          color: Color(0xFFDC2626),
                          fontWeight: FontWeight.bold)),
                ],
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(msg, style: const TextStyle(fontSize: 13)),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            children: tags.map((t) {
              return Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                    color: const Color(0xFFFEE2E2),
                    borderRadius: BorderRadius.circular(6)),
                child: Text(t,
                    style: const TextStyle(
                        color: Color(0xFFDC2626),
                        fontSize: 10.5,
                        fontWeight: FontWeight.bold)),
              );
            }).toList(),
          ),
          const Divider(height: 18),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: const [
                        Icon(Icons.auto_awesome_rounded,
                            size: 12, color: Color(0xFF0D6EFD)),
                        SizedBox(width: 4),
                        Text('AI Summary',
                            style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0D6EFD))),
                      ],
                    ),
                    const SizedBox(height: 2),
                    Text(aiSummary,
                        style: const TextStyle(
                            fontSize: 11.5, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  const Text('Recommended',
                      style: TextStyle(fontSize: 10, color: Color(0xFF64748B))),
                  Text(recommendedRep,
                      textAlign: TextAlign.right,
                      style: const TextStyle(
                          fontSize: 11, fontWeight: FontWeight.bold)),
                ],
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: SizedBox(
                  height: 40,
                  child: OutlinedButton.icon(
                    onPressed: () => context.push('/leads/assign/1'),
                    icon: const Icon(Icons.person_add_alt_1_rounded,
                        size: 16, color: Color(0xFF0D6EFD)),
                    label: const Text('Assign',
                        style: TextStyle(
                            color: Color(0xFF0D6EFD),
                            fontWeight: FontWeight.bold,
                            fontSize: 12)),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0D6EFD)),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: SizedBox(
                  height: 40,
                  child: ElevatedButton.icon(
                    onPressed: () => context.push('/whatsapp/chat/1'),
                    icon: const Icon(Icons.chat_bubble_outline_rounded,
                        size: 16, color: Colors.white),
                    label: const Text('Open Chat',
                        style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 12)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

// ==========================================================
// Set_10 Screen 085: WhatsApp Performance & Analytics (Set_10 Image 9)
// ==========================================================
class WhatsAppPerformanceScreen extends StatelessWidget {
  const WhatsAppPerformanceScreen({super.key});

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
                      IconButton(
                        icon: const Icon(Icons.arrow_back_ios_new_rounded,
                            color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 26),
                      const Icon(Icons.notifications_none_rounded,
                          color: Colors.white, size: 24),
                    ],
                  ),
                  const SizedBox(height: 12),
                  const Text('WhatsApp Performance',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 20,
                          fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),

                  // Filter Row
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 10, vertical: 6),
                          decoration: BoxDecoration(
                            color: const Color(0xFF0F326A),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFF1E4C9A)),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: const [
                              Row(
                                children: [
                                  Icon(Icons.calendar_today_outlined,
                                      color: Colors.white70, size: 14),
                                  SizedBox(width: 6),
                                  Text('Last 30 Days',
                                      style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 11.5,
                                          fontWeight: FontWeight.bold)),
                                ],
                              ),
                              Icon(Icons.keyboard_arrow_down_rounded,
                                  color: Colors.white70, size: 16),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 10, vertical: 6),
                          decoration: BoxDecoration(
                            color: const Color(0xFF0F326A),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFF1E4C9A)),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: const [
                              Row(
                                children: [
                                  Icon(Icons.storefront_outlined,
                                      color: Colors.white70, size: 14),
                                  SizedBox(width: 6),
                                  Text('All Branches',
                                      style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 11.5,
                                          fontWeight: FontWeight.bold)),
                                ],
                              ),
                              Icon(Icons.keyboard_arrow_down_rounded,
                                  color: Colors.white70, size: 16),
                            ],
                          ),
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
                  // 5 Stat KPI Cards
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: [
                        _buildKpiBox(
                            context,
                            '3,245',
                            'Conversations',
                            '↗ 18.7%',
                            Icons.chat_bubble_outline_rounded,
                            const Color(0xFF0D6EFD)),
                        const SizedBox(width: 8),
                        _buildKpiBox(
                            context,
                            '71.6%',
                            'AI Resolution',
                            '↗ 12.4%',
                            Icons.psychology_outlined,
                            const Color(0xFF10B981)),
                        const SizedBox(width: 8),
                        _buildKpiBox(
                            context,
                            '5 sec',
                            'Avg Response',
                            '↓ 31.8%',
                            Icons.timer_outlined,
                            const Color(0xFF8B5CF6)),
                        const SizedBox(width: 8),
                        _buildKpiBox(
                            context,
                            '842',
                            'Leads Created',
                            '↗ 22.3%',
                            Icons.people_outline_rounded,
                            const Color(0xFFF59E0B)),
                        const SizedBox(width: 8),
                        _buildKpiBox(
                            context,
                            '4,860',
                            'Credits Used',
                            '↗ 15.6%',
                            Icons.monetization_on_outlined,
                            const Color(0xFF0D6EFD)),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  // Charts Row
                  Row(
                    children: [
                      // Conversations vs Leads chart card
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
                              const Text('Conversations vs Leads',
                                  style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.bold)),
                              const SizedBox(height: 8),
                              Container(
                                height: 90,
                                decoration: BoxDecoration(
                                  gradient: LinearGradient(
                                      colors: [
                                        const Color(0xFF0D6EFD)
                                            .withOpacity(0.1),
                                        Colors.transparent
                                      ],
                                      begin: Alignment.topCenter,
                                      end: Alignment.bottomCenter),
                                ),
                                child: const Center(
                                    child: Icon(Icons.show_chart_rounded,
                                        size: 50, color: Color(0xFF0D6EFD))),
                              ),
                              const SizedBox(height: 4),
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: const [
                                  Text('Apr 25',
                                      style: TextStyle(
                                          fontSize: 9,
                                          color: Color(0xFF94A3B8))),
                                  Text('May 23',
                                      style: TextStyle(
                                          fontSize: 9,
                                          color: Color(0xFF94A3B8))),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),

                      // Donut Chart card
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
                            crossAxisAlignment: CrossAxisAlignment.center,
                            children: [
                              const Text('AI vs Human Handling',
                                  style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.bold)),
                              const SizedBox(height: 8),
                              Stack(
                                alignment: Alignment.center,
                                children: [
                                  SizedBox(
                                    height: 70,
                                    width: 70,
                                    child: CircularProgressIndicator(
                                      value: 0.716,
                                      strokeWidth: 8,
                                      backgroundColor: const Color(0xFF93C5FD),
                                      valueColor:
                                          const AlwaysStoppedAnimation<Color>(
                                              Color(0xFF0D6EFD)),
                                    ),
                                  ),
                                  const Text('71.6%\nAI',
                                      textAlign: TextAlign.center,
                                      style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w900)),
                                ],
                              ),
                              const SizedBox(height: 6),
                              const Text(
                                  'AI Handled: 71.6% (2,319)\nHuman: 28.4% (926)',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                      fontSize: 9.5, color: Color(0xFF64748B))),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Intent Distribution & Top Questions
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Intent Distribution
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
                              const Text('Intent Distribution',
                                  style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.bold)),
                              const SizedBox(height: 8),
                              _buildIntentRow('Product Info', '38.6%', 0.386),
                              _buildIntentRow('Order Status', '22.4%', 0.224),
                              _buildIntentRow('Pricing', '15.7%', 0.157),
                              _buildIntentRow('Returns', '9.8%', 0.098),
                              _buildIntentRow('Support', '7.5%', 0.075),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),

                      // Top Questions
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
                              const Text('Top Questions',
                                  style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.bold)),
                              const SizedBox(height: 8),
                              _buildTopQuestion(
                                  '1', 'Where is my order?', '342'),
                              _buildTopQuestion(
                                  '2', 'How to track order?', '298'),
                              _buildTopQuestion(
                                  '3', 'What is return policy?', '187'),
                              _buildTopQuestion(
                                  '4', 'Change my address?', '154'),
                              _buildTopQuestion(
                                  '5', 'Cash on Delivery?', '133'),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // AI Quality & CSAT
                  Row(
                    children: [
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
                          child: Row(
                            children: [
                              const Icon(Icons.verified_outlined,
                                  color: Color(0xFF0D6EFD), size: 30),
                              const SizedBox(width: 10),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: const [
                                  Text('Avg Confidence',
                                      style: TextStyle(
                                          fontSize: 10.5,
                                          color: Color(0xFF64748B))),
                                  Text('89%',
                                      style: TextStyle(
                                          fontSize: 18,
                                          fontWeight: FontWeight.w900)),
                                  Text('↗ 14.2% vs prev',
                                      style: TextStyle(
                                          fontSize: 9.5,
                                          color: Color(0xFF10B981))),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: isDark
                                ? const Color(0xFF131B2E)
                                : const Color(0xFFF0FDF4),
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(color: const Color(0xFFBBF7D0)),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.star_rounded,
                                  color: Color(0xFF10B981), size: 30),
                              const SizedBox(width: 10),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: const [
                                  Text('CSAT Score',
                                      style: TextStyle(
                                          fontSize: 10.5,
                                          color: Color(0xFF64748B))),
                                  Text('4.6 / 5',
                                      style: TextStyle(
                                          fontSize: 18,
                                          fontWeight: FontWeight.w900,
                                          color: Color(0xFF166534))),
                                  Text('↗ 0.3 vs prev',
                                      style: TextStyle(
                                          fontSize: 9.5,
                                          color: Color(0xFF10B981))),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),

                  // Export Report Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content: Text(
                                  'WhatsApp analytics report exported as PDF!'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                      },
                      icon: const Icon(Icons.download_rounded,
                          color: Colors.white),
                      label: const Text('Export Report',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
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

  Widget _buildKpiBox(BuildContext context, String val, String title,
      String change, IconData icon, Color color) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      width: 110,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF131B2E) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
            color: isDark ? const Color(0xFF263352) : const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(height: 6),
          Text(val,
              style:
                  const TextStyle(fontSize: 16, fontWeight: FontWeight.w900)),
          Text(title,
              style: const TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
          const SizedBox(height: 2),
          Text(change,
              style: const TextStyle(
                  fontSize: 10,
                  color: Color(0xFF10B981),
                  fontWeight: FontWeight.bold)),
        ],
      ),
    );
  }

  Widget _buildIntentRow(String label, String percent, double factor) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(label, style: const TextStyle(fontSize: 11)),
              Text(percent,
                  style: const TextStyle(
                      fontSize: 10.5, fontWeight: FontWeight.bold)),
            ],
          ),
          const SizedBox(height: 2),
          ClipRRect(
            borderRadius: BorderRadius.circular(2),
            child: LinearProgressIndicator(
              value: factor,
              minHeight: 4,
              backgroundColor: const Color(0xFFE2E8F0),
              valueColor:
                  const AlwaysStoppedAnimation<Color>(Color(0xFF0D6EFD)),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTopQuestion(String rank, String q, String count) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        children: [
          Text('$rank.',
              style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF0D6EFD))),
          const SizedBox(width: 4),
          Expanded(
              child: Text(q,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 11))),
          Text(count,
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
// Set_10 Screen 086: Review AI Reply (Set_10 Image 10)
// ==========================================================
class ReviewAiReplyScreen extends StatefulWidget {
  final String chatId;
  const ReviewAiReplyScreen({super.key, required this.chatId});

  @override
  State<ReviewAiReplyScreen> createState() => _ReviewAiReplyScreenState();
}

class _ReviewAiReplyScreenState extends State<ReviewAiReplyScreen> {
  final _draftController = TextEditingController(
    text: 'Hello Rahul! 👋\n\n'
        'Thanks for reaching out to Dhanode.\n\n'
        'Our CRM includes seamless WhatsApp integration, automated follow-ups, team inbox, and advanced analytics to help your sales team close more deals, faster.\n\n'
        '✔ Enterprise Plan for 200 users: ₹49,999/month\n'
        '✔ Implementation time: 2–3 business days\n\n'
        'Would you like me to schedule a quick demo or send you the detailed plan comparison?\n'
        'I\'m here to help!',
  );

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
                      IconButton(
                        icon: const Icon(Icons.arrow_back_ios_new_rounded,
                            color: Colors.white, size: 20),
                        onPressed: () => context.pop(),
                      ),
                      const DhanodeHeaderLogo(
                          isLightOnDark: true, iconSize: 26),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                            color: const Color(0xFF0F326A),
                            borderRadius: BorderRadius.circular(12)),
                        child: Row(
                          children: const [
                            Icon(Icons.bolt_rounded,
                                color: Color(0xFF60A5FA), size: 14),
                            SizedBox(width: 4),
                            Text('1,248 Credits',
                                style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 11,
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
                      const Text('Review AI Reply',
                          style: TextStyle(
                              color: Colors.white,
                              fontSize: 20,
                              fontWeight: FontWeight.w800)),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                            color: const Color(0xFF0F326A),
                            borderRadius: BorderRadius.circular(8)),
                        child: const Text('Page 48 of 120',
                            style: TextStyle(
                                color: Color(0xFF93C5FD),
                                fontSize: 11,
                                fontWeight: FontWeight.bold)),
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
                  // Lead Info Header Card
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
                    child: Column(
                      children: [
                        Row(
                          children: [
                            const CircleAvatar(
                              radius: 20,
                              backgroundColor: Color(0xFFDBEAFE),
                              child: Text('RA',
                                  style: TextStyle(
                                      color: Color(0xFF0D6EFD),
                                      fontWeight: FontWeight.bold)),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: const [
                                      Text('Rahul Arora',
                                          style: TextStyle(
                                              fontSize: 14,
                                              fontWeight: FontWeight.w800)),
                                      SizedBox(width: 4),
                                      Icon(Icons.chat_bubble,
                                          color: Color(0xFF25D366), size: 14),
                                    ],
                                  ),
                                  const Text(
                                      '+91 98765 43210 • Last seen 2m ago',
                                      style: TextStyle(
                                          fontSize: 11,
                                          color: Color(0xFF64748B))),
                                ],
                              ),
                            ),
                            OutlinedButton.icon(
                              onPressed: () => context.push('/leads/detail/1'),
                              icon: const Icon(Icons.person_outline,
                                  size: 14, color: Color(0xFF0D6EFD)),
                              label: const Text('View Lead',
                                  style: TextStyle(
                                      fontSize: 11, color: Color(0xFF0D6EFD))),
                              style: OutlinedButton.styleFrom(
                                side:
                                    const BorderSide(color: Color(0xFF0D6EFD)),
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 8, vertical: 4),
                                minimumSize: Size.zero,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(8)),
                          child: Row(
                            children: const [
                              Icon(Icons.apartment_rounded,
                                  size: 14, color: Color(0xFF0D6EFD)),
                              SizedBox(width: 6),
                              Text(
                                  'Context: Pricing Inquiry • Enterprise Plan • 200 Users',
                                  style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w600,
                                      color: Color(0xFF1E40AF))),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  const Text('Customer Message',
                      style: TextStyle(fontSize: 13, color: Color(0xFF64748B))),
                  const SizedBox(height: 6),

                  // Customer Message Box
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
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: const [
                        Text(
                            '“ Hi, I\'m looking for a CRM with WhatsApp integration for my sales team. Please share pricing and implementation time. ”',
                            style: TextStyle(fontSize: 13, height: 1.4)),
                        SizedBox(height: 4),
                        Align(
                            alignment: Alignment.bottomRight,
                            child: Text('10:24 AM',
                                style: TextStyle(
                                    fontSize: 10, color: Color(0xFF94A3B8)))),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),

                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: const [
                      Text('AI Draft Reply (editable)',
                          style: TextStyle(
                              fontSize: 13, color: Color(0xFF64748B))),
                      Icon(Icons.edit_outlined,
                          size: 16, color: Color(0xFF0D6EFD)),
                    ],
                  ),
                  const SizedBox(height: 6),

                  // AI Draft Reply editable box
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFF0D6EFD)),
                    ),
                    child: Column(
                      children: [
                        TextField(
                          controller: _draftController,
                          maxLines: 8,
                          decoration:
                              const InputDecoration(border: InputBorder.none),
                          style: const TextStyle(fontSize: 13, height: 1.4),
                        ),
                        const SizedBox(height: 4),
                        const Align(
                          alignment: Alignment.bottomRight,
                          child: Text('312/2000 characters',
                              style: TextStyle(
                                  fontSize: 10, color: Color(0xFF64748B))),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // 4 AI Meta Metrics
                  Row(
                    children: [
                      Expanded(
                          child: _buildReplyMeta(Icons.description_outlined,
                              'Sources', '4', 'References')),
                      const SizedBox(width: 6),
                      Expanded(
                          child: _buildReplyMeta(Icons.verified_outlined,
                              'Confidence', '91%', 'High')),
                      const SizedBox(width: 6),
                      Expanded(
                          child: _buildReplyMeta(
                              Icons.bolt_rounded, 'Cost', '1', 'credit')),
                      const SizedBox(width: 6),
                      Expanded(
                          child: _buildReplyMeta(Icons.gps_fixed_rounded,
                              'Intent', 'High', 'purchase')),
                    ],
                  ),
                  const SizedBox(height: 12),

                  // Quick Refine Action Chips
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: [
                        _buildRefineChip('⇆ Shorter'),
                        const SizedBox(width: 6),
                        _buildRefineChip('😊 Friendlier'),
                        const SizedBox(width: 6),
                        _buildRefineChip('🏷 Add Offer'),
                        const SizedBox(width: 6),
                        _buildRefineChip('🔄 Regenerate'),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  // Approve & Send Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                              content: Text(
                                  'AI Reply approved and dispatched on WhatsApp!'),
                              backgroundColor: Color(0xFF10B981)),
                        );
                        context.pop();
                      },
                      icon: const Icon(Icons.send_rounded,
                          color: Colors.white, size: 18),
                      label: const Text('Approve & Send',
                          style: TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 15)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),

                  // Row of 2 outline buttons
                  Row(
                    children: [
                      Expanded(
                        child: SizedBox(
                          height: 46,
                          child: OutlinedButton.icon(
                            onPressed: () {},
                            icon: const Icon(Icons.edit_outlined,
                                color: Color(0xFF0D6EFD), size: 16),
                            label: const Text('Edit Reply',
                                style: TextStyle(
                                    color: Color(0xFF0D6EFD),
                                    fontWeight: FontWeight.bold,
                                    fontSize: 13)),
                            style: OutlinedButton.styleFrom(
                              side: const BorderSide(color: Color(0xFF0D6EFD)),
                              shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12)),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: SizedBox(
                          height: 46,
                          child: OutlinedButton.icon(
                            onPressed: () => context.push('/leads/assign/1'),
                            icon: const Icon(Icons.person_add_alt_1_outlined,
                                color: Color(0xFF0D6EFD), size: 16),
                            label: const Text('Assign to Human',
                                style: TextStyle(
                                    color: Color(0xFF0D6EFD),
                                    fontWeight: FontWeight.bold,
                                    fontSize: 13)),
                            style: OutlinedButton.styleFrom(
                              side: const BorderSide(color: Color(0xFF0D6EFD)),
                              shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12)),
                            ),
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

  Widget _buildReplyMeta(
      IconData icon, String title, String val, String subtitle) {
    return Container(
      padding: const EdgeInsets.all(8),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Icon(icon, color: const Color(0xFF0D6EFD), size: 16),
          const SizedBox(height: 2),
          Text(val,
              style:
                  const TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
          Text(subtitle,
              style: const TextStyle(fontSize: 9, color: Color(0xFF64748B))),
        ],
      ),
    );
  }

  Widget _buildRefineChip(String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Text(label,
          style: const TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w600,
              color: Color(0xFF334155))),
    );
  }
}
