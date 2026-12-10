import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with TickerProviderStateMixin {
  late AnimationController _logoController;
  late AnimationController _textController;
  late Animation<double> _logoScale;
  late Animation<double> _logoOpacity;
  late Animation<double> _textOpacity;
  late Animation<Offset> _textSlide;

  @override
  void initState() {
    super.initState();
    SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.dark,
    ));

    _logoController = AnimationController(
      duration: const Duration(milliseconds: 1000),
      vsync: this,
    );
    _textController = AnimationController(
      duration: const Duration(milliseconds: 800),
      vsync: this,
    );

    _logoScale = Tween<double>(begin: 0.7, end: 1.0).animate(
      CurvedAnimation(parent: _logoController, curve: Curves.easeOutBack),
    );
    _logoOpacity = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _logoController, curve: Curves.easeIn),
    );
    _textOpacity = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _textController, curve: Curves.easeIn),
    );
    _textSlide = Tween<Offset>(
      begin: const Offset(0, 0.3),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(parent: _textController, curve: Curves.easeOutCubic),
    );

    _logoController.forward().then((_) {
      _textController.forward();
    });

    _navigateToWelcome();
  }

  Future<void> _navigateToWelcome() async {
    await Future<void>.delayed(const Duration(milliseconds: 2500));
    if (mounted) context.go('/welcome');
  }

  @override
  void dispose() {
    _logoController.dispose();
    _textController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF1F6FE),
      body: Stack(
        fit: StackFit.expand,
        children: [
          // Background soft subtle ice-blue gradient
          Container(
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [
                  Color(0xFFF8FBFF),
                  Color(0xFFE9F2FD),
                  Color(0xFFDCEBFC),
                ],
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
              ),
            ),
          ),

          // Glowing curved ribbon trails & particle sparkles
          Positioned.fill(
            child: CustomPaint(
              painter: _LuminousWavePainter(),
            ),
          ),

          // Translucent floating chat bubble silhouettes
          Positioned(
            top: 130,
            right: 80,
            child: _faintBubble(24, 0.12),
          ),
          Positioned(
            top: 260,
            left: 50,
            child: _faintBubble(20, 0.09),
          ),
          Positioned(
            top: 320,
            right: 35,
            child: _faintBubble(18, 0.08),
          ),
          Positioned(
            bottom: 230,
            left: 30,
            child: _faintBubble(22, 0.10),
          ),
          Positioned(
            bottom: 160,
            right: 70,
            child: _faintBubble(26, 0.12),
          ),

          // Center content: Large 3D Emblem + Brand Name + Tagline
          Center(
            child: ScaleTransition(
              scale: _logoScale,
              child: FadeTransition(
                opacity: _logoOpacity,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Image.asset(
                      'assets/images/dhanode_logo.png',
                      width: 120,
                      height: 120,
                      fit: BoxFit.contain,
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Dhanode',
                      style: TextStyle(
                        fontSize: 40,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF0A1435),
                        letterSpacing: -0.8,
                      ),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Click \u2022 Connect \u2022 Continue',
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF0A1435),
                        letterSpacing: 0.3,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),

          // Bottom label: AI-Powered Business Growth
          Positioned(
            bottom: 48,
            left: 0,
            right: 0,
            child: SlideTransition(
              position: _textSlide,
              child: FadeTransition(
                opacity: _textOpacity,
                child: const Text(
                  'AI-Powered Business Growth',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 14,
                    color: Color(0xFF4A5568),
                    fontWeight: FontWeight.w500,
                    letterSpacing: 0.2,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  static Widget _faintBubble(double size, double opacity) {
    return Container(
      width: size,
      height: size * 0.8,
      decoration: BoxDecoration(
        color: const Color(0xFF0066FF).withValues(alpha: opacity),
        borderRadius: BorderRadius.circular(size * 0.4),
      ),
      child: Center(
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            _dot(size * 0.12),
            SizedBox(width: size * 0.1),
            _dot(size * 0.12),
            SizedBox(width: size * 0.1),
            _dot(size * 0.12),
          ],
        ),
      ),
    );
  }

  static Widget _dot(double size) {
    return Container(
      width: size,
      height: size,
      decoration: const BoxDecoration(
        color: Colors.white70,
        shape: BoxShape.circle,
      ),
    );
  }
}

class _LuminousWavePainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    // Flowing luminous ribbons from top-right sweeping across to bottom-left
    final ribbons = [
      _RibbonData(
        start: Offset(size.width * 0.95, -20),
        c1: Offset(size.width * 0.70, size.height * 0.25),
        c2: Offset(size.width * 0.30, size.height * 0.50),
        end: Offset(-30, size.height * 0.75),
        color: const Color(0xFF38BDF8).withValues(alpha: 0.35),
        strokeWidth: 2.2,
      ),
      _RibbonData(
        start: Offset(size.width * 1.05, 40),
        c1: Offset(size.width * 0.78, size.height * 0.32),
        c2: Offset(size.width * 0.38, size.height * 0.58),
        end: Offset(-20, size.height * 0.82),
        color: const Color(0xFF60A5FA).withValues(alpha: 0.30),
        strokeWidth: 1.8,
      ),
      _RibbonData(
        start: Offset(size.width * 0.88, -40),
        c1: Offset(size.width * 0.62, size.height * 0.20),
        c2: Offset(size.width * 0.22, size.height * 0.45),
        end: Offset(-40, size.height * 0.68),
        color: const Color(0xFF0066FF).withValues(alpha: 0.22),
        strokeWidth: 2.5,
      ),
      _RibbonData(
        start: Offset(size.width * 0.75, size.height * 0.40),
        c1: Offset(size.width * 0.60, size.height * 0.65),
        c2: Offset(size.width * 0.40, size.height * 0.85),
        end: Offset(size.width * 0.20, size.height + 40),
        color: const Color(0xFF38BDF8).withValues(alpha: 0.25),
        strokeWidth: 1.6,
      ),
    ];

    for (final r in ribbons) {
      final paint = Paint()
        ..color = r.color
        ..strokeWidth = r.strokeWidth
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round;

      final path = Path()
        ..moveTo(r.start.dx, r.start.dy)
        ..cubicTo(r.c1.dx, r.c1.dy, r.c2.dx, r.c2.dy, r.end.dx, r.end.dy);

      canvas.drawPath(path, paint);
    }

    // Glowing particle sparks & stars
    _drawSpark(canvas, Offset(size.width * 0.78, size.height * 0.18), 7,
        const Color(0xFF38BDF8));
    _drawSpark(canvas, Offset(size.width * 0.45, size.height * 0.38), 6,
        const Color(0xFF60A5FA));
    _drawSpark(canvas, Offset(size.width * 0.22, size.height * 0.58), 8,
        const Color(0xFF0066FF));
    _drawSpark(canvas, Offset(size.width * 0.35, size.height * 0.76), 6,
        const Color(0xFF38BDF8));
    _drawSpark(canvas, Offset(size.width * 0.68, size.height * 0.70), 7,
        const Color(0xFF60A5FA));
    _drawSpark(canvas, Offset(size.width * 0.85, size.height * 0.85), 5,
        const Color(0xFF0066FF));

    // Glowing subtle dots
    final dotPaint = Paint()..style = PaintingStyle.fill;
    dotPaint.color = const Color(0xFF38BDF8).withValues(alpha: 0.6);
    canvas.drawCircle(
        Offset(size.width * 0.62, size.height * 0.28), 3.0, dotPaint);
    canvas.drawCircle(
        Offset(size.width * 0.28, size.height * 0.52), 2.5, dotPaint);
    canvas.drawCircle(
        Offset(size.width * 0.50, size.height * 0.80), 3.0, dotPaint);
  }

  void _drawSpark(Canvas canvas, Offset offset, double radius, Color color) {
    // Soft outer glow
    final glowPaint = Paint()
      ..color = color.withValues(alpha: 0.35)
      ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 4);
    canvas.drawCircle(offset, radius * 0.8, glowPaint);

    // 4-point star sparkle
    final paint = Paint()
      ..color = color.withValues(alpha: 0.9)
      ..style = PaintingStyle.fill;

    final path = Path();
    path.moveTo(offset.dx, offset.dy - radius);
    path.quadraticBezierTo(
        offset.dx, offset.dy, offset.dx + radius, offset.dy);
    path.quadraticBezierTo(
        offset.dx, offset.dy, offset.dx, offset.dy + radius);
    path.quadraticBezierTo(
        offset.dx, offset.dy, offset.dx - radius, offset.dy);
    path.quadraticBezierTo(
        offset.dx, offset.dy, offset.dx, offset.dy - radius);
    canvas.drawPath(path, paint);

    // Bright center core
    final corePaint = Paint()..color = Colors.white;
    canvas.drawCircle(offset, radius * 0.25, corePaint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class _RibbonData {
  final Offset start;
  final Offset c1;
  final Offset c2;
  final Offset end;
  final Color color;
  final double strokeWidth;

  const _RibbonData({
    required this.start,
    required this.c1,
    required this.c2,
    required this.end,
    required this.color,
    required this.strokeWidth,
  });
}
