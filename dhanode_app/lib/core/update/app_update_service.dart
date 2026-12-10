import 'dart:io';

import 'package:flutter/material.dart';
import 'package:in_app_update/in_app_update.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';

class AppUpdateRequirement {
  const AppUpdateRequirement({
    required this.required,
    required this.message,
    required this.playStoreUrl,
    this.storeUpdate,
  });

  final bool required;
  final String message;
  final String playStoreUrl;
  final AppUpdateInfo? storeUpdate;
}

class ManualAppUpdateStatus {
  const ManualAppUpdateStatus({
    required this.requirement,
    required this.currentVersion,
    required this.checkFailed,
  });

  final AppUpdateRequirement requirement;
  final String currentVersion;
  final bool checkFailed;
}

class AppUpdateService {
  static const _defaultStoreUrl =
      'https://play.google.com/store/apps/details?id=com.dhanode.app';
  static const _defaultMessage =
      'A new version of Dhanode is available with important improvements. Please update now to continue using the app.';

  Future<AppUpdateRequirement> check() async {
    var message = _defaultMessage;
    var playStoreUrl = _defaultStoreUrl;

    AppUpdateInfo? storeUpdate;
    if (Platform.isAndroid) {
      try {
        final info = await InAppUpdate.checkForUpdate();
        if (info.updateAvailability == UpdateAvailability.updateAvailable ||
            info.updateAvailability ==
                UpdateAvailability.developerTriggeredUpdateInProgress) {
          storeUpdate = info;
        }
      } catch (error) {
        // Failed checks are not equivalent to "no update". The gate retries.
        debugPrint('Google Play update check failed: $error');
        rethrow;
      }
    }
    // Only Google Play's version check may block the user. Server bootstrap
    // metadata must never create a false mandatory-update lockout.
    return AppUpdateRequirement(
      required: storeUpdate != null,
      message: message,
      playStoreUrl: playStoreUrl,
      storeUpdate: storeUpdate,
    );
  }

  Future<ManualAppUpdateStatus> checkManually() async {
    var currentVersion = 'unknown';
    try {
      final package = await PackageInfo.fromPlatform();
      currentVersion = '${package.version} (${package.buildNumber})';
    } catch (_) {
      // The Play Store action remains usable even if package metadata fails.
    }
    try {
      return ManualAppUpdateStatus(
        requirement: await check(),
        currentVersion: currentVersion,
        checkFailed: false,
      );
    } catch (_) {
      return ManualAppUpdateStatus(
        requirement: const AppUpdateRequirement(
          required: false,
          message: _defaultMessage,
          playStoreUrl: _defaultStoreUrl,
        ),
        currentVersion: currentVersion,
        checkFailed: true,
      );
    }
  }

  Future<void> startUpdate(AppUpdateRequirement requirement) async {
    final info = requirement.storeUpdate;
    if (info != null && info.immediateUpdateAllowed) {
      try {
        await InAppUpdate.performImmediateUpdate();
        return;
      } catch (_) {
        // Fall back to the public Play Store listing.
      }
    }

    final uri = Uri.parse(requirement.playStoreUrl);
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication)) {
      throw StateError('Unable to open Google Play Store.');
    }
  }
}

class MandatoryUpdateDialog extends StatefulWidget {
  const MandatoryUpdateDialog({
    super.key,
    required this.requirement,
  });

  final AppUpdateRequirement requirement;

  @override
  State<MandatoryUpdateDialog> createState() => _MandatoryUpdateDialogState();
}

class _MandatoryUpdateDialogState extends State<MandatoryUpdateDialog> {
  bool _opening = false;
  String? _error;

  Future<void> _update() async {
    setState(() {
      _opening = true;
      _error = null;
    });
    try {
      await AppUpdateService().startUpdate(widget.requirement);
    } catch (_) {
      if (mounted) {
        setState(() => _error =
            'Unable to open the Play Store. Please check your connection and try again.');
      }
    } finally {
      if (mounted) setState(() => _opening = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      child: Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 28, 24, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 82,
                height: 82,
                padding: const EdgeInsets.all(14),
                decoration: const BoxDecoration(
                  color: Color(0xFFEAF2FF),
                  shape: BoxShape.circle,
                ),
                child: Image.asset('assets/images/dhanode_logo.png'),
              ),
              const SizedBox(height: 20),
              const Text(
                'Update Required',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 24,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF0A1B39),
                ),
              ),
              const SizedBox(height: 10),
              Text(
                widget.requirement.message,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 15,
                  height: 1.5,
                  color: Color(0xFF526078),
                ),
              ),
              if (_error != null) ...[
                const SizedBox(height: 10),
                Text(
                  _error!,
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: Colors.red, fontSize: 13),
                ),
              ],
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 54,
                child: FilledButton.icon(
                  onPressed: _opening ? null : _update,
                  icon: _opening
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2.4,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.system_update_alt_rounded),
                  label:
                      Text(_opening ? 'Opening Play Store...' : 'Update App'),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF1769F5),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                    ),
                    textStyle: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
