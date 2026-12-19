import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_colors.dart';
import 'social_engagement_tabs.dart';
import 'social_screen.dart';
import 'social_shared.dart';

/// Lead fields a custom lead-form question can fill, as on the website.
const soLeadTargets = {
  'name': 'Name',
  'email': 'Email',
  'mobile': 'Mobile',
  'requirement': 'Requirement',
  'company': 'Company',
  'city': 'City',
};

/// Instagram and Facebook Lead Ads: the forms of the business's Meta account and the leads they sent.
/// Same data and actions as the website's Instagram "Lead Ads" tab.
class SocialLeadAdsTab extends StatefulWidget {
  final SoCtx ctx;
  const SocialLeadAdsTab({super.key, required this.ctx});

  @override
  State<SocialLeadAdsTab> createState() => _SocialLeadAdsTabState();
}

class _SocialLeadAdsTabState extends State<SocialLeadAdsTab> with AutomaticKeepAliveClientMixin {
  Map<String, dynamic> _data = {};
  bool _loading = true, _busy = false;
  String? _error;

  @override
  bool get wantKeepAlive => true;

  bool get _manage => widget.ctx.can('manage');

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.ctx.repo.get(widget.ctx.business, '/lead-forms');
      if (mounted) setState(() => _data = data);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _run(Future<void> Function() action) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await action();
    } catch (e) {
      widget.ctx.notice(e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _retry() => _run(() async {
        final r = await widget.ctx.repo.post(widget.ctx.business, '/lead-forms/retry');
        final done = r.data.entries.map((e) => '${e.value} ${e.key}').join(', ');
        widget.ctx.notice('Processed: ${done.isEmpty ? 'nothing to retry' : done}.');
        await _load();
      });

  Future<void> _discover() => _run(() async {
        final forms = await widget.ctx.repo.getList(widget.ctx.business, '/lead-forms/discover');
        if (!mounted) return;
        await showModalBottomSheet<void>(
          context: context,
          showDragHandle: true,
          isScrollControlled: true,
          builder: (c) => SafeArea(
            child: ListView(shrinkWrap: true, padding: const EdgeInsets.fromLTRB(16, 0, 16, 16), children: [
              const Text('Lead forms on your Pages', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 10),
              if (forms.isEmpty) const Text('No lead forms found.'),
              for (final f in forms)
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text((f['page_name'] ?? f['page_id'] ?? '').toString(),
                          style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
                      if (f['error'] != null)
                        Text(f['error'].toString(), style: const TextStyle(color: DhanodeColors.error))
                      else ...[
                        Text((f['name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                        Text((f['id'] ?? '').toString(),
                            style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
                        Wrap(spacing: 8, children: [
                          TextButton(
                              onPressed: () async {
                                Navigator.pop(c);
                                await _run(() async {
                                  final r = await widget.ctx.repo.put(widget.ctx.business, '/lead-forms',
                                      {'form_id': f['id'], 'name': f['name']});
                                  if (mounted) setState(() => _data = r.data);
                                  widget.ctx.notice('Form added.');
                                });
                              },
                              child: const Text('Add')),
                          TextButton(
                              onPressed: () async {
                                Navigator.pop(c);
                                await _run(() async {
                                  await widget.ctx.repo.post(
                                      widget.ctx.business, '/lead-forms/subscribe', {'page_id': f['page_id']});
                                  widget.ctx.notice('The Page now sends its leads to Dhanode.');
                                });
                              },
                              child: const Text('Receive leads')),
                        ]),
                      ],
                    ]),
                  ),
                ),
            ]),
          ),
        );
      });

  Future<void> _settings(Map<String, dynamic> form) async {
    final saved = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      showDragHandle: true,
      isScrollControlled: true,
      builder: (_) => _LeadFormSettings(form: form, pipelines: soList(_data['pipelines'])),
    );
    if (saved == null) return;
    await _run(() async {
      final r = await widget.ctx.repo.put(widget.ctx.business, '/lead-forms', saved);
      if (mounted) setState(() => _data = r.data);
      widget.ctx.notice('Form saved.');
    });
  }

  Widget _kpi(String label, Object? value, {bool alert = false, Widget? action}) => Container(
        width: 150,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
            color: alert ? DhanodeColors.errorLight : Colors.white,
            border: Border.all(color: DhanodeColors.lightBorder),
            borderRadius: BorderRadius.circular(12)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(label, style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          const SizedBox(height: 4),
          Text('${value ?? 0}', style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
          if (action != null) action,
        ]),
      );

  Widget _check(bool ok, String text, {Widget? action}) => Padding(
        padding: const EdgeInsets.only(bottom: 6),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(ok ? Icons.check_circle : Icons.error_outline,
              size: 18, color: ok ? DhanodeColors.success : DhanodeColors.warning),
          const SizedBox(width: 6),
          Expanded(child: Text(text, style: const TextStyle(fontSize: 13))),
          if (action != null) action,
        ]),
      );

  @override
  Widget build(BuildContext context) {
    super.build(context);
    if (_loading && _data.isEmpty) return const Center(child: CircularProgressIndicator());
    if (_error != null && _data.isEmpty) {
      return Center(
          child: SoMessage(_error!,
              icon: Icons.cloud_off,
              color: DhanodeColors.error,
              action: TextButton(onPressed: _load, child: const Text('Try again'))));
    }
    final summary = soMap(_data['summary']);
    final failed = (summary['failed'] as num?) ?? 0;
    final forms = soList(_data['forms']);
    final events = soList(_data['events']);
    final metaConnected = _data['meta_connected'] == true;
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        if (_busy) const LinearProgressIndicator(),
        Wrap(spacing: 10, runSpacing: 10, children: [
          _kpi('Instagram Lead Ads leads', summary['instagram_leads']),
          _kpi('Facebook Lead Ads leads', summary['facebook_leads']),
          _kpi('Could not be saved', failed,
              alert: failed > 0,
              action: failed > 0 && _manage
                  ? TextButton(onPressed: _busy ? null : _retry, child: const Text('Try again'))
                  : null),
        ]),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              _check(metaConnected, metaConnected ? 'Meta account connected' : 'Meta account not connected',
                  action: metaConnected
                      ? null
                      : TextButton(
                          onPressed: () => GoRouter.maybeOf(context)?.push('/marketing/social-accounts'),
                          child: const Text('Connect'))),
              _check(
                  _data['webhook_ready'] == true,
                  _data['webhook_ready'] == true
                      ? 'Lead webhook ready'
                      : 'Lead webhook not set up on this server yet. Ask the platform administrator.'),
              const Text(
                  'Leads from Instagram and Facebook lead forms are read from Meta and saved in the CRM with the ad and campaign. One person (same email or phone) stays one lead.',
                  style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
              if (_data['form_discovery'] == true && _manage)
                Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: OutlinedButton.icon(
                      onPressed: _busy ? null : _discover,
                      icon: const Icon(Icons.search, size: 18),
                      label: const Text('Find my lead forms')),
                ),
            ]),
          ),
        ),
        const SizedBox(height: 12),
        const Text('Lead forms', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        const SizedBox(height: 6),
        if (forms.isEmpty)
          const Text('No forms yet. A form is added automatically when its first lead arrives.',
              style: TextStyle(color: DhanodeColors.textSecondaryLight))
        else
          for (final f in forms)
            Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: ListTile(
                title: Text((f['name'] ?? '').toString(), maxLines: 1, overflow: TextOverflow.ellipsis),
                subtitle: Text(
                    '${f['form_id']} · ${f['leads'] ?? 0} leads · last lead ${soWhen(f['last_lead_at']?.toString())}',
                    style: const TextStyle(fontSize: 12)),
                trailing: Row(mainAxisSize: MainAxisSize.min, children: [
                  f['status'] == 'active'
                      ? const SoChip('Active', DhanodeColors.success)
                      : const SoChip('Paused', DhanodeColors.textSecondaryLight),
                  if (_manage)
                    IconButton(
                        tooltip: 'Form settings',
                        onPressed: _busy ? null : () => _settings(f),
                        icon: const Icon(Icons.tune)),
                ]),
              ),
            ),
        const SizedBox(height: 12),
        const Text('Recent leads received', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        const SizedBox(height: 6),
        if (events.isEmpty)
          const Text('No leads received yet.', style: TextStyle(color: DhanodeColors.textSecondaryLight))
        else
          for (final e in events)
            Card(
              margin: const EdgeInsets.only(bottom: 6),
              child: ListTile(
                dense: true,
                leading: Icon(e['platform'] == 'ig' ? Icons.camera_alt_outlined : Icons.facebook),
                title: Text('Form ${e['form_id']} · ${soWhen(e['received_at']?.toString())}',
                    style: const TextStyle(fontSize: 13)),
                subtitle: e['error'] == null
                    ? null
                    : Text(e['error'].toString(), style: const TextStyle(color: DhanodeColors.error)),
                trailing: e['lead_id'] != null
                    ? TextButton(
                        onPressed: () => openSocialLead(context, e['lead_id'].toString()),
                        child: const Text('Open lead'))
                    : Text((e['status'] ?? '').toString(), style: const TextStyle(fontSize: 12)),
              ),
            ),
        const SizedBox(height: 80),
      ]),
    );
  }
}

