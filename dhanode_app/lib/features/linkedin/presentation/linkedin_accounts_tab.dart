import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../../core/theme/app_colors.dart';
import 'linkedin_shared.dart';

// Darker tones of the status colours, so text on their light tints stays readable.
const _okInk = Color(0xFF047857);
const _warnInk = Color(0xFFB45309);
const _badInk = Color(0xFFB91C1C);
const _neutralTint = Color(0xFFF1F5F9);
const _linkedInTint = Color(0xFFEAF3FC);

/// How long a LinkedIn sign-in lasts without refresh tokens (days). Only used to draw the access bar.
const _accessDays = 60;

const _scopeNames = {
  'openid': 'Sign in with LinkedIn',
  'profile': 'Name and photo',
  'email': 'Email address',
  'w_member_social': 'Post on your profile',
  'w_organization_social': 'Post on company pages',
  'r_organization_social': 'Read company page posts',
  'rw_organization_admin': 'Company page admin and statistics',
  'r_member_postAnalytics': 'Post statistics',
};

/// What a LinkedIn permission lets Dhanode do, in words.
String liScopeLabel(String scope) => _scopeNames[scope] ?? _humanize(scope);

/// A company page role from LinkedIn, in words.
String liRoleLabel(String? role) => switch (role) {
      'ADMINISTRATOR' => 'Admin',
      'CONTENT_ADMINISTRATOR' || 'CONTENT_ADMIN' => 'Content admin',
      'DIRECT_SPONSORED_CONTENT_POSTER' => 'Sponsored content poster',
      null || '' => 'Admin',
      final String other => _humanize(other),
    };

String _humanize(String value) {
  final words = value.replaceAll('_', ' ').trim().toLowerCase();
  return words.isEmpty ? value : words[0].toUpperCase() + words.substring(1);
}

String liAccountName(Map<String, dynamic> c) {
  final name = (c['name'] ?? '').toString().trim();
  return name.isEmpty ? 'LinkedIn member' : name;
}

/// A server time as a date in the phone's own time, e.g. "10 Feb 2027".
String? liDate(dynamic iso) {
  final parsed = DateTime.tryParse((iso ?? '').toString());
  return parsed == null ? null : DateFormat('d MMM yyyy').format(parsed.toLocal());
}

/// How long ago a server time was, e.g. "5 min ago".
String liAgo(dynamic iso, {DateTime? now}) {
  final parsed = DateTime.tryParse((iso ?? '').toString());
  if (parsed == null) return '—';
  final gone = (now ?? DateTime.now()).difference(parsed);
  if (gone.inMinutes < 1) return 'just now';
  if (gone.inMinutes < 60) return '${gone.inMinutes} min ago';
  if (gone.inHours < 24) return '${gone.inHours} h ago';
  if (gone.inDays == 1) return 'yesterday';
  if (gone.inDays < 7) return '${gone.inDays} days ago';
  return DateFormat('d MMM yyyy').format(parsed.toLocal());
}

String _days(int n) => n == 1 ? '1 day' : '$n days';

String _when(int? days) => days == null
    ? 'soon'
    : days <= 0
        ? 'today'
        : days == 1
            ? 'tomorrow'
            : 'in $days days';

String _endsIn(int? days) => 'Ends ${_when(days)}';

/// The state of one LinkedIn sign-in, as a short label with its icon and colours.
({String label, IconData icon, Color ink, Color tint}) liAccountStatus(
        Map<String, dynamic> c) =>
    switch (c['token_state']) {
      'valid' => (
          label: 'Connected',
          icon: Icons.check_circle,
          ink: _okInk,
          tint: DhanodeColors.successLight
        ),
      'expiring' => (
          label: _endsIn((c['expires_in_days'] as num?)?.toInt()),
          icon: Icons.schedule,
          ink: _warnInk,
          tint: DhanodeColors.warningLight
        ),
      'expired' => (
          label: 'Expired',
          icon: Icons.error_outline,
          ink: _badInk,
          tint: DhanodeColors.errorLight
        ),
      'reconnect_required' => (
          label: 'Reconnect needed',
          icon: Icons.link_off,
          ink: _badInk,
          tint: DhanodeColors.errorLight
        ),
      final other => (
          label: _humanize((other ?? 'unknown').toString()),
          icon: Icons.help_outline,
          ink: DhanodeColors.textSecondaryLight,
          tint: _neutralTint
        ),
    };

/// What is wrong with a sign-in and whether reconnecting fixes it, or null when nothing is.
({String title, String text, bool severe, bool reconnect})? liAccountProblem(
    Map<String, dynamic> c) {
  final error = (c['last_error'] ?? '').toString().trim();
  final days = (c['expires_in_days'] as num?)?.toInt();
  switch (c['token_state']) {
    case 'expired':
      return (
        title: 'LinkedIn access has ended',
        text: 'Scheduled posts for this account cannot go out until it is reconnected.',
        severe: true,
        reconnect: true
      );
    case 'reconnect_required':
      return (
        title: 'LinkedIn asks to sign in again',
        text: error.isNotEmpty ? error : 'Scheduled posts for this account wait until it is reconnected.',
        severe: true,
        reconnect: true
      );
    case 'expiring':
      if (c['auto_refresh'] != true) {
        return (
          title: 'Access ends ${_when(days)}',
          text: 'Reconnect now so scheduled posts keep going out.',
          severe: false,
          reconnect: true
        );
      }
  }
  if (error.isNotEmpty) {
    return (title: 'The last check found a problem', text: error, severe: false, reconnect: false);
  }
  return null;
}

