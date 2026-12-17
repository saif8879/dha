import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/widgets/dhanode_stepper.dart';
import '../../data/auth_repository.dart';
import '../providers/registration_provider.dart';

Widget _buildDropdown({
  required String value,
  required List<String> items,
  required ValueChanged<String?> onChanged,
  String? hint,
}) {
  return Container(
    height: 54,
    padding: const EdgeInsets.symmetric(horizontal: 16),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: const Color(0xFFE2E8F0)),
    ),
    child: DropdownButtonHideUnderline(
      child: DropdownButton<String>(
        value: value.isEmpty ? null : value,
        hint: Text(
          hint ?? 'Select',
          style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 15),
        ),
        isExpanded: true,
        dropdownColor: Colors.white,
        icon: const Icon(Icons.keyboard_arrow_down_rounded,
            color: Color(0xFF64748B)),
        items: items
            .map((item) => DropdownMenuItem(
                  value: item,
                  child: Text(
                    item,
                    style: const TextStyle(
                      fontSize: 15,
                      color: Color(0xFF0A1435),
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ))
            .toList(),
        onChanged: onChanged,
      ),
    ),
  );
}

// ─────────────────────────────────────────────────────────
// SCREEN 2 of 4: Tell Us About Your Business
// ─────────────────────────────────────────────────────────
class OrganizationDetailsScreen extends ConsumerStatefulWidget {
  const OrganizationDetailsScreen({super.key});

  @override
  ConsumerState<OrganizationDetailsScreen> createState() =>
      _OrganizationDetailsScreenState();
}