/// Name, status, pipeline and custom question mapping of one lead form. Returns the body to save.
class _LeadFormSettings extends StatefulWidget {
  final Map<String, dynamic> form;
  final List<Map<String, dynamic>> pipelines;
  const _LeadFormSettings({required this.form, required this.pipelines});

  @override
  State<_LeadFormSettings> createState() => _LeadFormSettingsState();
}

class _LeadFormSettingsState extends State<_LeadFormSettings> {
  late final _name = TextEditingController(text: (widget.form['name'] ?? '').toString());
  late String _status = widget.form['status'] == 'paused' ? 'paused' : 'active';
  late String _pipeline = (widget.form['pipeline_id'] ?? '').toString();
  final _rows = <(TextEditingController, ValueNotifier<String>)>[];

  @override
  void initState() {
    super.initState();
    for (final e in soMap(widget.form['field_mapping']).entries) {
      _addRow(e.key, e.value?.toString() ?? '');
    }
    _addRow('', '');
  }

  void _addRow(String question, String target) => _rows.add(
      (TextEditingController(text: question), ValueNotifier(soLeadTargets.containsKey(target) ? target : '')));

  @override
  void dispose() {
    _name.dispose();
    for (final r in _rows) {
      r.$1.dispose();
      r.$2.dispose();
    }
    super.dispose();
  }

