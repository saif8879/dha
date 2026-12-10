import 'dart:async';
import 'dart:convert';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../data/whatsapp_repository.dart';
import '../../data/whatsapp_realtime_service.dart';

class DynamicUnifiedInboxScreen extends ConsumerStatefulWidget {
  const DynamicUnifiedInboxScreen({super.key});
  @override
  ConsumerState<DynamicUnifiedInboxScreen> createState() =>
      _DynamicUnifiedInboxScreenState();
}

class _DynamicUnifiedInboxScreenState
    extends ConsumerState<DynamicUnifiedInboxScreen> {
  final _repository = WhatsAppRepository();
  List<Map<String, dynamic>> _rows = [];
  String _filter = 'all';
  bool _loading = true;
  String? _error;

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
        _error = 'Select a business to open Inbox.';
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final rows =
          await _repository.conversations(business.id, filter: _filter);
      if (mounted) {
        setState(() {
          _rows = rows;
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString();
          _loading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Inbox'), actions: [
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh))
        ]),
        body: Column(children: [
          SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.all(12),
              child: Row(
                  children: {
                'all': 'All',
                'unread': 'Unread',
                'ai': 'AI Handling',
                'human': 'Needs Human'
              }
                      .entries
                      .map((e) => Padding(
                          padding: const EdgeInsets.only(right: 8),
                          child: ChoiceChip(
                              label: Text(e.value),
                              selected: _filter == e.key,
                              onSelected: (_) {
                                setState(() => _filter = e.key);
                                _load();
                              })))
                      .toList())),
          Expanded(
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? _Empty(text: _error!, retry: _load)
                      : _rows.isEmpty
                          ? _Empty(
                              text:
                                  'No WhatsApp conversations yet. Connect an account and incoming messages will appear here.',
                              retry: _load)
                          : RefreshIndicator(
                              onRefresh: _load,
                              child: ListView.separated(
                                  itemCount: _rows.length,
                                  separatorBuilder: (_, __) =>
                                      const Divider(height: 1),
                                  itemBuilder: (_, i) {
                                    final row = _rows[i];
                                    final contact = Map<String, dynamic>.from(
                                        row['contact'] as Map? ?? {});
                                    final last = Map<String, dynamic>.from(
                                        row['last_message'] as Map? ?? {});
                                    final unread = (row['unread_count'] as num?)
                                            ?.toInt() ??
                                        0;
                                    return ListTile(
                                        onTap: () async {
                                          await context.push(
                                              '/whatsapp/chat/${row['id']}');
                                          _load();
                                        },
                                        leading: CircleAvatar(
                                            backgroundImage: contact['profile_picture_url']?.toString().isNotEmpty == true
                                                ? NetworkImage(
                                                    contact['profile_picture_url']
                                                        .toString())
                                                : null,
                                            child: contact['profile_picture_url']?.toString().isNotEmpty == true
                                                ? null
                                                : Text((contact['name']?.toString().trim().isNotEmpty == true
                                                        ? contact['name']
                                                            .toString()[0]
                                                        : '?')
                                                    .toUpperCase())),
                                        title: Text(contact['name']?.toString() ??
                                            contact['mobile']?.toString() ??
                                            'WhatsApp contact'),
                                        subtitle: Text(
                                            last['text']?.toString() ?? '[${last['type'] ?? 'message'}]',
                                            maxLines: 2,
                                            overflow: TextOverflow.ellipsis),
                                        trailing: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                                          Icon(
                                              row['handling_mode'] == 'ai'
                                                  ? Icons.auto_awesome
                                                  : Icons.person,
                                              size: 16,
                                              color:
                                                  row['handling_mode'] == 'ai'
                                                      ? Colors.blue
                                                      : Colors.orange),
                                          if (unread > 0)
                                            Badge(label: Text('$unread'))
                                        ]));
                                  })))
        ]),
        floatingActionButton: FloatingActionButton(
            onPressed: () => context.push('/whatsapp/connect'),
            child: const Icon(Icons.link)),
      );
}

class DynamicWhatsAppChatScreen extends ConsumerStatefulWidget {
  final String chatId;
  const DynamicWhatsAppChatScreen({super.key, required this.chatId});
  @override
  ConsumerState<DynamicWhatsAppChatScreen> createState() =>
      _DynamicWhatsAppChatScreenState();
}

