import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../../core/providers/live_header_metrics_provider.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/theme/app_colors.dart';
import '../../data/app_data_repository.dart';
import '../notification_destination.dart';

class DynamicNotificationsScreen extends ConsumerStatefulWidget {
  const DynamicNotificationsScreen({super.key});

  @override
  ConsumerState<DynamicNotificationsScreen> createState() =>
      _DynamicNotificationsScreenState();
}

class _DynamicNotificationsScreenState
    extends ConsumerState<DynamicNotificationsScreen> {
  final _repository = AppDataRepository();
  List<Map<String, dynamic>> _items = const [];
  Object? _error;
  String? _openingId;
  bool _loading = true;
  bool _markingAll = false;
  bool _unreadOnly = false;

  int get _unreadCount =>
      _items.where((item) => item['is_read'] != true).length;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final items = await _repository.notifications();
      if (!mounted) return;
      setState(() {
        _items = items;
        _error = null;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loading = false;
      });
    }
  }

  Future<void> _refreshHeader() async {
    final id = ref.read(tenantProvider).activeBusiness?.id;
    if (id != null) {
      await ref.read(liveHeaderMetricsProvider.notifier).refresh(id);
    }
  }

  Future<bool> _prepareTenant(Map<String, dynamic> item) async {
    final data = _notificationData(item);
    final businessId = data['business_id']?.toString();
    final notifier = ref.read(tenantProvider.notifier);
    var tenant = ref.read(tenantProvider);

    if (businessId != null &&
        businessId.isNotEmpty &&
        tenant.activeBusiness?.id != businessId) {
      if (!tenant.availableBusinesses.any((item) => item.id == businessId)) {
        await notifier.fetchBusinesses();
        tenant = ref.read(tenantProvider);
      }
      final matches = tenant.availableBusinesses
          .where((business) => business.id == businessId);
      if (matches.isEmpty) return false;
      await notifier.selectBusiness(matches.first);
    }

    final kind = NotificationDestination.kindFor(item);
    if ((kind == NotificationKind.image || kind == NotificationKind.video) &&
        ref.read(tenantProvider).activeBranch != null) {
      await notifier.clearBranchSelection();
    }
    return true;
  }

  void _setRead(String id, bool value) {
    _items = _items.map((item) {
      if (item['id']?.toString() != id) return item;
      return <String, dynamic>{
        ...item,
        'is_read': value,
        'read_at': value ? DateTime.now().toIso8601String() : null,
      };
    }).toList(growable: false);
  }

  Future<bool> _markReadRemotely(String id) async {
    try {
      await _repository.readNotification(id);
      return true;
    } catch (_) {
      return false;
    }
  }

  Future<void> _openNotification(Map<String, dynamic> item) async {
    final id = item['id']?.toString() ?? '';
    if (id.isEmpty || _openingId != null) return;
    final wasRead = item['is_read'] == true;
    final destination = NotificationDestination.routeFor(item);

    setState(() {
      _openingId = id;
      if (!wasRead) _setRead(id, true);
    });

    final readFuture =
        wasRead ? Future<bool>.value(true) : _markReadRemotely(id);

    var canOpen = true;
    try {
      canOpen = await _prepareTenant(item);
    } catch (_) {
      final requestedBusiness =
          _notificationData(item)['business_id']?.toString();
      canOpen = requestedBusiness == null ||
          requestedBusiness == ref.read(tenantProvider).activeBusiness?.id;
    }

    if (!mounted) return;
    setState(() => _openingId = null);
    if (!canOpen) {
      _showMessage('You no longer have access to this business.');
    } else {
      context.push(destination);
    }

    final markedRead = await readFuture;
    if (!mounted) return;
    if (!markedRead) {
      setState(() => _setRead(id, false));
      _showMessage('Could not mark this notification as read.');
    }
    try {
      await _refreshHeader();
    } catch (_) {}
  }

  Future<void> _readAll() async {
    if (_markingAll || _unreadCount == 0) return;
    final previous = _items;
    setState(() {
      _markingAll = true;
      _items = _items
          .map((item) => <String, dynamic>{
                ...item,
                'is_read': true,
                'read_at': item['read_at'] ?? DateTime.now().toIso8601String(),
              })
          .toList(growable: false);
    });
    try {
      await _repository.readAllNotifications();
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _items = previous;
        _markingAll = false;
      });
      _showMessage('Could not update notifications.');
      return;
    }
    try {
      await _refreshHeader();
    } catch (_) {}
    if (!mounted) return;
    setState(() => _markingAll = false);
    _showMessage('All notifications marked as read.');
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    return Scaffold(
      backgroundColor:
          dark ? DhanodeColors.darkBackground : DhanodeColors.lightBackground,
      appBar: AppBar(
        title: const Text('Notifications'),
        actions: [
          IconButton(
            tooltip: 'Notification preferences',
            onPressed: () => context.push('/more/notification-preferences'),
            icon: const Icon(Icons.tune_rounded),
          ),
          Padding(
            padding: const EdgeInsets.only(right: 8),
            child: TextButton(
              onPressed: _unreadCount == 0 || _markingAll ? null : _readAll,
              child: _markingAll
                  ? const SizedBox.square(
                      dimension: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Text('Read all'),
            ),
          ),
        ],
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) return const _NotificationsLoading();
    if (_error != null) {
      return RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(24),
          children: [
            const SizedBox(height: 80),
            _NotificationState(
              icon: Icons.cloud_off_rounded,
              title: 'Could not load notifications',
              message: 'Check your connection and try again.',
              actionLabel: 'Try again',
              onAction: () {
                setState(() => _loading = true);
                _load();
              },
            ),
          ],
        ),
      );
    }

    final visible = _unreadOnly
        ? _items.where((item) => item['is_read'] != true).toList()
        : _items;
    final groups = <String, List<Map<String, dynamic>>>{};
    for (final item in visible) {
      groups.putIfAbsent(_dateGroup(item), () => []).add(item);
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
        children: [
          _NotificationSummary(
            unreadCount: _unreadCount,
            totalCount: _items.length,
          ),
          const SizedBox(height: 16),
          _NotificationFilter(
            unreadOnly: _unreadOnly,
            unreadCount: _unreadCount,
            onChanged: (value) => setState(() => _unreadOnly = value),
          ),
          const SizedBox(height: 18),
          if (visible.isEmpty)
            _NotificationState(
              icon: _unreadOnly
                  ? Icons.done_all_rounded
                  : Icons.notifications_none_rounded,
              title: _unreadOnly
                  ? 'No unread notifications'
                  : 'You are all caught up',
              message: _unreadOnly
                  ? 'Everything has been read. Switch to All to see history.'
                  : 'Fresh updates will appear here when they arrive.',
            )
          else
            for (final group in groups.entries) ...[
              _SectionLabel(group.key, group.value.length),
              const SizedBox(height: 9),
              for (final item in group.value) ...[
                _NotificationCard(
                  item: item,
                  isOpening: _openingId == item['id']?.toString(),
                  onTap: () => _openNotification(item),
                ),
                const SizedBox(height: 10),
              ],
              const SizedBox(height: 8),
            ],
        ],
      ),
    );
  }

  String _dateGroup(Map<String, dynamic> item) {
    final date = _createdAt(item);
    if (date == null) return 'Earlier';
    final now = DateTime.now();
    final days = DateTime(now.year, now.month, now.day)
        .difference(DateTime(date.year, date.month, date.day))
        .inDays;
    if (days <= 0) return 'Today';
    if (days == 1) return 'Yesterday';
    if (days < 7) return 'This week';
    return 'Earlier';
  }
}

