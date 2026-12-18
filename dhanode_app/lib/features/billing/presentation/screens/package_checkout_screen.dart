import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:uuid/uuid.dart';

import '../../../../core/config/app_config.dart';
import '../../../../core/network/api_client.dart';
import '../../../../core/storage/secure_storage_service.dart';

String _money(dynamic amount, String currency) => NumberFormat.simpleCurrency(
      name: currency,
      decimalDigits: (int.tryParse('$amount') ?? 0) % 100 == 0 ? 0 : 2,
    ).format((int.tryParse('$amount') ?? 0) / 100);

Map<String, dynamic> _map(dynamic json) =>
    Map<String, dynamic>.from(json as Map);

class PackagePlansScreen extends StatefulWidget {
  const PackagePlansScreen({super.key});

  @override
  State<PackagePlansScreen> createState() => _PackagePlansScreenState();
}

class _PackagePlansScreenState extends State<PackagePlansScreen> {
  final _api = ApiClient();
  final _business = StorageService().getActiveBusinessId();
  late Future<List<Map<String, dynamic>>> _plans = _load();
  String _currency = 'INR';
  bool _startingTrial = false;

  Future<List<Map<String, dynamic>>> _load() async {
    if (_business == null) throw Exception('Select a business first.');
    final plans = _api.get<List<Map<String, dynamic>>>(
      '/plans',
      fromJson: (json) => (json as List).map(_map).toList(),
    );
    final wallet = _api.get<Map<String, dynamic>>(
      '/businesses/$_business/credits',
      fromJson: _map,
    );
    final results = await Future.wait([plans, wallet]);
    final package = (results[1].data as Map?)?['package'] as Map?;
    return (results[0].data as List<Map<String, dynamic>>? ?? [])
        .map((plan) => {
              ...plan,
              'is_current': plan['code'] == package?['code'],
            })
        .toList();
  }

  Future<void> _choose(Map<String, dynamic> plan) async {
    final code = plan['code'];
    if (code == 'empire') {
      final origin = Uri.parse(AppConfig.apiBaseUrl).origin;
      await launchUrl(Uri.parse('$origin/contact'),
          mode: LaunchMode.externalApplication);
      return;
    }
    if (code != 'trial') {
      final changed = await Navigator.push<bool>(
        context,
        MaterialPageRoute(
            builder: (_) => _PackageCheckoutScreen(
                  business: _business!,
                  plan: plan,
                  currency: _currency,
                )),
      );
      if (changed == true && mounted) setState(() => _plans = _load());
      return;
    }

    setState(() => _startingTrial = true);
    try {
      final response = await _api.post<Map<String, dynamic>>(
        '/businesses/$_business/subscription/change',
        data: {'plan_id': code},
        fromJson: _map,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
        content: Text(response.message ?? 'Trial started.'),
      ));
      setState(() => _plans = _load());
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text('$error')));
      }
    } finally {
      if (mounted) setState(() => _startingTrial = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Monthly packages')),
        body: FutureBuilder<List<Map<String, dynamic>>>(
          future: _plans,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return Center(
                  child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(mainAxisSize: MainAxisSize.min, children: [
                  Text('${snapshot.error}', textAlign: TextAlign.center),
                  TextButton(
                      onPressed: () => setState(() => _plans = _load()),
                      child: const Text('Retry')),
                ]),
              ));
            }
            return ListView(padding: const EdgeInsets.all(16), children: [
              DropdownButtonFormField<String>(
                initialValue: _currency,
                decoration: const InputDecoration(labelText: 'Currency'),
                items: const [
                  DropdownMenuItem(value: 'INR', child: Text('INR (₹)')),
                  DropdownMenuItem(value: 'USD', child: Text('USD (\$)')),
                ],
                onChanged: (value) =>
                    setState(() => _currency = value ?? 'INR'),
              ),
              const SizedBox(height: 12),
              for (final plan in snapshot.data!)
                if (['trial', 'launch', 'grow', 'scale', 'empire']
                    .contains(plan['code']))
                  _planCard(plan),
            ]);
          },
        ),
      );

  Widget _planCard(Map<String, dynamic> plan) {
    final trial = plan['code'] == 'trial';
    final quote = plan['code'] == 'empire';
    final current = plan['is_current'] == true;
    final price =
        _currency == 'USD' ? plan['price_usd_minor'] : plan['price_minor'];
    return Card(
        child: ListTile(
      title: Text('${plan['name']}${current ? ' · Current' : ''}'),
      subtitle: Text(quote
          ? 'Custom quote'
          : trial
              ? 'Free trial'
              : '${_money(price, _currency)} per month, before taxes'),
      trailing: TextButton(
        onPressed:
            _startingTrial || (trial && current) ? null : () => _choose(plan),
        child: Text(quote
            ? 'Request a quote'
            : trial
                ? 'Start trial'
                : current
                    ? 'Renew'
                    : 'Choose'),
      ),
    ));
  }
}

class _PackageCheckoutScreen extends StatefulWidget {
  const _PackageCheckoutScreen(
      {required this.business, required this.plan, required this.currency});

  final String business;
  final Map<String, dynamic> plan;
  final String currency;

  @override
  State<_PackageCheckoutScreen> createState() => _PackageCheckoutScreenState();
}

