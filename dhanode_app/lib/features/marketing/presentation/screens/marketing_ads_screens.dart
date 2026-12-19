import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/links/app_link_service.dart';
import '../../../../core/links/provider_links.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../data/meta_ad_repository.dart';

/// Whether the signed-in role may do a Meta Ads action (meta.view, meta.create, meta.update), the same
/// module the website and the API check. While the role is not known yet the server decides.
bool metaAdsAllowed(WidgetRef ref, String permission) {
  final user = ref.read(authProvider).user;
  return user == null || user.hasPermission(permission);
}

// ==========================================================
// Set_16 Screen: Meta Ads Manager Hub
// ==========================================================
class MetaAdsManagerScreen extends ConsumerWidget {
  const MetaAdsManagerScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final canCreate = metaAdsAllowed(ref, 'meta.create');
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
                      IconButton(
                          icon: const Icon(Icons.share_outlined,
                              color: Colors.white),
                          onPressed: () =>
                              context.push('/marketing/social-accounts')),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: const [
                          Text('Ads & Campaigns',
                              style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 22,
                                  fontWeight: FontWeight.w900)),
                          Text('Meta & Instagram Lead Ads Manager',
                              style: TextStyle(
                                  color: Colors.white70, fontSize: 12)),
                        ],
                      ),
                      if (canCreate)
                      ElevatedButton.icon(
                        onPressed: () => context.push('/marketing/create-ad'),
                        icon: const Icon(Icons.add,
                            size: 16, color: Colors.white),
                        label: const Text('Launch Ad',
                            style: TextStyle(
                                color: Colors.white,
                                fontSize: 12,
                                fontWeight: FontWeight.bold)),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0D6EFD),
                          padding: const EdgeInsets.symmetric(
                              horizontal: 10, vertical: 6),
                          minimumSize: Size.zero,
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
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // 4 Ads KPI Stat Cards
                  Row(
                    children: [
                      Expanded(
                          child: _buildMetricCard('₹24,500', 'Total Spent',
                              'This month', const Color(0xFF0D6EFD))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildMetricCard('342', 'Leads Generated',
                              '₹71.6 / lead', const Color(0xFF10B981))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildMetricCard('48.6K', 'Impressions',
                              '3.4% CTR', const Color(0xFF8B5CF6))),
                      const SizedBox(width: 8),
                      Expanded(
                          child: _buildMetricCard('4', 'Active Ads',
                              'All running', const Color(0xFFD97706))),
                    ],
                  ),
                  const SizedBox(height: 18),

                  const Text('Active Ad Campaigns',
                      style:
                          TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 10),

                  _buildCampaignItem(
                    context,
                    title: '2 BHK Luxury Flats - Pune Kothrud',
                    platform: 'Meta Lead Ad (FB + Insta)',
                    spent: '₹12,400 spent',
                    leads: '184 leads',
                    cpl: '₹67 / lead',
                    status: 'Active',
                    color: const Color(0xFF10B981),
                  ),
                  const SizedBox(height: 12),
                  _buildCampaignItem(
                    context,
                    title: 'Commercial Office Spaces Pre-Launch',
                    platform: 'Instagram Story Carousel',
                    spent: '₹8,200 spent',
                    leads: '96 leads',
                    cpl: '₹85 / lead',
                    status: 'Active',
                    color: const Color(0xFF10B981),
                  ),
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
          Text(val,
              style: TextStyle(
                  fontSize: 15, fontWeight: FontWeight.w900, color: col)),
          Text(title,
              style: const TextStyle(
                  fontSize: 10,
                  color: Color(0xFF64748B),
                  fontWeight: FontWeight.bold)),
          Text(sub, style: TextStyle(fontSize: 9, color: col)),
        ],
      ),
    );
  }

  Widget _buildCampaignItem(
    BuildContext context, {
    required String title,
    required String platform,
    required String spent,
    required String leads,
    required String cpl,
    required String status,
    required Color color,
  }) {
    return InkWell(
      onTap: () => context.push('/marketing/analytics/1'),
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
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                    child: Text(title,
                        style: const TextStyle(
                            fontSize: 14, fontWeight: FontWeight.w800))),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                      color: color.withOpacity(0.12),
                      borderRadius: BorderRadius.circular(6)),
                  child: Text(status,
                      style: TextStyle(
                          color: color,
                          fontSize: 10,
                          fontWeight: FontWeight.bold)),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(platform,
                style:
                    const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
            const Divider(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(spent,
                    style: const TextStyle(
                        fontSize: 12, fontWeight: FontWeight.bold)),
                Text(leads,
                    style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w900,
                        color: Color(0xFF0D6EFD))),
                Text(cpl,
                    style: const TextStyle(
                        fontSize: 12,
                        color: Color(0xFF10B981),
                        fontWeight: FontWeight.bold)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================================
// Set_16 Screen: Create New Meta Ad Campaign
// ==========================================================
class QuickCreateMetaAdScreen extends StatelessWidget {
  const QuickCreateMetaAdScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Create Lead Campaign',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Campaign Name',
                style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            const SizedBox(height: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE2E8F0))),
              child: const TextField(
                  decoration: InputDecoration(
                      hintText: 'e.g. Pune Festive 2 BHK Ads',
                      border: InputBorder.none)),
            ),
            const SizedBox(height: 16),
            const Text('Daily Budget (INR)',
                style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            const SizedBox(height: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE2E8F0))),
              child: const TextField(
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                      hintText: '₹1,000 / day', border: InputBorder.none)),
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton(
                onPressed: () {
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
                      content: Text('Campaign published to Meta Ads!'),
                      backgroundColor: Color(0xFF10B981)));
                  context.pop();
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0D6EFD),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12)),
                ),
                child: const Text('Publish Campaign',
                    style: TextStyle(
                        color: Colors.white, fontWeight: FontWeight.bold)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ==========================================================
// Set_17 Screen: Social Connected Accounts & OAuth
// ==========================================================
class SocialConnectedAccountsScreen extends ConsumerStatefulWidget {
  const SocialConnectedAccountsScreen({super.key});

  @override
  ConsumerState<SocialConnectedAccountsScreen> createState() =>
      _SocialConnectedAccountsScreenState();
}

class _SocialConnectedAccountsScreenState
    extends ConsumerState<SocialConnectedAccountsScreen> with WidgetsBindingObserver {
  final _repository = MetaAdRepository();
  late Future<List<Map<String, dynamic>>> _future;
  bool _working = false;
  VoidCallback? _stopAwaiting;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _future = _repository.socialAccounts();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _stopAwaiting?.call();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _reload();
  }

  void _reload() => setState(() => _future = _repository.socialAccounts());

  /// Connecting, reconnecting and disconnecting change the Meta account: the server asks for meta.update
  /// (the website's Meta Ads pages check the same module). Unknown role: the server decides.
  bool get _canManage => metaAdsAllowed(ref, 'meta.update');

  Future<void> _connect() async {
    setState(() => _working = true);
    try {
      final uri = await _repository.createFacebookConnection();
      // "Return to Dhanode" on the result page reloads this list in place (Android App Link).
      _stopAwaiting?.call();
      _stopAwaiting = AppLinkService.awaitSignIn('meta-ads', (t) {
        _stopAwaiting = null;
        if (!mounted) return;
        final notice = t.notice;
        if (notice != null) {
          ScaffoldMessenger.of(context)
              .showSnackBar(SnackBar(content: Text(notice)));
        }
        _reload();
      });
      // A system browser session, never the Facebook app: the app would not return here.
      if (!await ProviderLinks.openSignIn(uri)) {
        _stopAwaiting?.call();
        _stopAwaiting = null;
        throw Exception('Could not open Facebook login.');
      }
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
    } finally {
      if (mounted) setState(() => _working = false);
    }
  }

  Future<void> _disconnect(Map<String, dynamic> account) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Disconnect Facebook?'),
        content: const Text(
            'New ads cannot be published until Facebook is connected again. Existing campaign data stays saved.'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Cancel')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Disconnect')),
        ],
      ),
    );
    if (confirmed != true) return;
    setState(() => _working = true);
    try {
      await _repository.disconnectFacebook(account['public_id'].toString());
      _reload();
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
    } finally {
      if (mounted) setState(() => _working = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Connected Social Accounts',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(
        onRefresh: () async => _reload(),
        child: FutureBuilder<List<Map<String, dynamic>>>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return ListView(padding: const EdgeInsets.all(24), children: [
                Text(snapshot.error.toString()),
                const SizedBox(height: 12),
                OutlinedButton(onPressed: _reload, child: const Text('Retry')),
              ]);
            }
            // Same as the website: every account that is not disconnected is listed, including an
            // expired or revoked one, so the person sees why publishing stopped and can reconnect.
            final connected = (snapshot.data ?? [])
                .where((item) => item['status'] != 'disconnected')
                .toList();
            if (connected.isEmpty) {
              return ListView(padding: const EdgeInsets.all(24), children: [
                const Icon(Icons.facebook, size: 64, color: Color(0xFF1877F2)),
                const SizedBox(height: 18),
                const Text('Connect Facebook once',
                    textAlign: TextAlign.center,
                    style:
                        TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
                const SizedBox(height: 8),
                const Text(
                    'Dhanode will securely fetch your available Ad Accounts, Pages and Instagram business profiles. You will not enter an Ad Account ID manually.',
                    textAlign: TextAlign.center),
                const SizedBox(height: 24),
                FilledButton.icon(
                    onPressed: _working || !_canManage ? null : _connect,
                    icon: const Icon(Icons.link),
                    label: const Text('Connect Facebook')),
                if (!_canManage)
                  const Padding(
                      padding: EdgeInsets.only(top: 8),
                      child: Text('Your role cannot connect Facebook. Ask the business owner.',
                          textAlign: TextAlign.center)),
              ]);
            }
            return ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: connected.length + 1,
              separatorBuilder: (_, __) => const SizedBox(height: 12),
              itemBuilder: (context, index) {
                if (index == connected.length) {
                  if (!_canManage) return const SizedBox.shrink();
                  return OutlinedButton.icon(
                      onPressed: _working ? null : _connect,
                      icon: const Icon(Icons.sync),
                      label: const Text('Reconnect / refresh permissions'));
                }
                return _buildAccountCard(connected[index]);
              },
            );
          },
        ),
      ),
    );
  }

  static String _when(Object? iso) {
    final parsed = DateTime.tryParse('${iso ?? ''}'.replaceFirst(' ', 'T'));
    return parsed == null
        ? '—'
        : DateFormat('d MMM yyyy, h:mm a').format(parsed.toLocal());
  }

  /// "connected", "expired" (the saved Facebook access has ended) or the server's own status.
  static String _state(Map<String, dynamic> account) {
    final expires = DateTime.tryParse(
        '${account['token_expires_at'] ?? ''}'.replaceFirst(' ', 'T'));
    if (account['status'] == 'connected' &&
        expires != null &&
        expires.isBefore(DateTime.now())) {
      return 'expired';
    }
    return '${account['status'] ?? 'unknown'}';
  }

  Widget _buildAccountCard(Map<String, dynamic> account) {
    final pages = (account['pages'] as List?) ?? const [];
    final state = _state(account);
    final ok = state == 'connected';
    final stateColor = ok ? const Color(0xFF166534) : const Color(0xFFB42318);
    final stateLabel = switch (state) {
      'connected' => 'Connected',
      'expired' => 'Access expired · reconnect',
      _ => '${state[0].toUpperCase()}${state.substring(1)} · reconnect',
    };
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
          Row(children: [
            const CircleAvatar(
                backgroundColor: Color(0xFFE7F0FF),
                child: Icon(Icons.facebook, color: Color(0xFF1877F2))),
            const SizedBox(width: 12),
            Expanded(
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                  Text(account['account_name']?.toString() ?? 'Facebook',
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w800)),
                  Text(
                      '$stateLabel • ${account['ad_account_count'] ?? 0} Ad Account(s)',
                      style: TextStyle(fontSize: 12, color: stateColor)),
                ])),
            if (_canManage)
              PopupMenuButton<String>(
                onSelected: (value) {
                  if (value == 'disconnect') _disconnect(account);
                },
                itemBuilder: (_) => const [
                  PopupMenuItem(value: 'disconnect', child: Text('Disconnect'))
                ],
              ),
          ]),
          if (pages.isNotEmpty) ...[
            const Divider(height: 24),
            const Text('Pages & Instagram',
                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
            const SizedBox(height: 6),
            ...pages.map((page) {
              final value = Map<String, dynamic>.from(page as Map);
              final instagram = value['instagram_business_account'] as Map?;
              return Text(
                  '• ${value['name'] ?? 'Facebook Page'}${instagram?['username'] == null ? '' : '  •  @${instagram!['username']}'}',
                  style:
                      const TextStyle(fontSize: 12, color: Color(0xFF64748B)));
            }),
          ],
          const SizedBox(height: 10),
          Text(
              'Access until: ${_when(account['token_expires_at'])}\n'
              'Last sync: ${_when(account['last_synced_at'])} · Connected: ${_when(account['connected_at'])}',
              style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          const SizedBox(height: 8),
          Row(children: [
            Icon(ok ? Icons.verified : Icons.error_outline,
                size: 16, color: stateColor),
            const SizedBox(width: 6),
            Expanded(
                child: Text(stateLabel,
                    style: TextStyle(
                        color: stateColor, fontWeight: FontWeight.w700))),
            if (!ok && _canManage)
              TextButton(
                  onPressed: _working ? null : _connect,
                  child: const Text('Reconnect')),
          ]),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 082 (Set 19 - Image 1): Create Meta Ad Screen
// ==============================================================================
class CreateMetaAdScreen extends StatefulWidget {
  const CreateMetaAdScreen({super.key});

  @override
  State<CreateMetaAdScreen> createState() => _CreateMetaAdScreenState();
}

class _CreateMetaAdScreenState extends State<CreateMetaAdScreen> {
  bool _fbSelected = true;
  bool _igSelected = true;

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
        title: const Text('Create Meta Ad',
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
            child: const Text('79 / 120',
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
              // Wizard Stepper
              Row(
                children: [
                  _buildStepPill(1, 'Creative', true),
                  const Expanded(
                      child: Divider(color: Color(0xFFCBD5E1), thickness: 1)),
                  _buildStepPill(2, 'Audience', false),
                  const Expanded(
                      child: Divider(color: Color(0xFFCBD5E1), thickness: 1)),
                  _buildStepPill(3, 'Budget', false),
                ],
              ),
              const SizedBox(height: 20),

              // Platforms Card
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Row(
                  children: [
                    const Text('Platforms',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    const Spacer(),
                    FilterChip(
                      selected: _fbSelected,
                      label: const Text('Facebook'),
                      avatar: const Icon(Icons.facebook,
                          size: 16, color: Color(0xFF1877F2)),
                      onSelected: (v) => setState(() => _fbSelected = v),
                      selectedColor: const Color(0xFFEFF6FF),
                    ),
                    const SizedBox(width: 8),
                    FilterChip(
                      selected: _igSelected,
                      label: const Text('Instagram'),
                      avatar: const Icon(Icons.camera_alt_outlined,
                          size: 16, color: Color(0xFFE4405F)),
                      onSelected: (v) => setState(() => _igSelected = v),
                      selectedColor: const Color(0xFFEFF6FF),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Ad Creative Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Ad Creative',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    const SizedBox(height: 12),
                    TextField(
                      controller: TextEditingController(
                          text:
                              'Manage WhatsApp conversations, automate follow-ups, and convert more leads with Dhanode AI CRM.'),
                      decoration: const InputDecoration(
                          labelText: 'Primary Text',
                          suffixText: '95/125',
                          border: OutlineInputBorder()),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: TextEditingController(
                          text: 'Turn Chats into Customers'),
                      decoration: const InputDecoration(
                          labelText: 'Headline',
                          suffixText: '26/40',
                          border: OutlineInputBorder()),
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String>(
                      value: 'Learn More',
                      items: [
                        'Learn More',
                        'Contact Us',
                        'Apply Now',
                        'Book Demo'
                      ]
                          .map(
                              (e) => DropdownMenuItem(value: e, child: Text(e)))
                          .toList(),
                      onChanged: (v) {},
                      decoration: const InputDecoration(
                          labelText: 'Call to Action',
                          border: OutlineInputBorder()),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Audience & Budget Summary Cards
              _buildSummaryCard(
                  Icons.groups_outlined,
                  'Audience Summary',
                  'Mumbai, India • Age 24–55 • Small Business Owners',
                  'Edit Audience'),
              const SizedBox(height: 12),
              _buildSummaryCard(
                  Icons.account_balance_wallet_outlined,
                  'Budget & Duration',
                  '₹1,000 Daily Budget | 7 Days Duration',
                  'Edit Budget'),
              const SizedBox(height: 24),

              // Primary Action Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/marketing/review-ad'),
                  icon: const Icon(Icons.arrow_forward_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Review Ad',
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

  Widget _buildStepPill(int step, String title, bool isActive) {
    return Row(
      children: [
        CircleAvatar(
            radius: 12,
            backgroundColor:
                isActive ? const Color(0xFF0D6EFD) : const Color(0xFFCBD5E1),
            child: Text('$step',
                style: const TextStyle(
                    fontSize: 11,
                    color: Colors.white,
                    fontWeight: FontWeight.bold))),
        const SizedBox(width: 4),
        Text(title,
            style: TextStyle(
                fontSize: 11,
                fontWeight: isActive ? FontWeight.bold : FontWeight.normal,
                color: isActive
                    ? const Color(0xFF0D6EFD)
                    : const Color(0xFF64748B))),
      ],
    );
  }

  Widget _buildSummaryCard(
      IconData icon, String title, String sub, String btnText) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Row(
        children: [
          CircleAvatar(
              radius: 16,
              backgroundColor: const Color(0xFFEFF6FF),
              child: Icon(icon, color: const Color(0xFF0D6EFD), size: 18)),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title,
                    style: const TextStyle(
                        fontSize: 12,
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
              child: Text(btnText,
                  style:
                      const TextStyle(fontSize: 10, color: Color(0xFF0D6EFD)))),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 083 (Set 19 - Image 2): Review & Publish Ad Screen
// ==============================================================================
class ReviewAndPublishAdScreen extends StatefulWidget {
  const ReviewAndPublishAdScreen({super.key});

  @override
  State<ReviewAndPublishAdScreen> createState() =>
      _ReviewAndPublishAdScreenState();
}

class _ReviewAndPublishAdScreenState extends State<ReviewAndPublishAdScreen> {
  bool _syncLeads = true;
  bool _aiFollowUp = true;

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
        title: const Text('Review & Publish Ad',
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
            child: const Text('80 / 120',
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
              // Overview Header Card
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFBFDBFE))),
                child: Row(
                  children: [
                    const Icon(Icons.facebook,
                        color: Color(0xFF1877F2), size: 24),
                    const SizedBox(width: 6),
                    const Icon(Icons.camera_alt_outlined,
                        color: Color(0xFFE4405F), size: 24),
                    const SizedBox(width: 10),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('AI WhatsApp CRM Leads',
                              style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A))),
                          Text('Facebook & Instagram Campaign',
                              style: TextStyle(
                                  fontSize: 10, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                            color: const Color(0xFFDCFCE7),
                            borderRadius: BorderRadius.circular(10)),
                        child: const Text('● Ready to Publish',
                            style: TextStyle(
                                fontSize: 9,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF16A34A)))),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Campaign Summary Table
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  children: [
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Audience',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('Mumbai Business Owners',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 18),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Budget',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('₹7,000 total',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 18),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Schedule',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('7 days',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 18),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Expected Leads',
                              style: TextStyle(
                                  fontSize: 12, color: Color(0xFF64748B))),
                          Text('35 – 60',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0D6EFD)))
                        ]),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Lead Automation Switches
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    Row(
                      children: [
                        const Expanded(
                            child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                              Text('Sync all leads to Dhanode CRM',
                                  style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF0F172A))),
                              Text(
                                  'Leads captured will be added to your CRM instantly.',
                                  style: TextStyle(
                                      fontSize: 9, color: Color(0xFF64748B)))
                            ])),
                        Switch(
                            value: _syncLeads,
                            activeColor: const Color(0xFF0D6EFD),
                            onChanged: (v) => setState(() => _syncLeads = v)),
                      ],
                    ),
                    const Divider(height: 20),
                    Row(
                      children: [
                        const Expanded(
                            child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                              Text('Enable automatic AI follow-up',
                                  style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF0F172A))),
                              Text(
                                  'AI will follow up with leads via WhatsApp & SMS.',
                                  style: TextStyle(
                                      fontSize: 9, color: Color(0xFF64748B)))
                            ])),
                        Switch(
                            value: _aiFollowUp,
                            activeColor: const Color(0xFF0D6EFD),
                            onChanged: (v) => setState(() => _aiFollowUp = v)),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Action Buttons
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/marketing/published-success'),
                  icon: const Icon(Icons.rocket_launch_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Publish Campaign',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: OutlinedButton.icon(
                  onPressed: () => context.pop(),
                  icon: const Icon(Icons.save_outlined,
                      size: 16, color: Color(0xFF0D6EFD)),
                  label: const Text('Save Draft',
                      style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD))),
                  style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0D6EFD)),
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
}

