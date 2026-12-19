import '../../../core/links/app_link_service.dart';

enum NotificationKind {
  image,
  video,
  lead,
  whatsapp,
  marketing,
  billing,
  security,
  support,
  general,
}

/// Keeps notification navigation in one place so payload-driven routes and
/// legacy notification types behave consistently.
class NotificationDestination {
  const NotificationDestination._();

  static NotificationKind kindFor(Map<String, dynamic> notification) {
    final data = _dataFor(notification);
    if (data['category'] == 'lead') return NotificationKind.lead;
    if (data['category'] == 'support') return NotificationKind.support;
    final searchable = [
      notification['type'],
      data['category'],
      data['asset_type'],
      data['media_type'],
      data['job_type'],
      data['title'],
      data['body'],
      data['message'],
    ].whereType<Object>().join(' ').toLowerCase();

    if (searchable.contains('video')) return NotificationKind.video;
    if (searchable.contains('image') ||
        searchable.contains('creative') ||
        searchable.contains('generation')) {
      return NotificationKind.image;
    }
    if (searchable.contains('lead')) return NotificationKind.lead;
    if (searchable.contains('whatsapp') ||
        searchable.contains('conversation')) {
      return NotificationKind.whatsapp;
    }
    if (searchable.contains('campaign') || searchable.contains(' ad ')) {
      return NotificationKind.marketing;
    }
    if (searchable.contains('billing') ||
        searchable.contains('credit') ||
        searchable.contains('payment') ||
        searchable.contains('subscription') ||
        searchable.contains('invoice')) {
      return NotificationKind.billing;
    }
    if (searchable.contains('security') ||
        searchable.contains('login') ||
        searchable.contains('password') ||
        searchable.contains('session')) {
      return NotificationKind.security;
    }
    if (searchable.contains('support') ||
        searchable.contains('ticket') ||
        searchable.contains('training')) {
      return NotificationKind.support;
    }
    return NotificationKind.general;
  }

  static String routeFor(Map<String, dynamic> notification) {
    final data = _dataFor(notification);
    // The saved route of an answer opens the help page, for older app versions.
    final ticketId = _firstValue(data, const ['ticket_id']);
    if (notification['type'] == 'support_reply' && ticketId != null) {
      return '/support/tickets/${Uri.encodeComponent(ticketId)}';
    }
    final explicitRoute = _explicitRoute(data);
    if (explicitRoute != null) return explicitRoute;

    switch (kindFor(notification)) {
      case NotificationKind.video:
        return '/ai-studio/video-library';
      case NotificationKind.image:
        return '/ai-studio/generated-images';
      case NotificationKind.lead:
        final leadId = _firstValue(data, const ['lead_id', 'lead_public_id']);
        return leadId == null
            ? '/leads'
            : '/leads/detail/${Uri.encodeComponent(leadId)}';
      case NotificationKind.whatsapp:
        final chatId = _firstValue(
          data,
          const ['chat_id', 'conversation_id', 'conversation_public_id'],
        );
        return chatId == null
            ? '/whatsapp'
            : '/whatsapp/chat/${Uri.encodeComponent(chatId)}';
      case NotificationKind.marketing:
        return '/marketing/campaigns';
      case NotificationKind.billing:
        return '/billing/wallet';
      case NotificationKind.security:
        return '/more/account-security';
      case NotificationKind.support:
        return '/support/help';
      case NotificationKind.general:
        return '/dashboard';
    }
  }

  static Map<String, dynamic> _dataFor(
    Map<String, dynamic> notification,
  ) {
    final raw = notification['data'];
    return raw is Map ? Map<String, dynamic>.from(raw) : const {};
  }

  static String? _explicitRoute(Map<String, dynamic> data) {
    for (final key in const ['route', 'action_route', 'deep_link', 'url']) {
      final value = data[key]?.toString().trim();
      if (value == null || value.isEmpty) continue;

      if (value.startsWith('/') && _isSupportedPath(value)) return value;

      final uri = Uri.tryParse(value);
      // An "open in app" link (https://dhanode.com/open/...) opens the same screen as the App Link.
      final appLink = AppLinkTarget.parse(uri);
      if (appLink != null) return appLink.location;
      if (uri?.scheme.toLowerCase() == 'dhanode') {
        final route = '/${[
          if (uri!.host.isNotEmpty) uri.host,
          ...uri.pathSegments,
        ].join('/')}';
        final withQuery = uri.hasQuery ? '$route?${uri.query}' : route;
        if (_isSupportedPath(withQuery)) return withQuery;
      }
    }
    return null;
  }

  static bool _isSupportedPath(String value) {
    if (RegExp(r'(^|/)\.\.(/|$)').hasMatch(value.split('?').first)) {
      return false;
    }
    final path = Uri.tryParse(value)?.path;
    if (path == null || path.isEmpty) return false;
    return const [
      '/dashboard',
      '/leads',
      '/whatsapp',
      '/ai-studio',
      '/marketing',
      '/billing',
      '/more',
      '/support',
      '/customers',
      '/content',
      '/employees',
      '/roles',
      '/business',
      '/branches',
      '/owner',
      '/employee',
      '/settings',
      '/security',
      '/notifications',
      // Social notifications from the server (SocialNotifier, LinkedInNotifier) name these screens.
      '/linkedin',
      '/instagram',
      '/threads',
      '/social',
    ].any((prefix) => path == prefix || path.startsWith('$prefix/'));
  }

  static String? _firstValue(
    Map<String, dynamic> data,
    List<String> keys,
  ) {
    for (final key in keys) {
      final value = data[key]?.toString().trim();
      if (value != null && value.isNotEmpty) return value;
    }
    return null;
  }
}
