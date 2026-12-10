import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../../core/providers/live_header_metrics_provider.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../../../core/widgets/compact_contact_card.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/customer_repository.dart';

class DynamicCustomersListScreen extends ConsumerStatefulWidget {
  const DynamicCustomersListScreen({super.key});

  @override
  ConsumerState<DynamicCustomersListScreen> createState() =>
      _DynamicCustomersListScreenState();
}

class _DynamicCustomersListScreenState
    extends ConsumerState<DynamicCustomersListScreen> {
  final _repository = CustomerRepository();
  final _search = TextEditingController();
  Timer? _debounce;
  List<Map<String, dynamic>> _customers = const [];
  Map<String, dynamic> _summary = const {};
  String _segment = 'all';
  String? _scopeKey;
  String? _error;
  bool _loading = true;
  int _loadVersion = 0;

  @override
  void initState() {
    super.initState();
    Future.microtask(_initialize);
  }

  Future<void> _initialize() async {
    if (ref.read(tenantProvider).activeBusiness == null) {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
    }
    await _load();
  }

  Future<void> _load() async {
    final version = ++_loadVersion;
    final tenant = ref.read(tenantProvider);
    final business = tenant.activeBusiness;
    if (business == null) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = tenant.error ?? 'No active business is available.';
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await _repository.directory(business.id,
          search: _search.text, segment: _segment);
      await ref.read(liveHeaderMetricsProvider.notifier).refresh(business.id);
      if (!mounted || version != _loadVersion) return;
      setState(() {
        _customers = (data['items'] as List? ?? const [])
            .map((item) => Map<String, dynamic>.from(item as Map))
            .toList(growable: false);
        _summary = Map<String, dynamic>.from(data['summary'] as Map? ?? {});
        _scopeKey = '${business.id}:${tenant.activeBranch?.id ?? 'all'}';
        _loading = false;
      });
    } catch (error) {
      if (!mounted || version != _loadVersion) return;
      setState(() {
        _error = _friendlyError(error);
        _loading = false;
      });
    }
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    final nextScope =
        '${tenant.activeBusiness?.id ?? ''}:${tenant.activeBranch?.id ?? 'all'}';
    if (_scopeKey != null && nextScope != _scopeKey && !_loading) {
      Future.microtask(_load);
    }
    return Scaffold(
      backgroundColor: const Color(0xFFF7F9FC),
      appBar: DhanodeAuthenticatedHeader(
        title: 'Customers',
        showBack: false,
        showScopeFilters: true,
        onScopeChanged: _load,
        actions: [
          IconButton(
              tooltip: 'Broadcast',
              icon: const Icon(Icons.campaign_outlined),
              onPressed: () => context.push('/customers/campaigns'))
        ],
      ),
      body: Column(children: [
        Expanded(
          child: RefreshIndicator(
            onRefresh: _load,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
              children: [
                TextField(
                    controller: _search,
                    onChanged: (_) {
                      _debounce?.cancel();
                      _debounce =
                          Timer(const Duration(milliseconds: 450), _load);
                    },
                    decoration: const InputDecoration(
                        hintText: 'Search name, mobile or email',
                        prefixIcon: Icon(Icons.search_rounded),
                        isDense: true)),
                const SizedBox(height: 12),
                _metrics(),
                const SizedBox(height: 14),
                _segments(),
                const SizedBox(height: 14),
                if (_loading)
                  const SizedBox(
                      height: 320,
                      child: Center(child: CircularProgressIndicator()))
                else if (_error != null)
                  _state(Icons.cloud_off_rounded,
                      'Customers could not be loaded', _error!, _load)
                else if (_customers.isEmpty)
                  _state(
                      Icons.people_outline_rounded,
                      _search.text.trim().isEmpty && _segment == 'all'
                          ? 'No customers yet'
                          : 'No matching customers',
                      _search.text.trim().isEmpty && _segment == 'all'
                          ? 'Customers added to this business will appear here automatically.'
                          : 'Try a different search or segment.',
                      null)
                else
                  ..._customers.map((item) => Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: _customerCard(item))),
              ],
            ),
          ),
        ),
      ]),
    );
  }

  Widget _metrics() {
    final cards = [
      (
        '${_number(_summary['total_customers'])}',
        'Total customers',
        Icons.people_alt_outlined,
        const Color(0xFF1769E0)
      ),
      (
        _money(_summary['total_revenue_minor']),
        'Completed revenue',
        Icons.payments_outlined,
        const Color(0xFF0E9F6E)
      ),
      (
        '${_number(_summary['vip_customers'])}',
        'VIP / high value',
        Icons.workspace_premium_outlined,
        const Color(0xFF7C3AED)
      ),
      (
        '${_number(_summary['at_risk_customers'])}',
        'At risk',
        Icons.warning_amber_rounded,
        const Color(0xFFDC2626)
      ),
    ];
    return CompactDirectoryMetrics(items: cards);
  }

  Widget _segments() {
    const values = [
      ('all', 'All customers'),
      ('vip', 'VIP / High value'),
      ('active', 'Active'),
      ('at_risk', 'At risk')
    ];
    return SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
            children: values.map((item) {
          final selected = item.$1 == _segment;
          return Padding(
              padding: const EdgeInsets.only(right: 8),
              child: ChoiceChip(
                selected: selected,
                label: Text(item.$2),
                onSelected: (_) {
                  setState(() => _segment = item.$1);
                  _load();
                },
                selectedColor: const Color(0xFF1769E0),
                labelStyle: TextStyle(
                    color: selected ? Colors.white : const Color(0xFF334155),
                    fontWeight: FontWeight.w700),
                side: const BorderSide(color: Color(0xFFDCE3EC)),
                backgroundColor: Colors.white,
              ));
        }).toList()));
  }

  Widget _customerCard(Map<String, dynamic> item) {
    final name = item['name']?.toString().trim();
    final displayName = name?.isNotEmpty == true ? name! : 'Unnamed customer';
    final company = item['company']?.toString().trim();
    final mobile = [item['mobile_country_code'], item['mobile']]
        .where((value) => value?.toString().trim().isNotEmpty == true)
        .join(' ');
    final subtitle = [
      if (company?.isNotEmpty == true) company!,
      if (mobile.isNotEmpty) mobile
    ].join(' • ');
    final conversation = item['conversation_public_id']?.toString();
    return CompactContactCard(
      name: displayName,
      subtitle: subtitle,
      status: switch (item['segment']) {
        'vip' => 'VIP',
        'at_risk' => 'At risk',
        'active' => 'Active',
        _ => 'Customer'
      },
      facts: [
        '${_number(item['completed_services'])} completed',
        _money(item['total_spent_minor'])
      ],
      onTap: () => context.push('/customers/detail/${item['public_id']}'),
      actions: [
        if (conversation?.isNotEmpty == true)
          IconButton(
              tooltip: 'Open conversation',
              onPressed: () => context.push('/whatsapp/chat/$conversation'),
              icon: const Icon(Icons.chat_bubble_outline_rounded,
                  size: 19, color: Color(0xFF0D6EFD))),
      ],
    );
  }

  Widget _state(
          IconData icon, String title, String body, VoidCallback? action) =>
      Container(
        padding: const EdgeInsets.all(28),
        decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFE2E8F0))),
        child: Column(children: [
          Icon(icon, size: 42, color: const Color(0xFF64748B)),
          const SizedBox(height: 10),
          Text(title,
              textAlign: TextAlign.center,
              style:
                  const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
          const SizedBox(height: 5),
          Text(body,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Color(0xFF64748B))),
          if (action != null) ...[
            const SizedBox(height: 14),
            FilledButton.icon(
                onPressed: action,
                icon: const Icon(Icons.refresh),
                label: const Text('Try again'))
          ]
        ]),
      );
}

