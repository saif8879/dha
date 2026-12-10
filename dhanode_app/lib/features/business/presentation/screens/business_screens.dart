import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'dart:typed_data';
import '../../../../core/models/business_model.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../data/business_repository.dart';

// ==========================================================
// Screen 019: My Businesses (Set_4 Image 6)
// ==========================================================
class BusinessesListScreen extends ConsumerStatefulWidget {
  const BusinessesListScreen({super.key});

  @override
  ConsumerState<BusinessesListScreen> createState() =>
      _BusinessesListScreenState();
}

class _BusinessesListScreenState extends ConsumerState<BusinessesListScreen> {
  @override
  void initState() {
    super.initState();
    Future.microtask(() => ref.read(tenantProvider.notifier).fetchBusinesses());
  }

  String? _logo(String? path) {
    if (path == null || path.trim().isEmpty) return null;
    if (path.startsWith('http')) {
      final uri = Uri.tryParse(path);
      if (uri != null && (uri.host == 'localhost' || uri.host == '127.0.0.1')) {
        return 'https://replica.dhanode.com${uri.path}';
      }
      return path;
    }
    return 'https://replica.dhanode.com/storage/' +
        path.replaceFirst(RegExp(r'^/+'), '');
  }

  void _open(BusinessModel business) {
    ref.read(tenantProvider.notifier).selectBusiness(business);
    context.push('/business/edit/' + business.id, extra: business);
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(tenantProvider);
    final businesses = state.availableBusinesses;
    final canCreate =
        ref.watch(authProvider).user?.hasPermission('business.create') ?? false;

    return Scaffold(
      appBar: AppBar(
        title: const Text('My Businesses'),
        actions: [
          IconButton(
            onPressed: state.isLoading
                ? null
                : () => ref.read(tenantProvider.notifier).fetchBusinesses(),
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      floatingActionButton: canCreate
          ? FloatingActionButton.extended(
              onPressed: () async {
                await context.push('/business/new');
                if (mounted)
                  ref.read(tenantProvider.notifier).fetchBusinesses();
              },
              icon: const Icon(Icons.add_business),
              label: const Text('Add Business'),
            )
          : null,
      body: RefreshIndicator(
        onRefresh: () => ref.read(tenantProvider.notifier).fetchBusinesses(),
        child: state.isLoading && businesses.isEmpty
            ? const Center(child: CircularProgressIndicator())
            : businesses.isEmpty
                ? ListView(
                    padding: const EdgeInsets.all(24),
                    children: [
                      SizedBox(
                          height: MediaQuery.of(context).size.height * .16),
                      Icon(
                        state.error == null
                            ? Icons.add_business_outlined
                            : Icons.cloud_off_outlined,
                        size: 70,
                        color: state.error == null
                            ? const Color(0xFF94A3B8)
                            : Colors.redAccent,
                      ),
                      const SizedBox(height: 16),
                      Text(
                        state.error == null
                            ? 'No business added yet'
                            : 'Businesses could not be loaded',
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                            fontSize: 20, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        state.error ??
                            'Create your first business workspace. Sample businesses and branches are no longer shown.',
                        textAlign: TextAlign.center,
                        style: const TextStyle(color: Color(0xFF64748B)),
                      ),
                      const SizedBox(height: 20),
                      Center(
                        child: ElevatedButton.icon(
                          onPressed: state.error == null
                              ? () => context.push('/business/new')
                              : () => ref
                                  .read(tenantProvider.notifier)
                                  .fetchBusinesses(),
                          icon: Icon(
                              state.error == null ? Icons.add : Icons.refresh),
                          label: Text(state.error == null
                              ? 'Add Business'
                              : 'Try Again'),
                        ),
                      ),
                    ],
                  )
                : ListView(
                    padding: const EdgeInsets.fromLTRB(16, 14, 16, 96),
                    children: [
                      Text(
                        businesses.length.toString() +
                            (businesses.length == 1
                                ? ' Business'
                                : ' Businesses'),
                        style: const TextStyle(
                            fontSize: 14, fontWeight: FontWeight.w700),
                      ),
                      const SizedBox(height: 12),
                      ...businesses.map((business) {
                        final selected =
                            state.activeBusiness?.id == business.id;
                        final logo = _logo(business.logoUrl);
                        final progress =
                            (business.profileCompletionPercentage ?? 0)
                                .clamp(0, 100)
                                .toDouble();

                        return Card(
                          margin: const EdgeInsets.only(bottom: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(16),
                            side: BorderSide(
                              color: selected
                                  ? const Color(0xFF0D6EFD)
                                  : const Color(0xFFE2E8F0),
                              width: selected ? 1.5 : 1,
                            ),
                          ),
                          child: InkWell(
                            onTap: () => _open(business),
                            borderRadius: BorderRadius.circular(16),
                            child: Padding(
                              padding: const EdgeInsets.all(16),
                              child: Column(
                                children: [
                                  Row(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Container(
                                        width: 58,
                                        height: 58,
                                        padding: const EdgeInsets.all(6),
                                        decoration: BoxDecoration(
                                          color: Colors.white,
                                          borderRadius:
                                              BorderRadius.circular(13),
                                          border: Border.all(
                                              color: const Color(0xFFE2E8F0)),
                                        ),
                                        child: logo == null
                                            ? const Icon(Icons.business,
                                                color: Color(0xFF0D6EFD),
                                                size: 30)
                                            : Image.network(
                                                logo,
                                                fit: BoxFit.contain,
                                                errorBuilder: (_, __, ___) =>
                                                    const Icon(Icons.business,
                                                        color:
                                                            Color(0xFF0D6EFD)),
                                              ),
                                      ),
                                      const SizedBox(width: 13),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Row(
                                              children: [
                                                Expanded(
                                                  child: Text(
                                                    business.name,
                                                    style: const TextStyle(
                                                        fontSize: 17,
                                                        fontWeight:
                                                            FontWeight.w800),
                                                  ),
                                                ),
                                                if (business.isDefault)
                                                  const _BusinessTag(
                                                      label: 'Default')
                                                else if (selected)
                                                  const _BusinessTag(
                                                      label: 'Selected'),
                                              ],
                                            ),
                                            const SizedBox(height: 4),
                                            Text(
                                              business.category ??
                                                  'Category not set',
                                              style: const TextStyle(
                                                  color: Color(0xFF0D6EFD),
                                                  fontWeight: FontWeight.w600),
                                            ),
                                            const SizedBox(height: 7),
                                            Text(
                                              [business.email, business.phone]
                                                  .whereType<String>()
                                                  .where((v) => v.isNotEmpty)
                                                  .join(' • '),
                                              style: const TextStyle(
                                                  color: Color(0xFF64748B),
                                                  fontSize: 12),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 14),
                                  Row(
                                    children: [
                                      const Icon(Icons.account_tree_outlined,
                                          size: 17),
                                      const SizedBox(width: 5),
                                      Text(business.branchCount.toString() +
                                          ' Branches'),
                                      const SizedBox(width: 16),
                                      const Icon(Icons.people_outline,
                                          size: 17),
                                      const SizedBox(width: 5),
                                      Text(business.employeeCount.toString() +
                                          ' Members'),
                                      const Spacer(),
                                      Text(
                                        business.status,
                                        style: const TextStyle(
                                            color: Color(0xFF059669),
                                            fontWeight: FontWeight.w700),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 13),
                                  Row(
                                    children: [
                                      const Text('Profile'),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: LinearProgressIndicator(
                                          value: progress / 100,
                                          minHeight: 7,
                                          borderRadius:
                                              BorderRadius.circular(8),
                                          backgroundColor:
                                              const Color(0xFFE2E8F0),
                                        ),
                                      ),
                                      const SizedBox(width: 8),
                                      Text(progress.round().toString() + '%'),
                                      const SizedBox(width: 6),
                                      const Icon(Icons.arrow_forward_ios,
                                          size: 12),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                          ),
                        );
                      }),
                    ],
                  ),
      ),
    );
  }
}

class _BusinessTag extends StatelessWidget {
  final String label;
  const _BusinessTag({required this.label});

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
        decoration: BoxDecoration(
          color: const Color(0xFFEFF6FF),
          borderRadius: BorderRadius.circular(20),
        ),
        child: Text(label,
            style: const TextStyle(
                color: Color(0xFF0D6EFD),
                fontSize: 11,
                fontWeight: FontWeight.w700)),
      );
}

// ==========================================================
// Screen 020: Add Business (Set_4 Image 7)
// ==========================================================
class AddBusinessScreen extends ConsumerStatefulWidget {
  const AddBusinessScreen({super.key});

  @override
  ConsumerState<AddBusinessScreen> createState() => _AddBusinessScreenState();
}

class _AddBusinessScreenState extends ConsumerState<AddBusinessScreen> {
  final _address = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  final _repo = BusinessRepository();
  final _name = TextEditingController();
  final _legalName = TextEditingController();
  final _description = TextEditingController();
  final _website = TextEditingController();
  final _email = TextEditingController();
  final _countryCode = TextEditingController(text: '+91');
  final _phone = TextEditingController();
  final _gst = TextEditingController();
  final _registration = TextEditingController();

  List<Map<String, dynamic>> _categories = [];
  String? _categoryPublicId;
  Uint8List? _logoBytes;
  String? _logoName;
  bool _loadingOptions = true;
  bool _saving = false;
  String? _optionsError;

  @override
  void initState() {
    super.initState();
    Future.microtask(_loadOptions);
  }

  @override
  void dispose() {
    for (final controller in [
      _name,
      _legalName,
      _address,
      _description,
      _website,
      _email,
      _countryCode,
      _phone,
      _gst,
      _registration,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _loadOptions() async {
    setState(() {
      _loadingOptions = true;
      _optionsError = null;
    });
    try {
      final response = await _repo.getBootstrapOptions();
      final data = response.data;
      if (!response.success || data == null) {
        throw Exception(response.message ?? 'Unable to load business options.');
      }
      final categories = (data['business_categories'] as List? ?? [])
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();

      if (!mounted) return;
      setState(() {
        _categories = categories;
        _categoryPublicId = categories.isEmpty
            ? null
            : categories.first['public_id']?.toString();
        _loadingOptions = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _loadingOptions = false;
        _optionsError = error.toString().replaceFirst('Exception: ', '');
      });
    }
  }

  Future<void> _pickLogo() async {
    final file = await ImagePicker().pickImage(
      source: ImageSource.gallery,
      imageQuality: 88,
      maxWidth: 1600,
      maxHeight: 1600,
    );
    if (file == null) return;
    final bytes = await file.readAsBytes();
    if (bytes.length > 5 * 1024 * 1024) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Logo must be smaller than 5 MB.')),
        );
      }
      return;
    }
    if (mounted) {
      setState(() {
        _logoBytes = bytes;
        _logoName = file.name;
      });
    }
  }

  String? _required(String? value) =>
      value == null || value.trim().isEmpty ? 'Required field' : null;

  String? _emailValidator(String? value) {
    final input = value?.trim() ?? '';
    if (input.isEmpty) return null;
    return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(input)
        ? null
        : 'Enter a valid email';
  }

  String? _websiteValidator(String? value) {
    final input = value?.trim() ?? '';
    if (input.isEmpty) return null;
    final normalized =
        RegExp(r'^https?://', caseSensitive: false).hasMatch(input)
            ? input
            : 'https://$input';
    final uri = Uri.tryParse(normalized);
    return uri != null && uri.host.contains('.')
        ? null
        : 'Enter a valid domain, for example dhanode.com';
  }

  String? _phoneValidator(String? value) {
    final input = value?.trim() ?? '';
    if (input.isEmpty) return null;
    return RegExp(r'^[0-9]{8,15}$').hasMatch(input)
        ? null
        : 'Use 8 to 15 digits';
  }

  String? _optional(String value) {
    final result = value.trim();
    return result.isEmpty ? null : result;
  }

  Future<void> _create() async {
    FocusScope.of(context).unfocus();
    if (!_formKey.currentState!.validate()) return;
    if (_categoryPublicId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Select a category.')),
      );
      return;
    }

    setState(() => _saving = true);
    try {
      final response = await _repo.createBusiness(
        address: _optional(_address.text),
        name: _name.text.trim(),
        categoryPublicId: _categoryPublicId!,
        legalName: _optional(_legalName.text),
        description: _optional(_description.text),
        website: _optional(_website.text),
        email: _optional(_email.text),
        phoneCountryCode: _optional(_countryCode.text),
        phone: _optional(_phone.text),
        gstNumber: _optional(_gst.text)?.toUpperCase(),
        registrationNumber: _optional(_registration.text),
      );
      final business = response.data;
      if (!response.success || business == null || business.id.isEmpty) {
        throw Exception(response.message ?? 'Business could not be created.');
      }

      String message = response.message ?? 'Business created successfully.';
      if (_logoBytes != null && _logoName != null) {
        try {
          await _repo.uploadBusinessLogo(
            businessId: business.id,
            bytes: _logoBytes!,
            fileName: _logoName!,
          );
        } catch (_) {
          message =
              'Business created, but logo upload failed. You can retry later.';
        }
      }

      await ref.read(tenantProvider.notifier).selectBusiness(business);
      try {
        await ref.read(tenantProvider.notifier).fetchBusinesses();
      } catch (_) {
        // Creation succeeded; refresh failure must not turn success into an error.
      }
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: const Color(0xFF059669),
        ),
      );
      context.pop();
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
          backgroundColor: Colors.red,
        ),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  InputDecoration _input(String label, IconData icon, {String? hint}) =>
      InputDecoration(
        labelText: label,
        hintText: hint,
        prefixIcon: Icon(icon),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
      );

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Add Business')),
      body: _loadingOptions
          ? const Center(child: CircularProgressIndicator())
          : _optionsError != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_optionsError!, textAlign: TextAlign.center),
                        const SizedBox(height: 16),
                        OutlinedButton.icon(
                          onPressed: _loadOptions,
                          icon: const Icon(Icons.refresh),
                          label: const Text('Try Again'),
                        ),
                      ],
                    ),
                  ),
                )
              : Form(
                  key: _formKey,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 20, 16, 32),
                    children: [
                      Center(
                        child: InkWell(
                          onTap: _saving ? null : _pickLogo,
                          borderRadius: BorderRadius.circular(18),
                          child: Stack(
                            children: [
                              Container(
                                width: 104,
                                height: 104,
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(18),
                                  border: Border.all(
                                      color: const Color(0xFF93C5FD),
                                      width: 1.5),
                                ),
                                child: _logoBytes == null
                                    ? const Icon(
                                        Icons.add_photo_alternate_outlined,
                                        size: 46,
                                        color: Color(0xFF0D6EFD))
                                    : ClipRRect(
                                        borderRadius: BorderRadius.circular(12),
                                        child: Image.memory(_logoBytes!,
                                            fit: BoxFit.contain),
                                      ),
                              ),
                              Positioned(
                                right: 0,
                                bottom: 0,
                                child: CircleAvatar(
                                  radius: 17,
                                  backgroundColor: const Color(0xFF0D6EFD),
                                  child: const Icon(
                                      Icons.photo_library_outlined,
                                      color: Colors.white,
                                      size: 18),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 8),
                      const Text(
                        'Tap to select business logo from gallery (optional)',
                        textAlign: TextAlign.center,
                        style:
                            TextStyle(color: Color(0xFF64748B), fontSize: 12),
                      ),
                      const SizedBox(height: 22),
                      TextFormField(
                        controller: _name,
                        decoration: _input('Brand Name *', Icons.business),
                        validator: _required,
                        textCapitalization: TextCapitalization.words,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _legalName,
                        decoration: _input('Legal Business Name',
                            Icons.account_balance_outlined),
                        textCapitalization: TextCapitalization.words,
                      ),
                      const SizedBox(height: 14),
                      DropdownButtonFormField<String>(
                        value: _categoryPublicId,
                        decoration:
                            _input('Category *', Icons.category_outlined),
                        items: _categories
                            .map((item) => DropdownMenuItem<String>(
                                  value: item['public_id']?.toString(),
                                  child: Text(item['name']?.toString() ?? ''),
                                ))
                            .toList(),
                        onChanged: _saving
                            ? null
                            : (value) =>
                                setState(() => _categoryPublicId = value),
                        validator: (value) =>
                            value == null ? 'Select a category' : null,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _description,
                        decoration: _input(
                            'Business Description', Icons.notes_outlined),
                        minLines: 3,
                        maxLines: 5,
                        maxLength: 2000,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _address,
                        decoration: _input(
                            'Business Address', Icons.location_on_outlined),
                        minLines: 2,
                        maxLines: 3,
                        maxLength: 255,
                        keyboardType: TextInputType.streetAddress,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _website,
                        decoration: _input('Website', Icons.language,
                            hint: 'dhanode.com'),
                        keyboardType: TextInputType.url,
                        validator: _websiteValidator,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _email,
                        decoration:
                            _input('Business Email', Icons.email_outlined),
                        keyboardType: TextInputType.emailAddress,
                        validator: _emailValidator,
                      ),
                      const SizedBox(height: 14),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          SizedBox(
                            width: 105,
                            child: TextFormField(
                              controller: _countryCode,
                              readOnly: true,
                              decoration: _input('Code', Icons.flag_outlined,
                                  hint: '+91'),
                              keyboardType: TextInputType.phone,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: TextFormField(
                              controller: _phone,
                              decoration: _input('Phone', Icons.phone_outlined),
                              keyboardType: TextInputType.phone,
                              validator: _phoneValidator,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _gst,
                        decoration:
                            _input('GST Number', Icons.receipt_long_outlined),
                        textCapitalization: TextCapitalization.characters,
                        maxLength: 30,
                      ),
                      const SizedBox(height: 8),
                      TextFormField(
                        controller: _registration,
                        decoration:
                            _input('Registration Number', Icons.badge_outlined),
                        maxLength: 100,
                      ),
                      const SizedBox(height: 22),
                      SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: _saving ? null : _create,
                          icon: _saving
                              ? const SizedBox(
                                  width: 19,
                                  height: 19,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white))
                              : const Icon(Icons.add_business),
                          label: Text(_saving
                              ? 'Creating Business...'
                              : 'Create Business'),
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }
}

// ==========================================================
// Screen 022: Branches (Set_4 Image 8)
// ==========================================================
class BranchesListScreen extends ConsumerStatefulWidget {
  const BranchesListScreen({super.key});

  @override
  ConsumerState<BranchesListScreen> createState() => _BranchesListScreenState();
}

class _BranchesListScreenState extends ConsumerState<BranchesListScreen> {
  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    var business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
      business = ref.read(tenantProvider).activeBusiness;
    }
    if (business != null) {
      await ref.read(tenantProvider.notifier).fetchBranches(business.id);
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(tenantProvider);
    final business = state.activeBusiness;
    final branches = state.availableBranches;
    final canCreate =
        ref.watch(authProvider).user?.hasPermission('branches.create') ?? false;

    return Scaffold(
      appBar: AppBar(
        title:
            Text(business == null ? 'Branches' : business.name + ' — Branches'),
        actions: [
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh)),
        ],
      ),
      floatingActionButton: business == null || !canCreate
          ? null
          : FloatingActionButton.extended(
              onPressed: () async {
                await context.push('/branches/new');
                if (mounted) _load();
              },
              icon: const Icon(Icons.add),
              label: const Text('Add Branch'),
            ),
      body: business == null
          ? const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text(
                  'Add or select a business before creating branches.',
                  textAlign: TextAlign.center,
                ),
              ),
            )
          : branches.isEmpty
              ? RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(24),
                    children: [
                      SizedBox(
                          height: MediaQuery.of(context).size.height * .18),
                      const Icon(Icons.account_tree_outlined,
                          size: 72, color: Color(0xFF94A3B8)),
                      const SizedBox(height: 16),
                      const Text(
                        'No branches added',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                            fontSize: 20, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 8),
                      const Text(
                        'Only branches saved for this business will appear here.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.builder(
                    padding: const EdgeInsets.fromLTRB(16, 14, 16, 96),
                    itemCount: branches.length,
                    itemBuilder: (context, index) {
                      final branch = branches[index];
                      return Card(
                        margin: const EdgeInsets.only(bottom: 12),
                        child: ListTile(
                          onTap: () => context.push(
                            '/branches/' + branch.id,
                            extra: branch,
                          ),
                          contentPadding: const EdgeInsets.all(14),
                          leading: CircleAvatar(
                            backgroundColor: const Color(0xFFEFF6FF),
                            child: Icon(
                              branch.isHeadquarters
                                  ? Icons.corporate_fare
                                  : Icons.domain_outlined,
                              color: const Color(0xFF0D6EFD),
                            ),
                          ),
                          title: Row(
                            children: [
                              Expanded(
                                child: Text(branch.name,
                                    style: const TextStyle(
                                        fontWeight: FontWeight.w800)),
                              ),
                              if (branch.isHeadquarters)
                                const _BusinessTag(label: 'Head Office'),
                            ],
                          ),
                          subtitle: Padding(
                            padding: const EdgeInsets.only(top: 7),
                            child: Text(
                              [
                                branch.code,
                                branch.description,
                                branch.timezone,
                                branch.phone,
                              ]
                                  .whereType<String>()
                                  .where((value) => value.isNotEmpty)
                                  .join(' • '),
                            ),
                          ),
                          trailing: Icon(
                            branch.isActive
                                ? Icons.check_circle
                                : Icons.pause_circle_outline,
                            color: branch.isActive
                                ? const Color(0xFF059669)
                                : const Color(0xFF94A3B8),
                          ),
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}

// ==========================================================
// Screen 023: Add Branch (Set_4 Image 9)
// ==========================================================
class BranchDetailsScreen extends ConsumerStatefulWidget {
  final String branchId;
  final BranchModel? branch;

  const BranchDetailsScreen({
    super.key,
    required this.branchId,
    this.branch,
  });

  @override
  ConsumerState<BranchDetailsScreen> createState() =>
      _BranchDetailsScreenState();
}

class _BranchDetailsScreenState extends ConsumerState<BranchDetailsScreen> {
  BranchModel? _branch;
  bool _loading = true;
  bool _mutating = false;
  String? _error;
  final _repository = BusinessRepository();

  @override
  void initState() {
    super.initState();
    _branch = widget.branch;
    Future.microtask(_load);
  }

  Future<void> _load() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      setState(() {
        _loading = false;
        _error = 'No business selected.';
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final response = await _repository.getBranch(
        businessId: business.id,
        branchId: widget.branchId,
      );
      if (!response.success || response.data == null) {
        throw Exception(response.message ?? 'Unable to load branch details.');
      }
      if (mounted) {
        setState(() {
          _branch = response.data;
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = error.toString().replaceFirst('Exception: ', '');
        });
      }
    }
  }

  Future<void> _changeStatus(bool active) async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _branch == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(active ? 'Enable branch?' : 'Disable branch?'),
        content: Text(active
            ? 'Enable "${_branch!.name}" for active use?'
            : 'Disable "${_branch!.name}"? Its data will remain saved and you can enable it later.'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              child: const Text('Cancel')),
          FilledButton(
              onPressed: () => Navigator.pop(dialogContext, true),
              child: Text(active ? 'Enable' : 'Disable')),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _mutating = true);
    try {
      final response = await _repository.updateBranchStatus(
        businessId: business.id,
        branchId: _branch!.id,
        active: active,
      );
      if (!response.success || response.data == null)
        throw Exception(
            response.message ?? 'Branch status could not be updated.');
      await ref.read(tenantProvider.notifier).fetchBranches(business.id);
      if (!mounted) return;
      setState(() => _branch = response.data);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(active
            ? 'Branch enabled successfully.'
            : 'Branch disabled successfully.'),
        backgroundColor: const Color(0xFF059669),
      ));
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(error.toString().replaceFirst('Exception: ', '')),
            backgroundColor: Colors.red));
    } finally {
      if (mounted) setState(() => _mutating = false);
    }
  }

  Future<void> _deleteBranch() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _branch == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Delete branch?'),
        content: Text(
            'Delete "${_branch!.name}"? It will be removed from the branch list.'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              child: const Text('Cancel')),
          FilledButton(
              style: FilledButton.styleFrom(backgroundColor: Colors.red),
              onPressed: () => Navigator.pop(dialogContext, true),
              child: const Text('Delete')),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _mutating = true);
    try {
      final response = await _repository.deleteBranch(
          businessId: business.id, branchId: _branch!.id);
      if (!response.success)
        throw Exception(response.message ?? 'Branch could not be deleted.');
      await ref.read(tenantProvider.notifier).fetchBranches(business.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Branch deleted successfully.'),
          backgroundColor: Color(0xFF059669)));
      context.pop();
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(error.toString().replaceFirst('Exception: ', '')),
            backgroundColor: Colors.red));
    } finally {
      if (mounted) setState(() => _mutating = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final branch = _branch;
    return Scaffold(
      appBar: AppBar(
        title: Text(branch?.name ?? 'Branch Details'),
        actions: [
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh)),
        ],
      ),
      body: _loading && branch == null
          ? const Center(child: CircularProgressIndicator())
          : _error != null && branch == null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 14),
                        OutlinedButton.icon(
                          onPressed: _load,
                          icon: const Icon(Icons.refresh),
                          label: const Text('Try Again'),
                        ),
                      ],
                    ),
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(18),
                          child: Column(
                            children: [
                              CircleAvatar(
                                radius: 32,
                                backgroundColor: const Color(0xFFEFF6FF),
                                child: Icon(
                                  branch!.isHeadquarters
                                      ? Icons.corporate_fare
                                      : Icons.domain,
                                  size: 34,
                                  color: const Color(0xFF0D6EFD),
                                ),
                              ),
                              const SizedBox(height: 12),
                              Text(
                                branch.name,
                                style: const TextStyle(
                                  fontSize: 21,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                              const SizedBox(height: 5),
                              Text(
                                branch.code ?? 'No branch code',
                                style:
                                    const TextStyle(color: Color(0xFF64748B)),
                              ),
                              if (branch.isHeadquarters) ...[
                                const SizedBox(height: 8),
                                const _BusinessTag(label: 'Head Office'),
                              ],
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                      _BranchDetailTile(
                        icon: Icons.email_outlined,
                        label: 'Email',
                        value: branch.email,
                      ),
                      _BranchDetailTile(
                        icon: Icons.phone_outlined,
                        label: 'Phone',
                        value: [
                          branch.phoneCountryCode,
                          branch.phone,
                        ].whereType<String>().join(' '),
                      ),
                      _BranchDetailTile(
                        icon: Icons.schedule_outlined,
                        label: 'Time Zone',
                        value: branch.timezone,
                      ),
                      _BranchDetailTile(
                        icon: Icons.notes_outlined,
                        label: 'Description',
                        value: branch.description,
                      ),
                      const SizedBox(height: 14),
                      Row(
                        children: [
                          Expanded(
                            child: _BranchCountCard(
                              icon: Icons.people_outline,
                              value: branch.employeeCount,
                              label: 'Members',
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: _BranchCountCard(
                              icon: Icons.filter_alt_outlined,
                              value: branch.leadCount,
                              label: 'Leads',
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 20),
                      SizedBox(
                        height: 48,
                        child: OutlinedButton.icon(
                          onPressed: _mutating
                              ? null
                              : () => _changeStatus(!branch.isActive),
                          icon: _mutating
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child:
                                      CircularProgressIndicator(strokeWidth: 2))
                              : Icon(branch.isActive
                                  ? Icons.pause_circle_outline
                                  : Icons.play_circle_outline),
                          label: Text(branch.isActive
                              ? 'Disable Branch'
                              : 'Enable Branch'),
                        ),
                      ),
                      const SizedBox(height: 12),
                      SizedBox(
                        height: 48,
                        child: OutlinedButton.icon(
                          onPressed: _mutating ? null : _deleteBranch,
                          style: OutlinedButton.styleFrom(
                              foregroundColor: Colors.red,
                              side: const BorderSide(color: Colors.red)),
                          icon: const Icon(Icons.delete_outline),
                          label: const Text('Delete Branch'),
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }
}

class _BranchDetailTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final String? value;

  const _BranchDetailTile({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) => Card(
        child: ListTile(
          leading: Icon(icon, color: const Color(0xFF0D6EFD)),
          title: Text(label),
          subtitle: Text(
            value == null || value!.trim().isEmpty ? 'Not provided' : value!,
          ),
        ),
      );
}

class _BranchCountCard extends StatelessWidget {
  final IconData icon;
  final int value;
  final String label;

  const _BranchCountCard({
    required this.icon,
    required this.value,
    required this.label,
  });

  @override
  Widget build(BuildContext context) => Card(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            children: [
              Icon(icon, color: const Color(0xFF0D6EFD)),
              const SizedBox(height: 8),
              Text(
                value.toString(),
                style:
                    const TextStyle(fontSize: 22, fontWeight: FontWeight.w800),
              ),
              Text(label),
            ],
          ),
        ),
      );
}

class AddBranchScreen extends ConsumerStatefulWidget {
  const AddBranchScreen({super.key});

  @override
  ConsumerState<AddBranchScreen> createState() => _AddBranchScreenState();
}

class _AddBranchScreenState extends ConsumerState<AddBranchScreen> {
  final _address = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  final _repository = BusinessRepository();
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _countryCode = TextEditingController(text: '+91');
  final _phone = TextEditingController();
  final _description = TextEditingController();
  bool _headOffice = false;
  bool _saving = false;
  bool _loadingBusinesses = true;
  String? _selectedBusinessId;

  @override
  void initState() {
    super.initState();
    Future.microtask(_loadBusinesses);
  }

  Future<void> _loadBusinesses() async {
    if (mounted) setState(() => _loadingBusinesses = true);
    await ref.read(tenantProvider.notifier).fetchBusinesses();
    if (!mounted) return;
    final state = ref.read(tenantProvider);
    setState(() {
      _selectedBusinessId = state.activeBusiness?.id ??
          (state.availableBusinesses.isEmpty
              ? null
              : state.availableBusinesses.first.id);
      _loadingBusinesses = false;
    });
  }

  BusinessModel? _selectedBusiness(TenantState state) {
    if (_selectedBusinessId == null) return state.activeBusiness;
    for (final business in state.availableBusinesses) {
      if (business.id == _selectedBusinessId) return business;
    }
    return state.activeBusiness;
  }

  String? _branchBusinessLogo(String? value) {
    if (value == null || value.trim().isEmpty) return null;
    final path = value.trim();
    if (path.startsWith('http')) {
      final uri = Uri.tryParse(path);
      if (uri != null && (uri.host == 'localhost' || uri.host == '127.0.0.1')) {
        return 'https://replica.dhanode.com${uri.path}';
      }
      return path;
    }
    return 'https://replica.dhanode.com/storage/${path.replaceFirst(RegExp(r'^/+'), '')}';
  }

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _countryCode.dispose();
    _phone.dispose();
    _description.dispose();
    _address.dispose();
    super.dispose();
  }

  String? _required(String? value) =>
      value == null || value.trim().isEmpty ? 'Required field' : null;

  String? _emailValidator(String? value) {
    final input = value?.trim() ?? '';
    if (input.isEmpty) return null;
    return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(input)
        ? null
        : 'Enter a valid email';
  }

  String? _phoneValidator(String? value) {
    final input = value?.trim() ?? '';
    if (input.isEmpty) return null;
    return RegExp(r'^[0-9]{8,15}$').hasMatch(input)
        ? null
        : 'Use 8 to 15 digits';
  }

  String? _optional(String value) {
    final result = value.trim();
    return result.isEmpty ? null : result;
  }

  Future<void> _save() async {
    FocusScope.of(context).unfocus();
    if (!_formKey.currentState!.validate()) return;
    final tenantState = ref.read(tenantProvider);
    final business = _selectedBusiness(tenantState);
    if (business == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Select a business before adding a branch.'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    setState(() => _saving = true);
    try {
      final response = await _repository.createBranch(
        address: _optional(_address.text),
        businessId: business.id,
        name: _name.text.trim(),
        email: _optional(_email.text),
        phoneCountryCode: _optional(_countryCode.text),
        phone: _optional(_phone.text),
        description: _optional(_description.text),
        isHeadquarters: _headOffice,
      );
      if (!response.success || response.data == null) {
        throw Exception(response.message ?? 'Branch could not be saved.');
      }
      await ref.read(tenantProvider.notifier).fetchBranches(business.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(response.message ?? 'Branch saved successfully.'),
          backgroundColor: const Color(0xFF059669),
        ),
      );
      context.pop();
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
          backgroundColor: Colors.red,
        ),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  InputDecoration _input(String label, IconData icon, {String? hint}) =>
      InputDecoration(
        labelText: label,
        hintText: hint,
        prefixIcon: Icon(icon),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
      );

  @override
  Widget build(BuildContext context) {
    final tenantState = ref.watch(tenantProvider);
    final businesses = tenantState.availableBusinesses;
    final business = _selectedBusiness(tenantState);
    return Scaffold(
      appBar: AppBar(title: const Text('Add Branch')),
      body: _loadingBusinesses
          ? const Center(child: CircularProgressIndicator())
          : business == null
              ? Center(
                  child: Column(mainAxisSize: MainAxisSize.min, children: [
                  const Text(
                      'No business available. Add a business before creating a branch.'),
                  const SizedBox(height: 12),
                  OutlinedButton.icon(
                      onPressed: _loadBusinesses,
                      icon: const Icon(Icons.refresh),
                      label: const Text('Refresh')),
                ]))
              : Form(
                  key: _formKey,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Text(
                        '${businesses.length} ${businesses.length == 1 ? 'Business' : 'Businesses'} available',
                        style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: Color(0xFF64748B)),
                      ),
                      const SizedBox(height: 8),
                      DropdownButtonFormField<String>(
                        value: business.id,
                        isExpanded: true,
                        decoration: _input('Branch is being added for *',
                            Icons.business_outlined),
                        items: businesses
                            .map((item) => DropdownMenuItem<String>(
                                  value: item.id,
                                  child: Text(item.name,
                                      overflow: TextOverflow.ellipsis),
                                ))
                            .toList(),
                        onChanged: _saving
                            ? null
                            : (value) async {
                                if (value == null) return;
                                final selected = businesses
                                    .firstWhere((item) => item.id == value);
                                setState(() => _selectedBusinessId = value);
                                await ref
                                    .read(tenantProvider.notifier)
                                    .selectBusiness(selected);
                              },
                      ),
                      const SizedBox(height: 10),
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFBFDBFE))),
                        child: Row(children: [
                          Container(
                            width: 52,
                            height: 52,
                            padding: const EdgeInsets.all(5),
                            decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(11)),
                            child: _branchBusinessLogo(business.logoUrl) == null
                                ? const Icon(Icons.business,
                                    color: Color(0xFF0D6EFD), size: 28)
                                : Image.network(
                                    _branchBusinessLogo(business.logoUrl)!,
                                    fit: BoxFit.contain,
                                    errorBuilder: (_, __, ___) => const Icon(
                                        Icons.business,
                                        color: Color(0xFF0D6EFD))),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                              child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                const Text('Selected Business',
                                    style: TextStyle(
                                        fontSize: 12,
                                        color: Color(0xFF64748B))),
                                const SizedBox(height: 3),
                                Text(business.name,
                                    style: const TextStyle(
                                        fontSize: 17,
                                        fontWeight: FontWeight.w800)),
                                Text(
                                    '${business.branchCount} existing ${business.branchCount == 1 ? 'branch' : 'branches'}',
                                    style: const TextStyle(
                                        fontSize: 12,
                                        color: Color(0xFF64748B))),
                              ])),
                          const Icon(Icons.check_circle,
                              color: Color(0xFF059669)),
                        ]),
                      ),
                      const SizedBox(height: 18),
                      TextFormField(
                        controller: _name,
                        decoration:
                            _input('Branch Name *', Icons.domain_outlined),
                        validator: _required,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _email,
                        decoration:
                            _input('Branch Email', Icons.email_outlined),
                        keyboardType: TextInputType.emailAddress,
                        validator: _emailValidator,
                      ),
                      const SizedBox(height: 14),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          SizedBox(
                            width: 105,
                            child: TextFormField(
                              controller: _countryCode,
                              readOnly: true,
                              decoration: _input('Code', Icons.flag_outlined,
                                  hint: '+91'),
                              keyboardType: TextInputType.phone,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: TextFormField(
                              controller: _phone,
                              decoration: _input('Phone', Icons.phone_outlined),
                              keyboardType: TextInputType.phone,
                              validator: _phoneValidator,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _description,
                        decoration:
                            _input('Branch Description', Icons.notes_outlined),
                        minLines: 3,
                        maxLines: 5,
                        maxLength: 2000,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _address,
                        decoration: _input(
                            'Branch Address', Icons.location_on_outlined),
                        minLines: 2,
                        maxLines: 3,
                        maxLength: 255,
                        keyboardType: TextInputType.streetAddress,
                      ),
                      const SizedBox(height: 14),
                      SwitchListTile(
                        value: _headOffice,
                        onChanged: _saving
                            ? null
                            : (value) => setState(() => _headOffice = value),
                        title: const Text('Head Office'),
                        subtitle:
                            const Text('Mark this branch as the main office'),
                      ),
                      const SizedBox(height: 20),
                      SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: _saving ? null : _save,
                          icon: _saving
                              ? const SizedBox(
                                  width: 19,
                                  height: 19,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Icon(Icons.save_outlined),
                          label: Text(_saving ? 'Saving...' : 'Save Branch'),
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }
}

// ==========================================================
// Screen 014: Profile Completion
// ==========================================================
class ProfileCompletionScreen extends ConsumerWidget {
  const ProfileCompletionScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    final items = [
      {'title': 'Business Details', 'done': true, 'route': '/business/edit'},
      {
        'title': 'Upload Business Logo',
        'done': true,
        'route': '/business/edit'
      },
      {
        'title': 'Office / Store Address',
        'done': true,
        'route': '/business/edit'
      },
      {
        'title': 'Set Working Hours & Weekly Offs',
        'done': false,
        'route': '/business/settings'
      },
      {
        'title': 'Connect Official WhatsApp API',
        'done': false,
        'route': '/whatsapp/connect'
      },
      {
        'title': 'Train AI Knowledge Base',
        'done': false,
        'route': '/ai-studio/training'
      },
    ];

    return Scaffold(
      appBar: AppBar(
        title: const Text('Profile Completion'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, size: 20),
          onPressed: () => context.pop(),
        ),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: isDark ? const Color(0xFF131B2E) : Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: const [
                        Text('Overall Setup',
                            style: TextStyle(
                                fontSize: 16, fontWeight: FontWeight.w700)),
                        Text('65% Done',
                            style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.w800,
                                color: Color(0xFF0D6EFD))),
                      ],
                    ),
                    const SizedBox(height: 10),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(6),
                      child: const LinearProgressIndicator(
                        value: 0.65,
                        minHeight: 8,
                        backgroundColor: Color(0xFFE2E8F0),
                        valueColor:
                            AlwaysStoppedAnimation<Color>(Color(0xFF0D6EFD)),
                      ),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                        '3 of 6 tasks completed to unlock full AI capabilities',
                        style:
                            TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                  ],
                ),
              ),
              const SizedBox(height: 20),
              const Text('Setup Checklist',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              ...items.map((item) {
                final isDone = item['done'] == true;
                return Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 16, vertical: 14),
                    decoration: BoxDecoration(
                      color: isDark ? const Color(0xFF131B2E) : Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          isDone
                              ? Icons.check_circle_rounded
                              : Icons.radio_button_unchecked,
                          color: isDone ? const Color(0xFF10B981) : Colors.grey,
                          size: 22,
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Text(
                            item['title'] as String,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w600,
                              decoration:
                                  isDone ? TextDecoration.lineThrough : null,
                              color: isDone ? const Color(0xFF94A3B8) : null,
                            ),
                          ),
                        ),
                        const Icon(Icons.arrow_forward_ios_rounded,
                            size: 14, color: Color(0xFF94A3B8)),
                      ],
                    ),
                  ),
                );
              }),
            ],
          ),
        ),
      ),
    );
  }
}

