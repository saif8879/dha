import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:uuid/uuid.dart';
import '../../../../core/network/api_client.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';

String followupTime(dynamic value) {
  final at = DateTime.tryParse('${value ?? ''}');
  return at == null
      ? 'No date'
      : '${DateFormat('dd MMM yyyy, hh:mm a').format(at.toUtc().add(const Duration(hours: 5, minutes: 30)))} IST';
}

class FollowupsScreen extends ConsumerStatefulWidget {
  const FollowupsScreen({super.key, this.leadId, this.initialTab});
  final String? leadId;
  final String? initialTab;
  @override
  ConsumerState<FollowupsScreen> createState() => _FollowupsState();
}

class _FollowupsState extends ConsumerState<FollowupsScreen> {
  final _api = ApiClient();
  List<Map<String, dynamic>> _items = [], _employees = [];
  Map<String, dynamic> _counts = {};
  int? _owner;
  int _page = 1, _lastPage = 1, _version = 0;
  String _tab = 'today';
  bool _loading = true;
  bool _canSchedule = false;
  String? _error;
  String? get _business => ref.read(tenantProvider).activeBusiness?.id;
  String get _base => '/businesses/$_business';
  @override
  void initState() {
    super.initState();
    if (widget.leadId != null) _tab = 'all';
    if (['all','today','upcoming','overdue','history'].contains(widget.initialTab)) _tab=widget.initialTab!;
    Future.microtask(_load);
  }

