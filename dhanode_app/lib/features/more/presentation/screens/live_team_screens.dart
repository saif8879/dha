import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/models/business_model.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../data/team_repository.dart';
import '../utils/employee_invitation_form_rules.dart';

class LiveEmployeesScreen extends ConsumerStatefulWidget {
  const LiveEmployeesScreen({super.key});
  @override
  ConsumerState<LiveEmployeesScreen> createState() =>
      _LiveEmployeesScreenState();
}

class _LiveEmployeesScreenState extends ConsumerState<LiveEmployeesScreen> {
  final repo = TeamRepository();
  final search = TextEditingController();
  List<Map<String, dynamic>> employees = [], roles = [];
  String? businessId, branchId;
  int? roleId;
  bool loading = true;
  String? error;
  @override
  void initState() {
    super.initState();
    Future.microtask(bootstrap);
  }

  @override
  void dispose() {
    search.dispose();
    super.dispose();
  }

  Future<void> bootstrap() async {
    try {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
      final s = ref.read(tenantProvider);
      final b = s.activeBusiness ??
          (s.availableBusinesses.isEmpty ? null : s.availableBusinesses.first);
      if (b == null)
        throw Exception('Add a business before managing team members.');
      await chooseBusiness(b);
    } catch (e) {
      if (mounted)
        setState(() {
          loading = false;
          error = e.toString().replaceFirst('Exception: ', '');
        });
    }
  }

  Future<void> chooseBusiness(BusinessModel b) async {
    setState(() {
      loading = true;
      error = null;
      businessId = b.id;
      branchId = null;
      roleId = null;
    });
    await ref.read(tenantProvider.notifier).selectBusiness(b);
    await load();
  }

