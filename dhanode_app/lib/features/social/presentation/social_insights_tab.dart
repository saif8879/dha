import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/theme/app_colors.dart';
import 'social_screen.dart';
import 'social_shared.dart';

/// Numbers counted by Dhanode, kept apart from numbers that Instagram or Threads
/// gave. A number Meta did not give is shown as "Not available", never as 0.
class SocialInsightsTab extends StatefulWidget {
  final SoCtx ctx;
  const SocialInsightsTab({super.key, required this.ctx});
  @override
  State<SocialInsightsTab> createState() => _SocialInsightsTabState();
}

class _SocialInsightsTabState extends State<SocialInsightsTab> with AutomaticKeepAliveClientMixin {
  String _range = '30d';
  Map<String, dynamic>? _data;
  bool _loading = true, _busy = false;
  String? _error;

  String get _provider => widget.ctx.provider ?? 'instagram';

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    if (soMap(widget.ctx.prov(_provider)['plan'])['analytics'] == false) {
      _loading = false;
    } else {
      _load();
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.ctx.repo.get(widget.ctx.business, '/analytics', query: {'provider': _provider, 'range': _range});
      if (mounted) setState(() => _data = data);
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _sync() async {
    setState(() => _busy = true);
    try {
      final r = await widget.ctx.repo.postList(widget.ctx.business, '/analytics/sync', {'provider': _provider});
      final results = r.data;
      final problems = results.where((x) => (x['error'] ?? '').toString().isNotEmpty).map((x) => '@${x['account']}: ${x['error']}');
      widget.ctx.notice(problems.isNotEmpty ? problems.join('\n') : (r.message ?? 'Numbers updated.'));
      await _load();
    } catch (e) {
      widget.ctx.notice(e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Ad money in the currency Meta reported (INR, USD ...).
  String _money(dynamic minor, dynamic currency) => minor is num
      ? NumberFormat.simpleCurrency(locale: 'en_IN', name: (currency ?? 'INR').toString()).format(minor / 100)
      : 'Not available';

  String _label(String metric) => switch (metric) {
        'views' => 'Views',
        'reach' => 'Reach',
        'likes' => 'Likes',
        'comments' => 'Comments',
        'shares' => 'Shares',
        'saved' || 'saves' => 'Saves',
        'replies' => 'Replies',
        'reposts' => 'Reposts',
        'quotes' => 'Quotes',
        'accounts_engaged' => 'Accounts engaged',
        'total_interactions' => 'Total interactions',
        'followers_count' || 'followers' => 'Followers',
        _ => metric.replaceAll('_', ' '),
      };

  String _change(dynamic value, dynamic percent) {
    if (value is! num) return 'Not available';
    final sign = value > 0 ? '+' : '';
    return '$sign${soNumber(value)}${percent is num ? ' ($sign$percent%)' : ''}';
  }

  Color _changeColor(dynamic value) =>
      value is num && value != 0 ? (value > 0 ? DhanodeColors.success : DhanodeColors.error) : DhanodeColors.textSecondaryLight;

  /// Follower counts Dhanode read from Instagram or Threads, day by day. Days before the first reading are empty.
  List<Widget> _followers(Map<String, dynamic> g) {
    if (g.isEmpty) return const [];
    final total = soMap(g['total']);
    final series = soList(g['series']);
    final changes = g['follow_changes'] == null ? null : soMap(g['follow_changes']);
    final known = series.where((d) => d['followers'] is num).toList();
    final hasChanges = series.any((d) => d['follows'] is num || d['unfollows'] is num);
    return [
      Text('Followers', style: Theme.of(context).textTheme.titleMedium),
      const Text('Counts read from Meta and kept by Dhanode each day.', style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
      const SizedBox(height: 8),
      if (g['available'] != true)
        SoBanner('Not available. ${g['reason'] ?? ''}'.trim())
      else ...[
        Wrap(spacing: 10, runSpacing: 10, children: [
          for (final s in [
            ('Followers', soNumber(total['end']), Icons.people_outline, soProviderColor(_provider)),
            ('Change in these dates', _change(total['change'], total['change_percent']), Icons.trending_up, _changeColor(total['change'])),
            if (changes != null) ('New follows', soNumber(total['follows']), Icons.person_add_alt, DhanodeColors.success),
            if (changes != null) ('Unfollows', soNumber(total['unfollows']), Icons.person_remove_outlined, DhanodeColors.error),
          ])
            SizedBox(width: (MediaQuery.sizeOf(context).width - 42) / 2, child: SoStat(label: s.$1, value: s.$2, icon: s.$3, color: s.$4)),
        ]),
        const SizedBox(height: 12),
        if (known.map((d) => d['date']).toSet().length < 2)
          const SoMessage('The chart appears once Dhanode has follower counts from two different days.', icon: Icons.show_chart)
        else
          _followerChart(series, known),
        if (changes != null) ...[
          const SizedBox(height: 12),
          if (hasChanges) _changesChart(series) else SoBanner((changes['reason'] ?? 'Not available.').toString(), color: DhanodeColors.textSecondaryLight),
        ],
        const SizedBox(height: 8),
        Card(
          child: Column(children: [
            for (final a in soList(g['accounts']))
              ListTile(
                dense: true,
                title: Text('@${a['username'] ?? ''}'),
                subtitle: Text([
                  if (changes != null && (a['follows'] is num || a['unfollows'] is num))
                    '+${soNumber(a['follows'])} / -${soNumber(a['unfollows'])}',
                  (a['note'] ?? '').toString(),
                ].where((t) => t.isNotEmpty).join(' · ')),
                trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                  Text(soNumber(a['end'] ?? a['current']), style: const TextStyle(fontWeight: FontWeight.w700)),
                  Text(_change(a['change'], a['change_percent']), style: TextStyle(fontSize: 12, color: _changeColor(a['change']))),
                ]),
              ),
          ]),
        ),
      ],
    ];
  }

  Widget _followerChart(List<Map<String, dynamic>> series, List<Map<String, dynamic>> known) {
    final first = known.first, last = known.last;
    final values = [for (final d in series) d['followers'] is num ? d['followers'] as num : null];
    final counts = values.whereType<num>();
    final low = counts.reduce((a, b) => a < b ? a : b), high = counts.reduce((a, b) => a > b ? a : b);
    const small = TextStyle(fontSize: 11, color: DhanodeColors.textSecondaryLight);
    return Semantics(
      label: 'Followers: ${soNumber(first['followers'])} on ${first['date']}, ${soNumber(last['followers'])} on ${last['date']}',
      child: ExcludeSemantics(
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [Text(soNumber(high), style: small), const Text('Followers', style: small)]),
          SizedBox(
            key: const ValueKey('followers-chart'),
            height: 140,
            child: CustomPaint(painter: _FollowerLine(values, soProviderColor(_provider))),
          ),
          Text(soNumber(low), style: small),
          const Divider(height: 8),
          Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
            Text('${series.first['date']}', style: small),
            Text('${series.last['date']}', style: small),
          ]),
        ]),
      ),
    );
  }

  Widget _changesChart(List<Map<String, dynamic>> series) {
    num at(Map<String, dynamic> d, String key) => d[key] is num ? d[key] as num : 0;
    final follows = series.fold<num>(0, (sum, d) => sum + at(d, 'follows'));
    final unfollows = series.fold<num>(0, (sum, d) => sum + at(d, 'unfollows'));
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      const Text('New follows (green) and unfollows (red) per day, from Instagram', style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
      const SizedBox(height: 6),
      Semantics(
        label: 'New follows ${soNumber(follows)}, unfollows ${soNumber(unfollows)} in these dates',
        child: ExcludeSemantics(
          child: SizedBox(
            key: const ValueKey('follow-changes-chart'),
            height: 110,
            child: CustomPaint(painter: _FollowChanges([for (final d in series) at(d, 'follows')], [for (final d in series) at(d, 'unfollows')])),
          ),
        ),
      ),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    if (soMap(widget.ctx.prov(_provider)['plan'])['analytics'] == false) {
      return const Center(child: SoMessage('Analytics are not part of your plan.', icon: Icons.lock_outline));
    }
    final data = _data;
    final local = soMap(data?['local']);
    final meta = soMap(data?['provider_metrics']);
    final totals = soMap(meta['totals']);
    final top = soList(meta['top_posts']);
    final ads = data?['ads'] == null ? null : soMap(data!['ads']);
    final rate = local['success_rate'];
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        Wrap(spacing: 8, runSpacing: 8, crossAxisAlignment: WrapCrossAlignment.center, children: [
          for (final r in const [('today', 'Today'), ('7d', '7 days'), ('30d', '30 days'), ('90d', '90 days')])
            ChoiceChip(
                label: Text(r.$2),
                selected: _range == r.$1,
                onSelected: (_) {
                  setState(() => _range = r.$1);
                  _load();
                }),
          OutlinedButton.icon(
              onPressed: _busy || _loading ? null : _sync, icon: const Icon(Icons.sync, size: 18), label: const Text('Sync now')),
        ]),
        if (_busy) const Padding(padding: EdgeInsets.only(top: 8), child: LinearProgressIndicator()),
        const SizedBox(height: 12),
        if (_loading)
          const Padding(padding: EdgeInsets.all(32), child: Center(child: CircularProgressIndicator()))
        else if (_error != null)
          SoMessage(_error!, icon: Icons.cloud_off, color: DhanodeColors.error, action: TextButton(onPressed: _load, child: const Text('Try again')))
        else ...[
          Text('Publishing in Dhanode', style: Theme.of(context).textTheme.titleMedium),
          const Text('Counted by Dhanode.', style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          const SizedBox(height: 8),
          Wrap(spacing: 10, runSpacing: 10, children: [
            for (final s in [
              ('Published', '${local['published'] ?? 0}', Icons.check_circle_outline, DhanodeColors.success),
              ('Failed', '${local['failed'] ?? 0}', Icons.error_outline, DhanodeColors.error),
              ('Scheduled', '${local['scheduled'] ?? 0}', Icons.schedule, const Color(0xFF0A5CE6)),
              ('Success rate', rate is num ? '$rate%' : 'Not available', Icons.percent, DhanodeColors.textSecondaryLight),
            ])
              SizedBox(width: (MediaQuery.sizeOf(context).width - 42) / 2, child: SoStat(label: s.$1, value: s.$2, icon: s.$3, color: s.$4)),
          ]),
          const SizedBox(height: 20),
          ..._followers(soMap(data?['followers_growth'])),
          const SizedBox(height: 20),
          Text('From ${soProviderLabel(_provider)}', style: Theme.of(context).textTheme.titleMedium),
          Text('Last sync: ${soWhen(meta['last_synced_at']?.toString())}',
              style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          const SizedBox(height: 8),
          if (meta['available'] != true)
            SoBanner('Not available. ${meta['reason'] ?? ''}'.trim())
          else ...[
            Card(
              child: Column(children: [
                for (final e in totals.entries)
                  ListTile(dense: true, title: Text(_label(e.key)), trailing: Text(soNumber(e.value))),
              ]),
            ),
            const SizedBox(height: 12),
            Text('Top posts', style: Theme.of(context).textTheme.titleSmall),
            if (top.isEmpty)
              const SoMessage('No post numbers synced for these dates yet.', icon: Icons.bar_chart)
            else
              for (final p in top)
                Card(
                  child: ListTile(
                    title: Text((p['caption'] ?? '').toString().isEmpty ? soFormatLabel(p['format']?.toString()) : p['caption'].toString(),
                        maxLines: 2, overflow: TextOverflow.ellipsis),
                    subtitle: Text(soMap(p['metrics']).entries.where((e) => e.value is num).map((e) => '${_label(e.key)} ${soNumber(e.value)}').join(' · ')),
                    trailing: (p['permalink'] ?? '').toString().startsWith('https://')
                        ? IconButton(
                            tooltip: 'Open',
                            icon: const Icon(Icons.open_in_new),
                            onPressed: () => launchUrl(Uri.parse(p['permalink'].toString()), mode: LaunchMode.externalApplication))
                        : null,
                  ),
                ),
          ],
          if (ads != null) ...[
            const SizedBox(height: 20),
            Text('Meta Ads', style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            if (ads['available'] != true)
              SoBanner((ads['reason'] ?? 'Not available.').toString(), color: DhanodeColors.textSecondaryLight)
            else
              Card(
                child: Column(children: [
                  ListTile(dense: true, title: const Text('Spend'), trailing: Text(_money(ads['spend_minor'], ads['currency']))),
                  ListTile(dense: true, title: const Text('Leads'), trailing: Text(soNumber(ads['leads']))),
                  ListTile(
                      dense: true,
                      title: const Text('Cost per lead'),
                      trailing: Text(_money(ads['cost_per_lead_minor'], ads['currency']))),
                ]),
              ),
          ],
        ],
        const SizedBox(height: 80),
      ]),
    );
  }
}