// ==============================================================================
// SCREEN 084 (Set 19 - Image 3): Campaign Published Success Screen
// ==============================================================================
class CampaignPublishedSuccessScreen extends StatelessWidget {
  const CampaignPublishedSuccessScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        automaticallyImplyLeading: false,
        title: const Text('Campaign Published',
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
            child: const Text('81',
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Colors.white)),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Column(
            children: [
              const SizedBox(height: 20),
              // Success Graphic Ring
              const CircleAvatar(
                radius: 54,
                backgroundColor: Color(0xFFDCFCE7),
                child: CircleAvatar(
                  radius: 40,
                  backgroundColor: Color(0xFF22C55E),
                  child:
                      Icon(Icons.check_rounded, color: Colors.white, size: 50),
                ),
              ),
              const SizedBox(height: 24),
              const Text('Your campaign is live!',
                  style: TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.w900,
                      color: Color(0xFF0F172A))),
              const SizedBox(height: 8),
              const Text(
                  'Great job! Your campaign is now live and reaching your audience.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              const SizedBox(height: 28),

              // Summary Box
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceAround,
                  children: [
                    _buildStatCol('₹1,000 / day', 'Daily Budget'),
                    _buildStatCol('7 days', 'Duration'),
                    _buildStatCol('35 – 60', 'Est. Leads'),
                    _buildStatCol('Reach', 'Optimized'),
                  ],
                ),
              ),
              const SizedBox(height: 32),