/// The LinkedIn "in" mark, drawn rather than loaded so it works offline.
class LiBrandMark extends StatelessWidget {
  final double size;
  const LiBrandMark({super.key, this.size = 40});

  @override
  Widget build(BuildContext context) => ExcludeSemantics(
        child: Container(
          width: size,
          height: size,
          alignment: Alignment.center,
          decoration: BoxDecoration(
              color: linkedInBlue, borderRadius: BorderRadius.circular(size * .22)),
          child: Text('in',
              style: TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w900,
                  fontSize: size * .5,
                  height: 1,
                  letterSpacing: -.5)),
        ),
      );
}

/// A profile photo or page logo (https only), or the first letter of the name.
class LiAvatar extends StatelessWidget {
  final String? url;
  final String name;
  final double size;
  final bool square;
  final bool badge;
  const LiAvatar(
      {super.key,
      this.url,
      required this.name,
      this.size = 40,
      this.square = false,
      this.badge = false});

  @override
  Widget build(BuildContext context) {
    final safe = url != null && url!.startsWith('https://');
    final trimmed = name.trim();
    final letter = trimmed.isEmpty ? '?' : trimmed.characters.first.toUpperCase();
    final fallback = Container(
      alignment: Alignment.center,
      color: linkedInBlue.withValues(alpha: .1),
      child: Text(letter,
          style: TextStyle(
              color: linkedInBlue, fontWeight: FontWeight.w800, fontSize: size * .4)),
    );
    final picture = ClipRRect(
      borderRadius: BorderRadius.circular(square ? size * .22 : size / 2),
      child: SizedBox(
        width: size,
        height: size,
        child: safe
            ? Image.network(url!,
                fit: BoxFit.cover,
                errorBuilder: (context, error, stack) => fallback)
            : fallback,
      ),
    );
    if (!badge) return ExcludeSemantics(child: picture);
    final mark = size * .4;
    return ExcludeSemantics(
      child: SizedBox(
        width: size + 4,
        height: size + 4,
        child: Stack(children: [
          picture,
          Positioned(
            right: 0,
            bottom: 0,
            child: Container(
              padding: const EdgeInsets.all(2),
              decoration: BoxDecoration(
                  color: Colors.white, borderRadius: BorderRadius.circular(mark * .3)),
              child: LiBrandMark(size: mark),
            ),
          ),
        ]),
      ),
    );
  }
}

class LiAccountStatusPill extends StatelessWidget {
  final Map<String, dynamic> account;
  const LiAccountStatusPill(this.account, {super.key});

  @override
  Widget build(BuildContext context) {
    final s = liAccountStatus(account);
    return Container(
      padding: const EdgeInsets.fromLTRB(7, 4, 9, 4),
      decoration:
          BoxDecoration(color: s.tint, borderRadius: BorderRadius.circular(20)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        Icon(s.icon, size: 14, color: s.ink),
        const SizedBox(width: 4),
        Text(s.label,
            style: TextStyle(color: s.ink, fontSize: 12, fontWeight: FontWeight.w800)),
      ]),
    );
  }
}

/// The Accounts tab: who is connected, where each sign-in can post, when it ends and what to do next.
/// The screen owns the actions; this widget only draws and asks.
class LinkedInAccountsTab extends StatelessWidget {
  final Map<String, dynamic> overview;
  final bool busy;
  final bool awaitingSignIn;
  final String? checkingId;
  final Future<void> Function() onRefresh;
  final VoidCallback onConnect;
  final VoidCallback onSignInDone;
  final VoidCallback onSignInCancel;
  final ValueChanged<Map<String, dynamic>> onCheck;
  final ValueChanged<Map<String, dynamic>> onDisconnect;

  const LinkedInAccountsTab({
    super.key,
    required this.overview,
    required this.busy,
    required this.awaitingSignIn,
    required this.onRefresh,
    required this.onConnect,
    required this.onSignInDone,
    required this.onSignInCancel,
    required this.onCheck,
    required this.onDisconnect,
    this.checkingId,
  });

  bool get _configured => overview['configured'] == true;
  bool get _canManage => liMap(overview['permissions'])['manage'] == true;
  List<Map<String, dynamic>> get _accounts => liList(overview['connections']);
  int? get _limit => (liMap(overview['plan'])['accounts'] as num?)?.toInt();
  int get _used =>
      (liMap(overview['usage'])['accounts'] as num?)?.toInt() ?? _accounts.length;

