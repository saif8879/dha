import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/network/api_client.dart';
import '../../../../core/tenant/tenant_notifier.dart';

class TrainingDemoBookingScreen extends ConsumerStatefulWidget {
  const TrainingDemoBookingScreen({super.key});
  @override
  ConsumerState<TrainingDemoBookingScreen> createState() =>
      _TrainingDemoBookingScreenState();
}

class _TrainingDemoBookingScreenState
    extends ConsumerState<TrainingDemoBookingScreen> {
  DateTime _date =
      DateTime.now().toUtc().add(const Duration(hours: 5, minutes: 30));
  List<Map<String, dynamic>> _slots = [];
  String? _selected, _error, _confirmation;
  bool _loading = true, _saving = false;
  int _loadId = 0;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  String _day(DateTime date) =>
      '${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';
  String _time(String slot) {
    final h = int.parse(slot.substring(8, 10));
    return '${h % 12 == 0 ? 12 : h % 12}:${slot.substring(10, 12)}${h >= 12 ? ' PM IST' : ' AM IST'}';
  }

  Future<void> _load() async {
    final id = ++_loadId;
    setState(() {
      _loading = true;
      _error = null;
      _selected = null;
    });
    try {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
      final response = await ApiClient()
          .get<dynamic>('/product-trainings/slots', queryParameters: {
        'date_from': _day(_date),
        'date_to': _day(_date),
        'timezone': 'Asia/Kolkata'
      });
      if (!response.success) {
        throw Exception(response.message ?? 'Unable to load slots.');
      }
      if (!mounted || id != _loadId) return;
      setState(() => _slots = (response.data as List)
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList());
    } catch (e) {
      if (mounted && id == _loadId) setState(() => _error = e.toString());
    } finally {
      if (mounted && id == _loadId) setState(() => _loading = false);
    }
  }

  Future<void> _book() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _selected == null || _saving) return;
    final slot = _selected!;
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final response = await ApiClient().post<dynamic>(
          '/businesses/${business.id}/product-trainings',
          data: {'slot_id': slot, 'topic': 'Getting started training demo'});
      if (!response.success) {
        throw Exception(response.message ?? 'Unable to book training.');
      }
      if (mounted) {
        setState(() => _confirmation = '${_day(_date)} at ${_time(slot)}');
      }
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    const blue = Color(0xFF2563EB);
    return Scaffold(
      appBar: AppBar(title: const Text('Book Group Training')),
      body: SafeArea(
          child: ListView(padding: const EdgeInsets.all(24), children: [
        if (_confirmation != null) ...[
          const Icon(Icons.check_circle, size: 80, color: blue),
          const SizedBox(height: 20),
          const Text('Your group training is booked!',
              style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold)),
          const SizedBox(height: 12),
          Text(_confirmation!, style: const TextStyle(fontSize: 18)),
          const Text(
              'Your registered contact details have been saved with this request.'),
          const SizedBox(height: 24),
          FilledButton(
              onPressed: () => context.go('/dashboard'),
              child: const Text('Go to Dashboard')),
        ] else ...[
          const Text('Choose your group session',
              style: TextStyle(fontSize: 26, fontWeight: FontWeight.bold)),
          const SizedBox(height: 12),
          const Text(
              'Pick a date, then choose one of the three daily slots set by Dhanode Super Admin. All times use India Standard Time (IST).'),
          const SizedBox(height: 24),
          if (tenant.availableBusinesses.isNotEmpty)
            DropdownButtonFormField<String>(
              initialValue: tenant.activeBusiness?.id,
              decoration: const InputDecoration(
                  labelText: 'Business', border: OutlineInputBorder()),
              items: tenant.availableBusinesses
                  .map(
                      (b) => DropdownMenuItem(value: b.id, child: Text(b.name)))
                  .toList(),
              onChanged: _saving
                  ? null
                  : (id) async {
                      final business = tenant.availableBusinesses
                          .firstWhere((b) => b.id == id);
                      await ref
                          .read(tenantProvider.notifier)
                          .selectBusiness(business);
                    },
            ),
          if (!_loading && tenant.activeBusiness == null) ...[
            const Text('Add your business before booking a training call.'),
            TextButton(
                onPressed: () => context.push('/business/list'),
                child: const Text('Manage businesses')),
          ],
          const SizedBox(height: 20),
          OutlinedButton.icon(
            onPressed: _saving || _loading
                ? null
                : () async {
                    final today = DateTime.now()
                        .toUtc()
                        .add(const Duration(hours: 5, minutes: 30));
                    final picked = await showDatePicker(
                        context: context,
                        initialDate: _date.isBefore(today) ? today : _date,
                        firstDate: DateTime(today.year, today.month, today.day),
                        lastDate: today.add(const Duration(days: 365)));
                    if (picked != null && mounted) {
                      setState(() => _date = picked);
                      await _load();
                    }
                  },
            icon: const Icon(Icons.calendar_month),
            label: Text(_day(_date)),
          ),
          if (_loading)
            const Center(child: CircularProgressIndicator())
          else if (_slots.isEmpty)
            const Padding(
                padding: EdgeInsets.all(16),
                child: Text(
                    'No upcoming slots on this date. Please choose another day.'))
          else
            Wrap(
                spacing: 12,
                runSpacing: 12,
                children: _slots.map((slot) {
                  final id = slot['slot_id'].toString();
                  return ChoiceChip(
                      label: Text(_time(id)),
                      selected: _selected == id,
                      onSelected: _saving
                          ? null
                          : (_) => setState(() => _selected = id));
                }).toList()),
          if (_error != null) ...[
            Padding(
                padding: const EdgeInsets.symmetric(vertical: 16),
                child:
                    Text(_error!, style: const TextStyle(color: Colors.red))),
            TextButton(
                onPressed: _saving ? null : _load,
                child: const Text('Reload slots')),
          ],
          const SizedBox(height: 24),
          const Text(
              'We use your registered name, email and mobile number for this request.'),
          const SizedBox(height: 16),
          FilledButton(
            style: FilledButton.styleFrom(
                backgroundColor: blue,
                foregroundColor: Colors.white,
                minimumSize: const Size.fromHeight(54)),
            onPressed: _saving ||
                    _loading ||
                    _selected == null ||
                    tenant.activeBusiness == null
                ? null
                : _book,
            child: Text(_saving ? 'Booking…' : 'Confirm Group Training'),
          ),
        ],
      ])),
    );
  }
}