  Future<void> load() async {
    if (businessId == null) return;
    setState(() {
      loading = true;
      error = null;
    });
    try {
      final result = await Future.wait([
        repo.employees(businessId!,
            branchId: branchId, roleId: roleId, search: search.text),
        repo.roles(businessId!)
      ]);
      if (mounted)
        setState(() {
          employees = result[0].data as List<Map<String, dynamic>>? ?? [];
          roles = result[1].data as List<Map<String, dynamic>>? ?? [];
          loading = false;
        });
    } catch (e) {
      if (mounted)
        setState(() {
          loading = false;
          error = e.toString().replaceFirst('Exception: ', '');
        });
    }
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    final canCreate = ref.watch(authProvider).user?.hasAnyPermission(
          ['employees.create', 'employees.manage'],
        ) ??
        false;
    return Scaffold(
        appBar: AppBar(title: const Text('Employees & Team Members'), actions: [
          IconButton(onPressed: load, icon: const Icon(Icons.refresh))
        ]),
        floatingActionButton: businessId == null || !canCreate
            ? null
            : FloatingActionButton.extended(
                onPressed: () async {
                  await context.push('/employees/invite');
                  if (mounted) load();
                },
                icon: const Icon(Icons.person_add),
                label: const Text('Add Member')),
        body: Column(children: [
          Container(
              color: const Color(0xFFEFF6FF),
              padding: const EdgeInsets.all(12),
              child: Column(children: [
                DropdownButtonFormField<String>(
                    value: tenant.availableBusinesses
                            .any((b) => b.id == businessId)
                        ? businessId
                        : null,
                    isExpanded: true,
                    decoration: input('Business', Icons.business),
                    items: tenant.availableBusinesses
                        .map((b) =>
                            DropdownMenuItem(value: b.id, child: Text(b.name)))
                        .toList(),
                    onChanged: loading
                        ? null
                        : (v) {
                            if (v != null)
                              chooseBusiness(tenant.availableBusinesses
                                  .firstWhere((b) => b.id == v));
                          }),
                const SizedBox(height: 10),
                Row(children: [
                  Expanded(
                      child: DropdownButtonFormField<String?>(
                          value: branchId,
                          isExpanded: true,
                          decoration:
                              input('Branch', Icons.account_tree_outlined),
                          items: [
                            const DropdownMenuItem<String?>(
                                value: null, child: Text('All Branches')),
                            ...tenant.availableBranches.map((b) =>
                                DropdownMenuItem<String?>(
                                    value: b.id, child: Text(b.name)))
                          ],
                          onChanged: loading
                              ? null
                              : (v) {
                                  setState(() => branchId = v);
                                  load();
                                })),
                  const SizedBox(width: 8),
                  Expanded(
                      child: DropdownButtonFormField<int?>(
                          value: roleId,
                          isExpanded: true,
                          decoration: input('Role', Icons.shield_outlined),
                          items: [
                            const DropdownMenuItem<int?>(
                                value: null, child: Text('All Roles')),
                            ...roles.map((r) => DropdownMenuItem<int?>(
                                value: int.tryParse('${r['id']}'),
                                child: Text('${r['name']}')))
                          ],
                          onChanged: loading
                              ? null
                              : (v) {
                                  setState(() => roleId = v);
                                  load();
                                }))
                ]),
                const SizedBox(height: 10),
                TextField(
                    controller: search,
                    onSubmitted: (_) => load(),
                    decoration: InputDecoration(
                        hintText: 'Search name, email or role',
                        prefixIcon: const Icon(Icons.search),
                        suffixIcon: IconButton(
                            onPressed: load,
                            icon: const Icon(Icons.arrow_forward)),
                        border: const OutlineInputBorder()))
              ])),
          Expanded(
              child: loading
                  ? const Center(child: CircularProgressIndicator())
                  : error != null
                      ? Center(
                          child: Padding(
                              padding: const EdgeInsets.all(24),
                              child: Text(error!, textAlign: TextAlign.center)))
                      : employees.isEmpty
                          ? const Center(child: Text('No team members found.'))
                          : RefreshIndicator(
                              onRefresh: load,
                              child: ListView.builder(
                                  padding:
                                      const EdgeInsets.fromLTRB(12, 12, 12, 90),
                                  itemCount: employees.length,
                                  itemBuilder: (c, i) {
                                    final e = employees[i];
                                    final name =
                                        '${e['name'] ?? 'Team Member'}';
                                    final isInvitation =
                                        e['record_type'] == 'invitation';
                                    final bs = (e['branches'] as List? ?? [])
                                        .whereType<Map>()
                                        .map((b) => '${b['name']}')
                                        .join(', ');
                                    return Card(
                                        child: ListTile(
                                            leading: CircleAvatar(
                                                backgroundColor: isInvitation
                                                    ? const Color(0xFFFFF3CD)
                                                    : null,
                                                child: isInvitation
                                                    ? const Icon(
                                                        Icons
                                                            .mail_outline_rounded,
                                                        color:
                                                            Color(0xFFB7791F))
                                                    : Text(name.isEmpty
                                                        ? 'T'
                                                        : name[0]
                                                            .toUpperCase())),
                                            title: Row(children: [
                                              Expanded(
                                                  child: Text(name,
                                                      overflow:
                                                          TextOverflow.ellipsis,
                                                      style: const TextStyle(
                                                          fontWeight: FontWeight
                                                              .bold))),
                                              if (isInvitation)
                                                Container(
                                                  padding: const EdgeInsets
                                                      .symmetric(
                                                      horizontal: 7,
                                                      vertical: 3),
                                                  decoration: BoxDecoration(
                                                      color: const Color(
                                                          0xFFFFF3CD),
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                              20)),
                                                  child: const Text('INVITED',
                                                      style: TextStyle(
                                                          color:
                                                              Color(0xFF92610A),
                                                          fontSize: 9,
                                                          fontWeight:
                                                              FontWeight.w800)),
                                                ),
                                            ]),
                                            subtitle: Text([
                                              '${e['role_name'] ?? 'No role'}',
                                              bs.isEmpty ? 'No branch' : bs,
                                              '${e['email'] ?? ''}',
                                              if (isInvitation)
                                                e['availability_status'] ==
                                                        'expired'
                                                    ? 'Invitation expired'
                                                    : 'Invitation pending'
                                            ].join(' • ')),
                                            trailing: isInvitation
                                                ? const Icon(
                                                    Icons.schedule_rounded,
                                                    color: Color(0xFFF59E0B))
                                                : Text(
                                                    '${e['availability_status'] ?? 'offline'}')));
                                  })))
        ]));
  }
}

class LiveInviteEmployeeScreen extends ConsumerStatefulWidget {
  const LiveInviteEmployeeScreen({super.key});
  @override
  ConsumerState<LiveInviteEmployeeScreen> createState() =>
      _LiveInviteEmployeeScreenState();
}

