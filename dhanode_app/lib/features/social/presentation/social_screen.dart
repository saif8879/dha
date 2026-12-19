import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/links/app_link_service.dart';
import '../../../core/links/provider_links.dart';
import '../../../core/tenant/tenant_notifier.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/dhanode_authenticated_header.dart';
import '../data/social_repository.dart';
import 'social_composer_screen.dart';
import 'social_engagement_tabs.dart';
import 'social_insights_tab.dart';
import 'social_lead_ads_tab.dart';
import 'social_posts_tab.dart';
import 'social_shared.dart';

/// What every tab needs: the API, the business, the overview and a way to refresh.
class SoCtx {
  final SocialRepository repo;
  final String business;
  final String? provider;
  final Map<String, dynamic> overview;
  final Future<void> Function() reload;
  final void Function(String text) notice;
  final Future<bool> Function(Map<String, dynamic>? post, {String? format}) compose;

  const SoCtx(
      {required this.repo,
      required this.business,
      required this.provider,
      required this.overview,
      required this.reload,
      required this.notice,
      required this.compose});

  List<String> get providers => provider == null
      ? ['instagram', 'threads', if (prov('facebook').isNotEmpty) 'facebook']
      : [provider!];
  Map<String, dynamic> prov(String p) => soMap(soMap(overview['providers'])[p]);
  bool can(String action) => soMap(overview['permissions'])[action] == true;
  String get timezone => (overview['timezone'] ?? 'Asia/Kolkata').toString();
  Map<String, dynamic> get me => soMap(overview['me']);

  List<Map<String, dynamic>> accounts([String? only]) => [
        for (final p in only == null ? providers : [only])
          ...soList(prov(p)['accounts']),
      ];

  List<Map<String, dynamic>> connected([String? only]) =>
      accounts(only).where((a) => a['status'] == 'connected').toList();
}

/// Instagram, Threads or both ("Social Media") on the phone. Sign-in opens in the
/// phone's browser; Meta returns to the Dhanode server, which keeps the tokens.
/// When the person comes back to the app the screen asks the server what happened.
class SocialScreen extends ConsumerStatefulWidget {
  final String? provider;
  final SocialRepository? repository;
  final Future<bool> Function(Uri url)? openBrowser;
  final String? initialTab;
  const SocialScreen(
      {super.key,
      this.provider,
      this.repository,
      this.openBrowser,
      this.initialTab});

  @override
  ConsumerState<SocialScreen> createState() => _SocialScreenState();
}

