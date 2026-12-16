/// Aspect ratio rules of the video generator, kept apart from the screen so they can be tested.
class VideoRatioRules {
  const VideoRatioRules._();

  /// Seedance: a start or end frame works only with Adaptive (the image's own shape).
  /// The server says so in `frames_need_adaptive`; older servers: the model code.
  static bool framesNeedAdaptive(
      Map<String, dynamic> capabilities, String modelCode) {
    final flag = capabilities['frames_need_adaptive'];
    return flag is bool ? flag : modelCode.contains('seedance');
  }

  /// The ratios to offer, spelled the way requests send them ("Adaptive " becomes "adaptive"),
  /// with Adaptive added wherever start/end frames need it.
  static List<String> supported(Map<String, dynamic> capabilities,
      String modelCode, List<String> fallback) {
    final raw = capabilities['ratios'];
    final ratios = (raw is List ? raw : const [])
        .map((ratio) => ratio.toString().trim().toLowerCase())
        .where((ratio) => ratio.isNotEmpty)
        .toSet()
        .toList();
    final offered = ratios.isEmpty ? [...fallback] : ratios;
    if (framesNeedAdaptive(capabilities, modelCode) &&
        !offered.contains('adaptive')) {
      offered.add('adaptive');
    }
    return offered;
  }

  /// True while a start/end frame fixes the ratio to Adaptive. Any-frame references
  /// and a Brand Ambassador are references, not frames, so any ratio works with them.
  static bool forceAdaptive({
    required Map<String, dynamic> capabilities,
    required String modelCode,
    required bool hasFrame,
    required String inputMode,
    required bool usesAmbassador,
  }) =>
      hasFrame &&
      inputMode != 'any_frame' &&
      !usesAmbassador &&
      framesNeedAdaptive(capabilities, modelCode);
}