class _LiveInviteEmployeeScreenState
    extends ConsumerState<LiveInviteEmployeeScreen> {
  final repo = TeamRepository(), key = GlobalKey<FormState>();
  final name = TextEditingController(),
      designation = TextEditingController(),
      email = TextEditingController(),
      mobile = TextEditingController();
  List<Map<String, dynamic>> roles = [];
  final branchIds = <String>{};
  String? businessId;
  int? roleId;
  bool loading = true, saving = false, wholeBusinessAccess = false;
  bool attemptedSubmit = false;
  String? branchError;
  @override
  void initState() {
    super.initState();
    Future.microtask(bootstrap);
  }

  @override
  void dispose() {
    name.dispose();
    designation.dispose();
    email.dispose();
    mobile.dispose();
    super.dispose();
  }

  Future<void> bootstrap() async {
    await ref.read(tenantProvider.notifier).fetchBusinesses();
    final s = ref.read(tenantProvider);
    final b = s.activeBusiness ??
        (s.availableBusinesses.isEmpty ? null : s.availableBusinesses.first);
    if (b != null)
      await choose(b);
    else if (mounted) setState(() => loading = false);
  }

  Future<void> choose(BusinessModel b) async {
    setState(() {
      loading = true;
      businessId = b.id;
      roleId = null;
      branchIds.clear();
      wholeBusinessAccess = false;
      branchError = null;
    });
    await ref.read(tenantProvider.notifier).selectBusiness(b);
    final r = await repo.roles(b.id);
    if (mounted)
      setState(() {
        roles = r.data ?? [];
        roleId = null;
        loading = false;
      });
  }

  Future<void> submit() async {
    FocusManager.instance.primaryFocus?.unfocus();
    setState(() {
      attemptedSubmit = true;
      branchError = !wholeBusinessAccess && branchIds.isEmpty
          ? 'Select at least one branch'
          : null;
    });
    if (!(key.currentState?.validate() ?? false) ||
        businessId == null ||
        roleId == null ||
        branchError != null) return;
    setState(() => saving = true);
    try {
      final recipient = email.text.trim().toLowerCase();
      final r = await repo.invite(
          businessId: businessId!,
          email: recipient,
          roleId: roleId!,
          branchIds: wholeBusinessAccess ? const [] : branchIds.toList(),
          wholeBusinessAccess: wholeBusinessAccess,
          name: name.text,
          mobile: mobile.text,
          designation: designation.text);
      if (!r.success) throw Exception(r.message);
      if (r.data?['delivery_status'] != 'sent') {
        throw Exception(r.message ??
            'Invitation was created, but the email could not be delivered.');
      }
      if (!mounted) return;
      await showDialog<void>(
          context: context,
          barrierDismissible: false,
          builder: (dialogContext) => AlertDialog(
                icon: const Icon(Icons.mark_email_read_rounded,
                    color: Colors.green, size: 42),
                title: const Text('Invitation sent'),
                content: Text(
                    'An invitation email has been sent to $recipient. Access will activate after acceptance.'),
                actions: [
                  FilledButton(
                      onPressed: () => Navigator.of(dialogContext).pop(),
                      child: const Text('Done'))
                ],
              ));
      if (mounted) context.pop(true);
    } catch (e) {
      if (mounted)
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(e.toString().replaceFirst('Exception: ', '')),
            backgroundColor: Colors.red));
    } finally {
      if (mounted) setState(() => saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(tenantProvider);
    return Scaffold(
        appBar: AppBar(title: const Text('Add Team Member')),
        body: loading
            ? const Center(child: CircularProgressIndicator())
            : Form(
                key: key,
                autovalidateMode: attemptedSubmit
                    ? AutovalidateMode.onUserInteraction
                    : AutovalidateMode.disabled,
                child: ListView(padding: const EdgeInsets.all(16), children: [
                  DropdownButtonFormField<String>(
                      value: businessId,
                      isExpanded: true,
                      decoration: input('Business *', Icons.business),
                      items: t.availableBusinesses
                          .map((b) => DropdownMenuItem(
                              value: b.id, child: Text(b.name)))
                          .toList(),
                      onChanged: saving
                          ? null
                          : (v) {
                              if (v != null)
                                choose(t.availableBusinesses
                                    .firstWhere((b) => b.id == v));
                            },
                      validator: (v) => v == null ? 'Select business' : null),
                  const SizedBox(height: 12),
                  TextFormField(
                      controller: name,
                      enabled: !saving,
                      textInputAction: TextInputAction.next,
                      decoration: input('Name *', Icons.person_outline),
                      maxLength: 30,
                      inputFormatters:
                          EmployeeInvitationFormRules.nameFormatters,
                      validator: EmployeeInvitationFormRules.name),
                  const SizedBox(height: 12),
                  TextFormField(
                      controller: designation,
                      enabled: !saving,
                      textInputAction: TextInputAction.next,
                      decoration: input('Designation', Icons.work_outline),
                      maxLength: 20,
                      inputFormatters:
                          EmployeeInvitationFormRules.designationFormatters,
                      validator: EmployeeInvitationFormRules.designation),
                  const SizedBox(height: 12),
                  TextFormField(
                      controller: email,
                      enabled: !saving,
                      textInputAction: TextInputAction.next,
                      keyboardType: TextInputType.emailAddress,
                      maxLength: 40,
                      inputFormatters:
                          EmployeeInvitationFormRules.emailFormatters,
                      decoration: input('Email *', Icons.email_outlined),
                      validator: EmployeeInvitationFormRules.email),
                  const SizedBox(height: 12),
                  TextFormField(
                      controller: mobile,
                      enabled: !saving,
                      textInputAction: TextInputAction.done,
                      keyboardType: TextInputType.number,
                      maxLength: 10,
                      inputFormatters:
                          EmployeeInvitationFormRules.mobileFormatters,
                      decoration: input('Mobile', Icons.phone_outlined),
                      validator: EmployeeInvitationFormRules.mobile),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<int>(
                      value: roleId,
                      isExpanded: true,
                      decoration: input(
                          'Select Employee Role *', Icons.shield_outlined),
                      hint: const Text('Select Employee Role'),
                      items: roles
                          .map((r) => DropdownMenuItem(
                              value: int.tryParse('${r['id']}'),
                              child: Text('${r['name']}')))
                          .toList(),
                      onChanged:
                          saving ? null : (v) => setState(() => roleId = v),
                      validator: (v) => v == null ? 'Select role' : null),
                  Align(
                      alignment: Alignment.centerRight,
                      child: TextButton.icon(
                          onPressed: saving
                              ? null
                              : () async {
                                  await context.push('/roles/new');
                                  if (businessId != null) {
                                    final r = await repo.roles(businessId!);
                                    if (mounted)
                                      setState(() => roles = r.data ?? []);
                                  }
                                },
                          icon: const Icon(Icons.add_moderator),
                          label: const Text('Create New Role'))),
                  const Text('Branch Assignment',
                      style: TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 6),
                  Card(
                      margin: EdgeInsets.zero,
                      color: wholeBusinessAccess
                          ? Theme.of(context)
                              .colorScheme
                              .primaryContainer
                              .withValues(alpha: .55)
                          : null,
                      child: CheckboxListTile(
                          key: const ValueKey('whole-business-access'),
                          value: wholeBusinessAccess,
                          secondary: const Icon(Icons.apartment_rounded),
                          title: const Text('Whole business',
                              style: TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: const Text(
                              'Assign access to every existing branch'),
                          onChanged: saving
                              ? null
                              : (v) => setState(() {
                                    wholeBusinessAccess = v == true;
                                    if (wholeBusinessAccess) branchIds.clear();
                                    branchError = null;
                                  }))),
                  if (!wholeBusinessAccess)
                    const Padding(
                        padding: EdgeInsets.fromLTRB(12, 12, 12, 2),
                        child: Text('Select branches',
                            style: TextStyle(fontWeight: FontWeight.w600))),
                  if (t.availableBranches.isEmpty)
                    const Padding(
                        padding: EdgeInsets.all(12),
                        child: Text('No branches available.')),
                  ...t.availableBranches.map((b) => CheckboxListTile(
                      value: branchIds.contains(b.id),
                      enabled: !wholeBusinessAccess && !saving,
                      title: Text(b.name),
                      subtitle: Text(b.code ?? ''),
                      onChanged: saving || wholeBusinessAccess
                          ? null
                          : (v) => setState(() {
                                v == true
                                    ? branchIds.add(b.id)
                                    : branchIds.remove(b.id);
                                branchError = null;
                              }))),
                  if (branchError != null)
                    Padding(
                        padding: const EdgeInsets.fromLTRB(12, 4, 12, 0),
                        child: Text(branchError!,
                            style: TextStyle(
                                color: Theme.of(context).colorScheme.error,
                                fontSize: 12))),
                  const SizedBox(height: 16),
                  SizedBox(
                      height: 50,
                      child: ElevatedButton.icon(
                          onPressed: saving ? null : submit,
                          icon: saving
                              ? const SizedBox.square(
                                  dimension: 20,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white))
                              : const Icon(Icons.person_add),
                          label:
                              Text(saving ? 'Sending...' : 'Send Invitation')))
                ])));
  }
}