/// The follower count as a line. A day without a count breaks the line; nothing is drawn before the first count.
class _FollowerLine extends CustomPainter {
  final List<num?> values;
  final Color color;
  _FollowerLine(this.values, this.color);

  @override
  void paint(Canvas canvas, Size size) {
    final counts = values.whereType<num>();
    if (counts.isEmpty) return;
    final low = counts.reduce((a, b) => a < b ? a : b).toDouble();
    final span = (counts.reduce((a, b) => a > b ? a : b) - low).toDouble();
    final step = values.length > 1 ? size.width / (values.length - 1) : 0.0;
    double y(num v) => span == 0 ? size.height / 2 : size.height - 6 - (v - low) * (size.height - 12) / span;
    final line = Path(), area = Path();
    var drawing = false;
    double? lastX;
    for (var i = 0; i < values.length; i++) {
      final v = values[i];
      if (v == null) {
        if (drawing) area..lineTo(lastX!, size.height)..close();
        drawing = false;
        continue;
      }
      final x = i * step;
      if (drawing) {
        line.lineTo(x, y(v));
        area.lineTo(x, y(v));
      } else {
        line.moveTo(x, y(v));
        area..moveTo(x, size.height)..lineTo(x, y(v));
      }
      drawing = true;
      lastX = x;
    }
    if (drawing) area..lineTo(lastX!, size.height)..close();
    canvas.drawPath(area, Paint()..color = color.withValues(alpha: .08));
    canvas.drawPath(line, Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.5
      ..strokeJoin = StrokeJoin.round);
    if (values.length <= 31) {
      final dot = Paint()..color = color;
      for (var i = 0; i < values.length; i++) {
        if (values[i] != null) canvas.drawCircle(Offset(i * step, y(values[i]!)), 2.5, dot);
      }
    }
  }

