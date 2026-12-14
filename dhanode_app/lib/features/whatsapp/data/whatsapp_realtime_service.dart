import 'dart:async';
import 'dart:convert';

import 'package:web_socket_channel/web_socket_channel.dart';

import '../../../core/network/api_client.dart';

class WhatsAppRealtimeService {
  static const _appKey = String.fromEnvironment('DHANODE_REVERB_APP_KEY',
      defaultValue: 'dhanode-realtime');
  static const _endpoint = String.fromEnvironment('DHANODE_REVERB_URL',
      defaultValue: 'wss://dhanode.com');
  final _api = ApiClient();
  final _messages = StreamController<Map<String, dynamic>>.broadcast();
  WebSocketChannel? _socket;
  StreamSubscription<dynamic>? _subscription;
  Timer? _reconnectTimer;
  String? _conversationId;
  bool _closed = false;
  int _attempt = 0;

  Stream<Map<String, dynamic>> get messages => _messages.stream;

  Future<void> connect(String conversationId) async {
    _conversationId = conversationId;
    _closed = false;
    _reconnectTimer?.cancel();
    await _open();
  }

  Future<void> _open() async {
    if (_closed || _conversationId == null) return;
    await _subscription?.cancel();
    await _socket?.sink.close();
    final socket = WebSocketChannel.connect(Uri.parse(
        '$_endpoint/app/$_appKey?protocol=7&client=dhanode-flutter&version=1.0&flash=false'));
    _socket = socket;
    _subscription = socket.stream.listen(_handle,
        onDone: _reconnect, onError: (_) => _reconnect(), cancelOnError: true);
  }

  Future<void> _handle(dynamic raw) async {
    final envelope = jsonDecode(raw.toString()) as Map<String, dynamic>;
    final event = envelope['event']?.toString();
    if (event == 'pusher:connection_established') {
      _attempt = 0;
      final connection =
          jsonDecode(envelope['data'].toString()) as Map<String, dynamic>;
      final channel = 'private-whatsapp.conversation.$_conversationId';
      final response = await _api.rawDio.post('/broadcasting/auth', data: {
        'socket_id': connection['socket_id'],
        'channel_name': channel,
      });
      _socket?.sink.add(jsonEncode({
        'event': 'pusher:subscribe',
        'data': {'auth': response.data['auth'], 'channel': channel}
      }));
      return;
    }
    if (event == 'pusher:ping') {
      _socket?.sink.add(jsonEncode({'event': 'pusher:pong', 'data': {}}));
      return;
    }
    if (event == 'whatsapp.message.created') {
      final data = envelope['data'] is String
          ? jsonDecode(envelope['data'] as String)
          : envelope['data'];
      final message = Map<String, dynamic>.from(data['message'] as Map);
      if (!_messages.isClosed) _messages.add(message);
    }
  }

  void _reconnect() {
    if (_closed || _reconnectTimer?.isActive == true) return;
    final seconds = 1 << _attempt.clamp(0, 5).toInt();
    _attempt++;
    _reconnectTimer = Timer(Duration(seconds: seconds), _open);
  }

  Future<void> dispose() async {
    _closed = true;
    _reconnectTimer?.cancel();
    await _subscription?.cancel();
    await _socket?.sink.close();
    await _messages.close();
  }
}
