import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../../core/tenant/tenant_notifier.dart';
import '../../../ai_studio/presentation/screens/youtube_publish_screen.dart';
import '../../data/marketing_overview_repository.dart';

Map<String, dynamic> _map(Object? v) => v is Map ? Map<String, dynamic>.from(v) : <String, dynamic>{};
List<Map<String, dynamic>> _list(Object? v) =>
    v is List ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : <Map<String, dynamic>>[];
int _int(Object? v) => v is num ? v.toInt() : int.tryParse('${v ?? ''}') ?? 0;
String _num(Object? v) => NumberFormat('#,##0', 'en_US').format(_int(v));

/// "₹1,234.50" for rupees, "USD 12.00" for anything else, the same as the website.
String? marketingMoney(Object? minor, Object? currency) {
  if (minor is! num) return null;
  final code = '${currency ?? ''}'.toUpperCase();
  final amount = NumberFormat('#,##0.00', 'en_US').format(minor / 100);
  return code == 'INR' ? '₹$amount' : '$code $amount';
}

const _colors = <String, Color>{
  'instagram': Color(0xFFE1306C),
  'threads': Color(0xFF111111),
  'facebook': Color(0xFF1877F2),
  'linkedin': Color(0xFF0A66C2),
  'youtube': Color(0xFFFF0000),
  'meta': Color(0xFF0866FF),
};
const _names = <String, String>{
  'instagram': 'Instagram',
  'threads': 'Threads',
  'facebook': 'Facebook Pages',
  'linkedin': 'LinkedIn',
  'youtube': 'YouTube',
};

IconData _icon(String? pf) => switch (pf) {
      'instagram' => Icons.camera_alt_outlined,
      'threads' => Icons.alternate_email,
      'facebook' => Icons.facebook,
      'linkedin' => Icons.work_outline,
      'youtube' => Icons.smart_display_outlined,
      'meta' => Icons.campaign_outlined,
      _ => Icons.public,
    };

/// The website's Marketing overview: every connected channel, what is coming up and what needs attention, for
/// the chosen dates. Read-only; every link opens that channel's own screen.
class MarketingOverviewScreen extends ConsumerStatefulWidget {
  const MarketingOverviewScreen({super.key});

  @override
  ConsumerState<MarketingOverviewScreen> createState() => _MarketingOverviewScreenState();
}

class _MarketingOverviewScreenState extends ConsumerState<MarketingOverviewScreen> with WidgetsBindingObserver {
  final _repository = MarketingOverviewRepository();
  Map<String, dynamic> _data = {};
  String _range = '30d';
  String? _from, _to, _error;
  bool _loading = true;
  int _request = 0;