// ==========================================================
// Screen 015: Website Scan & Screen 016: Results
// ==========================================================
class WebsiteScanScreen extends StatefulWidget {
  const WebsiteScanScreen({super.key});

  @override
  State<WebsiteScanScreen> createState() => _WebsiteScanScreenState();
}

class _WebsiteScanScreenState extends State<WebsiteScanScreen> {
  final _urlController = TextEditingController(text: 'https://');

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Website AI Auto-Scan'),
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, size: 20),
            onPressed: () => context.pop()),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                    colors: [Color(0xFF0D6EFD), Color(0xFF4F46E5)]),
                borderRadius: BorderRadius.circular(16),
              ),
              child: Row(
                children: const [
                  Icon(Icons.auto_awesome, color: Colors.white, size: 30),
                  SizedBox(width: 14),
                  Expanded(
                    child: Text(
                      'Extract products, services and FAQ from your website in 60s.',
                      style: TextStyle(
                          color: Colors.white,
                          fontSize: 13,
                          fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 24),
            const Text('Enter Website URL',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
            const SizedBox(height: 8),
            TextField(
              controller: _urlController,
              decoration: InputDecoration(
                prefixIcon: const Icon(Icons.language, size: 20),
                filled: true,
                fillColor: Colors.white,
                border:
                    OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
              ),
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton(
                onPressed: () => context.push(
                    '/business/website-scan/1/results',
                    extra: _urlController.text),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0D6EFD),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12)),
                ),
                child: const Text('Start AI Scan',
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

class WebsiteScanResultsScreen extends StatelessWidget {
  final String jobId;
  final String? url;

  const WebsiteScanResultsScreen({super.key, required this.jobId, this.url});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Scan Results Found'),
        leading: IconButton(
            icon: const Icon(Icons.arrow_back, size: 20),
            onPressed: () => context.pop()),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFECFDF5),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: const [
                  Icon(Icons.check_circle, color: Color(0xFF10B981)),
                  SizedBox(width: 10),
                  Expanded(
                    child: Text(
                        'AI extracted 14 products/services and business details.',
                        style: TextStyle(
                            color: Color(0xFF047857),
                            fontWeight: FontWeight.w600)),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton(
                onPressed: () => context.go('/dashboard'),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0D6EFD),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12)),
                ),
                child: const Text('Approve & Sync to AI Bot',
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
// Screen 017: Edit Business Profile
// ==========================================================
class EditBusinessProfileScreen extends ConsumerStatefulWidget {
  final String? businessId;
  final BusinessModel? business;

  const EditBusinessProfileScreen({
    super.key,
    this.businessId,
    this.business,
  });
  @override
  ConsumerState<EditBusinessProfileScreen> createState() =>
      _EditBusinessProfileScreenState();
}

class _EditBusinessProfileScreenState
    extends ConsumerState<EditBusinessProfileScreen> {
  final _formKey = GlobalKey<FormState>();
  final _repository = BusinessRepository();
  final _name = TextEditingController();
  final _legalName = TextEditingController();
  final _description = TextEditingController();
  final _email = TextEditingController();
  final _countryCode = TextEditingController(text: '+91');
  final _phone = TextEditingController();
  final _website = TextEditingController();
  final _gst = TextEditingController();
  final _registration = TextEditingController();

  bool _loading = true;
  bool _saving = false;
  String? _error;
  String? _businessId;
  String? _logoUrl;
  Uint8List? _logoBytes;
  String? _logoName;
  List<Map<String, dynamic>> _categories = [];
  List<Map<String, dynamic>> _languages = [];
  String? _categoryPublicId;
  String? _languageCode;
  String _timezone = 'Asia/Kolkata';
  String _currency = 'INR';
  BusinessModel? _loadedBusiness;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  @override
  void dispose() {
    for (final controller in [
      _name,
      _legalName,
      _description,
      _email,
      _countryCode,
      _phone,
      _website,
      _gst,
      _registration,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      String? requestedId = widget.businessId ?? widget.business?.id;
      if (requestedId == null || requestedId.isEmpty) {
        var active = ref.read(tenantProvider).activeBusiness;
        if (active == null || active.id.isEmpty) {
          await ref.read(tenantProvider.notifier).fetchBusinesses();
          active = ref.read(tenantProvider).activeBusiness;
        }
        requestedId = active?.id;
      }
      if (requestedId == null || requestedId.isEmpty) {
        throw Exception(
          'No business was selected. Return to My Businesses and select one.',
        );
      }

      final response = await _repository.getBusiness(requestedId);
      final optionsResponse = await _repository.getBootstrapOptions();
      final business = response.data;
      if (!response.success || business == null) {
        throw Exception(response.message ?? 'Unable to load business profile.');
      }
      if (!mounted) return;

      final options = optionsResponse.data ?? const <String, dynamic>{};
      _categories = (options['business_categories'] as List? ?? [])
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();
      _languages = (options['languages'] as List? ?? [])
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();
      _loadedBusiness = business;
      _businessId = business.id;
      _logoUrl = _normalizedLogoUrl(business.logoUrl);
      _logoBytes = null;
      _logoName = null;
      _categoryPublicId = business.categoryPublicId;
      _languageCode = business.languageCode;
      _timezone = business.timezone ?? 'Asia/Kolkata';
      _currency = business.currencyCode ?? 'INR';
      _name.text = business.name;
      _legalName.text = business.legalName ?? '';
      _description.text = business.description ?? '';
      _email.text = business.email ?? '';
      _countryCode.text = business.phoneCountryCode ?? '+91';
      _phone.text = business.phone ?? '';
      _website.text = business.website ?? '';
      _gst.text = business.gstNumber ?? '';
      _registration.text = business.registrationNumber ?? '';
      setState(() => _loading = false);
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = error.toString().replaceFirst('Exception: ', '');
      });
    }
  }

  String? _required(String? value) =>
      value == null || value.trim().isEmpty ? 'This field is required.' : null;

  String? _validEmail(String? value) {
    final input = value?.trim() ?? '';
    if (input.isEmpty) return null;
    return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(input)
        ? null
        : 'Enter a valid email address.';
  }

  String? _validPhone(String? value) {
    final input = value?.replaceAll(RegExp(r'\D'), '') ?? '';
    return input.isEmpty || (input.length >= 8 && input.length <= 15)
        ? null
        : 'Enter a valid phone number.';
  }

  String? _validWebsite(String? value) {
    final input = value?.trim() ?? '';
    if (input.isEmpty) return null;
    final uri = Uri.tryParse(input);
    return uri != null &&
            const ['http', 'https'].contains(uri.scheme) &&
            uri.host.isNotEmpty
        ? null
        : 'Use a complete URL, for example https://dhanode.com';
  }

  String? _normalizedLogoUrl(String? value) {
    if (value == null || value.trim().isEmpty) return null;
    final path = value.trim();
    if (path.startsWith('http')) {
      final uri = Uri.tryParse(path);
      if (uri != null && (uri.host == 'localhost' || uri.host == '127.0.0.1')) {
        return 'https://replica.dhanode.com${uri.path}';
      }
      return path;
    }
    return 'https://replica.dhanode.com/storage/' +
        path.replaceFirst(RegExp(r'^/+'), '');
  }

  Future<void> _pickLogo() async {
    final file = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        imageQuality: 88,
        maxWidth: 1600,
        maxHeight: 1600);
    if (file == null) return;
    final bytes = await file.readAsBytes();
    if (bytes.length > 5 * 1024 * 1024) {
      if (mounted)
        ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Logo must be smaller than 5 MB.')));
      return;
    }
    if (mounted)
      setState(() {
        _logoBytes = bytes;
        _logoName = file.name;
      });
  }

  Future<void> _deleteBusiness() async {
    if (_businessId == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Deactivate business?'),
        content: Text(
            'Delete "${_name.text.trim()}"? It will be hidden from My Businesses and can no longer be selected.'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              child: const Text('Cancel')),
          FilledButton(
              style: FilledButton.styleFrom(backgroundColor: Colors.red),
              onPressed: () => Navigator.pop(dialogContext, true),
              child: const Text('Deactivate')),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _saving = true);
    try {
      await _repository.deleteBusiness(_businessId!);
      await ref.read(tenantProvider.notifier).clearBusinessSelection();
      await ref.read(tenantProvider.notifier).fetchBusinesses();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Business deactivated successfully.'),
          backgroundColor: Color(0xFF059669)));
      context.go('/business/list');
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
          backgroundColor: Colors.red));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _save() async {
    FocusScope.of(context).unfocus();
    if (!_formKey.currentState!.validate() || _businessId == null) return;

    setState(() => _saving = true);
    try {
      final response = await _repository.updateBusiness(
        businessId: _businessId!,
        data: {
          'name': _name.text.trim(),
          'legal_name': _nullable(_legalName.text),
          'description': _nullable(_description.text),
          'email': _nullable(_email.text),
          'phone_country_code': _nullable(_countryCode.text),
          'phone': _nullable(_phone.text),
          'website_url': _nullable(_website.text),
          'gst_number': _nullable(_gst.text)?.toUpperCase(),
          'registration_number': _nullable(_registration.text),
          'category_public_id': _categoryPublicId,
          'language_code': _languageCode,
          'timezone': _timezone,
          'currency_code': _currency,
        },
      );
      if (!response.success || response.data == null) {
        throw Exception(
            response.message ?? 'Unable to update business profile.');
      }

      if (_logoBytes != null && _logoName != null) {
        final logoResponse = await _repository.uploadBusinessLogo(
          businessId: _businessId!,
          bytes: _logoBytes!,
          fileName: _logoName!,
        );
        if (!logoResponse.success)
          throw Exception(logoResponse.message ??
              'Business saved, but logo upload failed.');
      }
      await ref.read(tenantProvider.notifier).fetchBusinesses();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Business profile updated successfully.'),
          behavior: SnackBarBehavior.floating,
        ),
      );
      await _load();
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(error.toString().replaceFirst('Exception: ', '')),
          backgroundColor: Colors.red,
          behavior: SnackBarBehavior.floating,
        ),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  String? _nullable(String value) {
    final trimmed = value.trim();
    return trimmed.isEmpty ? null : trimmed;
  }

  InputDecoration _decoration(String label, IconData icon, {String? hint}) =>
      InputDecoration(
        labelText: label,
        hintText: hint,
        prefixIcon: Icon(icon, size: 21),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
      );

  Widget _businessLogoFallback() => Container(
        color: const Color(0xFFEFF6FF),
        alignment: Alignment.center,
        child: Text(
          _name.text.trim().isEmpty
              ? 'B'
              : _name.text.trim().substring(0, 1).toUpperCase(),
          style: const TextStyle(
              fontSize: 38,
              fontWeight: FontWeight.w800,
              color: Color(0xFF0D6EFD)),
        ),
      );
  Widget _databaseDetails(BusinessModel business) {
    final address = [
      business.address,
      business.city,
      business.state,
      business.country,
      business.pincode,
    ].whereType<String>().where((value) => value.trim().isNotEmpty).join(', ');

    final items = <MapEntry<String, String>>[
      MapEntry('Category', business.category ?? 'Not configured'),
      MapEntry('Language',
          business.languageName ?? business.languageCode ?? 'Not configured'),
      MapEntry('Time Zone', business.timezone ?? 'Not configured'),
      MapEntry('Currency', business.currencyCode ?? 'Not configured'),
      MapEntry('Status', business.status),
      MapEntry('Default Business', business.isDefault ? 'Yes' : 'No'),
      MapEntry('Branches', business.branchCount.toString()),
      MapEntry('Members', business.employeeCount.toString()),
      MapEntry('Address', address.isEmpty ? 'Not configured' : address),
    ];

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: items
            .map(
              (item) => Padding(
                padding: const EdgeInsets.symmetric(vertical: 5),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(
                      width: 112,
                      child: Text(
                        item.key,
                        style: const TextStyle(
                          color: Color(0xFF64748B),
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                    Expanded(
                      child: Text(
                        item.value,
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                    ),
                  ],
                ),
              ),
            )
            .toList(),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Edit Business Profile'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, size: 20),
          onPressed: () => context.pop(),
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.cloud_off_outlined,
                            size: 48, color: Colors.redAccent),
                        const SizedBox(height: 12),
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 16),
                        OutlinedButton.icon(
                          onPressed: _load,
                          icon: const Icon(Icons.refresh),
                          label: const Text('Try Again'),
                        ),
                      ],
                    ),
                  ),
                )
              : Form(
                  key: _formKey,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 20, 16, 32),
                    children: [
                      Center(
                        child: InkWell(
                          onTap: _saving ? null : _pickLogo,
                          borderRadius: BorderRadius.circular(18),
                          child: Stack(
                            children: [
                              Container(
                                width: 108,
                                height: 108,
                                padding: const EdgeInsets.all(7),
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(18),
                                  border: Border.all(
                                      color: const Color(0xFF93C5FD),
                                      width: 1.5),
                                ),
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(12),
                                  child: _logoBytes != null
                                      ? Image.memory(_logoBytes!,
                                          fit: BoxFit.contain)
                                      : _logoUrl != null
                                          ? Image.network(
                                              _logoUrl!,
                                              fit: BoxFit.contain,
                                              errorBuilder: (_, __, ___) =>
                                                  _businessLogoFallback(),
                                            )
                                          : _businessLogoFallback(),
                                ),
                              ),
                              const Positioned(
                                right: 0,
                                bottom: 0,
                                child: CircleAvatar(
                                  radius: 18,
                                  backgroundColor: Color(0xFF0D6EFD),
                                  child: Icon(Icons.photo_library_outlined,
                                      color: Colors.white, size: 18),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 10),
                      const Text(
                        'Update the information customers see across Dhanode.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: Color(0xFF64748B)),
                      ),
                      const SizedBox(height: 18),
                      if (_loadedBusiness != null)
                        _databaseDetails(_loadedBusiness!),
                      const SizedBox(height: 24),
                      TextFormField(
                        controller: _name,
                        decoration:
                            _decoration('Business Name *', Icons.business),
                        textCapitalization: TextCapitalization.words,
                        validator: _required,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _legalName,
                        decoration: _decoration('Legal Business Name',
                            Icons.account_balance_outlined),
                        textCapitalization: TextCapitalization.words,
                      ),
                      const SizedBox(height: 14),
                      DropdownButtonFormField<String>(
                        value: _categories.any((item) =>
                                item['public_id']?.toString() ==
                                _categoryPublicId)
                            ? _categoryPublicId
                            : null,
                        decoration: _decoration(
                            'Business Category *', Icons.category_outlined),
                        items: _categories
                            .map((item) => DropdownMenuItem<String>(
                                value: item['public_id']?.toString(),
                                child: Text(item['name']?.toString() ?? '')))
                            .toList(),
                        onChanged: _saving
                            ? null
                            : (value) =>
                                setState(() => _categoryPublicId = value),
                        validator: (value) => value == null
                            ? 'Select a business category.'
                            : null,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _description,
                        decoration: _decoration(
                            'Business Description', Icons.notes_rounded),
                        minLines: 3,
                        maxLines: 5,
                        maxLength: 2000,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _email,
                        decoration:
                            _decoration('Business Email', Icons.email_outlined),
                        keyboardType: TextInputType.emailAddress,
                        validator: _validEmail,
                      ),
                      const SizedBox(height: 14),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          SizedBox(
                            width: 105,
                            child: TextFormField(
                              controller: _countryCode,
                              readOnly: true,
                              decoration: _decoration(
                                  'Code', Icons.flag_outlined,
                                  hint: '+91'),
                              keyboardType: TextInputType.phone,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: TextFormField(
                              controller: _phone,
                              decoration: _decoration(
                                  'Business Phone', Icons.phone_outlined),
                              keyboardType: TextInputType.phone,
                              validator: _validPhone,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _website,
                        decoration: _decoration(
                            'Website', Icons.language_rounded,
                            hint: 'dhanode.com'),
                        keyboardType: TextInputType.url,
                        validator: _validWebsite,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _gst,
                        decoration: _decoration(
                            'GST Number', Icons.receipt_long_outlined),
                        textCapitalization: TextCapitalization.characters,
                        maxLength: 30,
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _registration,
                        decoration: _decoration(
                            'Registration Number', Icons.badge_outlined),
                        maxLength: 100,
                      ),
                      const SizedBox(height: 14),
                      DropdownButtonFormField<String>(
                        value: _languages.any((item) =>
                                item['code']?.toString() == _languageCode)
                            ? _languageCode
                            : null,
                        decoration:
                            _decoration('Default Language *', Icons.translate),
                        items: _languages
                            .map((item) => DropdownMenuItem<String>(
                                value: item['code']?.toString(),
                                child: Text(item['name']?.toString() ?? '')))
                            .toList(),
                        onChanged: _saving
                            ? null
                            : (value) => setState(() => _languageCode = value),
                        validator: (value) =>
                            value == null ? 'Select a language.' : null,
                      ),
                      const SizedBox(height: 14),
                      DropdownButtonFormField<String>(
                        value: const [
                          'Asia/Kolkata',
                          'Asia/Dubai',
                          'Europe/London',
                          'America/New_York'
                        ].contains(_timezone)
                            ? _timezone
                            : 'Asia/Kolkata',
                        decoration:
                            _decoration('Time Zone *', Icons.schedule_outlined),
                        items: const [
                          DropdownMenuItem(
                              value: 'Asia/Kolkata',
                              child: Text('India — Asia/Kolkata')),
                          DropdownMenuItem(
                              value: 'Asia/Dubai',
                              child: Text('UAE — Asia/Dubai')),
                          DropdownMenuItem(
                              value: 'Europe/London',
                              child: Text('UK — Europe/London')),
                          DropdownMenuItem(
                              value: 'America/New_York',
                              child: Text('USA — America/New_York')),
                        ],
                        onChanged: _saving
                            ? null
                            : (value) => setState(() => _timezone = value!),
                      ),
                      const SizedBox(height: 14),
                      DropdownButtonFormField<String>(
                        value: const ['INR', 'USD', 'AED', 'GBP']
                                .contains(_currency)
                            ? _currency
                            : 'INR',
                        decoration:
                            _decoration('Currency *', Icons.currency_rupee),
                        items: const [
                          DropdownMenuItem(
                              value: 'INR', child: Text('INR — Indian Rupee')),
                          DropdownMenuItem(
                              value: 'USD', child: Text('USD — US Dollar')),
                          DropdownMenuItem(
                              value: 'AED', child: Text('AED — UAE Dirham')),
                          DropdownMenuItem(
                              value: 'GBP', child: Text('GBP — British Pound')),
                        ],
                        onChanged: _saving
                            ? null
                            : (value) => setState(() => _currency = value!),
                      ),
                      const SizedBox(height: 24),
                      SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: _saving ? null : _save,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF0D6EFD),
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          icon: _saving
                              ? const SizedBox(
                                  width: 19,
                                  height: 19,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white),
                                )
                              : const Icon(Icons.save_outlined),
                          label: Text(
                            _saving ? 'Saving...' : 'Save Changes',
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                      SizedBox(
                        height: 48,
                        child: OutlinedButton.icon(
                          onPressed: _saving ? null : _deleteBusiness,
                          style: OutlinedButton.styleFrom(
                            foregroundColor: Colors.red,
                            side: const BorderSide(color: Colors.red),
                            shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12)),
                          ),
                          icon: const Icon(Icons.delete_outline),
                          label: const Text('Deactivate Business',
                              style: TextStyle(fontWeight: FontWeight.w700)),
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }
}

// ==========================================================
// Screen 025: Switch Business
// ==========================================================
class SwitchBusinessScreen extends ConsumerWidget {
  const SwitchBusinessScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tenantState = ref.watch(tenantProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Switch Business'),
        leading: IconButton(
            icon: const Icon(Icons.close), onPressed: () => context.pop()),
      ),
      body: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: tenantState.availableBusinesses.length,
        separatorBuilder: (_, __) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final b = tenantState.availableBusinesses[index];
          final isSelected = tenantState.activeBusiness?.id == b.id;

          return ListTile(
            tileColor: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            leading: Icon(
                isSelected
                    ? Icons.radio_button_checked
                    : Icons.radio_button_unchecked,
                color: const Color(0xFF0D6EFD)),
            title: Text(b.name,
                style: const TextStyle(fontWeight: FontWeight.w700)),
            onTap: () {
              ref.read(tenantProvider.notifier).selectBusiness(b);
              context.pop();
            },
          );
        },
      ),
    );
  }
}
