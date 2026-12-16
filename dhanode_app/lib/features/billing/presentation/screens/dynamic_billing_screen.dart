import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../../core/network/api_client.dart';
import '../../../../core/storage/secure_storage_service.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import 'credit_checkout_screen.dart';

class DynamicBillingScreen extends StatefulWidget {
  const DynamicBillingScreen({super.key});

  @override
  State<DynamicBillingScreen> createState() => _DynamicBillingScreenState();
}

class _DynamicBillingScreenState extends State<DynamicBillingScreen> {
  final _api = ApiClient();
  final _storage = StorageService();
  late Future<Map<String, dynamic>> _future;
  String? _buyingPack;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() => _future = _load();

  Future<Map<String, dynamic>> _load() async {
    final business = _storage.getActiveBusinessId();
    if (business == null) throw Exception('Select a business first.');
    final results = await Future.wait([
      _api.get<Map<String, dynamic>>(
        '/businesses/$business/credits',
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      ),
      _api.get<List<Map<String, dynamic>>>(
        '/credit-packs',
        fromJson: (json) => (json as List)
            .map((item) => Map<String, dynamic>.from(item as Map))
            .toList(),
      ),
      _api.get<List<Map<String, dynamic>>>(
        '/businesses/$business/credit-transactions',
        fromJson: (json) => (json as List)
            .map((item) => Map<String, dynamic>.from(item as Map))
            .toList(),
      ),
    ]);
    return {
      'business': business,
      'wallet': results[0].data,
      'packs': results[1].data ?? <Map<String, dynamic>>[],
      'transactions': results[2].data ?? <Map<String, dynamic>>[],
    };
  }

  Future<void> _refresh() async {
    setState(_reload);
    await _future;
  }

  Future<void> _buy(String business, Map<String, dynamic> pack) async {
    final changed = await Navigator.push<bool>(
        context,
        MaterialPageRoute(
          builder: (_) =>
              CreditCheckoutScreen(businessId: business, pack: pack),
        ));
    if (changed == true && mounted) setState(_reload);
  }