class _OrganizationDetailsScreenState
    extends ConsumerState<OrganizationDetailsScreen> {
  final _orgController = TextEditingController();
  final _customIndustryController = TextEditingController();
  String _selectedIndustry = '';
  String _selectedTeamSize = '2–10';
  String _selectedRole = '';
  List<String> _industries = const ['Other'];
  bool _loadingIndustries = true;

  final List<String> _teamSizes = [
    'Just me',
    '2–10',
    '11–50',
    '51–200',
    '200+',
  ];

  final List<String> _roles = [
    'Owner / Founder',
    'Sales Manager',
    'Marketing Manager',
    'Operations Manager',
    'IT Manager',
    'Other',
  ];



  @override
  void initState() {
    super.initState();
    final saved = ref.read(registrationProvider);
    _orgController.text = saved.businessName ?? '';
    _selectedTeamSize = saved.teamSize ?? _selectedTeamSize;
    _selectedIndustry = saved.industry ?? '';
    _selectedRole = saved.role ?? '';
    Future.microtask(_loadIndustries);
  }

  Future<void> _loadIndustries() async {
    try {
      final response = await AuthRepository().getBootstrap();
      final values =
          (response.data?['business_categories'] as List? ?? const [])
              .whereType<Map>()
              .map((item) => (item['name'] ?? '').toString().trim())
              .where((name) => name.isNotEmpty)
              .where((name) => name.toLowerCase() != 'other')
              .toList();
      if (!mounted) return;
      setState(() {
        _industries = [...values, 'Other'];
        if (_selectedIndustry.isNotEmpty &&
            !_industries.contains(_selectedIndustry)) {
          _customIndustryController.text = _selectedIndustry;
          _selectedIndustry = 'Other';
        }
        _loadingIndustries = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadingIndustries = false);
    }
  }

  @override
  void dispose() {
    _customIndustryController.dispose();
    _orgController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_orgController.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Please enter your organization name.'),
          backgroundColor: Color(0xFF1E293B),
        ),
      );
      return;
    }
    final industry = _selectedIndustry == 'Other'
        ? _customIndustryController.text.trim()
        : _selectedIndustry;
    if (industry.isEmpty || _selectedRole.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('Please select your industry and role in company.'),
        backgroundColor: Color(0xFF1E293B),
      ));
      return;
    }
    final notifier = ref.read(registrationProvider.notifier);
    final organizationSaved = await notifier.saveOrganization(
      businessName: _orgController.text.trim(),
      industry: industry,
      teamSize: _selectedTeamSize,
    );
    if (!organizationSaved) return;
    final roleSaved = await notifier.saveRole(_selectedRole);
    if (roleSaved && mounted) {
      context.push('/onboarding/customer-sources');
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(registrationProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: SafeArea(
        child: SingleChildScrollView(
          physics: const BouncingScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 12.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Top Header: Back button + Dhanode Logo + Tagline
              DhanodeAuthHeader(
                onBack: () => context.pop(),
                showBackButton: true,
                logoSize: 52,
              ),

              const SizedBox(height: 16),

              // Step indicator
              const Center(
                child: Text(
                  'Step 2 of 4',
                  style: TextStyle(
                    color: Color(0xFF0066FF),
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
              ),
              const SizedBox(height: 6),

              // Title
              const Center(
                child: Text(
                  'Tell Us About Your Business',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 27,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF0A1435),
                    letterSpacing: -0.6,
                  ),
                ),
              ),

              const SizedBox(height: 18),

              // Connected Circular Stepper
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 16),
                child: DhanodeStepper(
                  currentStep: 2,
                  totalSteps: 4,
                ),
              ),

              const SizedBox(height: 28),

              // Organization Name
              const Text(
                'Organization Name',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0A1435),
                ),
              ),
              const SizedBox(height: 8),
              Container(
                height: 54,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: TextFormField(
                  controller: _orgController,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w500,
                    color: Color(0xFF0A1435),
                  ),
                  decoration: const InputDecoration(
                    hintText: 'Enter your organization name',
                    hintStyle: TextStyle(
                      color: Color(0xFF94A3B8),
                      fontSize: 15,
                    ),
                    border: InputBorder.none,
                    contentPadding:
                        EdgeInsets.symmetric(horizontal: 16, vertical: 16),
                  ),
                ),
              ),

              const SizedBox(height: 20),



              // Industry
              const Text(
                'Industry',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0A1435),
                ),
              ),
              const SizedBox(height: 8),
              _buildDropdown(
                value: _selectedIndustry,
                hint: _loadingIndustries
                    ? 'Loading industries...'
                    : 'Select industry',
                items: _industries,
                onChanged: _loadingIndustries
                    ? (_) {}
                    : (value) =>
                        setState(() => _selectedIndustry = value ?? ''),
              ),
              if (_selectedIndustry == 'Other') ...[
                const SizedBox(height: 10),
                TextFormField(
                  controller: _customIndustryController,
                  decoration: InputDecoration(
                    hintText: 'Enter your industry',
                    filled: true,
                    fillColor: Colors.white,
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                    ),
                  ),
                ),
              ],

              const SizedBox(height: 20),

              // Team Size
              const Text(
                'Team Size',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0A1435),
                ),
              ),
              const SizedBox(height: 10),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                physics: const BouncingScrollPhysics(),
                child: Row(
                  children: _teamSizes.map((size) {
                    final isSelected = _selectedTeamSize == size;
                    return Padding(
                      padding: const EdgeInsets.only(right: 8.0),
                      child: GestureDetector(
                        onTap: () =>
                            setState(() => _selectedTeamSize = size),
                        child: AnimatedContainer(
                          duration: const Duration(milliseconds: 200),
                          padding: const EdgeInsets.symmetric(
                              horizontal: 18, vertical: 12),
                          decoration: BoxDecoration(
                            color: isSelected
                                ? const Color(0xFFEFF6FF)
                                : Colors.white,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: isSelected
                                  ? const Color(0xFF0066FF)
                                  : const Color(0xFFE2E8F0),
                              width: isSelected ? 1.5 : 1.0,
                            ),
                          ),
                          child: Text(
                            size,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: isSelected
                                  ? FontWeight.w700
                                  : FontWeight.w500,
                              color: isSelected
                                  ? const Color(0xFF0066FF)
                                  : const Color(0xFF334155),
                            ),
                          ),
                        ),
                      ),
                    );
                  }).toList(),
                ),
              ),

              const SizedBox(height: 20),

              // Role in Company
              const Text(
                'Role in Company',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0A1435),
                ),
              ),
              const SizedBox(height: 8),
              _buildDropdown(
                value: _selectedRole,
                hint: 'Select your role',
                items: _roles,
                onChanged: (v) =>
                    setState(() => _selectedRole = v ?? ''),
              ),

              const SizedBox(height: 32),

              // Continue button (with right arrow icon)
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton(
                  onPressed: state.isLoading ? null : _submit,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0066FF),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                    elevation: 0,
                    shadowColor:
                        const Color(0xFF0066FF).withValues(alpha: 0.35),
                  ),
                  child: state.isLoading
                      ? const SizedBox(
                          width: 22,
                          height: 22,
                          child: CircularProgressIndicator(
                              color: Colors.white, strokeWidth: 2.2),
                        )
                      : const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              'Continue',
                              style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w700),
                            ),
                            SizedBox(width: 8),
                            Icon(Icons.arrow_forward_rounded, size: 20),
                          ],
                        ),
                ),
              ),
              const SizedBox(height: 24),
            ],
          ),
        ),
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────
// SCREEN 3 of 4: Help Us Understand Your Business
// ─────────────────────────────────────────────────────────
class CustomerSourcesScreen extends ConsumerStatefulWidget {
  const CustomerSourcesScreen({super.key});

