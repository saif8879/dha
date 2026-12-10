import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../data/image_generation_repository.dart';

class ImageScheduleHistoryScreen extends StatefulWidget {
  const ImageScheduleHistoryScreen({
    super.key,
    required this.businessId,
    this.repository,
  });
  final String businessId;
  final ImageGenerationRepository? repository;
  @override
  State<ImageScheduleHistoryScreen> createState() =>
      _ImageScheduleHistoryScreenState();
}

class _ImageScheduleHistoryScreenState
    extends State<ImageScheduleHistoryScreen> {
  late final ImageGenerationRepository _repository;
  late Future<List<Map<String, dynamic>>> _history;
  String? _cancelling;
  String _filter = 'All';
  late DateTime _focusedMonth;
  DateTime? _selectedDay;
  static const _blue = Color(0xFF165DFA);
  static const _navy = Color(0xFF0C2348);

  bool _matches(Map<String, dynamic> job) {
    final status = _status(job);
    return switch (_filter) {
      'Upcoming' => ['pending', 'queued', 'processing'].contains(status),
      'Completed' => status == 'completed',
      'Needs attention' => ['failed', 'cancelled'].contains(status),
      _ => true,
    };
  }

  String _status(Map<String, dynamic> job) =>
      '${job['status'] ?? ''}'.trim().toLowerCase();

  bool _isUpcoming(Map<String, dynamic> job) =>
      const {'pending', 'queued', 'processing'}.contains(_status(job));

  bool _isCompleted(Map<String, dynamic> job) => _status(job) == 'completed';

  bool _needsAttention(Map<String, dynamic> job) =>
      const {'failed', 'cancelled'}.contains(_status(job));

  DateTime _dayOnly(DateTime value) =>
      DateTime(value.year, value.month, value.day);

  bool _sameDay(DateTime first, DateTime second) =>
      first.year == second.year &&
      first.month == second.month &&
      first.day == second.day;

  DateTime? _scheduledDate(Map<String, dynamic> job) {
    final raw = job['scheduled_at']?.toString().trim() ?? '';
    if (raw.isEmpty) return null;
    try {
      final parsed = raw.contains('T')
          ? DateTime.parse(raw)
          : DateTime.parse('${raw.replaceFirst(' ', 'T')}Z');
      return parsed.toLocal();
    } catch (_) {
      return null;
    }
  }

  Map<DateTime, List<Map<String, dynamic>>> _groupByDay(
      List<Map<String, dynamic>> jobs) {
    final grouped = <DateTime, List<Map<String, dynamic>>>{};
    for (final job in jobs) {
      final scheduled = _scheduledDate(job);
      if (scheduled == null) continue;
      grouped.putIfAbsent(_dayOnly(scheduled), () => []).add(job);
    }
    for (final items in grouped.values) {
      items.sort((a, b) => (_scheduledDate(a) ?? DateTime(0))
          .compareTo(_scheduledDate(b) ?? DateTime(0)));
    }
    return grouped;
  }

  void _ensureInitialDay(Map<DateTime, List<Map<String, dynamic>>> grouped) {
    if (_selectedDay != null) return;
    final today = _dayOnly(DateTime.now());
    final days = grouped.keys.toList()..sort();
    final futureDays = days.where((day) => !day.isBefore(today));
    final initial = futureDays.isNotEmpty
        ? futureDays.first
        : (days.isNotEmpty ? days.last : today);
    _selectedDay = initial;
    _focusedMonth = DateTime(initial.year, initial.month);
  }

  void _changeMonth(int amount) => setState(() {
        final month =
            DateTime(_focusedMonth.year, _focusedMonth.month + amount);
        _focusedMonth = month;
        _selectedDay = DateTime(month.year, month.month);
      });

  void _goToToday() {
    final today = _dayOnly(DateTime.now());
    setState(() {
      _selectedDay = today;
      _focusedMonth = DateTime(today.year, today.month);
    });
  }

  Color _statusColor(String status) => switch (status) {
        'completed' => const Color(0xFF087F68),
        'failed' => const Color(0xFFBC3447),
        'cancelled' => const Color(0xFF64748B),
        'processing' => const Color(0xFF925A08),
        _ => _blue,
      };

  String _statusLabel(String status) => switch (status) {
        'pending' => 'Upcoming',
        'queued' => 'Queued',
        'processing' => 'Processing',
        'completed' => 'Completed',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
        _ => status.isEmpty
            ? 'Scheduled'
            : '${status[0].toUpperCase()}${status.substring(1)}',
      };

  Widget _calendar(Map<DateTime, List<Map<String, dynamic>>> grouped) {
    final first = DateTime(_focusedMonth.year, _focusedMonth.month);
    final gridStart = first.subtract(Duration(days: first.weekday - 1));
    final days = List.generate(42, (i) => gridStart.add(Duration(days: i)));
    const weekdays = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];
    return Container(
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: const Color(0xFFE4EAF3)),
        boxShadow: const [
          BoxShadow(
              color: Color(0x090C2348), blurRadius: 18, offset: Offset(0, 7))
        ],
      ),
      child: Column(children: [
        Row(children: [
          IconButton(
              key: const ValueKey('previous-month'),
              onPressed: () => _changeMonth(-1),
              tooltip: 'Previous month',
              icon: const Icon(Icons.chevron_left_rounded)),
          Expanded(
              child: Text(DateFormat('MMMM yyyy').format(_focusedMonth),
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                      color: _navy,
                      fontSize: 17,
                      fontWeight: FontWeight.w800))),
          IconButton(
              key: const ValueKey('next-month'),
              onPressed: () => _changeMonth(1),
              tooltip: 'Next month',
              icon: const Icon(Icons.chevron_right_rounded)),
        ]),
        Row(
            children: weekdays
                .map((day) => Expanded(
                    child: Padding(
                        padding: const EdgeInsets.symmetric(vertical: 8),
                        child: Text(day,
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                                color: Color(0xFF64748B),
                                fontSize: 11,
                                fontWeight: FontWeight.w700)))))
                .toList()),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          itemCount: days.length,
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 7,
              mainAxisSpacing: 4,
              crossAxisSpacing: 4,
              childAspectRatio: .88),
          itemBuilder: (context, index) {
            final day = days[index];
            final dayJobs = grouped[_dayOnly(day)] ?? const [];
            final inMonth = day.month == _focusedMonth.month;
            final selected =
                _selectedDay != null && _sameDay(day, _selectedDay!);
            final today = _sameDay(day, DateTime.now());
            final hasAttention = dayJobs.any(_needsAttention);
            final hasUpcoming = dayJobs.any(_isUpcoming);
            final color = hasAttention
                ? const Color(0xFFBC3447)
                : hasUpcoming
                    ? _blue
                    : const Color(0xFF087F68);
            return Semantics(
              button: true,
              label:
                  '${DateFormat('d MMMM yyyy').format(day)}, ${dayJobs.length} schedules',
              child: InkWell(
                key: ValueKey(
                    'schedule-day-${DateFormat('yyyy-MM-dd').format(day)}'),
                borderRadius: BorderRadius.circular(13),
                onTap: () => setState(() {
                  _selectedDay = _dayOnly(day);
                  if (!inMonth) {
                    _focusedMonth = DateTime(day.year, day.month);
                  }
                }),
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 180),
                  decoration: BoxDecoration(
                    color: selected
                        ? _navy
                        : dayJobs.isNotEmpty
                            ? color.withValues(alpha: .09)
                            : Colors.transparent,
                    borderRadius: BorderRadius.circular(13),
                    border: Border.all(
                        color: selected
                            ? _navy
                            : today
                                ? _blue.withValues(alpha: .55)
                                : dayJobs.isNotEmpty
                                    ? color.withValues(alpha: .2)
                                    : Colors.transparent),
                  ),
                  child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text('${day.day}',
                            style: TextStyle(
                                color: selected
                                    ? Colors.white
                                    : inMonth
                                        ? _navy
                                        : const Color(0xFFB8C1CF),
                                fontSize: 13,
                                fontWeight: dayJobs.isNotEmpty || selected
                                    ? FontWeight.w800
                                    : FontWeight.w500)),
                        const SizedBox(height: 3),
                        if (dayJobs.isNotEmpty)
                          Container(
                              constraints: const BoxConstraints(minWidth: 18),
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 4, vertical: 1),
                              decoration: BoxDecoration(
                                  color: selected ? Colors.white : color,
                                  borderRadius: BorderRadius.circular(8)),
                              child: Text('${dayJobs.length}',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                      color: selected ? _navy : Colors.white,
                                      fontSize: 9,
                                      fontWeight: FontWeight.w800)))
                        else
                          const SizedBox(height: 13),
                      ]),
                ),
              ),
            );
          },
        ),
        const SizedBox(height: 10),
        Row(children: [
          TextButton.icon(
              onPressed: _goToToday,
              icon: const Icon(Icons.today_rounded, size: 17),
              label: const Text('Today')),
          const Spacer(),
          _legend(_blue, 'Upcoming'),
          const SizedBox(width: 9),
          _legend(const Color(0xFF087F68), 'Done'),
          const SizedBox(width: 9),
          _legend(const Color(0xFFBC3447), 'Failed'),
        ]),
      ]),
    );
  }

  Widget _legend(Color color, String label) =>
      Row(mainAxisSize: MainAxisSize.min, children: [
        Container(
            width: 7,
            height: 7,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
        const SizedBox(width: 4),
        Text(label,
            style: const TextStyle(color: Color(0xFF64748B), fontSize: 9)),
      ]);

  Widget _dayOverview(List<Map<String, dynamic>> dayJobs) {
    final selected = _selectedDay ?? DateTime.now();
    final upcoming = dayJobs.where(_isUpcoming).length;
    final completed = dayJobs.where(_isCompleted).length;
    final attention = dayJobs.where(_needsAttention).length;
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Row(crossAxisAlignment: CrossAxisAlignment.end, children: [
        Expanded(
            child:
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(
              _sameDay(selected, DateTime.now())
                  ? 'TODAY'
                  : DateFormat('EEEE').format(selected).toUpperCase(),
              style: const TextStyle(
                  color: _blue,
                  fontSize: 10,
                  letterSpacing: 1,
                  fontWeight: FontWeight.w800)),
          const SizedBox(height: 3),
          Text(DateFormat('dd MMMM yyyy').format(selected),
              style: const TextStyle(
                  color: _navy, fontSize: 20, fontWeight: FontWeight.w800)),
        ])),
        Text(
            '${dayJobs.length} ${dayJobs.length == 1 ? 'schedule' : 'schedules'}',
            style: const TextStyle(
                color: Color(0xFF64748B),
                fontSize: 12,
                fontWeight: FontWeight.w600)),
      ]),
      const SizedBox(height: 13),
      Row(children: [
        Expanded(child: _metric('Upcoming', upcoming, _blue)),
        const SizedBox(width: 7),
        Expanded(
            child: _metric('Completed', completed, const Color(0xFF087F68))),
        const SizedBox(width: 7),
        Expanded(
            child: _metric('Attention', attention, const Color(0xFFBC3447))),
      ]),
      const SizedBox(height: 13),
      SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
              children: ['All', 'Upcoming', 'Completed', 'Needs attention']
                  .map((filter) => Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                          label: Text(filter),
                          selected: _filter == filter,
                          showCheckmark: false,
                          selectedColor: _blue,
                          backgroundColor: Colors.white,
                          side: const BorderSide(color: Color(0xFFE0E7F0)),
                          labelStyle: TextStyle(
                              color: _filter == filter ? Colors.white : _navy,
                              fontSize: 12,
                              fontWeight: FontWeight.w700),
                          onSelected: (_) => setState(() => _filter = filter))))
                  .toList())),
    ]);
  }

  Widget _metric(String label, int value, Color color) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 10),
        decoration: BoxDecoration(
            color: color.withValues(alpha: .08),
            borderRadius: BorderRadius.circular(13),
            border: Border.all(color: color.withValues(alpha: .14))),
        child: Row(children: [
          Text('$value',
              style: TextStyle(
                  color: color, fontSize: 17, fontWeight: FontWeight.w800)),
          const SizedBox(width: 5),
          Expanded(
              child: Text(label,
                  maxLines: 1,
                  overflow: TextOverflow.fade,
                  style: TextStyle(
                      color: color, fontSize: 9, fontWeight: FontWeight.w700))),
        ]),
      );

  Widget _scheduleCard(Map<String, dynamic> job) {
    final status = '${job['status']}';
    final color = _statusColor(status);
    final prompt = job['prompt']?.toString().trim() ?? '';
    final cancelling = _cancelling == '${job['id']}';
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: const Color(0xFFE4EAF3)),
        boxShadow: const [
          BoxShadow(
              color: Color(0x070C2348), blurRadius: 16, offset: Offset(0, 6))
        ],
      ),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
                color: _blue.withValues(alpha: .08),
                borderRadius: BorderRadius.circular(16)),
            child:
                const Icon(Icons.auto_awesome_outlined, color: _blue, size: 23),
          ),
          const SizedBox(width: 12),
          const Expanded(
              child: Text('Scheduled image',
                  style: TextStyle(
                      fontWeight: FontWeight.w700,
                      color: _navy,
                      fontSize: 16))),
        ]),
        const SizedBox(height: 16),
        Wrap(spacing: 8, runSpacing: 8, children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
            decoration: BoxDecoration(
                color: color.withValues(alpha: .09),
                borderRadius: BorderRadius.circular(30)),
            child: Text(_statusLabel(status),
                style: TextStyle(
                    color: color, fontWeight: FontWeight.w700, fontSize: 12)),
          ),
          if (prompt.isEmpty)
            const Padding(
                padding: EdgeInsets.symmetric(vertical: 7),
                child: Text('✦ Auto prompt',
                    style: TextStyle(
                        color: _blue,
                        fontSize: 12,
                        fontWeight: FontWeight.w600))),
        ]),
        const SizedBox(height: 16),
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          const Icon(Icons.schedule_rounded,
              size: 19, color: Color(0xFF64748B)),
          const SizedBox(width: 8),
          Expanded(
              child: Text(_time(job['scheduled_at']),
                  style: const TextStyle(
                      color: _navy,
                      fontSize: 15,
                      fontWeight: FontWeight.w600))),
        ]),
        const SizedBox(height: 16),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
              color: const Color(0xFFF6F8FC),
              borderRadius: BorderRadius.circular(14)),
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            const Text('CREATIVE BRIEF',
                style: TextStyle(
                    color: Color(0xFF64748B),
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.3)),
            const SizedBox(height: 8),
            Text(
                prompt.isEmpty
                    ? 'A fresh prompt will be created from your business information.'
                    : prompt,
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(color: Color(0xFF475569), height: 1.5)),
            if (prompt.isNotEmpty)
              TextButton(
                style: TextButton.styleFrom(
                    foregroundColor: _blue, padding: EdgeInsets.zero),
                onPressed: () => showModalBottomSheet<void>(
                    context: context,
                    isScrollControlled: true,
                    showDragHandle: true,
                    builder: (context) => SafeArea(
                        child: Padding(
                            padding: const EdgeInsets.all(24),
                            child: ConstrainedBox(
                                constraints: BoxConstraints(
                                    maxHeight:
                                        MediaQuery.sizeOf(context).height *
                                            .65),
                                child: SingleChildScrollView(
                                    child: SelectableText(prompt,
                                        style: const TextStyle(
                                            fontSize: 16, height: 1.6))))))),
                child: const Text('View full prompt'),
              ),
          ]),
        ),
        if (status == 'pending') ...[
          const SizedBox(height: 12),
          Align(
              alignment: Alignment.centerRight,
              child: TextButton.icon(
                style: TextButton.styleFrom(
                    foregroundColor: const Color(0xFFBC3447)),
                onPressed: _cancelling == null ? () => _cancel(job) : null,
                icon: cancelling
                    ? const SizedBox.square(
                        dimension: 16,
                        child: CircularProgressIndicator(strokeWidth: 2))
                    : const Icon(Icons.cancel_outlined, size: 18),
                label: Text(cancelling ? 'Cancelling…' : 'Cancel this run'),
              )),
        ],
      ]),
    );
  }

  @override
  void initState() {
    super.initState();
    _repository = widget.repository ?? ImageGenerationRepository();
    final today = DateTime.now();
    _focusedMonth = DateTime(today.year, today.month);
    _history = _repository.schedules(widget.businessId);
  }

  Future<void> _refresh() async {
    final future = _repository.schedules(widget.businessId);
    setState(() => _history = future);
    try {
      await future;
    } catch (_) {/* Render the retry state below. */}
  }

  String _time(dynamic value) {
    final raw = value?.toString() ?? '';
    final date = DateTime.tryParse(raw);
    if (date == null) return raw;
    // Legacy API SQL timestamps are UTC.
    final utc = raw.contains('T')
        ? date
        : DateTime.parse('${raw.replaceFirst(' ', 'T')}Z');
    return DateFormat('dd MMM yyyy, hh:mm a').format(utc.toLocal());
  }

  Widget _headerMetric(String label, int value, Color color) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
        decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: .09),
            borderRadius: BorderRadius.circular(13)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('$value',
              style: TextStyle(
                  color: color, fontSize: 17, fontWeight: FontWeight.w800)),
          const SizedBox(height: 2),
          Text(label,
              maxLines: 1,
              overflow: TextOverflow.fade,
              style: const TextStyle(color: Colors.white70, fontSize: 9)),
        ]),
      );

  Future<void> _cancel(Map<String, dynamic> job) async {
    final confirmed = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
              title: const Text('Cancel scheduled image?'),
              content: Text(
                  'Cancel the run on ${_time(job['scheduled_at'])}? Other scheduled runs will remain unchanged.'),
              actions: [
                TextButton(
                    onPressed: () => Navigator.pop(context, false),
                    child: const Text('Keep schedule')),
                FilledButton(
                    onPressed: () => Navigator.pop(context, true),
                    child: const Text('Cancel schedule')),
              ],
            ));
    if (confirmed != true || !mounted) return;
    setState(() => _cancelling = '${job['id']}');
    try {
      await _repository.cancelSchedule(widget.businessId, '${job['id']}');
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(const SnackBar(content: Text('Schedule cancelled.')));
      }
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    } finally {
      if (mounted) {
        setState(() => _cancelling = null);
        await _refresh();
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xFFF4F7FC),
        appBar: AppBar(
            title: const Text('Image Schedule Calendar'),
            actions: [
              IconButton(
                  onPressed: _refresh,
                  icon: const Icon(Icons.refresh),
                  tooltip: 'Refresh')
            ],
            backgroundColor: _navy,
            foregroundColor: Colors.white),
        body: FutureBuilder<List<Map<String, dynamic>>>(
            future: _history,
            builder: (context, snapshot) {
              if (snapshot.connectionState == ConnectionState.waiting) {
                return const Center(child: CircularProgressIndicator());
              }
              if (snapshot.hasError) {
                return Center(
                    child: FilledButton(
                        onPressed: _refresh,
                        child: const Text('Unable to load schedules. Retry')));
              }
              final jobs = snapshot.data ?? [];
              final grouped = _groupByDay(jobs);
              _ensureInitialDay(grouped);
              final dayJobs = grouped[_selectedDay] ?? const [];
              final visible = dayJobs.where(_matches).toList();
              final upcoming = jobs.where(_isUpcoming).length;
              final completed = jobs.where(_isCompleted).length;
              final attention = jobs.where(_needsAttention).length;
              return RefreshIndicator(
                  onRefresh: _refresh,
                  child: ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.fromLTRB(16, 18, 16, 30),
                    children: [
                      Container(
                        padding: const EdgeInsets.all(20),
                        decoration: BoxDecoration(
                            gradient: const LinearGradient(
                                colors: [_navy, Color(0xFF164DA1)],
                                begin: Alignment.topLeft,
                                end: Alignment.bottomRight),
                            borderRadius: BorderRadius.circular(24),
                            boxShadow: const [
                              BoxShadow(
                                  color: Color(0x1A0C2348),
                                  blurRadius: 22,
                                  offset: Offset(0, 10))
                            ]),
                        child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(children: [
                                Container(
                                    padding: const EdgeInsets.all(10),
                                    decoration: BoxDecoration(
                                        color:
                                            Colors.white.withValues(alpha: .12),
                                        borderRadius:
                                            BorderRadius.circular(14)),
                                    child: const Icon(
                                        Icons.calendar_month_rounded,
                                        color: Color(0xFF9BC7FF),
                                        size: 25)),
                                const SizedBox(width: 12),
                                const Expanded(
                                    child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                      Text('Your creative calendar',
                                          style: TextStyle(
                                              color: Colors.white,
                                              fontSize: 19,
                                              fontWeight: FontWeight.w700)),
                                      SizedBox(height: 3),
                                      Text('Every scheduled image, at a glance',
                                          style: TextStyle(
                                              color: Colors.white70,
                                              fontSize: 12)),
                                    ])),
                                Text('${jobs.length}',
                                    style: const TextStyle(
                                        color: Colors.white,
                                        fontSize: 28,
                                        fontWeight: FontWeight.w800)),
                              ]),
                              const SizedBox(height: 18),
                              Row(children: [
                                Expanded(
                                    child: _headerMetric('Upcoming', upcoming,
                                        const Color(0xFF9BC7FF))),
                                const SizedBox(width: 8),
                                Expanded(
                                    child: _headerMetric('Completed', completed,
                                        const Color(0xFF91E2C9))),
                                const SizedBox(width: 8),
                                Expanded(
                                    child: _headerMetric('Attention', attention,
                                        const Color(0xFFFFB7C0))),
                              ]),
                            ]),
                      ),
                      const SizedBox(height: 16),
                      _calendar(grouped),
                      const SizedBox(height: 22),
                      _dayOverview(dayJobs),
                      const SizedBox(height: 16),
                      if (visible.isEmpty)
                        Container(
                            padding: const EdgeInsets.symmetric(
                                vertical: 32, horizontal: 24),
                            decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(22),
                                border:
                                    Border.all(color: const Color(0xFFE4EAF3))),
                            child: Column(children: [
                              const Icon(Icons.event_available_outlined,
                                  color: _blue, size: 38),
                              const SizedBox(height: 12),
                              Text(
                                  dayJobs.isNotEmpty
                                      ? 'No matching schedules'
                                      : 'No schedules this day',
                                  style: const TextStyle(
                                      color: _navy,
                                      fontSize: 17,
                                      fontWeight: FontWeight.w700)),
                              const SizedBox(height: 8),
                              Text(
                                  dayJobs.isNotEmpty
                                      ? 'Choose another status to see the other runs.'
                                      : 'Select a highlighted date to view its scheduled images.',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                      color: Color(0xFF64748B),
                                      height: 1.5,
                                      fontSize: 12)),
                            ])),
                      ...visible.map(_scheduleCard),
                      const SafeArea(top: false, child: SizedBox(height: 8)),
                    ],
                  ));
            }),
      );
}