Map<String, dynamic> _notificationData(Map<String, dynamic> item) {
  final data = item['data'];
  return data is Map ? Map<String, dynamic>.from(data) : const {};
}

DateTime? _createdAt(Map<String, dynamic> item) {
  final value = item['created_at']?.toString();
  if (value == null || value.isEmpty) return null;
  final parsed = DateTime.tryParse(value);
  return parsed?.isUtc == true ? parsed!.toLocal() : parsed;
}

String _relativeTime(Map<String, dynamic> item) {
  final date = _createdAt(item);
  if (date == null) return 'Recently';
  final difference = DateTime.now().difference(date);
  if (difference.isNegative || difference.inMinutes < 1) return 'Just now';
  if (difference.inMinutes < 60) return '${difference.inMinutes}m ago';
  if (difference.inHours < 24) return '${difference.inHours}h ago';
  if (difference.inDays == 1) return 'Yesterday';
  if (date.year == DateTime.now().year) return DateFormat('d MMM').format(date);
  return DateFormat('d MMM y').format(date);
}

class _NotificationSummary extends StatelessWidget {
  const _NotificationSummary({
    required this.unreadCount,
    required this.totalCount,
  });

  final int unreadCount;
  final int totalCount;

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: dark
              ? const [Color(0xFF16244A), Color(0xFF102B52)]
              : const [Color(0xFF12378E), Color(0xFF1E65E8)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(22),
        boxShadow: [
          BoxShadow(
            color: DhanodeColors.primary.withValues(alpha: .2),
            blurRadius: 24,
            offset: const Offset(0, 10),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 52,
            height: 52,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: .15),
              borderRadius: BorderRadius.circular(17),
              border: Border.all(color: Colors.white.withValues(alpha: .18)),
            ),
            child: Stack(
              alignment: Alignment.center,
              children: [
                const Icon(Icons.notifications_active_rounded,
                    color: Colors.white, size: 27),
                if (unreadCount > 0)
                  Positioned(
                    right: 10,
                    top: 9,
                    child: Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFC857),
                        shape: BoxShape.circle,
                        border: Border.all(color: const Color(0xFF1747A9)),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  unreadCount == 0
                      ? 'You\'re up to date'
                      : '$unreadCount update${unreadCount == 1 ? '' : 's'} waiting',
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w800,
                      ),
                ),
                const SizedBox(height: 3),
                Text(
                  totalCount == 0
                      ? 'No notifications yet'
                      : '$totalCount recent notification${totalCount == 1 ? '' : 's'}',
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: Colors.white.withValues(alpha: .76),
                      ),
                ),
              ],
            ),
          ),
          const Icon(Icons.auto_awesome_rounded,
              size: 20, color: Color(0xFFFFD166)),
        ],
      ),
    );
  }
}

