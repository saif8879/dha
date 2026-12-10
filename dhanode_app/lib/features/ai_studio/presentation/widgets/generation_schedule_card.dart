import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

class GenerationScheduleCard extends StatefulWidget {
  const GenerationScheduleCard(
      {super.key,
      required this.value,
      required this.onChanged,
      this.onOptionsChanged,
      this.onModeChanged,
      this.promptCredits,
      this.autoGeneratePrompt = true,
      this.disabled = false});
  final DateTime? value;
  final ValueChanged<DateTime?> onChanged;
  final ValueChanged<Map<String, dynamic>>? onOptionsChanged;
  final ValueChanged<bool>? onModeChanged;
  final bool disabled;
  final int? promptCredits;
  final bool autoGeneratePrompt;
  @override
  State<GenerationScheduleCard> createState() => _GenerationScheduleCardState();
}

class _GenerationScheduleCardState extends State<GenerationScheduleCard> {
  String _frequency = 'now';
  int _intervalHours = 24;
  DateTime? _until;
  DateTime? get _rangeEnd => _until == null
      ? null
      : DateTime(_until!.year, _until!.month, _until!.day, 23, 59, 59);
  int get _runCount {
    final start = widget.value;
    if (start == null || _frequency == 'now') return 0;
    if (_frequency == 'single') return 1;
    final end = _rangeEnd;
    if (end == null || end.isBefore(start)) return 0;
    final hours = _frequency == 'weekly' ? 168 : _intervalHours;
    return end.difference(start).inHours ~/ hours + 1;
  }

  Future<DateTime?> _dateTime(DateTime initial) async {
    final now = DateTime.now();
    final date = await showDatePicker(
        context: context,
        initialDate: initial,
        firstDate: now,
        lastDate: now.add(const Duration(days: 365)));
    if (date == null || !mounted) return null;
    final time = await showTimePicker(
        context: context, initialTime: TimeOfDay.fromDateTime(initial));
    if (time == null) return null;
    return DateTime(date.year, date.month, date.day, time.hour, time.minute);
  }

  Future<void> _pickStart() async {
    final selected = await _dateTime(
        widget.value ?? DateTime.now().add(const Duration(hours: 1)));
    if (selected == null ||
        !selected.isAfter(DateTime.now().add(const Duration(minutes: 1)))) {
      return;
    }
    widget.onChanged(selected);
    if (_frequency != 'single' &&
        (_until == null || _until!.isBefore(selected))) {
      _until = selected.add(const Duration(days: 7));
    }
    _emit();
    setState(() {});
  }

  Future<void> _pickUntil() async {
    final start = widget.value ?? DateTime.now().add(const Duration(hours: 1));
    final date = await showDatePicker(
        context: context,
        initialDate: _until ?? start.add(const Duration(days: 7)),
        firstDate: start,
        lastDate: start.add(const Duration(days: 365)));
    if (date == null) return;
    _until =
        DateTime(date.year, date.month, date.day, start.hour, start.minute);
    _emit();
    setState(() {});
  }

  void _emit() {
    if (_frequency == 'now' || widget.value == null) {
      widget.onOptionsChanged?.call({});
      return;
    }
    widget.onOptionsChanged?.call({
      'schedule_frequency': _frequency,
      if ((_frequency == 'daily' || _frequency == 'weekly') && _until != null)
        'schedule_until': _rangeEnd!.toUtc().toIso8601String(),
      if (_frequency == 'daily') 'schedule_interval_hours': _intervalHours,
      'auto_prompt': widget.autoGeneratePrompt,
    });
  }