  @override
  ConsumerState<CustomerSourcesScreen> createState() =>
      _CustomerSourcesScreenState();
}

class _CustomerSourcesScreenState
    extends ConsumerState<CustomerSourcesScreen> {
  final Set<String> _selectedSources = {};
  final Set<String> _selectedTools = {};
  String _discoverySource = '';

  @override
  void initState() {
    super.initState();
    final saved = ref.read(registrationProvider);
    _selectedSources.addAll(saved.customerSources);
    _selectedTools.addAll(saved.aiTools);
    _discoverySource = saved.discoverySource ?? '';
  }

  final List<Map<String, dynamic>> _sources = [
    {'name': 'Email', 'icon': Icons.mail_outline_rounded},
    {'name': 'WhatsApp', 'icon': Icons.chat_rounded},
    {'name': 'Facebook', 'icon': Icons.facebook_rounded},
    {'name': 'Instagram', 'icon': Icons.camera_alt_outlined},
    {'name': 'Excel', 'icon': Icons.table_chart_outlined},
    {'name': 'Online', 'icon': Icons.language_rounded},
    {'name': 'Offline', 'icon': Icons.store_mall_directory_outlined},
    {'name': 'Others', 'icon': Icons.more_horiz_rounded},
  ];

  final List<Map<String, dynamic>> _tools = [
    {
      'name': 'Lead Management',
      'desc': 'Capture, organize, and manage leads efficiently',
      'icon': Icons.person_outline_rounded,
    },
    {
      'name': 'WhatsApp Automation',
      'desc': 'Automate WhatsApp messaging and workflows',
      'icon': Icons.chat_rounded,
    },
    {
      'name': 'AI Customer Agent',
      'desc': 'AI-powered agent for customer support and engagement',
      'icon': Icons.smart_toy_outlined,
    },
    {
      'name': 'Campaign Manager',
      'desc': 'Create and send bulk WhatsApp campaigns',
      'icon': Icons.campaign_outlined,
    },
    {
      'name': 'Analytics & Reports',
      'desc': 'Track performance with detailed analytics',
      'icon': Icons.bar_chart_rounded,
    },
  ];

  final List<String> _discoverySources = [
    'Google Search',
    'Social Media',
    'Friend / Colleague',
    'WhatsApp',
    'Advertisement',
    'Blog / Article',
    'Other',
  ];

  Future<void> _submit() async {
    final missing = <String>[
      if (_selectedSources.isEmpty) 'at least one customer source',
      if (_selectedTools.isEmpty) 'at least one AI tool',
      if (_discoverySource.trim().isEmpty) 'how you heard about Dhanode',
    ];
    if (missing.isNotEmpty) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Please select ${missing.join(', ')}.'),
          backgroundColor: const Color(0xFF1E293B),
        ),
      );
      return;
    }

    final notifier = ref.read(registrationProvider.notifier);
    final sourcesSaved =
        await notifier.saveCustomerSources(_selectedSources.toList());
    if (!sourcesSaved) return _showRegistrationError();

    final toolsSaved =
        await notifier.saveTools(_selectedTools.toList());
    if (!toolsSaved) return _showRegistrationError();

    final discoverySaved =
        await notifier.saveDiscovery(_discoverySource);
    if (!discoverySaved) return _showRegistrationError();

    if (mounted) context.push('/onboarding/ai-tools');
  }

  void _showRegistrationError() {
    if (!mounted) return;
    final message = ref.read(registrationProvider).errorMessage ??
        'Registration could not be completed. Please try again.';
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: const Color(0xFFB91C1C),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(registrationProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: SafeArea(
        child: SingleChildScrollView(
          physics: const BouncingScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 12.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Top Header: Back button + Dhanode Logo
              DhanodeAuthHeader(
                onBack: () => context.pop(),
                showBackButton: true,
                logoSize: 52,
              ),

              const SizedBox(height: 16),

              // Step indicator
              const Center(
                child: Text(
                  'Step 3 of 4',
                  style: TextStyle(
                    color: Color(0xFF0066FF),
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
              ),
              const SizedBox(height: 6),

              // Title
              const Center(
                child: Text(
                  'Help Us Understand Your Business',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 26,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF0A1435),
                    letterSpacing: -0.6,
                  ),
                ),
              ),

              const SizedBox(height: 18),

              // Connected Circular Stepper
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 16),
                child: DhanodeStepper(
                  currentStep: 3,
                  totalSteps: 4,
                ),
              ),

              const SizedBox(height: 28),

              // 1. Customer Sources
              const Text(
                '1. Where do your customers come from?',
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0A1435),
                ),
              ),
              const SizedBox(height: 12),
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 2,
                childAspectRatio: 2.8,
                crossAxisSpacing: 10,
                mainAxisSpacing: 10,
                children: _sources.map((item) {
                  final name = item['name'] as String;
                  final icon = item['icon'] as IconData;
                  final isSelected = _selectedSources.contains(name);
                  return GestureDetector(
                    onTap: () => setState(() {
                      isSelected
                          ? _selectedSources.remove(name)
                          : _selectedSources.add(name);
                    }),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      decoration: BoxDecoration(
                        color: isSelected
                            ? const Color(0xFFEFF6FF)
                            : Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: isSelected
                              ? const Color(0xFF0066FF)
                              : const Color(0xFFE2E8F0),
                          width: isSelected ? 1.5 : 1.0,
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            icon,
                            size: 18,
                            color: isSelected
                                ? const Color(0xFF0066FF)
                                : const Color(0xFF64748B),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              name,
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: isSelected
                                    ? FontWeight.w700
                                    : FontWeight.w500,
                                color: isSelected
                                    ? const Color(0xFF0066FF)
                                    : const Color(0xFF334155),
                              ),
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          if (isSelected)
                            const Icon(
                              Icons.check_circle_rounded,
                              size: 16,
                              color: Color(0xFF0066FF),
                            ),
                        ],
                      ),
                    ),
                  );
                }).toList(),
              ),

              const SizedBox(height: 24),

              // 2. AI Tools
              const Text(
                '2. Which Dhanode AI tools do you use actively?',
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0A1435),
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'Select all that apply',
                style: TextStyle(fontSize: 13, color: Color(0xFF64748B)),
              ),
              const SizedBox(height: 12),
              ..._tools.map((tool) {
                final name = tool['name'] as String;
                final desc = tool['desc'] as String;
                final icon = tool['icon'] as IconData;
                final isSelected = _selectedTools.contains(name);
                return Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: GestureDetector(
                    onTap: () => setState(() {
                      isSelected
                          ? _selectedTools.remove(name)
                          : _selectedTools.add(name);
                    }),
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: isSelected
                              ? const Color(0xFF0066FF)
                              : const Color(0xFFE2E8F0),
                          width: isSelected ? 1.5 : 1,
                        ),
                      ),
                      child: Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Icon(icon,
                                size: 20, color: const Color(0xFF0066FF)),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  name,
                                  style: const TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w700,
                                    color: Color(0xFF0A1435),
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  desc,
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: Color(0xFF64748B),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          Container(
                            width: 22,
                            height: 22,
                            decoration: BoxDecoration(
                              color: isSelected
                                  ? const Color(0xFF0066FF)
                                  : Colors.transparent,
                              borderRadius: BorderRadius.circular(6),
                              border: Border.all(
                                color: isSelected
                                    ? const Color(0xFF0066FF)
                                    : const Color(0xFFCBD5E1),
                                width: 1.5,
                              ),
                            ),
                            child: isSelected
                                ? const Icon(Icons.check_rounded,
                                    size: 15, color: Colors.white)
                                : null,
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              }),

              const SizedBox(height: 16),

              // 3. Discovery
              const Text(
                '3. Where did you hear about Dhanode?',
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0A1435),
                ),
              ),
              const SizedBox(height: 8),
              _buildDropdown(
                value: _discoverySource,
                hint: 'Select an option',
                items: _discoverySources,
                onChanged: (v) =>
                    setState(() => _discoverySource = v ?? ''),
              ),

              const SizedBox(height: 32),

              // Continue button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton(
                  onPressed: state.isLoading ? null : _submit,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0066FF),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                    elevation: 0,
                    shadowColor:
                        const Color(0xFF0066FF).withValues(alpha: 0.35),
                  ),
                  child: state.isLoading
                      ? const SizedBox(
                          width: 22,
                          height: 22,
                          child: CircularProgressIndicator(
                              color: Colors.white, strokeWidth: 2.2),
                        )
                      : const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              'Continue',
                              style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w700),
                            ),
                            SizedBox(width: 8),
                            Icon(Icons.arrow_forward_rounded, size: 20),
                          ],
                        ),
                ),
              ),
              const SizedBox(height: 24),
            ],
          ),
        ),
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────
// SCREEN 4 of 4: Review & Finish
// ─────────────────────────────────────────────────────────
class AiToolsScreen extends ConsumerStatefulWidget {
  const AiToolsScreen({super.key});