  Future<void> _load() async {
    final version = ++_version;
    if (_business == null) {
      setState(() {
        _loading = false;
        _error = 'Select a business first.';
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final path = widget.leadId == null
          ? '$_base/followups'
          : '$_base/leads/${widget.leadId}/followups';
      final response =
          await _api.get(path, queryParameters: {'tab': _tab, 'page': _page});
      if (!mounted || version != _version) return;
      final data = Map<String, dynamic>.from(response.data as Map);
      final pagination = Map<String, dynamic>.from(data['items'] as Map);
      final lastPage = (pagination['last_page'] as num).toInt();
      if (_page > lastPage) {
        _page = lastPage;
        await _load();
        return;
      }
      setState(() {
        _items = (pagination['data'] as List)
            .map((x) => Map<String, dynamic>.from(x as Map))
            .toList();
        _counts = Map<String, dynamic>.from(data['counts'] as Map);
        _employees = (data['employees'] as List? ?? [])
            .map((x) => Map<String, dynamic>.from(x as Map))
            .toList();
        _owner = int.tryParse('${data['default_assigned_to']}');
        _lastPage = (pagination['last_page'] as num).toInt();
        _loading = false;
        _canSchedule = data['can_schedule'] == true;
      });
    } catch (e) {
      if (mounted && version == _version) {
        setState(() {
          _loading = false;
          _error = e.toString();
        });
      }
    }
  }

  Future<void> _form({Map<String, dynamic>? item, String? action}) async {
    final business = _business;
    if (business == null) return;
    final saved = await showDialog<bool>(
        context: context,
        barrierDismissible: false,
        builder: (_) => FollowupForm(
            businessId: business,
            leadId: widget.leadId,
            employees: _employees,
            defaultOwner: _owner,
            item: item,
            action: action));
    if (saved == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(action == 'done'
              ? 'Done — result saved. Schedule the next action when needed.'
              : action == 'reschedule'
                  ? 'Rescheduled — previous record saved in history.'
                  : 'Follow-up scheduled. Internal reminder enabled.')));
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    ref.listen(tenantProvider, (previous, next) {
      if (previous?.activeBusiness?.id != next.activeBusiness?.id ||
          previous?.activeBranch?.id != next.activeBranch?.id) {
        _page = 1;
        _load();
      }
    });
    return Scaffold(
        backgroundColor: const Color(0xFFF8FAFC),
        appBar: DhanodeAuthenticatedHeader(
            title: 'Lead Follow-ups', showScopeFilters: widget.leadId == null),
        floatingActionButton:
            widget.leadId != null && _canSchedule && !_loading && _error == null
                ? FloatingActionButton.extended(
                    onPressed: () => _form(),
                    icon: const Icon(Icons.add_task),
                    label: const Text('Schedule Follow-up'))
                : null,
        body: Column(children: [
          const Padding(
              padding: EdgeInsets.all(12),
              child: Text(
                  'Internal employee reminders only. No automatic customer messages.',
                  style: TextStyle(color: Color(0xFF64748B)))),
          SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: Row(children: [
                for (final tab in [
                  'all',
                  'today',
                  'upcoming',
                  'overdue',
                  'history'
                ])
                  Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                          label: Text(
                              '${toBeginningOfSentenceCase(tab)}${_counts[tab] != null ? ' (${_counts[tab]})' : ''}'),
                          selected: tab == _tab,
                          onSelected: _loading
                              ? null
                              : (_) {
                                  setState(() {
                                    _tab = tab;
                                    _page = 1;
                                  });
                                  _load();
                                })),
              ])),
          Expanded(
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? Center(
                          child: Padding(
                              padding: const EdgeInsets.all(20),
                              child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(_error!),
                                    TextButton(
                                        onPressed: _load,
                                        child: const Text('Retry'))
                                  ])))
                      : RefreshIndicator(
                          onRefresh: _load,
                          child: ListView(
                              padding:
                                  const EdgeInsets.fromLTRB(12, 12, 12, 100),
                              children: [
                                if (_items.isEmpty)
                                  const Padding(
                                      padding: EdgeInsets.all(30),
                                      child: Text(
                                          'No follow-ups here. Schedule the next action from a lead.',
                                          textAlign: TextAlign.center)),
                                for (final f in _items)
                                  Card(
                                      elevation: 0,
                                      shape: RoundedRectangleBorder(
                                          borderRadius:
                                              BorderRadius.circular(16),
                                          side: const BorderSide(
                                              color: Color(0xFFE2E8F0))),
                                      child: Padding(
                                          padding: const EdgeInsets.all(14),
                                          child: Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.start,
                                              children: [
                                                Row(children: [
                                                  Icon(
                                                      f['followup_type'] ==
                                                              'meeting'
                                                          ? Icons
                                                              .groups_outlined
                                                          : f['followup_type'] ==
                                                                  'call'
                                                              ? Icons
                                                                  .call_outlined
                                                              : Icons
                                                                  .chat_outlined,
                                                      color: const Color(
                                                          0xFF0D6EFD)),
                                                  const SizedBox(width: 8),
                                                  Expanded(
                                                      child: Text(
                                                          '${toBeginningOfSentenceCase('${f['followup_type']}')} · ${f['lead_name']}',
                                                          style: const TextStyle(
                                                              fontWeight:
                                                                  FontWeight
                                                                      .w700))),
                                                  Text('${f['display_status']}',
                                                      style: TextStyle(
                                                          color:
                                                              f['display_status'] ==
                                                                      'overdue'
                                                                  ? Colors.red
                                                                  : Colors.blue,
                                                          fontSize: 12))
                                                ]),
                                                const SizedBox(height: 8),
                                                Text(
                                                    followupTime(
                                                        f['scheduled_at']),
                                                    style: const TextStyle(
                                                        fontWeight:
                                                            FontWeight.w600)),
                                                Text(
                                                    'Responsible: ${f['assigned_name']}',
                                                    style: const TextStyle(
                                                        color:
                                                            Color(0xFF64748B))),
                                                if (f['notes'] != null)
                                                  Padding(
                                                      padding:
                                                          const EdgeInsets.only(
                                                              top: 8),
                                                      child: Text(
                                                          '${f['notes']}')),
                                                if (f['result_note'] != null)
                                                  Text(
                                                      'Result: ${f['result_note']}'),
                                                if (f['rescheduled_from_id'] !=
                                                    null)
                                                  Text(
                                                      'Previous schedule: #${f['rescheduled_from_id']} (saved in history)',
                                                      style: const TextStyle(
                                                          fontSize: 12,
                                                          color:
                                                              Colors.blueGrey)),
                                                if (f['completed_at'] != null)
                                                  Text(
                                                      'Completed: ${followupTime(f['completed_at'])}',
                                                      style: const TextStyle(
                                                          fontSize: 12,
                                                          color: Colors.green)),
                                                if (f['can_act'] == true)
                                                  Wrap(spacing: 8, children: [
                                                    TextButton.icon(
                                                        onPressed: () => _form(
                                                            item: f,
                                                            action: 'done'),
                                                        icon: const Icon(Icons
                                                            .check_circle_outline),
                                                        label: const Text(
                                                            'Mark done')),
                                                    TextButton.icon(
                                                        onPressed: () => _form(
                                                            item: f,
                                                            action:
                                                                'reschedule'),
                                                        icon: const Icon(
                                                            Icons.event_repeat),
                                                        label: const Text(
                                                            'Reschedule'))
                                                  ]),
                                              ]))),
                                if (_lastPage > 1)
                                  Row(
                                      mainAxisAlignment:
                                          MainAxisAlignment.center,
                                      children: [
                                        IconButton(
                                            onPressed: _page > 1
                                                ? () {
                                                    _page--;
                                                    _load();
                                                  }
                                                : null,
                                            icon:
                                                const Icon(Icons.chevron_left)),
                                        Text('$_page / $_lastPage'),
                                        IconButton(
                                            onPressed: _page < _lastPage
                                                ? () {
                                                    _page++;
                                                    _load();
                                                  }
                                                : null,
                                            icon:
                                                const Icon(Icons.chevron_right))
                                      ]),
                              ]))),
        ]));
  }
}

