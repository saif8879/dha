import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../../whatsapp/data/whatsapp_repository.dart';
import '../../data/lead_repository.dart';
import '../widgets/lead_chat_history_view.dart';

class DynamicLeadDetailScreen extends ConsumerStatefulWidget {
  const DynamicLeadDetailScreen({super.key, required this.leadId});
  final String leadId;
  @override
  ConsumerState<DynamicLeadDetailScreen> createState() =>
      _DynamicLeadDetailScreenState();
}

class _DynamicLeadDetailScreenState
    extends ConsumerState<DynamicLeadDetailScreen>
    with SingleTickerProviderStateMixin {
  final _repo = LeadRepository();
  final _whatsAppRepo = WhatsAppRepository();
  final _remark = TextEditingController();
  late final TabController _tabs;
  Map<String, dynamic>? _lead;
  List<Map<String, dynamic>> _chatMessages = [];
  bool _loading = true, _savingRemark = false, _merging = false;
  bool _chatLoading = false, _chatLoaded = false;
  String? _error;
  String? _chatError;

  @override
  void initState() {
    super.initState();
    _tabs = TabController(length: 5, vsync: this);
    _tabs.addListener(_onTabChanged);
    Future.microtask(_load);
  }

  void _onTabChanged() {
    if (!_tabs.indexIsChanging && _tabs.index == 1) {
      _loadChats();
    }
  }

  @override
  void dispose() {
    _tabs.removeListener(_onTabChanged);
    _tabs.dispose();
    _remark.dispose();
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
      final response = await _repo.getLeadFullDetails(
          businessId: business.id, leadId: widget.leadId);
      if (mounted) {
        setState(() {
          _lead = response.data;
          _loading = false;
          _chatLoaded = false;
          _chatMessages = [];
          _chatError = null;
        });
        if (_tabs.index == 1) await _loadChats();
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = error.toString();
        });
      }
    }
  }

  String? get _conversationId {
    final direct = '${_lead?['conversation_id'] ?? ''}'.trim();
    if (direct.isNotEmpty) return direct;
    final conversation = _lead?['conversation'];
    if (conversation is Map) {
      final nested =
          '${conversation['public_id'] ?? conversation['id'] ?? ''}'.trim();
      if (nested.isNotEmpty) return nested;
    }
    return null;
  }

  int get _conversationUnread {
    final conversation = _lead?['conversation'];
    if (conversation is! Map) return 0;
    return int.tryParse('${conversation['unread_count'] ?? 0}') ?? 0;
  }

  Future<void> _loadChats({bool force = false}) async {
    if (_chatLoading || (_chatLoaded && !force)) return;
    final business = ref.read(tenantProvider).activeBusiness;
    final conversationId = _conversationId;
    if (business == null || conversationId == null) {
      if (mounted) {
        setState(() {
          _chatLoaded = true;
          _chatLoading = false;
          _chatMessages = [];
          _chatError = null;
        });
      }
      return;
    }
    setState(() {
      _chatLoading = true;
      _chatError = null;
    });
    try {
      final messages =
          await _whatsAppRepo.messages(business.id, conversationId);
      if (mounted) {
        setState(() {
          _chatMessages = messages;
          _chatLoaded = true;
          _chatLoading = false;
          final conversation = _lead?['conversation'];
          if (conversation is Map) conversation['unread_count'] = 0;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _chatLoaded = true;
          _chatLoading = false;
          _chatError = error.toString();
        });
      }
    }
  }

  Future<void> _addRemark() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _remark.text.trim().isEmpty) return;
    setState(() => _savingRemark = true);
    try {
      await _repo.addRemark(
          businessId: business.id,
          leadId: widget.leadId,
          remark: _remark.text.trim());
      _remark.clear();
      await _load();
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    } finally {
      if (mounted) setState(() => _savingRemark = false);
    }
  }

  Future<void> _updateStatus(String status, {String? reason}) async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return;
    try {
      await _repo.updateStatus(
        businessId: business.id,
        leadId: widget.leadId,
        status: status,
        reason: reason,
      );
      await _load();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Lead status updated successfully.')),
        );
      }
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    }
  }

  Future<void> _showStatusActions() async {
    final selected = await showModalBottomSheet<String>(
      context: context,
      showDragHandle: true,
      builder: (context) => SafeArea(
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          const ListTile(
              title: Text('Update lead status',
                  style: TextStyle(fontWeight: FontWeight.w800))),
          ListTile(
              leading: const Icon(Icons.thumb_down_alt_outlined,
                  color: Colors.orange),
              title: const Text('Not Interested'),
              onTap: () => Navigator.pop(context, 'not_interested')),
          ListTile(
              leading: const Icon(Icons.cancel_outlined, color: Colors.red),
              title: const Text('Rejected'),
              onTap: () => Navigator.pop(context, 'rejected')),
          const SizedBox(height: 8),
        ]),
      ),
    );
    if (selected != null) await _updateStatus(selected);
  }

  Future<void> _mergeInto(Map<String, dynamic> duplicate) async {
    final business = ref.read(tenantProvider).activeBusiness;
    final targetId = '${duplicate['id'] ?? ''}';
    if (business == null || targetId.isEmpty || _merging) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Merge these leads?'),
        content: Text(
          'This lead will be merged into ${duplicate['name'] ?? 'the selected existing lead'}. Contact details, activity, remarks and follow-ups will be preserved.',
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext, false),
              child: const Text('Cancel')),
          FilledButton.icon(
            onPressed: () => Navigator.pop(dialogContext, true),
            icon: const Icon(Icons.merge_type_rounded),
            label: const Text('Merge'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _merging = true);
    try {
      await _repo.mergeLead(
        businessId: business.id,
        sourceLeadId: widget.leadId,
        targetLeadId: targetId,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Leads merged successfully.')),
      );
      context.pushReplacement('/leads/detail/$targetId');
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    } finally {
      if (mounted) setState(() => _merging = false);
    }
  }

  String _text(String key, [String fallback = 'Not provided']) =>
      '${_lead?[key] ?? ''}'.trim().isEmpty ? fallback : '${_lead![key]}';
  List<Map<String, dynamic>> _list(String key) => (_lead?[key] as List? ?? [])
      .map((e) => Map<String, dynamic>.from(e as Map))
      .toList();
  String _date(dynamic value) {
    final d = DateTime.tryParse('$value');
    return d == null
        ? 'Not scheduled'
        : DateFormat('dd MMM yyyy, hh:mm a').format(d.toLocal());
  }

  String _money() {
    final min = _lead?['budget_min'],
        max = _lead?['budget_max'],
        currency = _lead?['currency'] ?? 'INR';
    if (min == null && max == null) return 'Not provided';
    if (min != null && max != null) {
      return '$currency ${NumberFormat('#,##0.##').format(min)} – ${NumberFormat('#,##0.##').format(max)}';
    }
    return '$currency ${NumberFormat('#,##0.##').format(max ?? min)}';
  }

  bool get _isClosed {
    if (_lead?['status_is_final'] == true || _lead?['status_is_final'] == 1) {
      return true;
    }
    final category = '${_lead?['status_category'] ?? ''}'.toLowerCase();
    final code = '${_lead?['status'] ?? ''}'
        .toLowerCase()
        .replaceAll(' ', '_')
        .replaceAll('-', '_');
    return category == 'won' ||
        category == 'lost' ||
        const {'won', 'converted', 'not_interested', 'rejected'}.contains(code);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xFFF7F9FC),
        appBar: DhanodeAuthenticatedHeader(
            title: 'Lead Details',
            showScopeFilters: false,
            actions: [
              IconButton(
                  onPressed: _load,
                  icon: const Icon(Icons.refresh, color: Colors.white))
            ]),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
                ? Center(
                    child: Column(mainAxisSize: MainAxisSize.min, children: [
                    Text(_error!),
                    const SizedBox(height: 8),
                    FilledButton(onPressed: _load, child: const Text('Retry'))
                  ]))
                : Column(children: [
                    Container(
                        color: const Color(0xFF082653),
                        padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
                        child: Row(children: [
                          CircleAvatar(
                              radius: 25,
                              backgroundImage:
                                  _lead?['profile_picture_url'] != null
                                      ? NetworkImage(
                                          '${_lead!['profile_picture_url']}')
                                      : null,
                              child: _lead?['profile_picture_url'] == null
                                  ? Text(_text('name', '?')[0].toUpperCase())
                                  : null),
                          const SizedBox(width: 12),
                          Expanded(
                              child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                Text(_text('name'),
                                    style: const TextStyle(
                                        color: Colors.white,
                                        fontSize: 18,
                                        fontWeight: FontWeight.w800)),
                                Text('${_text('mobile')} • ${_text('email')}',
                                    style: const TextStyle(
                                        color: Colors.white70, fontSize: 12)),
                                const SizedBox(height: 4),
                                Text(
                                    '${_text('temperature', 'Unscored').toUpperCase()} • Score ${_lead?['ai_score'] ?? 0}',
                                    style: const TextStyle(
                                        color: Color(0xFFFFD166),
                                        fontSize: 11,
                                        fontWeight: FontWeight.bold))
                              ]))
                        ])),
                    Material(
                        color: Colors.white,
                        child: TabBar(
                            controller: _tabs,
                            isScrollable: true,
                            tabs: [
                              const Tab(text: 'Overview'),
                              _chatTab(),
                              const Tab(text: 'AI Summary'),
                              const Tab(text: 'Activity'),
                              const Tab(text: 'Remarks')
                            ])),
                    Expanded(
                        child: TabBarView(controller: _tabs, children: [
                      _overview(),
                      _chats(),
                      _analysis(),
                      _activities(),
                      _remarks(),
                    ])),
                  ]),
        bottomNavigationBar: _lead == null
            ? null
            : DecoratedBox(
                decoration: const BoxDecoration(
                  color: Colors.white,
                  border: Border(
                    top: BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: Color(0x14071D46),
                      blurRadius: 18,
                      offset: Offset(0, -5),
                    ),
                  ],
                ),
                child: SafeArea(
                  minimum: const EdgeInsets.fromLTRB(14, 10, 14, 10),
                  child: SizedBox(
                    height: 52,
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        if (!_isClosed) ...[
                          Expanded(
                            child: _footerActionButton(
                              icon: Icons.tune_rounded,
                              label: 'Status',
                              onPressed: _showStatusActions,
                            ),
                          ),
                          const SizedBox(width: 8),
                        ],
                        Expanded(
                          child: _footerActionButton(
                            icon: Icons.person_add_alt_rounded,
                            label: 'Assign',
                            onPressed: () =>
                                context.push('/leads/assign/${widget.leadId}'),
                          ),
                        ),
                        if (!_isClosed) ...[
                          const SizedBox(width: 8),
                          Expanded(
                            child: _footerActionButton(
                              icon: Icons.check_circle_outline_rounded,
                              label: 'Won',
                              onPressed: () => context
                                  .push('/leads/convert/${widget.leadId}'),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
              ),
      );

  Widget _footerActionButton({
    required IconData icon,
    required String label,
    required VoidCallback onPressed,
  }) =>
      FilledButton.icon(
        onPressed: onPressed,
        icon: Icon(icon, size: 18),
        label: Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.fade,
          softWrap: false,
        ),
        style: FilledButton.styleFrom(
          minimumSize: const Size.fromHeight(52),
          backgroundColor: const Color(0xFF0D6EFD),
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 8),
          textStyle: const TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w800,
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
          ),
        ),
      );

  Widget _card(String title, List<Widget> children,
          {IconData icon = Icons.info_outline}) =>
      Card(
          elevation: 0,
          shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
              side: const BorderSide(color: Color(0xFFE2E8F0))),
          child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(children: [
                      Container(
                          padding: const EdgeInsets.all(7),
                          decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(9)),
                          child: Icon(icon,
                              size: 17, color: const Color(0xFF0D6EFD))),
                      const SizedBox(width: 9),
                      Text(title,
                          style: const TextStyle(
                              fontSize: 15, fontWeight: FontWeight.w800))
                    ]),
                    const Divider(),
                    ...children
                  ])));
  Widget _row(String label, String value) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        SizedBox(
            width: 125,
            child: Text(label,
                style:
                    const TextStyle(color: Color(0xFF64748B), fontSize: 12))),
        Expanded(
            child: Text(value,
                style: const TextStyle(
                    fontWeight: FontWeight.w600, fontSize: 12.5)))
      ]));

  Widget _chatTab() => Tab(
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          const Icon(Icons.chat_bubble_outline_rounded, size: 17),
          const SizedBox(width: 6),
          const Text('Chats'),
          if (_conversationUnread > 0) ...[
            const SizedBox(width: 6),
            Container(
              constraints: const BoxConstraints(minWidth: 18),
              padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
              decoration: BoxDecoration(
                color: const Color(0xFFBC3447),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text('$_conversationUnread',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 9,
                      fontWeight: FontWeight.w800)),
            ),
          ],
        ]),
      );

  Widget _chats() => LeadChatHistoryView(
        leadName: _text('name'),
        conversationId: _conversationId,
        unreadCount: _conversationUnread,
        messages: _chatMessages,
        loading: _chatLoading || (!_chatLoaded && _conversationId != null),
        error: _chatError,
        onRetry: () => _loadChats(force: true),
        onOpenConversation: _conversationId == null
            ? null
            : () => context.push('/whatsapp/chat/$_conversationId'),
      );

  Widget _overview() => RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(12), children: [
        FilledButton.icon(
          icon: const Icon(Icons.event_available),
          label: const Text('Schedule Follow-up / History'),
          onPressed: () async {
            await context.push('/leads/followup/${widget.leadId}');
            if (mounted) await _load();
          },
        ),
        if (_list('possible_duplicates').isNotEmpty) _possibleDuplicatesCard(),
        _card(
            'Contact & requirement',
            [
              _row('Company', _text('company_name')),
              _row('Requirement', _text('requirement')),
              _row('Location', _text('location')),
              _row('Budget', _money()),
              _row('Expected purchase', _date(_lead?['expected_purchase_at']))
            ],
            icon: Icons.contact_page_outlined),
        _card(
            'CRM details',
            [
              _row('Business / Branch', _text('branch_name', 'Business level')),
              _row('Pipeline', _text('pipeline_name')),
              _row('Stage', _text('stage_name')),
              _row('Status', _text('status_name', _text('status'))),
              _row('Source', _text('source_name', _text('source'))),
              _row('Priority', _text('priority')),
              _row('Assigned to', _text('assigned_to_name', 'Unassigned')),
              _row('Next follow-up', _date(_lead?['next_follow_up'])),
              if (_lead?['next_followup'] is Map)
                _row('Next action', '${_lead!['next_followup']['action']}'),
              _row('Created', _date(_lead?['created_at']))
            ],
            icon: Icons.account_tree_outlined),
      ]));

  Widget _possibleDuplicatesCard() {
    final duplicates = _list('possible_duplicates');
    return Card(
      elevation: 0,
      color: const Color(0xFFFFFBEB),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: Color(0xFFFACC15)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          const Row(children: [
            CircleAvatar(
              radius: 18,
              backgroundColor: Color(0xFFFFF3CD),
              child: Icon(Icons.people_alt_outlined,
                  size: 19, color: Color(0xFF9A6700)),
            ),
            SizedBox(width: 9),
            Expanded(
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Possible duplicate',
                        style: TextStyle(fontWeight: FontWeight.w800)),
                    Text(
                        'Keep both, compare, or merge — creation is never blocked.',
                        style:
                            TextStyle(color: Color(0xFF64748B), fontSize: 12)),
                  ]),
            ),
          ]),
          const SizedBox(height: 10),
          ...duplicates.map((duplicate) {
            final targetId = '${duplicate['id']}';
            final matched = (duplicate['matched_on'] as List? ?? [])
                .map((item) => item.toString())
                .join(' + ');
            return Container(
              margin: const EdgeInsets.only(top: 7),
              padding: const EdgeInsets.all(11),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('${duplicate['name'] ?? 'Existing lead'}',
                        style: const TextStyle(fontWeight: FontWeight.w800)),
                    Text(
                      '${duplicate['email'] ?? 'No email'} • ${duplicate['mobile'] ?? 'No mobile'}',
                      style: const TextStyle(
                          color: Color(0xFF64748B), fontSize: 11.5),
                    ),
                    Text('Matched on $matched',
                        style: const TextStyle(
                            color: Color(0xFF9A6700),
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700)),
                    const SizedBox(height: 7),
                    Row(children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () =>
                              context.push('/leads/detail/$targetId'),
                          icon: const Icon(Icons.visibility_outlined, size: 17),
                          label: const Text('View existing'),
                        ),
                      ),
                      const SizedBox(width: 7),
                      Expanded(
                        child: FilledButton.icon(
                          onPressed:
                              _merging ? null : () => _mergeInto(duplicate),
                          icon: _merging
                              ? const SizedBox(
                                  width: 16,
                                  height: 16,
                                  child: CircularProgressIndicator(
                                      strokeWidth: 2, color: Colors.white))
                              : const Icon(Icons.merge_type_rounded, size: 17),
                          label: const Text('Merge'),
                        ),
                      ),
                    ]),
                  ]),
            );
          }),
        ]),
      ),
    );
  }

  Widget _analysis() {
    final a = _lead?['analysis'] is Map
        ? Map<String, dynamic>.from(_lead!['analysis'] as Map)
        : <String, dynamic>{};
    return ListView(padding: const EdgeInsets.all(12), children: [
      _card(
          'AI conversation analysis',
          [
            _row('Summary',
                '${a['summary'] ?? _lead?['notes'] ?? 'No AI analysis yet'}'),
            _row('Intent', _text('temperature', 'Not scored')),
            _row('Score', '${_lead?['ai_score'] ?? 0}/100'),
            _row('Confidence', '${a['confidence'] ?? 'Not available'}'),
            _row('Detected requirement',
                '${a['requirement'] ?? _lead?['requirement'] ?? 'Not available'}')
          ],
          icon: Icons.auto_awesome_outlined),
      if (_lead?['conversation'] != null)
        _card(
            'WhatsApp conversation',
            [
              _row('Last message',
                  '${(_lead!['conversation'] as Map)['last_message_preview'] ?? 'Not available'}'),
              _row('Last activity',
                  _date((_lead!['conversation'] as Map)['last_message_at'])),
              _row('Unread',
                  '${(_lead!['conversation'] as Map)['unread_count'] ?? 0}')
            ],
            icon: Icons.chat_outlined)
    ]);
  }

  Widget _activities() {
    final items = _list('activities');
    return RefreshIndicator(
        onRefresh: _load,
        child: items.isEmpty
            ? ListView(children: const [
                SizedBox(height: 150),
                Center(child: Text('No activities recorded yet.'))
              ])
            : ListView.separated(
                padding: const EdgeInsets.all(12),
                itemCount: items.length,
                separatorBuilder: (_, __) => const Divider(),
                itemBuilder: (_, i) {
                  final x = items[i];
                  return Card(
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14),
                          side: const BorderSide(color: Color(0xFFE2E8F0))),
                      child: ListTile(
                          leading: const CircleAvatar(
                              backgroundColor: Color(0xFFEFF6FF),
                              child: Icon(Icons.timeline,
                                  size: 18, color: Color(0xFF0D6EFD))),
                          title: Text(
                              '${x['title'] ?? x['type'] ?? 'Activity'}',
                              style:
                                  const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text(
                              '${x['description'] ?? ''}\n${x['performed_by_name'] ?? 'System'} • ${_date(x['performed_at'])}'),
                          isThreeLine: true));
                }));
  }

  Widget _remarks() {
    final items = _list('remarks');
    return Column(children: [
      Padding(
          padding: const EdgeInsets.all(12),
          child: TextField(
              controller: _remark,
              minLines: 2,
              maxLines: 4,
              decoration: InputDecoration(
                  hintText: 'Add internal remark…',
                  border: const OutlineInputBorder(),
                  suffixIcon: IconButton(
                      onPressed: _savingRemark ? null : _addRemark,
                      icon: _savingRemark
                          ? const CircularProgressIndicator()
                          : const Icon(Icons.send))))),
      Expanded(
          child: items.isEmpty
              ? const Center(child: Text('No remarks yet.'))
              : ListView.separated(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  itemCount: items.length,
                  separatorBuilder: (_, __) => const Divider(),
                  itemBuilder: (_, i) {
                    final x = items[i];
                    return Card(
                        elevation: 0,
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                            side: const BorderSide(color: Color(0xFFE2E8F0))),
                        child: ListTile(
                            leading: const CircleAvatar(
                                backgroundColor: Color(0xFFFFF7ED),
                                child: Icon(Icons.sticky_note_2_outlined,
                                    color: Color(0xFFF59E0B))),
                            title: Text('${x['remark']}',
                                style: const TextStyle(
                                    fontWeight: FontWeight.w600)),
                            subtitle: Text(
                                '${x['created_by_name'] ?? 'Team member'} • ${_date(x['created_at'])}')));
                  }))
    ]);
  }
}
