import 'dart:async';
import 'package:flutter/material.dart';
import 'app_update_service.dart';

final appUpdateBlocked = ValueNotifier<bool>(false);

/// Lives above the router so navigation/login cannot dismiss the update gate.
class AppUpdateGate extends StatefulWidget {
  const AppUpdateGate(
      {super.key, required this.child, required this.navigation, this.check});
  final Widget child;
  final Listenable navigation;
  final Future<AppUpdateRequirement> Function()? check;
  @override
  State<AppUpdateGate> createState() => _AppUpdateGateState();
}

class _AppUpdateGateState extends State<AppUpdateGate>
    with WidgetsBindingObserver {
  Timer? _timer;
  Timer? _retryTimer;
  int _failures = 0;
  DateTime? _lastCheck;
  bool _checking = false;
  bool _active = true;
  AppUpdateRequirement? _requirement;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    widget.navigation.addListener(_onNavigation);
    _timer = Timer.periodic(const Duration(minutes: 5), (_) => _check(force: true));
    WidgetsBinding.instance.addPostFrameCallback((_) => _check(force: true));
  }

  void _onNavigation() => _check();

  @override
  void didUpdateWidget(covariant AppUpdateGate oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.navigation != widget.navigation) {
      oldWidget.navigation.removeListener(_onNavigation);
      widget.navigation.addListener(_onNavigation);
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _active = state == AppLifecycleState.resumed;
    if (_active) _check(force: true);
  }

  Future<void> _check({bool force = false}) async {
    if (!mounted || !_active || _checking) return;
    if (!force &&
        _lastCheck != null &&
        DateTime.now().difference(_lastCheck!) < const Duration(seconds: 30)) {
      return;
    }
    _checking = true;
    _lastCheck = DateTime.now();
    try {
      final result = await (widget.check ?? AppUpdateService().check)();
      if (!mounted) return;
      _failures = 0;
      _retryTimer?.cancel();
      // A transient store failure must not dismiss an already confirmed update.
      if (result.required) {
        appUpdateBlocked.value = true;
        setState(() => _requirement = result);
      }
    } catch (_) {
      // Offline/unsupported checks do not lock users out.
      if (mounted && ++_failures <= 3) {
        _retryTimer?.cancel();
        _retryTimer = Timer(const Duration(seconds: 15), () => _check(force: true));
      }
    } finally {
      _checking = false;
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _retryTimer?.cancel();
    widget.navigation.removeListener(_onNavigation);
    WidgetsBinding.instance.removeObserver(this);
    appUpdateBlocked.value = false;
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Stack(children: [
        AbsorbPointer(
            absorbing: _requirement != null,
            child: ExcludeFocus(
                excluding: _requirement != null, child: widget.child)),
        if (_requirement != null) ...[
          const ModalBarrier(dismissible: false, color: Colors.black54),
          MandatoryUpdateDialog(requirement: _requirement!),
        ],
      ]);
}
