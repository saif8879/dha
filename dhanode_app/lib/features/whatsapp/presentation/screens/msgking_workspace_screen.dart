import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/msgking_repository.dart';

class MsgKingWorkspaceScreen extends ConsumerStatefulWidget {
  const MsgKingWorkspaceScreen({super.key});

  @override
  ConsumerState<MsgKingWorkspaceScreen> createState() =>
      _MsgKingWorkspaceScreenState();
}

class _MsgKingWorkspaceScreenState extends ConsumerState<MsgKingWorkspaceScreen>
    with SingleTickerProviderStateMixin {
  final _repository = MsgKingRepository();
  late final TabController _tabs;
  Map<String, dynamic> _data = {};
  List<Map<String, dynamic>> _chats = [];
  int _chatOffset = 0;
  bool _hasMoreChats = false;
  bool _loading = true;
  bool _working = false;
  String? _error;
  String? _selectedWaba;
  final _directPhone = TextEditingController();
  final _directMessage = TextEditingController();
  final _chatSearch = TextEditingController();
  final _campaignName = TextEditingController();
  final _bulkRecipients = TextEditingController();
  final _bulkMessage = TextEditingController();
  String? _recipientFile;
  DateTime? _scheduledAt;
  bool _directSessionConfirmed = false;
  bool _bulkConsentConfirmed = false;
  bool _bulkSessionConfirmed = false;
  final Set<String> _allowedWabas = {};

  @override
  void initState() {
    super.initState();
    _tabs = TabController(length: 4, vsync: this)
      ..addListener(() {
        if (!_tabs.indexIsChanging && _tabs.index == 1 && _chats.isEmpty) {
          _loadChats();
        }
      });
    Future.microtask(_bootstrap);
  }

  @override
  void dispose() {
    _tabs.dispose();
    for (final controller in [
      _directPhone,
      _directMessage,
      _chatSearch,
      _campaignName,
      _bulkRecipients,
      _bulkMessage,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<String?> _businessId() async {
    if (ref.read(tenantProvider).availableBusinesses.isEmpty) {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
    }
    return ref.read(tenantProvider).activeBusiness?.id;
  }

  Future<void> _bootstrap({String? preferredWaba}) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final id = await _businessId();
      if (id == null) throw Exception('Select a business first.');
      final requestedWaba = preferredWaba ?? _selectedWaba;
      final data = await _repository.overview(id, wabaId: requestedWaba);
      final allowed = _strings(data['allowed_waba_ids']);
      final wabas = _maps(data['wabas']);
      if (!mounted) return;
      setState(() {
        _data = data;
        _allowedWabas
          ..clear()
          ..addAll(allowed);
        _selectedWaba =
            data['selected_waba_id']?.toString().trim().isNotEmpty == true
                ? data['selected_waba_id'].toString()
                : allowed.firstOrNull ??
                    (wabas.isEmpty ? null : _wabaId(wabas.first));
        _loading = false;
        _error = data['provider_error']?.toString();
      });
    } catch (error) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = _message(error);
        });
      }
    }
  }

  Future<void> _loadChats({bool loadMore = false}) async {
    if (_selectedWaba == null) return;
    setState(() => _working = true);
    try {
      final id = await _businessId();
      if (id != null) {
        final offset = loadMore ? _chatOffset : 0;
        final rows =
            await _repository.chats(id, _selectedWaba!, offset: offset);
        if (mounted) {
          setState(() {
            _chats = loadMore ? [..._chats, ...rows] : rows;
            _chatOffset = offset + rows.length;
            _hasMoreChats = rows.length == 50;
          });
        }
      }
    } catch (error) {
      _notice(_message(error), error: true);
    } finally {
      if (mounted) setState(() => _working = false);
    }
  }

  Future<void> _showMessages(Map<String, dynamic> chat) async {
    final phone = _chatPhone(chat);
    if (phone.isEmpty || _selectedWaba == null) return;
    await _run(() async {
      final id = await _businessId();
      if (id == null) return;
      final messages = await _repository.messages(id, _selectedWaba!, phone);
      if (!mounted) return;
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        showDragHandle: true,
        builder: (context) => DraggableScrollableSheet(
          expand: false,
          initialChildSize: .82,
          maxChildSize: .95,
          builder: (context, scroll) => Column(children: [
            ListTile(
                leading: _avatar(_chatName(chat)),
                title: Text(_chatName(chat),
                    style: const TextStyle(fontWeight: FontWeight.w800)),
                subtitle: Text('+$phone · WhatsApp history')),
            const Divider(height: 1),
            Expanded(
                child: messages.isEmpty
                    ? const Center(child: Text('No messages returned.'))
                    : ListView.builder(
                        controller: scroll,
                        padding: const EdgeInsets.all(16),
                        itemCount: messages.length,
                        itemBuilder: (context, index) {
                          final row = messages[index];
                          final outbound = ['outbound', 'sent'].contains(
                              row['direction']?.toString().toLowerCase());
                          return Align(
                              alignment: outbound
                                  ? Alignment.centerRight
                                  : Alignment.centerLeft,
                              child: Container(
                                  constraints:
                                      const BoxConstraints(maxWidth: 310),
                                  margin: const EdgeInsets.only(bottom: 10),
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                      color: outbound
                                          ? const Color(0xFFE7E8FF)
                                          : const Color(0xFFF1F4F8),
                                      borderRadius: BorderRadius.circular(16)),
                                  child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.end,
                                      children: [
                                        Text(_text(
                                            row, ['message', 'text', 'body'],
                                            fallback:
                                                'Unsupported message type')),
                                        const SizedBox(height: 4),
                                        Text(
                                            _text(row,
                                                ['created_at', 'timestamp']),
                                            style: const TextStyle(
                                                fontSize: 10,
                                                color: Colors.black54)),
                                      ])));
                        })),
          ]),
        ),
      );
    });
  }

  Future<void> _sendDirect() async {
    if (_selectedWaba == null ||
        _directPhone.text.trim().isEmpty ||
        _directMessage.text.trim().isEmpty) {
      _notice('Select a WABA and complete all fields.', error: true);
      return;
    }
    if (!_directSessionConfirmed) {
      _notice(
          'Confirm that this customer is inside the active WhatsApp session.',
          error: true);
      return;
    }
    await _run(() async {
      final id = await _businessId();
      if (id == null) return;
      await _repository.send(
          id, _selectedWaba!, _directPhone.text, _directMessage.text.trim());
      _directPhone.clear();
      _directMessage.clear();
      setState(() => _directSessionConfirmed = false);
      _notice('Message sent on WhatsApp.');
      await _bootstrap();
    });
  }

  Future<void> _queueBulk() async {
    if (_selectedWaba == null ||
        _campaignName.text.trim().isEmpty ||
        _bulkMessage.text.trim().isEmpty ||
        (_bulkRecipients.text.trim().isEmpty && _recipientFile == null)) {
      _notice('Add campaign details and recipients.', error: true);
      return;
    }
    if (!_bulkConsentConfirmed || !_bulkSessionConfirmed) {
      _notice('Confirm recipient consent and the active session window.',
          error: true);
      return;
    }
    await _run(() async {
      final id = await _businessId();
      if (id == null) return;
      await _repository.bulk(id,
          name: _campaignName.text.trim(),
          wabaId: _selectedWaba!,
          recipients: _bulkRecipients.text,
          message: _bulkMessage.text.trim(),
          scheduledAt: _scheduledAt?.toIso8601String(),
          filePath: _recipientFile,
          consentConfirmed: _bulkConsentConfirmed,
          sessionConfirmed: _bulkSessionConfirmed);
      _campaignName.clear();
      _bulkRecipients.clear();
      _bulkMessage.clear();
      _recipientFile = null;
      _scheduledAt = null;
      _bulkConsentConfirmed = false;
      _bulkSessionConfirmed = false;
      _notice('Bulk campaign queued successfully.');
      await _bootstrap();
      _tabs.animateTo(3);
    });
  }

  Future<void> _selectWaba(String? value) async {
    if (value == null || value == _selectedWaba) return;
    setState(() {
      _selectedWaba = value;
      _chats = [];
      _chatOffset = 0;
      _hasMoreChats = false;
    });
    await _bootstrap(preferredWaba: value);
    if (_tabs.index == 1) await _loadChats();
  }

  Future<void> _run(Future<void> Function() task) async {
    if (_working) return;
    setState(() => _working = true);
    try {
      await task();
    } catch (error) {
      _notice(_message(error), error: true);
    } finally {
      if (mounted) setState(() => _working = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final canManage = _data['can_manage'] == true ||
        (ref.watch(authProvider).user?.hasPermission('whatsapp.manage') ??
            false);
    final configured = _data['configured'] == true;
    return Scaffold(
      appBar: DhanodeAuthenticatedHeader(
        title: 'WhatsApp Campaign Studio',
        subtitle: configured ? 'WhatsApp connected' : 'Setup required',
        actions: [
          IconButton(
              onPressed: _working ? null : _bootstrap,
              icon: const Icon(Icons.refresh_rounded, color: Colors.white))
        ],
      ),
      body: Column(children: [
        Material(
            color: Colors.white,
            child: TabBar(
              controller: _tabs,
              isScrollable: true,
              tabAlignment: TabAlignment.start,
              labelColor: const Color(0xFF554ED6),
              indicatorColor: const Color(0xFF554ED6),
              tabs: const [
                Tab(icon: Icon(Icons.dashboard_outlined), text: 'Overview'),
                Tab(icon: Icon(Icons.forum_outlined), text: 'Cloud Inbox'),
                Tab(icon: Icon(Icons.send_outlined), text: 'Send & Bulk'),
                Tab(icon: Icon(Icons.bar_chart_rounded), text: 'Reports'),
              ],
            )),
        if (_working) const LinearProgressIndicator(minHeight: 2),
        Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : TabBarView(controller: _tabs, children: [
                    _overview(configured),
                    _inbox(configured),
                    _sendAndBulk(configured, canManage),
                    _reports(configured),
                  ])),
      ]),
    );
  }

  Widget _overview(bool configured) {
    final stats = Map<String, dynamic>.from(_data['stats'] as Map? ?? {});
    final local = _maps(_data['local_campaigns']);
    final provider = _maps(_data['provider_campaigns']);
    return RefreshIndicator(
        onRefresh: _bootstrap,
        child: ListView(padding: const EdgeInsets.all(16), children: [
          Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                  gradient: const LinearGradient(
                      colors: [Color(0xFF17213A), Color(0xFF514AC5)]),
                  borderRadius: BorderRadius.circular(22)),
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(children: [
                      Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                              color: Colors.white12,
                              borderRadius: BorderRadius.circular(14)),
                          child: const Icon(Icons.campaign_rounded,
                              color: Color(0xFF6EE7B7), size: 28)),
                      const Spacer(),
                      _statusPill(configured)
                    ]),
                    const SizedBox(height: 18),
                    const Text('Reach customers. Track every delivery.',
                        style: TextStyle(
                            color: Colors.white,
                            fontSize: 22,
                            fontWeight: FontWeight.w800)),
                    const SizedBox(height: 6),
                    const Text(
                        'Cloud conversations, audited bulk delivery and provider reports in one place.',
                        style: TextStyle(color: Colors.white70)),
                  ])),
          if (_error != null) ...[
            const SizedBox(height: 12),
            _noticeCard(_error!)
          ],
          if (configured && _allowedWabas.isNotEmpty) ...[
            const SizedBox(height: 14),
            _wabaDropdown(onChanged: _selectWaba),
          ],
          const SizedBox(height: 14),
          GridView.count(
              crossAxisCount: 2,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              childAspectRatio: 1.55,
              mainAxisSpacing: 10,
              crossAxisSpacing: 10,
              children: [
                _metric('Campaigns', stats['campaigns'], Icons.rocket_launch,
                    const Color(0xFF655DE7)),
                _metric('Audience', stats['recipients'], Icons.groups_rounded,
                    const Color(0xFF0EA5E9)),
                _metric('Accepted', stats['sent'], Icons.check_circle_outline,
                    const Color(0xFF10B981)),
                _metric('Delivered', stats['delivered'], Icons.done_all_rounded,
                    const Color(0xFF059669)),
                _metric('Read', stats['read'], Icons.visibility_outlined,
                    const Color(0xFF2563EB)),
                _metric('Failed', stats['failed'], Icons.error_outline,
                    const Color(0xFFEF4444)),
                // Numbers that asked to stop are not sent; shown only when there are some.
                if ((stats['skipped'] as num? ?? 0) > 0)
                  _metric('Skipped', stats['skipped'], Icons.block_rounded,
                      const Color(0xFFD97706)),
              ]),
          const SizedBox(height: 14),
          _sectionTitle('Recent campaigns', 'Recipient-level local audit'),
          ...local.take(5).map(_campaignTile),
          if (local.isEmpty) _empty('No campaigns yet.'),
          const SizedBox(height: 16),
          _sectionTitle('Provider snapshot',
              'Latest report from your WhatsApp account'),
          ...provider.take(6).map(_providerReportCard),
          if (provider.isEmpty) _empty('No provider report returned.'),
        ]));
  }

  Widget _inbox(bool configured) {
    if (!configured || _allowedWabas.isEmpty) return _setupRequired();
    final query = _chatSearch.text.trim().toLowerCase();
    final visibleChats = query.isEmpty
        ? _chats
        : _chats.where((chat) {
            return _chatName(chat).toLowerCase().contains(query) ||
                _chatPhone(chat).contains(query) ||
                _text(chat, ['last_message', 'message'])
                    .toLowerCase()
                    .contains(query);
          }).toList();
    return RefreshIndicator(
        onRefresh: _loadChats,
        child: ListView(padding: const EdgeInsets.all(16), children: [
          _wabaDropdown(onChanged: _selectWaba),
          const SizedBox(height: 12),
          TextField(
              controller: _chatSearch,
              onChanged: (_) => setState(() {}),
              decoration: _input('Search name or mobile', Icons.search_rounded)
                  .copyWith(
                      suffixIcon: query.isEmpty
                          ? null
                          : IconButton(
                              onPressed: () {
                                _chatSearch.clear();
                                setState(() {});
                              },
                              icon: const Icon(Icons.close_rounded)))),
          const SizedBox(height: 14),
          _sectionTitle('Cloud conversations',
              '${visibleChats.length} shown · ${_chats.length} loaded'),
          if (_working && _chats.isEmpty)
            const Padding(
                padding: EdgeInsets.all(40),
                child: Center(child: CircularProgressIndicator()))
          else if (visibleChats.isEmpty)
            _empty('Pull down to refresh your chats.')
          else
            ...visibleChats.map((chat) => Card(
                elevation: 0,
                margin: const EdgeInsets.only(bottom: 9),
                child: ListTile(
                    onTap: () => _showMessages(chat),
                    leading: _avatar(_chatName(chat)),
                    title: Text(_chatName(chat),
                        style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text(
                        _text(chat, ['last_message', 'message'],
                            fallback: '+${_chatPhone(chat)}'),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis),
                    trailing: const Icon(Icons.chevron_right_rounded)))),
          if (_hasMoreChats && query.isEmpty)
            Padding(
                padding: const EdgeInsets.only(top: 8),
                child: OutlinedButton.icon(
                    onPressed:
                        _working ? null : () => _loadChats(loadMore: true),
                    icon: const Icon(Icons.expand_more_rounded),
                    label: const Text('Load more conversations')))
        ]));
  }

  Widget _sendAndBulk(bool configured, bool canManage) {
    if (!configured || _allowedWabas.isEmpty) return _setupRequired();
    if (!canManage) {
      return _empty('Your role can view reports but cannot send.');
    }
    return ListView(padding: const EdgeInsets.all(16), children: [
      _noticeCard(
          'Session messages only: use opted-in recipients inside the active WhatsApp session window.',
          info: true),
      const SizedBox(height: 14),
      _panel(
          title: 'Direct message',
          subtitle: 'One active-session recipient',
          child: Column(children: [
            _wabaDropdown(),
            const SizedBox(height: 12),
            TextField(
                controller: _directPhone,
                keyboardType: TextInputType.phone,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                maxLength: 15,
                decoration: _input('Mobile number', Icons.phone_outlined).copyWith(
                    helperText:
                        'Enter country code; 10-digit Indian numbers get +91 automatically')),
            const SizedBox(height: 12),
            TextField(
                controller: _directMessage,
                minLines: 4,
                maxLines: 8,
                maxLength: 4096,
                decoration: _input('Message', Icons.chat_bubble_outline)),
            CheckboxListTile(
                value: _directSessionConfirmed,
                contentPadding: EdgeInsets.zero,
                controlAffinity: ListTileControlAffinity.leading,
                onChanged: (value) =>
                    setState(() => _directSessionConfirmed = value ?? false),
                title: const Text(
                    'I confirm this recipient has an active WhatsApp session.',
                    style: TextStyle(fontSize: 13))),
            SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                    onPressed: _working ? null : _sendDirect,
                    icon: const Icon(Icons.send_rounded),
                    label: const Text('Send securely'))),
          ])),
      const SizedBox(height: 14),
      _panel(
          title: 'Bulk session campaign',
          subtitle: 'Up to 5,000 unique recipients',
          child: Column(children: [
            TextField(
                controller: _campaignName,
                decoration: _input('Campaign name', Icons.edit_outlined)),
            const SizedBox(height: 12),
            _wabaDropdown(),
            const SizedBox(height: 12),
            TextField(
                controller: _bulkRecipients,
                minLines: 4,
                maxLines: 8,
                keyboardType: TextInputType.phone,
                inputFormatters: [
                  FilteringTextInputFormatter.allow(RegExp(r'[0-9+,;\s]'))
                ],
                decoration: _input('Numbers: one per line or comma-separated',
                        Icons.format_list_numbered)
                    .copyWith(
                        helperText:
                            'Duplicates are removed; bare 10-digit numbers use country code 91')),
            const SizedBox(height: 10),
            OutlinedButton.icon(
                onPressed: () async {
                  final picked = await FilePicker.platform.pickFiles(
                      type: FileType.custom, allowedExtensions: ['csv', 'txt']);
                  if (picked?.files.single.path != null && mounted) {
                    setState(() => _recipientFile = picked!.files.single.path);
                  }
                },
                icon: const Icon(Icons.upload_file_rounded),
                label: Text(_recipientFile == null
                    ? 'Attach CSV or TXT'
                    : _recipientFile!.split(RegExp(r'[/\\]')).last)),
            const SizedBox(height: 8),
            ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.schedule_rounded),
                title: Text(_scheduledAt == null
                    ? 'Send now'
                    : 'Scheduled: ${_scheduledAt!.toLocal()}'),
                trailing: TextButton(
                    onPressed: _pickSchedule, child: const Text('Choose'))),
            TextField(
                controller: _bulkMessage,
                minLines: 4,
                maxLines: 8,
                maxLength: 4096,
                decoration:
                    _input('Campaign message', Icons.campaign_outlined)),
            Container(
                decoration: BoxDecoration(
                    color: const Color(0xFFF7F8FB),
                    borderRadius: BorderRadius.circular(13)),
                child: Column(children: [
                  CheckboxListTile(
                      value: _bulkConsentConfirmed,
                      controlAffinity: ListTileControlAffinity.leading,
                      onChanged: (value) => setState(
                          () => _bulkConsentConfirmed = value ?? false),
                      title: const Text(
                          'Every recipient has valid WhatsApp consent.',
                          style: TextStyle(fontSize: 13))),
                  CheckboxListTile(
                      value: _bulkSessionConfirmed,
                      controlAffinity: ListTileControlAffinity.leading,
                      onChanged: (value) => setState(
                          () => _bulkSessionConfirmed = value ?? false),
                      title: const Text(
                          'Every recipient is inside the active session window.',
                          style: TextStyle(fontSize: 13))),
                ])),
            const SizedBox(height: 10),
            SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                    style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF17213A)),
                    onPressed: _working ? null : _queueBulk,
                    icon: const Icon(Icons.rocket_launch_rounded),
                    label: const Text('Validate & queue'))),
          ])),
    ]);
  }

  Widget _reports(bool configured) {
    if (!configured) return _setupRequired();
    final local = _maps(_data['local_campaigns']);
    final provider = _maps(_data['provider_campaigns']);
    final events = _maps(_data['webhook_events']);
    return RefreshIndicator(
        onRefresh: _bootstrap,
        child: ListView(padding: const EdgeInsets.all(16), children: [
          if (_allowedWabas.isNotEmpty) ...[
            _wabaDropdown(onChanged: _selectWaba),
            const SizedBox(height: 16),
          ],
          _sectionTitle(
              'Dhanode delivery reports', 'Tap for recipient-level results'),
          ...local.map(_campaignTile),
          if (local.isEmpty) _empty('No local report yet.'),
          const SizedBox(height: 20),
          _sectionTitle('WhatsApp account reports',
              'Broadcast totals from your WhatsApp account'),
          ...provider.map(_providerReportCard),
          if (provider.isEmpty) _empty('No provider report returned.'),
          const SizedBox(height: 20),
          _sectionTitle('Webhook events', 'Signed and deduplicated callbacks'),
          ...events.take(20).map((event) => ListTile(
              dense: true,
              leading:
                  const Icon(Icons.webhook_rounded, color: Color(0xFF554ED6)),
              title: Text(event['event_type']?.toString() ?? 'unknown'),
              subtitle: Text(event['event_id']?.toString() ?? ''),
              trailing: Text(event['waba_id']?.toString() ?? ''))),
          if (events.isEmpty) _empty('No webhook event received yet.'),
        ]));
  }

  Widget _campaignTile(Map<String, dynamic> campaign) => Card(
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 9),
      child: ListTile(
          onTap: () => _showCampaign(campaign['id']?.toString()),
          leading: const CircleAvatar(
              backgroundColor: Color(0xFFE9E8FF),
              child: Icon(Icons.campaign_rounded, color: Color(0xFF554ED6))),
          title: Text(campaign['name']?.toString() ?? 'Campaign',
              style: const TextStyle(fontWeight: FontWeight.w700)),
          subtitle: Text(
              '${campaign['sent_count'] ?? 0}/${campaign['total_recipients'] ?? 0} accepted · ${campaign['delivered_count'] ?? 0} delivered · ${campaign['failed_count'] ?? 0} failed'
              '${(campaign['skipped_count'] as num? ?? 0) > 0 ? ' · ${campaign['skipped_count']} skipped' : ''}'),
          trailing: Chip(
              label: Text((campaign['status'] ?? 'unknown')
                  .toString()
                  .replaceAll('_', ' ')))));

  Widget _providerReportCard(Map<String, dynamic> row) => Card(
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 9),
      child: Padding(
          padding: const EdgeInsets.all(14),
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              const CircleAvatar(
                  backgroundColor: Color(0xFFEFF6FF),
                  child: Icon(Icons.broadcast_on_personal_outlined,
                      color: Color(0xFF2563EB))),
              const SizedBox(width: 11),
              Expanded(
                  child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                    Text(
                        _text(row, ['name', 'campaign_name', 'id'],
                            fallback: 'Campaign'),
                        style: const TextStyle(fontWeight: FontWeight.w800)),
                    Text(
                        '${_text(row, [
                              'status'
                            ], fallback: 'Unknown')} · ${_text(row, [
                              'created_at',
                              'date'
                            ])}',
                        style: const TextStyle(
                            fontSize: 11, color: Colors.black54)),
                  ])),
            ]),
            const SizedBox(height: 12),
            Row(children: [
              _miniMetric('Total', row['total'] ?? row['total_recipients']),
              _miniMetric('Sent', row['sent']),
              _miniMetric('Delivered', row['delivered'], success: true),
              _miniMetric('Failed', row['failed'], danger: true),
            ]),
          ])));

  Widget _miniMetric(String label, dynamic value,
          {bool success = false, bool danger = false}) =>
      Expanded(
          child: Column(children: [
        Text('${value ?? 0}',
            style: TextStyle(
                fontWeight: FontWeight.w800,
                color: success
                    ? const Color(0xFF059669)
                    : danger
                        ? const Color(0xFFDC2626)
                        : const Color(0xFF17213A))),
        Text(label,
            style: const TextStyle(fontSize: 10, color: Colors.black54)),
      ]));

  Future<void> _showCampaign(String? campaignId) async {
    if (campaignId == null) return;
    await _run(() async {
      final id = await _businessId();
      if (id == null) return;
      final report = await _repository.campaign(id, campaignId);
      if (!mounted) return;
      final campaign =
          Map<String, dynamic>.from(report['campaign'] as Map? ?? {});
      final recipients = _maps(report['recipients']);
      await showModalBottomSheet<void>(
          context: context,
          isScrollControlled: true,
          showDragHandle: true,
          builder: (context) => DraggableScrollableSheet(
              expand: false,
              initialChildSize: .85,
              maxChildSize: .95,
              builder: (context, scroll) => ListView(
                      controller: scroll,
                      padding: const EdgeInsets.all(16),
                      children: [
                        Text(campaign['name']?.toString() ?? 'Campaign report',
                            style: const TextStyle(
                                fontSize: 22, fontWeight: FontWeight.w800)),
                        Text(
                            '${campaign['status']} · WABA ${campaign['waba_id']}'),
                        if (campaign['scheduled_at'] != null)
                          Text('Scheduled ${_date(campaign['scheduled_at'])}',
                              style: const TextStyle(
                                  color: Colors.black54, fontSize: 12)),
                        const SizedBox(height: 10),
                        Align(
                            alignment: Alignment.centerLeft,
                            child: OutlinedButton.icon(
                                onPressed: () => _exportCampaign(campaignId,
                                    campaign['name']?.toString() ?? 'campaign'),
                                icon: const Icon(Icons.download_rounded),
                                label: const Text('Export CSV'))),
                        const Divider(height: 28),
                        Row(children: [
                          _reportMetric(
                              'Audience',
                              campaign['total_recipients'],
                              const Color(0xFF2563EB)),
                          _reportMetric('Accepted', campaign['sent_count'],
                              const Color(0xFF10B981)),
                          _reportMetric('Delivered', campaign['delivered_count'],
                              const Color(0xFF059669)),
                        ]),
                        const SizedBox(height: 6),
                        Row(children: [
                          _reportMetric('Read', campaign['read_count'],
                              const Color(0xFF7C3AED)),
                          _reportMetric('Failed', campaign['failed_count'],
                              const Color(0xFFDC2626)),
                          _reportMetric('Skipped', campaign['skipped_count'],
                              const Color(0xFFD97706)),
                        ]),
                        const SizedBox(height: 18),
                        const Text('Recipient delivery log',
                            style: TextStyle(
                                fontSize: 16, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 6),
                        ...recipients.map((row) {
                          final state = _recipientState(row);
                          return ListTile(
                              contentPadding: EdgeInsets.zero,
                              leading: Icon(
                                  switch (state) {
                                    'read' || 'delivered' => Icons.done_all,
                                    'sent' => Icons.check_circle,
                                    'failed' => Icons.error,
                                    'skipped' => Icons.block,
                                    _ => Icons.schedule,
                                  },
                                  color: switch (state) {
                                    'read' => Colors.blue,
                                    'delivered' || 'sent' => Colors.green,
                                    'failed' => Colors.red,
                                    'skipped' => Colors.grey,
                                    _ => Colors.orange,
                                  }),
                              title: Text('+${row['phone_number']}'),
                              subtitle: Text([
                                'Attempts: ${row['attempts'] ?? 0}',
                                if ((row['provider_message_id']?.toString() ??
                                        '')
                                    .isNotEmpty)
                                  'Message ID: ${row['provider_message_id']}',
                                if (row['sent_at'] != null)
                                  'Sent: ${_date(row['sent_at'])}',
                                if (row['delivered_at'] != null)
                                  'Delivered: ${_date(row['delivered_at'])}',
                                if (row['read_at'] != null)
                                  'Read: ${_date(row['read_at'])}',
                                if ((row['error']?.toString() ?? '').isNotEmpty)
                                  'Error: ${row['error']}',
                              ].join('\n')),
                              isThreeLine: true,
                              trailing: Text(state));
                        }),
                        if (recipients.isEmpty)
                          _empty('No recipients found for this campaign.'),
                      ])));
    });
  }

  Future<void> _exportCampaign(String campaignId, String name) async {
    try {
      final id = await _businessId();
      if (id == null) return;
      final bytes = await _repository.exportCampaign(id, campaignId);
      final safeName = name
          .toLowerCase()
          .replaceAll(RegExp(r'[^a-z0-9]+'), '-')
          .replaceAll(RegExp(r'^-+|-+$'), '');
      final saved = await FilePicker.platform.saveFile(
          dialogTitle: 'Save recipient delivery report',
          fileName: '${safeName.isEmpty ? 'campaign' : safeName}-report.csv',
          bytes: bytes);
      if (saved != null) _notice('Campaign report saved successfully.');
    } catch (error) {
      _notice(_message(error), error: true);
    }
  }

  Widget _reportMetric(String label, dynamic value, Color color) => Expanded(
      child: Container(
          margin: const EdgeInsets.symmetric(horizontal: 3),
          padding: const EdgeInsets.symmetric(vertical: 12),
          decoration: BoxDecoration(
              color: color.withValues(alpha: .09),
              borderRadius: BorderRadius.circular(12)),
          child: Column(children: [
            Text('${value ?? 0}',
                style: TextStyle(
                    color: color, fontSize: 18, fontWeight: FontWeight.w800)),
            Text(label,
                style: const TextStyle(fontSize: 10, color: Colors.black54)),
          ])));

  Future<void> _pickSchedule() async {
    final now = DateTime.now();
    final day = await showDatePicker(
        context: context,
        firstDate: now,
        lastDate: now.add(const Duration(days: 365)),
        initialDate: _scheduledAt ?? now);
    if (day == null || !mounted) return;
    final time = await showTimePicker(
        context: context,
        initialTime: TimeOfDay.fromDateTime(_scheduledAt ?? now));
    if (time != null) {
      setState(() => _scheduledAt =
          DateTime(day.year, day.month, day.day, time.hour, time.minute));
    }
  }

  Widget _wabaDropdown({ValueChanged<String?>? onChanged}) {
    final wabas = _maps(_data['wabas'])
        .where((waba) => _allowedWabas.contains(_wabaId(waba)))
        .toList();
    return DropdownButtonFormField<String>(
        initialValue: wabas.any((waba) => _wabaId(waba) == _selectedWaba)
            ? _selectedWaba
            : null,
        decoration: _input('WhatsApp business account', Icons.business),
        items: wabas
            .map((waba) => DropdownMenuItem(
                value: _wabaId(waba),
                child: Text(_text(waba, ['name', 'display_name'],
                    fallback: _wabaId(waba)))))
            .toList(),
        onChanged: (value) {
          if (onChanged != null) {
            onChanged(value);
          } else {
            setState(() => _selectedWaba = value);
          }
        });
  }

  Widget _setupRequired() => Center(
      child: Padding(
          padding: const EdgeInsets.all(28),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const CircleAvatar(
                radius: 34,
                backgroundColor: Color(0xFFE9E8FF),
                child: Icon(Icons.shield_outlined,
                    size: 34, color: Color(0xFF554ED6))),
            const SizedBox(height: 14),
            const Text('WhatsApp Broadcast is not ready yet',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
            const SizedBox(height: 6),
            const Text(
                'It is being set up for your account. Please try again later or contact support.',
                textAlign: TextAlign.center),
            const SizedBox(height: 16),
            FilledButton(
                onPressed: _working ? null : _bootstrap,
                child: const Text('Retry connection')),
          ])));

  Widget _panel(
          {required String title,
          required String subtitle,
          required Widget child}) =>
      Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
              color: Colors.white,
              border: Border.all(color: const Color(0xFFE5E7EF)),
              borderRadius: BorderRadius.circular(18)),
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(title,
                style:
                    const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
            Text(subtitle, style: const TextStyle(color: Colors.black54)),
            const SizedBox(height: 18),
            child
          ]));

  Widget _metric(String label, dynamic value, IconData icon, Color color) =>
      Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
              color: Colors.white,
              border: Border.all(color: const Color(0xFFE6E8F0)),
              borderRadius: BorderRadius.circular(16)),
          child: Row(children: [
            CircleAvatar(
                backgroundColor: color.withValues(alpha: .12),
                child: Icon(icon, color: color)),
            const SizedBox(width: 10),
            Expanded(
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                  Text(label,
                      style:
                          const TextStyle(fontSize: 11, color: Colors.black54)),
                  Text('${value ?? 0}',
                      style: const TextStyle(
                          fontSize: 20, fontWeight: FontWeight.w800))
                ]))
          ]));

  Widget _sectionTitle(String title, String subtitle) => Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(title,
            style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
        Text(subtitle,
            style: const TextStyle(fontSize: 11, color: Colors.black54))
      ]));

  Widget _statusPill(bool live) => Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
          color: live ? const Color(0xFF10B981) : Colors.orange,
          borderRadius: BorderRadius.circular(20)),
      child: Row(children: [
        Icon(live ? Icons.check_circle : Icons.warning_amber,
            size: 15, color: Colors.white),
        const SizedBox(width: 5),
        Text(live ? 'Connected' : 'Setup required',
            style: const TextStyle(
                color: Colors.white, fontWeight: FontWeight.w700))
      ]));

  Widget _noticeCard(String text, {bool info = false}) => Container(
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
          color: info ? const Color(0xFFEFF6FF) : const Color(0xFFFFF7E6),
          borderRadius: BorderRadius.circular(12)),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Icon(info ? Icons.info_outline : Icons.warning_amber_rounded,
            color: info ? Colors.blue : Colors.orange),
        const SizedBox(width: 9),
        Expanded(child: Text(text))
      ]));

  Widget _empty(String text) => Padding(
      padding: const EdgeInsets.all(28),
      child: Center(
          child: Text(text,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.black54))));

  InputDecoration _input(String label, IconData icon) => InputDecoration(
      labelText: label,
      prefixIcon: Icon(icon),
      filled: true,
      fillColor: const Color(0xFFF8F9FC),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(13)));

  CircleAvatar _avatar(String name) => CircleAvatar(
      backgroundColor: const Color(0xFF554ED6),
      foregroundColor: Colors.white,
      child: Text(name.isEmpty ? '?' : name.characters.first.toUpperCase()));

  List<Map<String, dynamic>> _maps(dynamic value) =>
      (value as List? ?? const [])
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();
  List<String> _strings(dynamic value) =>
      (value as List? ?? const []).map((item) => item.toString()).toList();
  String _wabaId(Map<String, dynamic> item) =>
      (item['waba_id'] ?? item['id'] ?? item['business_account_id'] ?? '')
          .toString();
  String _chatPhone(Map<String, dynamic> item) => (item['phone_number'] ??
          item['wa_id'] ??
          (item['contact'] is Map
              ? (item['contact'] as Map)['phone_number']
              : null) ??
          '')
      .toString();
  String _chatName(Map<String, dynamic> item) =>
      _text(item, ['name', 'contact_name'], fallback: _chatPhone(item));
  String _text(Map<String, dynamic> item, List<String> keys,
      {String fallback = ''}) {
    for (final key in keys) {
      final value = item[key];
      if (value != null && value.toString().trim().isNotEmpty) {
        return value.toString();
      }
    }
    return fallback;
  }

  /// What happened to one message: read, delivered, sent, failed or still waiting.
  String _recipientState(Map<String, dynamic> row) {
    final delivery = row['delivery_status']?.toString() ?? '';
    return delivery == 'read' || delivery == 'delivered'
        ? delivery
        : row['status']?.toString() ?? '';
  }

  String _date(dynamic value) {
    final parsed = DateTime.tryParse(value?.toString() ?? '');
    return parsed == null
        ? value?.toString() ?? '—'
        : DateFormat('dd MMM yyyy, hh:mm a').format(parsed.toLocal());
  }

  String _message(Object error) => error
      .toString()
      .replaceFirst(RegExp(r'^(Exception|NetworkException):\s*'), '');
  void _notice(String message, {bool error = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(message),
        backgroundColor: error ? Colors.red.shade700 : Colors.green.shade700));
  }
}
