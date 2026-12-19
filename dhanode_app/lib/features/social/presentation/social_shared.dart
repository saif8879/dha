import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../../core/links/provider_links.dart';
import '../../../core/theme/app_colors.dart';
import '../data/social_repository.dart';

const instagramPink = Color(0xFFE1306C);
const threadsBlack = Color(0xFF101010);
const facebookBlue = Color(0xFF0866FF);

Map<String, dynamic> soMap(dynamic value) => SocialRepository.map(value);
List<Map<String, dynamic>> soList(dynamic value) => SocialRepository.list(value);

/// Opens a post or comment: in the Instagram, Threads or Facebook app when installed, otherwise
/// the same page in the browser. Addresses on any other site are not opened.
Future<void> soOpenPermalink(void Function(String text) notice, Object? url,
    {String? provider}) async {
  final p = ProviderLinks.providerOf(url);
  // The address decides the app; a stated provider must agree with it.
  final ok = p != null && (provider == null || provider == p);
  final result =
      ok ? await ProviderLinks.open(p, url) : ProviderLinkResult.refused;
  final text = ProviderLinks.failureText(result, soProviderLabel(provider ?? p));
  if (text != null) notice(text);
}

/// The permissions an account granted, in the same words as the website.
const _scopeLabels = {
  'instagram_business_basic': 'Profile',
  'instagram_business_content_publish': 'Publishing',
  'instagram_business_manage_messages': 'Messages',
  'instagram_business_manage_comments': 'Comments',
  'instagram_business_manage_insights': 'Insights',
  'threads_basic': 'Profile',
  'threads_content_publish': 'Publishing',
  'threads_manage_replies': 'Manage replies',
  'threads_read_replies': 'Read replies',
  'threads_manage_insights': 'Insights',
  'threads_manage_mentions': 'Mentions',
  'threads_keyword_search': 'Search',
  'pages_show_list': 'Page selection',
  'pages_read_engagement': 'Page details',
  'pages_manage_posts': 'Publishing',
};

List<String> soScopeNames(Iterable<String> scopes) => {
      for (final s in scopes)
        _scopeLabels[s] ??
            s
                .replaceFirst(
                    RegExp(r'^(instagram_business_|threads_|pages_)'), '')
                .replaceAll('_', ' '),
    }.toList();

String soProviderLabel(String? provider) => switch (provider) {
      'threads' => 'Threads',
      'facebook' => 'Facebook',
      _ => 'Instagram',
    };

Color soProviderColor(String? provider) => switch (provider) {
      'threads' => threadsBlack,
      'facebook' => facebookBlue,
      _ => instagramPink,
    };

IconData soProviderIcon(String? provider) => switch (provider) {
      'threads' => Icons.alternate_email,
      'facebook' => Icons.facebook,
      _ => Icons.camera_alt_outlined,
    };

String soAccountLabel(Map<String, dynamic> account) {
  final username = (account['username'] ?? '').toString();
  return account['provider'] != 'facebook' && username.isNotEmpty
      ? '@$username'
      : (account['name'] ?? username).toString();
}

String soFormatLabel(String? format) => switch (format) {
      'image' => 'Photo',
      'carousel' => 'Carousel',
      'reel' => 'Reel',
      'story' => 'Story',
      'text' => 'Text',
      'video' => 'Video',
      'reels' => 'Reel',
      'feed' => 'Post',
      final String other => other,
      null => 'Post',
    };

String soStatusLabel(String? status) => switch (status) {
      'draft' => 'Draft',
      'pending' => 'Waiting',
      'scheduled' => 'Scheduled',
      'queued' => 'Queued',
      'processing' => 'Processing',
      'published' => 'Published',
      'partially_published' => 'Partially published',
      'failed' => 'Failed',
      'verification_required' => 'Check needed',
      'cancelled' => 'Cancelled',
      _ => status ?? '—',
    };

Color soStatusColor(String? status) => switch (status) {
      'published' => DhanodeColors.success,
      'failed' => DhanodeColors.error,
      'verification_required' || 'partially_published' => DhanodeColors.warning,
      'scheduled' || 'queued' || 'processing' => const Color(0xFF0A5CE6),
      _ => DhanodeColors.textSecondaryLight,
    };

String soHealthLabel(String? health) => switch (health) {
      'healthy' => 'Connected',
      'expiring' => 'Access ending soon',
      'warning' => 'Check needed',
      'reconnect_required' => 'Reconnect needed',
      'disconnected' => 'Disconnected',
      _ => health ?? '—',
    };

