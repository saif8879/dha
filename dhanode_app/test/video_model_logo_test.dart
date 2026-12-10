import 'dart:io';

import 'package:dhanode_app/features/ai_studio/presentation/widgets/video_model_logo.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('maps every configured APIMart video model to its provider brand', () {
    expect(
      videoModelBrandFor({'code': 'veo3.1-fast', 'provider': 'omni'}),
      VideoModelBrand.veo,
    );
    expect(
      videoModelBrandFor({'code': 'seedance-2.5'}),
      VideoModelBrand.seedance,
    );
    expect(
      videoModelBrandFor({'code': 'seedance-2.0'}),
      VideoModelBrand.seedance,
    );
    expect(
      videoModelBrandFor({'code': 'kling-v3-omni'}),
      VideoModelBrand.kling,
    );
    expect(
      videoModelBrandFor({'code': 'grok-imagine-1.5-video-apimart'}),
      VideoModelBrand.grok,
    );
    expect(
      videoModelBrandFor({'code': 'MiniMax-Hailuo-2.3'}),
      VideoModelBrand.minimax,
    );
    expect(
      videoModelBrandFor({'code': 'future-video-model'}),
      VideoModelBrand.generic,
    );
  });

  test('video scheduling is removed without removing image scheduling', () {
    final videoSource = File(
      'lib/features/ai_studio/presentation/screens/ai_video_generator_screen.dart',
    ).readAsStringSync();
    final imageSource = File(
      'lib/features/ai_studio/presentation/screens/ai_studio_screens.dart',
    ).readAsStringSync();

    expect(videoSource, isNot(contains('GenerationScheduleCard(')));
    expect(videoSource, isNot(contains('scheduledAt:')));
    expect(videoSource, contains("'Generate Video'"));
    expect(imageSource, contains('GenerationScheduleCard('));
  });

  testWidgets('all bundled provider logos render without asset errors',
      (tester) async {
    const models = [
      {'code': 'veo3.1-fast'},
      {'code': 'seedance-2.5'},
      {'code': 'seedance-2.0'},
      {'code': 'kling-v3-omni'},
      {'code': 'grok-imagine-1.5-video-apimart'},
      {'code': 'MiniMax-Hailuo-2.3'},
    ];

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Wrap(
            children: [
              for (final model in models) VideoModelLogo(model: model),
            ],
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(VideoModelLogo), findsNWidgets(models.length));
    expect(tester.takeException(), isNull);
  });
}