class DynamicCustomerDetailScreen extends ConsumerStatefulWidget {
  const DynamicCustomerDetailScreen({super.key, required this.customerId});
  final String customerId;

  @override
  ConsumerState<DynamicCustomerDetailScreen> createState() =>
      _DynamicCustomerDetailScreenState();
}

class _DynamicCustomerDetailScreenState
    extends ConsumerState<DynamicCustomerDetailScreen> {
  final _repository = CustomerRepository();
  Map<String, dynamic> _profile = const {};
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  Future<void> _load() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      setState(() {
        _loading = false;
        _error = 'No active business is available.';
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final profile = await _repository.profile(business.id, widget.customerId);
      if (!mounted) return;
      setState(() {
        _profile = profile;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = _friendlyError(error);
      });
    }
  }

  Map<String, dynamic> get customer =>
      Map<String, dynamic>.from(_profile['customer'] as Map? ?? {});
  List<Map<String, dynamic>> get services =>
      (_profile['services'] as List? ?? const [])
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList(growable: false);

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (_error != null) {
      return Scaffold(
        appBar: AppBar(title: const Text('Customer profile')),
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(mainAxisSize: MainAxisSize.min, children: [
              const Icon(Icons.error_outline, size: 44),
              const SizedBox(height: 10),
              Text(_error!, textAlign: TextAlign.center),
              const SizedBox(height: 14),
              FilledButton(onPressed: _load, child: const Text('Try again')),
            ]),
          ),
        ),
      );
    }

    final name = [customer['first_name'], customer['last_name']]
        .where((part) => part?.toString().trim().isNotEmpty == true)
        .join(' ');
    final completed = services
        .where((item) =>
            item['completed_at'] != null || item['status'] == 'completed')
        .toList();
    final spentMinor = completed.fold<num>(
        0, (total, item) => total + _number(item['amount_minor']));
    final conversation =
        Map<String, dynamic>.from(_profile['conversation'] as Map? ?? {});

    return Scaffold(
      backgroundColor: const Color(0xFFF7F9FC),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsets.zero,
          children: [
            _profileHeader(name, conversation),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(children: [
                Row(children: [
                  Expanded(child: _kpi(_money(spentMinor), 'Lifetime value')),
                  const SizedBox(width: 8),
                  Expanded(child: _kpi('${completed.length}', 'Completed')),
                ]),
                const SizedBox(height: 14),
                _section('Contact details', [
                  _detailRow(
                      'Mobile',
                      [customer['mobile_country_code'], customer['mobile']]
                          .where((v) => v?.toString().trim().isNotEmpty == true)
                          .join(' ')),
                  _detailRow(
                      'Email', customer['email']?.toString() ?? 'Not provided'),
                  _detailRow('Address',
                      customer['address']?.toString() ?? 'Not provided'),
                  _detailRow('Last interaction',
                      _date(customer['last_interaction_at'])),
                  _detailRow(
                      'WhatsApp opt-in',
                      customer['whatsapp_opt_in'] == true ||
                              customer['whatsapp_opt_in'] == 1
                          ? 'Enabled'
                          : 'Not enabled'),
                ]),
                const SizedBox(height: 14),
                _section(
                    'Services & purchases',
                    services.isEmpty
                        ? [
                            const _EmptyLine(
                                'No services or purchases recorded.')
                          ]
                        : services.map(_serviceRow).toList()),
              ]),
            ),
          ],
        ),
      ),
    );
  }

  Widget _profileHeader(String name, Map<String, dynamic> conversation) =>
      Container(
        padding: EdgeInsets.fromLTRB(
            10, MediaQuery.paddingOf(context).top + 6, 16, 22),
        decoration: const BoxDecoration(
          gradient:
              LinearGradient(colors: [Color(0xFF041633), Color(0xFF0A2B5E)]),
        ),
        child: Column(children: [
          Row(children: [
            IconButton(
                onPressed: context.pop,
                icon:
                    const Icon(Icons.arrow_back_ios_new, color: Colors.white)),
            const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 27),
            const Spacer(),
            if (conversation['public_id'] != null)
              IconButton(
                tooltip: 'Open WhatsApp chat',
                onPressed: () =>
                    context.push('/whatsapp/chat/${conversation['public_id']}'),
                icon:
                    const Icon(Icons.chat_bubble_outline, color: Colors.white),
              ),
          ]),
          const SizedBox(height: 14),
          Row(children: [
            CircleAvatar(
              radius: 28,
              backgroundColor: const Color(0xFF1769E0),
              child: Text(_initials(name),
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 17,
                      fontWeight: FontWeight.w900)),
            ),
            const SizedBox(width: 12),
            Expanded(
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                  Text(name.isEmpty ? 'Unnamed customer' : name,
                      style: const TextStyle(
                          color: Colors.white,
                          fontSize: 20,
                          fontWeight: FontWeight.w900)),
                  Text(customer['lifecycle_status']?.toString() ?? 'Customer',
                      style: const TextStyle(color: Colors.white70)),
                ])),
          ]),
        ]),
      );

  Widget _kpi(String value, String label) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 13),
        decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: const Color(0xFFE2E8F0))),
        child: Column(children: [
          Text(value,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                  color: Color(0xFF1769E0),
                  fontSize: 16,
                  fontWeight: FontWeight.w900)),
          Text(label,
              style: const TextStyle(color: Color(0xFF64748B), fontSize: 10)),
        ]),
      );

  Widget _section(String title, List<Widget> children) => Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(17),
            border: Border.all(color: const Color(0xFFE2E8F0))),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(title,
              style:
                  const TextStyle(fontSize: 16, fontWeight: FontWeight.w900)),
          const Divider(height: 22),
          ...children,
        ]),
      );

  Widget _detailRow(String label, String value) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          SizedBox(
              width: 115,
              child: Text(label,
                  style: const TextStyle(color: Color(0xFF64748B)))),
          Expanded(
              child: Text(value.isEmpty ? 'Not provided' : value,
                  style: const TextStyle(fontWeight: FontWeight.w700))),
        ]),
      );

  Widget _serviceRow(Map<String, dynamic> service) => Padding(
        padding: const EdgeInsets.only(bottom: 13),
        child: Row(children: [
          const CircleAvatar(
              radius: 17,
              backgroundColor: Color(0xFFDBEAFE),
              child:
                  Icon(Icons.receipt_long, size: 17, color: Color(0xFF1769E0))),
          const SizedBox(width: 10),
          Expanded(
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                Text(service['service_name']?.toString() ?? 'Service',
                    style: const TextStyle(fontWeight: FontWeight.w800)),
                Text(service['status']?.toString() ?? '',
                    style: const TextStyle(
                        color: Color(0xFF64748B), fontSize: 12)),
              ])),
          Text(_money(service['amount_minor']),
              style: const TextStyle(
                  color: Color(0xFF1769E0), fontWeight: FontWeight.w800)),
        ]),
      );
}

class _EmptyLine extends StatelessWidget {
  const _EmptyLine(this.text);
  final String text;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Text(text, style: const TextStyle(color: Color(0xFF64748B))),
      );
}

num _number(dynamic value) {
  if (value is num) return value;
  return num.tryParse(value?.toString() ?? '') ?? 0;
}

String _money(dynamic minor) => NumberFormat.currency(
      locale: 'en_IN',
      symbol: '₹',
      decimalDigits: 0,
    ).format(_number(minor) / 100);

String _initials(String value) {
  final parts =
      value.trim().split(RegExp(r'\s+')).where((part) => part.isNotEmpty);
  final initials = parts.take(2).map((part) => part[0].toUpperCase()).join();
  return initials.isEmpty ? '?' : initials;
}

String _date(dynamic value) {
  final parsed = DateTime.tryParse(value?.toString() ?? '');
  return parsed == null
      ? 'Not recorded'
      : DateFormat('dd MMM yyyy, hh:mm a').format(parsed.toLocal());
}

String _friendlyError(Object error) {
  final value = error.toString().replaceFirst(RegExp(r'^Exception:\s*'), '');
  return value.isEmpty ? 'Please try again.' : value;
}