class LiveRolesScreen extends ConsumerStatefulWidget {
  const LiveRolesScreen({super.key});
  @override
  ConsumerState<LiveRolesScreen> createState() => _LiveRolesScreenState();
}

class _LiveRolesScreenState extends ConsumerState<LiveRolesScreen> {
  final repo = TeamRepository();
  List<Map<String, dynamic>> roles = [];
  String? businessId;
  bool loading = true;
  @override
  void initState() {
    super.initState();
    Future.microtask(load);
  }

  Future<void> load() async {
    await ref.read(tenantProvider.notifier).fetchBusinesses();
    final s = ref.read(tenantProvider),
        b = s.activeBusiness ??
            (s.availableBusinesses.isEmpty
                ? null
                : s.availableBusinesses.first);
    if (b == null) {
      if (mounted) setState(() => loading = false);
      return;
    }
    businessId = b.id;
    final r = await repo.roles(b.id);
    if (mounted)
      setState(() {
        roles = r.data ?? [];
        loading = false;
      });
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(authProvider).user;
    final canCreate =
        user?.hasAnyPermission(['roles.create', 'roles.manage']) ?? false;
    final canUpdate =
        user?.hasAnyPermission(['roles.update', 'roles.manage']) ?? false;
    return Scaffold(
        appBar: AppBar(title: const Text('Roles & Permissions')),
        floatingActionButton: canCreate
            ? FloatingActionButton.extended(
                onPressed: () async {
                  await context.push('/roles/new');
                  load();
                },
                icon: const Icon(Icons.add_moderator),
                label: const Text('Create Role'))
            : null,
        body: loading
            ? const Center(child: CircularProgressIndicator())
            : roles.isEmpty
                ? const Center(child: Text('No roles found.'))
                : RefreshIndicator(
                    onRefresh: load,
                    child: ListView.builder(
                        padding: const EdgeInsets.all(14),
                        itemCount: roles.length,
                        itemBuilder: (c, i) {
                          final r = roles[i];
                          final isSystem =
                              r['is_system'] == true || r['is_system'] == 1;
                          return Card(
                              child: ListTile(
                                  leading: Icon(isSystem
                                      ? Icons.verified_user
                                      : Icons.shield_outlined),
                                  title: Text('${r['name']}',
                                      style: const TextStyle(
                                          fontWeight: FontWeight.bold)),
                                  subtitle: Text(
                                      '${r['description'] ?? 'No description'}\n${isSystem ? 'Fixed common role' : '${r['scope_type'] == 'branch' ? 'Branch: ${r['branch_name'] ?? 'Selected branch'}' : 'Business-wide'} custom role'} • ${r['permission_count'] ?? 0} permissions • ${r['user_count'] ?? 0} users'),
                                  isThreeLine: true,
                                  trailing: isSystem
                                      ? const Chip(
                                          label: Text('Fixed',
                                              style: TextStyle(fontSize: 10)))
                                      : canUpdate
                                          ? const Icon(Icons.edit_outlined)
                                          : null,
                                  onTap: canUpdate && !isSystem
                                      ? () async {
                                          await context.push(
                                            '/roles/edit/${r['id']}',
                                            extra: r,
                                          );
                                          load();
                                        }
                                      : null));
                        })));
  }
}