  /// Why another account cannot be connected now, or null when it can.
  String? get _connectBlocker {
    if (!_configured) {
      final message = (overview['setup_message'] ?? '').toString().trim();
      return message.isNotEmpty ? message : 'LinkedIn is not set up on this server yet.';
    }
    if (!_canManage) {
      return 'Only owners and admins can connect LinkedIn. Ask one of them to connect it.';
    }
    final limit = _limit;
    if (limit != null && _used >= limit) {
      return limit == 0
          ? 'LinkedIn accounts are not part of your plan.'
          : 'Your plan allows ${limit == 1 ? '1 LinkedIn account' : '$limit LinkedIn accounts'}. Disconnect one to connect another.';
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final accounts = _accounts;
    final blocker = _connectBlocker;
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: ListView(
        key: const Key('linkedin-accounts'),
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
        children: [
          if (awaitingSignIn) ...[
            _SignInWaiting(onDone: onSignInDone, onCancel: onSignInCancel),
            const SizedBox(height: 16),
          ],
          if (accounts.isEmpty)
            _ConnectHero(
                blocker: blocker,
                setupNeeded: !_configured,
                busy: busy,
                onConnect: onConnect)
          else ...[
            _AccountsHeader(
                count: accounts.length,
                used: _used,
                limit: _limit,
                blocker: blocker,
                busy: busy,
                onConnect: onConnect),
            const SizedBox(height: 14),
            for (final c in accounts)
              Padding(
                padding: const EdgeInsets.only(bottom: 14),
                child: LinkedInAccountCard(
                  key: ValueKey('li-account-${c['id']}'),
                  account: c,
                  canManage: _canManage,
                  canConnect: _configured,
                  busy: busy,
                  checking: checkingId != null && checkingId == c['id']?.toString(),
                  onCheck: () => onCheck(c),
                  onReconnect: onConnect,
                  onDisconnect: () => onDisconnect(c),
                ),
              ),
          ],
          const SizedBox(height: 6),
          _GoodToKnow(overview: overview),
        ],
      ),
    );
  }
}

/// Shown after LinkedIn sign-in opened in the browser, until the person comes back.
class _SignInWaiting extends StatelessWidget {
  final VoidCallback onDone;
  final VoidCallback onCancel;
  const _SignInWaiting({required this.onDone, required this.onCancel});

  @override
  Widget build(BuildContext context) => Semantics(
        container: true,
        liveRegion: true,
        child: Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
              color: _linkedInTint,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: linkedInBlue.withValues(alpha: .25))),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Row(children: [
              Icon(Icons.open_in_browser, color: linkedInBlue),
              SizedBox(width: 10),
              Expanded(
                  child: Text('Finish signing in on LinkedIn',
                      style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: DhanodeColors.textPrimaryLight))),
            ]),
            const SizedBox(height: 6),
            const Text(
                'LinkedIn opened in your browser. Allow Dhanode there, then come back: this page updates by itself.',
                style: TextStyle(
                    fontSize: 13, height: 1.4, color: DhanodeColors.textSecondaryLight)),
            const SizedBox(height: 12),
            Wrap(spacing: 8, runSpacing: 8, children: [
              FilledButton(
                  style: FilledButton.styleFrom(backgroundColor: linkedInBlue),
                  onPressed: onDone,
                  child: const Text("I've signed in")),
              TextButton(onPressed: onCancel, child: const Text('Cancel')),
            ]),
          ]),
        ),
      );
}

/// No account yet: what connecting does, how it works, and the one button to start.
class _ConnectHero extends StatelessWidget {
  final String? blocker;
  final bool setupNeeded;
  final bool busy;
  final VoidCallback onConnect;
  const _ConnectHero(
      {required this.blocker,
      required this.setupNeeded,
      required this.busy,
      required this.onConnect});

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.fromLTRB(20, 26, 20, 20),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: DhanodeColors.lightBorder),
          gradient: const LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              stops: [0, .5],
              colors: [_linkedInTint, Colors.white]),
        ),
        child: Column(children: [
          const LiBrandMark(size: 56),
          const SizedBox(height: 14),
          const Text('Connect your LinkedIn',
              textAlign: TextAlign.center,
              style: TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w800,
                  color: DhanodeColors.textPrimaryLight)),
          const SizedBox(height: 6),
          const Text(
              'Write, schedule and publish LinkedIn posts from Dhanode, on your profile and on company pages you manage.',
              textAlign: TextAlign.center,
              style: TextStyle(
                  fontSize: 13.5, height: 1.45, color: DhanodeColors.textSecondaryLight)),
          const SizedBox(height: 22),
          const _Step(1, 'Sign in on LinkedIn', "LinkedIn opens in your phone's browser."),
          const _Step(2, 'Allow Dhanode to post', 'LinkedIn shows exactly what Dhanode may do.'),
          const _Step(3, 'Come back to Dhanode', 'This page updates by itself.', last: true),
          const SizedBox(height: 20),
          if (blocker != null) ...[
            _Callout(
                icon: setupNeeded ? Icons.construction_outlined : Icons.lock_outline,
                title: setupNeeded ? 'Setup required' : 'You cannot connect LinkedIn yet',
                text: blocker!,
                ink: _warnInk,
                tint: DhanodeColors.warningLight),
            const SizedBox(height: 14),
          ],
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
                style: FilledButton.styleFrom(
                    backgroundColor: linkedInBlue,
                    minimumSize: const Size.fromHeight(50),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))),
                onPressed: blocker != null || busy ? null : onConnect,
                icon: const Icon(Icons.login, size: 20),
                label: const Text('Connect LinkedIn',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800))),
          ),
          const SizedBox(height: 12),
          const Row(mainAxisAlignment: MainAxisAlignment.center, children: [
            Icon(Icons.lock_outline, size: 14, color: DhanodeColors.textMutedLight),
            SizedBox(width: 6),
            Flexible(
                child: Text('Dhanode never sees your LinkedIn password.',
                    style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight))),
          ]),
        ]),
      );
}

