import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/lead_repository.dart';

class DynamicLeadAssignmentScreen extends ConsumerStatefulWidget {
  const DynamicLeadAssignmentScreen({super.key, required this.leadId});
  final String leadId;

  @override
  ConsumerState<DynamicLeadAssignmentScreen> createState() =>
      _DynamicLeadAssignmentScreenState();
}

class _DynamicLeadAssignmentScreenState
    extends ConsumerState<DynamicLeadAssignmentScreen> {
  final _repo = LeadRepository();
  final _search = TextEditingController();
  Map<String, dynamic>? _lead, _selected;
  List<Map<String, dynamic>> _employees = [];
  bool _loading = true, _saving = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      return setState(() {
        _loading = false;
        _error = 'Select a business first.';
      });
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        _repo.getLeadFullDetails(
            businessId: business.id, leadId: widget.leadId),
        _repo.getEligibleEmployees(
            businessId: business.id, leadId: widget.leadId),
      ]);
      final lead = results[0].data as Map<String, dynamic>;
      final employees = results[1].data as List<Map<String, dynamic>>;
      final assigned = '${lead['assigned_to_id'] ?? ''}';
      if (mounted) {
        setState(() {
          _lead = lead;
          _employees = employees;
          _selected =
              employees.where((e) => '${e['id']}' == assigned).firstOrNull ??
                  (employees.isEmpty ? null : employees.first);
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = e.toString();
        });
      }
    }
  }

  Future<void> _assign() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _selected == null) return;
    setState(() => _saving = true);
    try {
      await _repo.assignLead(
          businessId: business.id,
          leadId: widget.leadId,
          userId: '${_selected!['id']}');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text('Lead assigned to ${_selected!['name']}'),
          backgroundColor: const Color(0xFF10B981)));
      context.pop(true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  List<Map<String, dynamic>> get _visible {
    final term = _search.text.trim().toLowerCase();
    if (term.isEmpty) return _employees;
    return _employees
        .where((e) => '${e['name']} ${e['designation']} ${e['role']}'
            .toLowerCase()
            .contains(term))
        .toList();
  }

  bool get _canAddEmployee =>
      ref.watch(authProvider).user?.hasAnyPermission(
        ['employees.create', 'employees.manage'],
      ) ??
      false;

  Future<void> _addEmployee() async {
    final originalBusiness = ref.read(tenantProvider).activeBusiness;
    await context.push('/employees/invite');
    if (!mounted) return;
    if (originalBusiness != null &&
        ref.read(tenantProvider).activeBusiness?.id != originalBusiness.id) {
      await ref.read(tenantProvider.notifier).selectBusiness(originalBusiness);
      if (!mounted) return;
    }
    await _load();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xFFF7F9FC),
        appBar: DhanodeAuthenticatedHeader(
            title: 'Assign Lead', showScopeFilters: false),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(
                    child: Column(mainAxisSize: MainAxisSize.min, children: [
                    Text(_error!, textAlign: TextAlign.center),
                    const SizedBox(height: 10),
                    FilledButton(onPressed: _load, child: const Text('Retry'))
                  ]))
                : RefreshIndicator(
                    onRefresh: _load,
                    child:
                        ListView(padding: const EdgeInsets.all(16), children: [
                      _leadCard(),
                      const SizedBox(height: 16),
                      TextField(
                          controller: _search,
                          onChanged: (_) => setState(() {}),
                          decoration: InputDecoration(
                              prefixIcon: const Icon(Icons.search),
                              hintText: 'Search team member',
                              filled: true,
                              fillColor: Colors.white,
                              border: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(14),
                                  borderSide: BorderSide.none))),
                      if (_canAddEmployee) ...[
                        const SizedBox(height: 12),
                        LeadAssignmentAddEmployeeCard(
                          onPressed: _addEmployee,
                        ),
                      ],
                      const SizedBox(height: 16),
                      Row(children: [
                        const Expanded(
                            child: Text('Eligible team members',
                                style: TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800))),
                        Text('${_visible.length}',
                            style: const TextStyle(
                                color: Color(0xFF0D6EFD),
                                fontWeight: FontWeight.bold))
                      ]),
                      const SizedBox(height: 10),
                      if (_visible.isEmpty)
                        const Padding(
                            padding: EdgeInsets.symmetric(vertical: 60),
                            child: Center(
                                child: Text(
                                    'No eligible active employees found for this branch.')))
                      else
                        ..._visible.map(_employeeCard),
                      const SizedBox(height: 90),
                    ])),
        bottomNavigationBar: _loading || _error != null
            ? null
            : SafeArea(
                child: Padding(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 14),
                    child: FilledButton.icon(
                        onPressed:
                            _selected == null || _saving ? null : _assign,
                        icon: _saving
                            ? const SizedBox.square(
                                dimension: 18,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2, color: Colors.white))
                            : const Icon(Icons.person_add_alt_1),
                        label: Text(_selected == null
                            ? 'Select an employee'
                            : 'Assign to ${_selected!['name']}'),
                        style: FilledButton.styleFrom(
                            minimumSize: const Size.fromHeight(52),
                            backgroundColor: const Color(0xFF0D6EFD))))),
      );

  Widget _leadCard() {
    final name = '${_lead?['name'] ?? 'Lead'}';
    return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
            gradient: const LinearGradient(
                colors: [Color(0xFF082653), Color(0xFF124A91)]),
            borderRadius: BorderRadius.circular(18)),
        child: Row(children: [
          CircleAvatar(
              radius: 24,
              backgroundColor: Colors.white,
              child: Text(name.isEmpty ? '?' : name[0].toUpperCase(),
                  style: const TextStyle(
                      color: Color(0xFF0D6EFD), fontWeight: FontWeight.w900))),
          const SizedBox(width: 12),
          Expanded(
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                Text(name,
                    style: const TextStyle(
                        color: Colors.white,
                        fontSize: 17,
                        fontWeight: FontWeight.w800)),
                const SizedBox(height: 3),
                Text('${_lead?['requirement'] ?? 'No requirement'}',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: Colors.white70, fontSize: 12))
              ])),
          Column(children: [
            Text('${_lead?['ai_score'] ?? 0}',
                style: const TextStyle(
                    color: Color(0xFFFFD166),
                    fontSize: 18,
                    fontWeight: FontWeight.w900)),
            const Text('AI score',
                style: TextStyle(color: Colors.white70, fontSize: 10))
          ])
        ]));
  }

  Widget _employeeCard(Map<String, dynamic> employee) {
    final selected = '${_selected?['id']}' == '${employee['id']}';
    final name = '${employee['name'] ?? 'Team member'}';
    final active = int.tryParse('${employee['active_leads']}') ?? 0;
    return Padding(
        padding: const EdgeInsets.only(bottom: 10),
        child: InkWell(
            onTap: () => setState(() => _selected = employee),
            borderRadius: BorderRadius.circular(16),
            child: AnimatedContainer(
                duration: const Duration(milliseconds: 160),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                    color: selected ? const Color(0xFFEFF6FF) : Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                        color: selected
                            ? const Color(0xFF0D6EFD)
                            : const Color(0xFFE2E8F0),
                        width: selected ? 2 : 1)),
                child: Column(children: [
                  Row(children: [
                    CircleAvatar(
                        backgroundColor: const Color(0xFFDBEAFE),
                        child: Text(name.isEmpty ? '?' : name[0].toUpperCase(),
                            style: const TextStyle(
                                color: Color(0xFF0D6EFD),
                                fontWeight: FontWeight.bold))),
                    const SizedBox(width: 12),
                    Expanded(
                        child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                          Text(name,
                              style: const TextStyle(
                                  fontWeight: FontWeight.w800, fontSize: 14)),
                          Text(
                              '${employee['designation'] ?? employee['role'] ?? 'Employee'}',
                              style: const TextStyle(
                                  color: Color(0xFF64748B), fontSize: 12))
                        ])),
                    if (selected)
                      const Icon(Icons.check_circle, color: Color(0xFF0D6EFD))
                  ]),
                  const Divider(height: 20),
                  Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        _stat('${employee['match_score'] ?? 0}%', 'Match'),
                        _stat('$active', 'Active leads'),
                        _stat('${employee['completed_assignments'] ?? 0}',
                            'Completed'),
                        _stat(active < 10 ? 'Available' : 'Busy', 'Capacity')
                      ])
                ]))));
  }

  Widget _stat(String value, String label) => Column(children: [
        Text(value,
            style: const TextStyle(
                color: Color(0xFF0D6EFD),
                fontSize: 11.5,
                fontWeight: FontWeight.w800)),
        Text(label,
            style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 9.5))
      ]);
}

