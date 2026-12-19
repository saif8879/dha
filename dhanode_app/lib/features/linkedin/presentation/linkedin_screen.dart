import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../../../core/links/app_link_service.dart';
import '../../../core/links/provider_links.dart';
import '../../../core/tenant/tenant_notifier.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/dhanode_authenticated_header.dart';
import '../data/linkedin_repository.dart';
import 'linkedin_composer_screen.dart';
import 'linkedin_shared.dart';

/// LinkedIn on the phone: accounts, posts, calendar, the AI writer and analytics.
/// LinkedIn sign-in opens in the phone's browser; LinkedIn returns to the Dhanode
/// server, which keeps the tokens. When the person comes back the screen refreshes.
class LinkedInScreen extends ConsumerStatefulWidget {
  final LinkedInRepository? repository;

  /// Opens LinkedIn sign-in. Replaced in tests; the real one uses the system browser.
  final Future<bool> Function(Uri url)? openBrowser;
  const LinkedInScreen({super.key, this.repository, this.openBrowser});
  @override
  ConsumerState<LinkedInScreen> createState() => _LinkedInScreenState();
}

class _LinkedInScreenState extends ConsumerState<LinkedInScreen>
    with WidgetsBindingObserver {
  late final LinkedInRepository _repo =
      widget.repository ?? LinkedInRepository();
  Map<String, dynamic> _overview = {};
  bool _loading = true, _busy = false, _awaitingSignIn = false;
  String? _error;
  int _epoch = 0, _connectedBefore = 0;

  // Posts tab
  String _filter = 'draft';
  final List<Map<String, dynamic>> _posts = [];
  int _page = 1, _lastPage = 1;
  bool _postsLoading = false;
  String? _postsError;

  // Calendar tab
  DateTime _month = DateTime(DateTime.now().year, DateTime.now().month);
  Map<String, dynamic>? _calendar;
  String? _calendarError;

  // AI tab
  final _topic = TextEditingController();
  String _aiMode = 'post', _template = 'product_promotion', _tone = 'professional';
  String _aiLanguage = 'English', _length = 'short';
  List<Map<String, dynamic>> _aiResults = [];
  String? _aiMessage;

  // Analytics tab
  String _period = '30d';
  Map<String, dynamic>? _analytics;
  String? _analyticsError;

  // Set while a sign-in started here is open; the return link refreshes this screen in place.
  VoidCallback? _stopAwaiting;
  String _signatureBefore = '';

  String get _business => ref.read(tenantProvider).activeBusiness?.id ?? '';
  Map<String, dynamic> get _perm => liMap(_overview['permissions']);
  bool _can(String action) => _perm[action] == true;
  Map<String, dynamic> get _settings => liMap(_overview['settings']);
  String get _timezone => (_settings['timezone'] ?? 'Asia/Kolkata').toString();

  static const _filters = [
    ('draft', 'Drafts'),
    ('scheduled,in_queue,queued,publishing', 'Scheduled'),
    ('published', 'Published'),
    ('failed,verification_required,missed', 'Needs attention'),
    ('', 'All'),
  ];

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
    _topic.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    // Back from LinkedIn sign-in in the browser: ask the server what happened.
    if (state == AppLifecycleState.resumed && _awaitingSignIn) {
      _signInEnded();
    }
  }

  /// The sign-in ended: through the "Return to Dhanode" link (with its outcome) or by switching back.
  void _signInEnded([String? result]) {
    if (!_awaitingSignIn) return;
    _awaitingSignIn = false;
    _stopAwaiting?.call();
    _stopAwaiting = null;
    _load(afterSignIn: true, result: result);
  }

  void _switchedBusiness() {
    if (!mounted) return;
    _awaitingSignIn = false;
    _stopAwaiting?.call();
    _stopAwaiting = null;
    setState(() {
      _overview = {};
      _posts.clear();
      _page = _lastPage = 1;
      _calendar = null;
      _analytics = null;
      _aiResults = [];
    });
    _load();
  }

  /// Changes when an account is added, reconnected (new expiry) or changes state.
  static String _signature(Map<String, dynamic> overview) =>
      liList(overview['connections'])
          .map((c) => '${c['id']}|${c['status']}|${c['expires_at']}')
          .join(',');

  void _notice(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> _load({bool afterSignIn = false, String? result}) async {
    if (!mounted) return;
    final epoch = ++_epoch;
    final business = _business;
    if (business.isEmpty) {
      setState(() {
        _loading = false;
        _error = 'Select a business to open LinkedIn.';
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
      setState(() => _overview = data);
      final connected = (liMap(data['summary'])['connected_accounts'] as num?)
              ?.toInt() ??
          0;
      if (afterSignIn) {
        final changed = connected > _connectedBefore ||
            (connected > 0 && _signature(data) != _signatureBefore);
        _notice(switch (result) {
          'cancelled' => 'LinkedIn sign-in was cancelled. Nothing was changed.',
          _ when changed => 'LinkedIn connected.',
          'error' || 'permissions' =>
            'LinkedIn was not connected. The sign-in page said why; connect again to retry.',
          _ => 'LinkedIn was not connected. If you finished signing in, tap Refresh.',
        });
      }
      await Future.wait([_loadPosts(reset: true), _loadCalendar(), _loadAnalytics()]);
    } catch (e) {
      if (mounted && epoch == _epoch) setState(() => _error = e.toString());
    } finally {
      if (mounted && epoch == _epoch) setState(() => _loading = false);
    }
  }

  Future<void> _loadPosts({bool reset = false}) async {
    final business = _business;
    if (business.isEmpty) return;
    setState(() {
      _postsLoading = true;
      _postsError = null;
    });
    try {
      final page = reset ? 1 : _page + 1;
      final data = await _repo.get(business, '/posts', query: {
        'page': page,
        'per_page': 20,
        if (_filter.isNotEmpty) 'status': _filter,
      });
      if (!mounted) return;
      setState(() {
        if (reset) _posts.clear();
        _posts.addAll(liList(data['data']));
        _page = (data['current_page'] as num?)?.toInt() ?? page;
        _lastPage = (data['last_page'] as num?)?.toInt() ?? 1;
      });
    } catch (e) {
      if (mounted) setState(() => _postsError = e.toString());
    } finally {
      if (mounted) setState(() => _postsLoading = false);
    }
  }

  Future<void> _loadCalendar() async {
    final business = _business;
    if (business.isEmpty) return;
    final from = DateFormat('yyyy-MM-dd').format(_month);
    final to = DateFormat('yyyy-MM-dd')
        .format(DateTime(_month.year, _month.month + 1, 0));
    try {
      final data = await _repo
          .get(business, '/calendar', query: {'from': from, 'to': to});
      if (mounted) {
        setState(() {
          _calendar = data;
          _calendarError = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _calendarError = e.toString());
    }
  }

  Future<void> _loadAnalytics() async {
    final business = _business;
    if (business.isEmpty) return;
    try {
      final data =
          await _repo.get(business, '/analytics', query: {'period': _period});
      if (mounted) {
        setState(() {
          _analytics = data;
          _analyticsError = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _analyticsError = e.toString());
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

  // ---- Accounts ------------------------------------------------------------------

  Future<void> _connect() => _action(() async {
        final url = await _repo.connectUrl(_business);
        _connectedBefore = (liMap(_overview['summary'])['connected_accounts']
                    as num?)
                ?.toInt() ??
            0;
        _signatureBefore = _signature(_overview);
        _awaitingSignIn = true;
        _stopAwaiting?.call();
        _stopAwaiting =
            AppLinkService.awaitSignIn('linkedin', (t) => _signInEnded(t.result));
        // A system browser session, never the LinkedIn app: the app would not return here.
        final opened = widget.openBrowser != null
            ? await widget.openBrowser!(url)
            : await ProviderLinks.openSignIn(url);
        if (!opened) {
          _awaitingSignIn = false;
          _stopAwaiting?.call();
          _stopAwaiting = null;
          throw Exception('Could not open the browser for LinkedIn sign-in.');
        }
        _notice('Sign in on LinkedIn, then come back to Dhanode.');
      });

  Future<void> _check(Map<String, dynamic> c) => _action(() async {
        final r = await _repo.post(_business, '/accounts/${c['id']}/check');
        _notice(r.message ?? 'Connection checked.');
        await _load();
      });

  Future<void> _disconnect(Map<String, dynamic> c) async {
    final ok = await liConfirm(
        context,
        'Disconnect ${c['name']}?',
        'Dhanode deletes its saved LinkedIn access for this account and cancels its scheduled posts. '
            'To remove Dhanode on LinkedIn too, open LinkedIn → Settings → Data privacy → Permitted services.',
        confirm: 'Disconnect',
        destructive: true);
    if (!ok) return;
    await _action(() async {
      final r = await _repo.post(_business, '/accounts/${c['id']}/disconnect');
      _notice(r.message ?? 'Disconnected.');
      await _load();
    });
  }

  // ---- Posts ---------------------------------------------------------------------

  Future<void> _compose({Map<String, dynamic>? post, String? text, String? title}) async {
    final changed = await Navigator.of(context).push<bool>(MaterialPageRoute(
        builder: (_) => LinkedInComposerScreen(
            business: _business,
            overview: _overview,
            post: post,
            initialText: text,
            initialTitle: title,
            repository: _repo)));
    if (changed == true || post == null) await _load();
  }

  /// Asks first (confirm, date, or the "is it on LinkedIn?" answer), then sends.
  Future<void> _postAction(Map<String, dynamic> post, String action) async {
    final id = post['id'];
    final business = _business;
    String? when;
    Map<String, dynamic>? answer;
    switch (action) {
      case 'publish':
        if (!await liConfirm(
            context,
            'Publish now?',
            'This post goes to ${liDestinationLabel(liMap(post['destination']))} on LinkedIn right away.',
            confirm: 'Publish now')) {
          return;
        }
      case 'schedule':
        when = await liPickSchedule(context, _timezone,
            (liMap(_overview['limits'])['schedule_max_days'] as num?)?.toInt() ?? 30,
            initial: post['scheduled_local']);
        if (when == null) return;
      case 'cancel':
        if (!await liConfirm(context, 'Cancel this post?',
            'It will not be sent. You can schedule it again later.',
            confirm: 'Cancel post', destructive: true)) {
          return;
        }
      case 'delete':
        if (!await liConfirm(context, 'Delete this post?',
            'The draft and its files are deleted from Dhanode.',
            confirm: 'Delete', destructive: true)) {
          return;
        }
      case 'verify':
        answer = await _verifyDialog(post);
        if (answer == null) return;
      case 'view':
        if (!await liOpenOnLinkedIn(post['linkedin_post_url'])) {
          _notice('This post has no LinkedIn link.');
        }
        return;
    }
    if (!mounted) return;
    await _action(() async {
      switch (action) {
        case 'publish':
          await _repo.post(business, '/posts/$id/publish', {'confirm': true});
          _notice('Sending to LinkedIn…');
          _notice(liResultMessage(await liWaitForResult(_repo, business, id)));
        case 'schedule':
          final r = await _repo.post(business, '/posts/$id/schedule',
              {'scheduled_at': when, 'timezone': _timezone});
          _notice(r.message ?? 'Scheduled.');
        case 'cancel':
          _notice((await _repo.post(business, '/posts/$id/cancel')).message ?? 'Cancelled.');
        case 'unschedule':
          _notice((await _repo.post(business, '/posts/$id/unschedule')).message ??
              'Moved back to drafts.');
        case 'retry':
          await _repo.post(business, '/posts/$id/retry');
          _notice('Trying again…');
          _notice(liResultMessage(await liWaitForResult(_repo, business, id)));
        case 'duplicate':
          _notice((await _repo.post(business, '/posts/$id/duplicate')).message ??
              'Copied to drafts.');
        case 'delete':
          _notice(await _repo.delete(business, '/posts/$id') ?? 'Deleted.');
        case 'verify':
          _notice((await _repo.post(business, '/posts/$id/verify', answer)).message ??
              'Saved.');
      }
      await _load();
    });
  }

  Future<Map<String, dynamic>?> _verifyDialog(Map<String, dynamic> post) {
    final url = TextEditingController();
    String outcome = 'published';
    return showDialog<Map<String, dynamic>>(
        context: context,
        builder: (dialog) => StatefulBuilder(
            builder: (dialog, update) => AlertDialog(
                  title: const Text('Is this post on LinkedIn?'),
                  content: SingleChildScrollView(
                    child: Column(mainAxisSize: MainAxisSize.min, children: [
                      Text(
                          'Dhanode sent it but LinkedIn did not confirm. Open ${liDestinationLabel(liMap(post['destination']))} on LinkedIn and look for it.'),
                      RadioGroup<String>(
                        groupValue: outcome,
                        onChanged: (v) => update(() => outcome = v ?? outcome),
                        child: const Column(children: [
                          RadioListTile<String>(
                              value: 'published',
                              contentPadding: EdgeInsets.zero,
                              title: Text('It is on LinkedIn')),
                          RadioListTile<String>(
                              value: 'not_published',
                              contentPadding: EdgeInsets.zero,
                              title: Text('It is not on LinkedIn (allow retry)')),
                        ]),
                      ),
                      if (outcome == 'published')
                        TextField(
                            controller: url,
                            keyboardType: TextInputType.url,
                            decoration: const InputDecoration(
                                labelText: 'Post link (optional)')),
                    ]),
                  ),
                  actions: [
                    TextButton(
                        onPressed: () => Navigator.pop(dialog),
                        child: const Text('Close')),
                    FilledButton(
                        onPressed: () => Navigator.pop(dialog, {
                              'outcome': outcome,
                              if (outcome == 'published' && url.text.trim().isNotEmpty)
                                'url': url.text.trim(),
                            }),
                        child: const Text('Save')),
                  ],
                )));
  }

  Future<void> _openPost(Map<String, dynamic> post) async {
    final actions = liMap(post['actions']);
    final buttons = <(String, String, bool)>[
      if (actions['edit'] == true && _can('update')) ('edit', 'Edit', false),
      if (actions['publish'] == true && _can('create')) ('publish', 'Publish now', false),
      if (actions['schedule'] == true && _can('create')) ('schedule', 'Schedule', false),
      if (actions['retry'] == true && _can('create')) ('retry', 'Retry', false),
      if (actions['verify'] == true && _can('create')) ('verify', 'Resolve', false),
      if (actions['view'] == true) ('view', 'View on LinkedIn', false),
      if (actions['unschedule'] == true && _can('update')) ('unschedule', 'Move to drafts', false),
      if (actions['duplicate'] == true && _can('create')) ('duplicate', 'Duplicate', false),
      if (actions['cancel'] == true && _can('delete')) ('cancel', 'Cancel post', true),
      if (actions['delete'] == true && _can('delete')) ('delete', 'Delete', true),
    ];
    final chosen = await showModalBottomSheet<String>(
        context: context,
        isScrollControlled: true,
        useSafeArea: true,
        backgroundColor: Colors.white,
        builder: (sheet) => ConstrainedBox(
              constraints:
                  BoxConstraints(maxHeight: MediaQuery.sizeOf(sheet).height * .85),
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(20),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Row(children: [
                    LiStatusChip(post['status']),
                    const Spacer(),
                    IconButton(
                        tooltip: 'Close',
                        onPressed: () => Navigator.pop(sheet),
                        icon: const Icon(Icons.close)),
                  ]),
                  if ((post['title'] ?? '').toString().isNotEmpty)
                    Text(post['title'],
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Text(liDestinationLabel(liMap(post['destination'])),
                      style: const TextStyle(color: DhanodeColors.textSecondaryLight)),
                  if (post['scheduled_local'] != null)
                    Text('Scheduled: ${liLocal(post['scheduled_local'], post['timezone'] ?? _timezone)}'),
                  if (post['published_at'] != null)
                    Text('Published: ${liWhen(post['published_at'])}'),
                  if (post['last_error'] != null)
                    Padding(
                        padding: const EdgeInsets.only(top: 8),
                        child: Text(post['last_error'].toString(),
                            style: const TextStyle(color: DhanodeColors.error))),
                  const SizedBox(height: 12),
                  LiPreviewCard(
                      destination: liMap(post['destination']),
                      text: (post['commentary'] ?? '').toString(),
                      media: liList(post['media']),
                      articleUrl: post['article_url']),
                  const SizedBox(height: 16),
                  Wrap(spacing: 8, runSpacing: 8, children: [
                    for (final b in buttons)
                      b.$1 == 'publish'
                          ? FilledButton(
                              style: FilledButton.styleFrom(backgroundColor: linkedInBlue),
                              onPressed: () => Navigator.pop(sheet, b.$1),
                              child: Text(b.$2))
                          : OutlinedButton(
                              style: b.$3
                                  ? OutlinedButton.styleFrom(foregroundColor: DhanodeColors.error)
                                  : null,
                              onPressed: () => Navigator.pop(sheet, b.$1),
                              child: Text(b.$2)),
                  ]),
                ]),
              ),
            ));
    if (chosen == null || !mounted) return;
    if (chosen == 'edit') {
      await _compose(post: post);
    } else {
      await _postAction(post, chosen);
    }
  }

  // ---- Tabs ----------------------------------------------------------------------

  Widget _banner(String text, Color background, {String? button, VoidCallback? onTap}) =>
      Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: background, borderRadius: BorderRadius.circular(10)),
        child: Row(children: [
          Expanded(child: Text(text)),
          if (button != null) TextButton(onPressed: onTap, child: Text(button)),
        ]),
      );

  Widget _stat(String label, dynamic value, {String? note}) => Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
            color: Colors.white,
            border: Border.all(color: DhanodeColors.lightBorder),
            borderRadius: BorderRadius.circular(12)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          const SizedBox(height: 4),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(value == null ? 'Not available' : value.toString(),
                style: TextStyle(
                    fontSize: value == null ? 14 : 22,
                    fontWeight: FontWeight.w800,
                    color: value == null ? DhanodeColors.textSecondaryLight : null)),
          ),
          if (note != null)
            Text(note,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 11, color: DhanodeColors.textMutedLight)),
        ]),
      );

  Widget _grid(List<Widget> children) => LayoutBuilder(
      builder: (context, box) => Wrap(spacing: 10, runSpacing: 10, children: [
            for (final c in children)
              SizedBox(width: box.maxWidth >= 600 ? (box.maxWidth - 20) / 3 : (box.maxWidth - 10) / 2, child: c),
          ]));

  Widget _overviewTab() {
    final s = liMap(_overview['summary']);
    final upcoming = liList(_overview['upcoming']);
    final scheduler = liMap(_overview['scheduler']);
    final connections = liList(_overview['connections']);
    final stuck = (liMap(_overview['queue'])['stuck'] as num?) ?? 0;
    final schedulerOk = (scheduler['state'] ?? (scheduler['healthy'] == true ? 'running' : 'not_running')) == 'running';
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        if (_overview['configured'] != true)
          _banner('Setup required. ${_overview['setup_message'] ?? ''}', DhanodeColors.warningLight)
        else if (connections.isEmpty)
          _banner(
              _can('manage')
                  ? 'Connect a LinkedIn profile to start publishing.'
                  : 'Connect a LinkedIn profile to start publishing. Ask a business admin to connect LinkedIn.',
              DhanodeColors.warningLight,
              button: _can('manage') ? 'Connect' : null,
              onTap: _busy ? null : _connect),
        // Same warnings as the website: posts stuck in the queue, access that ends soon or has ended,
        // and a scheduler that does not run.
        if (stuck > 0)
          _banner(
              '$stuck post(s) have been waiting to publish for more than 5 minutes. They will go out as soon as our system catches up. If this message stays, please contact support.',
              DhanodeColors.errorLight),
        for (final c in connections)
          if (const {'expiring', 'expired', 'reconnect_required'}.contains(c['token_state']))
            _banner(
                '${c['name'] ?? 'LinkedIn'}: ${c['token_state'] == 'expiring' ? 'LinkedIn access ends in ${c['expires_in_days']} day(s).' : 'LinkedIn access has ended.'} Reconnect to keep scheduled posts going.',
                c['token_state'] == 'expiring' ? DhanodeColors.warningLight : DhanodeColors.errorLight,
                button: c['connected_by_me'] == true && _can('manage') ? 'Reconnect' : null,
                onTap: _busy ? null : _connect),
        if (!schedulerOk && _overview['configured'] == true)
          _banner(
              'Scheduled posts, recurring queues and videos are not being sent. ${liSchedulerText(scheduler, _timezone)} Publish now still works for text, link, photo and document posts.',
              DhanodeColors.errorLight),
        if (_settings['automation_paused'] == true)
          _banner('Automation is paused. Scheduled posts wait until you resume.', DhanodeColors.warningLight,
              button: _can('manage') ? 'Resume' : null,
              onTap: () => _action(() async {
                    _notice((await _repo.post(_business, '/automation/resume')).message ?? 'Resumed.');
                    await _load();
                  })),
        if (((s['verification_required'] as num?) ?? 0) > 0)
          _banner('${s['verification_required']} post(s) may already be on LinkedIn. Check them before trying again.',
              DhanodeColors.warningLight, button: 'Check', onTap: () {
            setState(() => _filter = 'failed,verification_required,missed');
            DefaultTabController.of(context).animateTo(2);
            _loadPosts(reset: true);
          }),
        _grid([
          _stat('Connected accounts', s['connected_accounts'] ?? 0),
          _stat('Published', s['published'] ?? 0),
          _stat('Scheduled', s['scheduled'] ?? 0),
          _stat('Drafts', s['drafts'] ?? 0),
          _stat('Failed', s['failed'] ?? 0),
          _stat('Next 7 days', s['upcoming_7_days'] ?? 0),
          _stat('Success rate', s['success_rate'] == null ? null : '${s['success_rate']}%', note: 'Dhanode publishing'),
          _stat('Impressions', s['impressions'], note: 'From LinkedIn'),
          _stat('Engagement', s['engagement'], note: 'From LinkedIn'),
        ]),
        const SizedBox(height: 18),
        Row(children: [
          const Expanded(child: Text('Coming up', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
          if (_can('manage') && _settings['automation_paused'] != true)
            TextButton(
                onPressed: () async {
                  if (!await liConfirm(context, 'Pause automation?',
                      'Scheduled and recurring posts wait until you resume. Posts more than a day late are not sent without a fresh look.',
                      confirm: 'Pause')) {
                    return;
                  }
                  await _action(() async {
                    _notice((await _repo.post(_business, '/automation/pause')).message ?? 'Paused.');
                    await _load();
                  });
                },
                child: const Text('Pause automation')),
        ]),
        if (upcoming.isEmpty)
          const Padding(padding: EdgeInsets.symmetric(vertical: 12), child: Text('Nothing scheduled yet.'))
        else
          for (final p in upcoming) _postTile(p),
        const SizedBox(height: 12),
        Text(liSchedulerText(scheduler, _timezone),
            style: TextStyle(
                fontSize: 12,
                color: scheduler['healthy'] == true && scheduler['state'] != 'failing'
                    ? DhanodeColors.textSecondaryLight
                    : DhanodeColors.error)),
      ]),
    );
  }

  Widget _accountsTab() {
    final connections = liList(_overview['connections']);
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        const Text('Each person connects their own LinkedIn profile. Company pages appear when LinkedIn has approved page access for this app and you are an admin of the page.'),
        const SizedBox(height: 12),
        FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: linkedInBlue),
            onPressed: _busy || _overview['configured'] != true || !_can('manage') ? null : _connect,
            icon: const Icon(Icons.link),
            label: const Text('Connect LinkedIn')),
        if (_overview['configured'] != true)
          const Padding(
              padding: EdgeInsets.only(top: 6),
              child: Text('Setup required: LinkedIn is not set up on this server yet.',
                  style: TextStyle(color: DhanodeColors.textSecondaryLight))),
        if (_overview['configured'] == true && !_can('manage'))
          const Padding(
              padding: EdgeInsets.only(top: 6),
              child: Text('Permission required: ask an owner or admin to connect LinkedIn.',
                  style: TextStyle(color: DhanodeColors.textSecondaryLight))),
        const SizedBox(height: 16),
        if (connections.isEmpty)
          const Text('No LinkedIn account connected yet.')
        else
          for (final c in connections)
            Card(
              margin: const EdgeInsets.only(bottom: 12),
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Row(children: [
                    CircleAvatar(
                        backgroundColor: linkedInBlue.withValues(alpha: .12),
                        // The LinkedIn profile picture, as on the website; the initial shows until it loads or if it fails.
                        foregroundImage: (c['picture_url'] ?? '').toString().startsWith('https://')
                            ? NetworkImage(c['picture_url'].toString())
                            : null,
                        onForegroundImageError: (c['picture_url'] ?? '').toString().startsWith('https://')
                            ? (_, __) {}
                            : null,
                        child: Text((c['name'] ?? '?').toString().characters.first,
                            style: const TextStyle(color: linkedInBlue, fontWeight: FontWeight.w800))),
                    const SizedBox(width: 10),
                    Expanded(
                        child: Text((c['name'] ?? 'LinkedIn member').toString(),
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.w800))),
                    _tokenChip(c),
                  ]),
                  const SizedBox(height: 8),
                  Text('Access ends: ${liWhen(c['expires_at'])}'
                      '${c['auto_refresh'] == true ? '' : ' · reconnect before it ends'}'),
                  Text('Allowed: ${liList(c['destinations']).isEmpty ? (c['scopes'] as List? ?? []).join(', ') : liList(c['destinations']).map(liDestinationLabel).join(', ')}',
                      style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
                  Text(
                      [
                        if (c['connected_by'] != null || c['connected_by_me'] == true)
                          'Connected by ${c['connected_by_me'] == true ? 'you' : c['connected_by']}'
                              '${c['connected_at'] != null ? ' · ${liWhen(c['connected_at'])}' : ''}',
                        if (c['last_checked_at'] != null) 'Last checked ${liWhen(c['last_checked_at'])}',
                      ].join(' · '),
                      style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
                  if (c['last_error'] != null)
                    Text(c['last_error'].toString(), style: const TextStyle(color: DhanodeColors.error)),
                  if (c['connected_by_me'] != true && c['token_state'] != 'valid')
                    Text('Only ${c['connected_by'] ?? 'the person who connected it'} can reconnect this LinkedIn account.',
                        style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
                  const SizedBox(height: 8),
                  if (_can('manage'))
                    Wrap(spacing: 8, children: [
                      OutlinedButton(onPressed: _busy ? null : () => _check(c), child: const Text('Check')),
                      // Same as the website: LinkedIn signs in a person, so only they can renew their own access.
                      if (c['connected_by_me'] == true)
                        OutlinedButton(
                            onPressed: _busy || _overview['configured'] != true ? null : _connect,
                            child: const Text('Reconnect')),
                      OutlinedButton(
                          style: OutlinedButton.styleFrom(foregroundColor: DhanodeColors.error),
                          onPressed: _busy ? null : () => _disconnect(c),
                          child: const Text('Disconnect')),
                    ]),
                ]),
              ),
            ),
      ]),
    );
  }

  Widget _tokenChip(Map<String, dynamic> c) {
    final state = c['token_state'];
    final (label, color) = switch (state) {
      'valid' => ('Connected', DhanodeColors.success),
      'expiring' => ('Ends in ${c['expires_in_days']} days', DhanodeColors.warning),
      'expired' => ('Expired', DhanodeColors.error),
      'reconnect_required' => ('Reconnect needed', DhanodeColors.error),
      _ => (state?.toString() ?? '—', DhanodeColors.textSecondaryLight),
    };
    return Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(20)),
        child: Text(label, style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w700)));
  }

  Widget _postTile(Map<String, dynamic> p) {
    final when = p['published_at'] != null
        ? 'Published ${liWhen(p['published_at'])}'
        : p['scheduled_local'] != null
            ? liLocal(p['scheduled_local'], p['timezone'] ?? _timezone)
            : 'Updated ${liWhen(p['updated_at'])}';
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () => _openPost(p),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              LiStatusChip(p['status']),
              const SizedBox(width: 8),
              Expanded(
                  child: Text((p['title'] ?? '').toString(),
                      overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700))),
            ]),
            const SizedBox(height: 6),
            Text((p['commentary'] ?? '').toString(), maxLines: 3, overflow: TextOverflow.ellipsis),
            const SizedBox(height: 6),
            Text('${liDestinationLabel(liMap(p['destination']))} · $when',
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
            if (p['last_error'] != null)
              Text(p['last_error'].toString(),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12, color: DhanodeColors.error)),
          ]),
        ),
      ),
    );
  }

  Widget _postsTab() => Column(children: [
        SizedBox(
          height: 52,
          child: ListView(key: const Key('linkedin-post-filters'), scrollDirection: Axis.horizontal, padding: const EdgeInsets.fromLTRB(12, 8, 12, 4), children: [
            for (final f in _filters)
              Padding(
                padding: const EdgeInsets.only(right: 8),
                child: ChoiceChip(
                    label: Text(f.$2),
                    selected: _filter == f.$1,
                    onSelected: (_) {
                      setState(() => _filter = f.$1);
                      _loadPosts(reset: true);
                    }),
              ),
          ]),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => _loadPosts(reset: true),
            child: ListView(padding: const EdgeInsets.all(12), children: [
              if (_postsError != null)
                _banner(_postsError!, DhanodeColors.errorLight, button: 'Try again', onTap: () => _loadPosts(reset: true))
              else if (_posts.isEmpty && !_postsLoading)
                const Padding(padding: EdgeInsets.all(24), child: Center(child: Text('No posts here yet.'))),
              for (final p in _posts) _postTile(p),
              if (_postsLoading) const Padding(padding: EdgeInsets.all(16), child: Center(child: CircularProgressIndicator())),
              if (!_postsLoading && _page < _lastPage)
                OutlinedButton(onPressed: () => _loadPosts(), child: const Text('Load more')),
            ]),
          ),
        ),
      ]);

  Widget _calendarTab() {
    final posts = liList(_calendar?['posts']);
    final slots = liList(_calendar?['slots']);
    final days = <String, List<Widget>>{};
    for (final p in posts) {
      days.putIfAbsent(p['calendar_date'] ?? '', () => []).add(ListTile(
            dense: true,
            contentPadding: EdgeInsets.zero,
            leading: Text(p['calendar_time'] ?? '', style: const TextStyle(fontWeight: FontWeight.w700)),
            title: Text((p['title'] ?? p['commentary'] ?? '').toString(), maxLines: 1, overflow: TextOverflow.ellipsis),
            trailing: LiStatusChip(p['status']),
            onTap: () => _openPost(p),
          ));
    }
    for (final s in slots) {
      final local = (s['local'] ?? '').toString();
      if (local.length < 16) continue;
      days.putIfAbsent(local.substring(0, 10), () => []).add(ListTile(
            dense: true,
            contentPadding: EdgeInsets.zero,
            leading: Text(local.substring(11, 16), style: const TextStyle(color: DhanodeColors.textSecondaryLight)),
            title: Text('Open slot: ${s['name']}', maxLines: 1, overflow: TextOverflow.ellipsis),
            subtitle: const Text('Posts the next approved post in this queue'),
          ));
    }
    final keys = days.keys.where((k) => k.isNotEmpty).toList()..sort();
    return RefreshIndicator(
      onRefresh: _loadCalendar,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        Row(children: [
          IconButton(
              tooltip: 'Previous month',
              onPressed: () {
                setState(() => _month = DateTime(_month.year, _month.month - 1));
                _loadCalendar();
              },
              icon: const Icon(Icons.chevron_left)),
          Expanded(
              child: Text(DateFormat('MMMM yyyy').format(_month),
                  textAlign: TextAlign.center, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
          IconButton(
              tooltip: 'Next month',
              onPressed: () {
                setState(() => _month = DateTime(_month.year, _month.month + 1));
                _loadCalendar();
              },
              icon: const Icon(Icons.chevron_right)),
        ]),
        Text('Times are in ${_calendar?['timezone'] ?? _timezone}.',
            textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
        const SizedBox(height: 12),
        if (_calendarError != null)
          _banner(_calendarError!, DhanodeColors.errorLight, button: 'Try again', onTap: _loadCalendar)
        else if (keys.isEmpty)
          const Padding(padding: EdgeInsets.all(24), child: Center(child: Text('Nothing planned this month.'))),
        for (final k in keys) ...[
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(DateFormat('EEE, d MMM').format(DateTime.parse(k)),
                style: const TextStyle(fontWeight: FontWeight.w800)),
          ),
          ...days[k]!,
          const Divider(),
        ],
      ]),
    );
  }

  Future<void> _generate() => _action(() async {
        if (_topic.text.trim().isEmpty) throw Exception('Describe what the post should be about.');
        final plan = _aiMode.startsWith('plan');
        final r = await _repo.post(_business, '/ai/generate', {
          'mode': plan ? 'plan' : _aiMode,
          if (plan) 'days': int.parse(_aiMode.substring(4)),
          if (_aiMode == 'variations') 'count': 3,
          'topic': _topic.text.trim(),
          'template': _template,
          'tone': _tone,
          'language': _aiLanguage,
          'length': _length,
        });
        if (!mounted) return;
        setState(() {
          _aiResults = plan ? [] : liList(r.data['posts']);
          _aiMessage = r.message;
        });
        if (plan) {
          setState(() => _filter = 'draft');
          await _loadPosts(reset: true);
        }
      });

  Widget _dropdown(String label, String value, Map<String, String> items, ValueChanged<String> changed) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: DropdownButtonFormField<String>(
            initialValue: items.containsKey(value) ? value : items.keys.first,
            isExpanded: true,
            decoration: InputDecoration(labelText: label),
            items: items.entries.map((e) => DropdownMenuItem(value: e.key, child: Text(e.value))).toList(),
            onChanged: (v) => setState(() => changed(v ?? value))),
      );

  Widget _aiTab() {
    final templates = liMap(_overview['templates']).map((k, v) => MapEntry(k, v.toString()));
    final tones = {for (final t in (_overview['tones'] as List? ?? const ['professional'])) t.toString(): _titleCase(t.toString())};
    return ListView(padding: const EdgeInsets.all(16), children: [
      const Text('The AI writer drafts posts from your business details and brand voice. It does not invent customers, numbers or awards; '
          'fill in any [placeholders] yourself. Nothing is posted without your approval.'),
      const SizedBox(height: 14),
      _dropdown('What to write', _aiMode, const {
        'post': 'One post',
        'variations': 'Three variations',
        'plan7': '7-day plan (saved as drafts)',
        'plan15': '15-day plan (saved as drafts)',
        'plan30': '30-day plan (saved as drafts)',
      }, (v) => _aiMode = v),
      if (templates.isNotEmpty) _dropdown('Template', _template, templates, (v) => _template = v),
      _dropdown('Tone', _tone, tones, (v) => _tone = v),
      _dropdown('Language', _aiLanguage, const {'English': 'English', 'Hindi': 'Hindi', 'Hinglish': 'Hinglish'}, (v) => _aiLanguage = v),
      _dropdown('Length', _length, const {'short': 'Short', 'long': 'Long'}, (v) => _length = v),
      TextField(
          controller: _topic,
          minLines: 2,
          maxLines: 5,
          maxLength: 1000,
          onTapOutside: (_) => FocusManager.instance.primaryFocus?.unfocus(),
          decoration: const InputDecoration(labelText: 'Topic or key points')),
      FilledButton.icon(
          onPressed: _busy || !_can('create') ? null : _generate,
          icon: const Icon(Icons.auto_awesome),
          label: Text(_aiResults.isEmpty ? 'Generate' : 'Generate again')),
      if (_aiMessage != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(_aiMessage!)),
      for (final p in _aiResults)
        Card(
          margin: const EdgeInsets.only(top: 12),
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              if ((p['title'] ?? '').toString().isNotEmpty)
                Text(p['title'], style: const TextStyle(fontWeight: FontWeight.w800)),
              const SizedBox(height: 6),
              LiPreviewText((p['commentary'] ?? '').toString(), full: true),
              const SizedBox(height: 8),
              FilledButton.tonal(
                  onPressed: () => _compose(text: (p['commentary'] ?? '').toString(), title: p['title']?.toString()),
                  child: const Text('Edit and use')),
            ]),
          ),
        ),
    ]);
  }

  static String _titleCase(String s) => s.isEmpty ? s : s[0].toUpperCase() + s.substring(1);

  Widget _analyticsTab() {
    final a = _analytics;
    final local = liMap(a?['local']);
    final li = liMap(a?['linkedin']);
    final availability = liMap(li['availability']);
    final totals = li['totals'] == null ? null : liMap(li['totals']);
    final best = liList(li['best_posts']);
    return RefreshIndicator(
      onRefresh: _loadAnalytics,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        Wrap(spacing: 8, children: [
          for (final p in const [('today', 'Today'), ('7d', '7 days'), ('30d', '30 days'), ('90d', '90 days')])
            ChoiceChip(
                label: Text(p.$2),
                selected: _period == p.$1,
                onSelected: (_) {
                  setState(() => _period = p.$1);
                  _loadAnalytics();
                }),
        ]),
        const SizedBox(height: 12),
        if (_analyticsError != null)
          _banner(_analyticsError!, DhanodeColors.errorLight, button: 'Try again', onTap: _loadAnalytics)
        else if (a == null)
          const Center(child: CircularProgressIndicator())
        else ...[
          const Text('Dhanode publishing (counted by Dhanode)', style: TextStyle(fontWeight: FontWeight.w800)),
          const SizedBox(height: 8),
          _grid([
            _stat('Published', local['published']),
            _stat('Failed', local['failed']),
            _stat('Check on LinkedIn', local['verification_required']),
            _stat('Success rate', local['success_rate'] == null ? null : '${local['success_rate']}%'),
          ]),
          const SizedBox(height: 18),
          const Text('From LinkedIn (numbers LinkedIn reports)', style: TextStyle(fontWeight: FontWeight.w800)),
          if (availability['last_synced_at'] != null)
            Text('Last updated ${liWhen(availability['last_synced_at'])}',
                style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          const SizedBox(height: 8),
          if (availability['available'] != true)
            _banner('LinkedIn numbers are not available. ${availability['reason'] ?? 'LinkedIn analytics needs LinkedIn approval.'}',
                DhanodeColors.lightDivider)
          else ...[
            _grid([
              for (final m in const [('impressions', 'Impressions'), ('members_reached', 'Members reached'), ('reactions', 'Reactions'), ('comments', 'Comments'), ('reshares', 'Reposts'), ('clicks', 'Clicks')])
                _stat(m.$2, totals?[m.$1]),
              _stat('Engagement rate', totals?['engagement_rate'] == null ? null : '${totals!['engagement_rate']}%'),
            ]),
            if (li['best_hour'] != null)
              Padding(
                  padding: const EdgeInsets.only(top: 12),
                  child: Text('Best time to post (from your own posts): ${liMap(li['best_hour'])['label']} ($_timezone)')),
            if (best.isNotEmpty) ...[
              const SizedBox(height: 12),
              const Text('Best posts', style: TextStyle(fontWeight: FontWeight.w800)),
              for (final p in best)
                ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text((p['title'] ?? '').toString(), maxLines: 1, overflow: TextOverflow.ellipsis),
                    subtitle: Text('Engagement ${p['engagement']} · Impressions ${p['impressions'] ?? 'not available'}')),
            ],
            if (_can('manage'))
              OutlinedButton(
                  onPressed: _busy
                      ? null
                      : () => _action(() async {
                            _notice((await _repo.post(_business, '/analytics/sync')).message ?? 'Updating.');
                          }),
                  child: const Text('Update LinkedIn numbers')),
          ],
        ],
      ]),
    );
  }

  @override
  Widget build(BuildContext context) => DefaultTabController(
        length: 6,
        child: Scaffold(
          backgroundColor: DhanodeColors.lightBackground,
          appBar: DhanodeAuthenticatedHeader(title: 'LinkedIn', showScopeFilters: false, onScopeChanged: _load),
          floatingActionButton: _loading || _error != null || !_can('create')
              ? null
              : FloatingActionButton.extended(
                  backgroundColor: linkedInBlue,
                  foregroundColor: Colors.white,
                  onPressed: _busy ? null : () => _compose(),
                  icon: const Icon(Icons.edit_outlined),
                  label: const Text('Create post')),
          body: SafeArea(
            top: false,
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(
                        child: Padding(
                            padding: const EdgeInsets.all(24),
                            child: Column(mainAxisSize: MainAxisSize.min, children: [
                              Text(_error!, textAlign: TextAlign.center),
                              TextButton(onPressed: _load, child: const Text('Try again')),
                            ])))
                    : Column(children: [
                        const Material(
                            color: Colors.white,
                            child: TabBar(isScrollable: true, tabAlignment: TabAlignment.start, tabs: [
                              Tab(text: 'Overview'),
                              Tab(text: 'Accounts'),
                              Tab(text: 'Posts'),
                              Tab(text: 'Calendar'),
                              Tab(text: 'AI Writer'),
                              Tab(text: 'Analytics'),
                            ])),
                        if (_busy) const LinearProgressIndicator(),
                        Expanded(
                            child: TabBarView(children: [
                          _overviewTab(),
                          _accountsTab(),
                          _postsTab(),
                          _calendarTab(),
                          _aiTab(),
                          _analyticsTab(),
                        ])),
                      ]),
          ),
        ),
      );
}