  String _date(dynamic value) {
    final parsed = DateTime.tryParse('$value');
    return parsed == null
        ? ''
        : DateFormat('dd MMM yyyy · hh:mm a').format(parsed.toLocal());
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xFFF4F7FC),
        appBar: const DhanodeAuthenticatedHeader(
          title: 'Credits & Billing',
          subtitle: 'Manage your shared AI wallet',
        ),
        body: RefreshIndicator(
          onRefresh: _refresh,
          child: FutureBuilder<Map<String, dynamic>>(
            future: _future,
            builder: (context, snapshot) {
              if (snapshot.connectionState != ConnectionState.done) {
                return const Center(child: CircularProgressIndicator());
              }
              if (snapshot.hasError) {
                return ListView(children: [
                  Padding(
                    padding: const EdgeInsets.all(32),
                    child: Column(children: [
                      const Icon(Icons.cloud_off_outlined,
                          size: 52, color: Color(0xFF64748B)),
                      const SizedBox(height: 12),
                      Text('${snapshot.error}', textAlign: TextAlign.center),
                      const SizedBox(height: 12),
                      FilledButton.icon(
                        onPressed: _refresh,
                        icon: const Icon(Icons.refresh),
                        label: const Text('Retry'),
                      ),
                    ]),
                  ),
                ]);
              }
              return _content(snapshot.data!);
            },
          ),
        ),
      );

  Widget _content(Map<String, dynamic> data) {
    final wallet = Map<String, dynamic>.from(data['wallet'] as Map? ?? {});
    final packs = data['packs'] as List<Map<String, dynamic>>;
    final transactions = data['transactions'] as List<Map<String, dynamic>>;
    final branches = (wallet['branches'] as List? ?? const [])
        .map((item) => Map<String, dynamic>.from(item as Map))
        .toList();
    final business =
        Map<String, dynamic>.from(wallet['business'] as Map? ?? {});
    final balance = (wallet['balance'] as num? ?? 0).toInt();
    // Monthly Bundle: the server also sends exact credits to two decimals, e.g. "1,459.25".
    final exact = Map<String, dynamic>.from(wallet['credits'] as Map? ?? {});
    final available = exact['available']?.toString();
    final packageInfo = Map<String, dynamic>.from(wallet['package'] as Map? ?? {});
    final purchased = (wallet['lifetime_purchased'] as num? ?? 0).toInt();
    final consumed = (wallet['lifetime_consumed'] as num? ?? 0).toInt();

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 36),
      children: [
        Container(
          padding: const EdgeInsets.all(22),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [Color(0xFF0B2B61), Color(0xFF1466E8)],
            ),
            borderRadius: BorderRadius.circular(24),
            boxShadow: const [
              BoxShadow(
                color: Color(0x332563EB),
                blurRadius: 24,
                offset: Offset(0, 12),
              ),
            ],
          ),
          child:
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: .14),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Icon(Icons.auto_awesome, color: Colors.white),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('AVAILABLE BALANCE',
                          style: TextStyle(
                              color: Colors.white70,
                              fontSize: 11,
                              letterSpacing: 1.1,
                              fontWeight: FontWeight.w700)),
                      Text('${business['name'] ?? 'Business'} wallet',
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                              color: Colors.white, fontSize: 15)),
                    ]),
              ),
              const Icon(Icons.verified_user_outlined, color: Colors.white70),
            ]),
            const SizedBox(height: 20),
            Text(available ?? NumberFormat.decimalPattern('en_IN').format(balance),
                style: const TextStyle(
                    color: Colors.white,
                    fontSize: 42,
                    height: 1,
                    fontWeight: FontWeight.w900)),
            const SizedBox(height: 5),
            Text(
                exact['included'] == null
                    ? 'AI credits'
                    : 'AI credits · ${exact['included']} included this month + ${exact['purchased']} bought'
                        '${packageInfo['name'] == null ? '' : ' · ${packageInfo['name']}'}',
                style: const TextStyle(color: Colors.white70, fontSize: 14)),
            const SizedBox(height: 20),
            Row(children: [
              Expanded(
                  child: _walletStat(
                      'Purchased', purchased, Icons.add_circle_outline)),
              Container(width: 1, height: 38, color: Colors.white24),
              Expanded(
                  child: _walletStat('Used', consumed, Icons.bolt_outlined)),
            ]),
          ]),
        ),
        if (branches.isNotEmpty) ...[
          const SizedBox(height: 18),
          _branchCard(branches),
        ],
        const SizedBox(height: 24),
        _heading('Top up credits', 'Choose a pack and add credits instantly'),
        const SizedBox(height: 12),
        ...packs.map((pack) => _packCard('${data['business']}', pack)),
        const SizedBox(height: 24),
        _heading('Recent activity', 'Your latest wallet transactions'),
        const SizedBox(height: 12),
        if (transactions.isEmpty)
          _emptyActivity()
        else
          Container(
            decoration: _surfaceDecoration(),
            child: Column(
              children:
                  transactions.take(20).toList().asMap().entries.map((entry) {
                final tx = entry.value;
                final debit = tx['direction'] == 'debit';
                return Column(children: [
                  ListTile(
                    contentPadding:
                        const EdgeInsets.symmetric(horizontal: 14, vertical: 5),
                    leading: CircleAvatar(
                      backgroundColor: (debit
                          ? const Color(0xFFFEF2F2)
                          : const Color(0xFFECFDF5)),
                      child: Icon(debit ? Icons.north_east : Icons.south_west,
                          color: debit
                              ? const Color(0xFFDC2626)
                              : const Color(0xFF059669),
                          size: 19),
                    ),
                    title: Text(
                        '${tx['description'] ?? tx['transaction_type'] ?? 'Credit activity'}',
                        style: const TextStyle(
                            fontWeight: FontWeight.w700, fontSize: 14)),
                    subtitle: Text(_date(tx['created_at']),
                        style: const TextStyle(
                            fontSize: 11, color: Color(0xFF64748B))),
                    trailing: Text('${debit ? '-' : '+'}${tx['units'] is num ? ((tx['units'] as num) / 100).toStringAsFixed(2) : (tx['credits'] ?? 0)}',
                        style: TextStyle(
                            color: debit
                                ? const Color(0xFFDC2626)
                                : const Color(0xFF059669),
                            fontSize: 15,
                            fontWeight: FontWeight.w900)),
                  ),
                  if (entry.key < transactions.take(20).length - 1)
                    const Divider(height: 1, indent: 68),
                ]);
              }).toList(),
            ),
          ),
      ],
    );
  }

  Widget _walletStat(String label, int value, IconData icon) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12),
        child: Row(children: [
          Icon(icon, color: Colors.white70, size: 19),
          const SizedBox(width: 8),
          Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(NumberFormat.compact().format(value),
                style: const TextStyle(
                    color: Colors.white, fontWeight: FontWeight.w800)),
            Text(label,
                style: const TextStyle(color: Colors.white60, fontSize: 10)),
          ]),
        ]),
      );

  Widget _branchCard(List<Map<String, dynamic>> branches) => Container(
        decoration: _surfaceDecoration(),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 5),
          childrenPadding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
          leading: const CircleAvatar(
            backgroundColor: Color(0xFFEAF2FF),
            child: Icon(Icons.account_tree_outlined, color: Color(0xFF1466E8)),
          ),
          title: const Text('Branch usage',
              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
          subtitle: Text(
              '${branches.length} active ${branches.length == 1 ? 'branch' : 'branches'}',
              style: const TextStyle(fontSize: 11)),
          children: branches
              .map((branch) => Container(
                    margin: const EdgeInsets.only(top: 8),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF7F9FC),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Row(children: [
                      Expanded(
                          child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                            Text('${branch['name']}',
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700)),
                            Text('${branch['code'] ?? ''}',
                                style: const TextStyle(
                                    fontSize: 11, color: Color(0xFF64748B))),
                          ])),
                      Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Text('${branch['credits_consumed'] ?? 0} used',
                                style: const TextStyle(
                                    fontWeight: FontWeight.w800,
                                    color: Color(0xFF0F4C9A))),
                            Text(
                                '${branch['available_credits'] ?? 0} available',
                                style: const TextStyle(
                                    fontSize: 10, color: Color(0xFF64748B))),
                          ]),
                    ]),
                  ))
              .toList(),
        ),
      );

  Widget _packCard(String business, Map<String, dynamic> pack) {
    final money =
        NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 0);
    final id = '${pack['public_id']}';
    final featured = pack['is_featured'] == true || pack['code'] == 'growth';
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(16),
      decoration: _surfaceDecoration(
          borderColor: featured ? const Color(0xFF73A9FF) : null),
      child: Row(children: [
        Container(
          width: 48,
          height: 48,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
                colors: [Color(0xFFEAF2FF), Color(0xFFDDE9FF)]),
            borderRadius: BorderRadius.circular(15),
          ),
          child: const Icon(Icons.toll_outlined, color: Color(0xFF1466E8)),
        ),
        const SizedBox(width: 13),
        Expanded(
            child:
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Flexible(
                child: Text('${pack['name']}',
                    style: const TextStyle(
                        fontWeight: FontWeight.w800, fontSize: 15))),
            if (featured) ...[
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                decoration: BoxDecoration(
                    color: const Color(0xFFEAF2FF),
                    borderRadius: BorderRadius.circular(20)),
                child: const Text('POPULAR',
                    style: TextStyle(
                        fontSize: 8,
                        color: Color(0xFF1466E8),
                        fontWeight: FontWeight.w900)),
              ),
            ],
          ]),
          const SizedBox(height: 3),
          Text(
              '${NumberFormat.decimalPattern('en_IN').format(pack['credits'] ?? 0)} credits',
              style: const TextStyle(color: Color(0xFF64748B), fontSize: 12)),
        ])),
        FilledButton(
          onPressed: _buyingPack == null ? () => _buy(business, pack) : null,
          style: FilledButton.styleFrom(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          ),
          child: _buyingPack == id
              ? const SizedBox.square(
                  dimension: 18,
                  child: CircularProgressIndicator(
                      strokeWidth: 2, color: Colors.white))
              : Text(money.format((pack['price_minor'] as num? ?? 0) / 100),
                  style: const TextStyle(fontWeight: FontWeight.w800)),
        ),
      ]),
    );
  }

  Widget _heading(String title, String subtitle) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title,
              style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w900,
                  color: Color(0xFF0F172A))),
          const SizedBox(height: 2),
          Text(subtitle,
              style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
        ],
      );

  Widget _emptyActivity() => Container(
        padding: const EdgeInsets.all(28),
        decoration: _surfaceDecoration(),
        child: const Column(children: [
          Icon(Icons.receipt_long_outlined, size: 38, color: Color(0xFF94A3B8)),
          SizedBox(height: 8),
          Text('No credit activity yet',
              style: TextStyle(fontWeight: FontWeight.w700)),
        ]),
      );

  BoxDecoration _surfaceDecoration({Color? borderColor}) => BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: borderColor ?? const Color(0xFFE2E8F0)),
        boxShadow: const [
          BoxShadow(
              color: Color(0x0D0F172A), blurRadius: 14, offset: Offset(0, 6))
        ],
      );
}