  @override
  ConsumerState<AiToolsScreen> createState() => _AiToolsScreenState();
}

class _AiToolsScreenState extends ConsumerState<AiToolsScreen> {
  bool _agreedToTerms = false; // The person must tick it: 18 or older, and the Terms and Privacy Policy.

  Future<void> _submit() async {
    if (ref.read(authProvider).isAuthenticated) {
      if (mounted) context.go('/onboarding/success');
      return;
    }

    final completed =
        await ref.read(registrationProvider.notifier).completeRegistration();
    if (completed && mounted) {
      context.go('/onboarding/success');
    } else if (mounted) {
      final message = ref.read(registrationProvider).errorMessage ??
          'Workspace could not be created. Please try again.';
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: const Color(0xFFB91C1C),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final regState = ref.watch(registrationProvider);

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: SafeArea(
        child: SingleChildScrollView(
          physics: const BouncingScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 12.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              // Top Header: Back button + Dhanode Logo
              DhanodeAuthHeader(
                onBack: () => context.pop(),
                showBackButton: true,
                logoSize: 52,
              ),

              const SizedBox(height: 16),

              // Step indicator
              const Text(
                'Step 4 of 4',
                style: TextStyle(
                  color: Color(0xFF0066FF),
                  fontWeight: FontWeight.w700,
                  fontSize: 14,
                ),
              ),
              const SizedBox(height: 6),

              // Title & Subtitle
              const Text(
                'Review & Finish',
                style: TextStyle(
                  fontSize: 27,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF0A1435),
                  letterSpacing: -0.6,
                ),
              ),
              const SizedBox(height: 6),
              const Text(
                'Review your information before creating\nyour workspace.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 14, color: Color(0xFF64748B)),
              ),

              const SizedBox(height: 18),

              // Connected Circular Stepper
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 16),
                child: DhanodeStepper(
                  currentStep: 4,
                  totalSteps: 4,
                ),
              ),

              const SizedBox(height: 24),

              // Card 1: Account Details
              _reviewCard(
                icon: Icons.person_outline_rounded,
                title: 'Account Details',
                onEdit: () => context.go('/register?edit=review'),
                rows: [
                  _reviewRow('Full Name', regState.name ?? '—'),
                  _reviewRow('Email Address', regState.email ?? '—'),
                  _reviewRow('Phone Number', regState.mobile ?? '—'),
                ],
              ),

              const SizedBox(height: 14),

              // Card 2: Business Details
              _reviewCard(
                icon: Icons.apartment_rounded,
                title: 'Business Details',
                onEdit: () => context.go('/onboarding/organization'),
                rows: [
                  _reviewRow('Business Name', regState.businessName ?? '—'),
                  _reviewRow('Industry', regState.industry ?? '—'),
                  _reviewRow('Business Size', regState.teamSize ?? '—'),
                ],
              ),

              const SizedBox(height: 14),

              // Card 3: Customer Sources
              _reviewCard(
                icon: Icons.people_outline_rounded,
                title: 'Customer Sources',
                onEdit: () => context.go('/onboarding/customer-sources'),
                rows: (regState.customerSources.isNotEmpty
                        ? regState.customerSources
                        : ['No sources selected'])
                    .map((s) => _reviewCheckRow(s))
                    .toList(),
              ),

              const SizedBox(height: 14),

              // Card 4: Active Tools
              _reviewCard(
                icon: Icons.apps_rounded,
                title: 'Active Tools',
                onEdit: () => context.go('/onboarding/customer-sources'),
                rows: (regState.aiTools.isNotEmpty
                        ? regState.aiTools
                        : ['No tools selected'])
                    .map((s) => _reviewCheckRow(s))
                    .toList(),
              ),

              const SizedBox(height: 20),

              // Terms checkbox
              Row(
                children: [
                  SizedBox(
                    width: 24,
                    height: 24,
                    child: Checkbox(
                      value: _agreedToTerms,
                      activeColor: const Color(0xFF0066FF),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(5)),
                      onChanged: (v) =>
                          setState(() => _agreedToTerms = v ?? false),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text.rich(
                      TextSpan(
                        text: 'I am 18 or older and I agree to the ',
                        style: const TextStyle(
                            fontSize: 13, color: Color(0xFF475569)),
                        children: const [
                          TextSpan(
                            text: 'Terms of Service',
                            style: TextStyle(
                                color: Color(0xFF0066FF),
                                fontWeight: FontWeight.w700),
                          ),
                          TextSpan(text: ' and '),
                          TextSpan(
                            text: 'Privacy Policy',
                            style: TextStyle(
                                color: Color(0xFF0066FF),
                                fontWeight: FontWeight.w700),
                          ),
                          TextSpan(text: '.'),
                        ],
                      ),
                    ),
                  ),
                ],
              ),

              const SizedBox(height: 20),

              // Create Workspace button
              SizedBox(
                width: double.infinity,
                height: 54,
                child: ElevatedButton(
                  onPressed:
                      regState.isLoading || !_agreedToTerms ? null : _submit,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0066FF),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                    elevation: 0,
                    shadowColor:
                        const Color(0xFF0066FF).withValues(alpha: 0.35),
                  ),
                  child: regState.isLoading
                      ? const SizedBox(
                          width: 22,
                          height: 22,
                          child: CircularProgressIndicator(
                              color: Colors.white, strokeWidth: 2.2),
                        )
                      : const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              'Create Workspace',
                              style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w700),
                            ),
                            SizedBox(width: 8),
                            Icon(Icons.arrow_forward_rounded, size: 20),
                          ],
                        ),
                ),
              ),
              const SizedBox(height: 24),
            ],
          ),
        ),
      ),
    );
  }

  Widget _reviewCard({
    required IconData icon,
    required String title,
    required VoidCallback onEdit,
    required List<Widget> rows,
  }) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, size: 20, color: const Color(0xFF0066FF)),
              ),
              const SizedBox(width: 12),
              Text(
                title,
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0A1435),
                ),
              ),
              const Spacer(),
              GestureDetector(
                onTap: onEdit,
                child: Row(
                  children: const [
                    Text(
                      'Edit',
                      style: TextStyle(
                        color: Color(0xFF0066FF),
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    SizedBox(width: 4),
                    Icon(Icons.edit_outlined,
                        size: 14, color: Color(0xFF0066FF)),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          ...rows,
        ],
      ),
    );
  }

  Widget _reviewRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label,
              style: const TextStyle(fontSize: 13, color: Color(0xFF64748B))),
          Text(value,
              style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: Color(0xFF0A1435))),
        ],
      ),
    );
  }

  Widget _reviewCheckRow(String label) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: Color(0xFF334155),
              )),
          const Icon(Icons.check_rounded, size: 18, color: Color(0xFF0066FF)),
        ],
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────
// Router compatibility redirects
// ─────────────────────────────────────────────────────────
class DiscoveryScreen extends StatelessWidget {
  const DiscoveryScreen({super.key});