Color soHealthColor(String? health) => switch (health) {
      'healthy' => DhanodeColors.success,
      'expiring' || 'warning' => DhanodeColors.warning,
      _ => DhanodeColors.error,
    };

/// Formats a server time (ISO-8601 with offset) in the phone's own time.
String soWhen(String? iso) {
  if (iso == null || iso.isEmpty) return '—';
  final parsed = DateTime.tryParse(iso);
  return parsed == null
      ? iso
      : DateFormat('d MMM yyyy, h:mm a').format(parsed.toLocal());
}

/// A number from Meta, or "Not available" when Meta did not give it. Never 0 for missing.
String soNumber(dynamic value) {
  if (value is! num) return 'Not available';
  return NumberFormat.decimalPattern('en_IN').format(value);
}

/// A photo or video of a draft: photos show the picture (loaded once through Dhanode),
/// videos show a video sign with their length, since a phone should not download a whole video for a thumbnail.
class SoMediaThumb extends StatefulWidget {
  final SocialRepository repo;
  final String business;
  final String postId;
  final Map<String, dynamic> media;
  final double size;
  final BorderRadius radius;
  const SoMediaThumb(
      {super.key,
      required this.repo,
      required this.business,
      required this.postId,
      required this.media,
      this.size = 56,
      this.radius = const BorderRadius.all(Radius.circular(8))});

  @override
  State<SoMediaThumb> createState() => _SoMediaThumbState();
}

class _SoMediaThumbState extends State<SoMediaThumb> {
  Future<Uint8List>? _bytes;

  bool get _photo => widget.media['kind'] == 'image';

  @override
  void initState() {
    super.initState();
    _start();
  }

  @override
  void didUpdateWidget(SoMediaThumb old) {
    super.didUpdateWidget(old);
    if (old.media['id'] != widget.media['id'] || old.postId != widget.postId) _start();
  }

  void _start() {
    final id = widget.media['id']?.toString();
    _bytes = _photo && id != null ? widget.repo.mediaBytes(widget.business, widget.postId, id) : null;
  }

  Widget _box(Widget child, {String? label}) => Semantics(
        label: label,
        image: true,
        child: ClipRRect(
          borderRadius: widget.radius,
          child: Container(
              width: widget.size,
              height: widget.size,
              color: const Color(0xFFF1F5F9),
              alignment: Alignment.center,
              child: child),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final name = (widget.media['name'] ?? 'File').toString();
    if (!_photo) {
      final seconds = widget.media['duration_seconds'];
      return _box(
          Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.play_circle_outline, color: DhanodeColors.textSecondaryLight),
            if (seconds is num && widget.size >= 48)
              Text('${seconds.round()} s', style: const TextStyle(fontSize: 11, color: DhanodeColors.textSecondaryLight)),
          ]),
          label: 'Video $name');
    }
    return FutureBuilder<Uint8List>(
      future: _bytes,
      builder: (context, snap) {
        if (snap.hasData) {
          return _box(
              Image.memory(snap.data!,
                  width: widget.size,
                  height: widget.size,
                  fit: BoxFit.cover,
                  gaplessPlayback: true,
                  semanticLabel: 'Photo $name',
                  cacheWidth: (widget.size * MediaQuery.devicePixelRatioOf(context)).round(),
                  errorBuilder: (_, __, ___) => const Icon(Icons.broken_image_outlined, color: DhanodeColors.textSecondaryLight)));
        }
        if (snap.hasError) {
          return _box(const Icon(Icons.broken_image_outlined, color: DhanodeColors.textSecondaryLight), label: 'Photo $name could not be loaded');
        }
        return _box(const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2)), label: 'Loading $name');
      },
    );
  }
}

