import 'dart:async';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:uuid/uuid.dart';
import '../../../../core/network/api_client.dart';

class CreditCheckoutScreen extends StatefulWidget {
  const CreditCheckoutScreen(
      {super.key, required this.businessId, required this.pack});
  final String businessId;
  final Map<String, dynamic> pack;
  @override
  State<CreditCheckoutScreen> createState() => _CreditCheckoutScreenState();
}

class _CreditCheckoutScreenState extends State<CreditCheckoutScreen>
    with WidgetsBindingObserver {
  final api = ApiClient(), coupon = TextEditingController();
  Map<String, dynamic>? preview;
  String? order, purchaseKey;
  bool loading = false, opened = false;
  Timer? timer;
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    calculate();
  }

  @override
  void dispose() {
    timer?.cancel();
    coupon.dispose();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState s) {
    if (s == AppLifecycleState.resumed && order != null) check();
  }

  Future<void> calculate() async {
    setState(() => loading = true);
    try {
      final r = await api.post<Map<String, dynamic>>(
          '/businesses/${widget.businessId}/instamojo/credit-orders/preview',
          data: {
            'credit_pack_id': widget.pack['public_id'],
            'coupon_code':
                coupon.text.trim().isEmpty ? null : coupon.text.trim()
          },
          fromJson: (j) => Map<String, dynamic>.from(j as Map));
      if (mounted) setState(() => preview = r.data);
    } catch (e) {
      message('$e');
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> pay() async {
    setState(() => loading = true);
    try {
      final r = await api.post<Map<String, dynamic>>(
          '/businesses/${widget.businessId}/credit-orders',
          data: {
            'credit_pack_id': widget.pack['public_id'],
            'coupon_code':
                coupon.text.trim().isEmpty ? null : coupon.text.trim()
          },
          idempotencyKey: purchaseKey ??= const Uuid().v4(),
          fromJson: (j) => Map<String, dynamic>.from(j as Map));
      final d = r.data!;
      order = '${d['order_id']}';
      if (!await launchUrl(Uri.parse(d['checkout_url'] as String),
          mode: LaunchMode.externalApplication)) {
        throw Exception('Unable to open secure payment page.');
      }
      if (!mounted) return;
      setState(() => opened = true);
      timer?.cancel();
      timer = Timer.periodic(const Duration(seconds: 4), (_) => check());
    } catch (e) {
      message('$e');
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> check() async {
    if (order == null) return;
    try {
      final r = await api.get<Map<String, dynamic>>(
          '/businesses/${widget.businessId}/orders/$order',
          fromJson: (j) => Map<String, dynamic>.from(j as Map));
      final d = r.data!;
      if (d['completed'] == true) {
        timer?.cancel();
        if (mounted) {
          await showDialog(
              context: context,
              barrierDismissible: false,
              builder: (c) => AlertDialog(
                      icon: const Icon(Icons.check_circle,
                          color: Colors.green, size: 52),
                      title: const Text('Payment successful'),
                      content: Text(
                          '${widget.pack['credits']} AI credits added to your wallet.'),
                      actions: [
                        FilledButton(
                            onPressed: () => Navigator.pop(c),
                            child: const Text('Done'))
                      ]));
          if (mounted) Navigator.pop(context, true);
        }
      } else if (d['failed'] == true) {
        timer?.cancel();
        if (mounted) {
          setState(() {
            opened = false;
            order = purchaseKey = null;
          });
        }
        message(
            'Payment was cancelled or unsuccessful. No credits were added.');
      }
    } catch (_) {}
  }

  Future<void> cancel() async {
    if (order != null) {
      try {
        await api.post(
            '/businesses/${widget.businessId}/instamojo/credit-orders/$order/cancel');
      } catch (_) {
        message('Could not confirm cancellation. Check your payment status.');
        return;
      }
    }
    if (mounted) {
      Navigator.pop(context, false);
    }
  }

  void message(String s) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(s.replaceFirst('Exception: ', '')),
          backgroundColor: Colors.red));
    }
  }

  String money(dynamic n) =>
      NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 2)
          .format((n as num? ?? 0) / 100);
  Widget row(String a, String b, {bool bold = false}) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
        Text(a, style: TextStyle(fontWeight: bold ? FontWeight.bold : null)),
        Text(b,
            style: TextStyle(
                fontWeight: bold ? FontWeight.bold : null,
                fontSize: bold ? 18 : null))
      ]));
  @override
  Widget build(BuildContext context) {
    final p = preview;
    return Scaffold(
        appBar: AppBar(title: const Text('Confirm credit purchase')),
        body: ListView(padding: const EdgeInsets.all(18), children: [
          Card(
              child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('${widget.pack['name']}',
                            style: Theme.of(context).textTheme.titleLarge),
                        const SizedBox(height: 8),
                        Text('${widget.pack['credits']} AI credits',
                            style: const TextStyle(
                                color: Colors.blue,
                                fontSize: 18,
                                fontWeight: FontWeight.bold)),
                        const SizedBox(height: 18),
                        TextField(
                            enabled: !loading && order == null,
                            onChanged: (_) => purchaseKey = null,
                            controller: coupon,
                            textCapitalization: TextCapitalization.characters,
                            decoration: InputDecoration(
                                labelText: 'Coupon code',
                                border: const OutlineInputBorder(),
                                suffixIcon: TextButton(
                                    onPressed: loading ? null : calculate,
                                    child: const Text('APPLY')))),
                        if (p?['coupon'] != null)
                          Padding(
                              padding: const EdgeInsets.only(top: 8),
                              child: Text(
                                  'Coupon ${p!['coupon']['code']} applied (${p['coupon']['discount_percent']}% off)',
                                  style: const TextStyle(
                                      color: Colors.green,
                                      fontWeight: FontWeight.bold))),
                        const Divider(height: 32),
                        row(
                            'Package price',
                            money(p?['subtotal_minor'] ??
                                widget.pack['price_minor'])),
                        row('Discount',
                            '- ${money(p?['discount_minor'] ?? 0)}'),
                        row(
                            'Payable amount',
                            money(p?['total_minor'] ??
                                widget.pack['price_minor']),
                            bold: true)
                      ]))),
          if (opened)
            const Card(
                color: Color(0xFFFFF7E6),
                child: Padding(
                    padding: EdgeInsets.all(14),
                    child: Text(
                        'Complete payment on the secure checkout page, then return here. Status updates automatically.'))),
          const SizedBox(height: 12),
          FilledButton.icon(
              onPressed: loading || p == null ? null : pay,
              icon: const Icon(Icons.lock),
              label: Text(opened
                  ? 'Open payment page again'
                  : 'Pay securely'),
              style: FilledButton.styleFrom(
                  minimumSize: const Size.fromHeight(52))),
          if (order != null)
            TextButton(
                onPressed: check, child: const Text('Check payment status')),
          TextButton(
              onPressed: cancel,
              child: const Text('Cancel payment and go back'))
        ]));
  }
}
