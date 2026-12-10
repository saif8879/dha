import 'package:dio/dio.dart';
import 'package:dhanode_app/core/auth/auth_notifier.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/models/user_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/core/theme/app_colors.dart';
import 'package:dhanode_app/core/theme/app_theme.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/ai_video_generator_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

class _VideoTenant extends TenantNotifier {
  _VideoTenant() {
    final business = BusinessModel(id: 'demo', name: 'Demo business');
    state =
        TenantState(activeBusiness: business, availableBusinesses: [business]);
  }
}

void main() {
  for (final width in [360.0, 430.0]) {
    testWidgets('video controls and gallery fit a $width logical-pixel phone',
        (tester) async {
      tester.view.physicalSize = Size(width, 800);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);

      final dio = ApiClient().rawDio;
      final originalInterceptors = dio.interceptors.toList();
      dio.interceptors.clear();
      dio.interceptors.add(InterceptorsWrapper(onRequest: (request, handler) {
        handler
            .resolve(Response(requestOptions: request, statusCode: 200, data: {
          'success': true,
          'data': request.path.endsWith('generated-images')
              ? []
              : {
                  'wallet_balance': 500,
                  'default_model_id': 1,
                  'models': [
                    {
                      'id': 1,
                      'name': 'Veo 3.1 Fast',
                      'code': 'veo3.1-fast',
                      'credits': 20,
                      'capabilities': {
                        'audio': true,
                        'modes': ['standard', 'references'],
                        'resolutions': ['720p', '1080p']
                      }
                    },
                    {
                      'id': 2,
                      'name': 'Seedance 2.5',
                      'code': 'seedance-2.5',
                      'credits': 30,
                      'capabilities': {
                        'audio': false,
                        'modes': ['standard'],
                        'resolutions': ['720p']
                      }
                    },
                  ],
                },
        }));
      }));
      addTearDown(() {
        dio.interceptors.clear();
        dio.interceptors.addAll(originalInterceptors);
      });

      await tester.pumpWidget(ProviderScope(
          overrides: [
            tenantProvider.overrideWith((ref) => _VideoTenant()),
            authProvider.overrideWith((ref) => AuthNotifier(
                checkAuthOnInit: false,
                initialState: AuthState(
                    user: UserModel(
                        id: 'demo', permissions: ['videos.create'])))),
          ],
          child: MaterialApp(
              theme: DhanodeTheme.lightTheme,
              home: const AiVideoGeneratorScreen())));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
      expect(tester.widget<Scaffold>(find.byType(Scaffold)).backgroundColor,
          DhanodeColors.lightBackground);

      await tester.tap(find.text('Product Image / Start Frame'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Choose from Dhanode gallery'));
      await tester.pumpAndSettle();
      expect(find.text('No generated images available'), findsOneWidget);
      expect(tester.takeException(), isNull);
      await tester.tap(find.byIcon(Icons.close_rounded));
      await tester.pumpAndSettle();

      await tester.ensureVisible(find.byType(TextField));
      await tester.enterText(find.byType(TextField),
          'Show my product on a bright studio background.');
      await tester.testTextInput.receiveAction(TextInputAction.done);
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.byKey(const ValueKey('model-1')));
      await tester.tap(find.byKey(const ValueKey('model-1')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Seedance 2.5 · 30 credits').last);
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);

      await tester.ensureVisible(find.text('Audio / music'));
      await tester.pumpAndSettle();
      expect(
          find.text('Audio is not available for this model.'), findsOneWidget);
      expect(tester.widget<TextField>(find.byType(TextField)).controller!.text,
          'Show my product on a bright studio background.');
      await tester.ensureVisible(find.text('Generate Video · 30 cr'));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
    });
  }
}