  String get _business => ref.read(tenantProvider).activeBusiness?.id ?? '';

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _load();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _load(quiet: true);
  }

  Future<void> _load({bool quiet = false}) async {
    final business = _business;
    final request = ++_request;
    if (business.isEmpty) {
      setState(() {
        _loading = false;
        _error = 'Select a business first.';
      });
      return;
    }
    if (!quiet) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final data = await _repository.overview(business, range: _range, from: _from, to: _to);
      // Only the newest answer counts (dates or business changed meanwhile).
      if (!mounted || request != _request) return;
      setState(() {
        _data = data;
        _error = null;
        _range = '${_map(data['period'])['key'] ?? _range}';
      });
    } catch (e) {
      if (!mounted || request != _request) return;
      setState(() => _error = e.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted && request == _request) setState(() => _loading = false);
    }
  }

  void _choose(String range) {
    if (range == _range && range != 'custom') return;
    setState(() {
      _range = range;
      _from = _to = null;
    });
    _load();
  }

  Future<void> _custom() async {
    final today = DateTime.tryParse('${_data['today'] ?? ''}') ?? DateTime.now();
    final period = _map(_data['period']);
    final maxDays = _int(_data['max_days']) > 0 ? _int(_data['max_days']) : 366;
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(2015),
      lastDate: today,
      initialDateRange: period['key'] == 'custom'
          ? DateTimeRange(
              start: DateTime.tryParse('${period['from']}') ?? today, end: DateTime.tryParse('${period['to']}') ?? today)
          : null,
      helpText: 'Choose dates (up to $maxDays days)',
    );
    if (picked == null || !mounted) return;
    final f = DateFormat('yyyy-MM-dd');
    setState(() {
      _range = 'custom';
      _from = f.format(picked.start);
      _to = f.format(picked.end);
    });
    _load();
  }

  /// Opens the screen behind a link of the website page. Links the app has no screen for do nothing.
  void _open(String? target) {
    final route = switch (target) {
      'social.accounts' => '/social?tab=accounts',
      'social.posts' => '/social?tab=posts',
      'social.calendar' => '/social?tab=calendar',
      'instagram' => '/instagram',
      'threads' => '/threads',
      'linkedin' => '/linkedin',
      'meta.accounts' => '/marketing/social-accounts',
      'meta.leads' => '/marketing/meta-leads',
      'meta.campaigns' => '/marketing/campaigns',
      _ => null,
    };
    if (target == 'youtube') {
      final business = _business;
      if (business.isEmpty) return;
      Navigator.of(context)
          .push(MaterialPageRoute<void>(builder: (_) => YouTubePublishScreen(businessId: business)))
          .then((_) => _load(quiet: true));
      return;
    }
    if (route == null) return;
    final router = GoRouter.maybeOf(context);
    if (router == null) return;
    router.push(route).then((_) => _load(quiet: true));
  }

  static const _knownTargets = {
    'social.accounts', 'social.posts', 'social.calendar', 'instagram', 'threads', 'linkedin', 'youtube',
    'meta.accounts', 'meta.leads', 'meta.campaigns',
  };
  VoidCallback? _opener(Object? target) =>
      _knownTargets.contains(target) ? () => _open(target as String) : null;

  @override
  Widget build(BuildContext context) {
    // A business switch shows that business's numbers.
    ref.listen(tenantProvider.select((s) => s.activeBusiness?.id), (previous, next) {
      if (previous != next) {
        setState(() => _data = {});
        _load();
      }
    });
    return Scaffold(
      backgroundColor: const Color(0xFFF7F8FB),
      appBar: AppBar(
        title: const Text('Marketing', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        backgroundColor: const Color(0xFF041633),
        foregroundColor: Colors.white,
      ),
      body: RefreshIndicator(onRefresh: _load, child: _body()),
    );
  }

  Widget _body() {
    if (_loading && _data.isEmpty) return const Center(child: CircularProgressIndicator());
    if (_error != null && _data.isEmpty) {
      return ListView(padding: const EdgeInsets.all(24), children: [
        const Icon(Icons.cloud_off, size: 40, color: Color(0xFF94A3B8)),
        const SizedBox(height: 12),
        Text(_error!, textAlign: TextAlign.center),
        const SizedBox(height: 12),
        Center(child: OutlinedButton(onPressed: _load, child: const Text('Try again'))),
      ]);
    }
    final can = _map(_data['can']);
    final period = _map(_data['period']);
    return ListView(padding: const EdgeInsets.fromLTRB(16, 12, 16, 32), children: [
      const Text(
          'Your social accounts, posts and ads in one place: what is coming up, how it went, and what needs attention.',
          style: TextStyle(fontSize: 13, color: Color(0xFF64748B))),
      const SizedBox(height: 12),
      _dates(period),
      if (_loading) const Padding(padding: EdgeInsets.only(top: 8), child: LinearProgressIndicator()),
      if (_error != null)
        Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(_error!, style: const TextStyle(color: Color(0xFFB42318), fontSize: 12))),
      const SizedBox(height: 12),
      _kpis(can, period),
      const SizedBox(height: 16),
      _activity(can, period),
      const SizedBox(height: 16),
      _attention(period),
      const SizedBox(height: 16),
      _channels(),
      const SizedBox(height: 16),
      _upcoming(can),
      const SizedBox(height: 16),
      _quick(can),
      if (_data['ads'] is Map) ...[const SizedBox(height: 16), _ads(_map(_data['ads']), period)],
    ]);
  }

  Widget _dates(Map<String, dynamic> period) {
    final ranges = _map(_data['ranges']);
    final labels = ranges.isEmpty
        ? const {'today': 'Today', '7d': '7 days', '30d': '30 days', '90d': '90 days', 'custom': 'Custom'}
        : ranges.map((k, v) => MapEntry(k, '$v'));
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Wrap(spacing: 8, runSpacing: 4, children: [
        for (final e in labels.entries)
          ChoiceChip(
            label: Text(e.value),
            selected: _range == e.key,
            onSelected: _loading
                ? null
                : (_) {
                    if (e.key == 'custom') {
                      _custom();
                    } else {
                      _choose(e.key);
                    }
                  },
          ),
      ]),
      const SizedBox(height: 4),
      Text('${period['label'] ?? ''} · times in ${_data['timezone'] ?? ''}',
          style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
    ]);
  }

  Widget _kpis(Map<String, dynamic> can, Map<String, dynamic> period) {
    final t = _map(_data['totals']);
    final ads = _data['ads'] is Map ? _map(_data['ads']) : null;
    final results = ads == null ? null : (ads['results'] is Map ? _map(ads['results']) : null);
    final attention = _int(t['accounts_attention']);
    final failed = _int(t['failed']);
    final tiles = <Widget>[
      _kpi('Connected accounts', _num(t['accounts']),
          attention > 0 ? '$attention need attention' : (_int(t['accounts']) > 0 ? 'All working' : 'None connected yet'),
          alert: attention > 0),
      if (can['social'] == true)
        _kpi('Followers', t['followers'] == null ? null : _num(t['followers']), 'Instagram and Threads, at the last check'),
      _kpi('Published', _num(t['published']), '${period['label'] ?? ''}'),
      _kpi('Scheduled', _num(t['scheduled']), 'Still to go out',
          onTap: can['social'] == true ? () => _open('social.calendar') : null),
      _kpi('Failed', _num(failed), failed > 0 ? 'Open a channel to retry' : 'Nothing failed', alert: failed > 0),
      if (ads != null) ...[
        _kpi('Leads from ads', _num(ads['lead_events']), 'Facebook and Instagram Lead Ads',
            onTap: () => _open('meta.leads')),
        _kpi('Ad spend', marketingMoney(results?['spend_minor'], results?['currency']),
            results != null ? '${period['label'] ?? ''}' : 'Ad results are not synced into Dhanode yet'),
      ],
    ];
    return LayoutBuilder(builder: (context, box) {
      final width = box.maxWidth >= 600 ? (box.maxWidth - 20) / 3 : (box.maxWidth - 10) / 2;
      return Wrap(spacing: 10, runSpacing: 10, children: [for (final tile in tiles) SizedBox(width: width, child: tile)]);
    });
  }

  Widget _kpi(String label, String? value, String hint, {bool alert = false, VoidCallback? onTap}) => Material(
        color: alert ? const Color(0xFFFEF3F2) : Colors.white,
        shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
            side: BorderSide(color: alert ? const Color(0xFFFECDCA) : const Color(0xFFE2E8F0))),
        child: InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(label, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              const SizedBox(height: 4),
              Text(value ?? 'Not available',
                  style: TextStyle(
                      fontSize: value == null ? 14 : 20,
                      fontWeight: FontWeight.w800,
                      color: value == null ? const Color(0xFF94A3B8) : const Color(0xFF0F172A))),
              const SizedBox(height: 2),
              Text(hint,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: 11, color: alert ? const Color(0xFFB42318) : const Color(0xFF64748B))),
            ]),
          ),
        ),
      );

  Widget _panel({required String title, String? subtitle, Widget? trailing, required List<Widget> children}) => Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0))),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
              if (subtitle != null)
                Text(subtitle, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
            ])),
            if (trailing != null) trailing,
          ]),
          const SizedBox(height: 10),
          ...children,
        ]),
      );

  Widget _empty(IconData icon, String title, String text, {String? button, VoidCallback? onTap}) => Center(
        child: Column(children: [
          Icon(icon, color: const Color(0xFF94A3B8), size: 30),
          const SizedBox(height: 6),
          Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 2),
          Text(text, textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          if (button != null) ...[
            const SizedBox(height: 8),
            FilledButton(onPressed: onTap, child: Text(button)),
          ],
        ]),
      );

  String _when(Map<String, dynamic> period) => period['key'] == 'today' ? 'today' : 'in these dates';

  Widget _activity(Map<String, dynamic> can, Map<String, dynamic> period) {
    final chart = _data['chart'] is Map ? _map(_data['chart']) : null;
    final weekly = chart != null && _int(chart['step']) == 7;
    final series = (chart?['series'] as List?)?.map((e) => '$e').toList() ?? const <String>[];
    final buckets = _list(chart?['buckets']);
    final total = _int(chart?['total']);
    final empty = chart == null || total == 0;
    return _panel(
      title: 'Publishing activity',
      subtitle: 'Posts and videos published, ${weekly ? 'per week' : 'per day'}',
      children: [
        if (empty)
          _empty(Icons.bar_chart, 'Nothing published ${_when(period)}',
              'Published posts appear here day by day, coloured by channel.',
              button: can['social'] == true ? 'Create a post' : null, onTap: () => _open('social.posts'))
        else ...[
          Wrap(spacing: 12, runSpacing: 4, children: [
            for (final s in series)
              Row(mainAxisSize: MainAxisSize.min, children: [
                Container(width: 10, height: 10, color: _colors[s] ?? Colors.grey),
                const SizedBox(width: 4),
                Text(_names[s] ?? s, style: const TextStyle(fontSize: 11)),
              ]),
          ]),
          const SizedBox(height: 10),
          Semantics(
            label: '$total published in ${'${period['label'] ?? ''}'.toLowerCase()}. The table below has the numbers.',
            child: ExcludeSemantics(child: _bars(buckets, series, _int(chart?['max']))),
          ),
          const SizedBox(height: 4),
          if (buckets.isNotEmpty)
            DefaultTextStyle(
              style: const TextStyle(fontSize: 10, color: Color(0xFF64748B)),
              child: Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
                Text('${buckets.first['label']}'),
                if (buckets.length > 2) Text('${buckets[buckets.length ~/ 2]['label']}'),
                Text('${buckets.last['label']}'),
              ]),
            ),
          Theme(
            data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
            child: ExpansionTile(
              tilePadding: EdgeInsets.zero,
              title: const Text('Show as a table', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              children: [
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: DataTable(
                    headingRowHeight: 32,
                    dataRowMinHeight: 28,
                    dataRowMaxHeight: 32,
                    columns: [
                      DataColumn(label: Text(weekly ? 'Week' : 'Day')),
                      for (final s in series) DataColumn(numeric: true, label: Text(_names[s] ?? s)),
                      const DataColumn(numeric: true, label: Text('Total')),
                    ],
                    rows: [
                      for (final b in buckets.reversed)
                        DataRow(cells: [
                          DataCell(Text('${b['label']}')),
                          for (final s in series) DataCell(Text('${_int(_map(b['counts'])[s])}')),
                          DataCell(Text('${_map(b['counts']).values.fold<int>(0, (sum, v) => sum + _int(v))}')),
                        ]),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }

  Widget _bars(List<Map<String, dynamic>> buckets, List<String> series, int max) => SizedBox(
        height: 120,
        child: Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
          for (final b in buckets)
            Expanded(
              child: Builder(builder: (context) {
                final counts = _map(b['counts']);
                final sum = counts.values.fold<int>(0, (total, v) => total + _int(v));
                final height = sum == 0 ? 2.0 : 120 * sum / (max < 1 ? 1 : max);
                return Tooltip(
                  message: '${b['label']}: $sum',
                  child: Container(
                    margin: const EdgeInsets.symmetric(horizontal: 0.5),
                    height: height < 2 ? 2.0 : height,
                    color: sum == 0 ? const Color(0xFFE2E8F0) : null,
                    child: sum == 0
                        ? null
                        : Column(children: [
                            for (final s in series)
                              if (_int(counts[s]) > 0)
                                Expanded(flex: _int(counts[s]), child: Container(color: _colors[s] ?? Colors.grey)),
                          ]),
                  ),
                );
              }),
            ),
        ]),
      );

  Widget _attention(Map<String, dynamic> period) {
    final items = _list(_data['attention']);
    return _panel(
      title: 'Needs attention',
      trailing: items.isEmpty ? null : _badge('${items.length}', const Color(0xFFB42318)),
      children: [
        if (items.isEmpty)
          _empty(Icons.check_circle_outline, 'All clear',
              'No account access is ending and nothing failed ${_when(period)}.')
        else ...[
          for (final item in items.take(8))
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Row(children: [
                Icon(_icon('${item['pf']}'), size: 18, color: _colors['${item['pf']}'] ?? const Color(0xFF475569)),
                const SizedBox(width: 8),
                Expanded(child: Text('${item['text'] ?? ''}', style: const TextStyle(fontSize: 13))),
                const SizedBox(width: 6),
                OutlinedButton(
                  style: OutlinedButton.styleFrom(
                      foregroundColor: item['tone'] == 'bad' ? const Color(0xFFB42318) : const Color(0xFF334155),
                      visualDensity: VisualDensity.compact),
                  onPressed: _opener(item['target']),
                  child: Text('${item['action'] ?? 'Open'}'),
                ),
              ]),
            ),
          if (items.length > 8)
            Text('${items.length - 8} more in the channels below.',
                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
        ],
      ],
    );
  }

  Widget _badge(String text, Color color) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
        decoration: BoxDecoration(color: color.withValues(alpha: .1), borderRadius: BorderRadius.circular(20)),
        child: Text(text, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color)),
      );

  Widget _channels() {
    final channels = _list(_data['channels']);
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      const Text('Channels', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
      const SizedBox(height: 8),
      for (final c in channels)
        Card(
          margin: const EdgeInsets.only(bottom: 8),
          color: c['state'] == 'on' ? Colors.white : const Color(0xFFF8FAFC),
          child: ListTile(
            onTap: _opener(c['target']),
            leading: CircleAvatar(
                backgroundColor: (_colors['${c['pf']}'] ?? const Color(0xFF475569)).withValues(alpha: .1),
                child: Icon(_icon('${c['pf']}'), color: _colors['${c['pf']}'] ?? const Color(0xFF475569))),
            title: Text('${c['name'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('${c['sub'] ?? ''}', maxLines: 1, overflow: TextOverflow.ellipsis),
              Text(
                  _list(c['stats']).map((s) => '${s['label']} ${_num(s['value'])}').join(' · '),
                  style: const TextStyle(fontSize: 12, color: Color(0xFF334155))),
            ]),
            trailing: _channelStatus(c),
          ),
        ),
      const Text(
          'Dhanode connects to the channels above. TikTok, X, LinkedIn Ads and YouTube Ads are not connected yet.',
          style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
    ]);
  }

  Widget _channelStatus(Map<String, dynamic> c) {
    final attention = _int(c['attention']);
    if (attention > 0) return _badge('$attention to fix', const Color(0xFFB54708));
    return switch (c['state']) {
      'on' => _badge('Connected', const Color(0xFF067647)),
      'setup' => _badge('Coming soon', const Color(0xFF475467)),
      _ => _badge('Connect', const Color(0xFF175CD3)),
    };
  }

  Widget _upcoming(Map<String, dynamic> can) {
    final items = _list(_data['upcoming']);
    return _panel(
      title: 'Coming up',
      trailing: can['social'] == true
          ? TextButton(onPressed: () => _open('social.calendar'), child: const Text('Open calendar'))
          : null,
      children: [
        if (items.isEmpty)
          _empty(Icons.event_available_outlined, 'Nothing scheduled',
              'Schedule posts ahead of time and they go out on their own.',
              button: can['social'] == true ? 'Schedule a post' : null, onTap: () => _open('social.posts'))
        else
          for (final u in items)
            ListTile(
              contentPadding: EdgeInsets.zero,
              dense: true,
              onTap: _opener(u['target']),
              leading: Icon(_icon('${u['pf']}'), color: _colors['${u['pf']}'] ?? const Color(0xFF475569)),
              title: Text('${u['title'] ?? ''}', maxLines: 2, overflow: TextOverflow.ellipsis),
              subtitle: Text('${u['channel'] ?? ''} · ${u['when'] ?? ''}'),
            ),
      ],
    );
  }

  Widget _quick(Map<String, dynamic> can) {
    final actions = <(IconData, String, String, VoidCallback)>[
      if (can['social'] == true) ...[
        (Icons.edit_note, 'Create a post', 'Instagram and Threads', () => _open('social.posts')),
        (Icons.calendar_month_outlined, 'Content calendar', 'Plan and move posts', () => _open('social.calendar')),
        (Icons.manage_accounts_outlined, 'Social accounts', 'Connect or reconnect', () => _open('social.accounts')),
      ],
      if (can['linkedin'] == true) (Icons.work_outline, 'LinkedIn', 'Posts and schedules', () => _open('linkedin')),
      if (can['youtube'] == true)
        (Icons.smart_display_outlined, 'Upload to YouTube', 'Publish or schedule a video', () => _open('youtube')),
      if (can['meta'] == true) ...[
        if (can['meta_create'] != false)
          (
            Icons.campaign_outlined,
            'New ad campaign',
            'Facebook and Instagram',
            () => GoRouter.maybeOf(context)?.push('/marketing/create-ad')
          ),
        (Icons.contact_page_outlined, 'Lead Ads leads', 'Leads from your ad forms', () => _open('meta.leads')),
      ],
    ];
    return _panel(title: 'Quick actions', children: [
      for (final a in actions)
        ListTile(
          contentPadding: EdgeInsets.zero,
          dense: true,
          leading: Icon(a.$1),
          title: Text(a.$2, style: const TextStyle(fontWeight: FontWeight.w600)),
          subtitle: Text(a.$3),
          trailing: const Icon(Icons.chevron_right),
          onTap: a.$4,
        ),
    ]);
  }

  Widget _ads(Map<String, dynamic> ads, Map<String, dynamic> period) {
    final campaigns = _map(ads['campaigns']);
    final r = ads['results'] is Map ? _map(ads['results']) : null;
    Widget row(String label, String value, [String? note]) => Padding(
          padding: const EdgeInsets.only(bottom: 4),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            SizedBox(width: 110, child: Text(label, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)))),
            Expanded(
                child: Text.rich(TextSpan(text: value, style: const TextStyle(fontWeight: FontWeight.w700), children: [
              if (note != null)
                TextSpan(text: ' $note', style: const TextStyle(fontWeight: FontWeight.w400, color: Color(0xFF64748B))),
            ]))),
          ]),
        );
    Widget callout(String text, {Widget? action}) => Container(
          margin: const EdgeInsets.only(top: 8),
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(color: const Color(0xFFEFF6FF), borderRadius: BorderRadius.circular(10)),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Icon(Icons.info_outline, size: 18, color: Color(0xFF1D4ED8)),
            const SizedBox(width: 8),
            Expanded(child: Text(text, style: const TextStyle(fontSize: 12))),
            if (action != null) action,
          ]),
        );
    String money(Object? minor) => marketingMoney(minor, r?['currency']) ?? '–';
    return _panel(
      title: 'Advertising',
      subtitle: 'Facebook and Instagram ads made in Dhanode',
      trailing: TextButton(onPressed: () => _open('meta.campaigns'), child: const Text('All campaigns')),
      children: [
        if (ads['connected'] != true)
          callout('Connect Facebook to create campaigns and receive Lead Ads leads.',
              action: TextButton(onPressed: () => _open('meta.accounts'), child: const Text('Connect Facebook'))),
        const SizedBox(height: 8),
        row('Campaigns', _num(campaigns['total']),
            '(${_int(campaigns['active'])} active, ${_int(campaigns['paused'])} paused, ${_int(campaigns['draft'])} drafts)'),
        row('Ad accounts', _num(ads['ad_accounts'])),
        row('Lead Ads leads', _num(ads['lead_events']), '${period['label'] ?? ''}'.toLowerCase()),
        if (r != null)
          Wrap(spacing: 10, runSpacing: 10, children: [
            for (final (label, value) in [
              ('Spend', money(r['spend_minor'])),
              ('Impressions', _num(r['impressions'])),
              ('Reach', _num(r['reach'])),
              ('Clicks', _num(r['clicks'])),
              ('CTR', r['ctr'] == null ? '–' : '${r['ctr']}%'),
              ('CPC', r['cpc_minor'] == null ? '–' : money(r['cpc_minor'])),
              ('Conversions', _num(r['conversions'])),
              ('CPL', r['cpl_minor'] == null ? '–' : money(r['cpl_minor'])),
              ('ROAS', r['roas'] == null ? '–' : '${r['roas']}×'),
            ])
              SizedBox(
                width: 96,
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                  Text(value, style: const TextStyle(fontWeight: FontWeight.w700)),
                ]),
              ),
          ])
        else if (ads['several_currencies'] == true)
          callout(
              'Your ad accounts use more than one currency, so their results cannot be added together here. Open each campaign to see its numbers.')
        else
          callout(
              'Ad results are not available in Dhanode yet. Spend, impressions, clicks, cost per lead and return on ad spend will show here once Dhanode brings them in from Meta. Until then, see them in Meta Ads Manager.'),
      ],
    );
  }
}