  @override
  Widget build(BuildContext context) => Container(
      key: const ValueKey('generation-schedule-card'),
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
          color: const Color(0xFFF0F6FF),
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: const Color(0xFFBFD5F8)),
          boxShadow: const [
            BoxShadow(
                color: Color(0x0A0D6EFD), blurRadius: 14, offset: Offset(0, 6))
          ]),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        const Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(Icons.calendar_month_rounded,
              color: Color(0xFF0D6EFD), size: 24),
          SizedBox(width: 10),
          Expanded(
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                Text('Generation schedule',
                    style:
                        TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                SizedBox(height: 2),
                Text('Generate now or plan future runs',
                    style: TextStyle(color: Color(0xFF64748B), fontSize: 11)),
              ]))
        ]),
        const SizedBox(height: 14),
        Wrap(spacing: 7, runSpacing: 8, children: [
          for (final item in const {
            'now': 'Now',
            'single': 'Once',
            'daily': 'Daily',
            'weekly': 'Weekly'
          }.entries)
            ChoiceChip(
                label: Text(item.value),
                labelStyle:
                    const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
                visualDensity: VisualDensity.compact,
                selected: _frequency == item.key,
                onSelected: widget.disabled
                    ? null
                    : (_) {
                        setState(() => _frequency = item.key);
                        final scheduling = item.key != 'now';
                        widget.onModeChanged?.call(scheduling);
                        if (item.key == 'now') {
                          widget.onChanged(null);
                          _until = null;
                        } else {
                          widget.onChanged(null);
                          _until = null;
                        }
                        _emit();
                      })
        ]),
        if (_frequency != 'now') ...[
          const SizedBox(height: 10),
          if (_frequency == 'daily') ...[
            const Text('Repeat each day'),
            Wrap(spacing: 8, children: [
              for (final entry
                  in const {24: 'Once per day', 1: 'Every hour'}.entries)
                ChoiceChip(
                    label: Text(entry.value),
                    selected: _intervalHours == entry.key,
                    onSelected: widget.disabled
                        ? null
                        : (_) {
                            setState(() => _intervalHours = entry.key);
                            _emit();
                          }),
            ]),
            if (_intervalHours == 1)
              const Text(
                  'Every hour from the selected start time, including overnight, through the end date. Each run has separate prompt and media charges.'),
          ],
          Material(
              color: Colors.transparent,
              child: ListTile(
                  contentPadding: EdgeInsets.zero,
                  dense: true,
                  title: Text(widget.value == null
                      ? 'Choose start date & time'
                      : DateFormat('dd MMM yyyy - hh:mm a')
                          .format(widget.value!)),
                  trailing: const Icon(Icons.edit_calendar),
                  onTap: widget.disabled ? null : _pickStart)),
          if (_frequency == 'daily' || _frequency == 'weekly')
            Material(
                color: Colors.transparent,
                child: ListTile(
                    contentPadding: EdgeInsets.zero,
                    dense: true,
                    title: Text(_until == null
                        ? 'Choose end date'
                        : 'Until ${DateFormat('dd MMM yyyy').format(_until!)}'),
                    trailing: const Icon(Icons.event_repeat),
                    onTap: widget.disabled ? null : _pickUntil)),
          Text('Total scheduled runs: $_runCount',
              style: const TextStyle(fontWeight: FontWeight.bold)),
          Material(
              color: Colors.transparent,
              child: ListTile(
                  contentPadding: EdgeInsets.zero,
                  dense: true,
                  title: Text(widget.autoGeneratePrompt
                      ? 'Auto-generate a fresh prompt'
                      : 'Use the entered prompt unchanged'),
                  subtitle: Text(widget.autoGeneratePrompt
                      ? 'Uses business, branch and product information each run.'
                      : 'Tap Enhance before scheduling only when you want AI changes.'),
                  trailing: Icon(
                      widget.autoGeneratePrompt
                          ? Icons.auto_awesome
                          : Icons.lock_outline,
                      color: const Color(0xFF0D6EFD)))),
          Text(
              widget.autoGeneratePrompt
                  ? 'Each run: ${widget.promptCredits ?? '--'} prompt credits + separate image/video generation credits. Charged when processed, not when scheduled.'
                  : 'Each run uses the same entered prompt and only charges the video generation credits when processed.',
              style:
                  const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
          const Text(
              'Generated media is saved to your library and an in-app notification is sent. Nothing is auto-posted.',
              style: TextStyle(fontSize: 11, color: Color(0xFF64748B)))
        ]
      ]));
}
