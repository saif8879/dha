import 'package:flutter/material.dart';

class CompactDirectoryMetrics extends StatelessWidget {
  const CompactDirectoryMetrics({super.key, required this.items});
  final List<(String, String, IconData, Color)> items;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
      builder: (context, bounds) => Wrap(
            spacing: 8,
            runSpacing: 8,
            children: items
                .map((item) => SizedBox(
                      width: (bounds.maxWidth - 8) / 2,
                      child: Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                            color: Theme.of(context).cardColor,
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: const Color(0xFFE2E8F0))),
                        child: Row(children: [
                          Icon(item.$3, size: 20, color: item.$4),
                          const SizedBox(width: 8),
                          Expanded(
                              child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                Text(item.$1,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                        fontSize: 16,
                                        fontWeight: FontWeight.w800,
                                        color: item.$4)),
                                Text(item.$2,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                        fontSize: 11,
                                        color: Color(0xFF64748B))),
                              ])),
                        ]),
                      ),
                    ))
                .toList(),
          ));
}

/// Shared, content-sized directory card for leads and customers.
class CompactContactCard extends StatelessWidget {
  const CompactContactCard(
      {super.key,
      required this.name,
      required this.subtitle,
      required this.status,
      required this.facts,
      required this.onTap,
      this.statusColor = const Color(0xFF0D6EFD),
      this.actions = const []});

  final String name, subtitle, status;
  final Color statusColor;
  final List<String> facts;
  final List<Widget> actions;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final muted = dark ? const Color(0xFFCBD5E1) : const Color(0xFF64748B);
    return Material(
      color: dark ? const Color(0xFF131B2E) : Colors.white,
      shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: BorderSide(
              color: dark ? const Color(0xFF263352) : const Color(0xFFE2E8F0))),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(children: [
                    CircleAvatar(
                        radius: 19,
                        backgroundColor: const Color(0xFFEFF6FF),
                        child: Text(
                            name.trim().isEmpty
                                ? '?'
                                : name.trim().characters.first.toUpperCase(),
                            style: const TextStyle(
                                color: Color(0xFF0D6EFD),
                                fontWeight: FontWeight.w800))),
                    const SizedBox(width: 9),
                    Expanded(
                        child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                          Text(name,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                  fontSize: 15, fontWeight: FontWeight.w800)),
                          if (subtitle.isNotEmpty)
                            Text(subtitle,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(fontSize: 12, color: muted)),
                        ])),
                    ...actions,
                  ]),
                  const SizedBox(height: 8),
                  Wrap(
                      spacing: 8,
                      runSpacing: 5,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Container(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 7, vertical: 3),
                            decoration: BoxDecoration(
                                color: statusColor.withValues(alpha: .09),
                                borderRadius: BorderRadius.circular(6)),
                            child: Text(status,
                                style: TextStyle(
                                    fontSize: 11,
                                    color: statusColor,
                                    fontWeight: FontWeight.w700))),
                        ...facts.where((text) => text.isNotEmpty).map((text) =>
                            Text(text,
                                style: TextStyle(
                                    fontSize: 12,
                                    color: muted,
                                    fontWeight: FontWeight.w500))),
                      ]),
                ]),
          )),
    );
  }
}
