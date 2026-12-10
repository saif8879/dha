import 'package:flutter/material.dart';

class GenerationPlaceholder extends StatelessWidget {
  const GenerationPlaceholder(
      {super.key,
      required this.kind,
      required this.prompt,
      this.status = 'processing',
      this.modelName,
      this.onOpenLibrary,
      this.detail});

  final String kind, prompt, status;
  final String? modelName;
  final String? detail;
  final VoidCallback? onOpenLibrary;

  @override
  Widget build(BuildContext context) {
    final failed = const {'failed', 'cancelled'}.contains(status.toLowerCase());
    final submitting = status == 'submitting';
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
          color: const Color(0xFFF0F6FF),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFD8E7FF))),
      child: Column(mainAxisSize: MainAxisSize.min, children: [
        SizedBox(
            height: 52,
            width: 52,
            child: Stack(alignment: Alignment.center, children: [
              if (!failed)
                const SizedBox(
                    width: 48,
                    height: 48,
                    child: CircularProgressIndicator(
                        strokeWidth: 2, color: Color(0xFF0D6EFD))),
              Icon(
                  failed
                      ? Icons.error_outline
                      : (kind == 'Video'
                          ? Icons.movie_creation_outlined
                          : Icons.image_outlined),
                  color: failed
                      ? const Color(0xFFDC2626)
                      : const Color(0xFF0D6EFD),
                  size: 25),
            ])),
        const SizedBox(height: 8),
        Text(
            failed
                ? '$kind generation ${status.toLowerCase()}'
                : (submitting
                    ? 'Submitting $kind request…'
                    : 'Generating $kind…'),
            textAlign: TextAlign.center,
            style: const TextStyle(
                color: Color(0xFF0F172A), fontWeight: FontWeight.w800)),
        if (modelName?.isNotEmpty == true)
          Text(modelName!,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Color(0xFF0D6EFD), fontSize: 12)),
        if (prompt.isNotEmpty)
          Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(prompt,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  textAlign: TextAlign.center,
                  style:
                      const TextStyle(color: Color(0xFF64748B), fontSize: 12))),
        const SizedBox(height: 6),
        Text(
            detail ??
                (failed
                    ? 'Open generation to try again.'
                    : submitting
                        ? 'Waiting for the server to accept your request.'
                        : 'Your result will appear here when ready.'),
            textAlign: TextAlign.center,
            style: const TextStyle(color: Color(0xFF64748B), fontSize: 11)),
        if (onOpenLibrary != null)
          TextButton(
              onPressed: onOpenLibrary, child: const Text('Open library')),
      ]),
    );
  }
}