class _PackageCheckoutScreenState extends State<_PackageCheckoutScreen>
    with WidgetsBindingObserver {
  final _api = ApiClient();
  final _coupon = TextEditingController();
  Map<String, dynamic>? _summary;
  String? _error, _key, _order, _checkoutUrl;
  bool _busy = false, _checking = false;

  String get _subscriptionPath => '/businesses/${widget.business}/subscription';
  Map<String, dynamic> get _selection =>
      {'plan_id': widget.plan['code'], 'currency': widget.currency};

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _review();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _coupon.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && _order != null) _checkPayment();
  }

  Future<void> _review() async {
    setState(() {
      _busy = true;
      _error = null;
      _summary = null;
    });
    try {
      final response = await _api.post<Map<String, dynamic>>(
        '$_subscriptionPath/preview-change',
        data: {..._selection, 'coupon_code': _coupon.text.trim()},
        fromJson: _map,
      );
      if (mounted) setState(() => _summary = response.data);
    } catch (error) {
      if (mounted) setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _pay() async {
    final summary = _summary!;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final response = await _api.post<Map<String, dynamic>>(
        '$_subscriptionPath/change',
        data: {
          ..._selection,
          'coupon_code': summary['coupon']?['code'],
          'quote': summary['quote']
        },
        idempotencyKey: _key ??= const Uuid().v4(),
        fromJson: _map,
      );
      if (!mounted) return;
      final order = response.data!;
      setState(() {
        _order = order['order_public_id'] as String;
        _checkoutUrl = order['checkout_url'] as String?;
      });
      if (_checkoutUrl != null) await _openPayment();
    } catch (error) {
      if (mounted) setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _openPayment() async {
    final opened = await launchUrl(Uri.parse(_checkoutUrl!),
        mode: LaunchMode.externalApplication);
    if (!opened && mounted) {
      setState(() => _error = 'Unable to open the secure payment page.');
    }
  }

  Future<void> _checkPayment() async {
    if (_order == null || _checking) return;
    setState(() => _checking = true);
    try {
      final response = await _api.get<Map<String, dynamic>>(
        '/businesses/${widget.business}/orders/$_order',
        fromJson: _map,
      );
      if (!mounted) return;
      if (response.data?['completed'] == true) {
        ScaffoldMessenger.of(context)
            .showSnackBar(const SnackBar(content: Text('Payment confirmed.')));
        Navigator.pop(context, true);
      } else if (response.data?['failed'] == true) {
        setState(() {
          _order = _checkoutUrl = _key = null;
          _error =
              'The payment was cancelled, expired or unsuccessful. You can try again.';
        });
      } else {
        setState(() => _error = null);
      }
    } catch (error) {
      if (mounted) setState(() => _error = '$error');
    } finally {
      if (mounted) setState(() => _checking = false);
    }
  }

  Widget _amount(String label, dynamic amount, {bool total = false}) =>
      ListTile(
        contentPadding: EdgeInsets.zero,
        dense: !total,
        title: Text(label,
            style: total ? const TextStyle(fontWeight: FontWeight.bold) : null),
        trailing: Text(_money(amount, widget.currency)),
      );

  @override
  Widget build(BuildContext context) {
    final summary = _summary;
    final taxes = (summary?['tax_lines'] as List?) ?? [];
    return Scaffold(
      appBar: AppBar(title: Text('${widget.plan['name']} checkout')),
      body: ListView(padding: const EdgeInsets.all(20), children: [
        if (_order == null)
          Row(children: [
            Expanded(
                child: TextField(
              controller: _coupon,
              decoration: const InputDecoration(labelText: 'Discount code'),
              textCapitalization: TextCapitalization.characters,
              enabled: !_busy,
              onChanged: (_) => setState(() {
                _summary = null;
                _key = null;
              }),
            )),
            TextButton(
                onPressed: _busy ? null : _review, child: const Text('Apply')),
          ]),
        if (_busy || _checking) const LinearProgressIndicator(),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Text(_error!,
                style: TextStyle(color: Theme.of(context).colorScheme.error)),
          ),
        if (summary != null) ...[
          for (final item in summary['items'] as List)
            _amount(item['name'] as String, item['amount_minor']),
          if (summary['coupon'] != null)
            _amount(
              'Discount (${summary['coupon']['code']})',
              -(summary['discount_minor'] as int),
            ),
          for (final tax in taxes)
            _amount(tax['name'] as String, tax['amount_minor']),
          const Divider(),
          _amount('Total payable', summary['total_minor'], total: true),
          if (taxes.isNotEmpty)
            Text('Place of supply · ${taxes.first['place_of_supply']}'),
          const SizedBox(height: 20),
          if (_order == null)
            FilledButton(
                onPressed: _busy ? null : _pay,
                child: const Text('Continue to payment')),
        ],
        if (_order != null) ...[
          Text(_checkoutUrl == null
              ? 'Payment request created. Confirmation is pending.'
              : 'Waiting for payment confirmation.'),
          if (_checkoutUrl != null)
            TextButton(
                onPressed: _busy ? null : _openPayment,
                child: const Text('Open payment page')),
          FilledButton(
              onPressed: _checking || _busy ? null : _checkPayment,
              child: const Text('Check payment status')),
        ],
      ]),
    );
  }
}
