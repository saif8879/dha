import 'dart:convert';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:uuid/uuid.dart';
import '../../../core/tenant/tenant_notifier.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/dhanode_authenticated_header.dart';
import '../data/voice_repository.dart';

class VoiceCallingScreen extends ConsumerStatefulWidget {
  const VoiceCallingScreen({super.key});
  @override
  ConsumerState<VoiceCallingScreen> createState() => _VoiceCallingScreenState();
}

class _VoiceCallingScreenState extends ConsumerState<VoiceCallingScreen> {
  final _repo = VoiceRepository();
  Map<String, dynamic> _overview = {},
      _templates = {},
      _campaigns = {},
      _reports = {};
  final Map<String, dynamic> _filters = {};
  bool _loading = true, _busy = false;
  String? _error;
  int _epoch = 0;
  String get _business => ref.read(tenantProvider).activeBusiness?.id ?? '';
  bool get _manage => _overview['can_manage'] == true;
  List<Map<String, dynamic>> _rows(Map<String, dynamic> page) =>
      (page['data'] as List? ?? [])
          .whereType<Map>()
          .map((r) => Map<String, dynamic>.from(r))
          .toList();

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    if (!mounted) return;
    final epoch = ++_epoch;
    final business = _business;
    if (business.isEmpty) {
      setState(() {
        _loading = false;
        _error = 'Select a business to open Voice Calling.';
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await Future.wait([
        _repo.get(business, ''),
        _repo.get(business, '/templates'),
        _repo.get(business, '/campaigns'),
        _repo.get(business, '/reports', query: _filters),
      ]);
      if (!mounted || epoch != _epoch) return;
      setState(() {
        _overview = data[0];
        _templates = data[1];
        _campaigns = data[2];
        _reports = data[3];
      });
    } catch (e) {
      if (mounted && epoch == _epoch) setState(() => _error = e.toString());
    } finally {
      if (mounted && epoch == _epoch) setState(() => _loading = false);
    }
  }

  void _notice(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> _action(Future<void> Function() run) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await run();
    } catch (e) {
      _notice(e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _page(String path, int page) => _action(() async {
        final epoch = _epoch;
        final data = await _repo.get(_business, path,
            query: {'page': page, if (path == '/reports') ..._filters});
        if (!mounted || epoch != _epoch) return;
        setState(() {
          if (path == '/templates') _templates = data;
          if (path == '/campaigns') _campaigns = data;
          if (path == '/reports') _reports = data;
        });
      });

  Future<bool> _form(String title, List<Widget> Function(StateSetter) fields,
      Future<void> Function() save,
      {String button = 'Save'}) async {
    bool saving = false;
    String? error;
    final result = await showModalBottomSheet<bool>(
        context: context,
        isScrollControlled: true,
        useSafeArea: true,
        backgroundColor: Colors.white,
        builder: (sheet) => StatefulBuilder(
            builder: (sheet, update) => PopScope(
                  canPop: !saving,
                  child: Padding(
                    padding: EdgeInsets.fromLTRB(
                        20, 20, 20, MediaQuery.viewInsetsOf(sheet).bottom + 20),
                    child: ConstrainedBox(
                        constraints: BoxConstraints(
                            maxHeight: MediaQuery.sizeOf(sheet).height * .78),
                        child: Column(
                            mainAxisSize: MainAxisSize.min,
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Row(children: [
                                Expanded(
                                    child: Text(title,
                                        style: const TextStyle(
                                            fontSize: 20,
                                            fontWeight: FontWeight.w800))),
                                IconButton(
                                    onPressed: saving
                                        ? null
                                        : () => Navigator.pop(sheet, false),
                                    icon: const Icon(Icons.close))
                              ]),
                              const SizedBox(height: 12),
                              Flexible(
                                  child: SingleChildScrollView(
                                      child: AbsorbPointer(
                                          absorbing: saving,
                                          child: Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.stretch,
                                              children: fields((change) {
                                                if (sheet.mounted) {
                                                  update(change);
                                                }
                                              }))))),
                              if (error != null)
                                Padding(
                                    padding: const EdgeInsets.symmetric(
                                        vertical: 10),
                                    child: Text(error!,
                                        style: const TextStyle(
                                            color: DhanodeColors.error))),
                              const SizedBox(height: 12),
                              FilledButton(
                                  onPressed: saving
                                      ? null
                                      : () async {
                                          update(() {
                                            saving = true;
                                            error = null;
                                          });
                                          try {
                                            await save();
                                            if (sheet.mounted) {
                                              Navigator.pop(sheet, true);
                                            }
                                          } catch (e) {
                                            if (sheet.mounted) {
                                              update(() {
                                                error = e.toString();
                                                saving = false;
                                              });
                                            }
                                          }
                                        },
                                  child:
                                      Text(saving ? 'Please wait...' : button)),
                            ])),
                  ),
                )));
    return result == true;
  }

  Widget _input(TextEditingController c, String label,
          {int lines = 1, int? max, TextInputType? keyboard}) =>
      Padding(
          padding: const EdgeInsets.only(bottom: 14),
          child: TextField(
              controller: c,
              maxLines: lines,
              maxLength: max,
              keyboardType: keyboard,
              onTapOutside: (_) =>
                  FocusManager.instance.primaryFocus?.unfocus(),
              decoration: InputDecoration(labelText: label)));

  Future<void> _upload() async {
    final business = _business;
    final name = TextEditingController(), script = TextEditingController();
    String? path, filename, pickerError;
    final saved = await _form(
        'New voice template',
        (update) => [
              const Text(
                  'Upload MP3 or WAV, up to 30 seconds / 10 MB. Recordings go through workspace review before use.'),
              const SizedBox(height: 16),
              _input(name, 'Template name', max: 120),
              _input(script, 'Script / transcript (optional)',
                  lines: 3, max: 4000),
              OutlinedButton.icon(
                  icon: const Icon(Icons.audio_file_outlined),
                  label: Text(filename ?? 'Choose MP3 / WAV'),
                  onPressed: () async {
                    try {
                      final file = await FilePicker.platform.pickFiles(
                          type: FileType.custom,
                          allowedExtensions: ['mp3', 'wav']);
                      if (file != null && mounted) {
                        update(() {
                          path = file.files.single.path;
                          filename = file.files.single.name;
                          pickerError = null;
                        });
                      }
                    } catch (_) {
                      update(() => pickerError =
                          'Could not open the audio picker. Please try again.');
                    }
                  }),
              if (pickerError != null)
                Text(pickerError!,
                    style: const TextStyle(color: DhanodeColors.error)),
            ], () async {
      if (name.text.trim().isEmpty || path == null) {
        throw Exception('Enter a name and choose an audio file.');
      }
      await _repo.upload(business, name.text.trim(), script.text.trim(), path!);
    }, button: 'Submit for workspace review');
    // Controllers may still be used by the sheet's closing animation.
    if (saved) {
      _notice('Recording submitted for workspace review.');
      await _load();
    }
  }

  Future<void> _review(Map<String, dynamic> row) async {
    final business = _business;
    final note = TextEditingController();
    String status = 'approved';
    final saved = await _form(
        'Review recording',
        (update) => [
              Text('${row['name']} • ${row['duration_seconds']} seconds'),
              const SizedBox(height: 8),
              const Text('This is a workspace review, not HSPSMS approval.'),
              const SizedBox(height: 16),
              DropdownButtonFormField<String>(
                  initialValue: status,
                  decoration: const InputDecoration(labelText: 'Decision'),
                  items: const [
                    DropdownMenuItem(
                        value: 'approved',
                        child: Text('Approve for workspace use')),
                    DropdownMenuItem(
                        value: 'rejected', child: Text('Reject recording')),
                  ],
                  onChanged: (v) => update(() => status = v!)),
              const SizedBox(height: 16),
              _input(note, 'Review note', lines: 2, max: 1000),
            ], () async {
      await _repo.post(business, '/templates/${row['public_id']}/review',
          {'status': status, 'note': note.text});
    });
    if (saved) {
      _notice('Review saved.');
      await _load();
    }
  }

  Future<List<Map<String, dynamic>>> _approvedTemplates() async {
    final all = <Map<String, dynamic>>[];
    int page = 1, last = 1;
    final business = _business;
    do {
      final result =
          await _repo.get(business, '/templates', query: {'page': page});
      all.addAll(_rows(result).where((r) => r['status'] == 'approved'));
      last = (result['last_page'] as num?)?.toInt() ?? 1;
      page++;
    } while (page <= last);
    return all;
  }

  Future<void> _createCampaign() async {
    final templates = await _approvedTemplates();
    if (!mounted) return;
    if (templates.isEmpty) {
      _notice('Upload and approve a recording first.');
      return;
    }
    final business = _business;
    final name = TextEditingController(), params = TextEditingController();
    String template = templates.first['public_id'], submenu = '';
    bool dtmf = false;
    final indiaNow =
        DateTime.now().toUtc().add(const Duration(hours: 5, minutes: 30));
    DateTime start = indiaNow, end = indiaNow;
    TimeOfDay time = TimeOfDay.fromDateTime(indiaNow);
    final date = DateFormat('yyyy-MM-dd');
    final saved = await _form(
        'New voice campaign',
        (update) => [
              _input(name, 'Campaign name', max: 120),
              DropdownButtonFormField<String>(
                  initialValue: template,
                  isExpanded: true,
                  decoration:
                      const InputDecoration(labelText: 'Approved recording'),
                  items: templates
                      .map((t) => DropdownMenuItem<String>(
                          value: t['public_id'],
                          child: Text('${t['name']}',
                              overflow: TextOverflow.ellipsis)))
                      .toList(),
                  onChanged: (v) => template = v!),
              SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Capture keypad response (DTMF)'),
                  value: dtmf,
                  onChanged: (v) => update(() {
                        dtmf = v;
                        if (!v) submenu = '';
                      })),
              if (dtmf)
                DropdownButtonFormField<String>(
                    initialValue: submenu,
                    isExpanded: true,
                    decoration: const InputDecoration(
                        labelText: 'After key-press audio (optional)'),
                    items: [
                      const DropdownMenuItem(
                          value: '', child: Text('No follow-up recording')),
                      ...templates.map((t) => DropdownMenuItem<String>(
                          value: t['public_id'],
                          child: Text('${t['name']}',
                              overflow: TextOverflow.ellipsis)))
                    ],
                    onChanged: (v) => submenu = v ?? ''),
              const SizedBox(height: 12),
              const Text('Campaign schedule • India time (IST)'),
              ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Start: ${date.format(start)}'),
                  trailing: const Icon(Icons.calendar_month),
                  onTap: () async {
                    final selected = await showDatePicker(
                        context: context,
                        initialDate: start,
                        firstDate: indiaNow,
                        lastDate: indiaNow.add(const Duration(days: 365)));
                    if (selected != null && mounted) {
                      update(() {
                        start = selected;
                        if (end.isBefore(start)) end = start;
                      });
                    }
                  }),
              ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('End: ${date.format(end)}'),
                  trailing: const Icon(Icons.calendar_month),
                  onTap: () async {
                    final selected = await showDatePicker(
                        context: context,
                        initialDate: end,
                        firstDate: start,
                        lastDate: start.add(const Duration(days: 365)));
                    if (selected != null && mounted) {
                      update(() => end = selected);
                    }
                  }),
              ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Start time: ${time.format(context)} IST'),
                  trailing: const Icon(Icons.schedule),
                  onTap: () async {
                    final selected = await showTimePicker(
                        context: context, initialTime: time);
                    if (selected != null && mounted) {
                      update(() => time = selected);
                    }
                  }),
              _input(params, 'Additional report parameters (JSON, optional)',
                  lines: 2),
            ], () async {
      if (name.text.trim().isEmpty) throw Exception('Enter a campaign name.');
      final extra = params.text.trim().isEmpty
          ? <String, dynamic>{}
          : jsonDecode(params.text);
      if (extra is! Map<String, dynamic>) {
        throw Exception('Additional parameters must be a JSON object.');
      }
      await _repo.post(business, '/campaigns', {
        'name': name.text.trim(),
        'template_id': template,
        if (submenu.isNotEmpty) 'submenu_template_id': submenu,
        'is_dtmf': dtmf,
        'start_date': date.format(start),
        'end_date': date.format(end),
        'start_time':
            '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}:00',
        if (extra.isNotEmpty) 'additional_params': extra
      });
    }, button: 'Save campaign draft');
    if (saved) {
      _notice('Draft saved. Register it before sending calls.');
      await _load();
    }
  }

  Future<void> _push(Map<String, dynamic> campaign) async {
    final business = _business, key = const Uuid().v4();
    final numbers = TextEditingController();
    bool consent = false;
    String? importError;
    final saved = await _form(
        'Send voice calls',
        (update) => [
              Text('${campaign['name']}',
                  style: const TextStyle(fontWeight: FontWeight.w800)),
              const Text(
                  'Calls may incur provider charges. Use comma-separated or one-per-line mobile numbers (with or without +91). Up to 10,000; sent in batches of 500.'),
              const SizedBox(height: 16),
              _input(numbers, 'Mobile numbers', lines: 5),
              OutlinedButton.icon(
                  icon: const Icon(Icons.upload_file),
                  label: const Text('Import one-column CSV / TXT'),
                  onPressed: () async {
                    try {
                      final file = await FilePicker.platform.pickFiles(
                          type: FileType.custom,
                          allowedExtensions: ['csv', 'txt'],
                          withData: true);
                      if (file == null || !mounted) return;
                      if (file.files.single.size > 200000) {
                        update(() => importError =
                            'Import file must be smaller than 200 KB.');
                        return;
                      }
                      final bytes = file.files.single.bytes;
                      if (bytes != null) {
                        update(() => importError = null);
                        update(() => numbers.text = utf8
                            .decode(bytes)
                            .replaceFirst(
                                RegExp(r'^(phone|mobile|number)\s*\r?\n',
                                    caseSensitive: false),
                                ''));
                      }
                    } catch (_) {
                      update(() => importError =
                          'Unable to read this file. Choose a UTF-8 CSV or TXT file with one phone number per line.');
                    }
                  }),
              if (importError != null)
                Text(importError!,
                    style: const TextStyle(color: DhanodeColors.error)),
              CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text(
                      'I have permission to call these recipients and confirm this paid submission.'),
                  value: consent,
                  onChanged: (v) => update(() => consent = v ?? false)),
            ], () async {
      if (!consent || numbers.text.trim().isEmpty) {
        throw Exception('Add recipients and confirm permission to call.');
      }
      await _repo.post(business, '/campaigns/${campaign['public_id']}/push', {
        'numbers': numbers.text,
        'request_key': key,
        'consent_confirmed': true
      });
    }, button: 'Confirm & queue calls');
    if (saved) {
      _notice('Calls queued. Track delivery in Reports.');
      await _load();
    }
  }

  Future<void> _batches(Map<String, dynamic> campaign) async {
    final business = _business;
    int page = 1;
    String? batchError;
    Map<String, dynamic> data = await _repo.get(
        business, '/campaigns/${campaign['public_id']}/batches');
    if (!mounted) return;
    Future<void> changePage(int next, StateSetter update) async {
      try {
        final result = await _repo.get(
            business, '/campaigns/${campaign['public_id']}/batches',
            query: {'page': next});
        update(() {
          page = next;
          data = result;
          batchError = null;
        });
      } catch (e) {
        update(() => batchError = e.toString());
      }
    }

    await _form(
        'Campaign submissions',
        (update) => [
              if (batchError != null)
                Text(batchError!,
                    style: const TextStyle(color: DhanodeColors.error)),
              ..._rows(data).map((r) => ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(
                      '${r['recipient_count']} recipients • ${r['status']}'),
                  subtitle: Text('${r['created_at']}\n${r['error'] ?? ''}'),
                  trailing: _manage && r['status'] == 'queued'
                      ? IconButton(
                          tooltip: 'Cancel unsent batch',
                          icon: const Icon(Icons.cancel_outlined),
                          onPressed: () async {
                            try {
                              await _repo.post(
                                  business,
                                  '/campaigns/${campaign['public_id']}/batches/${r['public_id']}/cancel',
                                  {});
                              final refreshed = await _repo.get(business,
                                  '/campaigns/${campaign['public_id']}/batches',
                                  query: {'page': page});
                              if (mounted) update(() => data = refreshed);
                            } catch (e) {
                              update(() => batchError = e.toString());
                            }
                          })
                      : null)),
              if (_rows(data).isEmpty) const Text('No calls submitted yet.'),
              Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
                TextButton(
                    onPressed:
                        page > 1 ? () => changePage(page - 1, update) : null,
                    child: const Text('Previous')),
                Text('Page $page'),
                TextButton(
                    onPressed: data['next_page_url'] != null
                        ? () => changePage(page + 1, update)
                        : null,
                    child: const Text('Next')),
              ]),
            ],
        () async {},
        button: 'Done');
  }

  Future<void> _filterReports() async {
    final phone = TextEditingController(text: _filters['phone'] ?? ''),
        dtmf = TextEditingController(text: _filters['dtmf'] ?? '');
    final from = TextEditingController(text: _filters['from'] ?? ''),
        to = TextEditingController(text: _filters['to'] ?? '');
    String status = _filters['status'] ?? '';
    final saved = await _form(
        'Filter reports',
        (update) => [
              _input(phone, 'Mobile number', keyboard: TextInputType.phone),
              _input(dtmf, 'Keypad response'),
              _input(from, 'From date (YYYY-MM-DD)'),
              _input(to, 'To date (YYYY-MM-DD)'),
              DropdownButtonFormField<String>(
                  initialValue: status,
                  decoration:
                      const InputDecoration(labelText: 'Delivery state'),
                  items: [
                    '',
                    'queued',
                    'submitting',
                    'accepted',
                    'reported',
                    'unknown',
                    'failed',
                    'cancelled'
                  ]
                      .map((s) => DropdownMenuItem(
                          value: s,
                          child: Text(s.isEmpty ? 'All statuses' : s)))
                      .toList(),
                  onChanged: (v) => status = v ?? ''),
            ], () async {
      final filters = <String, dynamic>{
        if (_filters['campaign'] != null) 'campaign': _filters['campaign'],
        if (phone.text.isNotEmpty) 'phone': phone.text,
        if (dtmf.text.isNotEmpty) 'dtmf': dtmf.text,
        if (from.text.isNotEmpty) 'from': from.text,
        if (to.text.isNotEmpty) 'to': to.text,
        if (status.isNotEmpty) 'status': status
      };
      final result = await _repo.get(_business, '/reports', query: filters);
      if (mounted) {
        setState(() {
          _filters
            ..clear()
            ..addAll(filters);
          _reports = result;
        });
      }
    }, button: 'Apply filters');
    if (saved) _notice('Report filters applied.');
  }

  Future<void> _export() => _action(() async {
        final bytes = await _repo.export(_business, _filters);
        final saved = await FilePicker.platform.saveFile(
            dialogTitle: 'Save call reports',
            fileName: 'voice-call-reports.csv',
            bytes: bytes);
        if (saved != null) _notice('Call reports saved.');
      });

  Widget _card(List<Widget> children) => Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Card(
          child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: children))));

  Widget _title(String text) => Text(text,
      style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800));
  Widget _status(dynamic status) => Align(
      alignment: Alignment.centerLeft,
      child: Chip(
          backgroundColor: DhanodeColors.primaryLight,
          side: BorderSide.none,
          label: Text('$status'.replaceAll('_', ' '),
              style: const TextStyle(color: DhanodeColors.primary))));
  Widget _empty(String message) => _card([
        const Icon(Icons.phone_in_talk_outlined,
            size: 38, color: DhanodeColors.primary),
        const SizedBox(height: 12),
        Text(message, textAlign: TextAlign.center)
      ]);
  Widget _pager(Map<String, dynamic> page, String path) =>
      Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
        TextButton(
            onPressed: !_busy && page['prev_page_url'] != null
                ? () => _page(path, (page['current_page'] as num).toInt() - 1)
                : null,
            child: const Text('Previous')),
        Text('${page['current_page'] ?? 1} / ${page['last_page'] ?? 1}'),
        TextButton(
            onPressed: !_busy && page['next_page_url'] != null
                ? () => _page(path, (page['current_page'] as num).toInt() + 1)
                : null,
            child: const Text('Next')),
      ]);
  Widget _list(List<Widget> items) => RefreshIndicator(
      onRefresh: _load,
      child: ListView(
          padding: const EdgeInsets.all(16),
          physics: const AlwaysScrollableScrollPhysics(),
          children: items));

  Widget _overviewTab() {
    final stats = Map<String, dynamic>.from(_overview['stats'] as Map? ?? {});
    return _list([
      _card([
        _title('Voice campaigns, in one place'),
        const SizedBox(height: 8),
        const Text(
            'Create a recording, review it, register a campaign, then send calls and track every response.'),
        if (_overview['configured'] != true) ...[
          const SizedBox(height: 12),
          const Text(
              'Calling setup pending. Ask your administrator to complete the provider connection.',
              style: TextStyle(color: DhanodeColors.error))
        ]
      ]),
      LayoutBuilder(
          builder: (context, constraints) => Wrap(
              spacing: 12,
              runSpacing: 12,
              children: stats.entries
                  .map((e) => SizedBox(
                      width: (constraints.maxWidth - 12) / 2,
                      child: _card([
                        Text('${e.value}',
                            style: const TextStyle(
                                fontSize: 23,
                                fontWeight: FontWeight.w900,
                                color: DhanodeColors.primary)),
                        Text(e.key.replaceAll('_', ' ')),
                      ])))
                  .toList())),
      _card([
        _title('Call status breakdown'),
        ...(_overview['status_breakdown'] as List? ?? []).map((r) => ListTile(
            contentPadding: EdgeInsets.zero,
            title: Text('${r['status']}'),
            trailing: Text('${r['total']}')))
      ]),
      _card([
        _title('Keypad responses'),
        ...(_overview['dtmf_breakdown'] as List? ?? []).map((r) => ListTile(
            contentPadding: EdgeInsets.zero,
            title: Text('Key ${r['user_input']}'),
            trailing: Text('${r['total']}')))
      ]),
      _card([
        Text('${_overview['report_note'] ?? ''}'),
        const SizedBox(height: 12),
        Text('${_overview['approval_note'] ?? ''}')
      ]),
    ]);
  }

  Widget _templatesTab() => _list([
        if (_manage)
          Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: FilledButton.icon(
                  onPressed: _busy ? null : _upload,
                  icon: const Icon(Icons.add),
                  label: const Text('Upload voice template'))),
        if (_rows(_templates).isEmpty)
          _empty('No recordings yet. Add a 30-second MP3 or WAV template.'),
        ..._rows(_templates).map((r) => _card([
              _title('${r['name']}'),
              _status(r['status']),
              Text('${r['duration_seconds']} seconds • Workspace review'),
              if (r['script'] != null)
                Padding(
                    padding: const EdgeInsets.only(top: 8),
                    child: Text('${r['script']}')),
              if (r['review_note'] != null)
                Text('Review note: ${r['review_note']}'),
              Wrap(spacing: 8, children: [
                TextButton.icon(
                    icon: const Icon(Icons.play_circle_outline),
                    label: const Text('Preview audio'),
                    onPressed: () => _action(() async {
                          if (!await launchUrl(
                              Uri.parse('${r['audio_url']}'))) {
                            throw Exception('Could not open audio preview.');
                          }
                        })),
                if (_overview['can_approve'] == true &&
                    r['status'] == 'pending_review')
                  TextButton(
                      onPressed: () => _review(r),
                      child: const Text('Review recording'))
              ]),
            ])),
        _pager(_templates, '/templates'),
      ]);

  Widget _campaignsTab() => _list([
        if (_manage)
          Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: FilledButton.icon(
                  onPressed: _busy ? null : () => _action(_createCampaign),
                  icon: const Icon(Icons.add_call),
                  label: const Text('New campaign'))),
        if (_rows(_campaigns).isEmpty) _empty('No voice campaigns yet.'),
        ..._rows(_campaigns).map((r) => _card([
              _title('${r['name']}'),
              _status(r['status']),
              Text(
                  '${r['start_date']} – ${r['end_date']}\nStarts ${r['start_time']} IST • DTMF ${r['is_dtmf'] == 1 || r['is_dtmf'] == true ? 'on' : 'off'}'),
              if (r['provider_campaign_id'] != null)
                SelectableText('Provider ID: ${r['provider_campaign_id']}'),
              if (r['error'] != null)
                Text('${r['error']}',
                    style: const TextStyle(color: DhanodeColors.error)),
              Wrap(spacing: 8, children: [
                if (_manage && r['status'] == 'draft')
                  FilledButton(
                      onPressed: _busy || _overview['configured'] != true
                          ? null
                          : () => _action(() async {
                                await _repo.post(
                                    _business,
                                    '/campaigns/${r['public_id']}/register',
                                    {});
                                _notice('Campaign registered.');
                                await _load();
                              }),
                      child: const Text('Register campaign')),
                if (_manage && r['status'] == 'ready')
                  FilledButton(
                      onPressed: _busy || _overview['configured'] != true
                          ? null
                          : () => _push(r),
                      child: const Text('Send calls')),
                TextButton(
                    onPressed: _busy ? null : () => _action(() => _batches(r)),
                    child: const Text('Submissions')),
                Builder(
                    builder: (tabContext) => TextButton(
                        onPressed: () async {
                          setState(() {
                            _filters.clear();
                            _filters['campaign'] = r['public_id'];
                          });
                          await _page('/reports', 1);
                          if (tabContext.mounted) {
                            DefaultTabController.of(tabContext).animateTo(3);
                          }
                        },
                        child: const Text('View reports'))),
              ]),
            ])),
        _pager(_campaigns, '/campaigns'),
      ]);

  Widget _reportsTab() => _list([
        Wrap(spacing: 8, children: [
          OutlinedButton.icon(
              onPressed: _busy ? null : _filterReports,
              icon: const Icon(Icons.filter_list),
              label: const Text('Filters')),
          OutlinedButton.icon(
              onPressed: _busy ? null : _export,
              icon: const Icon(Icons.download),
              label: const Text('Export CSV')),
          if (_filters.isNotEmpty)
            TextButton(
                onPressed: () {
                  setState(_filters.clear);
                  _page('/reports', 1);
                },
                child: const Text('Clear filters'))
        ]),
        const Padding(
            padding: EdgeInsets.symmetric(vertical: 12),
            child: Text(
                'All timestamps are India time (IST). Reports appear after provider callbacks.')),
        if (_rows(_reports).isEmpty)
          _empty('No call reports match these filters.'),
        ..._rows(_reports).map((r) => _card([
              _title('+91 ${r['phone']}'),
              _status(r['status']),
              SelectableText(
                  'Tracking ID: ${r['tracking_id'] ?? 'Awaiting provider'}'),
              SelectableText(
                  'Campaign ID: ${r['provider_campaign_id'] ?? 'Pending'}'),
              if (r['additional_params'] != null &&
                  r['additional_params'] != '[]')
                Text('Additional parameters: ${r['additional_params']}'),
              const SizedBox(height: 8),
              Text(
                  'Provider status: ${r['customer_status'] ?? 'Awaiting report'}'),
              Text(
                  'Submitted: ${r['created_at']}\nCall started: ${r['call_time'] ?? '—'}\nAnswered: ${r['customer_answer_time'] ?? '—'}\nEnded: ${r['hangup_time'] ?? '—'}'),
              const Divider(height: 24),
              Text(
                  'Key pressed: ${r['user_input'] ?? '—'}\nBilled duration: ${r['bill_sec']} seconds\nProvider credits: ${r['total_credit']}'),
            ])),
        _pager(_reports, '/reports'),
      ]);

  @override
  Widget build(BuildContext context) => DefaultTabController(
      length: 4,
      child: Scaffold(
        backgroundColor: DhanodeColors.lightBackground,
        appBar: DhanodeAuthenticatedHeader(
            title: 'Voice Calling',
            showScopeFilters: true,
            onScopeChanged: () {
              _filters.clear();
              _load();
            }),
        body: SafeArea(
            top: false,
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(
                        child: Padding(
                            padding: const EdgeInsets.all(24),
                            child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(_error!, textAlign: TextAlign.center),
                                  TextButton(
                                      onPressed: _load,
                                      child: const Text('Try again'))
                                ])))
                    : Column(children: [
                        const Material(
                            color: Colors.white,
                            child: TabBar(
                                isScrollable: true,
                                tabAlignment: TabAlignment.start,
                                tabs: [
                                  Tab(text: 'Overview'),
                                  Tab(text: 'Templates'),
                                  Tab(text: 'Campaigns'),
                                  Tab(text: 'Reports')
                                ])),
                        if (_busy) const LinearProgressIndicator(),
                        Expanded(
                            child: TabBarView(children: [
                          _overviewTab(),
                          _templatesTab(),
                          _campaignsTab(),
                          _reportsTab()
                        ])),
                      ])),
      ));
}
