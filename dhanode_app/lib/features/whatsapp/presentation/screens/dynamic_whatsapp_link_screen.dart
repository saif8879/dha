import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../data/whatsapp_repository.dart';

class DynamicWhatsAppLinkScreen extends ConsumerStatefulWidget {
  const DynamicWhatsAppLinkScreen({super.key});
  @override
  ConsumerState<DynamicWhatsAppLinkScreen> createState() =>
      _DynamicWhatsAppLinkScreenState();
}

class _DynamicWhatsAppLinkScreenState
    extends ConsumerState<DynamicWhatsAppLinkScreen>
    with WidgetsBindingObserver {
  final _repository = WhatsAppRepository();
  Timer? _poll;
  Timer? _accountStatusPoll;
  String? _branchId;
  Map<String, dynamic>? _session;
  List<Map<String, dynamic>> _accounts = [];
  bool _loading = false;
  bool _accountsLoadInFlight = false;
  String? _error;
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    Future.microtask(_initialize);
  }

  @override
  void dispose() {
    _poll?.cancel();
    _accountStatusPoll?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _loadAccounts();
    }
  }

  Future<void> _initialize() async {
    final tenant = ref.read(tenantProvider);
    if (tenant.availableBusinesses.isEmpty) {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
    }
    _branchId = ref.read(tenantProvider).activeBranch?.id;
    await _loadAccounts();
    if (mounted) {
      _accountStatusPoll = Timer.periodic(
        const Duration(seconds: 15),
        (_) => _loadAccounts(),
      );
    }
  }

  Future<void> _changeBusiness(String businessId) async {
    final tenant = ref.read(tenantProvider);
    final business =
        tenant.availableBusinesses.firstWhere((item) => item.id == businessId);
    _poll?.cancel();
    setState(() {
      _branchId = null;
      _session = null;
      _accounts = [];
    });
    await ref.read(tenantProvider.notifier).selectBusiness(business);
    await ref.read(tenantProvider.notifier).clearBranchSelection();
    await _loadAccounts();
  }

  Future<void> _changeBranch(String? branchId) async {
    setState(() {
      _branchId = branchId;
      _session = null;
    });
    final notifier = ref.read(tenantProvider.notifier);
    if (branchId == null) {
      await notifier.clearBranchSelection();
    } else {
      final branch = ref
          .read(tenantProvider)
          .availableBranches
          .firstWhere((item) => item.id == branchId);
      await notifier.selectBranch(branch);
    }
    await _loadAccounts();
  }

  Future<void> _unlink(Map<String, dynamic> account) async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _loading) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Unlink WhatsApp?'),
        content: const Text(
            'This number will be disconnected. Your conversation history will be preserved, and you can link another number.'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Cancel')),
          TextButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Unlink')),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    _poll?.cancel();
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await _repository.disconnectAccount(
          business.id, account['id'].toString());
      if (!mounted) return;
      setState(() => _session = null);
      await _loadAccounts();
    } catch (error) {
      if (mounted) setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadAccounts() async {
    if (_accountsLoadInFlight) return;
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return;
    _accountsLoadInFlight = true;
    try {
      final rows = await _repository.accounts(business.id,
          branchId: _branchId, businessLevel: _branchId == null);
      if (mounted) {
        setState(() {
          _accounts = rows;
          _error = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = e.toString());
    } finally {
      _accountsLoadInFlight = false;
    }
  }

  Future<void> _createQr() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return;
    _poll?.cancel();
    setState(() {
      _loading = true;
      _error = null;
      _session = null;
    });
    try {
      final session =
          await _repository.createQrSession(business.id, branchId: _branchId);
      if (!mounted) return;
      setState(() {
        _session = session;
        _loading = false;
      });
      _poll = Timer.periodic(const Duration(seconds: 3), (_) => _checkStatus());
    } catch (e) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = e.toString();
        });
      }
    }
  }

  Future<void> _checkStatus() async {
    final business = ref.read(tenantProvider).activeBusiness;
    final token = _session?['session_token']?.toString();
    if (business == null || token == null) return;
    try {
      final result = await _repository.connectionStatus(business.id, token);
      if (result['connection_status'] == 'connected') {
        _poll?.cancel();
        await _loadAccounts();
        if (mounted) {
          setState(() => _session = {...?_session, ...result});
          ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
              content: Text('WhatsApp number connected successfully.')));
        }
      }
    } catch (_) {}
  }

  Widget _qr() {
    final image = _session?['qr_image']?.toString();
    final code = _session?['qr_code']?.toString();
    if (image != null && image.isNotEmpty) {
      try {
        final raw = image.contains(',') ? image.split(',').last : image;
        return Image.memory(base64Decode(raw), width: 240, height: 240);
      } catch (_) {}
    }
    if (code != null && code.isNotEmpty) {
      return QrImageView(data: code, size: 240, backgroundColor: Colors.white);
    }
    return const SizedBox(
        width: 240,
        height: 240,
        child: Center(child: Text('QR unavailable. Tap Refresh QR.')));
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    final business = tenant.activeBusiness;
    final branches = tenant.availableBranches;
    final connected = _session?['connection_status'] == 'connected';
    return Scaffold(
        appBar: AppBar(title: const Text('Link WhatsApp'), actions: [
          IconButton(
              onPressed: () => context.push('/business/switch'),
              icon: const Icon(Icons.business))
        ]),
        body: RefreshIndicator(
            onRefresh: _loadAccounts,
            child: ListView(padding: const EdgeInsets.all(16), children: [
              DropdownButtonFormField<String>(
                  key: ValueKey('wa-business-${business?.id}'),
                  initialValue: business?.id,
                  decoration: const InputDecoration(
                      labelText: 'Business (required)',
                      prefixIcon: Icon(Icons.business_outlined),
                      border: OutlineInputBorder()),
                  items: tenant.availableBusinesses
                      .map((item) => DropdownMenuItem<String>(
                          value: item.id, child: Text(item.name)))
                      .toList(),
                  onChanged: _loading
                      ? null
                      : (value) {
                          if (value != null && value != business?.id) {
                            _changeBusiness(value);
                          }
                        }),
              const SizedBox(height: 12),
              DropdownButtonFormField<String?>(
                  key: ValueKey('wa-branch-${business?.id}-$_branchId'),
                  initialValue: _branchId,
                  decoration: const InputDecoration(
                      labelText: 'Connection scope (branch optional)',
                      prefixIcon: Icon(Icons.account_tree_outlined),
                      border: OutlineInputBorder()),
                  items: [
                    const DropdownMenuItem<String?>(
                        value: null,
                        child: Text('Business-level number (no branch)')),
                    ...branches.map((b) => DropdownMenuItem<String?>(
                        value: b.id, child: Text(b.name)))
                  ],
                  onChanged: _loading ? null : _changeBranch),
              const Padding(
                  padding: EdgeInsets.only(top: 8),
                  child: Text(
                      'Each business has its own WhatsApp connection. Choose a branch only when that number belongs exclusively to that branch.',
                      style: TextStyle(fontSize: 12, color: Colors.grey))),
              const SizedBox(height: 16),
              FilledButton.icon(
                  onPressed: _loading || business == null ? null : _createQr,
                  icon: const Icon(Icons.qr_code_2),
                  label: Text(_session == null
                      ? 'Generate WhatsApp QR'
                      : 'Refresh QR')),
              if (_loading)
                const Padding(
                    padding: EdgeInsets.all(30),
                    child: Center(child: CircularProgressIndicator())),
              if (_error != null)
                Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(_error!,
                        style: const TextStyle(color: Colors.red))),
              if (_session != null)
                Card(
                    margin: const EdgeInsets.only(top: 16),
                    child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(children: [
                          _qr(),
                          const SizedBox(height: 12),
                          Text(connected ? 'Connected' : 'Waiting for scan…',
                              style: TextStyle(
                                  fontWeight: FontWeight.bold,
                                  color: connected
                                      ? Colors.green
                                      : Colors.orange)),
                          const Text(
                              'WhatsApp → Settings → Linked Devices → Link a Device → Scan this QR',
                              textAlign: TextAlign.center)
                        ]))),
              const SizedBox(height: 24),
              Text('Connected numbers',
                  style: Theme.of(context).textTheme.titleMedium),
              if (_accounts.isEmpty)
                const ListTile(
                    leading: Icon(Icons.link_off),
                    title:
                        Text('No connected WhatsApp numbers for this selection.')),
              ..._accounts.map((a) {
                final branch =
                    Map<String, dynamic>.from(a['branch'] as Map? ?? {});
                final status =
                    a['connection_status']?.toString() ?? 'disconnected';
                final isConnected = status == 'connected';
                final isPending = status == 'pending' || status == 'qr_pending';
                return Card(
                    child: ListTile(
                        leading: Icon(
                            isConnected
                                ? Icons.check_circle
                                : isPending
                                    ? Icons.pending
                                    : Icons.link_off_rounded,
                            color: isConnected
                                ? Colors.green
                                : isPending
                                    ? Colors.orange
                                    : Colors.redAccent),
                        title: Text(a['display_phone_number']?.toString() ??
                            'WhatsApp'),
                        subtitle: Text(
                            '${business?.name ?? ''} • ${branch['name'] ?? 'Business-level'}'),
                        trailing: isConnected
                            ? TextButton.icon(
                                onPressed: _loading ? null : () => _unlink(a),
                                icon: const Icon(Icons.link_off),
                                label: const Text('Unlink'))
                            : Text(status)));
              })
            ])));
  }
}