class _Step extends StatelessWidget {
  final int number;
  final String title;
  final String text;
  final bool last;
  const _Step(this.number, this.title, this.text, {this.last = false});

  @override
  Widget build(BuildContext context) => Padding(
        padding: EdgeInsets.only(bottom: last ? 0 : 14),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Container(
            width: 28,
            height: 28,
            alignment: Alignment.center,
            decoration: BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
                border: Border.all(color: linkedInBlue.withValues(alpha: .35), width: 1.5)),
            child: Text('$number',
                style: const TextStyle(
                    color: linkedInBlue, fontWeight: FontWeight.w800, fontSize: 13)),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const SizedBox(height: 2),
              Text(title,
                  style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w800,
                      color: DhanodeColors.textPrimaryLight)),
              const SizedBox(height: 1),
              Text(text,
                  style: const TextStyle(
                      fontSize: 12.5, height: 1.35, color: DhanodeColors.textSecondaryLight)),
            ]),
          ),
        ]),
      );
}

/// Above the cards: how many accounts the plan allows and the button to add one.
class _AccountsHeader extends StatelessWidget {
  final int count;
  final int used;
  final int? limit;
  final String? blocker;
  final bool busy;
  final VoidCallback onConnect;
  const _AccountsHeader(
      {required this.count,
      required this.used,
      required this.limit,
      required this.blocker,
      required this.busy,
      required this.onConnect});

  @override
  Widget build(BuildContext context) {
    final max = limit;
    final full = max != null && used >= max;
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Row(children: [
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Text('Your accounts',
                style: TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                    color: DhanodeColors.textPrimaryLight)),
            const SizedBox(height: 2),
            Text(
                max == null
                    ? (count == 1 ? '1 account connected' : '$count accounts connected')
                    : '$used of $max on your plan',
                style: const TextStyle(
                    fontSize: 12.5, color: DhanodeColors.textSecondaryLight)),
          ]),
        ),
        const SizedBox(width: 10),
        FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: linkedInBlue),
            onPressed: blocker != null || busy ? null : onConnect,
            icon: const Icon(Icons.add, size: 18),
            label: const Text('Add account')),
      ]),
      if (max != null && max > 0)
        Padding(
          padding: const EdgeInsets.only(top: 10),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(99),
            child: LinearProgressIndicator(
                value: (used / max).clamp(0.0, 1.0),
                minHeight: 6,
                backgroundColor: DhanodeColors.lightDivider,
                color: full ? _warnInk : linkedInBlue,
                semanticsLabel: 'Accounts on your plan',
                semanticsValue: '$used of $max'),
          ),
        ),
      if (blocker != null)
        Padding(
          padding: const EdgeInsets.only(top: 8),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Padding(
                padding: EdgeInsets.only(top: 1),
                child: Icon(Icons.info_outline,
                    size: 15, color: DhanodeColors.textSecondaryLight)),
            const SizedBox(width: 6),
            Expanded(
                child: Text(blocker!,
                    style: const TextStyle(
                        fontSize: 12.5, color: DhanodeColors.textSecondaryLight))),
          ]),
        ),
    ]);
  }
}

/// One LinkedIn sign-in: its state, how long access lasts, where it can post and what to do.
class LinkedInAccountCard extends StatelessWidget {
  final Map<String, dynamic> account;
  final bool canManage;

  /// False when LinkedIn is not set up on the server: sign-in cannot start.
  final bool canConnect;
  final bool busy;
  final bool checking;
  final VoidCallback onCheck;
  final VoidCallback onReconnect;
  final VoidCallback onDisconnect;

  const LinkedInAccountCard({
    super.key,
    required this.account,
    required this.canManage,
    required this.canConnect,
    required this.busy,
    required this.checking,
    required this.onCheck,
    required this.onReconnect,
    required this.onDisconnect,
  });

  /// Only the person who connected an account can renew it: LinkedIn signs in as one member.
  bool get _canReconnect =>
      canManage && canConnect && account['connected_by_me'] == true;

  void _run(String? action) {
    switch (action) {
      case 'check':
        onCheck();
      case 'reconnect':
        onReconnect();
      case 'disconnect':
        onDisconnect();
    }
  }

  Future<void> _details(BuildContext context) async {
    final chosen = await showLinkedInAccountSheet(context, account,
        canManage: canManage && !busy, canReconnect: _canReconnect && !busy);
    _run(chosen);
  }

