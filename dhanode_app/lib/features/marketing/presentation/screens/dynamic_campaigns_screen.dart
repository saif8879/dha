import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/network/api_client.dart';
import '../../../../core/storage/secure_storage_service.dart';
import 'marketing_ads_screens.dart' show metaAdsAllowed;

class DynamicCampaignsScreen extends ConsumerStatefulWidget { const DynamicCampaignsScreen({super.key}); @override ConsumerState<DynamicCampaignsScreen> createState() => _DynamicCampaignsScreenState(); }
class _DynamicCampaignsScreenState extends ConsumerState<DynamicCampaignsScreen> {
  final _api = ApiClient(); final _storage = StorageService(); late Future<List<Map<String, dynamic>>> _future;
  @override void initState() { super.initState(); _reload(); }
  void _reload() => _future = _load();
  Future<List<Map<String, dynamic>>> _load() async { final business = _storage.getActiveBusinessId(); if (business == null) throw Exception('Select a business first.'); return (await _api.get<List<Map<String, dynamic>>>('/businesses/$business/ad-campaigns', fromJson: (j) => (j as List).map((e) => Map<String, dynamic>.from(e as Map)).toList())).data ?? []; }
  @override Widget build(BuildContext context) => Scaffold(appBar: AppBar(title: const Text('Meta Ads & Campaigns')), floatingActionButton: !metaAdsAllowed(ref, 'meta.create') ? null : FloatingActionButton.extended(onPressed: () => context.push('/marketing/create-ad'), icon: const Icon(Icons.add), label: const Text('Create Campaign')), body: RefreshIndicator(onRefresh: () async => setState(_reload), child: FutureBuilder<List<Map<String, dynamic>>>(future: _future, builder: (context, snapshot) {
    if (snapshot.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
    if (snapshot.hasError) return ListView(children: [Padding(padding: const EdgeInsets.all(24), child: Text(snapshot.error.toString()))]);
    final campaigns = snapshot.data ?? []; if (campaigns.isEmpty) return ListView(children: const [SizedBox(height: 180), Center(child: Text('No campaigns yet.'))]);
    return ListView.separated(padding: const EdgeInsets.all(16), itemCount: campaigns.length, separatorBuilder: (_, __) => const SizedBox(height: 8), itemBuilder: (context, index) { final campaign = campaigns[index]; return Card(child: ListTile(leading: const Icon(Icons.campaign), title: Text((campaign['name'] ?? 'Campaign').toString()), subtitle: Text('${campaign['objective'] ?? ''} • ${campaign['status'] ?? 'draft'}'), trailing: Text('${campaign['currency'] ?? 'INR'} ${(num.tryParse((campaign['daily_budget_minor'] ?? 0).toString()) ?? 0) / 100}/day'), onTap: () => context.push('/marketing/ad-performance', extra: campaign))); });
  })));
}