class _SocialScreenState extends ConsumerState<SocialScreen>
    with WidgetsBindingObserver {
  late final SocialRepository _repo = widget.repository ?? SocialRepository();
  Map<String, dynamic> _overview = {};
  bool _loading = true, _busy = false;
  String? _error, _awaitingSignIn;
  int _epoch = 0, _connectedBefore = 0, _version = 0;
  // Set while a sign-in started here is open; the return link refreshes this screen in place.
  VoidCallback? _stopAwaiting;
  String _signatureBefore = '';

  String get _business => ref.read(tenantProvider).activeBusiness?.id ?? '';
  String get _title => switch (widget.provider) {
        'instagram' => 'Instagram',
        'threads' => 'Threads',
        _ => 'Social Media',
      };

  List<(String, String)> get _tabs => switch (widget.provider) {
        'instagram' => const [
            ('overview', 'Dashboard'),
            ('accounts', 'Accounts'),
            ('posts', 'Posts'),
            ('calendar', 'Calendar'),
            ('messages', 'Messages'),
            ('comments', 'Comments'),
            ('automation', 'AI Automation'),
            ('leadads', 'Lead Ads'),
            ('insights', 'Insights'),
          ],
        'threads' => const [
            ('overview', 'Dashboard'),
            ('accounts', 'Accounts'),
            ('posts', 'Posts'),
            ('calendar', 'Calendar'),
            ('comments', 'Replies'),
            ('insights', 'Analytics'),
          ],
        _ => const [
            ('overview', 'Overview'),
            ('accounts', 'Accounts'),
            ('posts', 'Posts'),
            ('calendar', 'Calendar'),
          ],
      };

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    // Another business chosen anywhere in the app: never keep showing (or acting on) the old one.
    ref.listenManual<String?>(tenantProvider.select((t) => t.activeBusiness?.id),
        (before, now) {
      if (before != now) _switchedBusiness();
    });
    Future.microtask(_load);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _stopAwaiting?.call();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    // Back from Instagram, Threads or Facebook sign-in in the browser: ask the server what happened.
    if (state == AppLifecycleState.resumed && _awaitingSignIn != null) {
      _signInEnded();
    }
  }

  /// The sign-in ended: through the "Return to Dhanode" link (with its outcome) or by switching back.
  void _signInEnded([String? result]) {
    final provider = _awaitingSignIn;
    if (provider == null) return;
    _awaitingSignIn = null;
    _stopAwaiting?.call();
    _stopAwaiting = null;
    _load(afterSignIn: provider, result: result);
  }

  void _switchedBusiness() {
    if (!mounted) return;
    _awaitingSignIn = null;
    _stopAwaiting?.call();
    _stopAwaiting = null;
    setState(() {
      _overview = {};
      _version++; // tabs load again for the new business
    });
    _load();
  }

  /// Changes when an account is added, reconnected (new expiry) or changes state.
  static String _signature(Map<String, dynamic> overview, String provider) =>
      soList(soMap(soMap(overview['providers'])[provider])['accounts'])
          .map((a) => '${a['id']}|${a['status']}|${a['expires_at']}')
          .join(',');

  void _notice(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(text)));
  }

  int _countConnected(Map<String, dynamic> overview, String provider) =>
      soList(soMap(soMap(overview['providers'])[provider])['accounts'])
          .where((a) => a['status'] == 'connected')
          .length;

  Future<void> _load({String? afterSignIn, String? result}) async {
    if (!mounted) return;
    final epoch = ++_epoch;
    final business = _business;
    if (business.isEmpty) {
      setState(() {
        _loading = false;
        _error = 'Select a business to open $_title.';
      });
      return;
    }
    setState(() {
      _loading = _overview.isEmpty;
      _error = null;
    });
    try {
      final data = await _repo.get(business, '');
      if (!mounted || epoch != _epoch) return;
      setState(() {
        _overview = data;
        _version++;
      });
      if (afterSignIn != null) {
        final label = soProviderLabel(afterSignIn);
        final count = _countConnected(data, afterSignIn);
        final changed = count > _connectedBefore ||
            (count > 0 && _signature(data, afterSignIn) != _signatureBefore);
        _notice(switch (result) {
          'cancelled' => '$label sign-in was cancelled. Nothing was changed.',
          _ when changed => '$label connected.',
          'error' || 'permissions' =>
            '$label was not connected. The sign-in page said why; connect again to retry.',
          _ => '$label was not connected. If you finished signing in, tap Refresh.',
        });
      }
    } catch (e) {
      if (mounted && epoch == _epoch) setState(() => _error = e.toString());
    } finally {
      if (mounted && epoch == _epoch) setState(() => _loading = false);
    }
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

  Future<bool> _compose(Map<String, dynamic>? post, {String? format}) async {
    final saved = await Navigator.of(context).push<bool>(MaterialPageRoute(
        builder: (_) => SocialComposerScreen(
            ctx: _ctx, post: post, initialFormat: format)));
    if (saved == true) await _load();
    return saved == true;
  }

  SoCtx get _ctx => SoCtx(
      repo: _repo,
      business: _business,
      provider: widget.provider,
      overview: _overview,
      reload: _load,
      notice: _notice,
      compose: _compose);

  Future<void> _connect(String provider, {bool another = false}) =>
      _action(() async {
        final url = await _repo.connectUrl(_business, provider,
            anotherAccount: another);
        _connectedBefore = _countConnected(_overview, provider);
        _signatureBefore = _signature(_overview, provider);
        _awaitingSignIn = provider;
        _stopAwaiting?.call();
        _stopAwaiting = AppLinkService.awaitSignIn(
            provider, (t) => _signInEnded(t.result));
        // A system browser session, never the Instagram/Threads/Facebook app: the app would not return here.
        final open = widget.openBrowser ?? ProviderLinks.openSignIn;
        if (!await open(url)) {
          _awaitingSignIn = null;
          _stopAwaiting?.call();
          _stopAwaiting = null;
          _notice('Could not open the browser for ${soProviderLabel(provider)} sign-in.');
        }
      });

  Future<bool> _confirm(String title, String text, String action,
      {bool danger = false}) async {
    final ok = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
              title: Text(title),
              content: Text(text),
              actions: [
                TextButton(
                    onPressed: () => Navigator.pop(c, false),
                    child: const Text('Keep')),
                FilledButton(
                    style: danger
                        ? FilledButton.styleFrom(
                            backgroundColor: DhanodeColors.error)
                        : null,
                    onPressed: () => Navigator.pop(c, true),
                    child: Text(action)),
              ],
            ));
    return ok == true;
  }

  // ---- Dashboard -----------------------------------------------------------------------------

  Widget _overviewTab() {
    final ctx = _ctx;
    final posts = soMap(_overview['posts']);
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        ..._banners(),
        for (final p in ctx.providers) ...[
          _providerSummary(p),
          const SizedBox(height: 16),
        ],
        Text('Posts in Dhanode', style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 8),
        _grid([
          SoStat(
              label: 'Drafts',
              value: '${posts['drafts'] ?? 0}',
              icon: Icons.edit_note,
              color: DhanodeColors.textSecondaryLight),
          SoStat(
              label: 'Scheduled',
              value: '${posts['scheduled'] ?? 0}',
              icon: Icons.schedule,
              color: const Color(0xFF0A5CE6)),
          SoStat(
              label: 'Partially published',
              value: '${posts['partially_published'] ?? 0}',
              icon: Icons.warning_amber_rounded,
              color: DhanodeColors.warning),
        ]),
        const SizedBox(height: 80),
      ]),
    );
  }

  List<Widget> _banners() {
    final ctx = _ctx;
    return [
      for (final p in ctx.providers)
        if (ctx.prov(p)['configured'] != true)
          SoBanner((ctx.prov(p)['setup_message'] ??
                  '${soProviderLabel(p)} is not set up on this server yet.')
              .toString()),
      if (soMap(_overview['scheduler'])['running'] != true)
        const SoBanner(
            "Scheduled posts are not going out: the server's scheduler is not running. Ask the platform administrator to start the Laravel scheduler (cron)."),
    ];
  }

  Widget _grid(List<Widget> children) => LayoutBuilder(builder: (context, c) {
        final columns = c.maxWidth > 560 ? 3 : 2;
        final width = (c.maxWidth - (columns - 1) * 10) / columns;
        return Wrap(spacing: 10, runSpacing: 10, children: [
          for (final child in children) SizedBox(width: width, child: child),
        ]);
      });

  Widget _providerSummary(String p) {
    final ctx = _ctx;
    final summary = soMap(ctx.prov(p)['summary']);
    final plan = soMap(ctx.prov(p)['plan']);
    final usage = soMap(ctx.prov(p)['usage']);
    String limit(dynamic used, dynamic max) =>
        max == null ? '${used ?? 0} (no limit)' : '${used ?? 0} of $max';
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Row(children: [
        Icon(soProviderIcon(p), color: soProviderColor(p)),
        const SizedBox(width: 8),
        Text(soProviderLabel(p),
            style: Theme.of(context).textTheme.titleMedium),
      ]),
      const SizedBox(height: 8),
      _grid([
        SoStat(
            label: 'Connected accounts',
            value: '${ctx.connected(p).length}',
            icon: Icons.account_circle_outlined,
            color: soProviderColor(p)),
        SoStat(
            label: 'Published',
            value: '${summary['published'] ?? 0}',
            icon: Icons.check_circle_outline,
            color: DhanodeColors.success),
        SoStat(
            label: 'Scheduled',
            value: '${summary['scheduled'] ?? 0}',
            icon: Icons.schedule,
            color: const Color(0xFF0A5CE6)),
        SoStat(
            label: 'Failed',
            value: '${summary['failed'] ?? 0}',
            icon: Icons.error_outline,
            color: DhanodeColors.error),
        if ((summary['verification_required'] ?? 0) != 0)
          SoStat(
              label: 'Check on ${soProviderLabel(p)}',
              value: '${summary['verification_required']}',
              icon: Icons.help_outline,
              color: DhanodeColors.warning),
        if (p == 'instagram')
          SoStat(
              label: 'Unread messages',
              value: '${summary['unread_messages'] ?? 0}',
              icon: Icons.chat_bubble_outline,
              color: instagramPink),
        if (p != 'facebook') SoStat(
            label: p == 'threads' ? 'New replies' : 'New comments',
            value: '${summary['new_comments'] ?? 0}',
            icon: Icons.mode_comment_outlined,
            color: soProviderColor(p)),
        SoStat(
            label: 'Posts this month',
            value: limit(usage['monthly_posts'], plan['monthly_posts']),
            icon: Icons.calendar_month_outlined,
            color: DhanodeColors.textSecondaryLight),
      ]),
    ]);
  }

  // ---- Accounts ------------------------------------------------------------------------------

  Widget _accountsTab() {
    final ctx = _ctx;
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        for (final p in ctx.providers) ...[
          _accountsHeader(p),
          const SizedBox(height: 8),
          if (ctx.accounts(p).isEmpty)
            Card(
                child: SoMessage(
                    'No ${soProviderLabel(p)} account is connected yet.',
                    icon: soProviderIcon(p)))
          else
            for (final a in ctx.accounts(p)) _accountCard(a),
          if (p == 'threads' && ctx.provider == 'threads')
            ThreadsSettingsCard(ctx: ctx),
          const SizedBox(height: 20),
        ],
      ]),
    );
  }

  Widget _accountsHeader(String p) {
    final ctx = _ctx;
    final configured = ctx.prov(p)['configured'] == true;
    final plan = soMap(ctx.prov(p)['plan']);
    final limit = plan['accounts'];
    final full = limit is num && ctx.connected(p).length >= limit;
    String? why;
    if (!configured) {
      why = 'Setup required';
    } else if (!ctx.can('manage')) {
      why = 'Only owners and admins can connect accounts.';
    } else if (plan['publishing'] == false) {
      why = '${soProviderLabel(p)} is not part of your plan.';
    } else if (full && p != 'facebook') {
      why = 'Your plan allows $limit ${soProviderLabel(p)} accounts.';
    }
    // Same as the website: with an Instagram account already here, Instagram is asked to show its
    // sign-in again so a different account can be chosen.
    final another = p == 'instagram' &&
        ctx.accounts(p).any((a) => a['status'] != 'disconnected');
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Row(children: [
        Icon(soProviderIcon(p), color: soProviderColor(p)),
        const SizedBox(width: 8),
        Expanded(
            child: Text(p == 'facebook' ? 'Facebook Pages' : '${soProviderLabel(p)} accounts',
                style: Theme.of(context).textTheme.titleMedium)),
        FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: soProviderColor(p)),
            onPressed:
                why != null || _busy ? null : () => _connect(p, another: another),
            icon: const Icon(Icons.add_link, size: 18),
            label: Text(another ? 'Add another' : 'Connect')),
      ]),
      if (another && why == null)
        const Padding(
            padding: EdgeInsets.only(top: 6),
            child: Text(
                'Instagram asks you to sign in, so you can choose a different account.',
                style: TextStyle(
                    fontSize: 12, color: DhanodeColors.textSecondaryLight))),
      if (why != null)
        Padding(
            padding: const EdgeInsets.only(top: 6),
            child: Text(why,
                style: const TextStyle(
                    fontSize: 12, color: DhanodeColors.textSecondaryLight))),
      if (p == 'instagram' && configured)
        const Padding(
            padding: EdgeInsets.only(top: 6),
            child: Text(
                'Instagram business or creator accounts only. Sign-in opens in your browser.',
                style: TextStyle(
                    fontSize: 12, color: DhanodeColors.textSecondaryLight))),
    ]);
  }

  Widget _accountCard(Map<String, dynamic> a) {
    final p = (a['provider'] ?? 'instagram').toString();
    final health = a['health']?.toString();
    // Same rule as the website: anything but healthy offers Reconnect (expired, expiring or a warning).
    final needsReconnect = health != 'healthy' && a['status'] != 'disconnected';
    final manage = _ctx.can('manage');
    final days = a['expires_in_days'];
    final scopes = a['scopes'] is List
        ? (a['scopes'] as List).map((s) => s.toString()).toList()
        : <String>[];
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            SoAvatar(
                url: a['picture_url']?.toString(),
                name: soAccountLabel(a),
                provider: p),
            const SizedBox(width: 12),
            Expanded(
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                  Text(soAccountLabel(a),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontWeight: FontWeight.w800)),
                  if (p != 'facebook' && (a['name'] ?? '').toString().isNotEmpty)
                    Text(
                        [
                          a['name'].toString(),
                          if ((a['account_type'] ?? '').toString().isNotEmpty)
                            a['account_type'].toString(),
                        ].join(' · '),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                            fontSize: 12,
                            color: DhanodeColors.textSecondaryLight)),
                ])),
            SoChip(soHealthLabel(health), soHealthColor(health)),
          ]),
          const SizedBox(height: 10),
          Wrap(spacing: 14, runSpacing: 4, children: [
            if (p != 'facebook') Text('Followers: ${soNumber(a['followers'])}',
                style: const TextStyle(fontSize: 12)),
            if (p != 'facebook' || a['expires_at'] != null)
              Text(
                  'Access until: ${soWhen(a['expires_at']?.toString())}'
                  '${days is num && days <= 10 && days >= 0 ? ' ($days days left)' : ''}',
                  style: TextStyle(
                      fontSize: 12,
                      color: days is num && days <= 3 ? DhanodeColors.error : null)),
            if (p == 'instagram')
              Text(
                  'Messages and comments: ${switch (a['webhooks']) { 'subscribed' => 'receiving', 'error' => 'check needed', _ => 'not receiving' }}',
                  style: const TextStyle(fontSize: 12)),
            Text('Last check: ${soWhen(a['last_checked_at']?.toString())}',
                style: const TextStyle(fontSize: 12)),
            if (a['last_synced_at'] != null)
              Text('Last sync: ${soWhen(a['last_synced_at']?.toString())}',
                  style: const TextStyle(fontSize: 12)),
          ]),
          if (scopes.isNotEmpty)
            Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text('Permissions: ${soScopeNames(scopes).join(', ')}',
                    style: const TextStyle(
                        fontSize: 12, color: DhanodeColors.textSecondaryLight))),
          if ((a['last_error'] ?? '').toString().isNotEmpty)
            Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(a['last_error'].toString(),
                    style: const TextStyle(
                        fontSize: 12, color: DhanodeColors.error))),
          if ((a['webhook_error'] ?? '').toString().isNotEmpty)
            Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(a['webhook_error'].toString(),
                    style: const TextStyle(
                        fontSize: 12, color: DhanodeColors.warning))),
          if (manage) ...[
            const SizedBox(height: 8),
            Wrap(spacing: 8, children: [
              OutlinedButton(
                  onPressed: _busy
                      ? null
                      : () => _action(() async {
                            final r = await _repo.post(_business,
                                '/accounts/${a['id']}/check');
                            final result = soMap(r.data['result']);
                            // Same as the website: a working account can still have a webhook problem.
                            final webhook = soMap(r.data['account'])['webhook_error'];
                            _notice((result['active'] == true &&
                                        (webhook ?? '').toString().isNotEmpty
                                    ? webhook
                                    : result['message'] ?? r.message ?? 'Checked.')
                                .toString());
                            await _load();
                          }),
                  child: const Text('Check')),
              if (needsReconnect)
                OutlinedButton(
                    onPressed: _busy ? null : () => _connect(p),
                    child: const Text('Reconnect')),
              TextButton(
                  style: TextButton.styleFrom(
                      foregroundColor: DhanodeColors.error),
                  onPressed: _busy
                      ? null
                      : () async {
                          if (!await _confirm(
                              'Disconnect ${soAccountLabel(a)}?',
                              'Scheduled posts to this account are cancelled and Dhanode stops publishing and answering through it.',
                              'Disconnect',
                              danger: true)) {
                            return;
                          }
                          await _action(() async {
                            final r = await _repo.post(_business,
                                '/accounts/${a['id']}/disconnect');
                            _notice(r.message ?? 'Disconnected.');
                            await _load();
                          });
                        },
                  child: const Text('Disconnect')),
            ]),
          ],
        ]),
      ),
    );
  }

  Widget _tab(String key) {
    final ctx = _ctx;
    // The version key makes each tab load again after a refresh.
    final k = ValueKey('$key-$_version');
    return switch (key) {
      'overview' => _overviewTab(),
      'accounts' => _accountsTab(),
      'posts' => SocialPostsTab(key: k, ctx: ctx),
      'calendar' => SocialCalendarTab(key: k, ctx: ctx),
      'messages' => SocialMessagesTab(
          key: k, ctx: ctx, tabIndex: _tabs.indexWhere((t) => t.$1 == 'messages')),
      'comments' => SocialCommentsTab(key: k, ctx: ctx),
      'automation' => SocialAutomationTab(key: k, ctx: ctx),
      'leadads' => SocialLeadAdsTab(key: k, ctx: ctx),
      'insights' => SocialInsightsTab(key: k, ctx: ctx),
      _ => const SizedBox.shrink(),
    };
  }

  @override
  Widget build(BuildContext context) {
    final tabs = _tabs;
    final start = tabs.indexWhere((t) => t.$1 == widget.initialTab);
    final canCreate = _ctx.can('create') &&
        _ctx.providers.any((p) => _ctx.prov(p)['configured'] == true);
    return DefaultTabController(
      length: tabs.length,
      initialIndex: start < 0 ? 0 : start,
      child: Scaffold(
        appBar: DhanodeAuthenticatedHeader(
            title: _title, showScopeFilters: false, onScopeChanged: _load),
        floatingActionButton: _loading || _error != null || !canCreate
            ? null
            : FloatingActionButton.extended(
                backgroundColor: soProviderColor(widget.provider),
                foregroundColor: Colors.white,
                onPressed: _busy ? null : () => _compose(null),
                icon: const Icon(Icons.edit_outlined),
                label: Text(
                    widget.provider == 'threads' ? 'Create thread' : 'Create post')),
        body: SafeArea(
          top: false,
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : _error != null
                  ? Center(
                      child: SoMessage(_error!,
                          icon: Icons.cloud_off,
                          color: DhanodeColors.error,
                          action: TextButton(
                              onPressed: _load,
                              child: const Text('Try again'))))
                  : Column(children: [
                      Material(
                          color: Theme.of(context).cardColor,
                          child: TabBar(
                              isScrollable: true,
                              tabAlignment: TabAlignment.start,
                              labelColor: soProviderColor(widget.provider),
                              indicatorColor: soProviderColor(widget.provider),
                              tabs: [for (final t in tabs) Tab(text: t.$2)])),
                      if (_busy) const LinearProgressIndicator(),
                      Expanded(
                          child: TabBarView(
                              children: [for (final t in tabs) _tab(t.$1)])),
                    ]),
        ),
      ),
    );
  }
}