  @override
  Widget build(BuildContext context) {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.go('/onboarding/customer-sources');
    });
    return const Scaffold(
      body: Center(child: CircularProgressIndicator()),
    );
  }
}

class RoleSelectionScreen extends StatelessWidget {
  const RoleSelectionScreen({super.key});

  @override
  Widget build(BuildContext context) {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.go('/onboarding/organization');
    });
    return const Scaffold(
      body: Center(child: CircularProgressIndicator()),
    );
  }
}

// ─────────────────────────────────────────────────────────
// WORKSPACE READY SCREEN
// ─────────────────────────────────────────────────────────
class RegistrationSuccessScreen extends StatelessWidget {
  const RegistrationSuccessScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: SafeArea(
        child: Stack(
          children: [
            ...List.generate(20, (i) => _buildConfetti(i)),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 24.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  const SizedBox(height: 32),
                  const DhanodeLogoWidget(
                    size: 54,
                    showTagline: true,
                  ),
                  const SizedBox(height: 36),

                  // Checkmark circle
                  Container(
                    width: 120,
                    height: 120,
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFF0066FF), Color(0xFF1D4ED8)],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      shape: BoxShape.circle,
                      boxShadow: [
                        BoxShadow(
                          color: const Color(0xFF0066FF).withValues(alpha: 0.4),
                          blurRadius: 24,
                          offset: const Offset(0, 8),
                        ),
                      ],
                    ),
                    child: const Icon(Icons.check_rounded,
                        color: Colors.white, size: 60),
                  ),

