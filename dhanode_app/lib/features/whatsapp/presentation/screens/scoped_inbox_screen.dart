import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/widgets/dhanode_logo.dart';
import '../../data/whatsapp_repository.dart';

class ScopedUnifiedInboxScreen extends ConsumerStatefulWidget {
  const ScopedUnifiedInboxScreen({super.key});

  @override
  ConsumerState<ScopedUnifiedInboxScreen> createState() =>
      _ScopedUnifiedInboxScreenState();
}

class _ScopedUnifiedInboxScreenState
    extends ConsumerState<ScopedUnifiedInboxScreen> {
  final _repository = WhatsAppRepository();
  List<Map<String, dynamic>> _rows = [];
  List<Map<String, dynamic>> _accounts = [];
  String _filter = 'all';
  String _scope = 'all';
  String? _accountId;
  bool _loading = true;
  bool _syncing = false;
  String? _error;
  Timer? _poll;
  final _searchController = TextEditingController();
  bool _searching = false;

  List<Map<String, dynamic>> get _visibleRows {
    final query = _searchController.text.trim().toLowerCase();
    if (query.isEmpty) return _rows;
    return _rows.where((row) {
      final searchable = jsonEncode({
        'contact': row['contact'],
        'last_message': row['last_message'],
        'branch': row['branch'],
        'whatsapp_account': row['whatsapp_account'],
      }).toLowerCase();
      return searchable.contains(query);
    }).toList();
  }

  String? get _branchId =>
      _scope.startsWith('branch:') ? _scope.substring(7) : null;
  bool get _businessLevel => _scope == 'business';

  @override
  void initState() {
    super.initState();
    Future.microtask(_initialize);
    _poll =
        Timer.periodic(const Duration(seconds: 3), (_) => _load(silent: true));
  }

  @override
  void dispose() {
    _poll?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _initialize() async {
    if (ref.read(tenantProvider).availableBusinesses.isEmpty) {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
    }
    await _load(syncHistory: true);
  }

  Future<void> _changeBusiness(String businessId) async {
    final tenant = ref.read(tenantProvider);
    final selected =
        tenant.availableBusinesses.firstWhere((item) => item.id == businessId);
    setState(() {
      _scope = 'all';
      _accountId = null;
      _rows = [];
      _accounts = [];
    });
    await ref.read(tenantProvider.notifier).selectBusiness(selected);
    await ref.read(tenantProvider.notifier).clearBranchSelection();
    await _load();
  }

  Future<void> _changeScope(String value) async {
    setState(() {
      _scope = value;
      _accountId = null;
    });
    final notifier = ref.read(tenantProvider.notifier);
    if (_branchId == null) {
      await notifier.clearBranchSelection();
    } else {
      final branch = ref
          .read(tenantProvider)
          .availableBranches
          .firstWhere((item) => item.id == _branchId);
      await notifier.selectBranch(branch);
    }
    await _load();
  }

  Future<void> _load({bool silent = false, bool syncHistory = false}) async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = 'Select a business to open Inbox.';
        });
      }
      return;
    }
    if (!silent && _rows.isEmpty) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final accounts = await _repository.accounts(business.id,
          branchId: _branchId, businessLevel: _businessLevel);
      if (syncHistory && !_syncing) {
        _syncing = true;
        try {
          for (final account in accounts
              .where((item) => item['connection_status'] == 'connected')) {
            final id = account['id']?.toString();
            if (id != null && (_accountId == null || _accountId == id)) {
              await _repository.syncAccount(business.id, id);
            }
          }
        } finally {
          _syncing = false;
        }
      }
      if (_accountId != null &&
          !accounts.any((item) => item['id'] == _accountId)) {
        _accountId = null;
      }
      final rows = await _repository.conversations(business.id,
          filter: _filter,
          branchId: _branchId,
          businessLevel: _businessLevel,
          accountId: _accountId);
      if (mounted) {
        setState(() {
          _accounts = accounts;
          _rows = rows;
          _loading = false;
        });
      }
    } catch (error) {
      if (mounted) {
        setState(() {
          _loading = false;
          if (_rows.isEmpty) _error = error.toString();
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    final business = tenant.activeBusiness;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final connected = _accounts
        .where((item) => item['connection_status'] == 'connected')
        .toList();
    return Scaffold(
      backgroundColor:
          isDark ? const Color(0xFF0A0F1D) : const Color(0xFFF8FAFC),
      body: Column(children: [
        _header(tenant, business?.id, connected),
        _filters(),
        Expanded(child: _content(connected)),
      ]),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () async {
          await context.push('/whatsapp/connect');
          _load();
        },
        backgroundColor: const Color(0xFF5B55E7),
        icon: const Icon(Icons.add_link_rounded, color: Colors.white),
        label: const Text('Connect',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.w800)),
      ),
    );
  }

  Widget _header(TenantState tenant, String? businessId,
      List<Map<String, dynamic>> connected) {
    return Container(
      padding: EdgeInsets.only(
          top: MediaQuery.of(context).padding.top + 8,
          left: 16,
          right: 16,
          bottom: 14),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
        ),
      ),
      child: Column(children: [
        Row(children: [
          const DhanodeHeaderLogo(isLightOnDark: true, iconSize: 28),
          const Spacer(),
          _headerAction(
              icon: Icons.qr_code_2,
              tooltip: 'Connect WhatsApp',
              onTap: () async {
                await context.push('/whatsapp/connect');
                _load();
              }),
          const SizedBox(width: 8),
          _headerAction(
              icon: Icons.sync,
              tooltip: 'Sync WhatsApp messages',
              busy: _syncing,
              onTap: () => _load(syncHistory: true)),
        ]),
        const SizedBox(height: 12),
        Row(children: [
          const Expanded(
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                Text('Conversation Hub',
                    style: TextStyle(
                        color: Colors.white,
                        fontSize: 22,
                        fontWeight: FontWeight.w900)),
                Text('Dhanode AI-assisted customer workspace',
                    style: TextStyle(color: Colors.white70, fontSize: 12)),
              ])),
          IconButton(
            tooltip: _searching ? 'Close search' : 'Search conversations',
            onPressed: () {
              setState(() {
                _searching = !_searching;
                if (!_searching) _searchController.clear();
              });
            },
            icon: Icon(
              _searching ? Icons.close_rounded : Icons.search_rounded,
              color: Colors.white,
              size: 22,
            ),
          ),
        ]),
        if (_searching) ...[
          const SizedBox(height: 8),
          TextField(
            controller: _searchController,
            autofocus: true,
            onChanged: (_) => setState(() {}),
            style: const TextStyle(color: Colors.white, fontSize: 13),
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              hintText: 'Search name, phone or message',
              hintStyle: const TextStyle(color: Colors.white60, fontSize: 12),
              prefixIcon: const Icon(Icons.search_rounded,
                  color: Colors.white70, size: 19),
              suffixIcon: _searchController.text.isEmpty
                  ? null
                  : IconButton(
                      tooltip: 'Clear search',
                      onPressed: () {
                        _searchController.clear();
                        setState(() {});
                      },
                      icon: const Icon(Icons.clear_rounded,
                          color: Colors.white70, size: 18),
                    ),
              filled: true,
              fillColor: const Color(0xFF0F326A),
              isDense: true,
              contentPadding:
                  const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(10),
                borderSide: const BorderSide(color: Color(0xFF1E4C9A)),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(10),
                borderSide: const BorderSide(color: Colors.white70),
              ),
            ),
          ),
        ],
        const SizedBox(height: 12),
        Row(children: [
          Expanded(
            child: _darkDropdown<String>(
              key: ValueKey('dhanode-inbox-business-$businessId'),
              value: businessId,
              icon: Icons.apartment_rounded,
              hint: 'Select business',
              items: tenant.availableBusinesses
                  .map<DropdownMenuItem<String>>((item) => DropdownMenuItem(
                      value: item.id,
                      child: Text(item.name, overflow: TextOverflow.ellipsis)))
                  .toList(),
              onChanged: (value) {
                if (value != null && value != businessId) {
                  _changeBusiness(value);
                }
              },
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: _darkDropdown<String>(
              key: ValueKey(
                  'dhanode-inbox-account-$_accountId-${_accounts.length}'),
              value: _accountId ?? '__all__',
              icon: Icons.chat_bubble_rounded,
              iconColor: const Color(0xFFA9A5FF),
              hint: connected.isEmpty ? 'No linked number' : 'All WhatsApp',
              items: [
                const DropdownMenuItem<String>(
                    value: '__all__', child: Text('All WhatsApp')),
                ..._accounts.map((account) => DropdownMenuItem<String>(
                    value: account['id']?.toString(),
                    child: Text(
                        account['display_phone_number']?.toString() ??
                            'WhatsApp',
                        overflow: TextOverflow.ellipsis))),
              ],
              onChanged: (value) {
                setState(() => _accountId = value == '__all__' ? null : value);
                _load();
              },
            ),
          ),
        ]),
        const SizedBox(height: 8),
        _darkDropdown<String>(
          key: ValueKey('dhanode-inbox-scope-$businessId-$_scope'),
          value: _scope,
          icon: Icons.account_tree_outlined,
          hint: 'All business connections',
          items: [
            const DropdownMenuItem(
                value: 'all', child: Text('All business connections')),
            const DropdownMenuItem(
                value: 'business', child: Text('Business-level number')),
            ...tenant.availableBranches.map<DropdownMenuItem<String>>(
                (branch) => DropdownMenuItem(
                    value: 'branch:${branch.id}', child: Text(branch.name))),
          ],
          onChanged: (value) {
            if (value != null) _changeScope(value);
          },
        ),
      ]),
    );
  }

  Widget _headerAction(
      {required IconData icon,
      required String tooltip,
      required VoidCallback onTap,
      bool busy = false}) {
    return Tooltip(
      message: tooltip,
      child: InkWell(
        onTap: busy ? null : onTap,
        borderRadius: BorderRadius.circular(10),
        child: Container(
          width: 36,
          height: 34,
          decoration: BoxDecoration(
              color: const Color(0xFF0F326A),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: const Color(0xFF1E4C9A))),
          child: busy
              ? const Padding(
                  padding: EdgeInsets.all(9),
                  child: CircularProgressIndicator(
                      strokeWidth: 2, color: Colors.white))
              : Icon(icon, color: Colors.white70, size: 19),
        ),
      ),
    );
  }

  Widget _darkDropdown<T>({
    required Key key,
    required T? value,
    required IconData icon,
    required String hint,
    required List<DropdownMenuItem<T>> items,
    required ValueChanged<T?> onChanged,
    Color iconColor = Colors.white70,
  }) {
    Widget selectedChild =
        Text(hint, style: const TextStyle(color: Colors.white, fontSize: 11));
    for (final item in items) {
      if (item.value == value) {
        selectedChild = item.child;
        break;
      }
    }
    return Container(
      height: 44,
      padding: const EdgeInsets.symmetric(horizontal: 10),
      decoration: BoxDecoration(
          color: const Color(0xFF0F326A),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: const Color(0xFF1E4C9A))),
      child: Row(children: [
        Icon(icon, color: iconColor, size: 15),
        const SizedBox(width: 7),
        Expanded(
          child: DropdownButtonHideUnderline(
            child: DropdownButton<T>(
              key: key,
              value: value,
              hint: Text(hint,
                  style: const TextStyle(color: Colors.white, fontSize: 11)),
              disabledHint: DefaultTextStyle(
                style: const TextStyle(
                    color: Colors.white,
                    fontSize: 11,
                    fontWeight: FontWeight.w600),
                child: selectedChild,
              ),
              selectedItemBuilder: (context) => items
                  .map((item) => Align(
                        alignment: Alignment.centerLeft,
                        child: DefaultTextStyle(
                          style: const TextStyle(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.w600),
                          child: item.child,
                        ),
                      ))
                  .toList(),
              isExpanded: true,
              dropdownColor: const Color(0xFF0F326A),
              icon: const Icon(Icons.keyboard_arrow_down_rounded,
                  color: Colors.white70, size: 17),
              style: const TextStyle(
                  color: Colors.white,
                  fontSize: 11,
                  fontWeight: FontWeight.w600),
              items: items,
              onChanged: _loading ? null : onChanged,
            ),
          ),
        ),
      ]),
    );
  }

  Widget _filters() {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    const labels = {
      'all': 'All',
      'unread': 'Unread',
      'ai': 'AI Handling',
      'human': 'Needs Human'
    };
    return Container(
      margin: const EdgeInsets.fromLTRB(12, 10, 12, 8),
      padding: const EdgeInsets.all(5),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF151D31) : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
            color: isDark ? const Color(0xFF29334A) : const Color(0xFFE3E8F2)),
        boxShadow: isDark
            ? const []
            : const [
                BoxShadow(
                    color: Color(0x0A111827),
                    blurRadius: 14,
                    offset: Offset(0, 5))
              ],
      ),
      child: Row(
        children: labels.entries.map((entry) {
          final selected = _filter == entry.key;
          return Expanded(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 2),
              child: InkWell(
                onTap: () {
                  if (_filter == entry.key) return;
                  setState(() => _filter = entry.key);
                  _load();
                },
                borderRadius: BorderRadius.circular(8),
                child: Container(
                  padding: const EdgeInsets.symmetric(vertical: 7),
                  decoration: BoxDecoration(
                      color: selected
                          ? const Color(0xFF5B55E7)
                          : Colors.transparent,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                          color: selected
                              ? const Color(0xFF5B55E7)
                              : const Color(0xFFE2E8F0))),
                  child: Text(entry.value,
                      textAlign: TextAlign.center,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                          color:
                              selected ? Colors.white : const Color(0xFF64748B),
                          fontSize: 10.5,
                          fontWeight: FontWeight.w700)),
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _content(List<Map<String, dynamic>> connected) {
    if (_loading && _rows.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null) {
      return _InboxEmpty(text: _error!, button: 'Retry', action: _load);
    }
    if (_rows.isEmpty) {
      return _InboxEmpty(
        text: connected.isEmpty
            ? 'Connect WhatsApp for the selected business or branch to start receiving chats.'
            : 'No chats found for this business, branch, number and filter.',
        button: connected.isEmpty ? 'Connect WhatsApp' : 'Refresh',
        action: connected.isEmpty
            ? () async {
                await context.push('/whatsapp/connect');
                _load();
              }
            : _load,
      );
    }
    final visibleRows = _visibleRows;
    if (visibleRows.isEmpty) {
      return const _InboxSearchEmpty();
    }
    return RefreshIndicator(
      color: const Color(0xFF5B55E7),
      onRefresh: () => _load(syncHistory: true),
      child: ListView.builder(
        padding: const EdgeInsets.fromLTRB(14, 2, 14, 96),
        itemCount: visibleRows.length,
        itemBuilder: (context, index) => _chatRow(visibleRows[index]),
      ),
    );
  }

  Widget _chatRow(Map<String, dynamic> row) {
    final contact = Map<String, dynamic>.from(row['contact'] as Map? ?? {});
    final last = Map<String, dynamic>.from(row['last_message'] as Map? ?? {});
    final branch = Map<String, dynamic>.from(row['branch'] as Map? ?? {});
    final account =
        Map<String, dynamic>.from(row['whatsapp_account'] as Map? ?? {});
    final unread = (row['unread_count'] as num?)?.toInt() ?? 0;
    final name = contact['name']?.toString() ??
        contact['mobile']?.toString() ??
        'WhatsApp contact';
    final profilePicture = contact['profile_picture_url']?.toString();
    final ai = row['handling_mode'] == 'ai';
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF151D31) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
            color: unread > 0
                ? const Color(0xFFB8B5FF)
                : (isDark ? const Color(0xFF29334A) : const Color(0xFFE7EBF2))),
        boxShadow: isDark
            ? const []
            : const [
                BoxShadow(
                    color: Color(0x0D17213A),
                    blurRadius: 16,
                    offset: Offset(0, 6))
              ],
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () async {
          await context.push('/whatsapp/chat/${row['id']}');
          _load();
        },
        child: Padding(
          padding: const EdgeInsets.all(13),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Stack(children: [
              CircleAvatar(
                radius: 23,
                backgroundColor: const Color(0xFFDBEAFE),
                backgroundImage: profilePicture?.isNotEmpty == true
                    ? NetworkImage(profilePicture!)
                    : null,
                child: profilePicture?.isNotEmpty == true
                    ? null
                    : Text(name.isEmpty ? '?' : name[0].toUpperCase(),
                        style: const TextStyle(
                            color: Color(0xFF0D6EFD),
                            fontWeight: FontWeight.w800)),
              ),
              Positioned(
                right: 0,
                bottom: 0,
                child: Container(
                  padding: const EdgeInsets.all(2),
                  decoration: const BoxDecoration(
                      color: Colors.white, shape: BoxShape.circle),
                  child: const Icon(Icons.forum_rounded,
                      color: Color(0xFF5B55E7), size: 12),
                ),
              ),
            ]),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(children: [
                      Expanded(
                          child: Text(name,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                  fontSize: 14, fontWeight: FontWeight.w800))),
                      Text(_time(last['created_at']?.toString()),
                          style: const TextStyle(
                              fontSize: 10.5, color: Color(0xFF94A3B8))),
                    ]),
                    const SizedBox(height: 3),
                    Text(
                        last['text']?.toString() ??
                            '[${last['type'] ?? 'message'}]',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                            fontSize: 12.5, color: Color(0xFF64748B))),
                    const SizedBox(height: 7),
                    Wrap(spacing: 6, runSpacing: 4, children: [
                      _tag(
                          ai ? 'AI Reply' : 'Human',
                          ai
                              ? Icons.auto_awesome_rounded
                              : Icons.person_outline,
                          ai
                              ? const Color(0xFF0D6EFD)
                              : const Color(0xFFD97706),
                          ai
                              ? const Color(0xFFDBEAFE)
                              : const Color(0xFFFEF3C7)),
                      _tag(
                          branch['name']?.toString() ?? 'Business-level',
                          Icons.location_on_outlined,
                          const Color(0xFF475569),
                          const Color(0xFFF1F5F9)),
                      Text(
                          account['display_phone_number']?.toString() ??
                              'WhatsApp',
                          style: const TextStyle(
                              fontSize: 10, color: Color(0xFF94A3B8))),
                    ]),
                  ]),
            ),
            if (unread > 0) ...[
              const SizedBox(width: 7),
              CircleAvatar(
                radius: 10,
                backgroundColor: const Color(0xFF0D6EFD),
                child: Text('$unread',
                    style: const TextStyle(
                        color: Colors.white,
                        fontSize: 9,
                        fontWeight: FontWeight.bold)),
              ),
            ],
          ]),
        ),
      ),
    );
  }

  Widget _tag(String text, IconData icon, Color color, Color background) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
          color: background, borderRadius: BorderRadius.circular(6)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        Icon(icon, size: 10, color: color),
        const SizedBox(width: 3),
        Text(text,
            style: TextStyle(
                color: color, fontSize: 9.5, fontWeight: FontWeight.w700)),
      ]),
    );
  }

  String _time(String? raw) {
    final value = DateTime.tryParse(raw ?? '')?.toLocal();
    if (value == null) return '';
    final now = DateTime.now();
    if (now.difference(value).inDays == 0) {
      final hour = value.hour % 12 == 0 ? 12 : value.hour % 12;
      return '$hour:${value.minute.toString().padLeft(2, '0')} ${value.hour >= 12 ? 'PM' : 'AM'}';
    }
    if (now.difference(value).inDays == 1) return 'Yesterday';
    return '${value.day}/${value.month}';
  }
}

class _InboxSearchEmpty extends StatelessWidget {
  const _InboxSearchEmpty();

  @override
  Widget build(BuildContext context) => const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Icon(Icons.search_off_rounded, size: 52, color: Color(0xFF94A3B8)),
            SizedBox(height: 12),
            Text('No conversations match your search.',
                textAlign: TextAlign.center,
                style: TextStyle(color: Color(0xFF64748B))),
          ]),
        ),
      );
}

class _InboxEmpty extends StatelessWidget {
  final String text;
  final String button;
  final Future<void> Function() action;
  const _InboxEmpty(
      {required this.text, required this.button, required this.action});

  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.inbox_outlined,
                size: 52, color: Color(0xFF94A3B8)),
            const SizedBox(height: 12),
            Text(text, textAlign: TextAlign.center),
            const SizedBox(height: 12),
            FilledButton(onPressed: action, child: Text(button)),
          ]),
        ),
      );
}