class LiveCreateRoleScreen extends ConsumerStatefulWidget {
  final Map<String, dynamic>? initialRole;
  const LiveCreateRoleScreen({super.key, this.initialRole});
  @override
  ConsumerState<LiveCreateRoleScreen> createState() =>
      _LiveCreateRoleScreenState();
}

class _LiveCreateRoleScreenState extends ConsumerState<LiveCreateRoleScreen> {
  final repo = TeamRepository(), key = GlobalKey<FormState>();
  final name = TextEditingController(), description = TextEditingController();
  List<Map<String, dynamic>> groups = [];
  final selected = <int>{};
  String scope = 'business';
  String? branchId;
  bool loading = true, saving = false;
  @override
  void initState() {
    super.initState();
    final role = widget.initialRole;
    if (role != null) {
      name.text = '${role['name'] ?? ''}';
      description.text = '${role['description'] ?? ''}';
      scope = '${role['scope_type'] ?? 'business'}';
      branchId = role['branch_public_id']?.toString();
      selected.addAll((role['permission_ids'] as List? ?? [])
          .map((id) => int.tryParse('$id'))
          .whereType<int>());
    }
    Future.microtask(load);
  }

  @override
  void dispose() {
    name.dispose();
    description.dispose();
    super.dispose();
  }