  @override
  bool shouldRepaint(_FollowerLine old) => old.color != color || !_same(old.values, values);
}

/// New follows above the middle line, unfollows below it, one pair per day.
class _FollowChanges extends CustomPainter {
  final List<num> follows, unfollows;
  _FollowChanges(this.follows, this.unfollows);

  @override
  void paint(Canvas canvas, Size size) {
    final days = follows.length;
    if (days == 0) return;
    final top = [...follows, ...unfollows].fold<num>(1, (a, b) => b > a ? b : a).toDouble();
    final middle = size.height / 2;
    final width = size.width / days;
    final bar = (width - 2).clamp(1.0, 14.0);
    canvas.drawLine(Offset(0, middle), Offset(size.width, middle), Paint()..color = const Color(0xFFE2E8F0));
    final up = Paint()..color = DhanodeColors.success, down = Paint()..color = DhanodeColors.error;
    for (var i = 0; i < days; i++) {
      final x = i * width + (width - bar) / 2;
      final f = follows[i] * (middle - 2) / top, u = unfollows[i] * (middle - 2) / top;
      if (f > 0) canvas.drawRect(Rect.fromLTWH(x, middle - f, bar, f), up);
      if (u > 0) canvas.drawRect(Rect.fromLTWH(x, middle, bar, u), down);
    }
  }

  @override
  bool shouldRepaint(_FollowChanges old) => !_same(old.follows, follows) || !_same(old.unfollows, unfollows);
}

bool _same(List<num?> a, List<num?> b) {
  if (a.length != b.length) return false;
  for (var i = 0; i < a.length; i++) {
    if (a[i] != b[i]) return false;
  }
  return true;
}
