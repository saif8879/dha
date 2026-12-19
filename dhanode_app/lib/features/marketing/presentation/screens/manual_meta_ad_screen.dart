import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../data/meta_ad_repository.dart';
import 'marketing_ads_screens.dart' show metaAdsAllowed;

class ManualMetaAdScreen extends ConsumerStatefulWidget {
  const ManualMetaAdScreen({super.key});
  @override
  ConsumerState<ManualMetaAdScreen> createState() => _ManualMetaAdScreenState();
}

class _ManualMetaAdScreenState extends ConsumerState<ManualMetaAdScreen> {
  final _formKey = GlobalKey<FormState>();
  final _repository = MetaAdRepository();
  final Map<String, TextEditingController> _c = {
    for (final key in [
      'accountId',
      'accountName',
      'campaignName',
      'adSetName',
      'creativeName',
      'primaryText',
      'headline',
      'description',
      'url',
      'locations',
      'ageMin',
      'ageMax',
      'genders',
      'interests',
      'languages',
      'audienceSummary',
      'placements',
      'budget',
      'currency'
    ])
      key: TextEditingController()
  };
  String _objective = 'OUTCOME_LEADS';
  String _optimization = 'LEAD_GENERATION';
  String _billingEvent = 'IMPRESSIONS';
  String _cta = 'LEARN_MORE';
  String _budgetType = 'daily';
  bool _facebook = false,
      _instagram = false,
      _messenger = false,
      _audienceNetwork = false,
      _saving = false;
  bool _loadingAccount = true;
  String? _accountError;
  DateTime? _startsAt, _endsAt;

  @override
  void initState() {
    super.initState();
    _loadAdAccount();
  }

  Future<void> _loadAdAccount() async {
    if (mounted)
      setState(() {
        _loadingAccount = true;
        _accountError = null;
      });
    try {
      final accounts = await _repository.adAccounts();
      if (accounts.isNotEmpty) {
        _c['accountId']!.text =
            accounts.first['provider_ad_account_id']?.toString() ?? '';
        _c['accountName']!.text =
            accounts.first['name']?.toString() ?? 'Meta Ad Account';
        _c['currency']!.text = accounts.first['currency']?.toString() ?? 'INR';
      } else {
        _accountError = 'Connect Facebook before creating a Meta ad.';
      }
    } catch (error) {
      _accountError = error.toString();
    } finally {
      if (mounted) setState(() => _loadingAccount = false);
    }
  }

  @override
  void dispose() {
    for (final controller in _c.values) {
      controller.dispose();
    }
    super.dispose();
  }

  List<String> _list(String key) => _c[key]!
      .text
      .split(',')
      .map((e) => e.trim())
      .where((e) => e.isNotEmpty)
      .toList();
  String? _required(String? value) =>
      value == null || value.trim().isEmpty ? 'Required' : null;
  String? _positive(String? value) => (num.tryParse(value ?? '') ?? 0) <= 0
      ? 'Enter a value greater than 0'
      : null;

