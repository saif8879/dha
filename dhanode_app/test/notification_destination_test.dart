import 'package:dhanode_app/features/more/presentation/notification_destination.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('NotificationDestination', () {
    test('uses a supported explicit route before type fallback', () {
      final item = <String, dynamic>{
        'type': 'ai_video_generation_complete',
        'data': <String, dynamic>{
          'route': '/ai-studio/generated-images?source=notification',
        },
      };

      expect(
        NotificationDestination.routeFor(item),
        '/ai-studio/generated-images?source=notification',
      );
    });

    test('routes new and legacy image notifications to image library', () {
      expect(
        NotificationDestination.routeFor(<String, dynamic>{
          'type': 'ai_generation_scheduled_complete',
          'data': <String, dynamic>{'media_type': 'image'},
        }),
        '/ai-studio/generated-images',
      );
      expect(
        NotificationDestination.routeFor(<String, dynamic>{
          'type': 'ai_generation_scheduled_complete',
          'data': <String, dynamic>{
            'message': 'Ai image generation is now in your library.',
          },
        }),
        '/ai-studio/generated-images',
      );
    });

    test('routes new and legacy video notifications to video library', () {
      for (final item in <Map<String, dynamic>>[
        <String, dynamic>{
          'type': 'ai_video_generation_complete',
          'data': <String, dynamic>{},
        },
        <String, dynamic>{
          'type': 'ai_generation_scheduled_complete',
          'data': <String, dynamic>{
            'message': 'Ai video generation is now in your library.',
          },
        },
      ]) {
        expect(
          NotificationDestination.routeFor(item),
          '/ai-studio/video-library',
        );
      }
    });

    test('opens a particular lead or WhatsApp conversation when id exists', () {
      expect(
        NotificationDestination.routeFor(<String, dynamic>{
          'type': 'lead.created',
          'data': <String, dynamic>{'lead_id': 'lead/42'},
        }),
        '/leads/detail/lead%2F42',
      );
      expect(
        NotificationDestination.routeFor(<String, dynamic>{
          'type': 'whatsapp.message.received',
          'data': <String, dynamic>{'conversation_id': 'chat-8'},
        }),
        '/whatsapp/chat/chat-8',
      );
    });

    test('supports Dhanode deep links but rejects external and unsafe paths',
        () {
      expect(
        NotificationDestination.routeFor(<String, dynamic>{
          'type': 'general',
          'data': <String, dynamic>{
            'deep_link': 'dhanode://billing/wallet?from=push',
          },
        }),
        '/billing/wallet?from=push',
      );
      expect(
        NotificationDestination.routeFor(<String, dynamic>{
          'type': 'general',
          'data': <String, dynamic>{'url': 'https://example.com/phishing'},
        }),
        '/dashboard',
      );
      expect(
        NotificationDestination.routeFor(<String, dynamic>{
          'type': 'general',
          'data': <String, dynamic>{'route': '/more/../security'},
        }),
        '/dashboard',
      );
    });

    test('opens the social screens the server names, and our App Links', () {
      for (final route in ['/linkedin', '/instagram', '/threads', '/social']) {
        expect(
          NotificationDestination.routeFor(<String, dynamic>{
            'type': 'general',
            'data': <String, dynamic>{'route': route},
          }),
          route,
        );
      }
      expect(
        NotificationDestination.routeFor(<String, dynamic>{
          'type': 'general',
          'data': <String, dynamic>{
            'url': 'https://dhanode.com/open/integrations/meta-ads',
          },
        }),
        '/marketing/social-accounts',
      );
    });
  });
}
