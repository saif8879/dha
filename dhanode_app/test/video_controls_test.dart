import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/core/models/business_model.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/core/tenant/tenant_notifier.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/ai_video_generator_screen.dart';

class _VideoTenant extends TenantNotifier {
  _VideoTenant() {
    final business = BusinessModel(id: 'business', name: 'Test business');
    state =
        TenantState(activeBusiness: business, availableBusinesses: [business]);
  }
}

void main() {
  testWidgets(
      'duration slider follows capabilities and camera defaults to prompt',
      (tester) async {
    tester.view.physicalSize = const Size(390, 850);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    ApiClient().rawDio.interceptors.clear();
    ApiClient().rawDio.interceptors.add(InterceptorsWrapper(onRequest: (r, h) {
      h.resolve(Response(requestOptions: r, statusCode: 200, data: {
        'success': true,
        'data': {
          'models': [
            {
              'id': 1,
              'name': 'Seedance 2.5',
              'code': 'seedance-2.5',
              'available': true,
              'credits': 10,
              'capabilities': {
                'modes': ['standard'],
                'ratios': ['16:9', '9:16'],
                'durations': List.generate(27, (index) => index + 4),
                'auto_duration': true,
                'resolutions': ['720p', '1080p'],
                'audio': true,
                'duration_by_resolution': {},
                'audio_control': 'native',
              }
            },
            {
              'id': 2,
              'name': 'Omni Flash 1.1 Ext',
              'code': 'gemini-omni-1.1-flash-ext',
              'available': true,
              'credits': 10,
              'capabilities': {
                'modes': ['standard'],
                'ratios': ['16:9', '9:16'],
                'durations': [4, 6, 8, 10],
                'resolutions': ['360p', '720p', '1080p', '4k'],
                'auto_duration': false,
                'audio': true,
              }
            },
          ],
          'default_model_id': 1,
          'wallet_balance': 100,
          'training_gate': {'can_generate': true},
        }
      }));
    }));
    await tester.pumpWidget(ProviderScope(
      overrides: [tenantProvider.overrideWith((ref) => _VideoTenant())],
      child: const MaterialApp(home: AiVideoGeneratorScreen()),
    ));
    await tester.pumpAndSettle();
    expect(find.byKey(const ValueKey('video-duration-slider')), findsOneWidget);
    expect(find.byType(DropdownButtonFormField<int>),
        findsOneWidget); // model only
    final sliderFinder = find.byKey(const ValueKey('video-duration-slider'));
    await tester.ensureVisible(sliderFinder);
    await tester.pumpAndSettle();
    final slider = tester.widget<Slider>(sliderFinder);
    expect(slider.divisions, 26);
    slider.onChanged!(26);
    await tester.pump();
    expect(find.text('Duration: 30 seconds'), findsOneWidget);
    expect(find.text('4–30 seconds · 1-second steps'), findsOneWidget);
    final camera = find.byKey(const ValueKey('camera-from_prompt'));
    expect(camera, findsOneWidget);
    final audio = find.byType(SwitchListTile).last;
    expect(tester.widget<SwitchListTile>(audio).value, isTrue);
    tester.widget<SwitchListTile>(audio).onChanged!(false);
    await tester.pump();
    expect(tester.widget<SwitchListTile>(audio).value, isFalse);

    final auto = find.byKey(const ValueKey('video-auto-duration'));
    tester.widget<SwitchListTile>(auto).onChanged!(true);
    await tester.pump();
    expect(find.text('Duration: Auto (4–30 seconds)'), findsOneWidget);
    expect(tester.widget<Slider>(sliderFinder).onChanged, isNull);
    tester.widget<SwitchListTile>(auto).onChanged!(false);
    await tester.pump();
    final prompt = tester.widget<TextField>(find.byType(TextField)).controller!;
    prompt.text = 'My original prompt';
    tester
        .widget<DropdownButtonFormField<String>>(camera)
        .onChanged!('360_orbit');
    await tester.pump();
    expect(prompt.text, 'My original prompt');
    tester
        .widget<TextButton>(find.byKey(const ValueKey('insert-camera-prompt')))
        .onPressed!();
    await tester.pump();
    expect(prompt.text, contains('Camera direction: 360 orbit.'));
    expect(find.byKey(const ValueKey('camera-from_prompt')), findsOneWidget);

    // Seedance supports every 4–30-second value at all three quality tiers.
    final resolution = find.byWidgetPredicate((widget) =>
        widget is DropdownButtonFormField<String> &&
        widget.decoration.labelText == 'Resolution');
    tester
        .widget<DropdownButtonFormField<String>>(resolution)
        .onChanged!('1080p');
    await tester.pumpAndSettle();
    expect(find.text('Duration: 30 seconds'), findsOneWidget);
    expect(sliderFinder, findsOneWidget);
    expect(find.byKey(const ValueKey('video-duration-fixed')), findsNothing);

    // Omni Ext cannot retain Seedance's 30s duration.
    tester
        .widget<DropdownButtonFormField<int>>(
            find.byType(DropdownButtonFormField<int>))
        .onChanged!(2);
    await tester.pumpAndSettle();
    expect(find.text('Duration: 4 seconds'), findsOneWidget);
    expect(tester.widget<Slider>(sliderFinder).divisions, 3);
    expect(find.byKey(const ValueKey('video-auto-duration')), findsNothing);
    expect(sliderFinder, findsOneWidget);

    tester
        .widget<DropdownButtonFormField<int>>(
            find.byType(DropdownButtonFormField<int>))
        .onChanged!(1);
    await tester.pumpAndSettle();
    expect(find.text('Duration: 4 seconds'), findsOneWidget);
    expect(sliderFinder, findsOneWidget);
    expect(find.byKey(const ValueKey('video-duration-fixed')), findsNothing);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });
}