class _DynamicWhatsAppChatScreenState
    extends ConsumerState<DynamicWhatsAppChatScreen> {
  final _repository = WhatsAppRepository();
  final _realtime = WhatsAppRealtimeService();
  final _text = TextEditingController();
  final _scroll = ScrollController();
  List<Map<String, dynamic>> _messages = [];
  Map<String, dynamic> _conversation = {};
  bool _changingAi = false;

  Future<void> _toggleChatAi() async {
    final businessId = _businessId;
    if (businessId == null || _changingAi) return;
    final stop = _conversation['handling_mode'] == 'ai';
    final confirmed = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
              title: Text(stop ? 'Stop AI replies?' : 'Resume AI replies?'),
              content: Text(stop
                  ? 'Only this chat will switch to manual replies. Lead assignment and other chats will not change.'
                  : 'AI will reply to new messages in this chat. Lead assignment will stay unchanged.'),
              actions: [
                TextButton(
                    onPressed: () => Navigator.pop(context, false),
                    child: const Text('Cancel')),
                FilledButton(
                    onPressed: () => Navigator.pop(context, true),
                    child: Text(stop ? 'Stop AI' : 'Resume AI'))
              ],
            ));
    if (confirmed != true || !mounted) return;
    setState(() => _changingAi = true);
    try {
      await _repository.setHandlingMode(businessId, widget.chatId, stop);
      await _load(silent: true);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(error.toString())));
      }
    } finally {
      if (mounted) {
        setState(() => _changingAi = false);
      }
    }
  }

  bool _loading = true;
  bool _sending = false;
  String? _error;
  StreamSubscription<Map<String, dynamic>>? _realtimeSubscription;
  String? get _businessId => ref.read(tenantProvider).activeBusiness?.id;
  @override
  void initState() {
    super.initState();
    Future.microtask(_initializeRealtime);
  }

  Future<void> _initializeRealtime() async {
    await _load();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scroll.hasClients) _scroll.jumpTo(_scroll.position.maxScrollExtent);
    });
    _realtimeSubscription = _realtime.messages.listen(_onRealtimeMessage);
    await _realtime.connect(widget.chatId);
  }

  @override
  void dispose() {
    _realtimeSubscription?.cancel();
    unawaited(_realtime.dispose());
    _text.dispose();
    _scroll.dispose();
    super.dispose();
  }

  Future<void> _load({bool silent = false}) async {
    final id = _businessId;
    if (id == null) return;
    if (!silent) setState(() => _loading = true);
    try {
      final results = await Future.wait([
        _repository.messages(id, widget.chatId),
        _repository.conversation(id, widget.chatId)
      ]);
      await _repository.markRead(id, widget.chatId);
      final conversation = results[1] as Map<String, dynamic>;
      if (mounted) {
        setState(() {
          _messages = results[0] as List<Map<String, dynamic>>;
          _conversation = conversation;
          _loading = false;
          _error = null;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = e.toString();
        });
      }
    }
  }

  Future<void> _sendAttachment() async {
    final id = _businessId;
    if (id == null || _sending) return;
    final picked = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'pdf',
        'txt',
        'doc',
        'docx'
      ],
      allowMultiple: false,
    );
    final file = picked?.files.single;
    if (file?.path == null) return;
    if (!mounted) return;
    if (file!.size > 200 * 1024 * 1024) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Choose an image or document no larger than 200 MB.')));
      return;
    }
    setState(() => _sending = true);
    try {
      final message = await _repository.sendAttachment(
        id,
        widget.chatId,
        file.path!,
        file.name,
        caption: _text.text.trim().isEmpty ? null : _text.text.trim(),
      );
      _text.clear();
      _appendMessage(message, forceBottom: true);
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(error.toString())),
        );
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _send() async {
    final id = _businessId;
    final value = _text.text.trim();
    if (id == null || value.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      final message = await _repository.sendText(id, widget.chatId, value);
      _text.clear();
      _appendMessage(message, forceBottom: true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  void _onRealtimeMessage(Map<String, dynamic> message) {
    _appendMessage(message);
    final id = _businessId;
    if (id != null) unawaited(_repository.markRead(id, widget.chatId));
  }

  void _appendMessage(Map<String, dynamic> message,
      {bool forceBottom = false}) {
    final publicId = message['public_id']?.toString();
    if (publicId == null || _messages.any((m) => m['public_id'] == publicId)) {
      return;
    }
    final stayAtBottom = forceBottom ||
        !_scroll.hasClients ||
        _scroll.position.maxScrollExtent - _scroll.position.pixels < 120;
    setState(() => _messages = [..._messages, message]);
    if (stayAtBottom) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (_scroll.hasClients) {
          _scroll.animateTo(_scroll.position.maxScrollExtent,
              duration: const Duration(milliseconds: 180),
              curve: Curves.easeOut);
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final contact =
        Map<String, dynamic>.from(_conversation['contact'] as Map? ?? {});
    final name = contact['name']?.toString() ?? 'WhatsApp contact';
    final mobile = contact['mobile']?.toString() ?? '';
    return Scaffold(
        appBar: AppBar(
            leading: Padding(
              padding: const EdgeInsets.all(8),
              child: CircleAvatar(
                backgroundImage: contact['profile_picture_url']
                            ?.toString()
                            .isNotEmpty ==
                        true
                    ? NetworkImage(contact['profile_picture_url'].toString())
                    : null,
                child: contact['profile_picture_url']?.toString().isNotEmpty ==
                        true
                    ? null
                    : Text(name.isEmpty ? '?' : name[0].toUpperCase()),
              ),
            ),
            title:
                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(name, style: const TextStyle(fontSize: 16)),
              if (mobile.isNotEmpty)
                Text(mobile,
                    style: const TextStyle(
                        fontSize: 12, fontWeight: FontWeight.normal))
            ]),
            actions: [
              IconButton(
                  onPressed: () => _load(), icon: const Icon(Icons.refresh))
            ]),
        body: Column(children: [
          if (!_loading && _error == null)
            Material(
              color: _conversation['handling_mode'] == 'ai'
                  ? Colors.blue.withValues(alpha: .08)
                  : Colors.orange.withValues(alpha: .08),
              child: SwitchListTile.adaptive(
                dense: true,
                secondary: _changingAi
                    ? const SizedBox.square(
                        dimension: 22,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : Icon(
                        _conversation['handling_mode'] == 'ai'
                            ? Icons.smart_toy_outlined
                            : Icons.person_outline,
                      ),
                title: const Text(
                  'AI auto-reply for this chat',
                  style: TextStyle(fontWeight: FontWeight.w600),
                ),
                subtitle: Text(
                  _conversation['handling_mode'] == 'ai'
                      ? 'On · AI handles new customer messages'
                      : 'Paused · You are replying manually',
                ),
                value: _conversation['handling_mode'] == 'ai',
                onChanged: _changingAi ? null : (_) => _toggleChatAi(),
              ),
            ),
          Expanded(
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? _Empty(text: _error!, retry: _load)
                      : ListView.builder(
                          controller: _scroll,
                          padding: const EdgeInsets.all(12),
                          itemCount: _messages.length,
                          itemBuilder: (_, i) {
                            final m = _messages[i];
                            final outgoing = m['direction'] == 'outbound';
                            final type = m['message_type']?.toString();
                            final media = m['media_url']?.toString();
                            return Align(
                                key: ValueKey(m['public_id']),
                                alignment: outgoing
                                    ? Alignment.centerRight
                                    : Alignment.centerLeft,
                                child: Container(
                                    margin:
                                        const EdgeInsets.symmetric(vertical: 4),
                                    padding: const EdgeInsets.all(12),
                                    constraints: BoxConstraints(
                                        maxWidth:
                                            MediaQuery.sizeOf(context).width *
                                                .78),
                                    decoration: BoxDecoration(
                                        color: outgoing
                                            ? const Color(0xffdcf8c6)
                                            : Theme.of(context).cardColor,
                                        borderRadius:
                                            BorderRadius.circular(12)),
                                    child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.end,
                                        children: [
                                          if (type == 'image' ||
                                              type == 'sticker')
                                            ClipRRect(
                                                borderRadius:
                                                    BorderRadius.circular(8),
                                                child: _WhatsAppImage(
                                                    key: ValueKey(
                                                        'media-${m['public_id']}'),
                                                    repository: _repository,
                                                    businessId:
                                                        _businessId ?? '',
                                                    conversationId:
                                                        widget.chatId,
                                                    messageId: m['public_id']
                                                        .toString(),
                                                    fallbackUrl: media)),
                                          if (m['text_body']
                                                  ?.toString()
                                                  .isNotEmpty ==
                                              true)
                                            Padding(
                                                padding: const EdgeInsets.only(
                                                    top: 6),
                                                child: Text(
                                                    m['text_body'].toString()))
                                          else if (type != 'image' &&
                                              type != 'sticker')
                                            Text('[${type ?? 'message'}]'),
                                          const SizedBox(height: 4),
                                          Text('${m['status'] ?? ''}',
                                              style: Theme.of(context)
                                                  .textTheme
                                                  .labelSmall)
                                        ])));
                          })),
          SafeArea(
              child: Padding(
                  padding: const EdgeInsets.all(8),
                  child: Row(children: [
                    IconButton(
                      tooltip: 'Attach image or document',
                      onPressed: _sending ? null : _sendAttachment,
                      icon: const Icon(Icons.attach_file_rounded),
                    ),
                    Expanded(
                        child: TextField(
                            controller: _text,
                            maxLines: 4,
                            minLines: 1,
                            onSubmitted: (_) => _send(),
                            decoration: const InputDecoration(
                                hintText: 'Type a WhatsApp message…',
                                border: OutlineInputBorder()))),
                    const SizedBox(width: 8),
                    IconButton.filled(
                        onPressed: _sending ? null : _send,
                        icon: _sending
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child:
                                    CircularProgressIndicator(strokeWidth: 2))
                            : const Icon(Icons.send))
                  ])))
        ]));
  }
}

