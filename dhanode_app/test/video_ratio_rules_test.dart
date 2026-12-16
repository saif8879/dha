import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/features/ai_studio/data/video_ratio_rules.dart';

void main() {
  const fallback = ['16:9', '9:16'];

  test('ratios are offered the way requests send them, Adaptive always for Seedance', () {
    expect(
        VideoRatioRules.supported({
          'ratios': ['16:9', ' Adaptive ', '9:16', '16:9']
        }, 'seedance-2.5', fallback),
        ['16:9', 'adaptive', '9:16']);
    // A Seedance model saved without Adaptive still offers it.
    expect(
        VideoRatioRules.supported({
          'ratios': ['16:9', '9:16'],
          'frames_need_adaptive': true
        }, 'seedance-2.0', fallback),
        ['16:9', '9:16', 'adaptive']);
    expect(
        VideoRatioRules.supported({
          'ratios': ['16:9', '1:1']
        }, 'kling-v4', fallback),
        ['16:9', '1:1']);
    expect(VideoRatioRules.supported({}, 'kling-v4', fallback), fallback);
  });

  test('the server flag decides, the model code only for older servers', () {
    expect(VideoRatioRules.framesNeedAdaptive({'frames_need_adaptive': false}, 'seedance-x'), isFalse);
    expect(VideoRatioRules.framesNeedAdaptive({'frames_need_adaptive': true}, 'wan3.0-video'), isTrue);
    expect(VideoRatioRules.framesNeedAdaptive({}, 'seedance-2-5-flash'), isTrue);
    expect(VideoRatioRules.framesNeedAdaptive({}, 'veo3.1-fast-official'), isFalse);
  });

  test('only a Seedance start or end frame fixes the ratio to Adaptive', () {
    bool force({String code = 'seedance-2.5', bool frame = true, String mode = 'standard', bool ambassador = false}) =>
        VideoRatioRules.forceAdaptive(
            capabilities: const {}, modelCode: code, hasFrame: frame, inputMode: mode, usesAmbassador: ambassador);

    expect(force(), isTrue);
    expect(force(mode: 'start_end'), isTrue);
    expect(force(frame: false), isFalse);
    expect(force(mode: 'any_frame'), isFalse);
    expect(force(ambassador: true), isFalse);
    expect(force(code: 'kling-v4'), isFalse);
  });
}