              // Action Buttons
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.push('/marketing/ad-performance'),
                  icon: const Icon(Icons.bar_chart_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('View Campaign Performance',
                      style:
                          TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                  style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D6EFD),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: OutlinedButton.icon(
                  onPressed: () => context.go('/dashboard'),
                  icon: const Icon(Icons.dashboard_outlined,
                      size: 16, color: Color(0xFF0D6EFD)),
                  label: const Text('Go to Dashboard',
                      style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD))),
                  style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0D6EFD)),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14))),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildStatCol(String val, String label) {
    return Column(
      children: [
        Text(val,
            style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.bold,
                color: Color(0xFF0F172A))),
        const SizedBox(height: 2),
        Text(label,
            style: const TextStyle(fontSize: 9, color: Color(0xFF64748B))),
      ],
    );
  }
}

// ==============================================================================
// SCREEN 085 (Set 19 - Image 4): Ad Campaign Performance Screen
// ==============================================================================
class AdCampaignPerformanceScreen extends StatelessWidget {
  const AdCampaignPerformanceScreen({super.key});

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
        title: const Text('Campaign Performance',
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
            child: const Text('83 / 120',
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
              // 4 Stat Cards Row
              Row(
                children: [
                  Expanded(
                      child: _buildMetricCard('₹6,240', 'Spend', '↓ 8.4%',
                          const Color(0xFF0D6EFD))),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildMetricCard('16.8K', 'Reach', '↑ 12.6%',
                          const Color(0xFF22C55E))),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildMetricCard(
                          '52', 'Leads', '↑ 18.2%', const Color(0xFF9333EA))),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildMetricCard(
                          '₹120', 'CPL', '↓ 5.1%', const Color(0xFFEA580C))),
                ],
              ),
              const SizedBox(height: 20),

              // Funnel Row
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Row(
                  mainAxisAlignment: MainAxisAlignment.spaceAround,
                  children: [
                    Column(children: [
                      Text('42K',
                          style: TextStyle(
                              fontSize: 14, fontWeight: FontWeight.bold)),
                      Text('Impressions',
                          style:
                              TextStyle(fontSize: 9, color: Color(0xFF64748B)))
                    ]),
                    Icon(Icons.arrow_forward_rounded,
                        color: Color(0xFFCBD5E1), size: 16),
                    Column(children: [
                      Text('1,260',
                          style: TextStyle(
                              fontSize: 14, fontWeight: FontWeight.bold)),
                      Text('Clicks (3.0%)',
                          style:
                              TextStyle(fontSize: 9, color: Color(0xFF64748B)))
                    ]),
                    Icon(Icons.arrow_forward_rounded,
                        color: Color(0xFFCBD5E1), size: 16),
                    Column(children: [
                      Text('52',
                          style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF0D6EFD))),
                      Text('Leads',
                          style:
                              TextStyle(fontSize: 9, color: Color(0xFF0D6EFD)))
                    ]),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // AI Insight Box
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFBFDBFE))),
                child: Row(
                  children: [
                    const Icon(Icons.auto_awesome,
                        color: Color(0xFF0D6EFD), size: 24),
                    const SizedBox(width: 12),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('AI Recommendation',
                              style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0D6EFD))),
                          Text(
                              'Increase budget on Facebook by ₹1,000 to maximize lead volume.',
                              style: TextStyle(
                                  fontSize: 10, color: Color(0xFF64748B))),
                        ],
                      ),
                    ),
                    ElevatedButton(
                        onPressed: () =>
                            context.push('/marketing/ad-lead-detail'),
                        style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF0D6EFD)),
                        child: const Text('View Lead Details',
                            style:
                                TextStyle(fontSize: 10, color: Colors.white))),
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

  Widget _buildMetricCard(
      String val, String label, String change, Color color) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(val,
              style: TextStyle(
                  fontSize: 14, fontWeight: FontWeight.w900, color: color)),
          const SizedBox(height: 2),
          Text(label,
              style: const TextStyle(fontSize: 10, color: Color(0xFF64748B))),
          Text(change,
              style: const TextStyle(
                  fontSize: 9,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF16A34A))),
        ],
      ),
    );
  }
}