class _WhatsAppImage extends StatefulWidget {
  final WhatsAppRepository repository;
  final String businessId;
  final String conversationId;
  final String messageId;
  final String? fallbackUrl;
  const _WhatsAppImage(
      {super.key,
      required this.repository,
      required this.businessId,
      required this.conversationId,
      required this.messageId,
      this.fallbackUrl});

  @override
  State<_WhatsAppImage> createState() => _WhatsAppImageState();
}

class _WhatsAppImageState extends State<_WhatsAppImage> {
  static const _downloads = MethodChannel('com.dhanode.ai/downloads');
  late final Future<Map<String, dynamic>> _media = widget.repository
      .media(widget.businessId, widget.conversationId, widget.messageId);

  Future<void> _save(BuildContext context, String encoded, String mime) async {
    try {
      final extension = mime == 'image/png' ? 'png' : 'jpg';
      await _downloads.invokeMethod('saveImage', {
        'base64': encoded,
        'mimeType': mime,
        'fileName': 'whatsapp-${widget.messageId}.$extension',
      });
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Image saved to Pictures/Dhanode.')),
        );
      }
    } on PlatformException catch (error) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(error.message ?? 'Image download failed.')),
        );
      }
    }
  }

  void _preview(String encoded, String mime) {
    final clean = encoded.contains(',') ? encoded.split(',').last : encoded;
    final bytes = base64Decode(clean);
    showDialog<void>(
      context: context,
      useSafeArea: false,
      builder: (dialogContext) => Scaffold(
        backgroundColor: Colors.black,
        appBar: AppBar(
          backgroundColor: Colors.black,
          foregroundColor: Colors.white,
          title: const Text('Image'),
          actions: [
            IconButton(
              tooltip: 'Download image',
              icon: const Icon(Icons.download_rounded),
              onPressed: () => _save(dialogContext, clean, mime),
            ),
          ],
        ),
        body: Center(
          child: InteractiveViewer(
            minScale: .7,
            maxScale: 6,
            child: Image.memory(bytes, fit: BoxFit.contain),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<Map<String, dynamic>>(
      future: _media,
      builder: (context, snapshot) {
        final encoded = snapshot.data?['base64']?.toString();
        final mime = snapshot.data?['mimetype']?.toString() ?? 'image/jpeg';
        if (encoded != null && encoded.isNotEmpty) {
          final clean =
              encoded.contains(',') ? encoded.split(',').last : encoded;
          return GestureDetector(
            onTap: () => _preview(clean, mime),
            child: Hero(
              tag: 'whatsapp-image-${widget.messageId}',
              child: Image.memory(base64Decode(clean),
                  fit: BoxFit.cover,
                  errorBuilder: (_, __, ___) => const _BrokenMedia()),
            ),
          );
        }
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const SizedBox(
              height: 160, child: Center(child: CircularProgressIndicator()));
        }
        if (widget.fallbackUrl != null && widget.fallbackUrl!.isNotEmpty) {
          return GestureDetector(
            onTap: () => showDialog<void>(
              context: context,
              useSafeArea: false,
              builder: (_) => Scaffold(
                backgroundColor: Colors.black,
                appBar: AppBar(
                    backgroundColor: Colors.black,
                    foregroundColor: Colors.white,
                    title: const Text('Image')),
                body: Center(
                  child: InteractiveViewer(
                    minScale: .7,
                    maxScale: 6,
                    child: Image.network(widget.fallbackUrl!,
                        fit: BoxFit.contain,
                        errorBuilder: (_, __, ___) => const _BrokenMedia()),
                  ),
                ),
              ),
            ),
            child: Image.network(widget.fallbackUrl!,
                fit: BoxFit.cover,
                errorBuilder: (_, __, ___) => const _BrokenMedia()),
          );
        }
        return const _BrokenMedia();
      });
}

class _BrokenMedia extends StatelessWidget {
  const _BrokenMedia();
  @override
  Widget build(BuildContext context) => const Padding(
      padding: EdgeInsets.all(24),
      child: Icon(Icons.broken_image_outlined, size: 40));
}

class _Empty extends StatelessWidget {
  final String text;
  final Future<void> Function() retry;
  const _Empty({required this.text, required this.retry});
  @override
  Widget build(BuildContext context) => Center(
      child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            const Icon(Icons.inbox_outlined, size: 52),
            const SizedBox(height: 12),
            Text(text, textAlign: TextAlign.center),
            const SizedBox(height: 12),
            OutlinedButton(onPressed: retry, child: const Text('Retry'))
          ])));
}