  Future<void> load() async {
    final r = await repo.permissions();
    if (mounted)
      setState(() {
        groups = r.data ?? [];
        loading = false;
      });
  }

  Future<void> save() async {
    if (!key.currentState!.validate()) return;
    final b = ref.read(tenantProvider).activeBusiness;
    if (b == null) return;
    setState(() => saving = true);
    try {
      final existing = widget.initialRole;
      final r = existing == null
          ? await repo.createRole(
              businessId: b.id,
              name: name.text,
              scopeType: scope,
              permissionIds: selected.toList(),
              branchId: branchId,
              description: description.text)
          : await repo.updateRole(
              businessId: b.id,
              roleId: int.parse('${existing['id']}'),
              name: name.text,
              scopeType: scope,
              permissionIds: selected.toList(),
              branchId: branchId,
              description: description.text);
      if (!r.success) throw Exception(r.message);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(existing == null
              ? 'Custom role created.'
              : 'Role permissions updated.'),
          backgroundColor: Colors.green));
      context.pop();
    } catch (e) {
      if (mounted)
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
            content: Text(e.toString().replaceFirst('Exception: ', '')),
            backgroundColor: Colors.red));
    } finally {
      if (mounted) setState(() => saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(
          title: Text(widget.initialRole == null
              ? 'Create Custom Role'
              : 'Edit Role Permissions')),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : Form(
              key: key,
              child: ListView(padding: const EdgeInsets.all(16), children: [
                TextFormField(
                    controller: name,
                    decoration: input('Role Name *', Icons.badge_outlined),
                    validator: (v) => v == null || v.trim().isEmpty
                        ? 'Role name required'
                        : null),
                const SizedBox(height: 12),
                TextFormField(
                    controller: description,
                    maxLines: 3,
                    decoration: input('Description', Icons.notes)),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                    value: scope,
                    decoration: input('Access Scope', Icons.account_tree),
                    items: const [
                      DropdownMenuItem(
                          value: 'business', child: Text('Business-wide')),
                      DropdownMenuItem(
                          value: 'branch', child: Text('Branch-specific'))
                    ],
                    onChanged: saving
                        ? null
                        : (v) => setState(() {
                              scope = v!;
                              if (scope == 'business') branchId = null;
                            })),
                if (scope == 'branch') ...[
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    value: branchId,
                    decoration:
                        input('Branch *', Icons.store_mall_directory_outlined),
                    items: ref
                        .watch(tenantProvider)
                        .availableBranches
                        .where((b) => b.isActive)
                        .map((b) =>
                            DropdownMenuItem(value: b.id, child: Text(b.name)))
                        .toList(),
                    validator: (v) => scope == 'branch' && v == null
                        ? 'Select a branch'
                        : null,
                    onChanged:
                        saving ? null : (v) => setState(() => branchId = v),
                  ),
                ],
                const SizedBox(height: 16),
                const Text('Permissions',
                    style:
                        TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                ...groups.expand((g) {
                  final ps = (g['permissions'] as List? ?? []).whereType<Map>();
                  return [
                    Padding(
                        padding: const EdgeInsets.only(top: 14),
                        child: Text('${g['module']}',
                            style: const TextStyle(
                                fontWeight: FontWeight.bold,
                                color: Colors.blue))),
                    ...ps.map((p) {
                      final id = int.tryParse('${p['id']}')!;
                      return CheckboxListTile(
                          value: selected.contains(id),
                          title: Text('${p['name']}'),
                          subtitle: Text('${p['description'] ?? ''}'),
                          onChanged: saving
                              ? null
                              : (v) => setState(() {
                                    v == true
                                        ? selected.add(id)
                                        : selected.remove(id);
                                  }));
                    })
                  ];
                }),
                const SizedBox(height: 18),
                SizedBox(
                    height: 50,
                    child: ElevatedButton.icon(
                        onPressed: saving ? null : save,
                        icon: const Icon(Icons.save),
                        label: Text(saving
                            ? 'Saving...'
                            : widget.initialRole == null
                                ? 'Create Role'
                                : 'Save Permissions')))
              ])));
}

InputDecoration input(String label, IconData icon) => InputDecoration(
    labelText: label,
    prefixIcon: Icon(icon),
    border: const OutlineInputBorder());