class FollowupForm extends StatefulWidget {
  const FollowupForm(
      {super.key,
      required this.businessId,
      this.leadId,
      required this.employees,
      this.defaultOwner,
      this.item,
      this.action});
  final String businessId;
  final String? leadId, action;
  final List<Map<String, dynamic>> employees;
  final int? defaultOwner;
  final Map<String, dynamic>? item;
  @override
  State<FollowupForm> createState() => _FollowupFormState();
}

class _FollowupFormState extends State<FollowupForm> {
  final _key = GlobalKey<FormState>();
  final _note = TextEditingController(), _result = TextEditingController();
  final _requestKey = const Uuid().v4();
  String _type = 'call';
  int? _owner;
  int _reminder = 15;
  DateTime? _date;
  bool _saving = false;
  String? _error;
  @override
  void initState() {
    super.initState();
    _owner = widget.defaultOwner;
  }

  @override
  void dispose() {
    _note.dispose();
    _result.dispose();
    super.dispose();
  }

  Future<void> _pick() async {
    final now =
        DateTime.now().toUtc().add(const Duration(hours: 5, minutes: 30));
    final day = await showDatePicker(
        context: context,
        initialDate: _date ?? now,
        firstDate: DateTime(now.year, now.month, now.day),
        lastDate: DateTime(now.year + 5));
    if (day == null || !mounted) return;
    final time = await showTimePicker(
        context: context, initialTime: TimeOfDay.fromDateTime(_date ?? now));
    if (time != null && mounted) {
      setState(() => _date =
          DateTime(day.year, day.month, day.day, time.hour, time.minute));
    }
  }

