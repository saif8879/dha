import 'dart:async';
import 'package:flutter/material.dart';
import '../../../../core/network/api_client.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';

class WebsiteTrainingScreen extends StatefulWidget {
  const WebsiteTrainingScreen(
      {super.key, required this.businessId, this.branchId});
  final String businessId;
  final String? branchId;
  @override
  State<WebsiteTrainingScreen> createState() => _WebsiteTrainingScreenState();
}

class _WebsiteTrainingScreenState extends State<WebsiteTrainingScreen> {
  final _api = ApiClient();
  final _url = TextEditingController();
  Map<String, dynamic>? _source;
  List<Map<String, dynamic>> _sources = [];
  Timer? _timer;
  bool _busy = false;
  bool _polling = false;
  String? _message;
  String get _base => '/businesses/${widget.businessId}/knowledge-sources';
  @override
  void initState() {
    super.initState();
    _loadSources();
  }

  @override
  void dispose() {
    _timer?.cancel();
    _url.dispose();
    super.dispose();
  }

  Future<void> _loadSources() async {
    try {
      final result = await _api.get<Map<String, dynamic>>(_base,
          queryParameters: {'limit': 100},
          fromJson: (json) => Map<String, dynamic>.from(json as Map));
      final rows = (result.data?['data'] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .where((e) => e['source_type'] == 'website')
          .toList();
      if (mounted) setState(() => _sources = rows);
    } catch (e) {
      if (mounted) setState(() => _message = e.toString());
    }
  }

  void _watch() {
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 3), (_) => _refresh());
  }

  Future<void> _refresh() async {
    if (_source == null || _polling) return;
    _polling = true;
    try {
      final result = await _api.get<Map<String, dynamic>>(
          '$_base/${_source!['public_id']}',
          fromJson: (json) => Map<String, dynamic>.from(json as Map));
      if (mounted) setState(() => _source = result.data);
      if (!['queued', 'processing'].contains(_source?['status'])) {
        _timer?.cancel();
      }
    } catch (e) {
      _timer?.cancel();
      if (mounted) setState(() => _message = e.toString());
    } finally {
      _polling = false;
    }
  }

  Future<void> _import() async {
    if (_busy) return;
    final uri = Uri.tryParse(_url.text.trim());
    if (uri == null ||
        !['http', 'https'].contains(uri.scheme) ||
        uri.host.isEmpty) {
      setState(() =>
          _message = 'Enter a complete public website URL (https://...).');
      return;
    }
    setState(() {
      _busy = true;
      _message = null;
    });
    try {
      final result = await _api.post<Map<String, dynamic>>('$_base/website',
          data: {
            'url': uri.toString(),
            if (widget.branchId != null) 'branch_id': widget.branchId
          },
          fromJson: (json) => Map<String, dynamic>.from(json as Map));
      if (!mounted) return;
      setState(() => _source = result.data);
      _watch();
      await _refresh();
      await _loadSources();
    } catch (e) {
      if (mounted) setState(() => _message = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _approve() async {
    if (_busy || _source == null) return;
    setState(() => _busy = true);
    try {
      await _api.post('$_base/${_source!['public_id']}/approve');
      await _refresh();
      await _loadSources();
      if (mounted) {
        setState(() =>
            _message = 'Website content approved and added to AI knowledge.');
      }
    } catch (e) {
      if (mounted) setState(() => _message = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final pending = ['queued', 'processing'].contains(_source?['status']);
    return Scaffold(
      backgroundColor: const Color(0xFFF5F7FB),
      appBar: const DhanodeAuthenticatedHeader(
          title: 'Website Training',
          subtitle: 'Import, review and approve business knowledge'),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        Card(
            child: Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('Add a website page',
                          style: TextStyle(
                              fontSize: 20, fontWeight: FontWeight.w700)),
                      const SizedBox(height: 8),
                      const Text(
                          'Import one public page at a time. Add your About, Services, Pricing or FAQ URLs separately. Review facts before training; website text cannot change AI instructions.'),
                      const SizedBox(height: 16),
                      TextField(
                          controller: _url,
                          keyboardType: TextInputType.url,
                          decoration: const InputDecoration(
                              labelText: 'Website URL',
                              hintText: 'https://yourbusiness.com/services',
                              prefixIcon: Icon(Icons.language))),
                      const SizedBox(height: 12),
                      FilledButton.icon(
                          onPressed: _busy || pending ? null : _import,
                          icon: const Icon(Icons.cloud_download_outlined),
                          label: Text(_busy
                              ? 'Please wait...'
                              : 'Fetch website content')),
                    ]))),
        if (_message != null)
          Padding(
              padding: const EdgeInsets.all(12),
              child: Text(_message!,
                  style: const TextStyle(fontWeight: FontWeight.w600))),
        if (_source != null)
          Card(
              child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text('${_source!['title'] ?? 'Website'}',
                            style: const TextStyle(
                                fontSize: 18, fontWeight: FontWeight.w700)),
                        Text('Status: ${_source!['status']}'),
                        if (pending) ...[
                          const SizedBox(height: 12),
                          const LinearProgressIndicator(),
                          const Text(
                              'Extracting readable business content. You can leave this page and reopen the import below.')
                        ],
                        if (_source!['error_message'] != null)
                          Text('${_source!['error_message']}',
                              style: const TextStyle(color: Colors.red)),
                        for (final doc
                            in (_source!['documents'] as List? ?? []))
                          Padding(
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              child: SelectableText('${doc['content'] ?? ''}')),
                        if (_source!['status'] == 'pending_approval')
                          FilledButton(
                              onPressed: _busy ? null : _approve,
                              child: const Text('Approve content & train AI')),
                        TextButton(
                            onPressed: _refresh,
                            child: const Text('Refresh status')),
                      ]))),
        if (_sources.isNotEmpty)
          const Padding(
              padding: EdgeInsets.all(8),
              child: Text('Recent website imports',
                  style: TextStyle(fontWeight: FontWeight.w700))),
        for (final source in _sources)
          ListTile(
              title: Text('${source['title']}'),
              subtitle: Text('${source['status']}'),
              trailing: const Icon(Icons.chevron_right),
              onTap: _busy
                  ? null
                  : () {
                      setState(() => _source = source);
                      _watch();
                      _refresh();
                    }),
      ]),
    );
  }
}