  Future<void> _pickDate(bool start) async {
    final value = await showDatePicker(
        context: context,
        initialDate: start
            ? (_startsAt ?? DateTime.now())
            : (_endsAt ?? DateTime.now().add(const Duration(days: 7))),
        firstDate: DateTime.now(),
        lastDate: DateTime.now().add(const Duration(days: 730)));
    if (value != null)
      setState(() {
        if (start) {
          _startsAt = value;
          if (_endsAt != null && !_endsAt!.isAfter(value)) _endsAt = null;
        } else {
          _endsAt = value;
        }
      });
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    final platforms = <String>[
      if (_facebook) 'facebook',
      if (_instagram) 'instagram',
      if (_messenger) 'messenger',
      if (_audienceNetwork) 'audience_network'
    ];
    if (platforms.isEmpty ||
        _list('locations').isEmpty ||
        _startsAt == null ||
        _endsAt == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text(
              'Select a platform, add at least one location, and choose start/end dates.')));
      return;
    }
    setState(() => _saving = true);
    final amountMinor = (double.parse(_c['budget']!.text) * 100).round();
    try {
      await _repository.createCompleteDraft(campaign: {
        if (_c['accountId']!.text.trim().isNotEmpty)
          'ad_account_id': _c['accountId']!.text.trim(),
        'name': _c['campaignName']!.text.trim(),
        'objective': _objective,
        if (_budgetType == 'daily')
          'daily_budget_minor': amountMinor
        else
          'lifetime_budget_minor': amountMinor,
        'currency': _c['currency']!.text.trim().toUpperCase(),
        'starts_at': _startsAt!.toIso8601String(),
        'ends_at': _endsAt!
            .add(const Duration(hours: 23, minutes: 59))
            .toIso8601String(),
        'platforms': platforms
      }, adSet: {
        'name': _c['adSetName']!.text.trim(),
        'optimization_goal': _optimization,
        'billing_event': _billingEvent,
        'budget_minor': amountMinor,
        'starts_at': _startsAt!.toIso8601String(),
        'ends_at': _endsAt!
            .add(const Duration(hours: 23, minutes: 59))
            .toIso8601String(),
        'targeting': {
          'locations': _list('locations'),
          'age_min': int.parse(_c['ageMin']!.text),
          'age_max': int.parse(_c['ageMax']!.text),
          'genders': _list('genders'),
          'interests': _list('interests'),
          'languages': _list('languages'),
          'audience_summary': _c['audienceSummary']!.text.trim(),
          'placements': _list('placements'),
          'platforms': platforms
        }
      }, creative: {
        'name': _c['creativeName']!.text.trim(),
        'primary_text': _c['primaryText']!.text.trim(),
        'headline': _c['headline']!.text.trim(),
        'description': _c['description']!.text.trim(),
        'call_to_action': _cta,
        if (_c['url']!.text.trim().isNotEmpty)
          'destination_url': _c['url']!.text.trim()
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
            content: Text(
                'Campaign, audience, budget and creative saved to database.')));
        context.go('/marketing/campaigns');
      }
    } catch (error) {
      if (mounted)
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Widget _field(String key, String label,
          {String? hint,
          TextInputType? keyboard,
          int lines = 1,
          bool optional = false,
          String? Function(String?)? validator}) =>
      Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: TextFormField(
              controller: _c[key],
              keyboardType: keyboard,
              maxLines: lines,
              validator: validator ?? (optional ? null : _required),
              decoration: InputDecoration(
                  labelText: label,
                  hintText: hint,
                  border: const OutlineInputBorder())));
  Widget _dropdown(String label, String value, List<String> values,
          ValueChanged<String?> changed) =>
      Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: DropdownButtonFormField<String>(
              initialValue: value,
              decoration: InputDecoration(
                  labelText: label, border: const OutlineInputBorder()),
              items: values
                  .map((v) => DropdownMenuItem(
                      value: v, child: Text(v.replaceAll('_', ' '))))
                  .toList(),
              onChanged: changed));
  Widget _section(String title, List<Widget> children) => Card(
      margin: const EdgeInsets.only(bottom: 16),
      child: ExpansionTile(
          initiallyExpanded: true,
          title:
              Text(title, style: const TextStyle(fontWeight: FontWeight.bold)),
          children: [
            Padding(
                padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
                child: Column(children: children))
          ]));

  Widget _accountCard() => Card(
      color: _accountError == null
          ? const Color(0xFFF0FDF4)
          : const Color(0xFFFFF7ED),
      child: Padding(
          padding: const EdgeInsets.all(14),
          child: _loadingAccount
              ? const Row(children: [
                  SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(strokeWidth: 2)),
                  SizedBox(width: 12),
                  Text('Loading connected Meta account…')
                ])
              : Row(children: [
                  Icon(_accountError == null ? Icons.verified : Icons.link_off,
                      color:
                          _accountError == null ? Colors.green : Colors.orange),
                  const SizedBox(width: 10),
                  Expanded(
                      child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                        Text(
                            _accountError == null
                                ? _c['accountName']!.text
                                : 'Facebook not connected',
                            style:
                                const TextStyle(fontWeight: FontWeight.w700)),
                        Text(
                            _accountError ??
                                'Connected • Ad Account selected automatically',
                            style: const TextStyle(fontSize: 12))
                      ])),
                  TextButton(
                      onPressed: () async {
                        await context.push('/marketing/social-accounts');
                        _loadAdAccount();
                      },
                      child: Text(_accountError == null ? 'Manage' : 'Connect'))
                ])));

  @override
  Widget build(BuildContext context) => Scaffold(
      appBar: AppBar(title: const Text('Create Meta Ad • 4 Steps')),
      body: Form(
          key: _formKey,
          child: ListView(padding: const EdgeInsets.all(16), children: [
            _accountCard(),
            const SizedBox(height: 8),
            _section('Step 1 of 4 • Campaign', [
              _field('campaignName', 'Campaign Name'),
              _dropdown(
                  'Objective',
                  _objective,
                  [
                    'OUTCOME_LEADS',
                    'OUTCOME_TRAFFIC',
                    'OUTCOME_SALES',
                    'OUTCOME_ENGAGEMENT',
                    'OUTCOME_AWARENESS'
                  ],
                  (v) => setState(() => _objective = v!)),
              Align(
                  alignment: Alignment.centerLeft,
                  child: Wrap(spacing: 8, children: [
                    FilterChip(
                        label: const Text('Facebook'),
                        selected: _facebook,
                        onSelected: (v) => setState(() => _facebook = v)),
                    FilterChip(
                        label: const Text('Instagram'),
                        selected: _instagram,
                        onSelected: (v) => setState(() => _instagram = v)),
                    FilterChip(
                        label: const Text('Messenger'),
                        selected: _messenger,
                        onSelected: (v) => setState(() => _messenger = v)),
                    FilterChip(
                        label: const Text('Audience Network'),
                        selected: _audienceNetwork,
                        onSelected: (v) => setState(() => _audienceNetwork = v))
                  ]))
            ]),
            _section('Step 2 of 4 • Audience & placements', [
              _field('adSetName', 'Audience / Ad Set Name'),
              _field('locations', 'Locations',
                  hint: 'Comma-separated cities, states or countries'),
              Row(children: [
                Expanded(
                    child: _field('ageMin', 'Minimum Age',
                        keyboard: TextInputType.number, validator: (v) {
                  final n = int.tryParse(v ?? '');
                  return n == null || n < 13 || n > 65 ? '13–65' : null;
                })),
                const SizedBox(width: 12),
                Expanded(
                    child: _field('ageMax', 'Maximum Age',
                        keyboard: TextInputType.number, validator: (v) {
                  final n = int.tryParse(v ?? '');
                  return n == null || n < 13 || n > 65 ? '13–65' : null;
                }))
              ]),
              _field('genders', 'Genders',
                  hint: 'all, male, female', optional: true),
              _field('interests', 'Interests',
                  hint: 'Comma-separated interests', optional: true),
              _field('languages', 'Languages',
                  hint: 'Hindi, English', optional: true),
              _field('placements', 'Placements',
                  hint: 'feeds, stories, reels', optional: true),
              _field('audienceSummary', 'Audience Summary',
                  hint: 'Write and edit your own audience summary',
                  lines: 3,
                  optional: true),
              _dropdown(
                  'Optimization Goal',
                  _optimization,
                  [
                    'LEAD_GENERATION',
                    'LINK_CLICKS',
                    'LANDING_PAGE_VIEWS',
                    'IMPRESSIONS',
                    'REACH',
                    'CONVERSIONS'
                  ],
                  (v) => setState(() => _optimization = v!)),
              _dropdown(
                  'Billing Event',
                  _billingEvent,
                  ['IMPRESSIONS', 'LINK_CLICKS'],
                  (v) => setState(() => _billingEvent = v!))
            ]),
            _section('Step 3 of 4 • Budget & schedule', [
              _dropdown('Budget Type', _budgetType, ['daily', 'lifetime'],
                  (v) => setState(() => _budgetType = v!)),
              Row(children: [
                Expanded(
                    flex: 2,
                    child: _field('budget', 'Budget Amount',
                        keyboard: const TextInputType.numberWithOptions(
                            decimal: true),
                        validator: _positive)),
                const SizedBox(width: 12),
                Expanded(child: _field('currency', 'Currency', hint: 'INR'))
              ]),
              Row(children: [
                Expanded(
                    child: OutlinedButton(
                        onPressed: () => _pickDate(true),
                        child: Text(_startsAt == null
                            ? 'Select start date'
                            : '${_startsAt!.day}/${_startsAt!.month}/${_startsAt!.year}'))),
                const SizedBox(width: 12),
                Expanded(
                    child: OutlinedButton(
                        onPressed: () => _pickDate(false),
                        child: Text(_endsAt == null
                            ? 'Select end date'
                            : '${_endsAt!.day}/${_endsAt!.month}/${_endsAt!.year}')))
              ])
            ]),
            _section('Step 4 of 4 • Creative & CTA', [
              _field('creativeName', 'Creative Name'),
              _field('primaryText', 'Primary Text', lines: 4),
              _field('headline', 'Headline'),
              _field('description', 'Description', lines: 2, optional: true),
              _field('url', 'Destination URL',
                  hint: 'https://...',
                  keyboard: TextInputType.url,
                  optional: true, validator: (v) {
                if (v == null || v.trim().isEmpty) return null;
                return Uri.tryParse(v)?.hasAbsolutePath == true &&
                        Uri.parse(v).hasScheme
                    ? null
                    : 'Enter a valid URL';
              }),
              _dropdown(
                  'Call to Action',
                  _cta,
                  [
                    'LEARN_MORE',
                    'CONTACT_US',
                    'APPLY_NOW',
                    'BOOK_TRAVEL',
                    'SHOP_NOW',
                    'SIGN_UP',
                    'WHATSAPP_MESSAGE'
                  ],
                  (v) => setState(() => _cta = v!))
            ]),
            SizedBox(
                height: 54,
                child: FilledButton.icon(
                    // Saving a campaign needs meta.create, as on the website and the API.
                    onPressed: _saving || !metaAdsAllowed(ref, 'meta.create') ? null : _save,
                    icon: _saving
                        ? const SizedBox(
                            width: 20,
                            height: 20,
                            child: CircularProgressIndicator(strokeWidth: 2))
                        : const Icon(Icons.save),
                    label: const Text('Save Complete Ad Draft'))),
            const SizedBox(height: 30)
          ])));
}