  Future<void> _save() async {
    if (!_key.currentState!.validate()) return;
    if (widget.action != 'done' && _date == null) {
      setState(() => _error = 'Choose a date and time.');
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    final data = <String, dynamic>{};
    if (widget.action != null) {
      data['action'] = widget.action;
      data['result_note'] = _result.text.trim();
    } else {
      data.addAll({
        'followup_type': _type,
        'assigned_to': _owner,
        'notes': _note.text.trim(),
        'reminder_minutes': _reminder,
        'request_key': _requestKey
      });
    }
    if (_date != null) {
      final d = _date!;
      data['scheduled_at'] =
          DateTime.utc(d.year, d.month, d.day, d.hour, d.minute)
              .subtract(const Duration(hours: 5, minutes: 30))
              .toIso8601String();
    }
    try {
      final api = ApiClient();
      if (widget.action == null) {
        await api.post(
            '/businesses/${widget.businessId}/leads/${widget.leadId}/followups',
            data: data);
      } else {
        await api.put(
            '/businesses/${widget.businessId}/followups/${widget.item!['id']}',
            data: data);
      }
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() {
          _saving = false;
          _error = e.toString();
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => PopScope(
      canPop: !_saving,
      child: AlertDialog(
          title: Text(widget.action == 'done'
              ? 'Complete follow-up'
              : widget.action == 'reschedule'
                  ? 'Reschedule follow-up'
                  : 'Schedule Follow-up'),
          content: SizedBox(
              width: 420,
              child: SingleChildScrollView(
                  child: Form(
                      key: _key,
                      child: Column(mainAxisSize: MainAxisSize.min, children: [
                        if (widget.action == null) ...[
                          DropdownButtonFormField<String>(
                              isExpanded: true,
                              initialValue: _type,
                              decoration: const InputDecoration(
                                  labelText: 'What needs to be done?'),
                              items: [
                                for (final t in ['call', 'whatsapp', 'meeting'])
                                  DropdownMenuItem(
                                      value: t,
                                      child: Text(toBeginningOfSentenceCase(t)))
                              ],
                              onChanged: _saving
                                  ? null
                                  : (v) => setState(() => _type = v!)),
                          const SizedBox(height: 12),
                          DropdownButtonFormField<int>(
                              initialValue:
                                  widget.employees.any((e) => e['id'] == _owner)
                                      ? _owner
                                      : null,
                              isExpanded: true,
                              decoration: const InputDecoration(
                                  labelText: 'Responsible employee'),
                              items: [
                                for (final e in widget.employees)
                                  DropdownMenuItem(
                                      value: e['id'] as int,
                                      child: Text('${e['name']}',
                                          overflow: TextOverflow.ellipsis))
                              ],
                              validator: (v) =>
                                  v == null ? 'Select an employee' : null,
                              onChanged: _saving
                                  ? null
                                  : (v) => setState(() => _owner = v)),
                          const SizedBox(height: 12),
                          TextFormField(
                              controller: _note,
                              maxLength: 2000,
                              maxLines: 2,
                              enabled: !_saving,
                              decoration: const InputDecoration(
                                  labelText: 'Short note',
                                  hintText:
                                      'Confirm quantity before sending quotation')),
                        ],
                        if (widget.action != 'done') ...[
                          OutlinedButton.icon(
                              onPressed: _saving ? null : _pick,
                              icon: const Icon(Icons.event),
                              label: Text(_date == null
                                  ? 'Choose date & time (IST)'
                                  : '${DateFormat('dd MMM yyyy, hh:mm a').format(_date!)} IST')),
                          if (widget.action == null)
                            DropdownButtonFormField<int>(
                                isExpanded: true,
                                initialValue: _reminder,
                                decoration: const InputDecoration(
                                    labelText: 'Internal reminder'),
                                items: [
                                  for (final m in [5, 15, 30, 60])
                                    DropdownMenuItem(
                                        value: m,
                                        child: Text('$m minutes before'))
                                ],
                                onChanged: _saving
                                    ? null
                                    : (v) => setState(() => _reminder = v!)),
                        ],
                        if (widget.action != null)
                          TextFormField(
                              controller: _result,
                              maxLength: 2000,
                              maxLines: 3,
                              enabled: !_saving,
                              decoration: InputDecoration(
                                  labelText: widget.action == 'done'
                                      ? 'Short result'
                                      : 'Reschedule reason',
                                  hintText: 'Interested; send quotation'),
                              validator: (v) => (v ?? '').trim().isEmpty
                                  ? 'Please enter a short result or reason'
                                  : null),
                        const SizedBox(height: 8),
                        const Text(
                            'Only the responsible employee is reminded. No customer message will be sent.',
                            style: TextStyle(
                                fontSize: 12, color: Colors.blueGrey)),
                        if (_error != null)
                          Text(_error!,
                              style: const TextStyle(color: Colors.red)),
                      ])))),
          actions: [
            TextButton(
                onPressed: _saving ? null : () => Navigator.pop(context),
                child: const Text('Cancel')),
            FilledButton(
                onPressed: _saving ? null : _save,
                child: Text(_saving ? 'Saving…' : 'Save'))
          ]));
}
