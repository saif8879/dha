import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/theme/app_colors.dart';
import '../data/linkedin_repository.dart';

const linkedInBlue = Color(0xFF0A66C2);

Map<String, dynamic> liMap(dynamic value) =>
    value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};

List<Map<String, dynamic>> liList(dynamic value) => value is List
    ? value.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
    : <Map<String, dynamic>>[];

String liStatusLabel(String? status) => switch (status) {
      'draft' => 'Draft',
      'scheduled' => 'Scheduled',
      'in_queue' => 'In queue',
      'queued' || 'publishing' => 'Sending',
      'published' => 'Published',
      'failed' => 'Failed',
      'verification_required' => 'Check on LinkedIn',
      'cancelled' => 'Cancelled',
      'missed' => 'Missed',
      _ => status ?? '—',
    };

Color liStatusColor(String? status) => switch (status) {
      'published' => DhanodeColors.success,
      'failed' || 'missed' => DhanodeColors.error,
      'verification_required' => DhanodeColors.warning,
      'scheduled' || 'in_queue' || 'queued' || 'publishing' => linkedInBlue,
      _ => DhanodeColors.textSecondaryLight,
    };

String liDestinationLabel(Map<String, dynamic>? d) {
  if (d == null || d.isEmpty) return 'No account chosen';
  return '${d['name'] ?? 'LinkedIn'} · ${d['type'] == 'organization' ? 'Company page' : 'Personal profile'}';
}

/// Formats a server time (ISO-8601 with offset) in the phone's own time.
String liWhen(String? iso) {
  if (iso == null || iso.isEmpty) return '—';
  final parsed = DateTime.tryParse(iso);
  return parsed == null
      ? iso
      : DateFormat('d MMM yyyy, h:mm a').format(parsed.toLocal());
}

/// Formats a "Y-m-d H:i" time that the server already gave in the business time zone.
String liLocal(String? local, String timezone) {
  if (local == null || local.isEmpty) return '—';
  final parsed = DateTime.tryParse(local.replaceFirst(' ', 'T'));
  return parsed == null
      ? local
      : '${DateFormat('d MMM yyyy, h:mm a').format(parsed)} ($timezone)';
}

class LiStatusChip extends StatelessWidget {
  final String? status;
  const LiStatusChip(this.status, {super.key});
  @override
  Widget build(BuildContext context) {
    final color = liStatusColor(status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
          color: color.withValues(alpha: .12),
          borderRadius: BorderRadius.circular(20)),
      child: Text(liStatusLabel(status),
          style: TextStyle(
              color: color, fontSize: 12, fontWeight: FontWeight.w700)),
    );
  }
}

/// Text as LinkedIn shows it: hashtags in blue, cut with "…see more" after 210 characters.
class LiPreviewText extends StatelessWidget {
  final String text;
  final bool full;
  const LiPreviewText(this.text, {super.key, this.full = false});
  @override
  Widget build(BuildContext context) {
    final cut = !full && text.characters.length > 210;
    final shown = cut ? '${text.characters.take(210).toString().trimRight()}…' : text;
    final spans = <TextSpan>[];
    final tag = RegExp(r'(^|[\s(])(#[\p{L}\p{M}\p{N}_]+)', unicode: true);
    var last = 0;
    for (final m in tag.allMatches(shown)) {
      final start = m.start + m.group(1)!.length;
      spans.add(TextSpan(text: shown.substring(last, start)));
      spans.add(TextSpan(
          text: m.group(2),
          style: const TextStyle(
              color: linkedInBlue, fontWeight: FontWeight.w600)));
      last = m.end;
    }
    spans.add(TextSpan(text: shown.substring(last)));
    if (cut) {
      spans.add(const TextSpan(
          text: ' see more',
          style: TextStyle(color: DhanodeColors.textSecondaryLight)));
    }
    return Text.rich(TextSpan(
        style: const TextStyle(
            fontSize: 14, height: 1.4, color: DhanodeColors.textPrimaryLight),
        children: spans));
  }
}

