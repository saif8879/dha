import 'package:flutter/material.dart';
import '../../data/app_data_repository.dart';

class DynamicActiveSessionsScreen extends StatefulWidget {
  const DynamicActiveSessionsScreen({super.key});
  @override State<DynamicActiveSessionsScreen> createState() => _DynamicActiveSessionsScreenState();
}

class _DynamicActiveSessionsScreenState extends State<DynamicActiveSessionsScreen> {
  final _repository = AppDataRepository();
  late Future<List<Map<String, dynamic>>> _future;
  @override void initState() { super.initState(); _reload(); }
  void _reload() => _future = _repository.activeSessions();
  IconData _icon(String platform) => switch (platform) { 'android' => Icons.android, 'ios' => Icons.phone_iphone, _ => Icons.language };
  String _activity(dynamic value) {
    final date = DateTime.tryParse(value?.toString() ?? '')?.toLocal(); if (date == null) return 'Recently active';
    final difference = DateTime.now().difference(date); if (difference.inMinutes < 2) return 'Active now'; if (difference.inMinutes < 60) return '${difference.inMinutes} min ago'; if (difference.inHours < 24) return '${difference.inHours} hr ago'; return '${difference.inDays} day ago';
  }
  Future<void> _revoke(String id) async { await _repository.revokeSession(id); if (mounted) setState(_reload); }
  Future<void> _revokeOthers() async { await _repository.revokeOtherSessions(); if (mounted) { ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('All other sessions signed out.'))); setState(_reload); } }

  @override Widget build(BuildContext context) => Scaffold(appBar: AppBar(title: const Text('Active Sessions')), body: RefreshIndicator(onRefresh: () async => setState(_reload), child: FutureBuilder<List<Map<String, dynamic>>>(future: _future, builder: (context, snapshot) {
    if (snapshot.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
    if (snapshot.hasError) return ListView(children: [Padding(padding: const EdgeInsets.all(24), child: Text('Unable to load sessions.\n${snapshot.error}'))]);
    final sessions = snapshot.data ?? []; final current = sessions.where((s) => s['is_current'] == true).toList(); final others = sessions.where((s) => s['is_current'] != true).toList();
    return ListView(padding: const EdgeInsets.all(16), children: [Container(padding: const EdgeInsets.all(14), decoration: BoxDecoration(color: Theme.of(context).colorScheme.primary.withValues(alpha: .08), borderRadius: BorderRadius.circular(12)), child: Row(children: [Icon(Icons.shield_outlined, color: Theme.of(context).colorScheme.primary), const SizedBox(width: 10), Text('${sessions.length} active ${sessions.length == 1 ? 'session' : 'sessions'}', style: const TextStyle(fontWeight: FontWeight.bold))])), if (current.isNotEmpty) ...[const Padding(padding: EdgeInsets.only(top: 20, bottom: 8), child: Text('Current Session', style: TextStyle(fontWeight: FontWeight.bold))), ...current.map((s) => _tile(s, true))], if (others.isNotEmpty) ...[const Padding(padding: EdgeInsets.only(top: 20, bottom: 8), child: Text('Other Active Sessions', style: TextStyle(fontWeight: FontWeight.bold))), ...others.map((s) => _tile(s, false)), const SizedBox(height: 20), FilledButton.icon(onPressed: _revokeOthers, icon: const Icon(Icons.logout), label: const Text('Sign Out All Other Sessions'))], if (sessions.isEmpty) const Padding(padding: EdgeInsets.only(top: 100), child: Center(child: Text('No active sessions found.')))]);
  })));

  Widget _tile(Map<String, dynamic> session, bool current) {
    final platform = (session['platform'] ?? 'web').toString(); final version = session['app_version']?.toString(); final ip = session['ip_address']?.toString();
    return Card(child: ListTile(leading: Icon(_icon(platform), color: Theme.of(context).colorScheme.primary), title: Text((session['device_name'] ?? (platform == 'web' ? 'Web Browser' : 'Mobile App')).toString()), subtitle: Text([platform.toUpperCase(), if (version != null && version.isNotEmpty) 'v$version', if (ip != null && ip.isNotEmpty) ip, _activity(session['last_activity_at'])].join(' • ')), trailing: current ? const Chip(label: Text('Current')) : TextButton(onPressed: () => _revoke(session['public_id'].toString()), child: const Text('Sign Out'))));
  }
}