  @override
  Widget build(BuildContext context) {
    final c = account;
    final name = liAccountName(c);
    final problem = liAccountProblem(c);
    final destinations = liList(c['destinations']);
    final hasRights = c.containsKey('can_post_profile');
    return Material(
      color: Colors.white,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(18),
          side: BorderSide(
              color: problem?.severe == true
                  ? _badInk.withValues(alpha: .35)
                  : DhanodeColors.lightBorder)),
      child: InkWell(
        onTap: () => _details(context),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
            child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              LiAvatar(url: c['picture_url']?.toString(), name: name, size: 48, badge: true),
              const SizedBox(width: 12),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  const SizedBox(height: 2),
                  Text(name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: DhanodeColors.textPrimaryLight)),
                  const SizedBox(height: 2),
                  Text(_connectedLine(c),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                          fontSize: 12.5, color: DhanodeColors.textSecondaryLight)),
                  const SizedBox(height: 8),
                  LiAccountStatusPill(c),
                ]),
              ),
            ]),
          ),
          if (_showsAccess(c))
            Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                child: _AccessMeter(c)),
          if (problem != null)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
              child: _ProblemCallout(
                  problem: problem,
                  account: c,
                  canManage: canManage,
                  canReconnect: _canReconnect,
                  busy: busy,
                  onReconnect: onReconnect),
            ),
          const Padding(
              padding: EdgeInsets.fromLTRB(16, 16, 16, 2),
              child: _SectionLabel('Can post as')),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: destinations.isEmpty
                ? const Padding(
                    padding: EdgeInsets.symmetric(vertical: 6),
                    child: Text('No profile or page yet. Check the connection to look again.',
                        style: TextStyle(
                            fontSize: 12.5, color: DhanodeColors.textSecondaryLight)))
                : Column(children: [for (final d in destinations) _DestinationRow(d)]),
          ),
          if (hasRights)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
              child: Wrap(spacing: 6, runSpacing: 6, children: [
                _Capability('Profile posts', c['can_post_profile'] == true),
                _Capability('Company pages', c['can_post_pages'] == true),
                _Capability('Statistics', c['analytics_access'] == true),
              ]),
            ),
          const SizedBox(height: 14),
          const Divider(height: 1, thickness: 1, color: DhanodeColors.lightDivider),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 4, 4),
            child: Row(children: [
              const Icon(Icons.history, size: 15, color: DhanodeColors.textMutedLight),
              const SizedBox(width: 6),
              Expanded(
                  child: Text(
                      c['last_checked_at'] == null
                          ? 'Not checked yet'
                          : 'Checked ${liAgo(c['last_checked_at'])}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                          fontSize: 12, color: DhanodeColors.textSecondaryLight))),
              if (canManage)
                TextButton.icon(
                    onPressed: busy ? null : onCheck,
                    icon: checking
                        ? const SizedBox(
                            width: 14,
                            height: 14,
                            child: CircularProgressIndicator(strokeWidth: 2))
                        : const Icon(Icons.refresh, size: 18),
                    label: Text(checking ? 'Checking…' : 'Check')),
              PopupMenuButton<String>(
                tooltip: 'More for $name',
                enabled: !busy,
                icon: const Icon(Icons.more_vert, color: DhanodeColors.textSecondaryLight),
                onSelected: (action) {
                  if (action == 'details') {
                    _details(context);
                  } else {
                    _run(action);
                  }
                },
                itemBuilder: (menu) => [
                  const PopupMenuItem(
                      value: 'details',
                      child: _MenuRow(Icons.info_outline, 'Details')),
                  if (_canReconnect)
                    const PopupMenuItem(
                        value: 'reconnect', child: _MenuRow(Icons.login, 'Reconnect')),
                  if (canManage)
                    const PopupMenuItem(
                        value: 'disconnect',
                        child: _MenuRow(Icons.link_off, 'Disconnect', color: _badInk)),
                ],
              ),
            ]),
          ),
        ]),
      ),
    );
  }
}

String _connectedBy(Map<String, dynamic> c) {
  if (c['connected_by_me'] == true) return 'you';
  final by = (c['connected_by'] ?? '').toString().trim();
  return by.isEmpty ? 'a team member' : by;
}

String _connectedLine(Map<String, dynamic> c) {
  final when = liDate(c['connected_at']);
  return 'Connected by ${_connectedBy(c)}${when == null ? '' : ' · $when'}';
}

bool _showsAccess(Map<String, dynamic> c) =>
    c['expires_at'] != null &&
    const {'valid', 'expiring', 'expired'}.contains(c['token_state']);

/// How much of the 60-day LinkedIn sign-in is left.
class _AccessMeter extends StatelessWidget {
  final Map<String, dynamic> c;
  const _AccessMeter(this.c);

  @override
  Widget build(BuildContext context) {
    final days = (c['expires_in_days'] as num?)?.toInt();
    final state = c['token_state'];
    final ink = state == 'expired' || (days != null && days < 0)
        ? _badInk
        : state == 'expiring'
            ? _warnInk
            : linkedInBlue;
    final left = days == null
        ? 'Unknown'
        : days < 0
            ? 'Ended ${_days(-days)} ago'
            : days == 0
                ? 'Ends today'
                : '${_days(days)} left';
    final ends = liDate(c['expires_at']);
    final ended = state == 'expired' || (days != null && days < 0);
    final renewal = ended
        ? 'Reconnect to post again'
        : c['auto_refresh'] == true
            ? 'Renews automatically'
            : 'Reconnect before it ends';
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Row(children: [
        const Expanded(
            child: Text('LinkedIn access',
                style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: DhanodeColors.textSecondaryLight))),
        Text(left, style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: ink)),
      ]),
      const SizedBox(height: 6),
      ClipRRect(
        borderRadius: BorderRadius.circular(99),
        child: LinearProgressIndicator(
            value: days == null ? 0.0 : (days / _accessDays).clamp(0.0, 1.0),
            minHeight: 6,
            backgroundColor: DhanodeColors.lightDivider,
            color: ink,
            semanticsLabel: 'LinkedIn access left',
            semanticsValue: left),
      ),
      const SizedBox(height: 6),
      Text(ends == null ? renewal : '${ended ? 'Ended' : 'Ends'} $ends · $renewal',
          style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
    ]);
  }
}

