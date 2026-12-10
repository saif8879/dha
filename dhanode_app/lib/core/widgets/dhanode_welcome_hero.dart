import 'dart:math' as math;
import 'package:flutter/material.dart';

class DhanodeWelcomeHero extends StatelessWidget {
  const DhanodeWelcomeHero({super.key});

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 310,
      width: 360,
      child: Stack(
        alignment: Alignment.center,
        clipBehavior: Clip.none,
        children: [
          // Background soft radial aura
          Positioned.fill(
            child: Center(
              child: Container(
                width: 280,
                height: 280,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: RadialGradient(
                    colors: [
                      const Color(0xFF38BDF8).withValues(alpha: 0.14),
                      const Color(0xFF60A5FA).withValues(alpha: 0.04),
                      Colors.transparent,
                    ],
                  ),
                ),
              ),
            ),
          ),

          // Radiating dotted curved connection lines & sparkles
          Positioned.fill(
            child: CustomPaint(
              painter: _HeroDottedCurvesPainter(),
            ),
          ),

          // Top-Left: WhatsApp Message Card with Avatar
          Positioned(
            top: 10,
            left: 14,
            child: _buildGlassCard(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const CircleAvatar(
                    radius: 17,
                    backgroundColor: Color(0xFFFFEDD5),
                    child: Icon(Icons.face_3_rounded,
                        color: Color(0xFFEA580C), size: 22),
                  ),
                  const SizedBox(width: 8),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 58,
                        height: 7,
                        decoration: BoxDecoration(
                          color: const Color(0xFF93C5FD),
                          borderRadius: BorderRadius.circular(4),
                        ),
                      ),
                      const SizedBox(height: 5),
                      Container(
                        width: 42,
                        height: 6,
                        decoration: BoxDecoration(
                          color: const Color(0xFFBFDBFE),
                          borderRadius: BorderRadius.circular(3),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(width: 8),
                  Container(
                    width: 22,
                    height: 22,
                    decoration: const BoxDecoration(
                      color: Color(0xFF25D366),
                      shape: BoxShape.circle,
                    ),
                    child: const Center(
                      child: Icon(Icons.chat_bubble_rounded,
                          color: Colors.white, size: 12),
                    ),
                  ),
                ],
              ),
            ),
          ),