                  const SizedBox(height: 32),

                  const Text(
                    'Your Workspace\nIs Ready!',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 30,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF0A1435),
                      letterSpacing: -0.6,
                      height: 1.2,
                    ),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Everything is set up and ready for you.\nLet\'s get you started.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 15, color: Color(0xFF64748B)),
                  ),

                  const SizedBox(height: 36),

                  // Go to Dashboard button
                  SizedBox(
                    width: double.infinity,
                    height: 54,
                    child: ElevatedButton.icon(
                      onPressed: () => context.go('/dashboard'),
                      icon: const Icon(Icons.rocket_launch_rounded, size: 18),
                      label: const Text(
                        'Go to Dashboard',
                        style: TextStyle(
                            fontSize: 16, fontWeight: FontWeight.w700),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0066FF),
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
                        elevation: 0,
                      ),
                    ),
                  ),

                  const SizedBox(height: 12),

                  // Book Group Training
                  SizedBox(
                    width: double.infinity,
                    height: 54,
                    child: OutlinedButton.icon(
                      onPressed: () => context.push('/more/book-training'),
                      icon: const Icon(Icons.calendar_today_outlined, size: 18),
                      label: const Text(
                        'Book Group Training',
                        style: TextStyle(
                            fontSize: 16, fontWeight: FontWeight.w700),
                      ),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF0066FF),
                        side: const BorderSide(
                            color: Color(0xFF0066FF), width: 1.5),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                        ),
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

  Widget _buildConfetti(int index) {
    const colors = [
      Color(0xFF0066FF),
      Color(0xFF3B82F6),
      Color(0xFF60A5FA),
      Color(0xFF93C5FD),
    ];

    const lefts = [
      18.0, 56.0, 318.0, 345.0, 18.0, 292.0, 243.0, 131.0, 180.0, 270.0,
      30.0, 337.0, 75.0, 206.0, 300.0, 112.0, 168.0, 356.0, 7.0, 225.0
    ];
    const tops = [
      48.0, 24.0, 36.0, 72.0, 108.0, 48.0, 18.0, 30.0, 60.0, 96.0,
      180.0, 168.0, 72.0, 48.0, 132.0, 90.0, 12.0, 120.0, 150.0, 72.0
    ];
    const sizes = [6.0, 8.0, 10.0, 12.0, 14.0];

    final i = index % lefts.length;
    final size = sizes[index % sizes.length];

    return Positioned(
      left: lefts[i],
      top: tops[i],
      child: Transform.rotate(
        angle: index * 0.5,
        child: Container(
          width: size,
          height: size * 0.6,
          decoration: BoxDecoration(
            color: colors[index % colors.length].withValues(alpha: 0.7),
            borderRadius: BorderRadius.circular(2),
          ),
        ),
      ),
    );
  }
}