class LiPreviewCard extends StatelessWidget {
  final Map<String, dynamic>? destination;
  final String text;
  final List<Map<String, dynamic>> media;
  final String? articleUrl;
  const LiPreviewCard(
      {super.key,
      required this.destination,
      required this.text,
      this.media = const [],
      this.articleUrl});
  @override
  Widget build(BuildContext context) {
    final name = (destination?['name'] ?? 'Choose an account').toString();
    final isPage = destination?['type'] == 'organization';
    final images = media.where((m) => m['kind'] == 'image').length;
    final video = media.any((m) => m['kind'] == 'video');
    final document = media.where((m) => m['kind'] == 'document').toList();
    return Card(
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
          side: const BorderSide(color: DhanodeColors.lightBorder),
          borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            CircleAvatar(
                radius: 18,
                backgroundColor: linkedInBlue.withValues(alpha: .12),
                child: Text(name.isEmpty ? '?' : name.characters.first,
                    style: const TextStyle(
                        color: linkedInBlue, fontWeight: FontWeight.w800))),
            const SizedBox(width: 10),
            Expanded(
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                  Text(name,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontWeight: FontWeight.w700)),
                  Text(isPage ? 'Company page · Anyone' : 'Personal profile · Anyone',
                      style: const TextStyle(
                          fontSize: 12,
                          color: DhanodeColors.textSecondaryLight)),
                ])),
          ]),
          const SizedBox(height: 10),
          if (text.trim().isEmpty)
            const Text('Your post text appears here.',
                style: TextStyle(color: DhanodeColors.textMutedLight))
          else
            LiPreviewText(text),
          if (images > 0 || video || document.isNotEmpty) ...[
            const SizedBox(height: 10),
            Container(
              height: 120,
              width: double.infinity,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                  color: DhanodeColors.lightBackground,
                  borderRadius: BorderRadius.circular(8)),
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                Icon(
                    video
                        ? Icons.play_circle_outline
                        : document.isNotEmpty
                            ? Icons.description_outlined
                            : Icons.photo_library_outlined,
                    size: 36,
                    color: DhanodeColors.textSecondaryLight),
                const SizedBox(height: 6),
                Text(
                    video
                        ? 'Video'
                        : document.isNotEmpty
                            ? (document.first['name'] ?? 'Document').toString()
                            : images == 1
                                ? '1 photo'
                                : '$images photos',
                    overflow: TextOverflow.ellipsis),
              ]),
            ),
          ],
          if (articleUrl != null && articleUrl!.isNotEmpty) ...[
            const SizedBox(height: 10),
            Text(Uri.tryParse(articleUrl!)?.host ?? articleUrl!,
                style: const TextStyle(
                    fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          ],
          const Divider(height: 22),
          const Row(children: [
            Expanded(child: _LiFakeAction(Icons.thumb_up_alt_outlined, 'Like')),
            Expanded(child: _LiFakeAction(Icons.mode_comment_outlined, 'Comment')),
            Expanded(child: _LiFakeAction(Icons.repeat, 'Repost')),
            Expanded(child: _LiFakeAction(Icons.send_outlined, 'Send')),
          ]),
        ]),
      ),
    );
  }
}

class _LiFakeAction extends StatelessWidget {
  final IconData icon;
  final String label;
  const _LiFakeAction(this.icon, this.label);
  @override
  Widget build(BuildContext context) => ExcludeSemantics(
        child: FittedBox(
          fit: BoxFit.scaleDown,
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            Icon(icon, size: 16, color: DhanodeColors.textSecondaryLight),
            const SizedBox(width: 4),
            Text(label,
                style: const TextStyle(
                    fontSize: 12, color: DhanodeColors.textSecondaryLight)),
          ]),
        ),
      );
}