          // Top-Right: Customer Avatar with Chat Bubble
          Positioned(
            top: 14,
            right: 28,
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding: const EdgeInsets.all(2),
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(color: Colors.white, width: 2),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.05),
                        blurRadius: 6,
                      ),
                    ],
                  ),
                  child: const CircleAvatar(
                    radius: 18,
                    backgroundColor: Color(0xFFE0E7FF),
                    child: Icon(Icons.person_rounded,
                        color: Color(0xFF4F46E5), size: 24),
                  ),
                ),
                const SizedBox(width: 6),
                _buildGlassCard(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  borderRadius: 12,
                  child: const Icon(
                    Icons.more_horiz_rounded,
                    color: Color(0xFF60A5FA),
                    size: 18,
                  ),
                ),
              ],
            ),
          ),

          // Mid-Left: Customer Avatar with Message Bubble
          Positioned(
            top: 125,
            left: 12,
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding: const EdgeInsets.all(2),
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(color: Colors.white, width: 2),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.05),
                        blurRadius: 6,
                      ),
                    ],
                  ),
                  child: const CircleAvatar(
                    radius: 18,
                    backgroundColor: Color(0xFFDBEAFE),
                    child: Icon(Icons.person_rounded,
                        color: Color(0xFF2563EB), size: 24),
                  ),
                ),
                const SizedBox(width: 6),
                _buildGlassCard(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
                  borderRadius: 10,
                  child: const Icon(
                    Icons.more_horiz_rounded,
                    color: Color(0xFF94A3B8),
                    size: 16,
                  ),
                ),
              ],
            ),
          ),

          // Mid-Right: "New Lead" Card
          Positioned(
            top: 118,
            right: 14,
            child: _buildGlassCard(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: 26,
                    height: 26,
                    decoration: const BoxDecoration(
                      color: Color(0xFF0066FF),
                      shape: BoxShape.circle,
                    ),
                    child: const Center(
                      child: Icon(Icons.person_rounded,
                          color: Colors.white, size: 16),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Text(
                        'New Lead',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: Color(0xFF0F172A),
                        ),
                      ),
                      const SizedBox(height: 3),
                      Container(
                        width: 48,
                        height: 4,
                        decoration: BoxDecoration(
                          color: const Color(0xFFCBD5E1),
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),

          // Central AI Glowing Hub
          Container(
            width: 78,
            height: 78,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              gradient: const LinearGradient(
                colors: [Color(0xFF00D2FF), Color(0xFF0066FF)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF0066FF).withValues(alpha: 0.45),
                  blurRadius: 28,
                  spreadRadius: 6,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Center(
              child: Container(
                width: 66,
                height: 66,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  border: Border.all(
                    color: Colors.white.withValues(alpha: 0.45),
                    width: 2,
                  ),
                ),
                child: const Center(
                  child: Text(
                    'AI',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 24,
                      fontWeight: FontWeight.w900,
                      letterSpacing: 1.2,
                    ),
                  ),
                ),
              ),
            ),
          ),

          // Bottom Left: SaaS CRM Laptop Mockup
          Positioned(
            bottom: 4,
            left: 45,
            child: _buildLaptopDashboard(),
          ),

          // Bottom Right: Growth Analytics Card
          Positioned(
            bottom: 12,
            right: 32,
            child: _buildGlassCard(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Rising Trend Line + Bars
                  SizedBox(
                    width: 66,
                    height: 48,
                    child: Stack(
                      children: [
                        // Background Bars
                        Positioned(
                          bottom: 0,
                          left: 0,
                          right: 0,
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              _buildBar(14, const Color(0xFFDBEAFE)),
                              _buildBar(22, const Color(0xFFBFDBFE)),
                              _buildBar(32, const Color(0xFF93C5FD)),
                              _buildBar(42, const Color(0xFF60A5FA)),
                            ],
                          ),
                        ),
                        // Overlay Zig-zag Line
                        CustomPaint(
                          size: const Size(66, 48),
                          painter: _AnalyticsLinePainter(),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  static Widget _buildLaptopDashboard() {
    return Container(
      width: 154,
      height: 96,
      decoration: BoxDecoration(
        color: const Color(0xFF1E293B),
        borderRadius: BorderRadius.circular(10),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.18),
            blurRadius: 18,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Stack(
        children: [
          // Laptop Screen Interior
          Positioned(
            top: 4,
            left: 4,
            right: 4,
            bottom: 10,
            child: Container(
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(6),
              ),
              padding: const EdgeInsets.all(5),
              child: Row(
                children: [
                  // Sidebar
                  Container(
                    width: 24,
                    decoration: BoxDecoration(
                      color: const Color(0xFF0F172A),
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                      children: List.generate(
                        4,
                        (i) => Container(
                          width: 8,
                          height: 8,
                          decoration: BoxDecoration(
                            color: i == 0
                                ? const Color(0xFF38BDF8)
                                : const Color(0xFF475569),
                            shape: BoxShape.circle,
                          ),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 5),
                  // Dashboard Body
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Header bar
                        Row(
                          children: [
                            Container(
                              width: 38,
                              height: 5,
                              decoration: BoxDecoration(
                                color: const Color(0xFF0284C7),
                                borderRadius: BorderRadius.circular(3),
                              ),
                            ),
                            const Spacer(),
                            Container(
                              width: 10,
                              height: 5,
                              decoration: BoxDecoration(
                                color: const Color(0xFFBAE6FD),
                                borderRadius: BorderRadius.circular(2),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        // Content rows
                        _dashRow(const Color(0xFFE2E8F0), 55),
                        const SizedBox(height: 4),
                        _dashRow(const Color(0xFFE2E8F0), 45),
                        const SizedBox(height: 4),
                        _dashRow(const Color(0xFF93C5FD), 65),
                        const SizedBox(height: 4),
                        _dashRow(const Color(0xFFE2E8F0), 38),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
          // Laptop Keyboard Base Lip
          Positioned(
            bottom: 0,
            left: 0,
            right: 0,
            height: 10,
            child: Container(
              decoration: const BoxDecoration(
                color: Color(0xFF334155),
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(8)),
              ),
              child: Center(
                child: Container(
                  width: 32,
                  height: 3,
                  decoration: BoxDecoration(
                    color: const Color(0xFF64748B),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  static Widget _dashRow(Color color, double width) {
    return Container(
      width: width,
      height: 5,
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(2.5),
      ),
    );
  }

  static Widget _buildBar(double height, Color color) {
    return Container(
      width: 10,
      height: height,
      decoration: BoxDecoration(
        color: color,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(3)),
      ),
    );
  }

  static Widget _buildGlassCard({
    required Widget child,
    EdgeInsetsGeometry padding = const EdgeInsets.all(8),
    double borderRadius = 14.0,
  }) {
    return Container(
      padding: padding,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(color: const Color(0xFFE2E8F0), width: 1),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0066FF).withValues(alpha: 0.08),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: child,
    );
  }
}

class _AnalyticsLinePainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final linePaint = Paint()
      ..color = const Color(0xFF0066FF)
      ..strokeWidth = 2.4
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    final path = Path()
      ..moveTo(4, size.height * 0.72)
      ..lineTo(20, size.height * 0.58)
      ..lineTo(38, size.height * 0.40)
      ..lineTo(56, size.height * 0.12);

    canvas.drawPath(path, linePaint);

    // Arrow tip
    final arrowPaint = Paint()
      ..color = const Color(0xFF0066FF)
      ..style = PaintingStyle.fill;
    final arrowPath = Path()
      ..moveTo(56, size.height * 0.12)
      ..lineTo(48, size.height * 0.15)
      ..lineTo(53, size.height * 0.24)
      ..close();
    canvas.drawPath(arrowPath, arrowPaint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class _HeroDottedCurvesPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);

    final linePaint = Paint()
      ..color = const Color(0xFF60A5FA).withValues(alpha: 0.45)
      ..strokeWidth = 1.4
      ..style = PaintingStyle.stroke;

    // Draw curved connecting lines to each node
    _drawCurvedLine(canvas, center, const Offset(70, 45), linePaint);
    _drawCurvedLine(canvas, center, const Offset(265, 45), linePaint);
    _drawCurvedLine(canvas, center, const Offset(65, 150), linePaint);
    _drawCurvedLine(canvas, center, const Offset(280, 140), linePaint);
    _drawCurvedLine(canvas, center, const Offset(120, 240), linePaint);
    _drawCurvedLine(canvas, center, const Offset(260, 230), linePaint);

    // Four-point sparkles (stars)
    _drawSparkle(canvas, const Offset(80, 110), 5, const Color(0xFF38BDF8));
    _drawSparkle(canvas, const Offset(270, 85), 6, const Color(0xFF60A5FA));
    _drawSparkle(canvas, const Offset(195, 45), 4, const Color(0xFF38BDF8));
    _drawSparkle(canvas, const Offset(230, 195), 5, const Color(0xFF0066FF));
  }

  void _drawCurvedLine(
      Canvas canvas, Offset p1, Offset p2, Paint paint) {
    final mid = Offset((p1.dx + p2.dx) / 2, (p1.dy + p2.dy) / 2 - 12);
    final path = Path()
      ..moveTo(p1.dx, p1.dy)
      ..quadraticBezierTo(mid.dx, mid.dy, p2.dx, p2.dy);
    canvas.drawPath(path, paint);
  }

  void _drawSparkle(
      Canvas canvas, Offset offset, double radius, Color color) {
    final paint = Paint()
      ..color = color.withValues(alpha: 0.8)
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
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
