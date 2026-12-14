import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/lead_repository.dart';

class CreateLeadScreen extends ConsumerStatefulWidget {
  const CreateLeadScreen({super.key});
  @override
  ConsumerState<CreateLeadScreen> createState() => _CreateLeadScreenState();
}

class _CreateLeadScreenState extends ConsumerState<CreateLeadScreen> {
  final form = GlobalKey<FormState>();
  final repo = LeadRepository();
  final first = TextEditingController(), last = TextEditingController();
  final email = TextEditingController(), mobile = TextEditingController();
  final company = TextEditingController(),
      requirement = TextEditingController();
  final budgetMin = TextEditingController(),
      budgetMax = TextEditingController();
  final location = TextEditingController();
  Map<String, dynamic> options = {};
  String? pipelineId, assignedToId;
  int? stageId, statusId, sourceId;
  String priority = 'NORMAL';
  DateTime? expectedPurchase, nextFollowUp;
  bool loading = true, saving = false;

  List<Map<String, dynamic>> _items(String key) => (options[key] as List? ?? [])
      .map((e) => Map<String, dynamic>.from(e as Map))
      .toList();

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return setState(() => loading = false);
    try {
      final response = await repo.getFilterOptions(business.id);
      if (!mounted) return;
      final data = response.data ?? {};
      final pipelines = (data['pipelines'] as List? ?? []).cast<Map>();
      final statuses = (data['statuses'] as List? ?? []).cast<Map>();
      final sources = (data['sources'] as List? ?? []).cast<Map>();
      setState(() {
        options = data;
        pipelineId =
            pipelines.isEmpty ? null : pipelines.first['public_id']?.toString();
        statusId = statuses.isEmpty ? null : statuses.first['id'] as int?;
        sourceId = sources
                .where((e) => e['code'] == 'manual')
                .firstOrNull?['id'] as int? ??
            (sources.isEmpty ? null : sources.first['id'] as int?);
        _selectFirstStage();
        loading = false;
      });
    } catch (error) {
      if (mounted) {
        setState(() => loading = false);
        _error(error);
      }
    }
  }

  void _selectFirstStage() {
    final pipeline = _items('pipelines')
        .where((e) => e['public_id']?.toString() == pipelineId)
        .firstOrNull;
    final internalId = pipeline?['id'];
    final stages =
        _items('stages').where((e) => e['pipeline_id'] == internalId).toList();
    stageId = stages.isEmpty ? null : stages.first['id'] as int?;
  }

  Future<void> _pickDate(bool followUp) async {
    final date = await showDatePicker(
        context: context,
        firstDate: DateTime.now(),
        lastDate: DateTime.now().add(const Duration(days: 1825)),
        initialDate: DateTime.now());
    if (date != null) {
      setState(() => followUp ? nextFollowUp = date : expectedPurchase = date);
    }
  }

  Future<void> save() async {
    if (!form.currentState!.validate()) return;
    final tenant = ref.read(tenantProvider);
    final business = tenant.activeBusiness;
    if (business == null) return _error('Select a business first.');
    setState(() => saving = true);
    try {
      final response = await repo.createLead(
        businessId: business.id,
        firstName: first.text,
        lastName: last.text,
        email: email.text,
        mobile: mobile.text,
        companyName: company.text,
        requirement: requirement.text,
        branchId: tenant.activeBranch?.id,
        pipelineId: pipelineId,
        stageId: stageId,
        statusId: statusId,
        sourceId: sourceId,
        assignedToId: assignedToId,
        budgetMin: double.tryParse(budgetMin.text),
        budgetMax: double.tryParse(budgetMax.text),
        location: location.text,
        expectedPurchaseAt: expectedPurchase?.toIso8601String(),
        priority: priority,
        nextFollowUp: nextFollowUp?.toIso8601String(),
      );
      if (!mounted) return;
      final created = response.data ?? <String, dynamic>{};
      final duplicates = (created['possible_duplicates'] as List? ?? [])
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList();
      if (duplicates.isEmpty) {
        context.pop(true);
      } else {
        await _showDuplicateWarning(
          businessId: business.id,
          createdLeadId: '${created['id'] ?? created['public_id']}',
          duplicates: duplicates,
        );
      }
    } catch (error) {
      if (mounted) _error(error);
    } finally {
      if (mounted) setState(() => saving = false);
    }
  }

  Future<void> _showDuplicateWarning({
    required String businessId,
    required String createdLeadId,
    required List<Map<String, dynamic>> duplicates,
  }) async {
    final choice = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const CircleAvatar(
              radius: 24,
              backgroundColor: Color(0xFFFFF3CD),
              child: Icon(Icons.people_alt_outlined, color: Color(0xFF9A6700)),
            ),
            const SizedBox(height: 10),
            const Text('Possible duplicate',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
            const SizedBox(height: 6),
            const Text(
              'This lead was created and not blocked. Compare the matching records, keep both, or merge them.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Color(0xFF64748B)),
            ),
            const SizedBox(height: 14),
            Flexible(
              child: ListView.separated(
                shrinkWrap: true,
                itemCount: duplicates.length,
                separatorBuilder: (_, __) => const SizedBox(height: 8),
                itemBuilder: (_, index) {
                  final duplicate = duplicates[index];
                  final id = '${duplicate['id']}';
                  final matches = (duplicate['matched_on'] as List? ?? [])
                      .map((item) => item.toString())
                      .join(' + ');
                  return Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFFBEB),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFFACC15)),
                    ),
                    child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('${duplicate['name'] ?? 'Existing lead'}',
                              style:
                                  const TextStyle(fontWeight: FontWeight.w800)),
                          const SizedBox(height: 3),
                          Text(
                            '${duplicate['email'] ?? 'No email'} • ${duplicate['mobile'] ?? 'No mobile'}',
                            style: const TextStyle(
                                color: Color(0xFF64748B), fontSize: 12),
                          ),
                          const SizedBox(height: 3),
                          Text('Matched on $matches',
                              style: const TextStyle(
                                  color: Color(0xFF9A6700),
                                  fontWeight: FontWeight.w700,
                                  fontSize: 12)),
                          const SizedBox(height: 9),
                          Row(children: [
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () =>
                                    Navigator.pop(sheetContext, 'view:$id'),
                                icon: const Icon(Icons.visibility_outlined,
                                    size: 18),
                                label: const Text('View existing'),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: FilledButton.icon(
                                onPressed: () =>
                                    Navigator.pop(sheetContext, 'merge:$id'),
                                icon: const Icon(Icons.merge_type_rounded,
                                    size: 18),
                                label: const Text('Merge'),
                              ),
                            ),
                          ]),
                        ]),
                  );
                },
              ),
            ),
            const SizedBox(height: 12),
            TextButton(
              onPressed: () => Navigator.pop(sheetContext, 'keep'),
              child: const Text('Keep both leads'),
            ),
          ]),
        ),
      ),
    );
    if (!mounted) return;
    if (choice == null || choice == 'keep') {
      context.pop(true);
      return;
    }

    final separator = choice.indexOf(':');
    final action = choice.substring(0, separator);
    final targetId = choice.substring(separator + 1);
    if (action == 'view') {
      context.pushReplacement('/leads/detail/$targetId');
      return;
    }

    try {
      await repo.mergeLead(
        businessId: businessId,
        sourceLeadId: createdLeadId,
        targetLeadId: targetId,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Leads merged successfully.')),
      );
      context.pushReplacement('/leads/detail/$targetId');
    } catch (error) {
      if (mounted) _error(error);
    }
  }

  void _error(Object error) => ScaffoldMessenger.of(context)
      .showSnackBar(SnackBar(content: Text(error.toString())));
  InputDecoration _dec(String label) => InputDecoration(
      labelText: label,
      border: const OutlineInputBorder(),
      filled: true,
      fillColor: Colors.white);

  @override
  void dispose() {
    for (final c in [
      first,
      last,
      email,
      mobile,
      company,
      requirement,
      budgetMin,
      budgetMax,
      location
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xFFF7F9FC),
        appBar: DhanodeAuthenticatedHeader(
            title: 'Add Lead', showScopeFilters: true, onScopeChanged: _load),
        body: loading
            ? const Center(child: CircularProgressIndicator())
            : Form(
                key: form,
                child: ListView(padding: const EdgeInsets.all(16), children: [
                  const Text('Contact details',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),
                  Row(children: [
                    Expanded(
                        child: TextFormField(
                            controller: first,
                            decoration: _dec('First name *'),
                            validator: (v) => v == null || v.trim().isEmpty
                                ? 'Required'
                                : null)),
                    const SizedBox(width: 10),
                    Expanded(
                        child: TextFormField(
                            controller: last, decoration: _dec('Last name')))
                  ]),
                  const SizedBox(height: 10),
                  TextFormField(
                      controller: mobile,
                      keyboardType: TextInputType.phone,
                      inputFormatters: [
                        FilteringTextInputFormatter.digitsOnly,
                        LengthLimitingTextInputFormatter(15),
                      ],
                      decoration: _dec('Mobile *'),
                      validator: (value) {
                        final digits = value?.trim() ?? '';
                        if (digits.isEmpty) return 'Mobile is required';
                        if (!RegExp(r'^(91)?[0-9]{10}$').hasMatch(digits)) {
                          return 'Enter a 10-digit mobile number';
                        }
                        return null;
                      }),
                  const SizedBox(height: 10),
                  TextFormField(
                      controller: email,
                      keyboardType: TextInputType.emailAddress,
                      decoration: _dec('Email (optional)'),
                      validator: (value) {
                        final address = value?.trim() ?? '';
                        if (address.isEmpty) return null;
                        return RegExp(r'^[^@]+@[^@]+[.][^@]+$')
                                .hasMatch(address)
                            ? null
                            : 'Enter a valid email';
                      }),
                  const SizedBox(height: 10),
                  TextFormField(
                      controller: company,
                      decoration: _dec('Company / organization')),
                  const SizedBox(height: 18),
                  const Text('Opportunity details',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),
                  TextFormField(
                      controller: requirement,
                      minLines: 3,
                      maxLines: 6,
                      decoration: _dec('Requirement / enquiry *'),
                      validator: (v) => v == null || v.trim().isEmpty
                          ? 'Requirement is required'
                          : null),
                  const SizedBox(height: 10),
                  TextFormField(
                      controller: location,
                      decoration: _dec('Location / service area')),
                  const SizedBox(height: 10),
                  Row(children: [
                    Expanded(
                        child: TextFormField(
                            controller: budgetMin,
                            keyboardType: TextInputType.number,
                            decoration: _dec('Minimum budget'))),
                    const SizedBox(width: 10),
                    Expanded(
                        child: TextFormField(
                            controller: budgetMax,
                            keyboardType: TextInputType.number,
                            decoration: _dec('Maximum budget')))
                  ]),
                  const SizedBox(height: 18),
                  const Text('Source & assignment',
                      style:
                          TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),
                  Row(children: [
                    Expanded(
                        child: DropdownButtonFormField<int>(
                            initialValue: statusId,
                            decoration: _dec('Status *'),
                            items: _items('statuses')
                                .map((e) => DropdownMenuItem(
                                    value: e['id'] as int?,
                                    child: Text('${e['name']}')))
                                .toList(),
                            onChanged: (v) => setState(() => statusId = v))),
                    const SizedBox(width: 10),
                    Expanded(
                        child: DropdownButtonFormField<int>(
                            initialValue: sourceId,
                            decoration: _dec('Source *'),
                            items: _items('sources')
                                .map((e) => DropdownMenuItem(
                                    value: e['id'] as int?,
                                    child: Text('${e['name']}')))
                                .toList(),
                            onChanged: (v) => setState(() => sourceId = v)))
                  ]),
                  const SizedBox(height: 10),
                  Row(children: [
                    Expanded(
                        child: DropdownButtonFormField<String>(
                            initialValue: priority,
                            decoration: _dec('Priority'),
                            items: _items('priorities')
                                .map((e) => DropdownMenuItem(
                                    value: e['code']?.toString(),
                                    child: Text('${e['name']}')))
                                .toList(),
                            onChanged: (v) =>
                                setState(() => priority = v ?? 'NORMAL'))),
                    const SizedBox(width: 10),
                    Expanded(
                        child: DropdownButtonFormField<String>(
                            initialValue: assignedToId,
                            decoration: _dec('Assign to'),
                            items: [
                              const DropdownMenuItem<String>(
                                  value: null, child: Text('Unassigned')),
                              ..._items('employees').map((e) =>
                                  DropdownMenuItem(
                                      value: e['id']?.toString(),
                                      child: Text('${e['name']}')))
                            ],
                            onChanged: (v) => setState(() => assignedToId = v)))
                  ]),
                  const SizedBox(height: 10),
                  Row(children: [
                    Expanded(
                        child: OutlinedButton.icon(
                            onPressed: () => _pickDate(false),
                            icon: const Icon(Icons.event_outlined),
                            label: Text(expectedPurchase == null
                                ? 'Expected purchase'
                                : '${expectedPurchase!.day}/${expectedPurchase!.month}/${expectedPurchase!.year}'))),
                    const SizedBox(width: 10),
                    Expanded(
                        child: OutlinedButton.icon(
                            onPressed: () => _pickDate(true),
                            icon: const Icon(Icons.alarm_outlined),
                            label: Text(nextFollowUp == null
                                ? 'Next follow-up'
                                : '${nextFollowUp!.day}/${nextFollowUp!.month}/${nextFollowUp!.year}')))
                  ]),
                  const SizedBox(height: 22),
                  SizedBox(
                      height: 52,
                      child: FilledButton.icon(
                          onPressed: saving ? null : save,
                          icon: saving
                              ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white))
                              : const Icon(Icons.person_add_alt_1),
                          label:
                              Text(saving ? 'Creating lead…' : 'Create Lead'))),
                  const SizedBox(height: 24),
                ]),
              ),
      );
}