class LeadAssignmentAddEmployeeCard extends StatelessWidget {
  const LeadAssignmentAddEmployeeCard({
    super.key,
    required this.onPressed,
  });

  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) => Container(
        key: const ValueKey('assign-lead-add-employee-card'),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: const Color(0xFFEFF6FF),
          borderRadius: BorderRadius.circular(15),
          border: Border.all(color: const Color(0xFFBFDBFE)),
        ),
        child: Row(children: [
          Container(
            padding: const EdgeInsets.all(9),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(11),
            ),
            child: const Icon(Icons.person_add_alt_1_rounded,
                color: Color(0xFF0D6EFD), size: 21),
          ),
          const SizedBox(width: 10),
          const Expanded(
            child:
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('Add employee',
                  style: TextStyle(
                      color: Color(0xFF0C2348),
                      fontSize: 13,
                      fontWeight: FontWeight.w800)),
              SizedBox(height: 2),
              Text('Invite a team member, then assign leads after they join.',
                  style: TextStyle(color: Color(0xFF64748B), fontSize: 9.5)),
            ]),
          ),
          const SizedBox(width: 8),
          OutlinedButton.icon(
            key: const ValueKey('assign-lead-add-employee'),
            onPressed: onPressed,
            style: OutlinedButton.styleFrom(
              backgroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(horizontal: 10),
              minimumSize: const Size(0, 40),
              side: const BorderSide(color: Color(0xFF0D6EFD)),
            ),
            icon: const Icon(Icons.add_rounded, size: 16),
            label: const Text('Add', style: TextStyle(fontSize: 11)),
          ),
        ]),
      );
}