class _ProblemCallout extends StatelessWidget {
  final ({String title, String text, bool severe, bool reconnect}) problem;
  final Map<String, dynamic> account;
  final bool canManage;
  final bool canReconnect;
  final bool busy;
  final VoidCallback onReconnect;
  const _ProblemCallout(
      {required this.problem,
      required this.account,
      required this.canManage,
      required this.canReconnect,
      required this.busy,
      required this.onReconnect});

  @override
  Widget build(BuildContext context) {
    Widget? action;
    if (problem.reconnect && canReconnect) {
      action = FilledButton.icon(
          style: FilledButton.styleFrom(
              backgroundColor: linkedInBlue,
              visualDensity: VisualDensity.compact,
              padding: const EdgeInsets.symmetric(horizontal: 14)),
          onPressed: busy ? null : onReconnect,
          icon: const Icon(Icons.login, size: 18),
          label: const Text('Reconnect'));
    } else if (problem.reconnect) {
      action = Text(
          canManage && account['connected_by_me'] != true
              ? 'Only ${_connectedBy(account)} can reconnect it, by signing in with the same LinkedIn profile.'
              : 'Ask an owner or admin to reconnect it.',
          style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight));
    }
    return _Callout(
        icon: problem.severe ? Icons.error_outline : Icons.warning_amber_rounded,
        title: problem.title,
        text: problem.text,
        ink: problem.severe ? _badInk : _warnInk,
        tint: problem.severe ? DhanodeColors.errorLight : DhanodeColors.warningLight,
        action: action);
  }
}

class _Callout extends StatelessWidget {
  final IconData icon;
  final String title;
  final String? text;
  final Color ink;
  final Color tint;
  final Widget? action;
  const _Callout(
      {required this.icon,
      required this.title,
      this.text,
      required this.ink,
      required this.tint,
      this.action});

  @override
  Widget build(BuildContext context) => Container(
        width: double.infinity,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
            color: tint.withValues(alpha: .55),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: ink.withValues(alpha: .22))),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(icon, size: 20, color: ink),
          const SizedBox(width: 10),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title,
                  style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: ink)),
              if (text != null && text!.isNotEmpty) ...[
                const SizedBox(height: 2),
                Text(text!,
                    style: const TextStyle(
                        fontSize: 13, height: 1.4, color: DhanodeColors.textPrimaryLight)),
              ],
              if (action != null) ...[const SizedBox(height: 10), action!],
            ]),
          ),
        ]),
      );
}

class _SectionLabel extends StatelessWidget {
  final String text;
  const _SectionLabel(this.text);

  @override
  Widget build(BuildContext context) => Semantics(
        header: true,
        label: text,
        excludeSemantics: true,
        child: Text(text.toUpperCase(),
            style: const TextStyle(
                fontSize: 11,
                letterSpacing: .8,
                fontWeight: FontWeight.w800,
                color: DhanodeColors.textMutedLight)),
      );
}

class _DestinationRow extends StatelessWidget {
  final Map<String, dynamic> d;
  const _DestinationRow(this.d);

  @override
  Widget build(BuildContext context) {
    final page = d['type'] == 'organization';
    final name = (d['name'] ?? '').toString().trim();
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(children: [
        LiAvatar(
            url: d['logo_url']?.toString(),
            name: name.isEmpty ? (page ? 'Page' : 'Profile') : name,
            size: 32,
            square: page),
        const SizedBox(width: 10),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(name.isEmpty ? 'LinkedIn' : name,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w700,
                    color: DhanodeColors.textPrimaryLight)),
            Text(page ? 'Company page · ${liRoleLabel(d['role']?.toString())}' : 'Personal profile',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          ]),
        ),
        if (d['is_active'] == false)
          Container(
            margin: const EdgeInsets.only(left: 8),
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration:
                BoxDecoration(color: _neutralTint, borderRadius: BorderRadius.circular(20)),
            child: const Text('Paused',
                style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: DhanodeColors.textSecondaryLight)),
          ),
      ]),
    );
  }
}

/// One thing the sign-in allows (or not), e.g. "Company pages".
class _Capability extends StatelessWidget {
  final String label;
  final bool allowed;
  const _Capability(this.label, this.allowed);

