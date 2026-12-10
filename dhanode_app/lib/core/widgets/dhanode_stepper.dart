import 'package:flutter/material.dart';

/// Reusable connected circular stepper widget matching Dhanode onboarding designs:
/// (1) -------- (2) -------- (3) -------- (4)
/// Completed steps have a blue circle with a checkmark or blue number.
/// Active step has a vibrant blue solid circle with a bold white number.
/// Upcoming steps have a light gray circle with a subtle gray number.
class DhanodeStepper extends StatelessWidget {
  final int currentStep;
  final int totalSteps;
  final double circleSize;

  const DhanodeStepper({
    super.key,
    required this.currentStep,
    this.totalSteps = 4,
    this.circleSize = 28.0,
  });

  @override
  Widget build(BuildContext context) {
    const activeColor = Color(0xFF0066FF);
    const inactiveColor = Color(0xFFCBD5E1);
    const inactiveTextColor = Color(0xFF94A3B8);

    return SizedBox(
      height: circleSize + 8,
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: List.generate(totalSteps * 2 - 1, (index) {
          if (index.isOdd) {
            // Connecting line
            final stepBefore = (index ~/ 2) + 1;
            final isCompletedLine = stepBefore < currentStep;
            return Expanded(
              child: Container(
                height: 2.0,
                color: isCompletedLine ? activeColor : const Color(0xFFE2E8F0),
              ),
            );
          }

          // Step circle node
          final stepIndex = (index ~/ 2) + 1;
          final isCompleted = stepIndex < currentStep;
          final isActive = stepIndex == currentStep;

          if (isCompleted) {
            // Completed state: Solid blue with white checkmark
            return Container(
              width: circleSize,
              height: circleSize,
              decoration: const BoxDecoration(
                color: activeColor,
                shape: BoxShape.circle,
              ),
              child: const Center(
                child: Icon(
                  Icons.check_rounded,
                  color: Colors.white,
                  size: 16,
                ),
              ),
            );
          } else if (isActive) {
            // Active state: Solid vibrant blue with white number
            return Container(
              width: circleSize,
              height: circleSize,
              decoration: BoxDecoration(
                color: activeColor,
                shape: BoxShape.circle,
                boxShadow: [
                  BoxShadow(
                    color: activeColor.withValues(alpha: 0.35),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: Center(
                child: Text(
                  '$stepIndex',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            );
          } else {
            // Upcoming state: Light gray outline circle with gray number
            return Container(
              width: circleSize,
              height: circleSize,
              decoration: BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
                border: Border.all(
                  color: inactiveColor,
                  width: 1.5,
                ),
              ),
              child: Center(
                child: Text(
                  '$stepIndex',
                  style: const TextStyle(
                    color: inactiveTextColor,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            );
          }
        }),
      ),
    );
  }
}
