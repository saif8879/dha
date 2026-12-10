import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/lead_model.dart';
import '../../data/lead_repository.dart';

class DynamicLeadKanbanScreen extends ConsumerStatefulWidget {
  const DynamicLeadKanbanScreen({super.key});
  @override
  ConsumerState<DynamicLeadKanbanScreen> createState() =>
      _DynamicLeadKanbanScreenState();
}

class _DynamicLeadKanbanScreenState
    extends ConsumerState<DynamicLeadKanbanScreen> {
  final _repo = LeadRepository();
  List<LeadModel> _leads = [];
  List<Map<String, dynamic>> _stages = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    final tenant = ref.read(tenantProvider),
        business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return setState(() => _loading = false);
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        _repo.getLeads(
            businessId: business.id, branchId: tenant.activeBranch?.id),
        _repo.getFilterOptions(business.id)
      ]);
      if (!mounted) return;
      setState(() {
        _leads = results[0].data as List<LeadModel>? ?? [];
        final options = results[1].data as Map<String, dynamic>? ?? {};
        _stages = (options['stages'] as List? ?? [])
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList();
        _loading = false;
      });
    } catch (error) {
      if (mounted)
        setState(() {
          _loading = false;
          _error = error.toString();
        });
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xFFF7F9FC),
        appBar: DhanodeAuthenticatedHeader(
            title: 'Lead Pipeline',
            showScopeFilters: true,
            onScopeChanged: _load),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(
                    child: FilledButton(onPressed: _load, child: Text(_error!)))
                : RefreshIndicator(
                    onRefresh: _load,
                    child: _stages.isEmpty
                        ? ListView(children: const [
                            SizedBox(height: 180),
                            Center(
                                child: Text('No pipeline stages configured.'))
                          ])
                        : ListView.builder(
                            scrollDirection: Axis.horizontal,
                            padding: const EdgeInsets.all(12),
                            itemCount: _stages.length,
                            itemBuilder: (_, index) {
                              final stage = _stages[index];
                              final leads = _leads
                                  .where((l) => l.stage == stage['code'])
                                  .toList();
                              return SizedBox(
                                  width: 285,
                                  child: Card(
                                      child: Column(children: [
                                    Container(
                                        width: double.infinity,
                                        padding: const EdgeInsets.all(12),
                                        decoration: const BoxDecoration(
                                            color: Color(0xFFEFF6FF),
                                            borderRadius: BorderRadius.vertical(
                                                top: Radius.circular(12))),
                                        child: Row(children: [
                                          Expanded(
                                              child: Text('${stage['name']}',
                                                  style: const TextStyle(
                                                      fontWeight:
                                                          FontWeight.w800))),
                                          CircleAvatar(
                                              radius: 13,
                                              child: Text('${leads.length}',
                                                  style: const TextStyle(
                                                      fontSize: 11)))
                                        ])),
                                    Expanded(
                                        child: leads.isEmpty
                                            ? const Center(
                                                child: Text('No leads'))
                                            : ListView.builder(
                                                padding:
                                                    const EdgeInsets.all(8),
                                                itemCount: leads.length,
                                                itemBuilder: (_, i) {
                                                  final lead = leads[i];
                                                  return Card(
                                                      child: ListTile(
                                                          onTap: () => context.push(
                                                              '/leads/detail/${lead.id}'),
                                                          title: Text(lead.name,
                                                              style: const TextStyle(
                                                                  fontWeight:
                                                                      FontWeight
                                                                          .w700)),
                                                          subtitle: Text(
                                                              '${lead.companyName ?? lead.requirement ?? 'No details'}\n${lead.assignedToName ?? 'Unassigned'}'),
                                                          trailing: Text(
                                                              '${(lead.aiScore ?? 0).round()}')));
                                                })),
                                  ])));
                            },
                          )),
      );
}