  Map<String, dynamic> _body() => {
        'form_id': widget.form['form_id'],
        'name': _name.text.trim(),
        'status': _status,
        'pipeline_id': _pipeline.isEmpty ? null : _pipeline,
        'field_mapping': {
          for (final r in _rows)
            if (r.$1.text.trim().isNotEmpty && r.$2.value.isNotEmpty) r.$1.text.trim(): r.$2.value,
        },
      };

  @override
  Widget build(BuildContext context) {
    final pipelineIds = widget.pipelines.map((p) => p['id']?.toString()).toSet();
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
        child: ListView(shrinkWrap: true, padding: const EdgeInsets.fromLTRB(16, 0, 16, 16), children: [
          const Text('Lead form settings', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 10),
          TextField(controller: _name, decoration: const InputDecoration(labelText: 'Name')),
          const SizedBox(height: 10),
          DropdownButtonFormField<String>(
            initialValue: _status,
            decoration: const InputDecoration(labelText: 'Status'),
            items: const [
              DropdownMenuItem(value: 'active', child: Text('Active: save leads')),
              DropdownMenuItem(value: 'paused', child: Text('Paused: keep leads waiting')),
            ],
            onChanged: (v) => setState(() => _status = v ?? 'active'),
          ),
          const SizedBox(height: 10),
          DropdownButtonFormField<String>(
            initialValue: pipelineIds.contains(_pipeline) ? _pipeline : '',
            isExpanded: true,
            decoration: const InputDecoration(labelText: 'Pipeline'),
            items: [
              const DropdownMenuItem(value: '', child: Text('Default pipeline')),
              for (final p in widget.pipelines)
                DropdownMenuItem(
                    value: p['id']?.toString() ?? '',
                    child: Text((p['name'] ?? '').toString(), overflow: TextOverflow.ellipsis)),
            ],
            onChanged: (v) => setState(() => _pipeline = v ?? ''),
          ),
          const SizedBox(height: 14),
          const Text('Custom questions → lead field', style: TextStyle(fontWeight: FontWeight.w700)),
          for (final r in _rows)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Row(children: [
                Expanded(
                    child: TextField(
                        controller: r.$1,
                        decoration: const InputDecoration(isDense: true, hintText: 'Question key'))),
                const SizedBox(width: 8),
                Expanded(
                  child: ValueListenableBuilder<String>(
                    valueListenable: r.$2,
                    builder: (_, value, __) => DropdownButtonFormField<String>(
                      initialValue: value,
                      isExpanded: true,
                      decoration: const InputDecoration(isDense: true),
                      items: [
                        const DropdownMenuItem(value: '', child: Text('—')),
                        for (final t in soLeadTargets.entries) DropdownMenuItem(value: t.key, child: Text(t.value)),
                      ],
                      onChanged: (v) => r.$2.value = v ?? '',
                    ),
                  ),
                ),
              ]),
            ),
          Align(
              alignment: Alignment.centerLeft,
              child: TextButton(onPressed: () => setState(() => _addRow('', '')), child: const Text('Add'))),
          const Text('Standard questions (full name, email, phone number, city, company name) are saved automatically.',
              style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          const SizedBox(height: 12),
          FilledButton(onPressed: () => Navigator.pop(context, _body()), child: const Text('Save')),
        ]),
      ),
    );
  }
}
