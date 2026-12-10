import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

enum VideoModelBrand { veo, seedance, kling, grok, minimax, generic }

VideoModelBrand videoModelBrandFor(Map<String, dynamic> model) {
  final identity = [
    model['code'],
    model['name'],
    model['provider'],
  ].whereType<Object>().join(' ').toLowerCase();

  if (identity.contains('seedance') || identity.contains('bytedance')) {
    return VideoModelBrand.seedance;
  }
  if (identity.contains('kling')) return VideoModelBrand.kling;
  if (identity.contains('grok') || identity.contains('xai')) {
    return VideoModelBrand.grok;
  }
  if (identity.contains('minimax') || identity.contains('hailuo')) {
    return VideoModelBrand.minimax;
  }
  if (identity.contains('veo') || identity.contains('omni')) {
    return VideoModelBrand.veo;
  }
  return VideoModelBrand.generic;
}

class VideoModelLogo extends StatelessWidget {
  const VideoModelLogo({
    super.key,
    required this.model,
    this.size = 28,
  });

  final Map<String, dynamic> model;
  final double size;

  @override
  Widget build(BuildContext context) {
    final brand = videoModelBrandFor(model);

    return Semantics(
      label: '${_brandName(brand)} logo',
      image: true,
      child: Container(
        width: size,
        height: size,
        padding: EdgeInsets.all(size * .16),
        decoration: BoxDecoration(
          color: _background(brand),
          borderRadius: BorderRadius.circular(size * .28),
          border: Border.all(color: const Color(0x1A071D46)),
        ),
        child: _asset(brand),
      ),
    );
  }

  Widget _asset(VideoModelBrand brand) {
    const svgPaths = {
      VideoModelBrand.veo: 'assets/images/video_models/google.svg',
      VideoModelBrand.seedance: 'assets/images/video_models/bytedance.svg',
    };
    final svgPath = svgPaths[brand];
    if (svgPath != null) {
      return SvgPicture.asset(svgPath, fit: BoxFit.contain);
    }

    const imagePaths = {
      VideoModelBrand.kling: 'assets/images/video_models/kling.png',
      VideoModelBrand.grok: 'assets/images/video_models/xai.png',
      VideoModelBrand.minimax: 'assets/images/video_models/minimax_hailuo.png',
    };
    final imagePath = imagePaths[brand];
    if (imagePath != null) {
      return Image.asset(
        imagePath,
        fit: BoxFit.contain,
        errorBuilder: (_, __, ___) => const Icon(
          Icons.movie_filter_rounded,
          color: Color(0xFF0D6EFD),
        ),
      );
    }

    return const Icon(
      Icons.movie_filter_rounded,
      color: Color(0xFF0D6EFD),
    );
  }

  Color _background(VideoModelBrand brand) => switch (brand) {
        VideoModelBrand.veo => const Color(0xFFF4F8FF),
        VideoModelBrand.seedance => const Color(0xFFF7F7FA),
        VideoModelBrand.kling => const Color(0xFFF2FBFA),
        VideoModelBrand.grok => Colors.white,
        VideoModelBrand.minimax => const Color(0xFFFFF5F5),
        VideoModelBrand.generic => const Color(0xFFEAF2FF),
      };

  String _brandName(VideoModelBrand brand) => switch (brand) {
        VideoModelBrand.veo => 'Google Veo',
        VideoModelBrand.seedance => 'ByteDance Seedance',
        VideoModelBrand.kling => 'Kling AI',
        VideoModelBrand.grok => 'xAI Grok',
        VideoModelBrand.minimax => 'MiniMax Hailuo',
        VideoModelBrand.generic => 'Video model',
      };
}