  @override
  Widget build(BuildContext context) => Semantics(
        label: '$label: ${allowed ? 'allowed' : 'not allowed'}',
        excludeSemantics: true,
        child: Container(
          padding: const EdgeInsets.fromLTRB(6, 4, 9, 4),
          decoration: BoxDecoration(
              color: allowed ? DhanodeColors.successLight.withValues(alpha: .6) : _neutralTint,
              borderRadius: BorderRadius.circular(8)),
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            Icon(allowed ? Icons.check : Icons.remove,
                size: 14, color: allowed ? _okInk : DhanodeColors.textMutedLight),
            const SizedBox(width: 4),
            Text(label,
                style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: allowed
                        ? DhanodeColors.textPrimaryLight
                        : DhanodeColors.textSecondaryLight)),
          ]),
        ),
      );
}

class _MenuRow extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color? color;
  const _MenuRow(this.icon, this.label, {this.color});

  @override
  Widget build(BuildContext context) => Row(children: [
        Icon(icon, size: 20, color: color ?? DhanodeColors.textSecondaryLight),
        const SizedBox(width: 12),
        Text(label, style: TextStyle(color: color)),
      ]);
}

/// Below the accounts: how profiles, pages and disconnecting work.
class _GoodToKnow extends StatelessWidget {
  final Map<String, dynamic> overview;
  const _GoodToKnow({required this.overview});

  @override
  Widget build(BuildContext context) {
    final plan = liMap(overview['plan']);
    final capabilities = liMap(overview['capabilities']);
    final pages = plan['company_pages'] == true
        ? 'Pages where you are an admin on LinkedIn appear under the account that connected them. Check a connection to refresh its pages.'
        : capabilities['company_pages'] == true
            ? 'Posting as a company page is not part of your plan.'
            : 'Company pages appear once LinkedIn approves page access for Dhanode and you are an admin of the page.';
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
      decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: DhanodeColors.lightBorder)),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Text('Good to know',
            style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: DhanodeColors.textPrimaryLight)),
        const SizedBox(height: 12),
        const _Tip(Icons.person_outline, 'Personal profiles',
            'Each person connects their own LinkedIn profile. Only they can post to it from Dhanode.'),
        _Tip(Icons.business_outlined, 'Company pages', pages),
        const _Tip(Icons.event_available_outlined, 'Access lasts about 60 days',
            'Dhanode reminds you a week before a sign-in ends. Reconnecting takes a few seconds.'),
        const _Tip(Icons.link_off, 'Disconnecting',
            'Stops posting through the account at once. Published posts stay on LinkedIn. To remove Dhanode on LinkedIn too, open LinkedIn → Settings → Data privacy → Permitted services.'),
      ]),
    );
  }
}

class _Tip extends StatelessWidget {
  final IconData icon;
  final String title;
  final String text;
  const _Tip(this.icon, this.title, this.text);

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Container(
            width: 32,
            height: 32,
            alignment: Alignment.center,
            decoration:
                BoxDecoration(color: _linkedInTint, borderRadius: BorderRadius.circular(10)),
            child: Icon(icon, size: 18, color: linkedInBlue),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title,
                  style: const TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w800,
                      color: DhanodeColors.textPrimaryLight)),
              const SizedBox(height: 2),
              Text(text,
                  style: const TextStyle(
                      fontSize: 12.5, height: 1.4, color: DhanodeColors.textSecondaryLight)),
            ]),
          ),
        ]),
      );
}