class _NotificationFilter extends StatelessWidget {
  const _NotificationFilter({
    required this.unreadOnly,
    required this.unreadCount,
    required this.onChanged,
  });

  final bool unreadOnly;
  final int unreadCount;
  final ValueChanged<bool> onChanged;

  @override
  Widget build(BuildContext context) => Row(
        children: [
          _FilterChip(
            label: 'All',
            selected: !unreadOnly,
            onTap: () => onChanged(false),
          ),
          const SizedBox(width: 8),
          _FilterChip(
            label: 'Unread',
            count: unreadCount,
            selected: unreadOnly,
            onTap: () => onChanged(true),
          ),
        ],
      );
}

class _FilterChip extends StatelessWidget {
  const _FilterChip({
    required this.label,
    required this.selected,
    required this.onTap,
    this.count,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;
  final int? count;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Material(
      color: selected ? scheme.primary : scheme.surface,
      shape: StadiumBorder(
        side: BorderSide(color: selected ? scheme.primary : scheme.outline),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                label,
                style: Theme.of(context).textTheme.labelLarge?.copyWith(
                      color: selected ? Colors.white : scheme.onSurface,
                      fontWeight: FontWeight.w700,
                    ),
              ),
              if (count != null) ...[
                const SizedBox(width: 7),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                  decoration: BoxDecoration(
                    color: selected
                        ? Colors.white.withValues(alpha: .2)
                        : scheme.primaryContainer,
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    '$count',
                    style: Theme.of(context).textTheme.labelSmall?.copyWith(
                          color: selected ? Colors.white : scheme.primary,
                          fontWeight: FontWeight.w800,
                        ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _SectionLabel extends StatelessWidget {
  const _SectionLabel(this.label, this.count);

  final String label;
  final int count;

  @override
  Widget build(BuildContext context) => Row(
        children: [
          Text(label,
              style: Theme.of(context)
                  .textTheme
                  .titleSmall
                  ?.copyWith(fontWeight: FontWeight.w800)),
          const SizedBox(width: 8),
          Text('$count',
              style: Theme.of(context).textTheme.labelMedium?.copyWith(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  )),
        ],
      );
}

class _NotificationCard extends StatelessWidget {
  const _NotificationCard({
    required this.item,
    required this.isOpening,
    required this.onTap,
  });

  final Map<String, dynamic> item;
  final bool isOpening;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final data = _notificationData(item);
    final title = (data['title'] ?? item['type'] ?? 'Notification').toString();
    final message = (data['body'] ?? data['message'] ?? '').toString();
    final actionLabel = (data['action_label'] ?? 'View').toString();
    final read = item['is_read'] == true;
    final visual =
        _NotificationVisual.forKind(NotificationDestination.kindFor(item));
    final dark = Theme.of(context).brightness == Brightness.dark;
    final surface = dark ? DhanodeColors.darkCard : Colors.white;
    final background = read
        ? surface
        : Color.alphaBlend(visual.color.withValues(alpha: .075), surface);

    return Semantics(
      button: true,
      label: '$title. $message',
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 220),
        decoration: BoxDecoration(
          color: background,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(
            color: read
                ? (dark ? DhanodeColors.darkBorder : DhanodeColors.lightBorder)
                : visual.color.withValues(alpha: .38),
          ),
          boxShadow: read
              ? const []
              : [
                  BoxShadow(
                    color: visual.color.withValues(alpha: .1),
                    blurRadius: 16,
                    offset: const Offset(0, 5),
                  ),
                ],
        ),
        child: Material(
          color: Colors.transparent,
          borderRadius: BorderRadius.circular(18),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: isOpening ? null : onTap,
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _NotificationLeading(data: data, visual: visual),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Text(
                                title,
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                                style: Theme.of(context)
                                    .textTheme
                                    .titleSmall
                                    ?.copyWith(
                                      fontWeight: read
                                          ? FontWeight.w700
                                          : FontWeight.w800,
                                      height: 1.25,
                                    ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            if (isOpening)
                              SizedBox.square(
                                dimension: 16,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: visual.color,
                                ),
                              )
                            else if (!read)
                              Container(
                                width: 9,
                                height: 9,
                                margin: const EdgeInsets.only(top: 4),
                                decoration: BoxDecoration(
                                  color: visual.color,
                                  shape: BoxShape.circle,
                                ),
                              ),
                          ],
                        ),
                        if (message.isNotEmpty) ...[
                          const SizedBox(height: 5),
                          Text(
                            message,
                            maxLines: 3,
                            overflow: TextOverflow.ellipsis,
                            style: Theme.of(context)
                                .textTheme
                                .bodyMedium
                                ?.copyWith(
                                  color: dark
                                      ? DhanodeColors.textSecondaryDark
                                      : DhanodeColors.textSecondaryLight,
                                  height: 1.42,
                                ),
                          ),
                        ],
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: visual.color.withValues(alpha: .1),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Text(
                                visual.label,
                                style: Theme.of(context)
                                    .textTheme
                                    .labelSmall
                                    ?.copyWith(
                                      color: visual.color,
                                      fontWeight: FontWeight.w800,
                                    ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              _relativeTime(item),
                              style: Theme.of(context)
                                  .textTheme
                                  .labelSmall
                                  ?.copyWith(
                                    color: Theme.of(context)
                                        .colorScheme
                                        .onSurfaceVariant,
                                  ),
                            ),
                            const Spacer(),
                            Text(actionLabel,
                                style: Theme.of(context)
                                    .textTheme
                                    .labelMedium
                                    ?.copyWith(
                                      color: visual.color,
                                      fontWeight: FontWeight.w800,
                                    )),
                            Icon(Icons.chevron_right_rounded,
                                color: visual.color, size: 19),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _NotificationLeading extends StatelessWidget {
  const _NotificationLeading({required this.data, required this.visual});

  final Map<String, dynamic> data;
  final _NotificationVisual visual;

  @override
  Widget build(BuildContext context) {
    final thumbnail = data['thumbnail_url']?.toString() ?? '';
    final fallback = ColoredBox(
      color: visual.color.withValues(alpha: .12),
      child: Icon(visual.icon, color: visual.color, size: 25),
    );
    return ClipRRect(
      borderRadius: BorderRadius.circular(15),
      child: SizedBox.square(
        dimension: 48,
        child: thumbnail.isEmpty
            ? fallback
            : Image.network(
                thumbnail,
                fit: BoxFit.cover,
                errorBuilder: (_, __, ___) => fallback,
              ),
      ),
    );
  }
}

class _NotificationVisual {
  const _NotificationVisual(this.icon, this.color, this.label);

  final IconData icon;
  final Color color;
  final String label;

  factory _NotificationVisual.forKind(NotificationKind kind) {
    switch (kind) {
      case NotificationKind.image:
        return const _NotificationVisual(
            Icons.auto_awesome_rounded, Color(0xFF7C3AED), 'Creative');
      case NotificationKind.video:
        return const _NotificationVisual(
            Icons.play_circle_fill_rounded, Color(0xFF0284C7), 'Video');
      case NotificationKind.lead:
        return const _NotificationVisual(
            Icons.person_add_alt_1_rounded, Color(0xFFEA580C), 'Lead');
      case NotificationKind.whatsapp:
        return const _NotificationVisual(
            Icons.forum_rounded, Color(0xFF059669), 'WhatsApp');
      case NotificationKind.marketing:
        return const _NotificationVisual(
            Icons.campaign_rounded, Color(0xFFDB2777), 'Campaign');
      case NotificationKind.billing:
        return const _NotificationVisual(
            Icons.account_balance_wallet_rounded, Color(0xFFD97706), 'Billing');
      case NotificationKind.security:
        return const _NotificationVisual(
            Icons.shield_rounded, Color(0xFFDC2626), 'Security');
      case NotificationKind.support:
        return const _NotificationVisual(
            Icons.support_agent_rounded, Color(0xFF4F46E5), 'Support');
      case NotificationKind.general:
        return const _NotificationVisual(
            Icons.notifications_rounded, DhanodeColors.primary, 'Update');
    }
  }
}

class _NotificationState extends StatelessWidget {
  const _NotificationState({
    required this.icon,
    required this.title,
    required this.message,
    this.actionLabel,
    this.onAction,
  });

  final IconData icon;
  final String title;
  final String message;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 50),
        child: Column(
          children: [
            Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                color: Theme.of(context).colorScheme.primaryContainer,
                shape: BoxShape.circle,
              ),
              child: Icon(icon,
                  size: 34, color: Theme.of(context).colorScheme.primary),
            ),
            const SizedBox(height: 16),
            Text(title,
                textAlign: TextAlign.center,
                style: Theme.of(context)
                    .textTheme
                    .titleMedium
                    ?.copyWith(fontWeight: FontWeight.w800)),
            const SizedBox(height: 6),
            Text(message,
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                      color: Theme.of(context).colorScheme.onSurfaceVariant,
                    )),
            if (actionLabel != null && onAction != null) ...[
              const SizedBox(height: 18),
              FilledButton.icon(
                onPressed: onAction,
                icon: const Icon(Icons.refresh_rounded),
                label: Text(actionLabel!),
              ),
            ],
          ],
        ),
      );
}

class _NotificationsLoading extends StatelessWidget {
  const _NotificationsLoading();

  @override
  Widget build(BuildContext context) => ListView(
        physics: const NeverScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            height: 88,
            decoration: BoxDecoration(
              color: Theme.of(context).colorScheme.primaryContainer,
              borderRadius: BorderRadius.circular(22),
            ),
          ),
          const SizedBox(height: 28),
          for (var index = 0; index < 4; index++) ...[
            Container(
              height: 118,
              decoration: BoxDecoration(
                color: Theme.of(context).colorScheme.surface,
                borderRadius: BorderRadius.circular(18),
                border:
                    Border.all(color: Theme.of(context).colorScheme.outline),
              ),
            ),
            const SizedBox(height: 10),
          ],
        ],
      );
}