Future<bool> liConfirm(BuildContext context, String title, String body,
    {String confirm = 'Confirm', bool destructive = false}) async {
  final ok = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
            title: Text(title),
            content: Text(body),
            actions: [
              TextButton(
                  onPressed: () => Navigator.pop(dialog, false),
                  child: const Text('Cancel')),
              FilledButton(
                  style: destructive
                      ? FilledButton.styleFrom(
                          backgroundColor: DhanodeColors.error)
                      : null,
                  onPressed: () => Navigator.pop(dialog, true),
                  child: Text(confirm)),
            ],
          ));
  return ok == true;
}

/// Picks a date and time in the business time zone. Returns "yyyy-MM-dd HH:mm".
Future<String?> liPickSchedule(
    BuildContext context, String timezone, int maxDays,
    {String? initial}) async {
  final now = DateTime.now();
  final start = DateTime.tryParse((initial ?? '').replaceFirst(' ', 'T')) ??
      now.add(const Duration(hours: 1));
  final first = DateTime(now.year, now.month, now.day);
  final last = first.add(Duration(days: maxDays));
  final day = await showDatePicker(
      context: context,
      initialDate: start.isBefore(first) || start.isAfter(last) ? first : start,
      firstDate: first,
      lastDate: last,
      helpText: 'Post date ($timezone)');
  if (day == null || !context.mounted) return null;
  final time = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(start),
      helpText: 'Post time ($timezone)');
  if (time == null) return null;
  return DateFormat('yyyy-MM-dd HH:mm')
      .format(DateTime(day.year, day.month, day.day, time.hour, time.minute));
}

/// Opens a published post. Only LinkedIn's own https pages are opened.
Future<bool> liOpenOnLinkedIn(String? url) async {
  final uri = Uri.tryParse(url ?? '');
  if (uri == null ||
      uri.scheme != 'https' ||
      !(uri.host == 'www.linkedin.com' || uri.host == 'linkedin.com')) {
    return false;
  }
  return launchUrl(uri, mode: LaunchMode.externalApplication);
}

/// After "Publish now" or "Retry" the post is sent in the background. This waits for the
/// server's real answer and never reports success until LinkedIn has confirmed the post.
Future<Map<String, dynamic>> liWaitForResult(
    LinkedInRepository repo, String business, String postId,
    {Duration every = const Duration(seconds: 3), int tries = 20}) async {
  var post = <String, dynamic>{};
  for (var i = 0; i < tries; i++) {
    post = await repo.get(business, '/posts/$postId');
    if (!{'queued', 'publishing'}.contains(post['status'])) return post;
    await Future<void>.delayed(every);
  }
  return post;
}

String liResultMessage(Map<String, dynamic> post) => switch (post['status']) {
      'published' => 'Published on LinkedIn.',
      'failed' =>
        'Not published: ${post['last_error'] ?? 'LinkedIn refused the post.'}',
      'verification_required' =>
        'LinkedIn did not confirm in time. Check LinkedIn before trying again.',
      'scheduled' || 'in_queue' =>
        'Waiting to retry: ${post['last_error'] ?? 'LinkedIn is busy.'}',
      // Still queued: say why when the server knows (a video LinkedIn is processing, a rate limit).
      _ => post['last_error'] is String && (post['last_error'] as String).isNotEmpty
          ? '${post['last_error']} Pull to refresh to see the result.'
          : 'Still sending. Pull to refresh in a minute to see the result.',
    };

/// Why scheduled posts do or do not go out on time, from the server's scheduler state.
/// Older servers send only `healthy`.
String liSchedulerText(Map<String, dynamic> scheduler, String timezone) {
  final state = scheduler['state'] ?? (scheduler['healthy'] == true ? 'running' : 'not_running');
  return switch (state) {
    'running' => 'Scheduler running. Times are in $timezone.',
    'failing' => 'Scheduler runs, but its LinkedIn step failed. Scheduled posts may wait. '
        'Ask the platform administrator to check it.',
    'linkedin_stopped' => "The server's scheduler runs, but not its LinkedIn step. Scheduled posts wait. "
        'Ask the platform administrator to check it.',
    _ => 'Scheduler is not running. Scheduled posts wait until the platform administrator starts it.',
  };
}