/// Everything about one sign-in. Returns the chosen action: check, reconnect or disconnect.
Future<String?> showLinkedInAccountSheet(
    BuildContext context, Map<String, dynamic> c,
    {required bool canManage, required bool canReconnect}) {
  final name = liAccountName(c);
  final status = liAccountStatus(c);
  final problem = liAccountProblem(c);
  final destinations = liList(c['destinations']);
  final scopes = (c['scopes'] is List ? c['scopes'] as List : const [])
      .map((s) => s.toString())
      .toList();
  final days = (c['expires_in_days'] as num?)?.toInt();
  final ends = liDate(c['expires_at']);
  final rows = <(String, String)>[
    ('Status', status.label),
    (
      'Access ends',
      ends == null
          ? 'Unknown'
          : days == null || days < 0
              ? ends
              : '$ends (${_days(days)})'
    ),
    (
      'Renewal',
      c['auto_refresh'] == true
          ? 'Renews automatically'
          : 'Reconnect about every 60 days'
    ),
    (
      'Last checked',
      c['last_checked_at'] == null ? 'Not checked yet' : liAgo(c['last_checked_at'])
    ),
    ('Connected by', _connectedBy(c) == 'you' ? 'You' : _connectedBy(c)),
    if (liDate(c['connected_at']) != null) ('Connected on', liDate(c['connected_at'])!),
  ];
  return showModalBottomSheet<String>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
    builder: (sheet) => ConstrainedBox(
      constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(sheet).height * .9),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 10, 20, 24),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Center(
            child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                    color: DhanodeColors.lightBorder,
                    borderRadius: BorderRadius.circular(2))),
          ),
          const SizedBox(height: 14),
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            LiAvatar(url: c['picture_url']?.toString(), name: name, size: 56, badge: true),
            const SizedBox(width: 14),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                const SizedBox(height: 4),
                Text(name,
                    style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w800,
                        color: DhanodeColors.textPrimaryLight)),
                const SizedBox(height: 6),
                LiAccountStatusPill(c),
              ]),
            ),
            IconButton(
                tooltip: 'Close',
                onPressed: () => Navigator.pop(sheet),
                icon: const Icon(Icons.close)),
          ]),
          if (problem != null) ...[
            const SizedBox(height: 16),
            _ProblemCallout(
                problem: problem,
                account: c,
                canManage: canManage,
                canReconnect: canReconnect,
                busy: false,
                onReconnect: () => Navigator.pop(sheet, 'reconnect')),
          ],
          const SizedBox(height: 20),
          const _SectionLabel('Access'),
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
            decoration: BoxDecoration(
                color: DhanodeColors.lightBackground,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: DhanodeColors.lightDivider)),
            child: Column(children: [
              for (final (i, row) in rows.indexed) ...[
                if (i > 0) const Divider(height: 1, color: DhanodeColors.lightDivider),
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 10),
                  child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    SizedBox(
                        width: 110,
                        child: Text(row.$1,
                            style: const TextStyle(
                                fontSize: 13, color: DhanodeColors.textSecondaryLight))),
                    Expanded(
                        child: Text(row.$2,
                            style: const TextStyle(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w600,
                                color: DhanodeColors.textPrimaryLight))),
                  ]),
                ),
              ],
            ]),
          ),
          const SizedBox(height: 20),
          const _SectionLabel('Can post as'),
          const SizedBox(height: 2),
          if (destinations.isEmpty)
            const Padding(
                padding: EdgeInsets.symmetric(vertical: 6),
                child: Text('No profile or page yet.',
                    style: TextStyle(fontSize: 13, color: DhanodeColors.textSecondaryLight)))
          else
            for (final d in destinations) _DestinationRow(d),
          if (scopes.isNotEmpty) ...[
            const SizedBox(height: 18),
            const _SectionLabel('What Dhanode may do'),
            const SizedBox(height: 8),
            Wrap(spacing: 6, runSpacing: 6, children: [
              for (final s in scopes)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                      color: _linkedInTint, borderRadius: BorderRadius.circular(20)),
                  child: Text(liScopeLabel(s),
                      style: const TextStyle(
                          fontSize: 12, fontWeight: FontWeight.w700, color: linkedInBlue)),
                ),
            ]),
          ],
          if (canManage) ...[
            const SizedBox(height: 24),
            if (canReconnect && problem?.reconnect != true) ...[
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                    onPressed: () => Navigator.pop(sheet, 'reconnect'),
                    icon: const Icon(Icons.login, size: 18),
                    label: const Text('Reconnect')),
              ),
              const SizedBox(height: 8),
            ],
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                  onPressed: () => Navigator.pop(sheet, 'check'),
                  icon: const Icon(Icons.refresh, size: 18),
                  label: const Text('Check connection')),
            ),
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: TextButton.icon(
                  style: TextButton.styleFrom(foregroundColor: _badInk),
                  onPressed: () => Navigator.pop(sheet, 'disconnect'),
                  icon: const Icon(Icons.link_off, size: 18),
                  label: const Text('Disconnect account')),
            ),
          ],
        ]),
      ),
    ),
  );
}

/// Asks before disconnecting, saying exactly what happens.
Future<bool> liConfirmDisconnect(BuildContext context, Map<String, dynamic> c) async {
  final name = liAccountName(c);
  final places = liList(c['destinations'])
      .map((d) => (d['name'] ?? '').toString().trim())
      .where((n) => n.isNotEmpty)
      .toList();
  final ok = await showDialog<bool>(
    context: context,
    builder: (dialog) => AlertDialog(
      icon: Container(
        padding: const EdgeInsets.all(12),
        decoration: const BoxDecoration(color: DhanodeColors.errorLight, shape: BoxShape.circle),
        child: const Icon(Icons.link_off, color: _badInk, size: 26),
      ),
      title: Text('Disconnect $name?', textAlign: TextAlign.center),
      content: SingleChildScrollView(
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          const _Consequence(Icons.vpn_key_outlined,
              'Dhanode deletes its saved LinkedIn access for this account.'),
          _Consequence(
              Icons.event_busy_outlined,
              places.isEmpty
                  ? 'Its scheduled posts are cancelled and its recurring schedules are paused.'
                  : 'Scheduled posts for ${places.join(', ')} are cancelled and recurring schedules are paused.'),
          const _Consequence(
              Icons.check_circle_outline, 'Posts already published stay on LinkedIn.'),
          const SizedBox(height: 4),
          const Text(
              'To remove Dhanode on LinkedIn too: LinkedIn → Settings → Data privacy → Permitted services.',
              style: TextStyle(fontSize: 12, height: 1.4, color: DhanodeColors.textSecondaryLight)),
        ]),
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(dialog, false), child: const Text('Cancel')),
        FilledButton(
            style: FilledButton.styleFrom(backgroundColor: DhanodeColors.error),
            onPressed: () => Navigator.pop(dialog, true),
            child: const Text('Disconnect')),
      ],
    ),
  );
  return ok == true;
}

class _Consequence extends StatelessWidget {
  final IconData icon;
  final String text;
  const _Consequence(this.icon, this.text);

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(icon, size: 18, color: DhanodeColors.textSecondaryLight),
          const SizedBox(width: 10),
          Expanded(child: Text(text, style: const TextStyle(fontSize: 13.5, height: 1.4))),
        ]),
      );
}
