import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../data/whatsapp_repository.dart';

class DynamicAiReplySettingsScreen extends ConsumerStatefulWidget {
  const DynamicAiReplySettingsScreen({super.key});

  @override
  ConsumerState<DynamicAiReplySettingsScreen> createState() =>
      _DynamicAiReplySettingsScreenState();
}

class _DynamicAiReplySettingsScreenState
    extends ConsumerState<DynamicAiReplySettingsScreen> {
  final _repository = WhatsAppRepository();
  String? _branchId;
  Map<String, dynamic> _status = {};
  bool _loading = true;
  bool _saving = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    Future.microtask(_initialize);
  }

  Future<void> _initialize() async {
    if (ref.read(tenantProvider).availableBusinesses.isEmpty) {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
    }
    _branchId = ref.read(tenantProvider).activeBranch?.id;
    await _load();
  }

  Future<void> _load() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final status =
          await _repository.aiAutoReply(business.id, branchId: _branchId);
      if (mounted) {
        setState(() {
          _status = status;
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = error.toString();
        });
      }
    }
  }

  Future<void> _toggle(bool enabled) async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _saving) return;
    setState(() => _saving = true);
    try {
      final status = await _repository.setAiAutoReply(business.id, enabled,
          branchId: _branchId);
      if (mounted) setState(() => _status = status);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    final user = ref.watch(authProvider).user;
    final business = tenant.activeBusiness;
    final ready = _status['training_ready'] == true;
    final configured = _status['settings_configured'] == true;
    final enabled = _status['auto_reply_enabled'] == true;
    final canEnable = _status['can_enable'] == true;
    final canManage = (user?.hasPermission('ai_training.update') ?? false) &&
        (user?.hasPermission('whatsapp.update') ?? false);
    return Scaffold(
      appBar: AppBar(title: const Text('AI Reply Settings')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(padding: const EdgeInsets.all(16), children: [
              DropdownButtonFormField<String?>(
                key: ValueKey('ai-reply-${business?.id}-$_branchId'),
                initialValue: _branchId,
                decoration: const InputDecoration(
                    labelText: 'AI reply scope',
                    prefixIcon: Icon(Icons.account_tree_outlined),
                    border: OutlineInputBorder()),
                items: [
                  const DropdownMenuItem<String?>(
                      value: null, child: Text('Whole business')),
                  ...tenant.availableBranches.map((branch) =>
                      DropdownMenuItem<String?>(
                          value: branch.id, child: Text(branch.name))),
                ],
                onChanged: _saving
                    ? null
                    : (value) {
                        setState(() => _branchId = value);
                        _load();
                      },
              ),
              const SizedBox(height: 16),
              Card(
                child: SwitchListTile(
                  secondary: const Icon(Icons.smart_toy_outlined),
                  title: const Text('AI Auto Reply'),
                  subtitle: Text(enabled
                      ? 'AI can respond to incoming WhatsApp messages.'
                      : 'Incoming messages remain in Human mode.'),
                  value: enabled,
                  onChanged: !canManage || _saving || (!enabled && !canEnable)
                      ? null
                      : _toggle,
                ),
              ),
              if (!canManage)
                const Padding(
                  padding: EdgeInsets.only(left: 16, right: 16, bottom: 8),
                  child: Text(
                      'You have view-only access. AI Training Update and WhatsApp Update permissions are required to change this setting.'),
                ),
              if (!enabled && canEnable)
                const Padding(
                  padding: EdgeInsets.only(left: 16, right: 16, bottom: 8),
                  child: Text(
                      'Turn this on to send AI-generated replies automatically for incoming WhatsApp messages.'),
                ),
              const SizedBox(height: 12),
              _ReadinessTile(
                  ok: ready,
                  title: 'Business training',
                  text: ready
                      ? 'Published training is available for this scope.'
                      : 'Complete the guided Q&A and publish training first.'),
              _ReadinessTile(
                  ok: configured,
                  title: 'AI model configuration',
                  text: configured
                      ? 'Chat and knowledge models are configured.'
                      : 'Select/configure the AI model in AI Training.'),
              if (!canEnable) ...[
                const SizedBox(height: 16),
                FilledButton.icon(
                    onPressed: () async {
                      await context.push('/ai-studio/training');
                      if (mounted) await _load();
                    },
                    icon: const Icon(Icons.school_outlined),
                    label: const Text('Open AI Training')),
              ],
              if (_error != null)
                Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(_error!,
                        style: const TextStyle(color: Colors.red))),
            ]),
    );
  }
}

class _ReadinessTile extends StatelessWidget {
  final bool ok;
  final String title;
  final String text;
  const _ReadinessTile(
      {required this.ok, required this.title, required this.text});

  @override
  Widget build(BuildContext context) => ListTile(
        leading: Icon(ok ? Icons.check_circle : Icons.lock_outline,
            color: ok ? Colors.green : Colors.orange),
        title: Text(title),
        subtitle: Text(text),
      );
}