// ==============================================================================
// SCREEN 086 (Set 19 - Image 5): Ad Lead Details Screen
// ==============================================================================
class AdLeadDetailsScreen extends StatelessWidget {
  const AdLeadDetailsScreen({super.key});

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
        title: const Text('Ad Lead Details',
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
            child: const Text('85',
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
              // Lead Profile Header Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: Column(
                  children: [
                    Row(
                      children: [
                        const CircleAvatar(
                            radius: 24,
                            backgroundColor: Color(0xFFDBEAFE),
                            child: Text('RM',
                                style: TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFF0D6EFD)))),
                        const SizedBox(width: 12),
                        const Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Rohan Mehta',
                                  style: TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.bold,
                                      color: Color(0xFF0F172A))),
                              Row(children: [
                                Icon(Icons.facebook,
                                    size: 12, color: Color(0xFF1877F2)),
                                SizedBox(width: 4),
                                Text('Source: Facebook',
                                    style: TextStyle(
                                        fontSize: 10, color: Color(0xFF64748B)))
                              ]),
                            ],
                          ),
                        ),
                        Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 8, vertical: 4),
                            decoration: BoxDecoration(
                                color: const Color(0xFFFEF2F2),
                                borderRadius: BorderRadius.circular(8)),
                            child: const Text('Score 92 · HOT',
                                style: TextStyle(
                                    fontSize: 10,
                                    fontWeight: FontWeight.bold,
                                    color: Color(0xFFDC2626)))),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Expanded(
                            child: OutlinedButton.icon(
                                onPressed: () {},
                                icon: const Icon(Icons.call,
                                    size: 14, color: Color(0xFF0D6EFD)),
                                label: const Text('Call',
                                    style: TextStyle(
                                        fontSize: 11,
                                        color: Color(0xFF0D6EFD))))),
                        const SizedBox(width: 8),
                        Expanded(
                            child: ElevatedButton.icon(
                                onPressed: () {},
                                icon: const Icon(Icons.chat_bubble,
                                    size: 14, color: Colors.white),
                                label: const Text('WhatsApp',
                                    style: TextStyle(
                                        fontSize: 11, color: Colors.white)),
                                style: ElevatedButton.styleFrom(
                                    backgroundColor: const Color(0xFF22C55E)))),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 20),

              // Lead Details Grid
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0))),
                child: const Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Lead Details',
                        style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    SizedBox(height: 10),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Phone',
                              style: TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B))),
                          Text('+91 98765 43210',
                              style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0D6EFD)))
                        ]),
                    Divider(height: 14),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Email',
                              style: TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B))),
                          Text('rohan.mehta@gmail.com',
                              style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 14),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('City',
                              style: TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B))),
                          Text('Mumbai, Maharashtra',
                              style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                    Divider(height: 14),
                    Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('Enquiry',
                              style: TextStyle(
                                  fontSize: 11, color: Color(0xFF64748B))),
                          Text('WhatsApp automation demo',
                              style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF0F172A)))
                        ]),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Start Follow-up Button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton.icon(
                  onPressed: () => context.pop(),
                  icon: const Icon(Icons.send_rounded,
                      color: Colors.white, size: 18),
                  label: const Text('Start Follow-up',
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
}

// ==============================================================================
// SCREEN 087 (Set 20 - Image 1): Ad Campaigns List Screen
// ==============================================================================
class AdCampaignsListScreen extends StatefulWidget {
  const AdCampaignsListScreen({super.key});

  @override
  State<AdCampaignsListScreen> createState() => _AdCampaignsListScreenState();
}

class _AdCampaignsListScreenState extends State<AdCampaignsListScreen> {
  int _selectedFilter = 1; // 1: Active

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF0A1B39),
        elevation: 0,
        leading: Padding(
          padding: const EdgeInsets.only(left: 16),
          child: Image.asset('assets/images/dhanode_logo.png',
              width: 28,
              height: 28,
              errorBuilder: (_, __, ___) =>
                  const Icon(Icons.flash_on, color: Colors.white)),
        ),
        title: const Text('Campaigns',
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
            child: const Text('82 / 120',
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
              // 4 Stat Cards Grid
              Row(
                children: [
                  Expanded(
                      child: _buildMetricCard(
                          '3', 'Active', '', const Color(0xFF0D6EFD))),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildMetricCard(
                          '146', 'Leads', '', const Color(0xFF22C55E))),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildMetricCard(
                          '₹24,850', 'Spend', '', const Color(0xFF9333EA))),
                  const SizedBox(width: 8),
                  Expanded(
                      child: _buildMetricCard(
                          '3.8x', 'ROAS', '', const Color(0xFFEA580C))),
                ],
              ),
              const SizedBox(height: 20),

              // Filter Tabs
              Row(
                children: [
                  Expanded(child: _buildFilterTab(0, 'All')),
                  const SizedBox(width: 6),
                  Expanded(child: _buildFilterTab(1, 'Active')),
                  const SizedBox(width: 6),
                  Expanded(child: _buildFilterTab(2, 'Drafts')),
                  const SizedBox(width: 6),
                  Expanded(child: _buildFilterTab(3, 'Completed')),
                ],
              ),
              const SizedBox(height: 16),

              // Campaign Cards List
              _buildCampaignCard(context, 'AI WhatsApp CRM Leads', 'WhatsApp',
                  'Meta', '₹8,450', '58', '₹145.69'),
              const SizedBox(height: 12),
              _buildCampaignCard(context, 'Festival Offer', 'Instagram', 'Meta',
                  '₹9,200', '53', '₹173.58'),
              const SizedBox(height: 12),
              _buildCampaignCard(context, 'Real Estate Leads', 'Google Ads',
                  'Meta', '₹7,200', '35', '₹205.71'),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/marketing/create-ad'),
        icon: const Icon(Icons.add, color: Colors.white),
        label: const Text('Create Campaign',
            style: TextStyle(fontWeight: FontWeight.bold, color: Colors.white)),
        backgroundColor: const Color(0xFF0D6EFD),
      ),
    );
  }

  Widget _buildMetricCard(
      String value, String label, String change, Color color) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        children: [
          Text(value,
              style: TextStyle(
                  fontSize: 15, fontWeight: FontWeight.w900, color: color)),
          const SizedBox(height: 3),
          Text(label,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 9, fontWeight: FontWeight.w600)),
        ],
      ),
    );
  }

  Widget _buildFilterTab(int id, String label) {
    final bool isSelected = _selectedFilter == id;

    return InkWell(
      onTap: () => setState(() => _selectedFilter = id),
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
            child: Text(label,
                style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color:
                        isSelected ? Colors.white : const Color(0xFF64748B)))),
      ),
    );
  }

  Widget _buildCampaignCard(
      BuildContext context,
      String title,
      String platform1,
      String platform2,
      String spent,
      String leads,
      String cpl) {
    return InkWell(
      onTap: () => context.push('/marketing/ad-performance'),
      child: Container(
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
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(title,
                          style: const TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF0F172A))),
                      const SizedBox(height: 4),
                      Row(children: [
                        Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                                color: const Color(0xFFEFF6FF),
                                borderRadius: BorderRadius.circular(4)),
                            child: Text(platform1,
                                style: const TextStyle(
                                    fontSize: 9, color: Color(0xFF0D6EFD)))),
                        const SizedBox(width: 4),
                        Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                                color: const Color(0xFFF1F5F9),
                                borderRadius: BorderRadius.circular(4)),
                            child: Text(platform2,
                                style: const TextStyle(
                                    fontSize: 9, color: Color(0xFF64748B))))
                      ]),
                    ],
                  ),
                ),
                Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                        color: const Color(0xFFDCFCE7),
                        borderRadius: BorderRadius.circular(10)),
                    child: const Text('● Active',
                        style: TextStyle(
                            fontSize: 9,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF16A34A)))),
              ],
            ),
            const Divider(height: 20),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  const Text('Budget Spent',
                      style: TextStyle(fontSize: 9, color: Color(0xFF64748B))),
                  Text(spent,
                      style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0F172A)))
                ]),
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  const Text('Leads',
                      style: TextStyle(fontSize: 9, color: Color(0xFF64748B))),
                  Text(leads,
                      style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD)))
                ]),
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  const Text('CPL',
                      style: TextStyle(fontSize: 9, color: Color(0xFF64748B))),
                  Text(cpl,
                      style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0F172A)))
                ]),
                const Icon(Icons.chevron_right_rounded,
                    color: Color(0xFF94A3B8)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

// ==============================================================================
// SCREEN 088 (Set 20 - Image 2): Meta Ad Leads List Screen
// ==============================================================================
class MetaAdLeadsListScreen extends StatefulWidget {
  const MetaAdLeadsListScreen({super.key});

  @override
  State<MetaAdLeadsListScreen> createState() => _MetaAdLeadsListScreenState();
}

class _MetaAdLeadsListScreenState extends State<MetaAdLeadsListScreen> {
  int _selectedPlatform = 0; // 0: All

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
        title: const Text('Meta Ad Leads',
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
            child: const Text('84',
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
              // Auto-sync Header Banner
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('52 new leads',
                      style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF0D6EFD))),
                  Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(20)),
                      child: const Row(children: [
                        Icon(Icons.refresh_rounded,
                            color: Color(0xFF0D6EFD), size: 12),
                        SizedBox(width: 4),
                        Text('Auto-syncing every 5 mins',
                            style: TextStyle(
                                fontSize: 9,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0D6EFD)))
                      ])),
                ],
              ),
              const SizedBox(height: 14),

              // Filter Chips
              Row(
                children: [
                  Expanded(child: _buildChip(0, 'All')),
                  const SizedBox(width: 6),
                  Expanded(child: _buildChip(1, 'Facebook')),
                  const SizedBox(width: 6),
                  Expanded(child: _buildChip(2, 'Instagram')),
                  const SizedBox(width: 6),
                  Expanded(child: _buildChip(3, 'Unassigned')),
                ],
              ),
              const SizedBox(height: 14),

              // Search Bar
              TextField(
                decoration: InputDecoration(
                  hintText: 'Search leads by name or phone',
                  prefixIcon: const Icon(Icons.search_rounded,
                      color: Color(0xFF64748B)),
                  filled: true,
                  fillColor: Colors.white,
                  border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
                ),
              ),
              const SizedBox(height: 16),

              // Lead Cards List
              _buildLeadTile(
                  context,
                  'Rohan Mehta',
                  '+91 98765 43210',
                  'Summer Sale 2024',
                  '10m ago',
                  'Hot',
                  const Color(0xFFDC2626)),
              const SizedBox(height: 10),
              _buildLeadTile(
                  context,
                  'Priya Shah',
                  '+91 87654 32109',
                  'Monsoon Bonanza',
                  '25m ago',
                  'Warm',
                  const Color(0xFFEA580C)),
              const SizedBox(height: 10),
              _buildLeadTile(context, 'Amit Verma', '+91 76543 21098',
                  'Lead Gen June', '40m ago', 'Cold', const Color(0xFF0D6EFD)),
              const SizedBox(height: 10),
              _buildLeadTile(
                  context,
                  'Neha Kulkarni',
                  '+91 99876 54321',
                  'Summer Sale 2024',
                  '55m ago',
                  'Hot',
                  const Color(0xFFDC2626)),
              const SizedBox(height: 30),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildChip(int id, String label) {
    final bool isSelected = _selectedPlatform == id;

    return InkWell(
      onTap: () => setState(() => _selectedPlatform = id),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFF0D6EFD) : Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : const Color(0xFFE2E8F0)),
        ),
        child: Center(
            child: Text(label,
                style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color:
                        isSelected ? Colors.white : const Color(0xFF64748B)))),
      ),
    );
  }

  Widget _buildLeadTile(BuildContext context, String name, String phone,
      String campaign, String time, String score, Color scoreColor) {
    return InkWell(
      onTap: () => context.push('/marketing/ad-lead-detail'),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0))),
        child: Row(
          children: [
            CircleAvatar(
                radius: 20,
                backgroundColor: const Color(0xFFDBEAFE),
                child: Text(name.substring(0, 1),
                    style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0D6EFD)))),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(children: [
                    Text(name,
                        style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A))),
                    const Spacer(),
                    Text(time,
                        style: const TextStyle(
                            fontSize: 9, color: Color(0xFF64748B)))
                  ]),
                  const SizedBox(height: 2),
                  Text(phone,
                      style: const TextStyle(
                          fontSize: 11, color: Color(0xFF0D6EFD))),
                  Text('Campaign: $campaign',
                      style: const TextStyle(
                          fontSize: 9, color: Color(0xFF64748B))),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Column(
              children: [
                Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                        color: scoreColor.withOpacity(0.1),
                        borderRadius: BorderRadius.circular(4)),
                    child: Text(score,
                        style: TextStyle(
                            fontSize: 9,
                            fontWeight: FontWeight.bold,
                            color: scoreColor))),
                const SizedBox(height: 6),
                ElevatedButton(
                    onPressed: () {},
                    style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0D6EFD),
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 4),
                        minimumSize: Size.zero),
                    child: const Text('Assign',
                        style: TextStyle(fontSize: 9, color: Colors.white))),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