/// Lets the member choose a team member whose role can use the social inbox (the server's list).
/// Returns the member, a member with an empty id for "Nobody", or null when the sheet is closed.
Future<({String id, String name})?> soPickMember(BuildContext context, SocialRepository repo, String business,
    {String? current, bool allowNobody = true, String title = 'Give it to'}) async {
  final members = await repo.getList(business, '/team');
  if (!context.mounted) return null;
  return showModalBottomSheet<({String id, String name})>(
    context: context,
    showDragHandle: true,
    isScrollControlled: true,
    builder: (c) => SafeArea(
      child: ConstrainedBox(
        constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(c).height * .75),
        child: ListView(shrinkWrap: true, children: [
          Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: Text(title, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800))),
          if (allowNobody)
            ListTile(
                leading: const Icon(Icons.person_off_outlined),
                title: const Text('Nobody'),
                trailing: current == null || current.isEmpty ? const Icon(Icons.check) : null,
                onTap: () => Navigator.pop(c, (id: '', name: 'Nobody'))),
          for (final m in members)
            ListTile(
                leading: SoAvatar(name: (m['name'] ?? '?').toString(), size: 36),
                title: Text('${m['name'] ?? ''}${m['is_me'] == true ? ' (you)' : ''}', maxLines: 1, overflow: TextOverflow.ellipsis),
                subtitle: Text((m['role'] ?? '').toString()),
                trailing: current == m['id'] ? const Icon(Icons.check) : null,
                onTap: () => Navigator.pop(c, (id: m['id'].toString(), name: (m['name'] ?? '').toString()))),
          if (members.isEmpty)
            const ListTile(title: Text('No team member can use the social inbox yet.')),
          const Padding(
              padding: EdgeInsets.fromLTRB(16, 8, 16, 16),
              child: Text('Only team members whose role can use the social inbox are listed. The person gets a notification.',
                  style: TextStyle(fontSize: 12, color: DhanodeColors.textSecondaryLight))),
        ]),
      ),
    ),
  );
}

/// The name to show for whoever a chat or comment is given to.
String soAssignee(dynamic assigned, String? me) {
  final a = soMap(assigned);
  if (a['public_id'] == null) return 'Nobody';
  return a['public_id'] == me ? 'You' : (a['name'] ?? 'Team member').toString();
}

class SoChip extends StatelessWidget {
  final String label;
  final Color color;
  const SoChip(this.label, this.color, {super.key});

  factory SoChip.status(String? status, {Key? key}) =>
      SoChip(soStatusLabel(status), soStatusColor(status), key: key);

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
          color: color.withValues(alpha: .12),
          borderRadius: BorderRadius.circular(20)),
      child: Text(label,
          style: TextStyle(
              color: color, fontSize: 12, fontWeight: FontWeight.w700)),
    );
  }
}

/// Profile picture from Meta's CDN (https only), or the first letter.
class SoAvatar extends StatelessWidget {
  final String? url;
  final String name;
  final double size;
  final String? provider;
  const SoAvatar(
      {super.key, this.url, required this.name, this.size = 40, this.provider});

  @override
  Widget build(BuildContext context) {
    final safe = url != null && url!.startsWith('https://');
    final letter = name.trim().isEmpty ? '?' : name.trim()[0].toUpperCase();
    final fallback = Text(letter,
        style: TextStyle(
            fontWeight: FontWeight.w800,
            color: soProviderColor(provider),
            fontSize: size * .4));
    return CircleAvatar(
      radius: size / 2,
      backgroundColor: soProviderColor(provider).withValues(alpha: .1),
      child: safe
          ? ClipOval(
              child: Image.network(url!,
                  width: size,
                  height: size,
                  fit: BoxFit.cover,
                  errorBuilder: (_, __, ___) => fallback))
          : fallback,
    );
  }
}

class SoStat extends StatelessWidget {
  final String label;
  final String value;
  final IconData icon;
  final Color color;
  const SoStat(
      {super.key,
      required this.label,
      required this.value,
      required this.icon,
      required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
          color: Theme.of(context).cardColor,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE2E8F0))),
      child: Row(children: [
        Icon(icon, color: color, size: 22),
        const SizedBox(width: 10),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(value,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style:
                    const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
            Text(label,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                    fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          ]),
        ),
      ]),
    );
  }
}

class SoMessage extends StatelessWidget {
  final String text;
  final IconData icon;
  final Color color;
  final Widget? action;
  const SoMessage(this.text,
      {super.key,
      this.icon = Icons.info_outline,
      this.color = DhanodeColors.textSecondaryLight,
      this.action});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.all(24),
      child: Column(mainAxisSize: MainAxisSize.min, children: [
        Icon(icon, color: color, size: 36),
        const SizedBox(height: 10),
        Text(text, textAlign: TextAlign.center),
        if (action != null) ...[const SizedBox(height: 12), action!],
      ]),
    );
  }
}

class SoBanner extends StatelessWidget {
  final String text;
  final Color color;
  const SoBanner(this.text, {super.key, this.color = DhanodeColors.warning});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
          color: color.withValues(alpha: .1),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: color.withValues(alpha: .35))),
      child: Text(text, style: const TextStyle(fontSize: 13, height: 1.35)),
    );
  }
}
